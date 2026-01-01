<?php
require_once 'config.php';

function sanitizeInput($input) {
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input);
    return $input;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';
    
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, strlen($characters) - 1)];
    }
    
    return $randomString;
}

function generateQRCode($data) {
    // In production, use a QR code library like phpqrcode
    // For now, return a placeholder
    $qrData = urlencode(json_encode($data));
    return "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . $qrData;
}

function formatDate($date, $format = 'Y-m-d H:i:s') {
    if (empty($date)) return '';
    $dateTime = new DateTime($date);
    return $dateTime->format($format);
}

function getEquipmentStatusBadge($status) {
    $badges = [
        'operational' => '<span class="badge badge-success">Operational</span>',
        'under_maintenance' => '<span class="badge badge-warning">Under Maintenance</span>',
        'out_of_service' => '<span class="badge badge-danger">Out of Service</span>',
        'retired' => '<span class="badge badge-secondary">Retired</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge badge-secondary">Unknown</span>';
}

function getPriorityBadge($priority) {
    $badges = [
        'low' => '<span class="badge badge-info">Low</span>',
        'medium' => '<span class="badge badge-warning">Medium</span>',
        'high' => '<span class="badge badge-danger">High</span>',
        'critical' => '<span class="badge badge-dark">Critical</span>'
    ];
    
    return $badges[$priority] ?? '<span class="badge badge-secondary">Unknown</span>';
}

function logActivity($action, $tableName, $recordId, $oldValues = null, $newValues = null) {
    global $db;
    
    $userId = $_SESSION['user_id'] ?? null;
    $ipAddress = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    
    $sql = "INSERT INTO activity_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    try {
        $oldValuesJson = $oldValues ? json_encode($oldValues) : null;
        $newValuesJson = $newValues ? json_encode($newValues) : null;
        
        $db->insert($sql, [
            $userId,
            $action,
            $tableName,
            $recordId,
            $oldValuesJson,
            $newValuesJson,
            $ipAddress,
            $userAgent
        ]);
    } catch (Exception $e) {
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

function sendEmail($to, $subject, $message) {
    // In production, use PHPMailer or similar
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: ' . APP_NAME . ' <no-reply@injibara.edu.et>' . "\r\n";
    
    return mail($to, $subject, $message, $headers);
}

function getDashboardStats($labType = null) {
    global $db;
    
    $stats = [
        'total_equipment' => 0,
        'operational' => 0,
        'under_maintenance' => 0,
        'today_bookings' => 0,
        'pending_tickets' => 0,
        'low_stock' => 0
    ];
    
    try {
        // Equipment stats
        $equipmentSql = "SELECT status, COUNT(*) as count FROM equipment";
        if ($labType) {
            $equipmentSql .= " WHERE lab_type = ? GROUP BY status";
            $result = $db->query($equipmentSql, [$labType]);
        } else {
            $equipmentSql .= " GROUP BY status";
            $result = $db->query($equipmentSql);
        }
        
        while ($row = $result->fetch_assoc()) {
            $stats['total_equipment'] += $row['count'];
            
            if ($row['status'] === 'operational') {
                $stats['operational'] = $row['count'];
            } elseif ($row['status'] === 'under_maintenance') {
                $stats['under_maintenance'] = $row['count'];
            }
        }
        
        // Today's bookings
        $bookingSql = "SELECT COUNT(*) as count FROM bookings 
                      WHERE DATE(start_time) = CURDATE() AND status IN ('approved', 'active')";
        if ($labType) {
            $bookingSql .= " AND equipment_id IN (SELECT id FROM equipment WHERE lab_type = ?)";
            $result = $db->query($bookingSql, [$labType]);
        } else {
            $result = $db->query($bookingSql);
        }
        
        $stats['today_bookings'] = $result->fetch_assoc()['count'];
        
        // Pending maintenance tickets
        $ticketSql = "SELECT COUNT(*) as count FROM maintenance_tickets WHERE status = 'open'";
        if ($labType) {
            $ticketSql .= " AND equipment_id IN (SELECT id FROM equipment WHERE lab_type = ?)";
            $result = $db->query($ticketSql, [$labType]);
        } else {
            $result = $db->query($ticketSql);
        }
        
        $stats['pending_tickets'] = $result->fetch_assoc()['count'];
        
        // Low stock items
        $stockSql = "SELECT COUNT(*) as count FROM consumables WHERE quantity < min_quantity";
        if ($labType) {
            $stockSql .= " AND lab_type = ?";
            $result = $db->query($stockSql, [$labType]);
        } else {
            $result = $db->query($stockSql);
        }
        
        $stats['low_stock'] = $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Error getting dashboard stats: " . $e->getMessage());
    }
    
    return $stats;
}
?>