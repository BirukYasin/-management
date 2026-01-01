<?php
require_once '../includes/auth.php';
requirePermission('admin');
require_once '../includes/functions.php';

$user = $auth->getCurrentUser();
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handleUserForm($user);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
</head>
<body class="dashboard">
    <!-- Sidebar -->
    <?php include '../includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header class="dashboard-header">
            <div class="header-left">
                <h1>User Management</h1>
                <p class="subtitle">Manage system users and permissions</p>
            </div>
            <div class="header-right">
                <div class="header-actions">
                    <a href="?action=add" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Add User
                    </a>
                    <button class="btn btn-outline" onclick="exportUsers()">
                        <i class="fas fa-download"></i> Export
                    </button>
                    <button class="btn btn-info" onclick="showBulkImport()">
                        <i class="fas fa-upload"></i> Bulk Import
                    </button>
                </div>
            </div>
        </header>
        
        <?php if ($action === 'add' || $action === 'edit'): ?>
            <!-- Add/Edit User Form -->
            <div class="form-container">
                <div class="form-card">
                    <h2><?php echo $action === 'add' ? 'Add New User' : 'Edit User'; ?></h2>
                    <form method="POST" action="" class="dashboard-form" id="userForm">
                        <input type="hidden" name="action" value="<?php echo $action; ?>">
                        <?php if ($id): ?>
                        <input type="hidden" name="id" value="<?php echo $id; ?>">
                        <?php endif; ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="full_name">Full Name *</label>
                                <input type="text" id="full_name" name="full_name" required 
                                       class="form-control" value="<?php echo getFormValue('full_name'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="email">Email Address *</label>
                                <input type="email" id="email" name="email" required 
                                       class="form-control" value="<?php echo getFormValue('email'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="username">Username *</label>
                                <input type="text" id="username" name="username" required 
                                       class="form-control" value="<?php echo getFormValue('username'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="employee_id">Employee/Student ID</label>
                                <input type="text" id="employee_id" name="employee_id" 
                                       class="form-control" value="<?php echo getFormValue('employee_id'); ?>">
                            </div>
                        </div>
                        
                        <?php if ($action === 'add'): ?>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="password">Password *</label>
                                <div class="input-group">
                                    <input type="password" id="password" name="password" required 
                                           class="form-control" minlength="8">
                                    <button type="button" class="btn btn-outline" onclick="generatePassword()">
                                        <i class="fas fa-key"></i> Generate
                                    </button>
                                    <button type="button" class="btn btn-outline" onclick="togglePassword('password')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <small class="form-text text-muted">Minimum 8 characters</small>
                            </div>
                            <div class="form-group">
                                <label for="confirm_password">Confirm Password *</label>
                                <div class="input-group">
                                    <input type="password" id="confirm_password" name="confirm_password" required 
                                           class="form-control">
                                    <button type="button" class="btn btn-outline" onclick="togglePassword('confirm_password')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="form-group">
                            <label class="checkbox">
                                <input type="checkbox" name="change_password" id="changePassword" 
                                       onclick="togglePasswordFields()">
                                <span>Change Password</span>
                            </label>
                        </div>
                        
                        <div id="passwordFields" style="display: none;">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="new_password">New Password</label>
                                    <div class="input-group">
                                        <input type="password" id="new_password" name="new_password" 
                                               class="form-control" minlength="8">
                                        <button type="button" class="btn btn-outline" onclick="generatePassword()">
                                            <i class="fas fa-key"></i> Generate
                                        </button>
                                        <button type="button" class="btn btn-outline" onclick="togglePassword('new_password')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="confirm_new_password">Confirm New Password</label>
                                    <div class="input-group">
                                        <input type="password" id="confirm_new_password" name="confirm_new_password" 
                                               class="form-control">
                                        <button type="button" class="btn btn-outline" onclick="togglePassword('confirm_new_password')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="role">Role *</label>
                                <select id="role" name="role" required class="form-control">
                                    <option value="">Select Role</option>
                                    <option value="admin">System Administrator</option>
                                    <option value="medical_manager">Medical Lab Manager</option>
                                    <option value="software_manager">Software Lab Manager</option>
                                    <option value="physics_manager">Physics Lab Manager</option>
                                    <option value="technician">Technician</option>
                                    <option value="researcher">Researcher</option>
                                    <option value="student">Student</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="lab_type">Primary Lab *</label>
                                <select id="lab_type" name="lab_type" required class="form-control">
                                    <option value="all">All Labs</option>
                                    <option value="medical">Medical Lab</option>
                                    <option value="software">Software Lab</option>
                                    <option value="physics">Physics Lab</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="department">Department</label>
                                <input type="text" id="department" name="department" 
                                       class="form-control" value="<?php echo getFormValue('department'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" 
                                       class="form-control" value="<?php echo getFormValue('phone'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="notes">Notes</label>
                            <textarea id="notes" name="notes" class="form-control" rows="3"><?php echo getFormValue('notes'); ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="checkbox">
                                    <input type="checkbox" name="is_active" value="1"
                                           <?php echo getFormValue('is_active') ? 'checked' : ''; ?>>
                                    <span>Active Account</span>
                                </label>
                            </div>
                            <div class="form-group">
                                <label class="checkbox">
                                    <input type="checkbox" name="email_notifications" value="1"
                                           <?php echo getFormValue('email_notifications') ? 'checked' : ''; ?>>
                                    <span>Email Notifications</span>
                                </label>
                            </div>
                        </div>
                        
                        <h3>Permissions</h3>
                        <div class="permissions-grid">
                            <?php
                            $permissions = getAvailablePermissions();
                            foreach ($permissions as $permission):
                            ?>
                            <div class="permission-item">
                                <label class="checkbox">
                                    <input type="checkbox" name="permissions[]" value="<?php echo $permission['code']; ?>"
                                           <?php echo in_array($permission['code'], getFormPermissions()) ? 'checked' : ''; ?>>
                                    <span><?php echo $permission['name']; ?></span>
                                </label>
                                <small class="text-muted"><?php echo $permission['description']; ?></small>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save User
                            </button>
                            <a href="users.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
            
        <?php elseif ($action === 'view' && $id): ?>
            <!-- View User Details -->
            <?php
            $userDetails = getUserDetails($id);
            if (!$userDetails) {
                echo '<div class="alert alert-danger">User not found</div>';
                exit;
            }
            $userPermissions = getUserPermissions($id);
            $loginHistory = getLoginHistory($id);
            ?>
            <div class="user-details">
                <div class="detail-header">
                    <div class="detail-title">
                        <h2><?php echo $userDetails['full_name']; ?></h2>
                        <p class="user-role"><?php echo getRoleBadge($userDetails['role']); ?> | <?php echo $userDetails['lab_type']; ?> Lab</p>
                    </div>
                    <div class="detail-actions">
                        <a href="?action=edit&id=<?php echo $id; ?>" class="btn btn-outline">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <button class="btn btn-warning" onclick="resetPassword(<?php echo $id; ?>)">
                            <i class="fas fa-key"></i> Reset Password
                        </button>
                        <a href="users.php" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                    </div>
                </div>
                
                <div class="detail-grid">
                    <div class="detail-card">
                        <h3>Personal Information</h3>
                        <div class="detail-item">
                            <span class="detail-label">Username:</span>
                            <span class="detail-value"><?php echo $userDetails['username']; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Email:</span>
                            <span class="detail-value"><?php echo $userDetails['email']; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Employee/Student ID:</span>
                            <span class="detail-value"><?php echo $userDetails['employee_id'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Department:</span>
                            <span class="detail-value"><?php echo $userDetails['department'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Phone:</span>
                            <span class="detail-value"><?php echo $userDetails['phone'] ?? 'N/A'; ?></span>
                        </div>
                    </div>
                    
                    <div class="detail-card">
                        <h3>Account Information</h3>
                        <div class="detail-item">
                            <span class="detail-label">Account Status:</span>
                            <span class="detail-value">
                                <?php if ($userDetails['is_active']): ?>
                                <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                <span class="badge badge-danger">Inactive</span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Created On:</span>
                            <span class="detail-value"><?php echo formatDate($userDetails['created_at'], 'M d, Y H:i'); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Last Login:</span>
                            <span class="detail-value">
                                <?php echo $userDetails['last_login'] ? formatDate($userDetails['last_login'], 'M d, Y H:i') : 'Never'; ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Last Updated:</span>
                            <span class="detail-value"><?php echo formatDate($userDetails['updated_at'], 'M d, Y H:i'); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Email Notifications:</span>
                            <span class="detail-value"><?php echo $userDetails['email_notifications'] ? 'Enabled' : 'Disabled'; ?></span>
                        </div>
                    </div>
                    
                    <div class="detail-card">
                        <h3>Role & Lab Access</h3>
                        <div class="detail-item">
                            <span class="detail-label">Role:</span>
                            <span class="detail-value"><?php echo getRoleBadge($userDetails['role']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Primary Lab:</span>
                            <span class="detail-value"><?php echo ucfirst($userDetails['lab_type']); ?> Lab</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Dashboard Access:</span>
                            <span class="detail-value">
                                <?php
                                $dashboard = $auth->getDashboardUrl($userDetails['role'], $userDetails['lab_type']);
                                echo '<a href="' . $dashboard . '" target="_blank">View Dashboard</a>';
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Permissions -->
                <div class="detail-card">
                    <h3>Permissions</h3>
                    <div class="permissions-grid">
                        <?php foreach ($userPermissions as $permission): ?>
                        <div class="permission-badge">
                            <i class="fas fa-check-circle"></i>
                            <span><?php echo $permission['name']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <?php if ($userDetails['notes']): ?>
                <div class="detail-card">
                    <h3>Notes</h3>
                    <p><?php echo nl2br($userDetails['notes']); ?></p>
                </div>
                <?php endif; ?>
                
                <!-- Login History -->
                <div class="detail-card">
                    <h3>Recent Login History</h3>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date & Time</th>
                                    <th>IP Address</th>
                                    <th>Browser</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($loginHistory as $login): ?>
                                <tr>
                                    <td><?php echo formatDate($login['login_time'], 'M d, Y H:i'); ?></td>
                                    <td><?php echo $login['ip_address']; ?></td>
                                    <td><?php echo $login['user_agent']; ?></td>
                                    <td>
                                        <?php if ($login['success']): ?>
                                        <span class="badge badge-success">Success</span>
                                        <?php else: ?>
                                        <span class="badge badge-danger">Failed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- User Statistics -->
                <div class="detail-card">
                    <h3>User Statistics</h3>
                    <div class="stats-cards">
                        <div class="stat-card small">
                            <div class="stat-icon info">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo getUserBookingCount($id); ?></h3>
                                <p>Total Bookings</p>
                            </div>
                        </div>
                        <div class="stat-card small">
                            <div class="stat-icon warning">
                                <i class="fas fa-tools"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo getUserMaintenanceCount($id); ?></h3>
                                <p>Maintenance Reports</p>
                            </div>
                        </div>
                        <div class="stat-card small">
                            <div class="stat-icon success">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo getUserActiveSessions($id); ?></h3>
                                <p>Active Sessions</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="detail-actions-full">
                    <button class="btn btn-outline" onclick="impersonateUser(<?php echo $id; ?>)">
                        <i class="fas fa-user-secret"></i> Impersonate User
                    </button>
                    <button class="btn btn-outline" onclick="sendWelcomeEmail(<?php echo $id; ?>)">
                        <i class="fas fa-envelope"></i> Send Welcome Email
                    </button>
                    <button class="btn btn-outline" onclick="exportUserData(<?php echo $id; ?>)">
                        <i class="fas fa-file-export"></i> Export User Data
                    </button>
                    <?php if ($userDetails['is_active']): ?>
                    <button class="btn btn-danger" onclick="deactivateUser(<?php echo $id; ?>)">
                        <i class="fas fa-user-slash"></i> Deactivate Account
                    </button>
                    <?php else: ?>
                    <button class="btn btn-success" onclick="activateUser(<?php echo $id; ?>)">
                        <i class="fas fa-user-check"></i> Activate Account
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            
        <?php else: ?>
            <!-- Users List -->
            <div class="table-container">
                <div class="table-header">
                    <h2>System Users</h2>
                    <div class="table-filters">
                        <input type="text" id="searchInput" placeholder="Search users..." class="form-control">
                        <select id="roleFilter" class="form-control">
                            <option value="">All Roles</option>
                            <option value="admin">Administrator</option>
                            <option value="medical_manager">Medical Manager</option>
                            <option value="software_manager">Software Manager</option>
                            <option value="physics_manager">Physics Manager</option>
                            <option value="technician">Technician</option>
                            <option value="researcher">Researcher</option>
                            <option value="student">Student</option>
                        </select>
                        <select id="statusFilter" class="form-control">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <select id="labFilter" class="form-control">
                            <option value="">All Labs</option>
                            <option value="all">All Labs</option>
                            <option value="medical">Medical Lab</option>
                            <option value="software">Software Lab</option>
                            <option value="physics">Physics Lab</option>
                        </select>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table id="usersTable" class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Lab</th>
                                <th>Status</th>
                                <th>Last Login</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $users = getUsersList();
                            foreach ($users as $userItem):
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo $userItem['full_name']; ?></strong>
                                    <?php if ($userItem['employee_id']): ?>
                                    <br><small class="text-muted">ID: <?php echo $userItem['employee_id']; ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $userItem['username']; ?></td>
                                <td><?php echo $userItem['email']; ?></td>
                                <td><?php echo getRoleBadge($userItem['role']); ?></td>
                                <td><?php echo ucfirst($userItem['lab_type']); ?></td>
                                <td>
                                    <?php if ($userItem['is_active']): ?>
                                    <span class="badge badge-success">Active</span>
                                    <?php else: ?>
                                    <span class="badge badge-danger">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($userItem['last_login']): ?>
                                    <?php echo formatDate($userItem['last_login'], 'M d, Y'); ?>
                                    <br><small><?php echo formatDate($userItem['last_login'], 'H:i'); ?></small>
                                    <?php else: ?>
                                    Never
                                    <?php endif; ?>
                                </td>
                                <td class="actions">
                                    <a href="?action=view&id=<?php echo $userItem['id']; ?>" class="btn btn-sm btn-outline" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="?action=edit&id=<?php echo $userItem['id']; ?>" class="btn btn-sm btn-outline" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button class="btn btn-sm btn-outline" onclick="sendResetEmail(<?php echo $userItem['id']; ?>)" title="Send Reset Email">
                                        <i class="fas fa-key"></i>
                                    </button>
                                    <?php if ($userItem['id'] != $user['id']): ?>
                                    <button class="btn btn-sm btn-outline btn-delete" 
                                            data-id="<?php echo $userItem['id']; ?>" 
                                            data-name="<?php echo $userItem['full_name']; ?>"
                                            title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Statistics -->
            <div class="stats-cards">
                <?php
                $stats = getUserStats();
                ?>
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_users']; ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['active_users']; ?></h3>
                        <p>Active Users</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card">
                        <div class="stat-icon warning">
                            <i class="fas fa-user-clock"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $stats['recent_logins']; ?></h3>
                            <p>Active Today</p>
                        </div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon info">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['new_this_month']; ?></h3>
                        <p>New This Month</p>
                    </div>
                </div>
            </div>
            
            <!-- Role Distribution -->
            <div class="dashboard-grid">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>User Role Distribution</h3>
                    </div>
                    <div class="chart-body">
                        <canvas id="roleDistributionChart"></canvas>
                    </div>
                </div>
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Lab Distribution</h3>
                    </div>
                    <div class="chart-body">
                        <canvas id="labDistributionChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="table-card">
                <div class="table-header">
                    <h3>Recent User Activity</h3>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Activity</th>
                                <th>Time</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $recentActivity = getRecentActivity();
                            foreach ($recentActivity as $activity):
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo $activity['user_name']; ?></strong><br>
                                    <small><?php echo $activity['role']; ?></small>
                                </td>
                                <td><?php echo $activity['description']; ?></td>
                                <td><?php echo formatDate($activity['created_at'], 'M d, H:i'); ?></td>
                                <td><code><?php echo $activity['ip_address'] ?? 'N/A'; ?></code></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Modals -->
    <div id="deleteModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3>Confirm Delete</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete user <strong id="deleteUserName"></strong>?</p>
                <p class="text-danger">This action cannot be undone. All user data will be permanently deleted.</p>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <strong>Warning</strong>
                        <p>Deleting this user will remove all their bookings, maintenance reports, and other associated data.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline modal-cancel">Cancel</button>
                <button class="btn btn-danger" id="confirmDelete">Delete User</button>
            </div>
        </div>
    </div>
    
    <div id="resetPasswordModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3>Reset User Password</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to reset password for <strong id="resetUserName"></strong>?</p>
                <div class="form-group">
                    <label for="resetMethod">Reset Method</label>
                    <select id="resetMethod" class="form-control">
                        <option value="email">Send Reset Link via Email</option>
                        <option value="generate">Generate Temporary Password</option>
                        <option value="manual">Set Manual Password</option>
                    </select>
                </div>
                <div id="manualPassword" style="display: none;">
                    <div class="form-group">
                        <label for="newPassword">New Password</label>
                        <input type="password" id="newPassword" class="form-control" minlength="8">
                    </div>
                    <div class="form-group">
                        <label for="confirmNewPassword">Confirm Password</label>
                        <input type="password" id="confirmNewPassword" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline modal-cancel">Cancel</button>
                <button class="btn btn-primary" id="confirmReset">Reset Password</button>
            </div>
        </div>
    </div>
    
    <div id="bulkImportModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3>Bulk Import Users</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="import-options">
                    <div class="import-option active" onclick="showImportOption('csv')">
                        <i class="fas fa-file-csv"></i>
                        <span>CSV Import</span>
                    </div>
                    <div class="import-option" onclick="showImportOption('excel')">
                        <i class="fas fa-file-excel"></i>
                        <span>Excel Import</span>
                    </div>
                    <div class="import-option" onclick="showImportOption('manual')">
                        <i class="fas fa-keyboard"></i>
                        <span>Manual Entry</span>
                    </div>
                </div>
                
                <div id="csvImport" class="import-section">
                    <p>Upload CSV file with user data. Required columns: full_name, email, username, role, lab_type</p>
                    <div class="form-group">
                        <label for="csvFile">Select CSV File</label>
                        <input type="file" id="csvFile" accept=".csv" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="checkbox">
                            <input type="checkbox" id="sendWelcomeEmails">
                            <span>Send welcome emails to new users</span>
                        </label>
                    </div>
                </div>
                
                <div id="excelImport" class="import-section" style="display: none;">
                    <p>Upload Excel file (XLSX) with user data.</p>
                    <div class="form-group">
                        <label for="excelFile">Select Excel File</label>
                        <input type="file" id="excelFile" accept=".xlsx,.xls" class="form-control">
                    </div>
                </div>
                
                <div id="manualImport" class="import-section" style="display: none;">
                    <p>Enter user data manually (one per line):</p>
                    <div class="form-group">
                        <label for="manualData">User Data (Format: Full Name,Email,Username,Role,Lab Type)</label>
                        <textarea id="manualData" class="form-control" rows="5" placeholder="John Doe,john@example.com,johndoe,student,all
Jane Smith,jane@example.com,janesmith,researcher,medical"></textarea>
                    </div>
                </div>
                
                <div id="importPreview" style="display: none;">
                    <h4>Import Preview</h4>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Full Name</th>
                                    <th>Email</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Lab Type</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="previewTable">
                                <!-- Preview rows will be inserted here -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline modal-cancel">Cancel</button>
                <button class="btn btn-primary" id="previewImport">Preview Import</button>
                <button class="btn btn-success" id="confirmImport" style="display: none;">Import Users</button>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../assets/js/dashboard.js"></script>
    <script>
        // Initialize DataTable
        $(document).ready(function() {
            const table = $('#usersTable').DataTable({
                pageLength: 25,
                responsive: true,
                dom: '<"top"lf>rt<"bottom"ip><"clear">',
                language: {
                    search: "Search:",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries"
                }
            });
            
            // Apply filters
            $('#searchInput').on('keyup', function() {
                table.search(this.value).draw();
            });
            
            $('#roleFilter').on('change', function() {
                table.column(3).search(this.value).draw();
            });
            
            $('#statusFilter').on('change', function() {
                const filter = this.value;
                $.fn.dataTable.ext.search.push(
                    function(settings, data, dataIndex) {
                        const status = data[5].toLowerCase();
                        if (filter === 'active' && status.includes('active')) return true;
                        if (filter === 'inactive' && status.includes('inactive')) return true;
                        return false;
                    }
                );
                table.draw();
            });
            
            $('#labFilter').on('change', function() {
                table.column(4).search(this.value).draw();
            });
            
            // Delete button handling
            $('.btn-delete').on('click', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');
                
                $('#deleteUserName').text(name);
                $('#confirmDelete').data('id', id);
                $('#deleteModal').addClass('show');
            });
            
            // Confirm delete
            $('#confirmDelete').on('click', function() {
                const id = $(this).data('id');
                
                fetch('../api/users.php?id=' + id, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Network error occurred');
                });
            });
            
            // Initialize charts
            initCharts();
        });
        
        function initCharts() {
            // Role Distribution Chart
            const roleCtx = document.getElementById('roleDistributionChart')?.getContext('2d');
            if (roleCtx) {
                new Chart(roleCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Administrators', 'Lab Managers', 'Technicians', 'Researchers', 'Students'],
                        datasets: [{
                            data: [<?php echo $stats['admin_count']; ?>, 
                                   <?php echo $stats['manager_count']; ?>, 
                                   <?php echo $stats['technician_count']; ?>, 
                                   <?php echo $stats['researcher_count']; ?>, 
                                   <?php echo $stats['student_count']; ?>],
                            backgroundColor: [
                                '#dc3545',
                                '#007bff',
                                '#ffc107',
                                '#17a2b8',
                                '#28a745'
                            ]
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'right'
                            }
                        }
                    }
                });
            }
            
            // Lab Distribution Chart
            const labCtx = document.getElementById('labDistributionChart')?.getContext('2d');
            if (labCtx) {
                new Chart(labCtx, {
                    type: 'pie',
                    data: {
                        labels: ['All Labs', 'Medical Lab', 'Software Lab', 'Physics Lab'],
                        datasets: [{
                            data: [<?php echo $stats['all_labs_count']; ?>, 
                                   <?php echo $stats['medical_count']; ?>, 
                                   <?php echo $stats['software_count']; ?>, 
                                   <?php echo $stats['physics_count']; ?>],
                            backgroundColor: [
                                '#6c757d',
                                '#e74c3c',
                                '#3498db',
                                '#2ecc71'
                            ]
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
            }
        }
        
        function exportUsers() {
            window.open('../api/export/users.php?format=csv', '_blank');
        }
        
        function showBulkImport() {
            $('#bulkImportModal').addClass('show');
        }
        
        function showImportOption(option) {
            $('.import-section').hide();
            $('#' + option + 'Import').show();
            $('.import-option').removeClass('active');
            $(event.target).closest('.import-option').addClass('active');
        }
        
        function togglePasswordFields() {
            const fields = document.getElementById('passwordFields');
            const checkbox = document.getElementById('changePassword');
            fields.style.display = checkbox.checked ? 'block' : 'none';
        }
        
        function generatePassword() {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*';
            let password = '';
            for (let i = 0; i < 12; i++) {
                password += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            
            const passwordField = document.getElementById('password') || document.getElementById('new_password');
            const confirmField = document.getElementById('confirm_password') || document.getElementById('confirm_new_password');
            
            if (passwordField) {
                passwordField.value = password;
                passwordField.type = 'text';
                setTimeout(() => passwordField.type = 'password', 2000);
            }
            
            if (confirmField) {
                confirmField.value = password;
                confirmField.type = 'text';
                setTimeout(() => confirmField.type = 'password', 2000);
            }
            
            alert('Generated password: ' + password);
        }
        
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const button = event.target.closest('button');
            if (field.type === 'password') {
                field.type = 'text';
                button.innerHTML = '<i class="fas fa-eye-slash"></i>';
            } else {
                field.type = 'password';
                button.innerHTML = '<i class="fas fa-eye"></i>';
            }
        }
        
        function resetPassword(userId) {
            // Get user details via API
            fetch('../api/users.php?id=' + userId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        $('#resetUserName').text(data.data.full_name);
                        $('#resetPasswordModal').data('userId', userId);
                        $('#resetPasswordModal').addClass('show');
                    }
                });
        }
        
        $('#resetMethod').on('change', function() {
            const method = $(this).val();
            if (method === 'manual') {
                $('#manualPassword').show();
            } else {
                $('#manualPassword').hide();
            }
        });
        
        $('#confirmReset').on('click', function() {
            const userId = $('#resetPasswordModal').data('userId');
            const method = $('#resetMethod').val();
            
            if (method === 'manual') {
                const newPassword = $('#newPassword').val();
                const confirmPassword = $('#confirmNewPassword').val();
                
                if (!newPassword || !confirmPassword) {
                    alert('Please enter both password fields');
                    return;
                }
                
                if (newPassword !== confirmPassword) {
                    alert('Passwords do not match');
                    return;
                }
                
                if (newPassword.length < 8) {
                    alert('Password must be at least 8 characters');
                    return;
                }
                
                // Update password
                fetch('../api/users.php', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id: userId,
                        action: 'change_password',
                        new_password: newPassword
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Password updated successfully');
                        $('#resetPasswordModal').removeClass('show');
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
                
            } else if (method === 'generate') {
                // Generate and set temporary password
                fetch('../api/users.php', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id: userId,
                        action: 'generate_temp_password'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Temporary password generated: ' + data.temp_password);
                        $('#resetPasswordModal').removeClass('show');
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
                
            } else if (method === 'email') {
                // Send reset email
                fetch('../api/users.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id: userId,
                        action: 'send_reset_email'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Reset email sent successfully');
                        $('#resetPasswordModal').removeClass('show');
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        });
        
        function sendResetEmail(userId) {
            if (confirm('Send password reset email to this user?')) {
                fetch('../api/users.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id: userId,
                        action: 'send_reset_email'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Reset email sent successfully');
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
        
        function impersonateUser(userId) {
            if (confirm('Impersonate this user? You will be logged in as them.')) {
                fetch('../api/users.php?action=impersonate&id=' + userId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            window.location.href = data.redirect_url;
                        } else {
                            alert('Error: ' + data.message);
                        }
                    });
            }
        }
        
        function deactivateUser(userId) {
            if (confirm('Deactivate this user account?')) {
                fetch('../api/users.php', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id: userId,
                        action: 'deactivate'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
        
        function activateUser(userId) {
            if (confirm('Activate this user account?')) {
                fetch('../api/users.php', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id: userId,
                        action: 'activate'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
        
        function sendWelcomeEmail(userId) {
            if (confirm('Send welcome email to this user?')) {
                fetch('../api/users.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id: userId,
                        action: 'send_welcome_email'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Welcome email sent successfully');
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
        
        function exportUserData(userId) {
            window.open('../api/export/user_data.php?id=' + userId, '_blank');
        }
        
        // Form validation
        document.getElementById('userForm')?.addEventListener('submit', function(e) {
            const fullName = document.getElementById('full_name').value;
            const email = document.getElementById('email').value;
            const username = document.getElementById('username').value;
            const role = document.getElementById('role').value;
            const labType = document.getElementById('lab_type').value;
            
            // Basic validation
            if (!fullName || !email || !username || !role || !labType) {
                e.preventDefault();
                alert('Please fill in all required fields');
                return false;
            }
            
            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Please enter a valid email address');
                return false;
            }
            
            // Password validation for add
            const action = document.querySelector('input[name="action"]').value;
            if (action === 'add') {
                const password = document.getElementById('password').value;
                const confirmPassword = document.getElementById('confirm_password').value;
                
                if (password.length < 8) {
                    e.preventDefault();
                    alert('Password must be at least 8 characters');
                    return false;
                }
                
                if (password !== confirmPassword) {
                    e.preventDefault();
                    alert('Passwords do not match');
                    return false;
                }
            }
            
            // Password validation for edit if changing
            if (action === 'edit') {
                const changePassword = document.getElementById('changePassword');
                if (changePassword && changePassword.checked) {
                    const newPassword = document.getElementById('new_password').value;
                    const confirmNewPassword = document.getElementById('confirm_new_password').value;
                    
                    if (newPassword.length < 8) {
                        e.preventDefault();
                        alert('New password must be at least 8 characters');
                        return false;
                    }
                    
                    if (newPassword !== confirmNewPassword) {
                        e.preventDefault();
                        alert('New passwords do not match');
                        return false;
                    }
                }
            }
            
            return true;
        });
    </script>
</body>
</html>

<?php
// Helper functions for user management
function getFormValue($field) {
    return $_POST[$field] ?? '';
}

function getFormPermissions() {
    return $_POST['permissions'] ?? [];
}

function getUserDetails($id) {
    global $db;
    
    try {
        $sql = "SELECT * FROM users WHERE id = ?";
        $result = $db->query($sql, [$id]);
        return $result->fetch_assoc();
    } catch (Exception $e) {
        return null;
    }
}

function getUserPermissions($userId) {
    global $db;
    
    try {
        $sql = "SELECT p.* FROM permissions p 
                JOIN user_permissions up ON p.id = up.permission_id 
                WHERE up.user_id = ?";
        $result = $db->query($sql, [$userId]);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getLoginHistory($userId, $limit = 10) {
    global $db;
    
    try {
        $sql = "SELECT * FROM login_history 
                WHERE user_id = ? 
                ORDER BY login_time DESC 
                LIMIT ?";
        $result = $db->query($sql, [$userId, $limit]);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getUsersList() {
    global $db;
    
    try {
        $sql = "SELECT id, username, email, full_name, employee_id, 
                       role, lab_type, is_active, last_login, created_at 
                FROM users 
                ORDER BY full_name ASC";
        $result = $db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getAvailablePermissions() {
    global $db;
    
    try {
        $sql = "SELECT * FROM permissions ORDER BY category, name";
        $result = $db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getRoleBadge($role) {
    $badgeClasses = [
        'admin' => 'danger',
        'medical_manager' => 'medical',
        'software_manager' => 'software',
        'physics_manager' => 'physics',
        'technician' => 'warning',
        'researcher' => 'info',
        'student' => 'success'
    ];
    
    $roleNames = [
        'admin' => 'Admin',
        'medical_manager' => 'Medical Manager',
        'software_manager' => 'Software Manager',
        'physics_manager' => 'Physics Manager',
        'technician' => 'Technician',
        'researcher' => 'Researcher',
        'student' => 'Student'
    ];
    
    $class = $badgeClasses[$role] ?? 'secondary';
    $name = $roleNames[$role] ?? ucfirst($role);
    
    return '<span class="badge badge-' . $class . '">' . $name . '</span>';
}

function getUserStats() {
    global $db;
    
    $stats = [
        'total_users' => 0,
        'active_users' => 0,
        'recent_logins' => 0,
        'new_this_month' => 0,
        'admin_count' => 0,
        'manager_count' => 0,
        'technician_count' => 0,
        'researcher_count' => 0,
        'student_count' => 0,
        'all_labs_count' => 0,
        'medical_count' => 0,
        'software_count' => 0,
        'physics_count' => 0
    ];
    
    try {
        // Total users
        $sql = "SELECT COUNT(*) as count FROM users";
        $result = $db->query($sql);
        $stats['total_users'] = $result->fetch_assoc()['count'];
        
        // Active users
        $sql = "SELECT COUNT(*) as count FROM users WHERE is_active = 1";
        $result = $db->query($sql);
        $stats['active_users'] = $result->fetch_assoc()['count'];
        
        // Recent logins (today)
        $sql = "SELECT COUNT(DISTINCT user_id) as count FROM login_history 
                WHERE DATE(login_time) = CURDATE() AND success = 1";
        $result = $db->query($sql);
        $stats['recent_logins'] = $result->fetch_assoc()['count'];
        
        // New this month
        $sql = "SELECT COUNT(*) as count FROM users 
                WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        $result = $db->query($sql);
        $stats['new_this_month'] = $result->fetch_assoc()['count'];
        
        // Role counts
        $sql = "SELECT role, COUNT(*) as count FROM users GROUP BY role";
        $result = $db->query($sql);
        while ($row = $result->fetch_assoc()) {
            switch ($row['role']) {
                case 'admin': $stats['admin_count'] = $row['count']; break;
                case 'medical_manager':
                case 'software_manager':
                case 'physics_manager': 
                    $stats['manager_count'] += $row['count']; 
                    break;
                case 'technician': $stats['technician_count'] = $row['count']; break;
                case 'researcher': $stats['researcher_count'] = $row['count']; break;
                case 'student': $stats['student_count'] = $row['count']; break;
            }
        }
        
        // Lab type counts
        $sql = "SELECT lab_type, COUNT(*) as count FROM users GROUP BY lab_type";
        $result = $db->query($sql);
        while ($row = $result->fetch_assoc()) {
            switch ($row['lab_type']) {
                case 'all': $stats['all_labs_count'] = $row['count']; break;
                case 'medical': $stats['medical_count'] = $row['count']; break;
                case 'software': $stats['software_count'] = $row['count']; break;
                case 'physics': $stats['physics_count'] = $row['count']; break;
            }
        }
        
    } catch (Exception $e) {
        // Use default stats
    }
    
    return $stats;
}

function getRecentActivity($limit = 10) {
    global $db;
    
    try {
        $sql = "SELECT a.*, u.full_name as user_name, u.role 
                FROM user_activity a 
                JOIN users u ON a.user_id = u.id 
                ORDER BY a.created_at DESC 
                LIMIT ?";
        $result = $db->query($sql, [$limit]);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getUserBookingCount($userId) {
    global $db;
    
    try {
        $sql = "SELECT COUNT(*) as count FROM bookings WHERE user_id = ?";
        $result = $db->query($sql, [$userId]);
        return $result->fetch_assoc()['count'];
    } catch (Exception $e) {
        return 0;
    }
}

function getUserMaintenanceCount($userId) {
    global $db;
    
    try {
        $sql = "SELECT COUNT(*) as count FROM maintenance_tickets WHERE reported_by = ?";
        $result = $db->query($sql, [$userId]);
        return $result->fetch_assoc()['count'];
    } catch (Exception $e) {
        return 0;
    }
}

function getUserActiveSessions($userId) {
    global $db;
    
    try {
        $sql = "SELECT COUNT(*) as count FROM sessions 
                WHERE user_id = ? AND expiry_time > NOW()";
        $result = $db->query($sql, [$userId]);
        return $result->fetch_assoc()['count'];
    } catch (Exception $e) {
        return 0;
    }
}

function handleUserForm($user) {
    global $db, $auth;
    
    $action = $_POST['action'];
    $id = $_POST['id'] ?? null;
    
    try {
        $db->getConnection()->begin_transaction();
        
        if ($action === 'add') {
            // Add new user
            $userData = [
                'full_name' => $_POST['full_name'],
                'email' => $_POST['email'],
                'username' => $_POST['username'],
                'password' => $_POST['password'],
                'role' => $_POST['role'],
                'lab_type' => $_POST['lab_type'],
                'employee_id' => $_POST['employee_id'] ?? null,
                'department' => $_POST['department'] ?? null,
                'phone' => $_POST['phone'] ?? null,
                'notes' => $_POST['notes'] ?? null,
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
                'email_notifications' => isset($_POST['email_notifications']) ? 1 : 0
            ];
            
            $result = $auth->register($userData, true); // true for admin creation
            
            if ($result['success']) {
                $userId = $result['user_id'];
                
                // Add permissions
                $permissions = $_POST['permissions'] ?? [];
                foreach ($permissions as $permissionCode) {
                    $permSql = "INSERT INTO user_permissions (user_id, permission_id) 
                               SELECT ?, id FROM permissions WHERE code = ?";
                    $db->query($permSql, [$userId, $permissionCode]);
                }
                
                // Log activity
                logActivity('CREATE', 'users', $userId, null, $userData);
                
                $message = "User added successfully";
            } else {
                throw new Exception($result['message']);
            }
            
        } elseif ($action === 'edit' && $id) {
            // Update existing user
            $updateData = [
                'full_name' => $_POST['full_name'],
                'email' => $_POST['email'],
                'username' => $_POST['username'],
                'role' => $_POST['role'],
                'lab_type' => $_POST['lab_type'],
                'employee_id' => $_POST['employee_id'] ?? null,
                'department' => $_POST['department'] ?? null,
                'phone' => $_POST['phone'] ?? null,
                'notes' => $_POST['notes'] ?? null,
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
                'email_notifications' => isset($_POST['email_notifications']) ? 1 : 0
            ];
            
            // Handle password change if requested
            if (isset($_POST['change_password']) && $_POST['change_password']) {
                $newPassword = $_POST['new_password'];
                $confirmPassword = $_POST['confirm_new_password'];
                
                if ($newPassword && $newPassword === $confirmPassword) {
                    $updateData['password'] = $newPassword;
                }
            }
            
            $result = $auth->updateUser($id, $updateData);
            
            if ($result['success']) {
                // Update permissions
                $db->query("DELETE FROM user_permissions WHERE user_id = ?", [$id]);
                
                $permissions = $_POST['permissions'] ?? [];
                foreach ($permissions as $permissionCode) {
                    $permSql = "INSERT INTO user_permissions (user_id, permission_id) 
                               SELECT ?, id FROM permissions WHERE code = ?";
                    $db->query($permSql, [$id, $permissionCode]);
                }
                
                // Log activity
                logActivity('UPDATE', 'users', $id, null, $updateData);
                
                $message = "User updated successfully";
            } else {
                throw new Exception($result['message']);
            }
        }
        
        $db->getConnection()->commit();
        
        // Redirect to users list
        header("Location: users.php?success=" . urlencode($message));
        exit();
        
    } catch (Exception $e) {
        $db->getConnection()->rollback();
        $error = "Error: " . $e->getMessage();
        header("Location: users.php?error=" . urlencode($error));
        exit();
    }
}
?>