<?php
require_once '../../includes/auth.php';
requirePermission('medical_manager', 'medical');
require_once '../../includes/functions.php';

$user = $auth->getCurrentUser();
$stats = getDashboardStats('medical');

// Get recent activities
$activities = [];
$equipmentList = [];
$recentBookings = [];

try {
    // Get recent equipment
    $equipmentSql = "SELECT e.*, u.full_name as created_by_name 
                    FROM equipment e 
                    LEFT JOIN users u ON e.created_by = u.id 
                    WHERE e.lab_type = 'medical' 
                    ORDER BY e.created_at DESC LIMIT 5";
    $result = $db->query($equipmentSql);
    $equipmentList = $result->fetch_all(MYSQLI_ASSOC);
    
    // Get recent bookings
    $bookingSql = "SELECT b.*, e.name as equipment_name, u.full_name as user_name 
                  FROM bookings b 
                  JOIN equipment e ON b.equipment_id = e.id 
                  JOIN users u ON b.user_id = u.id 
                  WHERE e.lab_type = 'medical' 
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
    <title>Medical Lab Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="dashboard">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-brand">
                <i class="fas fa-heartbeat"></i>
                <span>Medical Lab</span>
            </div>
            <button class="sidebar-toggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        
        <div class="sidebar-user">
            <div class="user-avatar">
                <i class="fas fa-user-md"></i>
            </div>
            <div class="user-info">
                <h4><?php echo $user['full_name']; ?></h4>
                <p>Medical Lab Manager</p>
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
                        <i class="fas fa-microscope"></i>
                        <span>Equipment</span>
                        <span class="badge"><?php echo $stats['total_equipment']; ?></span>
                    </a>
                </li>
                <li>
                    <a href="consumables.php">
                        <i class="fas fa-prescription-bottle"></i>
                        <span>Consumables</span>
                        <?php if ($stats['low_stock'] > 0): ?>
                        <span class="badge badge-danger"><?php echo $stats['low_stock']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="../medical/bookings.php">
                        <i class="fas fa-calendar-check"></i>
                        <span>Bookings</span>
                        <span class="badge badge-info"><?php echo $stats['today_bookings']; ?></span>
                    </a>
                </li>
                <li>
                    <a href="../medical/maintenance.php">
                        <i class="fas fa-tools"></i>
                        <span>Maintenance</span>
                        <?php if ($stats['pending_tickets'] > 0): ?>
                        <span class="badge badge-warning"><?php echo $stats['pending_tickets']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="../medical/reports.php">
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
                <h1>Medical Lab Dashboard</h1>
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
                <div class="stat-icon medical">
                    <i class="fas fa-microscope"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_equipment']; ?></h3>
                    <p>Total Equipment</p>
                </div>
                <div class="stat-trend up">
                    <i class="fas fa-arrow-up"></i> 12%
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
                <div class="stat-icon warning">
                    <i class="fas fa-tools"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['under_maintenance']; ?></h3>
                    <p>Under Maintenance</p>
                </div>
                <div class="stat-trend down">
                    <i class="fas fa-arrow-down"></i> 5%
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-card">
                    <div class="stat-icon danger">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['low_stock']; ?></h3>
                        <p>Low Stock Items</p>
                    </div>
                    <a href="consumables.php" class="stat-link">View All</a>
                </div>
            </div>
        </div>
        
        <!-- Charts -->
        <div class="dashboard-grid">
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Equipment Utilization</h3>
                    <select class="chart-filter">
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
                    <h3>Equipment Status Distribution</h3>
                </div>
                <div class="chart-body">
                    <canvas id="statusChart"></canvas>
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
                            <th>Category</th>
                            <th>Status</th>
                            <th>Location</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($equipmentList as $equipment): ?>
                        <tr>
                            <td><code><?php echo $equipment['serial_number']; ?></code></td>
                            <td>
                                <strong><?php echo $equipment['name']; ?></strong>
                                <small class="text-muted"><?php echo $equipment['manufacturer']; ?> <?php echo $equipment['model']; ?></small>
                            </td>
                            <td><?php echo $equipment['category']; ?></td>
                            <td><?php echo getEquipmentStatusBadge($equipment['status']); ?></td>
                            <td><?php echo $equipment['location']; ?></td>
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
                <a href="../medical/bookings.php" class="btn btn-sm btn-outline">View All</a>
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
        
        <!-- Alerts -->
        <div class="alerts-section">
            <h3>Important Alerts</h3>
            <div class="alerts-grid">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <strong>Calibration Due</strong>
                        <p>2 equipment items require calibration this week</p>
                    </div>
                    <a href="calibrations.php" class="alert-action">View</a>
                </div>
                <div class="alert alert-danger">
                    <i class="fas fa-prescription-bottle"></i>
                    <div>
                        <strong>Low Stock</strong>
                        <p>5 consumable items are below minimum quantity</p>
                    </div>
                    <a href="consumables.php" class="alert-action">Restock</a>
                </div>
                <div class="alert alert-info">
                    <i class="fas fa-calendar"></i>
                    <div>
                        <strong>Upcoming Maintenance</strong>
                        <p>3 preventive maintenance tasks scheduled</p>
                    </div>
                    <a href="maintenance.php" class="alert-action">Schedule</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="../../assets/js/dashboard.js"></script>
    <script src="../../assets/js/charts.js"></script>
    <script>
        // Initialize charts
        document.addEventListener('DOMContentLoaded', function() {
            // Equipment Status Chart
            const statusCtx = document.getElementById('statusChart').getContext('2d');
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Operational', 'Under Maintenance', 'Out of Service'],
                    datasets: [{
                        data: [<?php echo $stats['operational']; ?>, <?php echo $stats['under_maintenance']; ?>, <?php echo $stats['total_equipment'] - $stats['operational'] - $stats['under_maintenance']; ?>],
                        backgroundColor: [
                            '#28a745',
                            '#ffc107',
                            '#dc3545'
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
            
            // Utilization Chart
            const utilCtx = document.getElementById('utilizationChart').getContext('2d');
            new Chart(utilCtx, {
                type: 'line',
                data: {
                    labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    datasets: [{
                        label: 'Utilization %',
                        data: [65, 78, 72, 85, 90, 45, 30],
                        borderColor: '#007bff',
                        backgroundColor: 'rgba(0, 123, 255, 0.1)',
                        fill: true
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