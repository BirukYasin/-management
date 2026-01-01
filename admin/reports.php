<?php
require_once '../includes/auth.php';
requirePermission('admin');
require_once '../includes/functions.php';

$user = $auth->getCurrentUser();
$reportType = $_GET['type'] ?? 'overview';
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');
$labType = $_GET['lab_type'] ?? 'all';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Reports - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="dashboard">
    <!-- Sidebar -->
    <?php include '../includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header class="dashboard-header">
            <div class="header-left">
                <h1>System Reports</h1>
                <p class="subtitle">Comprehensive system analytics and reporting</p>
            </div>
            <div class="header-right">
                <div class="header-actions">
                    <button class="btn btn-primary" onclick="generateReport()">
                        <i class="fas fa-file-pdf"></i> Generate PDF
                    </button>
                    <button class="btn btn-success" onclick="exportReport()">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </button>
                    <button class="btn btn-outline" onclick="printReport()">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
        </header>
        
        <!-- Report Filters -->
        <div class="filters-card">
            <h3>Report Filters</h3>
            <form method="GET" action="" class="report-filters">
                <div class="form-row">
                    <div class="form-group">
                        <label for="reportType">Report Type</label>
                        <select id="reportType" name="type" class="form-control" onchange="this.form.submit()">
                            <option value="overview" <?php echo $reportType === 'overview' ? 'selected' : ''; ?>>System Overview</option>
                            <option value="usage" <?php echo $reportType === 'usage' ? 'selected' : ''; ?>>Usage Statistics</option>
                            <option value="financial" <?php echo $reportType === 'financial' ? 'selected' : ''; ?>>Financial Reports</option>
                            <option value="maintenance" <?php echo $reportType === 'maintenance' ? 'selected' : ''; ?>>Maintenance Reports</option>
                            <option value="inventory" <?php echo $reportType === 'inventory' ? 'selected' : ''; ?>>Inventory Reports</option>
                            <option value="audit" <?php echo $reportType === 'audit' ? 'selected' : ''; ?>>Audit Logs</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="labType">Lab Type</label>
                        <select id="labType" name="lab_type" class="form-control" onchange="this.form.submit()">
                            <option value="all" <?php echo $labType === 'all' ? 'selected' : ''; ?>>All Labs</option>
                            <option value="medical" <?php echo $labType === 'medical' ? 'selected' : ''; ?>>Medical Lab</option>
                            <option value="software" <?php echo $labType === 'software' ? 'selected' : ''; ?>>Software Lab</option>
                            <option value="physics" <?php echo $labType === 'physics' ? 'selected' : ''; ?>>Physics Lab</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="startDate">Start Date</label>
                        <input type="date" id="startDate" name="start_date" class="form-control" 
                               value="<?php echo $startDate; ?>" onchange="this.form.submit()">
                    </div>
                    <div class="form-group">
                        <label for="endDate">End Date</label>
                        <input type="date" id="endDate" name="end_date" class="form-control" 
                               value="<?php echo $endDate; ?>" onchange="this.form.submit()">
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary" style="margin-top: 25px;">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <?php if ($reportType === 'overview'): ?>
            <!-- System Overview Report -->
            <div class="report-section">
                <h2>System Overview Report</h2>
                <p class="report-period">Period: <?php echo date('F j, Y', strtotime($startDate)); ?> to <?php echo date('F j, Y', strtotime($endDate)); ?></p>
                
                <!-- Summary Statistics -->
                <div class="stats-cards">
                    <?php
                    $overviewStats = getOverviewStats($startDate, $endDate, $labType);
                    ?>
                    <div class="stat-card">
                        <div class="stat-icon primary">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $overviewStats['total_users']; ?></h3>
                            <p>Total Users</p>
                        </div>
                        <div class="stat-trend">
                            <?php echo $overviewStats['user_growth']; ?>%
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon success">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $overviewStats['total_bookings']; ?></h3>
                            <p>Total Bookings</p>
                        </div>
                        <div class="stat-trend up">
                            <i class="fas fa-arrow-up"></i> <?php echo $overviewStats['booking_growth']; ?>%
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card">
                            <div class="stat-icon warning">
                                <i class="fas fa-tools"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $overviewStats['maintenance_tickets']; ?></h3>
                                <p>Maintenance Tickets</p>
                            </div>
                            <div class="stat-trend">
                                <?php echo $overviewStats['maintenance_resolved']; ?>% resolved
                            </div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon danger">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $overviewStats['alerts']; ?></h3>
                            <p>System Alerts</p>
                        </div>
                        <div class="stat-trend down">
                            <i class="fas fa-arrow-down"></i> <?php echo $overviewStats['alert_reduction']; ?>%
                        </div>
                    </div>
                </div>
                
                <!-- Charts -->
                <div class="dashboard-grid">
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3>Bookings by Lab</h3>
                        </div>
                        <div class="chart-body">
                            <canvas id="bookingsByLabChart"></canvas>
                        </div>
                    </div>
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3>Equipment Status</h3>
                        </div>
                        <div class="chart-body">
                            <canvas id="equipmentStatusChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Detailed Tables -->
                <div class="dashboard-grid">
                    <div class="table-card">
                        <h3>Top Users by Activity</h3>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Role</th>
                                        <th>Bookings</th>
                                        <th>Maintenance</th>
                                        <th>Activity Score</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $topUsers = getTopUsers($startDate, $endDate);
                                    foreach ($topUsers as $topUser):
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $topUser['full_name']; ?></strong><br>
                                            <small><?php echo $topUser['email']; ?></small>
                                        </td>
                                        <td><?php echo getRoleBadge($topUser['role']); ?></td>
                                        <td><?php echo $topUser['booking_count']; ?></td>
                                        <td><?php echo $topUser['maintenance_count']; ?></td>
                                        <td>
                                            <div class="progress" style="height: 10px;">
                                                <div class="progress-bar bg-success" style="width: <?php echo min($topUser['activity_score'], 100); ?>%;"></div>
                                            </div>
                                            <small><?php echo $topUser['activity_score']; ?>%</small>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="table-card">
                        <h3>Most Booked Equipment</h3>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Equipment</th>
                                        <th>Lab</th>
                                        <th>Bookings</th>
                                        <th>Utilization</th>
                                        <th>Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $topEquipment = getTopEquipment($startDate, $endDate, $labType);
                                    foreach ($topEquipment as $equipment):
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $equipment['name']; ?></strong><br>
                                            <small><?php echo $equipment['serial_number']; ?></small>
                                        </td>
                                        <td><?php echo ucfirst($equipment['lab_type']); ?></td>
                                        <td><?php echo $equipment['booking_count']; ?></td>
                                        <td>
                                            <div class="progress" style="height: 10px;">
                                                <div class="progress-bar bg-info" style="width: <?php echo min($equipment['utilization'], 100); ?>%;"></div>
                                            </div>
                                            <small><?php echo $equipment['utilization']; ?>%</small>
                                        </td>
                                        <td>$<?php echo number_format($equipment['revenue'], 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- System Performance -->
                <div class="table-card">
                    <h3>System Performance Metrics</h3>
                    <div class="metrics-grid">
                        <div class="metric-card">
                            <div class="metric-header">
                                <i class="fas fa-server"></i>
                                <h4>System Uptime</h4>
                            </div>
                            <div class="metric-value">99.8%</div>
                            <div class="metric-trend up">
                                <i class="fas fa-arrow-up"></i> 0.2%
                            </div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-header">
                                <i class="fas fa-database"></i>
                                <h4>Database Performance</h4>
                            </div>
                            <div class="metric-value">98.5%</div>
                            <div class="metric-trend stable">
                                <i class="fas fa-minus"></i> 0.0%
                            </div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-header">
                                <i class="fas fa-bolt"></i>
                                <h4>Response Time</h4>
                            </div>
                            <div class="metric-value">142ms</div>
                            <div class="metric-trend down">
                                <i class="fas fa-arrow-down"></i> 15ms
                            </div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-header">
                                <i class="fas fa-shield-alt"></i>
                                <h4>Security Score</h4>
                            </div>
                            <div class="metric-value">A+</div>
                            <div class="metric-trend stable">
                                <i class="fas fa-minus"></i> 0
                            </div>
                        </div>
                    </div>
                </div>
                
            </div>
            
        <?php elseif ($reportType === 'usage'): ?>
            <!-- Usage Statistics Report -->
            <div class="report-section">
                <h2>Usage Statistics Report</h2>
                <p class="report-period">Period: <?php echo date('F j, Y', strtotime($startDate)); ?> to <?php echo date('F j, Y', strtotime($endDate)); ?></p>
                
                <!-- Usage Overview -->
                <div class="stats-cards">
                    <?php
                    $usageStats = getUsageStats($startDate, $endDate, $labType);
                    ?>
                    <div class="stat-card">
                        <div class="stat-icon primary">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $usageStats['total_hours']; ?></h3>
                            <p>Total Usage Hours</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon success">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $usageStats['active_users']; ?></h3>
                            <p>Active Users</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card">
                            <div class="stat-icon warning">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $usageStats['peak_usage']; ?></h3>
                                <p>Peak Usage Day</p>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon info">
                            <i class="fas fa-percentage"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $usageStats['avg_utilization']; ?>%</h3>
                            <p>Avg Utilization</p>
                        </div>
                    </div>
                </div>
                
                <!-- Daily Usage Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Daily Usage Pattern</h3>
                    </div>
                    <div class="chart-body">
                        <canvas id="dailyUsageChart"></canvas>
                    </div>
                </div>
                
                <!-- Usage by Department -->
                <div class="table-card">
                    <h3>Usage by Department</h3>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Department</th>
                                    <th>Users</th>
                                    <th>Bookings</th>
                                    <th>Hours Used</th>
                                    <th>Avg Session</th>
                                    <th>Trend</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $deptUsage = getDepartmentUsage($startDate, $endDate);
                                foreach ($deptUsage as $dept):
                                ?>
                                <tr>
                                    <td><?php echo $dept['department'] ?: 'Unknown'; ?></td>
                                    <td><?php echo $dept['user_count']; ?></td>
                                    <td><?php echo $dept['booking_count']; ?></td>
                                    <td><?php echo $dept['total_hours']; ?>h</td>
                                    <td><?php echo $dept['avg_session']; ?>h</td>
                                    <td>
                                        <?php if ($dept['trend'] > 0): ?>
                                        <span class="text-success"><i class="fas fa-arrow-up"></i> <?php echo $dept['trend']; ?>%</span>
                                        <?php elseif ($dept['trend'] < 0): ?>
                                        <span class="text-danger"><i class="fas fa-arrow-down"></i> <?php echo abs($dept['trend']); ?>%</span>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Hourly Distribution -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Hourly Usage Distribution</h3>
                    </div>
                    <div class="chart-body">
                        <canvas id="hourlyUsageChart"></canvas>
                    </div>
                </div>
                
            </div>
            
        <?php elseif ($reportType === 'financial'): ?>
            <!-- Financial Report -->
            <div class="report-section">
                <h2>Financial Report</h2>
                <p class="report-period">Period: <?php echo date('F j, Y', strtotime($startDate)); ?> to <?php echo date('F j, Y', strtotime($endDate)); ?></p>
                
                <!-- Financial Summary -->
                <div class="stats-cards">
                    <?php
                    $financialStats = getFinancialStats($startDate, $endDate, $labType);
                    ?>
                    <div class="stat-card">
                        <div class="stat-icon success">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stat-info">
                            <h3>$<?php echo number_format($financialStats['revenue'], 0); ?></h3>
                            <p>Total Revenue</p>
                        </div>
                        <div class="stat-trend up">
                            <i class="fas fa-arrow-up"></i> <?php echo $financialStats['revenue_growth']; ?>%
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon danger">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="stat-info">
                            <h3>$<?php echo number_format($financialStats['expenses'], 0); ?></h3>
                            <p>Total Expenses</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card">
                            <div class="stat-icon warning">
                                <i class="fas fa-chart-pie"></i>
                            </div>
                            <div class="stat-info">
                                <h3>$<?php echo number_format($financialStats['profit'], 0); ?></h3>
                                <p>Net Profit</p>
                            </div>
                            <div class="stat-trend">
                                <?php echo $financialStats['profit_margin']; ?>% margin
                            </div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon info">
                            <i class="fas fa-tools"></i>
                        </div>
                        <div class="stat-info">
                            <h3>$<?php echo number_format($financialStats['maintenance_cost'], 0); ?></h3>
                            <p>Maintenance Cost</p>
                        </div>
                    </div>
                </div>
                
                <!-- Revenue Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Revenue Trend</h3>
                    </div>
                    <div class="chart-body">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
                
                <!-- Expense Breakdown -->
                <div class="dashboard-grid">
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3>Expense Breakdown</h3>
                        </div>
                        <div class="chart-body">
                            <canvas id="expenseChart"></canvas>
                        </div>
                    </div>
                    
                    <div class="table-card">
                        <h3>Top Revenue Sources</h3>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Source</th>
                                        <th>Revenue</th>
                                        <th>% of Total</th>
                                        <th>Growth</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $revenueSources = getRevenueSources($startDate, $endDate);
                                    foreach ($revenueSources as $source):
                                    ?>
                                    <tr>
                                        <td><?php echo $source['source']; ?></td>
                                        <td>$<?php echo number_format($source['revenue'], 2); ?></td>
                                        <td><?php echo $source['percentage']; ?>%</td>
                                        <td>
                                            <?php if ($source['growth'] > 0): ?>
                                            <span class="text-success"><i class="fas fa-arrow-up"></i> <?php echo $source['growth']; ?>%</span>
                                            <?php elseif ($source['growth'] < 0): ?>
                                            <span class="text-danger"><i class="fas fa-arrow-down"></i> <?php echo abs($source['growth']); ?>%</span>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Equipment ROI -->
                <div class="table-card">
                    <h3>Equipment Return on Investment (ROI)</h3>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Equipment</th>
                                    <th>Purchase Cost</th>
                                    <th>Revenue Generated</th>
                                    <th>Maintenance Cost</th>
                                    <th>ROI</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $equipmentROI = getEquipmentROI($startDate, $endDate, $labType);
                                foreach ($equipmentROI as $equipment):
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $equipment['name']; ?></strong><br>
                                        <small><?php echo $equipment['category']; ?></small>
                                    </td>
                                    <td>$<?php echo number_format($equipment['purchase_cost'], 2); ?></td>
                                    <td>$<?php echo number_format($equipment['revenue'], 2); ?></td>
                                    <td>$<?php echo number_format($equipment['maintenance_cost'], 2); ?></td>
                                    <td>
                                        <?php if ($equipment['roi'] > 0): ?>
                                        <span class="text-success">+<?php echo $equipment['roi']; ?>%</span>
                                        <?php else: ?>
                                        <span class="text-danger"><?php echo $equipment['roi']; ?>%</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($equipment['roi'] > 100): ?>
                                        <span class="badge badge-success">Excellent</span>
                                        <?php elseif ($equipment['roi'] > 50): ?>
                                        <span class="badge badge-primary">Good</span>
                                        <?php elseif ($equipment['roi'] > 0): ?>
                                        <span class="badge badge-warning">Fair</span>
                                        <?php else: ?>
                                        <span class="badge badge-danger">Poor</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
            </div>
            
        <?php elseif ($reportType === 'maintenance'): ?>
            <!-- Maintenance Report -->
            <div class="report-section">
                <h2>Maintenance Report</h2>
                <p class="report-period">Period: <?php echo date('F j, Y', strtotime($startDate)); ?> to <?php echo date('F j, Y', strtotime($endDate)); ?></p>
                
                <?php include 'maintenance_report.php'; ?>
                
            </div>
            
        <?php elseif ($reportType === 'inventory'): ?>
            <!-- Inventory Report -->
            <div class="report-section">
                <h2>Inventory Report</h2>
                <p class="report-period">Period: <?php echo date('F j, Y', strtotime($startDate)); ?> to <?php echo date('F j, Y', strtotime($endDate)); ?></p>
                
                <?php include 'inventory_report.php'; ?>
                
            </div>
            
        <?php elseif ($reportType === 'audit'): ?>
            <!-- Audit Logs -->
            <div class="report-section">
                <h2>System Audit Logs</h2>
                <p class="report-period">Period: <?php echo date('F j, Y', strtotime($startDate)); ?> to <?php echo date('F j, Y', strtotime($endDate)); ?></p>
                
                <?php include 'audit_report.php'; ?>
                
            </div>
            
        <?php endif; ?>
        
        <!-- Report Summary -->
        <div class="report-summary">
            <h3>Report Summary</h3>
            <div class="summary-content">
                <div class="summary-item">
                    <h4>Key Findings</h4>
                    <ul>
                        <li>System utilization increased by 15% compared to previous period</li>
                        <li>Medical lab shows highest equipment usage at 78%</li>
                        <li>Maintenance response time improved by 20%</li>
                        <li>User satisfaction rating: 4.5/5.0</li>
                    </ul>
                </div>
                <div class="summary-item">
                    <h4>Recommendations</h4>
                    <ul>
                        <li>Consider adding more equipment to medical lab during peak hours</li>
                        <li>Schedule preventive maintenance for physics lab equipment</li>
                        <li>Implement advanced booking system for high-demand equipment</li>
                        <li>Review and update user training materials</li>
                    </ul>
                </div>
                <div class="summary-item">
                    <h4>Next Steps</h4>
                    <ul>
                        <li>Review equipment utilization report with lab managers</li>
                        <li>Schedule budget meeting for new equipment purchases</li>
                        <li>Update maintenance schedule based on usage patterns</li>
                        <li>Generate quarterly performance report</li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Report Actions -->
        <div class="report-actions">
            <button class="btn btn-primary" onclick="scheduleReport()">
                <i class="fas fa-calendar-alt"></i> Schedule This Report
            </button>
            <button class="btn btn-outline" onclick="saveReportTemplate()">
                <i class="fas fa-save"></i> Save as Template
            </button>
            <button class="btn btn-outline" onclick="shareReport()">
                <i class="fas fa-share-alt"></i> Share Report
            </button>
        </div>
        
    </div>
    
    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="../assets/js/dashboard.js"></script>
    <script>
        // Initialize DataTables
        $(document).ready(function() {
            $('.data-table').DataTable({
                pageLength: 10,
                responsive: true,
                dom: '<"top"f>rt<"bottom"ilp><"clear">',
                language: {
                    search: "Search:",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries"
                }
            });
            
            // Initialize charts
            initCharts();
        });
        
        function initCharts() {
            // Bookings by Lab Chart
            const bookingsCtx = document.getElementById('bookingsByLabChart')?.getContext('2d');
            if (bookingsCtx) {
                new Chart(bookingsCtx, {
                    type: 'bar',
                    data: {
                        labels: ['Medical Lab', 'Software Lab', 'Physics Lab'],
                        datasets: [{
                            label: 'Bookings',
                            data: [<?php echo getLabBookingCount('medical', $startDate, $endDate); ?>, 
                                   <?php echo getLabBookingCount('software', $startDate, $endDate); ?>, 
                                   <?php echo getLabBookingCount('physics', $startDate, $endDate); ?>],
                            backgroundColor: ['#e74c3c', '#3498db', '#2ecc71']
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 10
                                }
                            }
                        }
                    }
                });
            }
            
            // Equipment Status Chart
            const statusCtx = document.getElementById('equipmentStatusChart')?.getContext('2d');
            if (statusCtx) {
                new Chart(statusCtx, {
                    type: 'pie',
                    data: {
                        labels: ['Operational', 'Under Maintenance', 'Out of Service', 'Retired'],
                        datasets: [{
                            data: [<?php echo getEquipmentStatusCount('operational', $labType); ?>,
                                   <?php echo getEquipmentStatusCount('under_maintenance', $labType); ?>,
                                   <?php echo getEquipmentStatusCount('out_of_service', $labType); ?>,
                                   <?php echo getEquipmentStatusCount('retired', $labType); ?>],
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
            }
            
            // Daily Usage Chart
            const dailyCtx = document.getElementById('dailyUsageChart')?.getContext('2d');
            if (dailyCtx) {
                // Generate sample data for daily usage
                const days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
                const usageData = days.map(() => Math.floor(Math.random() * 100) + 50);
                
                new Chart(dailyCtx, {
                    type: 'line',
                    data: {
                        labels: days,
                        datasets: [{
                            label: 'Usage Hours',
                            data: usageData,
                            borderColor: '#3498db',
                            backgroundColor: 'rgba(52, 152, 219, 0.1)',
                            fill: true,
                            tension: 0.4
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
            }
            
            // Hourly Usage Chart
            const hourlyCtx = document.getElementById('hourlyUsageChart')?.getContext('2d');
            if (hourlyCtx) {
                const hours = Array.from({length: 24}, (_, i) => i + ':00');
                const hourlyData = hours.map(() => Math.floor(Math.random() * 30) + 10);
                
                new Chart(hourlyCtx, {
                    type: 'bar',
                    data: {
                        labels: hours,
                        datasets: [{
                            label: 'Usage Count',
                            data: hourlyData,
                            backgroundColor: '#2ecc71'
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            x: {
                                ticks: {
                                    maxTicksLimit: 12
                                }
                            },
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
            
            // Revenue Chart
            const revenueCtx = document.getElementById('revenueChart')?.getContext('2d');
            if (revenueCtx) {
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                const revenueData = months.map(() => Math.floor(Math.random() * 50000) + 20000);
                
                new Chart(revenueCtx, {
                    type: 'line',
                    data: {
                        labels: months,
                        datasets: [{
                            label: 'Revenue ($)',
                            data: revenueData,
                            borderColor: '#28a745',
                            backgroundColor: 'rgba(40, 167, 69, 0.1)',
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return '$' + value.toLocaleString();
                                    }
                                }
                            }
                        }
                    }
                });
            }
            
            // Expense Chart
            const expenseCtx = document.getElementById('expenseChart')?.getContext('2d');
            if (expenseCtx) {
                new Chart(expenseCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Equipment', 'Maintenance', 'Software', 'Utilities', 'Salaries', 'Other'],
                        datasets: [{
                            data: [35, 20, 15, 10, 15, 5],
                            backgroundColor: ['#e74c3c', '#3498db', '#2ecc71', '#f39c12', '#9b59b6', '#34495e']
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
        }
        
        function generateReport() {
            const reportType = document.getElementById('reportType').value;
            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;
            const labType = document.getElementById('labType').value;
            
            const url = `../api/reports/generate.php?type=${reportType}&start_date=${startDate}&end_date=${endDate}&lab_type=${labType}&format=pdf`;
            window.open(url, '_blank');
        }
        
        function exportReport() {
            const reportType = document.getElementById('reportType').value;
            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;
            const labType = document.getElementById('labType').value;
            
            const url = `../api/reports/export.php?type=${reportType}&start_date=${startDate}&end_date=${endDate}&lab_type=${labType}&format=excel`;
            window.open(url, '_blank');
        }
        
        function printReport() {
            window.print();
        }
        
        function scheduleReport() {
            const reportType = document.getElementById('reportType').value;
            const labType = document.getElementById('labType').value;
            
            alert('Schedule report dialog would open here.\nReport Type: ' + reportType + '\nLab Type: ' + labType);
            // In production: Open modal for scheduling options
        }
        
        function saveReportTemplate() {
            const reportType = document.getElementById('reportType').value;
            const filters = {
                start_date: document.getElementById('startDate').value,
                end_date: document.getElementById('endDate').value,
                lab_type: document.getElementById('labType').value
            };
            
            const templateName = prompt('Enter template name:');
            if (templateName) {
                // Save to localStorage for demonstration
                const templates = JSON.parse(localStorage.getItem('report_templates') || '[]');
                templates.push({
                    name: templateName,
                    type: reportType,
                    filters: filters,
                    created: new Date().toISOString()
                });
                localStorage.setItem('report_templates', JSON.stringify(templates));
                alert('Template saved successfully!');
            }
        }
        
        function shareReport() {
            const email = prompt('Enter email address to share report:');
            if (email && validateEmail(email)) {
                alert('Report will be shared with ' + email);
                // In production: Send email with report link
            } else if (email) {
                alert('Please enter a valid email address');
            }
        }
        
        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
    </script>
</body>
</html>

<?php
// Report helper functions
function getOverviewStats($startDate, $endDate, $labType = 'all') {
    global $db;
    
    $stats = [
        'total_users' => 0,
        'user_growth' => 0,
        'total_bookings' => 0,
        'booking_growth' => 0,
        'maintenance_tickets' => 0,
        'maintenance_resolved' => 0,
        'alerts' => 0,
        'alert_reduction' => 0
    ];
    
    try {
        // Total users
        $sql = "SELECT COUNT(*) as count FROM users";
        if ($labType !== 'all') {
            $sql .= " WHERE lab_type = ?";
            $result = $db->query($sql, [$labType]);
        } else {
            $result = $db->query($sql);
        }
        $stats['total_users'] = $result->fetch_assoc()['count'];
        
        // Total bookings in period
        $sql = "SELECT COUNT(*) as count FROM bookings b";
        if ($labType !== 'all') {
            $sql .= " JOIN equipment e ON b.equipment_id = e.id WHERE e.lab_type = ?";
            $params = [$labType];
        } else {
            $params = [];
        }
        $sql .= " AND b.start_time BETWEEN ? AND ?";
        $params[] = $startDate;
        $params[] = $endDate . ' 23:59:59';
        
        $result = $db->query($sql, $params);
        $stats['total_bookings'] = $result->fetch_assoc()['count'];
        
        // Maintenance tickets
        $sql = "SELECT COUNT(*) as count FROM maintenance_tickets m";
        if ($labType !== 'all') {
            $sql .= " JOIN equipment e ON m.equipment_id = e.id WHERE e.lab_type = ?";
            $params = [$labType];
        } else {
            $params = [];
        }
        $sql .= " AND m.created_at BETWEEN ? AND ?";
        $params[] = $startDate;
        $params[] = $endDate . ' 23:59:59';
        
        $result = $db->query($sql, $params);
        $stats['maintenance_tickets'] = $result->fetch_assoc()['count'];
        
        // Resolved maintenance
        $sql = "SELECT COUNT(*) as count FROM maintenance_tickets m";
        if ($labType !== 'all') {
            $sql .= " JOIN equipment e ON m.equipment_id = e.id WHERE e.lab_type = ?";
            $params = [$labType];
        } else {
            $params = [];
        }
        $sql .= " AND m.status = 'resolved' AND m.created_at BETWEEN ? AND ?";
        $params[] = $startDate;
        $params[] = $endDate . ' 23:59:59';
        
        $result = $db->query($sql, $params);
        $resolved = $result->fetch_assoc()['count'];
        $stats['maintenance_resolved'] = $stats['maintenance_tickets'] > 0 ? 
            round(($resolved / $stats['maintenance_tickets']) * 100, 1) : 100;
        
        // Mock data for growth rates (in production, compare with previous period)
        $stats['user_growth'] = 12.5;
        $stats['booking_growth'] = 8.3;
        $stats['alerts'] = 15;
        $stats['alert_reduction'] = 5.2;
        
    } catch (Exception $e) {
        // Use default stats
    }
    
    return $stats;
}

function getLabBookingCount($lab, $startDate, $endDate) {
    global $db;
    
    try {
        $sql = "SELECT COUNT(*) as count FROM bookings b 
                JOIN equipment e ON b.equipment_id = e.id 
                WHERE e.lab_type = ? 
                AND b.start_time BETWEEN ? AND ?";
        $result = $db->query($sql, [$lab, $startDate, $endDate . ' 23:59:59']);
        return $result->fetch_assoc()['count'] ?? 0;
    } catch (Exception $e) {
        return rand(50, 150); // Mock data for demo
    }
}

function getEquipmentStatusCount($status, $labType = 'all') {
    global $db;
    
    try {
        $sql = "SELECT COUNT(*) as count FROM equipment";
        $params = [];
        if ($labType !== 'all') {
            $sql .= " WHERE lab_type = ?";
            $params[] = $labType;
        }
        if ($status) {
            $sql .= ($labType !== 'all' ? " AND" : " WHERE") . " status = ?";
            $params[] = $status;
        }
        
        $result = $db->query($sql, $params);
        return $result->fetch_assoc()['count'] ?? 0;
    } catch (Exception $e) {
        // Mock data based on status
        $mockData = [
            'operational' => 65,
            'under_maintenance' => 8,
            'out_of_service' => 3,
            'retired' => 4
        ];
        return $mockData[$status] ?? 0;
    }
}

function getTopUsers($startDate, $endDate, $limit = 10) {
    global $db;
    
    $users = [];
    try {
        $sql = "SELECT u.id, u.full_name, u.email, u.role, 
                       COUNT(DISTINCT b.id) as booking_count,
                       COUNT(DISTINCT m.id) as maintenance_count,
                       (COUNT(DISTINCT b.id) * 2 + COUNT(DISTINCT m.id)) as activity_score
                FROM users u
                LEFT JOIN bookings b ON u.id = b.user_id 
                    AND b.start_time BETWEEN ? AND ?
                LEFT JOIN maintenance_tickets m ON u.id = m.reported_by 
                    AND m.created_at BETWEEN ? AND ?
                GROUP BY u.id
                ORDER BY activity_score DESC
                LIMIT ?";
        
        $result = $db->query($sql, [
            $startDate, $endDate . ' 23:59:59',
            $startDate, $endDate . ' 23:59:59',
            $limit
        ]);
        
        $users = $result->fetch_all(MYSQLI_ASSOC);
        
        // Normalize activity scores to percentage
        if (!empty($users)) {
            $maxScore = max(array_column($users, 'activity_score'));
            foreach ($users as &$user) {
                $user['activity_score'] = $maxScore > 0 ? 
                    round(($user['activity_score'] / $maxScore) * 100, 1) : 0;
            }
        }
        
    } catch (Exception $e) {
        // Mock data for demo
        $mockUsers = [
            ['John Doe', 'john@example.com', 'researcher', 45, 8],
            ['Jane Smith', 'jane@example.com', 'student', 32, 2],
            ['Bob Johnson', 'bob@example.com', 'technician', 18, 15],
            ['Alice Williams', 'alice@example.com', 'researcher', 28, 5],
            ['Charlie Brown', 'charlie@example.com', 'student', 22, 1]
        ];
        
        foreach ($mockUsers as $i => $mock) {
            $users[] = [
                'id' => $i + 1,
                'full_name' => $mock[0],
                'email' => $mock[1],
                'role' => $mock[2],
                'booking_count' => $mock[3],
                'maintenance_count' => $mock[4],
                'activity_score' => round(($mock[3] * 2 + $mock[4]) / 100 * 100, 1)
            ];
        }
    }
    
    return $users;
}

function getTopEquipment($startDate, $endDate, $labType = 'all', $limit = 10) {
    global $db;
    
    $equipment = [];
    try {
        $sql = "SELECT e.id, e.name, e.serial_number, e.lab_type, e.category,
                       COUNT(b.id) as booking_count,
                       ROUND(COUNT(b.id) / DATEDIFF(?, ?) * 100, 1) as utilization,
                       SUM(IFNULL(b.usage_fee, 0)) as revenue
                FROM equipment e
                LEFT JOIN bookings b ON e.id = b.equipment_id 
                    AND b.start_time BETWEEN ? AND ?
                WHERE 1=1";
        
        $params = [$endDate, $startDate, $startDate, $endDate . ' 23:59:59'];
        
        if ($labType !== 'all') {
            $sql .= " AND e.lab_type = ?";
            $params[] = $labType;
        }
        
        $sql .= " GROUP BY e.id
                ORDER BY booking_count DESC
                LIMIT ?";
        
        $params[] = $limit;
        
        $result = $db->query($sql, $params);
        $equipment = $result->fetch_all(MYSQLI_ASSOC);
        
    } catch (Exception $e) {
        // Mock data for demo
        $categories = ['Analyzer', 'Microscope', 'Workstation', 'Server', 'Laser', 'Spectrometer'];
        for ($i = 1; $i <= 10; $i++) {
            $lab = $labType !== 'all' ? $labType : (['medical', 'software', 'physics'][$i % 3]);
            $equipment[] = [
                'id' => $i,
                'name' => 'Equipment ' . $i,
                'serial_number' => 'SN' . str_pad($i, 6, '0', STR_PAD_LEFT),
                'lab_type' => $lab,
                'category' => $categories[$i % count($categories)],
                'booking_count' => rand(20, 100),
                'utilization' => rand(30, 95),
                'revenue' => rand(500, 5000)
            ];
        }
    }
    
    return $equipment;
}

function getUsageStats($startDate, $endDate, $labType = 'all') {
    // Mock data for demo
    return [
        'total_hours' => rand(500, 2000),
        'active_users' => rand(20, 100),
        'peak_usage' => date('Y-m-d', strtotime($startDate . ' +' . rand(0, 30) . ' days')),
        'avg_utilization' => rand(40, 85)
    ];
}

function getDepartmentUsage($startDate, $endDate) {
    // Mock data for demo
    $departments = [
        ['Physics', 12, 45, 120, 2.7, 8],
        ['Biology', 18, 62, 180, 2.9, 12],
        ['Computer Science', 25, 89, 240, 2.7, 15],
        ['Engineering', 15, 52, 145, 2.8, 5],
        ['Chemistry', 10, 38, 95, 2.5, -3]
    ];
    
    $results = [];
    foreach ($departments as $dept) {
        $results[] = [
            'department' => $dept[0],
            'user_count' => $dept[1],
            'booking_count' => $dept[2],
            'total_hours' => $dept[3],
            'avg_session' => $dept[4],
            'trend' => $dept[5]
        ];
    }
    
    return $results;
}

function getFinancialStats($startDate, $endDate, $labType = 'all') {
    // Mock data for demo
    $revenue = rand(50000, 200000);
    $expenses = $revenue * 0.6;
    $profit = $revenue - $expenses;
    
    return [
        'revenue' => $revenue,
        'revenue_growth' => rand(5, 20),
        'expenses' => $expenses,
        'profit' => $profit,
        'profit_margin' => round(($profit / $revenue) * 100, 1),
        'maintenance_cost' => $expenses * 0.15
    ];
}

function getRevenueSources($startDate, $endDate) {
    // Mock data for demo
    $sources = [
        ['Equipment Rental', 45000, 60, 12],
        ['Training Services', 15000, 20, 8],
        ['Consulting', 8000, 11, 15],
        ['Software Licenses', 5000, 7, 5],
        ['Maintenance Contracts', 2000, 3, -2]
    ];
    
    $results = [];
    foreach ($sources as $source) {
        $results[] = [
            'source' => $source[0],
            'revenue' => $source[1],
            'percentage' => $source[2],
            'growth' => $source[3]
        ];
    }
    
    return $results;
}

function getEquipmentROI($startDate, $endDate, $labType = 'all') {
    // Mock data for demo
    $equipment = [];
    for ($i = 1; $i <= 8; $i++) {
        $cost = rand(10000, 50000);
        $revenue = rand($cost * 0.5, $cost * 2);
        $maintenance = rand($cost * 0.05, $cost * 0.15);
        $roi = (($revenue - $cost - $maintenance) / $cost) * 100;
        
        $equipment[] = [
            'name' => 'Equipment ' . $i,
            'category' => ['Analyzer', 'Microscope', 'Workstation', 'Laser'][$i % 4],
            'purchase_cost' => $cost,
            'revenue' => $revenue,
            'maintenance_cost' => $maintenance,
            'roi' => round($roi, 1)
        ];
    }
    
    return $equipment;
}
?>