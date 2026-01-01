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
        handleGetMaintenance();
        break;
    case 'POST':
        handlePostMaintenance();
        break;
    case 'PUT':
        handlePutMaintenance();
        break;
    case 'DELETE':
        handleDeleteMaintenance();
        break;
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

function handleGetMaintenance() {
    global $db, $auth;
    
    $user = $auth->getCurrentUser();
    $id = $_GET['id'] ?? null;
    $equipmentId = $_GET['equipment_id'] ?? null;
    $status = $_GET['status'] ?? null;
    $priority = $_GET['priority'] ?? null;
    $assignedTo = $_GET['assigned_to'] ?? null;
    
    if ($id) {
        // Get single maintenance ticket
        $sql = "SELECT m.*, e.name as equipment_name, e.serial_number, e.lab_type,
                       u1.full_name as reported_by_name, u2.full_name as assigned_to_name
                FROM maintenance_tickets m
                JOIN equipment e ON m.equipment_id = e.id
                JOIN users u1 ON m.reported_by = u1.id
                LEFT JOIN users u2 ON m.assigned_to = u2.id
                WHERE m.id = ?";
        
        try {
            $result = $db->query($sql, [$id]);
            $ticket = $result->fetch_assoc();
            
            if (!$ticket) {
                echo json_encode(['success' => false, 'message' => 'Maintenance ticket not found']);
                return;
            }
            
            // Parse images JSON
            if ($ticket['images']) {
                $ticket['images'] = json_decode($ticket['images'], true);
            }
            
            echo json_encode(['success' => true, 'data' => $ticket]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    } else {
        // Get maintenance tickets with filters
        $sql = "SELECT m.*, e.name as equipment_name, e.serial_number, e.lab_type,
                       u1.full_name as reported_by_name, u2.full_name as assigned_to_name
                FROM maintenance_tickets m
                JOIN equipment e ON m.equipment_id = e.id
                JOIN users u1 ON m.reported_by = u1.id
                LEFT JOIN users u2 ON m.assigned_to = u2.id
                WHERE 1=1";
        
        $params = [];
        $conditions = [];
        
        // Role-based filtering
        if ($user['lab_type'] !== 'all') {
            $conditions[] = "e.lab_type = ?";
            $params[] = $user['lab_type'];
        }
        
        if ($user['role'] === 'technician' && !$assignedTo) {
            $conditions[] = "(m.assigned_to = ? OR m.assigned_to IS NULL)";
            $params[] = $user['id'];
        }
        
        if ($equipmentId) {
            $conditions[] = "m.equipment_id = ?";
            $params[] = $equipmentId;
        }
        
        if ($status) {
            $conditions[] = "m.status = ?";
            $params[] = $status;
        }
        
        if ($priority) {
            $conditions[] = "m.priority = ?";
            $params[] = $priority;
        }
        
        if ($assignedTo) {
            $conditions[] = "m.assigned_to = ?";
            $params[] = $assignedTo;
        }
        
        if (!empty($conditions)) {
            $sql .= " AND " . implode(" AND ", $conditions);
        }
        
        $sql .= " ORDER BY 
                 CASE m.priority 
                     WHEN 'critical' THEN 1
                     WHEN 'high' THEN 2
                     WHEN 'medium' THEN 3
                     WHEN 'low' THEN 4
                 END,
                 m.created_at DESC";
        
        try {
            $result = $db->query($sql, $params);
            $tickets = $result->fetch_all(MYSQLI_ASSOC);
            
            // Parse images JSON for each ticket
            foreach ($tickets as &$ticket) {
                if ($ticket['images']) {
                    $ticket['images'] = json_decode($ticket['images'], true);
                }
            }
            
            echo json_encode(['success' => true, 'data' => $tickets]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}

function handlePostMaintenance() {
    global $db, $auth;
    
    $user = $auth->getCurrentUser();
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    $required = ['equipment_id', 'title', 'description', 'category'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            return;
        }
    }
    
    try {
        $db->getConnection()->begin_transaction();
        
        // Check if equipment exists
        $equipmentSql = "SELECT * FROM equipment WHERE id = ?";
        $equipmentResult = $db->query($equipmentSql, [$data['equipment_id']]);
        
        if ($equipmentResult->num_rows === 0) {
            throw new Exception("Equipment not found");
        }
        
        $equipment = $equipmentResult->fetch_assoc();
        
        // Update equipment status if needed
        if ($data['priority'] === 'critical' || $data['priority'] === 'high') {
            $updateSql = "UPDATE equipment SET status = 'under_maintenance' WHERE id = ?";
            $db->query($updateSql, [$data['equipment_id']]);
        }
        
        // Handle image uploads (in production)
        $images = [];
        if (isset($data['images']) && is_array($data['images'])) {
            $images = $data['images']; // Base64 images or URLs
        }
        
        // Insert maintenance ticket
        $ticketSql = "INSERT INTO maintenance_tickets 
                     (equipment_id, reported_by, title, description, 
                      priority, category, images, estimated_cost) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $ticketId = $db->insert($ticketSql, [
            $data['equipment_id'],
            $user['id'],
            $data['title'],
            $data['description'],
            $data['priority'] ?? 'medium',
            $data['category'],
            json_encode($images),
            $data['estimated_cost'] ?? null
        ]);
        
        // Log activity
        logActivity('CREATE', 'maintenance_tickets', $ticketId, null, $data);
        
        // Assign to appropriate technician based on lab type
        if ($equipment['lab_type'] !== 'all') {
            $techSql = "SELECT id FROM users 
                       WHERE lab_type = ? AND role = 'technician' 
                       AND is_active = 1 
                       ORDER BY RAND() LIMIT 1";
            $techResult = $db->query($techSql, [$equipment['lab_type']]);
            
            if ($techResult->num_rows > 0) {
                $tech = $techResult->fetch_assoc();
                $assignSql = "UPDATE maintenance_tickets SET assigned_to = ? WHERE id = ?";
                $db->query($assignSql, [$tech['id'], $ticketId]);
            }
        }
        
        $db->getConnection()->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Maintenance ticket created successfully',
            'ticket_id' => $ticketId
        ]);
        
    } catch (Exception $e) {
        $db->getConnection()->rollback();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handlePutMaintenance() {
    global $db, $auth;
    
    $user = $auth->getCurrentUser();
    $data = json_decode(file_get_contents('php://input'), true);
    $ticketId = $_GET['id'] ?? $data['id'] ?? null;
    
    if (!$ticketId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ticket ID required']);
        return;
    }
    
    try {
        // Check if ticket exists
        $checkSql = "SELECT m.*, e.lab_type FROM maintenance_tickets m 
                    JOIN equipment e ON m.equipment_id = e.id 
                    WHERE m.id = ?";
        $checkResult = $db->query($checkSql, [$ticketId]);
        
        if ($checkResult->num_rows === 0) {
            throw new Exception("Maintenance ticket not found");
        }
        
        $ticket = $checkResult->fetch_assoc();
        
        // Check permissions
        $canEdit = false;
        if ($user['role'] === 'admin' || 
            ($user['lab_type'] === $ticket['lab_type'] && 
             in_array($user['role'], ['medical_manager', 'software_manager', 'physics_manager', 'technician'])) ||
            $user['id'] === $ticket['reported_by']) {
            $canEdit = true;
        }
        
        if (!$canEdit) {
            throw new Exception("Insufficient permissions");
        }
        
        // Handle different actions
        $action = $data['action'] ?? 'update';
        
        switch ($action) {
            case 'assign':
                if (!in_array($user['role'], ['admin', 'medical_manager', 'software_manager', 'physics_manager'])) {
                    throw new Exception("Only managers can assign tickets");
                }
                
                $updateSql = "UPDATE maintenance_tickets SET assigned_to = ?, 
                             status = 'in_progress' 
                             WHERE id = ?";
                $db->query($updateSql, [$data['assigned_to'], $ticketId]);
                $message = "Ticket assigned to technician";
                break;
                
            case 'start':
                if ($user['id'] !== $ticket['assigned_to']) {
                    throw new Exception("Only assigned technician can start work");
                }
                
                $updateSql = "UPDATE maintenance_tickets SET status = 'in_progress' 
                             WHERE id = ?";
                $db->query($updateSql, [$ticketId]);
                $message = "Work started on ticket";
                break;
                
            case 'hold':
                if ($user['id'] !== $ticket['assigned_to'] && 
                    !in_array($user['role'], ['admin', 'medical_manager', 'software_manager', 'physics_manager'])) {
                    throw new Exception("Cannot put ticket on hold");
                }
                
                $updateSql = "UPDATE maintenance_tickets SET status = 'on_hold', 
                             resolution_notes = CONCAT(COALESCE(resolution_notes, ''), '\n', ?) 
                             WHERE id = ?";
                $db->query($updateSql, ["Put on hold: " . ($data['notes'] ?? ''), $ticketId]);
                $message = "Ticket put on hold";
                break;
                
            case 'resolve':
                if ($user['id'] !== $ticket['assigned_to'] && 
                    !in_array($user['role'], ['admin', 'medical_manager', 'software_manager', 'physics_manager'])) {
                    throw new Exception("Only assigned technician can resolve ticket");
                }
                
                $db->getConnection()->begin_transaction();
                
                $updateSql = "UPDATE maintenance_tickets 
                             SET status = 'resolved', 
                                 resolution_notes = ?,
                                 actual_cost = ?,
                                 resolved_at = NOW() 
                             WHERE id = ?";
                $db->query($updateSql, [
                    $data['resolution_notes'] ?? 'Resolved',
                    $data['actual_cost'] ?? null,
                    $ticketId
                ]);
                
                // Update equipment status back to operational
                $equipmentSql = "UPDATE equipment SET status = 'operational' 
                                WHERE id = ? AND status = 'under_maintenance'";
                $db->query($equipmentSql, [$ticket['equipment_id']]);
                
                $db->getConnection()->commit();
                $message = "Ticket resolved successfully";
                break;
                
            case 'close':
                if (!in_array($user['role'], ['admin', 'medical_manager', 'software_manager', 'physics_manager'])) {
                    throw new Exception("Only managers can close tickets");
                }
                
                $updateSql = "UPDATE maintenance_tickets SET status = 'closed' 
                             WHERE id = ? AND status = 'resolved'";
                $db->query($updateSql, [$ticketId]);
                $message = "Ticket closed";
                break;
                
            default:
                // Update ticket details
                $updates = [];
                $params = [];
                
                if (isset($data['title'])) {
                    $updates[] = "title = ?";
                    $params[] = $data['title'];
                }
                
                if (isset($data['description'])) {
                    $updates[] = "description = ?";
                    $params[] = $data['description'];
                }
                
                if (isset($data['priority'])) {
                    $updates[] = "priority = ?";
                    $params[] = $data['priority'];
                }
                
                if (isset($data['estimated_cost'])) {
                    $updates[] = "estimated_cost = ?";
                    $params[] = $data['estimated_cost'];
                }
                
                if (isset($data['resolution_notes'])) {
                    $updates[] = "resolution_notes = CONCAT(COALESCE(resolution_notes, ''), '\n', ?)";
                    $params[] = $data['resolution_notes'];
                }
                
                if (!empty($updates)) {
                    $updateSql = "UPDATE maintenance_tickets SET " . implode(", ", $updates) . " WHERE id = ?";
                    $params[] = $ticketId;
                    $db->query($updateSql, $params);
                    $message = "Ticket updated";
                } else {
                    $message = "No changes made";
                }
        }
        
        // Log activity
        logActivity('UPDATE', 'maintenance_tickets', $ticketId, null, $data);
        
        echo json_encode([
            'success' => true,
            'message' => $message
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleDeleteMaintenance() {
    global $db, $auth;
    
    $user = $auth->getCurrentUser();
    $ticketId = $_GET['id'] ?? null;
    
    if (!$ticketId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ticket ID required']);
        return;
    }
    
    try {
        // Check if ticket exists
        $checkSql = "SELECT * FROM maintenance_tickets WHERE id = ?";
        $checkResult = $db->query($checkSql, [$ticketId]);
        
        if ($checkResult->num_rows === 0) {
            throw new Exception("Maintenance ticket not found");
        }
        
        $ticket = $checkResult->fetch_assoc();
        
        // Check permissions
        if (!in_array($user['role'], ['admin', 'medical_manager', 'software_manager', 'physics_manager'])) {
            throw new Exception("Insufficient permissions");
        }
        
        // Only allow deletion of closed tickets
        if ($ticket['status'] !== 'closed') {
            throw new Exception("Cannot delete ticket with status: " . $ticket['status']);
        }
        
        // Delete ticket
        $deleteSql = "DELETE FROM maintenance_tickets WHERE id = ?";
        $db->query($deleteSql, [$ticketId]);
        
        // Log activity
        logActivity('DELETE', 'maintenance_tickets', $ticketId, $ticket, null);
        
        echo json_encode([
            'success' => true,
            'message' => 'Maintenance ticket deleted successfully'
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>