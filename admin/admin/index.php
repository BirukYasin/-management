<?php
require_once '../includes/auth.php';
requirePermission('admin', 'all');
require_once '../includes/functions.php';

$user = $auth->getCurrentUser();
$stats = getAdminDashboardStats();

// Get recent system activities
$recentActivities = getRecentActivities(10);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="dashboard" data-lab-type="all">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-brand">
                <i class="fas fa-cogs"></i>
                <span>System Admin</span>
            </div>
            <button class="sidebar-toggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        
        <div class="sidebar-user">
            <div class="user-avatar">
                <i class="fas fa-user-shield"></i>
            </div>
            <div class="user-info">
                <h4><?php echo $user['full_name']; ?></h4>
                <p>System Administrator</p>
            </div>
        </div>
        
        <nav class="sidebar-nav">
            <ul>
                <li class="active">
                    <a href="index.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="users.php">
                        <i class="fas fa-users"></i>
                        <span>User Management</span>
                        <span class="badge"><?php echo $stats['total_users']; ?></span>
                    </a>
                </li>
                <li>
                    <a href="reports.php">
                        <i class="fas fa-chart-bar"></i>
                        <span>System Reports</span>
                    </a>
                </li>
                <li>
                    <a href="../dashboard/medical/">
                        <i class="fas fa-heartbeat"></i>
                        <span>Medical Lab</span>
                    </a>
                </li>
                <li>
                    <a href="../dashboard/software/">
                        <i class="fas fa-laptop-code"></i>
                        <span>Software Lab</span>
                    </a>
                </li>
                <li>
                    <a href="../dashboard/physics/">
                        <i class="fas fa-atom"></i>
                        <span>Physics Lab</span>
                    </a>
                </li>
                <li class="nav-divider"></li>
                <li>
                    <a href="system-settings.php">
                        <i class="fas fa-sliders-h"></i>
                        <span>System Settings</span>
                    </a>
                </li>
                <li>
                    <a href="backup.php">
                        <i class="fas fa-database"></i>
                        <span>Backup & Restore</span>
                    </a>
                </li>
                <li>
                    <a href="../logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </nav>
        
        <div class="sidebar-footer">
            <div class="lab-status">
                <div class="status-indicator operational"></div>
                <span>System Status: Normal</span>
            </div>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header class="dashboard-header">
            <div class="header-left">
                <h1>Admin Dashboard</h1>
                <p class="subtitle">System-wide management and monitoring</p>
            </div>
            <div class="header-right">
                <div class="header-actions">
                    <button class="btn btn-primary" onclick="runSystemCheck()">
                        <i class="fas fa-check-circle"></i> System Check
                    </button>
                    <button class="btn btn-outline" onclick="showSystemLogs()">
                        <i class="fas fa-history"></i> View Logs
                    </button>
                </div>
                <div class="header-notifications">
                    <button class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-count"><?php echo $stats['pending_actions']; ?></span>
                    </button>
                </div>
            </div>
        </header>
        
        <!-- System Alerts -->
        <?php if ($stats['system_issues'] > 0): ?>
        <div class="alerts-section">
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>System Issues Detected</strong>
                    <p><?php echo $stats['system_issues']; ?> issues require attention</p>
                </div>
                <button class="alert-action" onclick="showSystemIssues()">View Details</button>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Stats Cards -->
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_users']; ?></h3>
                    <p>Total Users</p>
                </div>
                <div class="stat-trend up">
                    <i class="fas fa-arrow-up"></i> 5%
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon success">
                    <i class="fas fa-flask"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_equipment']; ?></h3>
                    <p>Total Equipment</p>
                </div>
                <div class="stat-trend">
                    <?php echo round(($stats['operational_equipment'] / $stats['total_equipment']) * 100, 1); ?>% Operational
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon warning">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['active_bookings']; ?></h3>
                    <p>Active Bookings</p>
                </div>
                <a href="../admin/reports.php?type=bookings" class="stat-link">View All</a>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon danger">
                    <i class="fas fa-tools"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['open_tickets']; ?></h3>
                    <p>Open Tickets</p>
                </div>
                <a href="../admin/reports.php?type=maintenance" class="stat-link">Manage</a>
            </div>
        </div>
        
        <!-- Charts -->
        <div class="dashboard-grid">
            <div class="chart-card">
                <div class="chart-header">
                    <h3>System Usage by Lab</h3>
                </div>
                <div class="chart-body">
                    <canvas id="usageChart"></canvas>
                </div>
            </div>
            
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Equipment Distribution</h3>
                </div>
                <div class="chart-body">
                    <canvas id="equipmentChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Recent System Activities -->
        <div class="table-card">
            <div class="table-header">
                <h3>Recent System Activities</h3>
                <a href="activity-logs.php" class="btn btn-sm btn-outline">View All Logs</a>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Details</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentActivities as $activity): ?>
                        <tr>
                            <td><?php echo formatDate($activity['created_at'], 'H:i:s'); ?></td>
                            <td><?php echo $activity['user_name'] ?? 'System'; ?></td>
                            <td>
                                <span class="badge badge-<?php echo getActivityBadgeColor($activity['action']); ?>">
                                    <?php echo $activity['action']; ?>
                                </span>
                            </td>
                            <td>
                                <small>
                                    <?php echo $activity['table_name']; ?> #<?php echo $activity['record_id']; ?>
                                    <?php if ($activity['description']): ?>
                                    <br><?php echo $activity['description']; ?>
                                    <?php endif; ?>
                                </small>
                            </td>
                            <td><code><?php echo $activity['ip_address']; ?></code></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- System Health -->
        <div class="dashboard-grid">
            <div class="chart-card">
                <div class="chart-header">
                    <h3>System Health Status</h3>
                </div>
                <div class="chart-body">
                    <div class="system-health">
                        <?php
                        $healthChecks = performHealthChecks();
                        foreach ($healthChecks as $check):
                        ?>
                        <div class="health-check">
                            <div class="check-icon">
                                <i class="fas fa-<?php echo $check['status'] === 'ok' ? 'check-circle' : ($check['status'] === 'warning' ? 'exclamation-triangle' : 'times-circle'); ?> 
                                              text-<?php echo $check['status'] === 'ok' ? 'success' : ($check['status'] === 'warning' ? 'warning' : 'danger'); ?>"></i>
                            </div>
                            <div class="check-details">
                                <strong><?php echo $check['name']; ?></strong>
                                <p><?php echo $check['message']; ?></p>
                            </div>
                            <?php if ($check['status'] !== 'ok'): ?>
                            <button class="btn btn-sm btn-outline" onclick="fixIssue('<?php echo $check['id']; ?>')">
                                Fix
                            </button>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Quick Actions</h3>
                </div>
                <div class="chart-body">
                    <div class="quick-actions-grid">
                        <button class="quick-action" onclick="location.href='users.php?action=add'">
                            <i class="fas fa-user-plus"></i>
                            <span>Add New User</span>
                        </button>
                        <button class="quick-action" onclick="runBackup()">
                            <i class="fas fa-database"></i>
                            <span>Backup Database</span>
                        </button>
                        <button class="quick-action" onclick="clearCache()">
                            <i class="fas fa-broom"></i>
                            <span>Clear Cache</span>
                        </button>
                        <button class="quick-action" onclick="sendSystemAlert()">
                            <i class="fas fa-bullhorn"></i>
                            <span>Send Alert</span>
                        </button>
                        <button class="quick-action" onclick="viewAuditLog()">
                            <i class="fas fa-clipboard-list"></i>
                            <span>Audit Log</span>
                        </button>
                        <button class="quick-action" onclick="systemSettings()">
                            <i class="fas fa-cog"></i>
                            <span>Settings</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="../assets/js/dashboard.js"></script>
    <script src="../assets/js/charts.js"></script>
    <script>
        // Initialize charts
        document.addEventListener('DOMContentLoaded', function() {
            // Usage by Lab chart
            const usageCtx = document.getElementById('usageChart').getContext('2d');
            new Chart(usageCtx, {
                type: 'bar',
                data: {
                    labels: ['Medical', 'Software', 'Physics'],
                    datasets: [{
                        label: 'Equipment Count',
                        data: [
                            <?php echo $stats['medical_equipment']; ?>,
                            <?php echo $stats['software_equipment']; ?>,
                            <?php echo $stats['physics_equipment']; ?>
                        ],
                        backgroundColor: ['#e74c3c', '#3498db', '#2ecc71']
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
            
            // Equipment Distribution chart
            const equipCtx = document.getElementById('equipmentChart').getContext('2d');
            new Chart(equipCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Operational', 'Maintenance', 'Out of Service', 'Retired'],
                    datasets: [{
                        data: [
                            <?php echo $stats['operational_equipment']; ?>,
                            <?php echo $stats['maintenance_equipment']; ?>,
                            <?php echo $stats['out_of_service']; ?>,
                            <?php echo $stats['retired_equipment']; ?>
                        ],
                        backgroundColor: ['#28a745', '#ffc107', '#dc3545', '#6c757d']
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
        });
        
        function runSystemCheck() {
            fetch('../api/admin/system-check.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('System check completed: ' + data.message);
                        location.reload();
                    } else {
                        alert('System check failed: ' + data.message);
                    }
                });
        }
        
        function showSystemLogs() {
            window.open('activity-logs.php', '_blank');
        }
        
        function showSystemIssues() {
            window.open('system-issues.php', '_blank');
        }
        
        function runBackup() {
            if (confirm('Create a backup of the database? This may take a moment.')) {
                fetch('../api/admin/backup.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Backup created successfully: ' + data.filename);
                            window.open(data.download_url, '_blank');
                        } else {
                            alert('Backup failed: ' + data.message);
                        }
                    });
            }
        }
        
        function clearCache() {
            fetch('../api/admin/clear-cache.php')
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                });
        }
        
        function sendSystemAlert() {
            const message = prompt('Enter alert message for all users:');
            if (message) {
                fetch('../api/admin/send-alert.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ message: message })
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                });
            }
        }
        
        function viewAuditLog() {
            window.open('audit-log.php', '_blank');
        }
        
        function systemSettings() {
            window.location.href = 'system-settings.php';
        }
        
        function fixIssue(issueId) {
            fetch('../api/admin/fix-issue.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ issue_id: issueId })
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if (data.success) {
                    location.reload();
                }
            });
        }
    </script>
</body>
</html>

<?php
// Helper functions for admin dashboard
function getAdminDashboardStats() {
    global $db;
    
    $stats = [
        'total_users' => 0,
        'total_equipment' => 0,
        'operational_equipment' => 0,
        'maintenance_equipment' => 0,
        'out_of_service' => 0,
        'retired_equipment' => 0,
        'active_bookings' => 0,
        'open_tickets' => 0,
        'system_issues' => 0,
        'pending_actions' => 0,
        'medical_equipment' => 0,
        'software_equipment' => 0,
        'physics_equipment' => 0
    ];
    
    try {
        // User statistics
        $sql = "SELECT COUNT(*) as count FROM users WHERE is_active = 1";
        $result = $db->query($sql);
        $stats['total_users'] = $result->fetch_assoc()['count'];
        
        // Equipment statistics
        $sql = "SELECT 
                COUNT(*) as total,
                SUM(status = 'operational') as operational,
                SUM(status = 'under_maintenance') as maintenance,
                SUM(status = 'out_of_service') as out_of_service,
                SUM(status = 'retired') as retired
                FROM equipment";
        $result = $db->query($sql);
        $equipmentStats = $result->fetch_assoc();
        
        $stats['total_equipment'] = $equipmentStats['total'];
        $stats['operational_equipment'] = $equipmentStats['operational'];
        $stats['maintenance_equipment'] = $equipmentStats['maintenance'];
        $stats['out_of_service'] = $equipmentStats['out_of_service'];
        $stats['retired_equipment'] = $equipmentStats['retired'];
        
        // Equipment by lab
        $sql = "SELECT lab_type, COUNT(*) as count FROM equipment GROUP BY lab_type";
        $result = $db->query($sql);
        while ($row = $result->fetch_assoc()) {
            if ($row['lab_type'] === 'medical') {
                $stats['medical_equipment'] = $row['count'];
            } elseif ($row['lab_type'] === 'software') {
                $stats['software_equipment'] = $row['count'];
            } elseif ($row['lab_type'] === 'physics') {
                $stats['physics_equipment'] = $row['count'];
            }
        }
        
        // Active bookings
        $sql = "SELECT COUNT(*) as count FROM bookings 
                WHERE status IN ('approved', 'active') 
                AND start_time <= NOW() AND end_time >= NOW()";
        $result = $db->query($sql);
        $stats['active_bookings'] = $result->fetch_assoc()['count'];
        
        // Open maintenance tickets
        $sql = "SELECT COUNT(*) as count FROM maintenance_tickets 
                WHERE status IN ('open', 'in_progress')";
        $result = $db->query($sql);
        $stats['open_tickets'] = $result->fetch_assoc()['count'];
        
        // System issues (simplified)
        $stats['system_issues'] = checkForSystemIssues();
        $stats['pending_actions'] = $stats['system_issues'] + $stats['open_tickets'];
        
    } catch (Exception $e) {
        // Use default stats
    }
    
    return $stats;
}

function getRecentActivities($limit = 10) {
    global $db;
    
    try {
        $sql = "SELECT al.*, u.full_name as user_name 
                FROM activity_logs al
                LEFT JOIN users u ON al.user_id = u.id
                ORDER BY al.created_at DESC 
                LIMIT ?";
        
        $result = $db->query($sql, [$limit]);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getActivityBadgeColor($action) {
    $colors = [
        'CREATE' => 'success',
        'UPDATE' => 'info',
        'DELETE' => 'danger',
        'LOGIN' => 'primary',
        'LOGOUT' => 'secondary',
        'APPROVE' => 'success',
        'REJECT' => 'danger'
    ];
    
    return $colors[$action] ?? 'secondary';
}

function checkForSystemIssues() {
    global $db;
    
    $issues = 0;
    
    try {
        // Check for overdue calibrations
        $sql = "SELECT COUNT(*) as count FROM calibration_logs 
                WHERE next_calibration_date < CURDATE()";
        $result = $db->query($sql);
        $overdueCalibrations = $result->fetch_assoc()['count'];
        if ($overdueCalibrations > 0) $issues++;
        
        // Check for expired consumables
        $sql = "SELECT COUNT(*) as count FROM consumables 
                WHERE expiry_date < CURDATE() AND quantity > 0";
        $result = $db->query($sql);
        $expiredConsumables = $result->fetch_assoc()['count'];
        if ($expiredConsumables > 0) $issues++;
        
        // Check for licenses expiring soon
        $sql = "SELECT COUNT(*) as count FROM software_licenses 
                WHERE renewal_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
        $result = $db->query($sql);
        $expiringLicenses = $result->fetch_assoc()['count'];
        if ($expiringLicenses > 0) $issues++;
        
        return $issues;
        
    } catch (Exception $e) {
        return 0;
    }
}

function performHealthChecks() {
    global $db;
    
    $checks = [];
    
    // Database connection check
    try {
        $db->query("SELECT 1");
        $checks[] = [
            'id' => 'database',
            'name' => 'Database Connection',
            'status' => 'ok',
            'message' => 'Connected successfully'
        ];
    } catch (Exception $e) {
        $checks[] = [
            'id' => 'database',
            'name' => 'Database Connection',
            'status' => 'error',
            'message' => 'Connection failed: ' . $e->getMessage()
        ];
    }
    
    // File system permissions
    $uploadDir = '../../uploads/';
    if (is_writable($uploadDir)) {
        $checks[] = [
            'id' => 'filesystem',
            'name' => 'File System',
            'status' => 'ok',
            'message' => 'Upload directory is writable'
        ];
    } else {
        $checks[] = [
            'id' => 'filesystem',
            'name' => 'File System',
            'status' => 'warning',
            'message' => 'Upload directory is not writable'
        ];
    }
    
    // Session configuration
    if (session_status() === PHP_SESSION_ACTIVE) {
        $checks[] = [
            'id' => 'sessions',
            'name' => 'Session Management',
            'status' => 'ok',
            'message' => 'Sessions are active'
        ];
    } else {
        $checks[] = [
            'id' => 'sessions',
            'name' => 'Session Management',
            'status' => 'warning',
            'message' => 'Sessions are not active'
        ];
    }
    
    // Check for PHP extensions
    $requiredExtensions = ['mysqli', 'json', 'gd'];
    foreach ($requiredExtensions as $ext) {
        if (extension_loaded($ext)) {
            $checks[] = [
                'id' => 'extension_' . $ext,
                'name' => 'PHP Extension: ' . $ext,
                'status' => 'ok',
                'message' => 'Extension is loaded'
            ];
        } else {
            $checks[] = [
                'id' => 'extension_' . $ext,
                'name' => 'PHP Extension: ' . $ext,
                'status' => 'warning',
                'message' => 'Extension is not loaded'
            ];
        }
    }
    
    // Check disk space
    $freeSpace = disk_free_space('/');
    $totalSpace = disk_total_space('/');
    $percentFree = ($freeSpace / $totalSpace) * 100;
    
    if ($percentFree > 20) {
        $checks[] = [
            'id' => 'diskspace',
            'name' => 'Disk Space',
            'status' => 'ok',
            'message' => round($percentFree, 1) . '% free space available'
        ];
    } elseif ($percentFree > 10) {
        $checks[] = [
            'id' => 'diskspace',
            'name' => 'Disk Space',
            'status' => 'warning',
            'message' => 'Low disk space: ' . round($percentFree, 1) . '% free'
        ];
    } else {
        $checks[] = [
            'id' => 'diskspace',
            'name' => 'Disk Space',
            'status' => 'error',
            'message' => 'Critical disk space: ' . round($percentFree, 1) . '% free'
        ];
    }
    
    return $checks;
}
?>