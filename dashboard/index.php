<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

$auth = new Auth();

if (!$auth->isLoggedIn() || !$auth->checkPermission(null, 'physics')) {
    header('Location: ../../login.php');
    exit();
}

$user = $auth->getUser();
$db = Database::getInstance();

// Get physics lab statistics
$stats = [
    'total_equipment' => $db->select('equipment', 'COUNT(*) as count', ['lab_type' => 'physics'])[0]['count'] ?? 0,
    'operational' => $db->select('equipment', 'COUNT(*) as count', ['lab_type' => 'physics', 'status' => 'operational'])[0]['count'] ?? 0,
    'high_voltage' => $db->query("SELECT COUNT(*) as count FROM equipment e 
        JOIN physics_equipment p ON e.id = p.equipment_id 
        WHERE e.lab_type = 'physics' AND p.max_voltage_v >= 1000")->fetch_assoc()['count'] ?? 0,
    'safety_checks' => $db->query("SELECT COUNT(*) as count FROM physics_equipment 
        WHERE last_safety_check <= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)")->fetch_assoc()['count'] ?? 0,
    'today_experiments' => $db->query("SELECT COUNT(*) as count FROM bookings b 
        JOIN equipment e ON b.equipment_id = e.id 
        WHERE e.lab_type = 'physics' 
        AND DATE(b.start_time) = CURDATE() 
        AND b.status IN ('approved', 'active')")->fetch_assoc()['count'] ?? 0,
    'pending_tickets' => $db->query("SELECT COUNT(*) as count FROM maintenance_tickets m
        JOIN equipment e ON m.equipment_id = e.id
        WHERE e.lab_type = 'physics' AND m.status = 'open'")->fetch_assoc()['count'] ?? 0
];

// Get equipment needing safety checks
$safety_checks = $db->query("
    SELECT e.*, p.last_safety_check, p.requires_safety_training
    FROM equipment e
    JOIN physics_equipment p ON e.id = p.equipment_id
    WHERE e.lab_type = 'physics' 
    AND p.last_safety_check <= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    ORDER BY p.last_safety_check ASC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Get high-voltage equipment
$high_voltage = $db->query("
    SELECT e.*, p.max_voltage_v, p.max_current_a
    FROM equipment e
    JOIN physics_equipment p ON e.id = p.equipment_id
    WHERE e.lab_type = 'physics' 
    AND p.max_voltage_v >= 1000
    ORDER BY p.max_voltage_v DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Physics Lab Dashboard - Injibara Laboratory System</title>
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link rel="stylesheet" href="../../assets/css/physics.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="physics-lab">
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <i class="fas fa-atom"></i>
                    <h2>Physics Lab</h2>
                </div>
                <p>Injibara University</p>
            </div>
            
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="user-details">
                    <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                    <p><?php echo ucfirst($user['role']); ?> • Physics Lab</p>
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
                            <i class="fas fa-bolt"></i>
                            <span>Equipment</span>
                            <span class="badge"><?php echo $stats['total_equipment']; ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="safety.php">
                            <i class="fas fa-shield-alt"></i>
                            <span>Safety Checks</span>
                            <?php if($stats['safety_checks'] > 0): ?>
                                <span class="badge badge-danger"><?php echo $stats['safety_checks']; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="bookings.php">
                            <i class="fas fa-vial"></i>
                            <span>Experiments</span>
                            <span class="badge"><?php echo $stats['today_experiments']; ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="../maintenance.php">
                            <i class="fas fa-tools"></i>
                            <span>Maintenance</span>
                            <?php if($stats['pending_tickets'] > 0): ?>
                                <span class="badge badge-warning"><?php echo $stats['pending_tickets']; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="../reports.php">
                            <i class="fas fa-chart-bar"></i>
                            <span>Research Data</span>
                        </a>
                    </li>
                    <li>
                        <a href="radiation.php">
                            <i class="fas fa-radiation"></i>
                            <span>Radiation Log</span>
                        </a>
                    </li>
                </ul>
                
                <div class="sidebar-footer">
                    <a href="../../auth/logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <header class="main-header">
                <div class="header-left">
                    <h1>Physics Laboratory Dashboard</h1>
                    <p>Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>! Monitor experiments and safety protocols.</p>
                </div>
                <div class="header-right">
                    <div class="date-display">
                        <i class="fas fa-calendar-day"></i>
                        <span><?php echo date('l, F j, Y'); ?></span>
                    </div>
                    <div class="safety-status">
                        <i class="fas fa-shield-alt"></i>
                        <span class="status-safe">SAFETY: ACTIVE</span>
                    </div>
                </div>
            </header>
            
            <!-- Warning Banner -->
            <div class="warning-banner">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>HIGH VOLTAGE AREA</strong>
                    <p>Safety protocols must be followed at all times. Wear appropriate PPE.</p>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card stat-primary">
                    <div class="stat-icon">
                        <i class="fas fa-atom"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_equipment']; ?></h3>
                        <p>Total Equipment</p>
                    </div>
                </div>
                
                <div class="stat-card stat-success">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['operational']; ?></h3>
                        <p>Operational</p>
                    </div>
                </div>
                
                <div class="stat-card stat-warning">
                    <div class="stat-icon">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['high_voltage']; ?></h3>
                        <p>High Voltage Devices</p>
                    </div>
                </div>
                
                <div class="stat-card stat-danger">
                    <div class="stat-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['safety_checks']; ?></h3>
                        <p>Pending Safety Checks</p>
                    </div>
                </div>
            </div>
            
            <!-- Main Grid -->
            <div class="content-grid">
                <!-- Safety Alerts -->
                <div class="grid-card">
                    <div class="card-header">
                        <h3><i class="fas fa-shield-alt"></i> Safety Check Alerts</h3>
                        <a href="safety.php" class="view-all">View All</a>
                    </div>
                    <div class="card-body">
                        <div class="safety-list">
                            <?php if(empty($safety_checks)): ?>
                                <div class="safety-item safety-ok">
                                    <i class="fas fa-check-circle"></i>
                                    <div>
                                        <p>All safety checks up to date</p>
                                        <small>No pending safety checks</small>
                                    </div>
                                </div>
                            <?php else: ?>
                                <?php foreach($safety_checks as $item): ?>
                                    <div class="safety-item safety-danger">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        <div>
                                            <p><?php echo htmlspecialchars($item['name']); ?></p>
                                            <small>
                                                Last check: <?php echo date('M d, Y', strtotime($item['last_safety_check'])); ?>
                                                <?php if($item['requires_safety_training']): ?>
                                                    • Requires training
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                        <button class="btn-small btn-danger" onclick="scheduleSafetyCheck(<?php echo $item['id']; ?>)">
                                            Schedule
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- High Voltage Equipment -->
                <div class="grid-card">
                    <div class="card-header">
                        <h3><i class="fas fa-bolt"></i> High Voltage Equipment</h3>
                        <a href="equipment.php?filter=high_voltage" class="view-all">View All</a>
                    </div>
                    <div class="card-body">
                        <div class="voltage-list">
                            <?php foreach($high_voltage as $equipment): ?>
                                <div class="voltage-item">
                                    <div class="voltage-icon">
                                        <i class="fas fa-bolt"></i>
                                    </div>
                                    <div class="voltage-info">
                                        <h4><?php echo htmlspecialchars($equipment['name']); ?></h4>
                                        <p><?php echo htmlspecialchars($equipment['model']); ?></p>
                                        <div class="voltage-specs">
                                            <span class="spec">
                                                <i class="fas fa-bolt"></i>
                                                <?php echo $equipment['max_voltage_v']; ?>V
                                            </span>
                                            <span class="spec">
                                                <i class="fas fa-tachometer-alt"></i>
                                                <?php echo $equipment['max_current_a']; ?>A
                                            </span>
                                        </div>
                                    </div>
                                    <div class="voltage-status">
                                        <span class="status-warning">HIGH VOLTAGE</span>
                                        <?php if($equipment['requires_safety_training']): ?>
                                            <small>Training Required</small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Radiation Monitoring -->
                <div class="grid-card">
                    <div class="card-header">
                        <h3><i class="fas fa-radiation"></i> Radiation Levels</h3>
                        <button class="btn-refresh" onclick="refreshRadiation()">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="radiation-monitor">
                            <div class="radiation-level">
                                <div class="level-indicator" data-level="safe">
                                    <div class="level-value">0.12 µSv/h</div>
                                    <div class="level-label">Background</div>
                                </div>
                            </div>
                            <div class="radiation-zones">
                                <div class="zone safe-zone">
                                    <h4>Safe Zone</h4>
                                    <p>0 - 0.5 µSv/h</p>
                                </div>
                                <div class="zone caution-zone">
                                    <h4>Caution Zone</h4>
                                    <p>0.5 - 5 µSv/h</p>
                                </div>
                                <div class="zone danger-zone">
                                    <h4>Danger Zone</h4>
                                    <p>5+ µSv/h</p>
                                </div>
                            </div>
                            <div class="radiation-log">
                                <h4>Recent Readings</h4>
                                <ul>
                                    <li>Laser Lab: 0.08 µSv/h <span class="time">10:30 AM</span></li>
                                    <li>X-ray Room: 0.15 µSv/h <span class="time">10:15 AM</span></li>
                                    <li>Storage: 0.05 µSv/h <span class="time">10:00 AM</span></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Emergency Procedures -->
                <div class="grid-card">
                    <div class="card-header">
                        <h3><i class="fas fa-first-aid"></i> Emergency Protocols</h3>
                    </div>
                    <div class="card-body">
                        <div class="emergency-procedures">
                            <button class="emergency-btn btn-danger" onclick="triggerEmergency('fire')">
                                <i class="fas fa-fire"></i>
                                <span>Fire Emergency</span>
                            </button>
                            <button class="emergency-btn btn-warning" onclick="triggerEmergency('radiation')">
                                <i class="fas fa-radiation-alt"></i>
                                <span>Radiation Leak</span>
                            </button>
                            <button class="emergency-btn btn-info" onclick="triggerEmergency('medical')">
                                <i class="fas fa-ambulance"></i>
                                <span>Medical Emergency</span>
                            </button>
                            <button class="emergency-btn btn-primary" onclick="triggerEmergency('evacuation')">
                                <i class="fas fa-running"></i>
                                <span>Evacuation</span>
                            </button>
                            <div class="emergency-contacts">
                                <h4>Emergency Contacts</h4>
                                <ul>
                                    <li>Safety Officer: Dr. Alemayehu - 0911-223344</li>
                                    <li>Medical: Campus Clinic - 011-556677</li>
                                    <li>Fire: 939 (Internal) / 911 (External)</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="grid-card">
                    <div class="card-header">
                        <h3><i class="fas fa-cogs"></i> Lab Controls</h3>
                    </div>
                    <div class="card-body">
                        <div class="lab-controls">
                            <button class="control-btn" onclick="window.location.href='equipment.php?action=add'">
                                <i class="fas fa-plus-circle"></i>
                                <span>Add Equipment</span>
                            </button>
                            <button class="control-btn" onclick="window.location.href='safety.php?action=check'">
                                <i class="fas fa-clipboard-check"></i>
                                <span>Safety Audit</span>
                            </button>
                            <button class="control-btn" onclick="openExperimentLog()">
                                <i class="fas fa-flask"></i>
                                <span>Experiment Log</span>
                            </button>
                            <button class="control-btn" onclick="openCalibration()">
                                <i class="fas fa-ruler"></i>
                                <span>Calibration</span>
                            </button>
                            <button class="control-btn" onclick="openPowerMonitor()">
                                <i class="fas fa-charging-station"></i>
                                <span>Power Monitor</span>
                            </button>
                            <button class="control-btn" onclick="printSafetyCert()">
                                <i class="fas fa-print"></i>
                                <span>Print Certificates</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../../assets/js/dashboard.js"></script>
    <script src="../../assets/js/physics.js"></script>
    <script>
        function scheduleSafetyCheck(equipmentId) {
            if(confirm('Schedule safety check for this equipment?')) {
                window.location.href = 'safety.php?equipment_id=' + equipmentId + '&action=schedule';
            }
        }
        
        function refreshRadiation() {
            document.querySelector('.btn-refresh i').classList.add('fa-spin');
            
            // Simulate API call
            setTimeout(() => {
                document.querySelector('.btn-refresh i').classList.remove('fa-spin');
                const randomLevel = (Math.random() * 0.3).toFixed(2);
                document.querySelector('.level-value').textContent = randomLevel + ' µSv/h';
                
                // Update indicator color based on level
                const level = parseFloat(randomLevel);
                const indicator = document.querySelector('.level-indicator');
                indicator.className = 'level-indicator';
                
                if (level < 0.5) {
                    indicator.classList.add('safe');
                } else if (level < 5) {
                    indicator.classList.add('caution');
                } else {
                    indicator.classList.add('danger');
                }
            }, 1000);
        }
        
        function triggerEmergency(type) {
            const messages = {
                fire: 'FIRE EMERGENCY! Evacuate immediately via nearest exit.',
                radiation: 'RADIATION LEAK DETECTED! Seal area and notify safety officer.',
                medical: 'MEDICAL EMERGENCY! Calling campus clinic. Stay with injured person.',
                evacuation: 'EVACUATION PROCEDURE INITIATED. Proceed to assembly point.'
            };
            
            if(confirm('Trigger ' + type.toUpperCase() + ' emergency? This will alert all lab personnel.')) {
                alert(messages[type]);
                // In real app, this would trigger alarms and notifications
            }
        }
        
        function openExperimentLog() {
            window.open('experiments.php', '_blank');
        }
        
        function openCalibration() {
            window.open('calibration.php', '_blank');
        }
        
        function openPowerMonitor() {
            window.open('power.php', '_blank');
        }
        
        function printSafetyCert() {
            window.open('safety_certificates.php', '_blank');
        }
        
        // Initialize radiation monitor
        refreshRadiation();
    </script>
</body>
</html>