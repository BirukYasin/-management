<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Check authentication
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'GET':
        handleGetBookings();
        break;
    case 'POST':
        handlePostBooking();
        break;
    case 'PUT':
        handlePutBooking();
        break;
    case 'DELETE':
        handleDeleteBooking();
        break;
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

function handleGetBookings() {
    global $db, $auth;
    
    $user = $auth->getCurrentUser();
    $id = $_GET['id'] ?? null;
    $equipmentId = $_GET['equipment_id'] ?? null;
    $userId = $_GET['user_id'] ?? null;
    $status = $_GET['status'] ?? null;
    $date = $_GET['date'] ?? null;
    
    if ($id) {
        // Get single booking
        $sql = "SELECT b.*, e.name as equipment_name, e.lab_type, 
                       u1.full_name as user_name, u2.full_name as approver_name
                FROM bookings b
                JOIN equipment e ON b.equipment_id = e.id
                JOIN users u1 ON b.user_id = u1.id
                LEFT JOIN users u2 ON b.approved_by = u2.id
                WHERE b.id = ?";
        
        try {
            $result = $db->query($sql, [$id]);
            $booking = $result->fetch_assoc();
            
            if (!$booking) {
                echo json_encode(['success' => false, 'message' => 'Booking not found']);
                return;
            }
            
            echo json_encode(['success' => true, 'data' => $booking]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    } else {
        // Get booking list with filters
        $sql = "SELECT b.*, e.name as equipment_name, e.lab_type, 
                       u1.full_name as user_name, u2.full_name as approver_name
                FROM bookings b
                JOIN equipment e ON b.equipment_id = e.id
                JOIN users u1 ON b.user_id = u1.id
                LEFT JOIN users u2 ON b.approved_by = u2.id
                WHERE 1=1";
        
        $params = [];
        $conditions = [];
        
        // Role-based filtering
        if ($user['role'] === 'student' || $user['role'] === 'researcher') {
            $conditions[] = "b.user_id = ?";
            $params[] = $user['id'];
        } elseif ($user['lab_type'] !== 'all') {
            $conditions[] = "e.lab_type = ?";
            $params[] = $user['lab_type'];
        }
        
        if ($equipmentId) {
            $conditions[] = "b.equipment_id = ?";
            $params[] = $equipmentId;
        }
        
        if ($userId) {
            $conditions[] = "b.user_id = ?";
            $params[] = $userId;
        }
        
        if ($status) {
            $conditions[] = "b.status = ?";
            $params[] = $status;
        }
        
        if ($date) {
            $conditions[] = "DATE(b.start_time) = ?";
            $params[] = $date;
        }
        
        if (!empty($conditions)) {
            $sql .= " AND " . implode(" AND ", $conditions);
        }
        
        $sql .= " ORDER BY b.start_time DESC";
        
        // Add limit if specified
        if (isset($_GET['limit'])) {
            $sql .= " LIMIT ?";
            $params[] = (int)$_GET['limit'];
        }
        
        try {
            $result = $db->query($sql, $params);
            $bookings = $result->fetch_all(MYSQLI_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $bookings]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}

function handlePostBooking() {
    global $db, $auth;
    
    $user = $auth->getCurrentUser();
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    $required = ['equipment_id', 'start_time', 'end_time', 'purpose'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            return;
        }
    }
    
    try {
        $db->getConnection()->begin_transaction();
        
        // Check if equipment exists and is available
        $equipmentSql = "SELECT * FROM equipment WHERE id = ? AND status = 'operational'";
        $equipmentResult = $db->query($equipmentSql, [$data['equipment_id']]);
        
        if ($equipmentResult->num_rows === 0) {
            throw new Exception("Equipment not available for booking");
        }
        
        $equipment = $equipmentResult->fetch_assoc();
        
        // Check for booking conflicts
        $conflictSql = "SELECT id FROM bookings 
                       WHERE equipment_id = ? 
                       AND status IN ('approved', 'active', 'pending')
                       AND (
                           (start_time < ? AND end_time > ?) OR
                           (start_time >= ? AND start_time < ?) OR
                           (end_time > ? AND end_time <= ?)
                       )";
        
        $conflictResult = $db->query($conflictSql, [
            $data['equipment_id'],
            $data['end_time'], $data['start_time'],
            $data['start_time'], $data['end_time'],
            $data['start_time'], $data['end_time']
        ]);
        
        if ($conflictResult->num_rows > 0) {
            throw new Exception("Time slot already booked");
        }
        
        // Check booking duration (max 4 hours for students)
        $start = new DateTime($data['start_time']);
        $end = new DateTime($data['end_time']);
        $duration = $start->diff($end);
        
        if ($user['role'] === 'student' && $duration->h >= 4) {
            throw new Exception("Students can only book equipment for up to 4 hours");
        }
        
        // Insert booking
        $bookingSql = "INSERT INTO bookings (equipment_id, user_id, start_time, end_time, 
                       purpose, description, status) 
                       VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $bookingId = $db->insert($bookingSql, [
            $data['equipment_id'],
            $user['id'],
            $data['start_time'],
            $data['end_time'],
            $data['purpose'],
            $data['description'] ?? null,
            'pending' // Default status, requires approval
        ]);
        
        // Log activity
        logActivity('CREATE', 'bookings', $bookingId, null, $data);
        
        // Send notification to lab manager (in production)
        if ($equipment['lab_type'] === 'medical') {
            $notifySql = "SELECT email FROM users WHERE lab_type = 'medical' AND role = 'medical_manager'";
            $notifyResult = $db->query($notifySql);
            // Send email notification here
        }
        
        $db->getConnection()->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Booking created successfully. Awaiting approval.',
            'booking_id' => $bookingId
        ]);
        
    } catch (Exception $e) {
        $db->getConnection()->rollback();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handlePutBooking() {
    global $db, $auth;
    
    $user = $auth->getCurrentUser();
    $data = json_decode(file_get_contents('php://input'), true);
    $bookingId = $_GET['id'] ?? $data['id'] ?? null;
    
    if (!$bookingId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Booking ID required']);
        return;
    }
    
    try {
        // Check if booking exists
        $checkSql = "SELECT b.*, e.lab_type FROM bookings b 
                    JOIN equipment e ON b.equipment_id = e.id 
                    WHERE b.id = ?";
        $checkResult = $db->query($checkSql, [$bookingId]);
        
        if ($checkResult->num_rows === 0) {
            throw new Exception("Booking not found");
        }
        
        $booking = $checkResult->fetch_assoc();
        
        // Check permissions
        $canEdit = false;
        if ($user['role'] === 'admin' || 
            ($user['lab_type'] === $booking['lab_type'] && 
             in_array($user['role'], ['medical_manager', 'software_manager', 'physics_manager'])) ||
            $user['id'] === $booking['user_id']) {
            $canEdit = true;
        }
        
        if (!$canEdit) {
            throw new Exception("Insufficient permissions");
        }
        
        // Handle different actions
        $action = $data['action'] ?? 'update';
        
        switch ($action) {
            case 'approve':
                if (!in_array($user['role'], ['admin', 'medical_manager', 'software_manager', 'physics_manager'])) {
                    throw new Exception("Only managers can approve bookings");
                }
                
                $updateSql = "UPDATE bookings SET status = 'approved', 
                             approved_by = ?, approved_at = NOW() 
                             WHERE id = ?";
                $db->query($updateSql, [$user['id'], $bookingId]);
                
                // Send approval notification to user
                $message = "Your booking has been approved";
                break;
                
            case 'reject':
                if (!in_array($user['role'], ['admin', 'medical_manager', 'software_manager', 'physics_manager'])) {
                    throw new Exception("Only managers can reject bookings");
                }
                
                $updateSql = "UPDATE bookings SET status = 'rejected', 
                             cancellation_reason = ? 
                             WHERE id = ?";
                $db->query($updateSql, [$data['reason'] ?? 'Booking rejected', $bookingId]);
                $message = "Booking rejected";
                break;
                
            case 'checkout':
                $updateSql = "UPDATE bookings SET status = 'active', 
                             checked_out_at = NOW() 
                             WHERE id = ? AND status = 'approved'";
                $db->query($updateSql, [$bookingId]);
                $message = "Equipment checked out";
                break;
                
            case 'checkin':
                $updateSql = "UPDATE bookings SET status = 'completed', 
                             checked_in_at = NOW() 
                             WHERE id = ? AND status = 'active'";
                $db->query($updateSql, [$bookingId]);
                $message = "Equipment checked in";
                break;
                
            case 'cancel':
                if ($user['id'] !== $booking['user_id'] && 
                    !in_array($user['role'], ['admin', 'medical_manager', 'software_manager', 'physics_manager'])) {
                    throw new Exception("Cannot cancel this booking");
                }
                
                $updateSql = "UPDATE bookings SET status = 'cancelled', 
                             cancellation_reason = ? 
                             WHERE id = ?";
                $db->query($updateSql, [$data['reason'] ?? 'Cancelled by user', $bookingId]);
                $message = "Booking cancelled";
                break;
                
            default:
                // Update booking details
                $updates = [];
                $params = [];
                
                if (isset($data['start_time'])) {
                    $updates[] = "start_time = ?";
                    $params[] = $data['start_time'];
                }
                
                if (isset($data['end_time'])) {
                    $updates[] = "end_time = ?";
                    $params[] = $data['end_time'];
                }
                
                if (isset($data['purpose'])) {
                    $updates[] = "purpose = ?";
                    $params[] = $data['purpose'];
                }
                
                if (isset($data['description'])) {
                    $updates[] = "description = ?";
                    $params[] = $data['description'];
                }
                
                if (!empty($updates)) {
                    $updateSql = "UPDATE bookings SET " . implode(", ", $updates) . " WHERE id = ?";
                    $params[] = $bookingId;
                    $db->query($updateSql, $params);
                    $message = "Booking updated";
                } else {
                    $message = "No changes made";
                }
        }
        
        // Log activity
        logActivity('UPDATE', 'bookings', $bookingId, null, $data);
        
        echo json_encode([
            'success' => true,
            'message' => $message
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleDeleteBooking() {
    global $db, $auth;
    
    $user = $auth->getCurrentUser();
    $bookingId = $_GET['id'] ?? null;
    
    if (!$bookingId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Booking ID required']);
        return;
    }
    
    try {
        // Check if booking exists
        $checkSql = "SELECT * FROM bookings WHERE id = ?";
        $checkResult = $db->query($checkSql, [$bookingId]);
        
        if ($checkResult->num_rows === 0) {
            throw new Exception("Booking not found");
        }
        
        $booking = $checkResult->fetch_assoc();
        
        // Check permissions
        if ($user['id'] !== $booking['user_id'] && 
            !in_array($user['role'], ['admin', 'medical_manager', 'software_manager', 'physics_manager'])) {
            throw new Exception("Insufficient permissions");
        }
        
        // Only allow deletion of pending or rejected bookings
        if (!in_array($booking['status'], ['pending', 'rejected', 'cancelled'])) {
            throw new Exception("Cannot delete booking with status: " . $booking['status']);
        }
        
        // Delete booking
        $deleteSql = "DELETE FROM bookings WHERE id = ?";
        $db->query($deleteSql, [$bookingId]);
        
        // Log activity
        logActivity('DELETE', 'bookings', $bookingId, $booking, null);
        
        echo json_encode([
            'success' => true,
            'message' => 'Booking deleted successfully'
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>