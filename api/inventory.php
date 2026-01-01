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
        handleGetInventory();
        break;
    case 'POST':
        handlePostInventory();
        break;
    case 'PUT':
        handlePutInventory();
        break;
    case 'DELETE':
        handleDeleteInventory();
        break;
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

function handleGetInventory() {
    global $db, $auth;
    
    $user = $auth->getCurrentUser();
    $id = $_GET['id'] ?? null;
    $type = $_GET['type'] ?? 'consumables'; // consumables or licenses
    $labType = $_GET['lab_type'] ?? $user['lab_type'];
    $category = $_GET['category'] ?? null;
    $lowStock = $_GET['low_stock'] ?? false;
    $expiring = $_GET['expiring'] ?? false;
    
    if ($type === 'consumables') {
        handleGetConsumables($id, $labType, $category, $lowStock, $expiring);
    } elseif ($type === 'licenses') {
        handleGetLicenses($id, $labType);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid inventory type']);
    }
}

function handleGetConsumables($id, $labType, $category, $lowStock, $expiring) {
    global $db;
    
    if ($id) {
        // Get single consumable
        $sql = "SELECT * FROM consumables WHERE id = ?";
        
        try {
            $result = $db->query($sql, [$id]);
            $consumable = $result->fetch_assoc();
            
            if (!$consumable) {
                echo json_encode(['success' => false, 'message' => 'Consumable not found']);
                return;
            }
            
            echo json_encode(['success' => true, 'data' => $consumable]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    } else {
        // Get consumables list with filters
        $sql = "SELECT * FROM consumables WHERE lab_type = ?";
        $params = [$labType];
        $conditions = [];
        
        if ($category) {
            $conditions[] = "category = ?";
            $params[] = $category;
        }
        
        if ($lowStock) {
            $conditions[] = "quantity < min_quantity";
        }
        
        if ($expiring) {
            $conditions[] = "expiry_date IS NOT NULL AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        }
        
        if (!empty($conditions)) {
            $sql .= " AND " . implode(" AND ", $conditions);
        }
        
        $sql .= " ORDER BY 
                 CASE WHEN quantity < min_quantity THEN 1 ELSE 2 END,
                 expiry_date ASC,
                 name ASC";
        
        try {
            $result = $db->query($sql, $params);
            $consumables = $result->fetch_all(MYSQLI_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $consumables]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}

function handleGetLicenses($id, $labType) {
    global $db;
    
    if ($id) {
        // Get single license
        $sql = "SELECT * FROM software_licenses WHERE id = ?";
        
        try {
            $result = $db->query($sql, [$id]);
            $license = $result->fetch_assoc();
            
            if (!$license) {
                echo json_encode(['success' => false, 'message' => 'License not found']);
                return;
            }
            
            // Decrypt license key (in production)
            // $license['license_key'] = decrypt($license['license_key']);
            
            echo json_encode(['success' => true, 'data' => $license]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    } else {
        // Get licenses list
        $sql = "SELECT * FROM software_licenses WHERE lab_type = ? ORDER BY renewal_date ASC";
        
        try {
            $result = $db->query($sql, [$labType]);
            $licenses = $result->fetch_all(MYSQLI_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $licenses]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}

function handlePostInventory() {
    global $db, $auth;
    
    $user = $auth->getCurrentUser();
    $data = json_decode(file_get_contents('php://input'), true);
    $type = $_GET['type'] ?? 'consumables';
    
    if ($type === 'consumables') {
        handlePostConsumable($data);
    } elseif ($type === 'licenses') {
        handlePostLicense($data);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid inventory type']);
    }
}

function handlePostConsumable($data) {
    global $db, $auth;
    
    // Validate required fields
    $required = ['name', 'category', 'quantity', 'unit'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            return;
        }
    }
    
    try {
        // Insert consumable
        $sql = "INSERT INTO consumables 
               (name, lab_type, category, quantity, unit, min_quantity, 
                supplier, lot_number, expiry_date, storage_conditions, unit_cost) 
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $consumableId = $db->insert($sql, [
            $data['name'],
            $data['lab_type'] ?? 'medical',
            $data['category'],
            $data['quantity'],
            $data['unit'],
            $data['min_quantity'] ?? 10,
            $data['supplier'] ?? null,
            $data['lot_number'] ?? null,
            $data['expiry_date'] ?? null,
            $data['storage_conditions'] ?? null,
            $data['unit_cost'] ?? null
        ]);
        
        // Log activity
        logActivity('CREATE', 'consumables', $consumableId, null, $data);
        
        echo json_encode([
            'success' => true,
            'message' => 'Consumable added successfully',
            'consumable_id' => $consumableId
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handlePostLicense($data) {
    global $db, $auth;
    
    // Validate required fields
    $required = ['software_name', 'license_key', 'seats_available'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            return;
        }
    }
    
    try {
        // Encrypt license key (in production)
        // $encryptedKey = encrypt($data['license_key']);
        
        // Insert license
        $sql = "INSERT INTO software_licenses 
               (software_name, lab_type, license_key, version, seats_available, 
                vendor, purchase_date, renewal_date, cost, is_subscription) 
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $licenseId = $db->insert($sql, [
            $data['software_name'],
            $data['lab_type'] ?? 'software',
            $data['license_key'], // Use encrypted key in production
            $data['version'] ?? null,
            $data['seats_available'],
            $data['vendor'] ?? null,
            $data['purchase_date'] ?? null,
            $data['renewal_date'] ?? null,
            $data['cost'] ?? null,
            $data['is_subscription'] ?? false
        ]);
        
        // Log activity
        logActivity('CREATE', 'software_licenses', $licenseId, null, $data);
        
        echo json_encode([
            'success' => true,
            'message' => 'Software license added successfully',
            'license_id' => $licenseId
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handlePutInventory() {
    global $db, $auth;
    
    $user = $auth->getCurrentUser();
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $_GET['id'] ?? $data['id'] ?? null;
    $type = $_GET['type'] ?? 'consumables';
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID required']);
        return;
    }
    
    if ($type === 'consumables') {
        handlePutConsumable($id, $data);
    } elseif ($type === 'licenses') {
        handlePutLicense($id, $data);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid inventory type']);
    }
}

function handlePutConsumable($id, $data) {
    global $db;
    
    try {
        // Check if consumable exists
        $checkSql = "SELECT * FROM consumables WHERE id = ?";
        $checkResult = $db->query($checkSql, [$id]);
        
        if ($checkResult->num_rows === 0) {
            throw new Exception("Consumable not found");
        }
        
        $oldData = $checkResult->fetch_assoc();
        
        // Handle different actions
        $action = $data['action'] ?? 'update';
        
        if ($action === 'use') {
            // Record usage
            $quantityUsed = $data['quantity'] ?? 1;
            $purpose = $data['purpose'] ?? 'General use';
            
            if ($quantityUsed > $oldData['quantity']) {
                throw new Exception("Insufficient stock");
            }
            
            // Update quantity
            $updateSql = "UPDATE consumables SET quantity = quantity - ? WHERE id = ?";
            $db->query($updateSql, [$quantityUsed, $id]);
            
            // Record usage log
            $logSql = "INSERT INTO consumable_usage (consumable_id, user_id, quantity_used, purpose) 
                      VALUES (?, ?, ?, ?)";
            $db->query($logSql, [$id, $data['user_id'] ?? null, $quantityUsed, $purpose]);
            
            $message = "Usage recorded successfully";
            
        } elseif ($action === 'restock') {
            // Restock consumable
            $quantityAdded = $data['quantity'] ?? 0;
            
            $updateSql = "UPDATE consumables SET quantity = quantity + ? WHERE id = ?";
            $db->query($updateSql, [$quantityAdded, $id]);
            
            $message = "Restocked successfully";
            
        } else {
            // Update consumable details
            $updates = [];
            $params = [];
            
            $fields = ['name', 'category', 'quantity', 'unit', 'min_quantity', 
                      'supplier', 'lot_number', 'expiry_date', 'storage_conditions', 'unit_cost'];
            
            foreach ($fields as $field) {
                if (isset($data[$field])) {
                    $updates[] = "$field = ?";
                    $params[] = $data[$field];
                }
            }
            
            if (!empty($updates)) {
                $updateSql = "UPDATE consumables SET " . implode(", ", $updates) . " WHERE id = ?";
                $params[] = $id;
                $db->query($updateSql, $params);
                $message = "Consumable updated successfully";
            } else {
                $message = "No changes made";
            }
        }
        
        // Log activity
        logActivity('UPDATE', 'consumables', $id, $oldData, $data);
        
        echo json_encode([
            'success' => true,
            'message' => $message
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handlePutLicense($id, $data) {
    global $db;
    
    try {
        // Check if license exists
        $checkSql = "SELECT * FROM software_licenses WHERE id = ?";
        $checkResult = $db->query($checkSql, [$id]);
        
        if ($checkResult->num_rows === 0) {
            throw new Exception("License not found");
        }
        
        $oldData = $checkResult->fetch_assoc();
        
        // Handle different actions
        $action = $data['action'] ?? 'update';
        
        if ($action === 'allocate') {
            // Allocate a seat
            if ($oldData['seats_used'] >= $oldData['seats_available']) {
                throw new Exception("No available seats");
            }
            
            $updateSql = "UPDATE software_licenses SET seats_used = seats_used + 1 WHERE id = ?";
            $db->query($updateSql, [$id]);
            
            $message = "Seat allocated successfully";
            
        } elseif ($action === 'release') {
            // Release a seat
            if ($oldData['seats_used'] <= 0) {
                throw new Exception("No seats in use");
            }
            
            $updateSql = "UPDATE software_licenses SET seats_used = seats_used - 1 WHERE id = ?";
            $db->query($updateSql, [$id]);
            
            $message = "Seat released successfully";
            
        } else {
            // Update license details
            $updates = [];
            $params = [];
            
            $fields = ['software_name', 'version', 'seats_available', 
                      'vendor', 'renewal_date', 'cost', 'is_subscription'];
            
            foreach ($fields as $field) {
                if (isset($data[$field])) {
                    $updates[] = "$field = ?";
                    $params[] = $data[$field];
                }
            }
            
            // Handle license key separately (encrypt in production)
            if (isset($data['license_key'])) {
                $updates[] = "license_key = ?";
                $params[] = $data['license_key']; // Use encrypted key in production
            }
            
            if (!empty($updates)) {
                $updateSql = "UPDATE software_licenses SET " . implode(", ", $updates) . " WHERE id = ?";
                $params[] = $id;
                $db->query($updateSql, $params);
                $message = "License updated successfully";
            } else {
                $message = "No changes made";
            }
        }
        
        // Log activity
        logActivity('UPDATE', 'software_licenses', $id, $oldData, $data);
        
        echo json_encode([
            'success' => true,
            'message' => $message
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleDeleteInventory() {
    global $db, $auth;
    
    $user = $auth->getCurrentUser();
    $id = $_GET['id'] ?? null;
    $type = $_GET['type'] ?? 'consumables';
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID required']);
        return;
    }
    
    if (!in_array($user['role'], ['admin', 'medical_manager', 'software_manager', 'physics_manager'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Insufficient permissions']);
        return;
    }
    
    if ($type === 'consumables') {
        handleDeleteConsumable($id);
    } elseif ($type === 'licenses') {
        handleDeleteLicense($id);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid inventory type']);
    }
}

function handleDeleteConsumable($id) {
    global $db;
    
    try {
        // Check if consumable exists
        $checkSql = "SELECT * FROM consumables WHERE id = ?";
        $checkResult = $db->query($checkSql, [$id]);
        
        if ($checkResult->num_rows === 0) {
            throw new Exception("Consumable not found");
        }
        
        $consumable = $checkResult->fetch_assoc();
        
        // Delete consumable
        $deleteSql = "DELETE FROM consumables WHERE id = ?";
        $db->query($deleteSql, [$id]);
        
        // Log activity
        logActivity('DELETE', 'consumables', $id, $consumable, null);
        
        echo json_encode([
            'success' => true,
            'message' => 'Consumable deleted successfully'
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleDeleteLicense($id) {
    global $db;
    
    try {
        // Check if license exists
        $checkSql = "SELECT * FROM software_licenses WHERE id = ?";
        $checkResult = $db->query($checkSql, [$id]);
        
        if ($checkResult->num_rows === 0) {
            throw new Exception("License not found");
        }
        
        $license = $checkResult->fetch_assoc();
        
        // Delete license
        $deleteSql = "DELETE FROM software_licenses WHERE id = ?";
        $db->query($deleteSql, [$id]);
        
        // Log activity
        logActivity('DELETE', 'software_licenses', $id, $license, null);
        
        echo json_encode([
            'success' => true,
            'message' => 'License deleted successfully'
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>