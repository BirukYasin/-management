<?php
require_once 'config.php';
require_once 'db.php';
require_once 'functions.php';

class Auth {
    private $db;
    private $sessionTimeout = 3600; // 1 hour
    
    public function __construct() {
        $this->db = new Database();
        $this->startSession();
    }
    
    private function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Check for session timeout
        if (isset($_SESSION['last_activity']) && 
            (time() - $_SESSION['last_activity'] > $this->sessionTimeout)) {
            $this->logout();
            return;
        }
        
        $_SESSION['last_activity'] = time();
    }
    
    public function login($username, $password, $remember = false) {
        try {
            // Check if user exists
            $sql = "SELECT u.*, r.name as role_name 
                    FROM users u 
                    LEFT JOIN roles r ON u.role = r.code 
                    WHERE u.username = ? AND u.is_active = 1";
            
            $result = $this->db->query($sql, [$username]);
            
            if ($result->num_rows === 0) {
                $this->logLoginAttempt($username, false, 'User not found');
                return ['success' => false, 'message' => 'Invalid credentials'];
            }
            
            $user = $result->fetch_assoc();
            
            // Verify password
            if (!password_verify($password, $user['password'])) {
                $this->logLoginAttempt($username, false, 'Invalid password', $user['id']);
                return ['success' => false, 'message' => 'Invalid credentials'];
            }
            
            // Check if password needs rehash
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $this->db->query("UPDATE users SET password = ? WHERE id = ?", [$newHash, $user['id']]);
            }
            
            // Update last login
            $this->db->query("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);
            
            // Set session data
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['lab_type'] = $user['lab_type'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['permissions'] = $this->getUserPermissions($user['id']);
            
            // Set remember me cookie if requested
            if ($remember) {
                $token = bin2hex(random_bytes(32));
                $expiry = time() + (30 * 24 * 60 * 60); // 30 days
                
                $this->db->query(
                    "INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (?, ?, ?)",
                    [$user['id'], $token, date('Y-m-d H:i:s', $expiry)]
                );
                
                setcookie('remember_token', $token, $expiry, '/', '', true, true);
            }
            
            // Log successful login
            $this->logLoginAttempt($username, true, 'Success', $user['id']);
            
            return [
                'success' => true,
                'message' => 'Login successful',
                'user' => $user
            ];
            
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error occurred'];
        }
    }
    
    public function register($userData, $isAdminCreation = false) {
        try {
            // Validate required fields
            $required = ['username', 'email', 'password', 'full_name', 'role', 'lab_type'];
            foreach ($required as $field) {
                if (empty($userData[$field])) {
                    return ['success' => false, 'message' => "Missing required field: $field"];
                }
            }
            
            // Check if username already exists
            $checkSql = "SELECT id FROM users WHERE username = ? OR email = ?";
            $checkResult = $this->db->query($checkSql, [$userData['username'], $userData['email']]);
            
            if ($checkResult->num_rows > 0) {
                return ['success' => false, 'message' => 'Username or email already exists'];
            }
            
            // Hash password
            $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);
            
            // Insert user
            $sql = "INSERT INTO users (username, email, password, full_name, role, lab_type, 
                    employee_id, department, phone, notes, is_active, email_notifications) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $userId = $this->db->insert($sql, [
                $userData['username'],
                $userData['email'],
                $hashedPassword,
                $userData['full_name'],
                $userData['role'],
                $userData['lab_type'],
                $userData['employee_id'] ?? null,
                $userData['department'] ?? null,
                $userData['phone'] ?? null,
                $userData['notes'] ?? null,
                $isAdminCreation ? 1 : ($userData['is_active'] ?? 1),
                $userData['email_notifications'] ?? 1
            ]);
            
            // Send welcome email if not admin creation
            if (!$isAdminCreation && isset($userData['email_notifications']) && $userData['email_notifications']) {
                $this->sendWelcomeEmail($userData['email'], $userData['full_name']);
            }
            
            // Log activity
            logActivity('CREATE', 'users', $userId, null, [
                'username' => $userData['username'],
                'role' => $userData['role']
            ]);
            
            return [
                'success' => true,
                'message' => 'Registration successful',
                'user_id' => $userId
            ];
            
        } catch (Exception $e) {
            error_log("Registration error: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error occurred'];
        }
    }
    
    public function logout() {
        // Remove remember token
        if (isset($_COOKIE['remember_token'])) {
            $this->db->query("DELETE FROM remember_tokens WHERE token = ?", [$_COOKIE['remember_token']]);
            setcookie('remember_token', '', time() - 3600, '/');
        }
        
        // Clear session data
        $_SESSION = [];
        
        // Destroy session
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        
        return true;
    }
    
    public function isLoggedIn() {
        // Check session
        if (isset($_SESSION['user_id'])) {
            return true;
        }
        
        // Check remember token
        if (isset($_COOKIE['remember_token'])) {
            return $this->loginWithRememberToken($_COOKIE['remember_token']);
        }
        
        return false;
    }
    
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        if (!isset($_SESSION['user_details'])) {
            $sql = "SELECT u.*, r.name as role_name 
                    FROM users u 
                    LEFT JOIN roles r ON u.role = r.code 
                    WHERE u.id = ?";
            
            $result = $this->db->query($sql, [$_SESSION['user_id']]);
            $_SESSION['user_details'] = $result->fetch_assoc();
        }
        
        return $_SESSION['user_details'];
    }
    
    public function hasPermission($permissionCode) {
        if (!isset($_SESSION['permissions'])) {
            $_SESSION['permissions'] = $this->getUserPermissions($_SESSION['user_id']);
        }
        
        return in_array($permissionCode, $_SESSION['permissions']);
    }
    
    public function getUserPermissions($userId) {
        $sql = "SELECT p.code 
                FROM permissions p 
                JOIN user_permissions up ON p.id = up.permission_id 
                WHERE up.user_id = ?
                UNION
                SELECT p.code 
                FROM permissions p 
                JOIN role_permissions rp ON p.id = rp.permission_id 
                JOIN users u ON rp.role_id = (SELECT id FROM roles WHERE code = u.role)
                WHERE u.id = ?";
        
        $result = $this->db->query($sql, [$userId, $userId]);
        $permissions = [];
        
        while ($row = $result->fetch_assoc()) {
            $permissions[] = $row['code'];
        }
        
        return $permissions;
    }
    
    public function getDashboardUrl($role, $labType) {
        $basePath = APP_URL;
        
        switch ($role) {
            case 'admin':
                return "$basePath/admin/index.php";
            case 'medical_manager':
                return "$basePath/dashboard/medical/index.php";
            case 'software_manager':
                return "$basePath/dashboard/software/index.php";
            case 'physics_manager':
                return "$basePath/dashboard/physics/index.php";
            case 'technician':
                if ($labType === 'medical') return "$basePath/dashboard/medical/index.php";
                if ($labType === 'software') return "$basePath/dashboard/software/index.php";
                if ($labType === 'physics') return "$basePath/dashboard/physics/index.php";
                return "$basePath/dashboard/index.php";
            case 'researcher':
            case 'student':
                return "$basePath/dashboard/index.php";
            default:
                return "$basePath/index.php";
        }
    }
    
    public function updateUser($userId, $updateData) {
        try {
            $fields = [];
            $params = [];
            
            $allowedFields = [
                'full_name', 'email', 'username', 'role', 'lab_type',
                'employee_id', 'department', 'phone', 'notes',
                'is_active', 'email_notifications'
            ];
            
            foreach ($allowedFields as $field) {
                if (isset($updateData[$field])) {
                    $fields[] = "$field = ?";
                    $params[] = $updateData[$field];
                }
            }
            
            // Handle password update separately
            if (isset($updateData['password'])) {
                $hashedPassword = password_hash($updateData['password'], PASSWORD_DEFAULT);
                $fields[] = "password = ?";
                $params[] = $hashedPassword;
            }
            
            if (empty($fields)) {
                return ['success' => false, 'message' => 'No fields to update'];
            }
            
            $fields[] = "updated_at = NOW()";
            $params[] = $userId;
            
            $sql = "UPDATE users SET " . implode(", ", $fields) . " WHERE id = ?";
            $this->db->query($sql, $params);
            
            // Clear cached user details in session if updating current user
            if ($userId == ($_SESSION['user_id'] ?? null)) {
                unset($_SESSION['user_details']);
            }
            
            return ['success' => true, 'message' => 'User updated successfully'];
            
        } catch (Exception $e) {
            error_log("Update user error: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error occurred'];
        }
    }
    
    public function sendPasswordReset($email) {
        try {
            // Check if user exists
            $sql = "SELECT id, full_name FROM users WHERE email = ? AND is_active = 1";
            $result = $this->db->query($sql, [$email]);
            
            if ($result->num_rows === 0) {
                return ['success' => false, 'message' => 'User not found'];
            }
            
            $user = $result->fetch_assoc();
            
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expiry = time() + (2 * 60 * 60); // 2 hours
            
            // Store token
            $this->db->query(
                "INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)",
                [$user['id'], $token, date('Y-m-d H:i:s', $expiry)]
            );
            
            // Send reset email
            $resetLink = APP_URL . "/reset_password.php?token=" . $token;
            $subject = "Password Reset Request - " . APP_NAME;
            $message = "
                <h2>Password Reset Request</h2>
                <p>Hello {$user['full_name']},</p>
                <p>You have requested to reset your password. Click the link below to proceed:</p>
                <p><a href='$resetLink'>Reset Password</a></p>
                <p>This link will expire in 2 hours.</p>
                <p>If you didn't request this, please ignore this email.</p>
            ";
            
            if ($this->sendEmail($email, $subject, $message)) {
                return ['success' => true, 'message' => 'Reset email sent successfully'];
            } else {
                return ['success' => false, 'message' => 'Failed to send reset email'];
            }
            
        } catch (Exception $e) {
            error_log("Password reset error: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error occurred'];
        }
    }
    
    public function resetPassword($token, $newPassword) {
        try {
            // Validate token
            $sql = "SELECT pr.*, u.id as user_id 
                    FROM password_resets pr 
                    JOIN users u ON pr.user_id = u.id 
                    WHERE pr.token = ? AND pr.expires_at > NOW() AND pr.used = 0";
            
            $result = $this->db->query($sql, [$token]);
            
            if ($result->num_rows === 0) {
                return ['success' => false, 'message' => 'Invalid or expired token'];
            }
            
            $resetData = $result->fetch_assoc();
            
            // Update password
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $this->db->query("UPDATE users SET password = ? WHERE id = ?", [$hashedPassword, $resetData['user_id']]);
            
            // Mark token as used
            $this->db->query("UPDATE password_resets SET used = 1 WHERE id = ?", [$resetData['id']]);
            
            // Invalidate all existing sessions
            $this->db->query("DELETE FROM sessions WHERE user_id = ?", [$resetData['user_id']]);
            $this->db->query("DELETE FROM remember_tokens WHERE user_id = ?", [$resetData['user_id']]);
            
            return ['success' => true, 'message' => 'Password reset successfully'];
            
        } catch (Exception $e) {
            error_log("Password reset error: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error occurred'];
        }
    }
    
    private function loginWithRememberToken($token) {
        try {
            $sql = "SELECT rt.*, u.* 
                    FROM remember_tokens rt 
                    JOIN users u ON rt.user_id = u.id 
                    WHERE rt.token = ? AND rt.expires_at > NOW() AND u.is_active = 1";
            
            $result = $this->db->query($sql, [$token]);
            
            if ($result->num_rows === 0) {
                return false;
            }
            
            $data = $result->fetch_assoc();
            
            // Set session
            $_SESSION['user_id'] = $data['user_id'];
            $_SESSION['username'] = $data['username'];
            $_SESSION['role'] = $data['role'];
            $_SESSION['lab_type'] = $data['lab_type'];
            $_SESSION['full_name'] = $data['full_name'];
            
            // Update last login
            $this->db->query("UPDATE users SET last_login = NOW() WHERE id = ?", [$data['user_id']]);
            
            return true;
            
        } catch (Exception $e) {
            error_log("Remember token login error: " . $e->getMessage());
            return false;
        }
    }
    
    private function logLoginAttempt($username, $success, $reason, $userId = null) {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            
            $sql = "INSERT INTO login_history (username, user_id, success, reason, ip_address, user_agent) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            
            $this->db->query($sql, [$username, $userId, $success ? 1 : 0, $reason, $ip, $userAgent]);
            
        } catch (Exception $e) {
            error_log("Failed to log login attempt: " . $e->getMessage());
        }
    }
    
    private function sendWelcomeEmail($email, $name) {
        $subject = "Welcome to " . APP_NAME;
        $message = "
            <h2>Welcome to " . APP_NAME . "!</h2>
            <p>Hello $name,</p>
            <p>Your account has been successfully created. You can now log in to the system.</p>
            <p><a href='" . APP_URL . "/login.php'>Login to your account</a></p>
            <p>If you have any questions, please contact the system administrator.</p>
            <p>Best regards,<br>" . APP_NAME . " Team</p>
        ";
        
        return $this->sendEmail($email, $subject, $message);
    }
    
    private function sendEmail($to, $subject, $body) {
        // In production, use PHPMailer or similar library
        // This is a simplified version for demonstration
        
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=utf-8',
            'From: ' . APP_EMAIL,
            'Reply-To: ' . APP_EMAIL,
            'X-Mailer: PHP/' . phpversion()
        ];
        
        return mail($to, $subject, $body, implode("\r\n", $headers));
    }
}

// Create auth instance
$auth = new Auth();

// Helper function to check permissions
function requirePermission($permission, $labType = null) {
    global $auth;
    
    if (!$auth->isLoggedIn()) {
        header('Location: ../login.php');
        exit();
    }
    
    $user = $auth->getCurrentUser();
    
    // Check if user has permission
    if (!$auth->hasPermission($permission)) {
        // Check role-based access
        if ($user['role'] === 'admin') {
            return; // Admin has all permissions
        }
        
        // Check lab-specific access
        if ($labType && $user['lab_type'] !== $labType && $user['lab_type'] !== 'all') {
            header('HTTP/1.0 403 Forbidden');
            die('Access denied: You do not have permission to access this lab.');
        }
        
        // Check if role has access
        $rolePermissions = [
            'medical_manager' => ['manage_medical_equipment', 'view_medical_reports'],
            'software_manager' => ['manage_software_equipment', 'view_software_reports'],
            'physics_manager' => ['manage_physics_equipment', 'view_physics_reports'],
            'technician' => ['manage_maintenance', 'view_equipment'],
            'researcher' => ['book_equipment', 'view_reports'],
            'student' => ['book_equipment']
        ];
        
        if (!in_array($permission, $rolePermissions[$user['role']] ?? [])) {
            header('HTTP/1.0 403 Forbidden');
            die('Access denied: You do not have permission to access this resource.');
        }
    }
}
?>