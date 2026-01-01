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
        handleGetRequest();
        break;
    case 'POST':
        handlePostRequest();
        break;
    case 'PUT':
        handlePutRequest();
        break;
    case 'DELETE':
        handleDeleteRequest();
        break;
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

function handleGetRequest() {
    global $db, $auth;
    
    $user = $auth->getCurrentUser();
    $labType = $_GET['lab_type'] ?? $user['lab_type'];
    $id = $_GET['id'] ?? null;
    
    if ($id) {
        // Get single equipment
        $sql = "SELECT e.*, u.full_name as created_by_name 
                FROM equipment e 
                LEFT JOIN users u ON e.created_by = u.id 
                WHERE e.id = ?";
        
        try {
            $result = $db->query($sql, [$id]);
            $equipment = $result->fetch_assoc();
            
            if (!$equipment) {
                echo json_encode(['success' => false, 'message' => 'Equipment not found']);
                return;
            }
            
            // Get lab-specific details
            $detailsTable = $equipment['lab_type'] . '_equipment_details';
            $detailsSql = "SELECT * FROM $detailsTable WHERE equipment_id = ?";
            $detailsResult = $db->query($detailsSql, [$id]);
            $equipment['details'] = $detailsResult->fetch_assoc() ?? [];
            
            echo json_encode(['success' => true, 'data' => $equipment]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    } else {
        // Get equipment list with filters
        $sql = "SELECT e.*, u.full_name as created_by_name 
                FROM equipment e 
                LEFT JOIN users u ON e.created_by = u.id 
                WHERE 1=1";
        
        $params = [];
        $conditions = [];
        
        if ($labType !== 'all') {
            $conditions[] = "e.lab_type = ?";
            $params[] = $labType;
        }
        
        if (isset($_GET['status'])) {
            $conditions[] = "e.status = ?";
            $params[] = $_GET['status'];
        }
        
        if (isset($_GET['category'])) {
            $conditions[] = "e.category = ?";
            $params[] = $_GET['category'];
        }
        
        if (isset($_GET['search'])) {
            $conditions[] = "(e.name LIKE ? OR e.serial_number LIKE ? OR e.manufacturer LIKE ?)";
            $searchTerm = "%{$_GET['search']}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if (!empty($conditions)) {
            $sql .= " AND " . implode(" AND ", $conditions);
        }
        
        $sql .= " ORDER BY e.created_at DESC";
        
        try {
            $result = $db->query($sql, $params);
            $equipment = $result->fetch_all(MYSQLI_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $equipment]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}

function handlePostRequest() {
    global $db, $auth;
    
    $user = $auth->getCurrentUser();
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    $required = ['serial_number', 'name', 'lab_type', 'category'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            return;
        }
    }
    
    try {
        $db->getConnection()->begin_transaction();
        
        // Check if serial number exists
        $checkSql = "SELECT id FROM equipment WHERE serial_number = ?";
        $checkResult = $db->query($checkSql, [$data['serial_number']]);
        
        if ($checkResult->num_rows > 0) {
            throw new Exception("Equipment with this serial number already exists");
        }
        
        // Generate QR code
        $qrData = [
            'id' => uniqid(),
            'serial' => $data['serial_number'],
            'name' => $data['name'],
            'lab' => $data['lab_type'],
            'timestamp' => time()
        ];
        $qrCode = generateQRCode($qrData);
        
        // Insert equipment
        $equipmentSql = "INSERT INTO equipment (serial_number, name, lab_type, category, manufacturer, 
                         model, purchase_date, purchase_cost, warranty_until, status, location, 
                         qr_code, description, created_by) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $equipmentId = $db->insert($equipmentSql, [
            $data['serial_number'],
            $data['name'],
            $data['lab_type'],
            $data['category'],
            $data['manufacturer'] ?? null,
            $data['model'] ?? null,
            $data['purchase_date'] ?? null,
            $data['purchase_cost'] ?? null,
            $data['warranty_until'] ?? null,
            $data['status'] ?? 'operational',
            $data['location'] ?? null,
            $qrCode,
            $data['description'] ?? null,
            $user['id']
        ]);
        
        // Insert lab-specific details
        $details = $data['details'] ?? [];
        switch ($data['lab_type']) {
            case 'medical':
                $detailsSql = "INSERT INTO medical_equipment_details 
                              (equipment_id, calibration_due_date, last_calibration_date, 
                               certification_number, bio_safety_level, temperature_range, 
                               speed_rpm, requires_cleaning_log) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $db->query($detailsSql, [
                    $equipmentId,
                    $details['calibration_due_date'] ?? null,
                    $details['last_calibration_date'] ?? null,
                    $details['certification_number'] ?? null,
                    $details['bio_safety_level'] ?? null,
                    $details['temperature_range'] ?? null,
                    $details['speed_rpm'] ?? null,
                    $details['requires_cleaning_log'] ?? false
                ]);
                break;
                
            case 'software':
                $detailsSql = "INSERT INTO software_equipment_details 
                              (equipment_id, operating_system, cpu, ram_gb, storage_gb, 
                               gpu_model, mac_address, ip_address, installed_software, requires_vpn) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $db->query($detailsSql, [
                    $equipmentId,
                    $details['operating_system'] ?? null,
                    $details['cpu'] ?? null,
                    $details['ram_gb'] ?? null,
                    $details['storage_gb'] ?? null,
                    $details['gpu_model'] ?? null,
                    $details['mac_address'] ?? null,
                    $details['ip_address'] ?? null,
                    json_encode($details['installed_software'] ?? []),
                    $details['requires_vpn'] ?? false
                ]);
                break;
                
            case 'physics':
                $detailsSql = "INSERT INTO physics_equipment_details 
                              (equipment_id, max_voltage_v, max_current_a, frequency_range_hz, 
                               wavelength_nm, power_output_w, requires_safety_training, 
                               last_safety_check, interlock_functional) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $db->query($detailsSql, [
                    $equipmentId,
                    $details['max_voltage_v'] ?? null,
                    $details['max_current_a'] ?? null,
                    $details['frequency_range_hz'] ?? null,
                    $details['wavelength_nm'] ?? null,
                    $details['power_output_w'] ?? null,
                    $details['requires_safety_training'] ?? true,
                    $details['last_safety_check'] ?? null,
                    $details['interlock_functional'] ?? true
                ]);
                break;
        }
        
        // Log activity
        logActivity('CREATE', 'equipment', $equipmentId, null, $data);
        
        $db->getConnection()->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Equipment created successfully',
            'equipment_id' => $equipmentId,
            'qr_code' => $qrCode
        ]);
        
    } catch (Exception $e) {
        $db->getConnection()->rollback();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// Similar handlers for PUT and DELETE
?>