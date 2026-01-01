<?php
require_once '../../includes/auth.php';
requirePermission('software_manager', 'software');
require_once '../../includes/functions.php';

$user = $auth->getCurrentUser();
$stats = getDashboardStats('software');

// Get recent activities
$activities = [];
$equipmentList = [];
$recentBookings = [];

try {
    // Get recent equipment
    $equipmentSql = "SELECT e.*, u.full_name as created_by_name 
                    FROM equipment e 
                    LEFT JOIN users u ON e.created_by = u.id 
                    WHERE e.lab_type = 'software' 
                    ORDER BY e.created_at DESC LIMIT 5";
    $result = $db->query($equipmentSql);
    $equipmentList = $result->fetch_all(MYSQLI_ASSOC);
    
    // Get recent bookings
    $bookingSql = "SELECT b.*, e.name as equipment_name, u.full_name as user_name 
                  FROM bookings b 
                  JOIN equipment e ON b.equipment_id = e.id 
                  JOIN users u ON b.user_id = u.id 
                  WHERE e.lab_type = 'software' 
                  ORDER BY b.created_at DESC LIMIT 5";
    $result = $db->query($bookingSql);
    $recentBookings = $result->fetch_all(MYSQLI_ASSOC);
    
} catch (Exception $e) {
    error_log("Error loading dashboard data: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Software Lab Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="dashboard" data-lab-type="software">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-brand">
                <i class="fas fa-laptop-code"></i>
                <span>Software Lab</span>
            </div>
            <button class="sidebar-toggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        
        <div class="sidebar-user">
            <div class="user-avatar">
                <i class="fas fa-user-tie"></i>
            </div>
            <div class="user-info">
                <h4><?php echo $user['full_name']; ?></h4>
                <p>Software Lab Manager</p>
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
                    <a href="equipment.php">
                        <i class="fas fa-desktop"></i>
                        <span>Equipment</span>
                        <span class="badge"><?php echo $stats['total_equipment']; ?></span>
                    </a>
                </li>
                <li>
                    <a href="licenses.php">
                        <i class="fas fa-key"></i>
                        <span>Software Licenses</span>
                    </a>
                </li>
                <li>
                    <a href="../software/bookings.php">
                        <i class="fas fa-calendar-check"></i>
                        <span>Bookings</span>
                        <span class="badge badge-info"><?php echo $stats['today_bookings']; ?></span>
                    </a>
                </li>
                <li>
                    <a href="../software/maintenance.php">
                        <i class="fas fa-tools"></i>
                        <span>Maintenance</span>
                        <?php if ($stats['pending_tickets'] > 0): ?>
                        <span class="badge badge-warning"><?php echo $stats['pending_tickets']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="../software/reports.php">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reports</span>
                    </a>
                </li>
                <li class="nav-divider"></li>
                <li>
                    <a href="../../logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </nav>
        
        <div class="sidebar-footer">
            <div class="lab-status">
                <div class="status-indicator operational"></div>
                <span>All Systems Operational</span>
            </div>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header class="dashboard-header">
            <div class="header-left">
                <h1>Software Lab Dashboard</h1>
                <p class="subtitle">Welcome back, <?php echo $user['full_name']; ?></p>
            </div>
            <div class="header-right">
                <div class="header-actions">
                    <button class="btn btn-primary" onclick="location.href='equipment.php?action=add'">
                        <i class="fas fa-plus"></i> Add Equipment
                    </button>
                    <button class="btn btn-outline" onclick="window.print()">
                        <i class="fas fa-print"></i> Print Report
                    </button>
                </div>
                <div class="header-notifications">
                    <button class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-count">3</span>
                    </button>
                </div>
            </div>
        </header>
        
        <!-- Stats Cards -->
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon software">
                    <i class="fas fa-desktop"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_equipment']; ?></h3>
                    <p>Total Equipment</p>
                </div>
                <div class="stat-trend up">
                    <i class="fas fa-arrow-up"></i> 8%
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['operational']; ?></h3>
                    <p>Operational</p>
                </div>
                <div class="stat-trend">
                    <?php echo round(($stats['operational'] / $stats['total_equipment']) * 100, 1); ?>%
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-tools"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['under_maintenance']; ?></h3>
                        <p>Under Maintenance</p>
                    </div>
                    <div class="stat-trend down">
                        <i class="fas fa-arrow-down"></i> 3%
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon info">
                    <i class="fas fa-key"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo getLicenseStats()['total']; ?></h3>
                    <p>Active Licenses</p>
                </div>
                <a href="licenses.php" class="stat-link">Manage</a>
            </div>
        </div>
        
        <!-- Charts -->
        <div class="dashboard-grid">
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Equipment Utilization</h3>
                    <select class="chart-filter" onchange="updateChartData(this.value)">
                        <option value="week">This Week</option>
                        <option value="month" selected>This Month</option>
                        <option value="year">This Year</option>
                    </select>
                </div>
                <div class="chart-body">
                    <canvas id="utilizationChart"></canvas>
                </div>
            </div>
            
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Equipment by Type</h3>
                </div>
                <div class="chart-body">
                    <canvas id="typeChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Recent Equipment -->
        <div class="table-card">
            <div class="table-header">
                <h3>Recent Equipment</h3>
                <a href="equipment.php" class="btn btn-sm btn-outline">View All</a>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Serial No</th>
                            <th>Equipment Name</th>
                            <th>Type</th>
                            <th>Specifications</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($equipmentList as $equipment): 
                            $details = getSoftwareEquipmentDetails($equipment['id']);
                        ?>
                        <tr>
                            <td><code><?php echo $equipment['serial_number']; ?></code></td>
                            <td>
                                <strong><?php echo $equipment['name']; ?></strong>
                                <small class="text-muted"><?php echo $equipment['manufacturer']; ?> <?php echo $equipment['model']; ?></small>
                            </td>
                            <td><?php echo $equipment['category']; ?></td>
                            <td>
                                <small>
                                    <?php if ($details): ?>
                                    CPU: <?php echo $details['cpu'] ?? 'N/A'; ?><br>
                                    RAM: <?php echo $details['ram_gb'] ?? 'N/A'; ?>GB<br>
                                    Storage: <?php echo $details['storage_gb'] ?? 'N/A'; ?>GB
                                    <?php endif; ?>
                                </small>
                            </td>
                            <td><?php echo getEquipmentStatusBadge($equipment['status']); ?></td>
                            <td class="actions">
                                <a href="equipment.php?id=<?php echo $equipment['id']; ?>" class="btn btn-sm btn-outline">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="equipment.php?id=<?php echo $equipment['id']; ?>&action=edit" class="btn btn-sm btn-outline">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Recent Bookings -->
        <div class="table-card">
            <div class="table-header">
                <h3>Recent Bookings</h3>
                <a href="../software/bookings.php" class="btn btn-sm btn-outline">View All</a>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Equipment</th>
                            <th>User</th>
                            <th>Date & Time</th>
                            <th>Purpose</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentBookings as $booking): ?>
                        <tr>
                            <td><?php echo $booking['equipment_name']; ?></td>
                            <td><?php echo $booking['user_name']; ?></td>
                            <td>
                                <?php echo formatDate($booking['start_time'], 'M d, Y H:i'); ?><br>
                                <small>to <?php echo formatDate($booking['end_time'], 'H:i'); ?></small>
                            </td>
                            <td><?php echo ucfirst($booking['purpose']); ?></td>
                            <td>
                                <?php
                                $statusColors = [
                                    'pending' => 'warning',
                                    'approved' => 'success',
                                    'active' => 'info',
                                    'completed' => 'secondary',
                                    'cancelled' => 'danger'
                                ];
                                ?>
                                <span class="badge badge-<?php echo $statusColors[$booking['status']] ?? 'secondary'; ?>">
                                    <?php echo ucfirst($booking['status']); ?>
                                </span>
                            </td>
                            <td class="actions">
                                <?php if ($booking['status'] === 'pending'): ?>
                                <button class="btn btn-sm btn-success" onclick="approveBooking(<?php echo $booking['id']; ?>)">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- License Alerts -->
        <div class="alerts-section">
            <h3>License Management</h3>
            <?php
            $licenseAlerts = getLicenseAlerts();
            if (!empty($licenseAlerts)): 
            ?>
            <div class="alerts-grid">
                <?php foreach ($licenseAlerts as $alert): ?>
                <div class="alert alert-<?php echo $alert['priority']; ?>">
                    <i class="fas fa-key"></i>
                    <div>
                        <strong><?php echo $alert['software_name']; ?></strong>
                        <p><?php echo $alert['message']; ?></p>
                    </div>
                    <a href="licenses.php?id=<?php echo $alert['id']; ?>" class="alert-action">Manage</a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <div>
                    <strong>All Licenses Active</strong>
                    <p>No license renewals required at this time</p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="../../assets/js/dashboard.js"></script>
    <script src="../../assets/js/charts.js"></script>
    <script>
        // Initialize charts
        document.addEventListener('DOMContentLoaded', function() {
            // Equipment Type Chart
            const typeCtx = document.getElementById('typeChart').getContext('2d');
            new Chart(typeCtx, {
                type: 'pie',
                data: {
                    labels: ['Workstations', 'Servers', 'Laptops', 'Networking', 'Other'],
                    datasets: [{
                        data: [35, 15, 25, 10, 15],
                        backgroundColor: [
                            '#3498db',
                            '#e74c3c',
                            '#2ecc71',
                            '#f39c12',
                            '#9b59b6'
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
            
            // Utilization Chart
            const utilCtx = document.getElementById('utilizationChart').getContext('2d');
            new Chart(utilCtx, {
                type: 'bar',
                data: {
                    labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    datasets: [{
                        label: 'High-end Workstations',
                        data: [85, 92, 78, 95, 88, 65, 45],
                        backgroundColor: '#3498db'
                    }, {
                        label: 'Servers',
                        data: [95, 98, 92, 99, 96, 85, 75],
                        backgroundColor: '#2ecc71'
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100
                        }
                    }
                }
            });
        });
        
        function updateChartData(range) {
            // In production, this would fetch new data based on the range
            console.log('Updating charts for range:', range);
        }
        
        function approveBooking(bookingId) {
            if (confirm('Are you sure you want to approve this booking?')) {
                fetch('../../api/booking.php?action=approve', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ id: bookingId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Failed to approve booking: ' + data.message);
                    }
                });
            }
        }
    </script>
</body>
</html>

<?php
// Helper functions for software lab
function getSoftwareEquipmentDetails($equipmentId) {
    global $db;
    
    try {
        $sql = "SELECT * FROM software_equipment_details WHERE equipment_id = ?";
        $result = $db->query($sql, [$equipmentId]);
        return $result->fetch_assoc();
    } catch (Exception $e) {
        return null;
    }
}

function getLicenseStats() {
    global $db;
    
    $stats = ['total' => 0, 'expiring_soon' => 0];
    
    try {
        $sql = "SELECT COUNT(*) as total FROM software_licenses WHERE lab_type = 'software'";
        $result = $db->query($sql);
        $stats['total'] = $result->fetch_assoc()['total'];
        
        $sql = "SELECT COUNT(*) as expiring_soon FROM software_licenses 
                WHERE lab_type = 'software' 
                AND renewal_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        $result = $db->query($sql);
        $stats['expiring_soon'] = $result->fetch_assoc()['expiring_soon'];
    } catch (Exception $e) {
        // Use default stats
    }
    
    return $stats;
}

function getLicenseAlerts() {
    global $db;
    
    $alerts = [];
    
    try {
        // Licenses expiring within 30 days
        $sql = "SELECT * FROM software_licenses 
                WHERE lab_type = 'software' 
                AND renewal_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                AND renewal_date > CURDATE()
                ORDER BY renewal_date ASC
                LIMIT 5";
        
        $result = $db->query($sql);
        while ($row = $result->fetch_assoc()) {
            $days = floor((strtotime($row['renewal_date']) - time()) / (60 * 60 * 24));
            $alerts[] = [
                'id' => $row['id'],
                'software_name' => $row['software_name'],
                'message' => "Expires in {$days} days",
                'priority' => $days <= 7 ? 'danger' : ($days <= 14 ? 'warning' : 'info')
            ];
        }
        
        // Licenses with low seat availability
        $sql = "SELECT * FROM software_licenses 
                WHERE lab_type = 'software' 
                AND seats_used >= seats_available * 0.9
                ORDER BY (seats_used / seats_available) DESC
                LIMIT 3";
        
        $result = $db->query($sql);
        while ($row = $result->fetch_assoc()) {
            $percentage = round(($row['seats_used'] / $row['seats_available']) * 100);
            $alerts[] = [
                'id' => $row['id'],
                'software_name' => $row['software_name'],
                'message' => "{$percentage}% seats used",
                'priority' => $percentage >= 95 ? 'danger' : 'warning'
            ];
        }
        
    } catch (Exception $e) {
        // Return empty alerts on error
    }
    
    return $alerts;
}
?>