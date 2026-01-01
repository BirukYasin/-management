<?php
require_once '../../includes/auth.php';
requirePermission('physics_manager', 'physics');
require_once '../../includes/functions.php';

$user = $auth->getCurrentUser();
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$equipmentId = $_GET['equipment_id'] ?? null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handleCalibrationForm($user);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Equipment Calibrations - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link rel="stylesheet" href="../../assets/css/responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
</head>
<body class="dashboard" data-lab-type="physics">
    <!-- Sidebar -->
    <?php include '../../includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header class="dashboard-header">
            <div class="header-left">
                <h1>Equipment Calibration Management</h1>
                <p class="subtitle">Track and manage equipment calibrations</p>
            </div>
            <div class="header-right">
                <div class="header-actions">
                    <a href="?action=add<?php echo $equipmentId ? '&equipment_id=' . $equipmentId : ''; ?>" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Record Calibration
                    </a>
                    <button class="btn btn-warning" onclick="showDueCalibrations()">
                        <i class="fas fa-exclamation-triangle"></i> Due Soon
                    </button>
                    <button class="btn btn-outline" onclick="exportCalibrations()">
                        <i class="fas fa-download"></i> Export
                    </button>
                </div>
            </div>
        </header>
        
        <!-- Alerts -->
        <?php
        $dueCalibrations = getDueCalibrations();
        $overdueCalibrations = getOverdueCalibrations();
        
        if (!empty($dueCalibrations) || !empty($overdueCalibrations)): ?>
        <div class="alerts-section">
            <?php if (!empty($overdueCalibrations)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Overdue Calibrations</strong>
                    <p><?php echo count($overdueCalibrations); ?> equipment items have overdue calibrations</p>
                </div>
                <a href="?filter=overdue" class="alert-action">View</a>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($dueCalibrations)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-hourglass-half"></i>
                <div>
                    <strong>Upcoming Calibrations</strong>
                    <p><?php echo count($dueCalibrations); ?> equipment items due for calibration within 30 days</p>
                </div>
                <a href="?filter=due" class="alert-action">View</a>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($action === 'add' || $action === 'edit'): ?>
            <!-- Add/Edit Calibration Form -->
            <div class="form-container">
                <div class="form-card">
                    <h2><?php echo $action === 'add' ? 'Record New Calibration' : 'Edit Calibration Record'; ?></h2>
                    <form method="POST" action="" class="dashboard-form" id="calibrationForm" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="<?php echo $action; ?>">
                        <?php if ($id): ?>
                        <input type="hidden" name="id" value="<?php echo $id; ?>">
                        <?php endif; ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="equipment_id">Equipment *</label>
                                <select id="equipment_id" name="equipment_id" required class="form-control">
                                    <option value="">Select Equipment</option>
                                    <?php
                                    $equipmentList = getCalibrationEquipment();
                                    foreach ($equipmentList as $equipment) {
                                        $selected = ($equipment['id'] == ($equipmentId ?? $_POST['equipment_id'])) ? 'selected' : '';
                                        echo "<option value=\"{$equipment['id']}\" $selected>{$equipment['name']} ({$equipment['serial_number']})</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="calibration_date">Calibration Date *</label>
                                <input type="date" id="calibration_date" name="calibration_date" required 
                                       class="form-control" value="<?php echo getFormValue('calibration_date') ?: date('Y-m-d'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="next_calibration_date">Next Calibration Date *</label>
                                <input type="date" id="next_calibration_date" name="next_calibration_date" required 
                                       class="form-control" value="<?php echo getFormValue('next_calibration_date'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="certificate_number">Certificate Number</label>
                                <input type="text" id="certificate_number" name="certificate_number" 
                                       class="form-control" value="<?php echo getFormValue('certificate_number'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="calibrated_by">Calibrated By</label>
                                <select id="calibrated_by" name="calibrated_by" class="form-control">
                                    <option value="">Select Technician</option>
                                    <?php
                                    $technicians = getTechnicians();
                                    foreach ($technicians as $tech) {
                                        $selected = ($tech['id'] == ($_POST['calibrated_by'] ?? $user['id'])) ? 'selected' : '';
                                        echo "<option value=\"{$tech['id']}\" $selected>{$tech['full_name']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="certificate_file">Certificate File</label>
                            <input type="file" id="certificate_file" name="certificate_file" 
                                   class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                            <small class="text-muted">Upload calibration certificate (PDF, images, or documents)</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="notes">Calibration Notes</label>
                            <textarea id="notes" name="notes" class="form-control" rows="4"><?php echo getFormValue('notes'); ?></textarea>
                            <small class="text-muted">Include calibration results, adjustments made, and any observations</small>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Calibration Record
                            </button>
                            <a href="calibrations.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
            
        <?php elseif ($action === 'view' && $id): ?>
            <!-- View Calibration Details -->
            <?php
            $calibration = getCalibrationDetails($id);
            if (!$calibration) {
                echo '<div class="alert alert-danger">Calibration record not found</div>';
                exit;
            }
            ?>
            <div class="calibration-details">
                <div class="detail-header">
                    <div class="detail-title">
                        <h2>Calibration Record</h2>
                        <p class="certificate">Certificate: <?php echo $calibration['certificate_number'] ?? 'N/A'; ?></p>
                    </div>
                    <div class="detail-actions">
                        <?php if ($calibration['certificate_file']): ?>
                        <a href="../../uploads/calibrations/<?php echo $calibration['certificate_file']; ?>" 
                           class="btn btn-outline" target="_blank">
                            <i class="fas fa-file-pdf"></i> View Certificate
                        </a>
                        <?php endif; ?>
                        <a href="?action=edit&id=<?php echo $id; ?>" class="btn btn-outline">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <a href="calibrations.php" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                    </div>
                </div>
                
                <div class="detail-grid">
                    <div class="detail-card">
                        <h3>Equipment Information</h3>
                        <div class="detail-item">
                            <span class="detail-label">Equipment:</span>
                            <span class="detail-value"><?php echo $calibration['equipment_name']; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Serial Number:</span>
                            <span class="detail-value"><?php echo $calibration['serial_number']; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Category:</span>
                            <span class="detail-value"><?php echo $calibration['category']; ?></span>
                        </div>
                    </div>
                    
                    <div class="detail-card">
                        <h3>Calibration Dates</h3>
                        <div class="detail-item">
                            <span class="detail-label">Calibration Date:</span>
                            <span class="detail-value"><?php echo formatDate($calibration['calibration_date']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Next Calibration:</span>
                            <span class="detail-value">
                                <?php echo formatDate($calibration['next_calibration_date']); ?>
                                <?php
                                $today = new DateTime();
                                $nextDate = new DateTime($calibration['next_calibration_date']);
                                $days = $nextDate->diff($today)->days;
                                
                                if ($nextDate < $today) {
                                    echo '<br><span class="badge badge-danger">Overdue by ' . $days . ' days</span>';
                                } elseif ($days <= 30) {
                                    echo '<br><span class="badge badge-warning">Due in ' . $days . ' days</span>';
                                }
                                ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Calibrated By:</span>
                            <span class="detail-value"><?php echo $calibration['calibrated_by_name'] ?? 'N/A'; ?></span>
                        </div>
                    </div>
                    
                    <div class="detail-card">
                        <h3>Calibration Status</h3>
                        <div class="detail-item">
                            <span class="detail-label">Certificate Number:</span>
                            <span class="detail-value"><?php echo $calibration['certificate_number'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Certificate File:</span>
                            <span class="detail-value">
                                <?php if ($calibration['certificate_file']): ?>
                                <a href="../../uploads/calibrations/<?php echo $calibration['certificate_file']; ?>" target="_blank">
                                    <i class="fas fa-download"></i> Download
                                </a>
                                <?php else: ?>
                                Not uploaded
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Recorded On:</span>
                            <span class="detail-value"><?php echo formatDate($calibration['created_at']); ?></span>
                        </div>
                    </div>
                </div>
                
                <?php if ($calibration['notes']): ?>
                <div class="detail-card">
                    <h3>Calibration Notes</h3>
                    <div class="notes-content">
                        <?php echo nl2br(htmlspecialchars($calibration['notes'])); ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="detail-actions-full">
                    <a href="equipment.php?action=view&id=<?php echo $calibration['equipment_id']; ?>" class="btn btn-outline">
                        <i class="fas fa-microscope"></i> View Equipment
                    </a>
                    <a href="?action=add&equipment_id=<?php echo $calibration['equipment_id']; ?>" class="btn btn-primary">
                        <i class="fas fa-plus"></i> New Calibration for Same Equipment
                    </a>
                </div>
            </div>
            
        <?php else: ?>
            <!-- Calibrations List -->
            <div class="table-container">
                <div class="table-header">
                    <h2>Calibration Records</h2>
                    <div class="table-filters">
                        <input type="text" id="searchInput" placeholder="Search calibrations..." class="form-control">
                        <select id="statusFilter" class="form-control">
                            <option value="">All Status</option>
                            <option value="overdue">Overdue</option>
                            <option value="due">Due Soon</option>
                            <option value="valid">Valid</option>
                        </select>
                        <?php if ($equipmentId): ?>
                        <input type="hidden" id="equipmentFilter" value="<?php echo $equipmentId; ?>">
                        <a href="calibrations.php" class="btn btn-sm btn-outline">Clear Equipment Filter</a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table id="calibrationsTable" class="data-table">
                        <thead>
                            <tr>
                                <th>Equipment</th>
                                <th>Calibration Date</th>
                                <th>Next Calibration</th>
                                <th>Certificate</th>
                                <th>Calibrated By</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $filter = $_GET['filter'] ?? '';
                            $calibrations = getCalibrationsList($filter, $equipmentId);
                            foreach ($calibrations as $calibration):
                                $today = new DateTime();
                                $nextDate = new DateTime($calibration['next_calibration_date']);
                                $days = $nextDate->diff($today)->days;
                                
                                $statusClass = '';
                                $statusText = '';
                                
                                if ($nextDate < $today) {
                                    $statusClass = 'danger';
                                    $statusText = 'Overdue';
                                } elseif ($days <= 7) {
                                    $statusClass = 'danger';
                                    $statusText = 'Due Soon';
                                } elseif ($days <= 30) {
                                    $statusClass = 'warning';
                                    $statusText = 'Upcoming';
                                } else {
                                    $statusClass = 'success';
                                    $statusText = 'Valid';
                                }
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo $calibration['equipment_name']; ?></strong><br>
                                    <small class="text-muted">Serial: <?php echo $calibration['serial_number']; ?></small>
                                </td>
                                <td><?php echo formatDate($calibration['calibration_date'], 'M d, Y'); ?></td>
                                <td>
                                    <?php echo formatDate($calibration['next_calibration_date'], 'M d, Y'); ?>
                                    <?php if ($nextDate < $today): ?>
                                    <br><small class="text-danger">Overdue by <?php echo $days; ?> days</small>
                                    <?php elseif ($days <= 30): ?>
                                    <br><small class="text-warning">In <?php echo $days; ?> days</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($calibration['certificate_number']): ?>
                                    <code><?php echo $calibration['certificate_number']; ?></code>
                                    <?php if ($calibration['certificate_file']): ?>
                                    <br><small><a href="../../uploads/calibrations/<?php echo $calibration['certificate_file']; ?>" 
                                                 target="_blank"><i class="fas fa-download"></i> Download</a></small>
                                    <?php endif; ?>
                                    <?php else: ?>
                                    N/A
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $calibration['calibrated_by_name'] ?? 'N/A'; ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $statusClass; ?>">
                                        <?php echo $statusText; ?>
                                    </span>
                                </td>
                                <td class="actions">
                                    <a href="?action=view&id=<?php echo $calibration['id']; ?>" class="btn btn-sm btn-outline" 
                                       title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="?action=edit&id=<?php echo $calibration['id']; ?>" class="btn btn-sm btn-outline" 
                                       title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?action=add&equipment_id=<?php echo $calibration['equipment_id']; ?>" 
                                       class="btn btn-sm btn-outline" title="New Calibration">
                                        <i class="fas fa-plus"></i>
                                    </a>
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
                $stats = getCalibrationStats();
                ?>
                <div class="stat-card">
                    <div class="stat-icon physics">
                        <i class="fas fa-ruler"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total']; ?></h3>
                        <p>Total Records</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['valid']; ?></h3>
                        <p>Valid Calibrations</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon danger">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['overdue']; ?></h3>
                        <p>Overdue</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['due_soon']; ?></h3>
                        <p>Due Soon (≤30 days)</p>
                    </div>
                </div>
            </div>
            
            <!-- Calibration Schedule -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Calibration Schedule - Next 90 Days</h3>
                </div>
                <div class="chart-body">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Equipment</th>
                                <th>Next Calibration</th>
                                <th>Days Until Due</th>
                                <th>Last Calibration</th>
                                <th>Certificate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $schedule = getCalibrationSchedule();
                            foreach ($schedule as $item):
                                $today = new DateTime();
                                $nextDate = new DateTime($item['next_calibration_date']);
                                $lastDate = new DateTime($item['last_calibration_date']);
                                $days = $nextDate->diff($today)->days;
                                
                                if ($days > 90) continue;
                            ?>
                            <tr>
                                <td><?php echo $item['equipment_name']; ?></td>
                                <td><?php echo formatDate($item['next_calibration_date'], 'M d, Y'); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $days <= 7 ? 'danger' : ($days <= 30 ? 'warning' : 'info'); ?>">
                                        <?php echo $days; ?> days
                                    </span>
                                </td>
                                <td><?php echo formatDate($item['last_calibration_date'], 'M d, Y'); ?></td>
                                <td>
                                    <?php if ($item['certificate_number']): ?>
                                    <code><?php echo $item['certificate_number']; ?></code>
                                    <?php else: ?>
                                    N/A
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="../../assets/js/dashboard.js"></script>
    <script>
        // Initialize DataTable
        $(document).ready(function() {
            const table = $('#calibrationsTable').DataTable({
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
            
            $('#statusFilter').on('change', function() {
                const value = $(this).val();
                if (value) {
                    table.column(5).search(value).draw();
                } else {
                    table.columns().search('').draw();
                }
            });
            
            // Auto-set next calibration date (6 months from calibration date)
            $('#calibration_date').on('change', function() {
                const calibrationDate = new Date(this.value);
                if (calibrationDate && !isNaN(calibrationDate.getTime())) {
                    const nextDate = new Date(calibrationDate);
                    nextDate.setMonth(nextDate.getMonth() + 6); // Default 6 months
                    
                    const nextDateStr = nextDate.toISOString().split('T')[0];
                    $('#next_calibration_date').val(nextDateStr);
                }
            });
        });
        
        function showDueCalibrations() {
            window.location.href = '?filter=due';
        }
        
        function exportCalibrations() {
            window.open('../../api/export/calibrations.php?format=csv', '_blank');
        }
        
        // Form validation
        document.getElementById('calibrationForm')?.addEventListener('submit', function(e) {
            const equipmentId = document.getElementById('equipment_id').value;
            const calibrationDate = document.getElementById('calibration_date').value;
            const nextDate = document.getElementById('next_calibration_date').value;
            
            if (!equipmentId || !calibrationDate || !nextDate) {
                e.preventDefault();
                alert('Please fill in all required fields');
                return false;
            }
            
            // Validate dates
            const calDate = new Date(calibrationDate);
            const nextCalDate = new Date(nextDate);
            
            if (nextCalDate <= calDate) {
                e.preventDefault();
                alert('Next calibration date must be after calibration date');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>

<?php
// Helper functions for calibrations
function getFormValue($field) {
    return $_POST[$field] ?? '';
}

function getCalibrationDetails($id) {
    global $db;
    
    try {
        $sql = "SELECT c.*, e.name as equipment_name, e.serial_number, e.category,
                       u.full_name as calibrated_by_name
                FROM calibration_logs c
                JOIN equipment e ON c.equipment_id = e.id
                LEFT JOIN users u ON c.calibrated_by = u.id
                WHERE c.id = ? AND e.lab_type = 'physics'";
        
        $result = $db->query($sql, [$id]);
        return $result->fetch_assoc();
    } catch (Exception $e) {
        return null;
    }
}

function getCalibrationsList($filter = '', $equipmentId = null) {
    global $db;
    
    try {
        $sql = "SELECT c.*, e.name as equipment_name, e.serial_number,
                       u.full_name as calibrated_by_name
                FROM calibration_logs c
                JOIN equipment e ON c.equipment_id = e.id
                LEFT JOIN users u ON c.calibrated_by = u.id
                WHERE e.lab_type = 'physics'";
        
        $params = [];
        
        if ($equipmentId) {
            $sql .= " AND c.equipment_id = ?";
            $params[] = $equipmentId;
        }
        
        switch ($filter) {
            case 'overdue':
                $sql .= " AND c.next_calibration_date < CURDATE()";
                break;
            case 'due':
                $sql .= " AND c.next_calibration_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
                break;
        }
        
        $sql .= " ORDER BY c.next_calibration_date ASC, c.calibration_date DESC";
        
        $result = $db->query($sql, $params);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getCalibrationEquipment() {
    global $db;
    
    try {
        $sql = "SELECT id, name, serial_number FROM equipment 
                WHERE lab_type = 'physics' AND status != 'retired'
                ORDER BY name";
        
        $result = $db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getTechnicians() {
    global $db;
    
    try {
        $sql = "SELECT id, full_name FROM users 
                WHERE role = 'technician' AND lab_type = 'physics'
                ORDER BY full_name";
        
        $result = $db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getDueCalibrations() {
    global $db;
    
    try {
        $sql = "SELECT c.*, e.name as equipment_name
                FROM calibration_logs c
                JOIN equipment e ON c.equipment_id = e.id
                WHERE e.lab_type = 'physics'
                AND c.next_calibration_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                ORDER BY c.next_calibration_date ASC
                LIMIT 10";
        
        $result = $db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getOverdueCalibrations() {
    global $db;
    
    try {
        $sql = "SELECT c.*, e.name as equipment_name
                FROM calibration_logs c
                JOIN equipment e ON c.equipment_id = e.id
                WHERE e.lab_type = 'physics'
                AND c.next_calibration_date < CURDATE()
                ORDER BY c.next_calibration_date ASC
                LIMIT 10";
        
        $result = $db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getCalibrationSchedule() {
    global $db;
    
    try {
        $sql = "SELECT e.name as equipment_name, 
                       MAX(c.calibration_date) as last_calibration_date,
                       MAX(c.next_calibration_date) as next_calibration_date,
                       c.certificate_number
                FROM equipment e
                LEFT JOIN calibration_logs c ON e.id = c.equipment_id
                WHERE e.lab_type = 'physics' AND e.status != 'retired'
                GROUP BY e.id, e.name, c.certificate_number
                HAVING next_calibration_date IS NOT NULL
                ORDER BY next_calibration_date ASC
                LIMIT 20";
        
        $result = $db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getCalibrationStats() {
    global $db;
    
    $stats = [
        'total' => 0,
        'valid' => 0,
        'overdue' => 0,
        'due_soon' => 0
    ];
    
    try {
        // Total calibration records
        $sql = "SELECT COUNT(*) as count 
                FROM calibration_logs c
                JOIN equipment e ON c.equipment_id = e.id
                WHERE e.lab_type = 'physics'";
        $result = $db->query($sql);
        $stats['total'] = $result->fetch_assoc()['count'];
        
        // Valid calibrations (not overdue, not due soon)
        $sql = "SELECT COUNT(*) as count 
                FROM calibration_logs c
                JOIN equipment e ON c.equipment_id = e.id
                WHERE e.lab_type = 'physics'
                AND c.next_calibration_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        $result = $db->query($sql);
        $stats['valid'] = $result->fetch_assoc()['count'];
        
        // Overdue calibrations
        $sql = "SELECT COUNT(*) as count 
                FROM calibration_logs c
                JOIN equipment e ON c.equipment_id = e.id
                WHERE e.lab_type = 'physics'
                AND c.next_calibration_date < CURDATE()";
        $result = $db->query($sql);
        $stats['overdue'] = $result->fetch_assoc()['count'];
        
        // Due soon (within 30 days)
        $sql = "SELECT COUNT(*) as count 
                FROM calibration_logs c
                JOIN equipment e ON c.equipment_id = e.id
                WHERE e.lab_type = 'physics'
                AND c.next_calibration_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        $result = $db->query($sql);
        $stats['due_soon'] = $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        // Use default stats
    }
    
    return $stats;
}

function handleCalibrationForm($user) {
    global $db;
    
    $action = $_POST['action'];
    $id = $_POST['id'] ?? null;
    
    try {
        // Handle file upload
        $certificateFile = null;
        if (isset($_FILES['certificate_file']) && $_FILES['certificate_file']['error'] === 0) {
            $uploadDir = '../../uploads/calibrations/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileName = time() . '_' . basename($_FILES['certificate_file']['name']);
            $targetPath = $uploadDir . $fileName;
            
            // Validate file type
            $allowedTypes = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            
            if (in_array($fileExt, $allowedTypes)) {
                if (move_uploaded_file($_FILES['certificate_file']['tmp_name'], $targetPath)) {
                    $certificateFile = $fileName;
                }
            }
        }
        
        if ($action === 'add') {
            // Add new calibration
            $sql = "INSERT INTO calibration_logs 
                   (equipment_id, calibrated_by, calibration_date, next_calibration_date,
                    certificate_number, certificate_file, notes) 
                   VALUES (?, ?, ?, ?, ?, ?, ?)";
            
            $db->query($sql, [
                $_POST['equipment_id'],
                $_POST['calibrated_by'] ?? null,
                $_POST['calibration_date'],
                $_POST['next_calibration_date'],
                $_POST['certificate_number'] ?? null,
                $certificateFile,
                $_POST['notes'] ?? null
            ]);
            
            // Update equipment's last calibration date
            $updateSql = "UPDATE physics_equipment_details 
                         SET last_calibration_date = ? 
                         WHERE equipment_id = ?";
            $db->query($updateSql, [$_POST['calibration_date'], $_POST['equipment_id']]);
            
            $message = "Calibration recorded successfully";
            
        } elseif ($action === 'edit' && $id) {
            // Update existing calibration
            $sql = "UPDATE calibration_logs SET 
                   equipment_id = ?, calibrated_by = ?, calibration_date = ?, 
                   next_calibration_date = ?, certificate_number = ?, notes = ?";
            
            $params = [
                $_POST['equipment_id'],
                $_POST['calibrated_by'] ?? null,
                $_POST['calibration_date'],
                $_POST['next_calibration_date'],
                $_POST['certificate_number'] ?? null,
                $_POST['notes'] ?? null
            ];
            
            if ($certificateFile) {
                $sql .= ", certificate_file = ?";
                $params[] = $certificateFile;
            }
            
            $sql .= " WHERE id = ?";
            $params[] = $id;
            
            $db->query($sql, $params);
            
            $message = "Calibration updated successfully";
        }
        
        // Redirect to calibrations list
        header("Location: calibrations.php?success=" . urlencode($message));
        exit();
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
        header("Location: calibrations.php?error=" . urlencode($error));
        exit();
    }
}
?>