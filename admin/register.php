<?php
require_once 'includes/auth.php';

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    $user = $auth->getCurrentUser();
    $redirect = $auth->getDashboardUrl($user['role'], $user['lab_type']);
    header("Location: $redirect");
    exit();
}

$error = '';
$success = '';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userData = [
        'username' => sanitizeInput($_POST['username']),
        'email' => sanitizeInput($_POST['email']),
        'password' => $_POST['password'],
        'confirm_password' => $_POST['confirm_password'],
        'full_name' => sanitizeInput($_POST['full_name']),
        'role' => $_POST['role'],
        'lab_type' => $_POST['lab_type'] ?? 'all'
    ];
    
    // Validation
    if (empty($userData['username']) || empty($userData['email']) || empty($userData['password'])) {
        $error = 'All fields are required';
    } elseif ($userData['password'] !== $userData['confirm_password']) {
        $error = 'Passwords do not match';
    } elseif (!validateEmail($userData['email'])) {
        $error = 'Invalid email address';
    } elseif (strlen($userData['password']) < 8) {
        $error = 'Password must be at least 8 characters';
    } else {
        $result = $auth->register($userData);
        
        if ($result['success']) {
            $success = 'Registration successful! You can now login.';
            // Auto login after registration (optional)
            // $auth->login($userData['username'], $userData['password']);
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-logo">
                    <i class="fas fa-flask"></i>
                    <h2>Join <?php echo APP_NAME; ?></h2>
                </div>
                <p class="auth-subtitle">Create your account</p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
                <p><a href="login.php">Click here to login</a></p>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="auth-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="full_name"><i class="fas fa-user"></i> Full Name *</label>
                        <input type="text" id="full_name" name="full_name" required 
                               value="<?php echo $_POST['full_name'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="username"><i class="fas fa-user-tag"></i> Username *</label>
                        <input type="text" id="username" name="username" required 
                               value="<?php echo $_POST['username'] ?? ''; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email *</label>
                    <input type="email" id="email" name="email" required 
                           value="<?php echo $_POST['email'] ?? ''; ?>">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password"><i class="fas fa-lock"></i> Password *</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password"><i class="fas fa-lock"></i> Confirm Password *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="role"><i class="fas fa-user-tie"></i> Role *</label>
                        <select id="role" name="role" required>
                            <option value="">Select Role</option>
                            <option value="student" <?php echo ($_POST['role'] ?? '') === 'student' ? 'selected' : ''; ?>>Student</option>
                            <option value="researcher" <?php echo ($_POST['role'] ?? '') === 'researcher' ? 'selected' : ''; ?>>Researcher</option>
                            <option value="technician" <?php echo ($_POST['role'] ?? '') === 'technician' ? 'selected' : ''; ?>>Technician</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="lab_type"><i class="fas fa-flask"></i> Primary Lab</label>
                        <select id="lab_type" name="lab_type">
                            <option value="all">All Labs</option>
                            <option value="medical">Medical Lab</option>
                            <option value="software">Software Lab</option>
                            <option value="physics">Physics Lab</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="checkbox">
                        <input type="checkbox" name="terms" required>
                        <span>I agree to the <a href="terms.php">Terms of Service</a> and <a href="privacy.php">Privacy Policy</a></span>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
                
                <div class="auth-divider">
                    <span>or</span>
                </div>
                
                <div class="auth-links">
                    <p>Already have an account? <a href="login.php">Login here</a></p>
                    <a href="index.php" class="btn btn-outline btn-block">
                        <i class="fas fa-home"></i> Back to Home
                    </a>
                </div>
            </form>
        </div>
        
        <div class="auth-info">
            <h3>Why Register?</h3>
            <ul class="benefits-list">
                <li><i class="fas fa-check-circle"></i> Book equipment online</li>
                <li><i class="fas fa-check-circle"></i> Track equipment usage</li>
                <li><i class="fas fa-check-circle"></i> Report maintenance issues</li>
                <li><i class="fas fa-check-circle"></i> Access lab resources</li>
                <li><i class="fas fa-check-circle"></i> View booking history</li>
            </ul>
            
            <div class="registration-note">
                <h4>Note for Lab Managers/Technicians</h4>
                <p>If you need elevated permissions (Lab Manager or Technician role), please contact the system administrator after registration.</p>
            </div>
        </div>
    </div>
    
    <script src="assets/js/main.js"></script>
    <script>
        // Password strength checker
        document.getElementById('password')?.addEventListener('input', function() {
            const password = this.value;
            const strength = checkPasswordStrength(password);
            const meter = document.createElement('div');
            meter.className = 'password-strength';
            meter.innerHTML = `Strength: ${strength}`;
            
            const existingMeter = this.parentNode.querySelector('.password-strength');
            if (existingMeter) {
                existingMeter.remove();
            }
            
            if (password.length > 0) {
                this.parentNode.appendChild(meter);
            }
        });
        
        function checkPasswordStrength(password) {
            let score = 0;
            if (password.length >= 8) score++;
            if (/[a-z]/.test(password)) score++;
            if (/[A-Z]/.test(password)) score++;
            if (/[0-9]/.test(password)) score++;
            if (/[^A-Za-z0-9]/.test(password)) score++;
            
            const levels = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
            return levels[score] || 'Very Weak';
        }
    </script>
</body>
</html>