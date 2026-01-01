<?php
require_once '../../includes/auth.php';
requirePermission('physics_manager', 'physics');
require_once '../../includes/functions.php';

$user = $auth->getCurrentUser();
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handleEquipmentForm($user);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Physics Equipment - <?php echo APP_NAME; ?></title>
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
                <h1>Physics Lab Equipment Management</h1>
                <p class="subtitle">Manage physics instruments and safety equipment</p>
            </div>
            <div class="header-right">
                <div class="header-actions">
                    <a href="?action=add" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Equipment
                    </a>
                    <button class="btn btn-outline" onclick="exportEquipment()">
                        <i class="fas fa-download"></i> Export
                    </button>
                </div>
            </div>
        </header>
        
        <?php if ($action === 'add' || $action === 'edit'): ?>
            <!-- Add/Edit Equipment Form -->
            <div class="form-container">
                <div class="form-card">
                    <h2><?php echo $action === 'add' ? 'Add New Equipment' : 'Edit Equipment'; ?></h2>
                    <form method="POST" action="" class="dashboard-form" id="equipmentForm">
                        <input type="hidden" name="action" value="<?php echo $action; ?>">
                        <?php if ($id): ?>
                        <input type="hidden" name="id" value="<?php echo $id; ?>">
                        <?php endif; ?>
                        <input type="hidden" name="lab_type" value="physics">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="serial_number">Serial Number *</label>
                                <input type="text" id="serial_number" name="serial_number" required 
                                       class="form-control" value="<?php echo getFormValue('serial_number'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="name">Equipment Name *</label>
                                <input type="text" id="name" name="name" required 
                                       class="form-control" value="<?php echo getFormValue('name'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="category">Category *</label>
                                <select id="category" name="category" required class="form-control">
                                    <option value="">Select Category</option>
                                    <option value="Oscilloscope">Oscilloscope</option>
                                    <option value="Power Supply">Power Supply</option>
                                    <option value="Signal Generator">Signal Generator</option>
                                    <option value="Multimeter">Multimeter</option>
                                    <option value="Laser">Laser</option>
                                    <option value="Optical Bench">Optical Bench</option>
                                    <option value="Vacuum System">Vacuum System</option>
                                    <option value="Cryogenic">Cryogenic Equipment</option>
                                    <option value="Sensor">Sensor</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="manufacturer">Manufacturer</label>
                                <input type="text" id="manufacturer" name="manufacturer" 
                                       class="form-control" value="<?php echo getFormValue('manufacturer'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="model">Model</label>
                                <input type="text" id="model" name="model" 
                                       class="form-control" value="<?php echo getFormValue('model'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="purchase_date">Purchase Date</label>
                                <input type="date" id="purchase_date" name="purchase_date" 
                                       class="form-control" value="<?php echo getFormValue('purchase_date'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="purchase_cost">Purchase Cost ($)</label>
                                <input type="number" step="0.01" id="purchase_cost" name="purchase_cost" 
                                       class="form-control" value="<?php echo getFormValue('purchase_cost'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="warranty_until">Warranty Until</label>
                                <input type="date" id="warranty_until" name="warranty_until" 
                                       class="form-control" value="<?php echo getFormValue('warranty_until'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="location">Location</label>
                                <input type="text" id="location" name="location" 
                                       class="form-control" value="<?php echo getFormValue('location'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="status">Status</label>
                                <select id="status" name="status" class="form-control">
                                    <option value="operational">Operational</option>
                                    <option value="under_maintenance">Under Maintenance</option>
                                    <option value="out_of_service">Out of Service</option>
                                    <option value="retired">Retired</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" class="form-control" 
                                      rows="3"><?php echo getFormValue('description'); ?></textarea>
                        </div>
                        
                        <h3>Physics Equipment Specifications</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="max_voltage_v">Max Voltage (V)</label>
                                <input type="number" step="0.1" id="max_voltage_v" name="max_voltage_v" 
                                       class="form-control" value="<?php echo getFormValue('max_voltage_v'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="max_current_a">Max Current (A)</label>
                                <input type="number" step="0.1" id="max_current_a" name="max_current_a" 
                                       class="form-control" value="<?php echo getFormValue('max_current_a'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="frequency_range_hz">Frequency Range (Hz)</label>
                                <input type="text" id="frequency_range_hz" name="frequency_range_hz" 
                                       class="form-control" placeholder="e.g., 0.1 Hz - 20 MHz"
                                       value="<?php echo getFormValue('frequency_range_hz'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="wavelength_nm">Wavelength (nm)</label>
                                <input type="number" id="wavelength_nm" name="wavelength_nm" 
                                       class="form-control" value="<?php echo getFormValue('wavelength_nm'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="power_output_w">Power Output (W)</label>
                                <input type="number" step="0.1" id="power_output_w" name="power_output_w" 
                                       class="form-control" value="<?php echo getFormValue('power_output_w'); ?>">
                            </div>
                        </div>
                        
                        <h3>Safety Information</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="last_safety_check">Last Safety Check</label>
                                <input type="date" id="last_safety_check" name="last_safety_check" 
                                       class="form-control" value="<?php echo getFormValue('last_safety_check'); ?>">
                            </div>
                            <div class="form-group">
                                <label class="checkbox">
                                    <input type="checkbox" name="requires_safety_training" value="1"
                                           <?php echo getFormValue('requires_safety_training') ? 'checked' : ''; ?>>
                                    <span>Requires Safety Training</span>
                                </label>
                            </div>
                            <div class="form-group">
                                <label class="checkbox">
                                    <input type="checkbox" name="interlock_functional" value="1"
                                           <?php echo getFormValue('interlock_functional') ? 'checked' : ''; ?>>
                                    <span>Safety Interlock Functional</span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Equipment
                            </button>
                            <a href="equipment.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
            
        <?php elseif ($action === 'view' && $id): ?>
            <!-- View Equipment Details -->
            <?php
            $equipment = getEquipmentDetails($id);
            if (!$equipment) {
                echo '<div class="alert alert-danger">Equipment not found</div>';
                exit;
            }
            
            $details = getPhysicsEquipmentDetails($id);
            ?>
            <div class="equipment-details">
                <div class="detail-header">
                    <div class="detail-title">
                        <h2><?php echo $equipment['name']; ?></h2>
                        <p class="serial-number">Serial: <?php echo $equipment['serial_number']; ?></p>
                    </div>
                    <div class="detail-actions">
                        <a href="?action=edit&id=<?php echo $id; ?>" class="btn btn-outline">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <button class="btn btn-warning" onclick="showSafetyCheck(<?php echo $id; ?>)">
                            <i class="fas fa-shield-alt"></i> Safety Check
                        </button>
                        <a href="equipment.php" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                    </div>
                </div>
                
                <div class="detail-grid">
                    <div class="detail-card">
                        <h3>Basic Information</h3>
                        <div class="detail-item">
                            <span class="detail-label">Category:</span>
                            <span class="detail-value"><?php echo $equipment['category']; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Manufacturer:</span>
                            <span class="detail-value"><?php echo $equipment['manufacturer'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Model:</span>
                            <span class="detail-value"><?php echo $equipment['model'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Location:</span>
                            <span class="detail-value"><?php echo $equipment['location'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Status:</span>
                            <span class="detail-value"><?php echo getEquipmentStatusBadge($equipment['status']); ?></span>
                        </div>
                    </div>
                    
                    <div class="detail-card">
                        <h3>Technical Specifications</h3>
                        <?php if ($details): ?>
                        <div class="detail-item">
                            <span class="detail-label">Max Voltage:</span>
                            <span class="detail-value"><?php echo $details['max_voltage_v'] ?? 'N/A'; ?> V</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Max Current:</span>
                            <span class="detail-value"><?php echo $details['max_current_a'] ?? 'N/A'; ?> A</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Frequency Range:</span>
                            <span class="detail-value"><?php echo $details['frequency_range_hz'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Wavelength:</span>
                            <span class="detail-value"><?php echo $details['wavelength_nm'] ?? 'N/A'; ?> nm</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Power Output:</span>
                            <span class="detail-value"><?php echo $details['power_output_w'] ?? 'N/A'; ?> W</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="detail-card">
                        <h3>Safety Information</h3>
                        <?php if ($details): ?>
                        <div class="detail-item">
                            <span class="detail-label">Last Safety Check:</span>
                            <span class="detail-value">
                                <?php echo formatDate($details['last_safety_check']); ?>
                                <?php
                                if ($details['last_safety_check']) {
                                    $today = new DateTime();
                                    $lastCheck = new DateTime($details['last_safety_check']);
                                    $months = $lastCheck->diff($today)->m + ($lastCheck->diff($today)->y * 12);
                                    
                                    if ($months > 12) {
                                        echo '<br><span class="badge badge-danger">Overdue</span>';
                                    } elseif ($months > 6) {
                                        echo '<br><span class="badge badge-warning">Due Soon</span>';
                                    }
                                }
                                ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Safety Training:</span>
                            <span class="detail-value">
                                <?php echo $details['requires_safety_training'] ? '<span class="badge badge-info">Required</span>' : '<span class="badge badge-secondary">Not Required</span>'; ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Safety Interlock:</span>
                            <span class="detail-value">
                                <?php echo $details['interlock_functional'] ? '<span class="badge badge-success">Functional</span>' : '<span class="badge badge-danger">Not Functional</span>'; ?>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ($equipment['description']): ?>
                <div class="detail-card">
                    <h3>Description</h3>
                    <p><?php echo $equipment['description']; ?></p>
                </div>
                <?php endif; ?>
                
                <div class="detail-actions-full">
                    <a href="../../api/qr.php?type=equipment&id=<?php echo $id; ?>" class="btn btn-outline" target="_blank">
                        <i class="fas fa-qrcode"></i> View QR Code
                    </a>
                    <a href="../physics/maintenance.php?equipment_id=<?php echo $id; ?>" class="btn btn-outline">
                        <i class="fas fa-tools"></i> Maintenance History
                    </a>
                    <a href="../physics/bookings.php?equipment_id=<?php echo $id; ?>" class="btn btn-outline">
                        <i class="fas fa-calendar"></i> Booking History
                    </a>
                    <a href="calibrations.php?equipment_id=<?php echo $id; ?>" class="btn btn-outline">
                        <i class="fas fa-ruler"></i> Calibration History
                    </a>
                    <button class="btn btn-danger" onclick="showSafetyCheckModal(<?php echo $id; ?>)">
                        <i class="fas fa-shield-alt"></i> Perform Safety Check
                    </button>
                </div>
            </div>
            
        <?php else: ?>
            <!-- Equipment List -->
            <div class="table-container">
                <div class="table-header">
                    <h2>Physics Equipment List</h2>
                    <div class="table-filters">
                        <input type="text" id="searchInput" placeholder="Search equipment..." class="form-control">
                        <select id="statusFilter" class="form-control">
                            <option value="">All Status</option>
                            <option value="operational">Operational</option>
                            <option value="under_maintenance">Under Maintenance</option>
                            <option value="out_of_service">Out of Service</option>
                        </select>
                        <select id="categoryFilter" class="form-control">
                            <option value="">All Categories</option>
                            <?php
                            $categories = getEquipmentCategories('physics');
                            foreach ($categories as $category) {
                                echo "<option value=\"$category\">$category</option>";
                            }
                            ?>
                        </select>
                        <select id="safetyFilter" class="form-control">
                            <option value="">All Safety</option>
                            <option value="overdue">Safety Check Overdue</option>
                            <option value="training">Requires Training</option>
                        </select>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table id="equipmentTable" class="data-table">
                        <thead>
                            <tr>
                                <th>Serial No</th>
                                <th>Equipment Name</th>
                                <th>Category</th>
                                <th>Specifications</th>
                                <th>Safety Status</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $equipmentList = getEquipmentList('physics');
                            foreach ($equipmentList as $item):
                                $details = getPhysicsEquipmentDetails($item['id']);
                                $safetyStatus = 'ok';
                                $safetyText = 'OK';
                                
                                if ($details) {
                                    $today = new DateTime();
                                    $lastCheck = $details['last_safety_check'] ? new DateTime($details['last_safety_check']) : null;
                                    
                                    if (!$lastCheck) {
                                        $safetyStatus = 'unknown';
                                        $safetyText = 'Unknown';
                                    } elseif ($lastCheck->diff($today)->m + ($lastCheck->diff($today)->y * 12) > 12) {
                                        $safetyStatus = 'danger';
                                        $safetyText = 'Overdue';
                                    } elseif (!$details['interlock_functional']) {
                                        $safetyStatus = 'danger';
                                        $safetyText = 'Interlock Issue';
                                    } elseif ($details['requires_safety_training']) {
                                        $safetyStatus = 'warning';
                                        $safetyText = 'Training Required';
                                    }
                                }
                            ?>
                            <tr>
                                <td><code><?php echo $item['serial_number']; ?></code></td>
                                <td>
                                    <strong><?php echo $item['name']; ?></strong><br>
                                    <small class="text-muted"><?php echo $item['manufacturer'] . ' ' . $item['model']; ?></small>
                                </td>
                                <td><?php echo $item['category']; ?></td>
                                <td>
                                    <small>
                                        <?php if ($details): ?>
                                        <?php if ($details['max_voltage_v']): ?>V: <?php echo $details['max_voltage_v']; ?>V<br><?php endif; ?>
                                        <?php if ($details['wavelength_nm']): ?>λ: <?php echo $details['wavelength_nm']; ?>nm<?php endif; ?>
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $safetyStatus; ?>">
                                        <?php echo $safetyText; ?>
                                    </span>
                                    <?php if ($details && $details['last_safety_check']): ?>
                                    <br><small>Last: <?php echo formatDate($details['last_safety_check'], 'M Y'); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo getEquipmentStatusBadge($item['status']); ?></td>
                                <td class="actions">
                                    <a href="?action=view&id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline" 
                                       title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="?action=edit&id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline" 
                                       title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="../../api/qr.php?type=equipment&id=<?php echo $item['id']; ?>" 
                                       class="btn btn-sm btn-outline" title="QR Code" target="_blank">
                                        <i class="fas fa-qrcode"></i>
                                    </a>
                                    <button class="btn btn-sm btn-outline btn-safety" 
                                            data-id="<?php echo $item['id']; ?>"
                                            data-name="<?php echo $item['name']; ?>"
                                            title="Safety Check">
                                        <i class="fas fa-shield-alt"></i>
                                    </button>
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
                $stats = getEquipmentStats('physics');
                ?>
                <div class="stat-card">
                    <div class="stat-icon physics">
                        <i class="fas fa-atom"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total']; ?></h3>
                        <p>Total Equipment</p>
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
                </div>
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['safety_overdue']; ?></h3>
                        <p>Safety Overdue</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon danger">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['high_voltage']; ?></h3>
                        <p>High Voltage (>50V)</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Modals -->
    <div id="safetyCheckModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3>Perform Safety Check</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="safetyCheckForm">
                    <input type="hidden" id="safetyEquipmentId">
                    <div class="form-group">
                        <label>Equipment:</label>
                        <input type="text" id="safetyEquipmentName" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label for="safetyDate">Check Date *</label>
                        <input type="date" id="safetyDate" class="form-control" required 
                               value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="safetyInspector">Inspector *</label>
                        <input type="text" id="safetyInspector" class="form-control" required 
                               value="<?php echo $user['full_name']; ?>">
                    </div>
                    <div class="form-group">
                        <label class="checkbox">
                            <input type="checkbox" id="interlockFunctional" value="1" checked>
                            <span>Safety Interlock Functional</span>
                        </label>
                    </div>
                    <div class="form-group">
                        <label class="checkbox">
                            <input type="checkbox" id="groundingProper" value="1" checked>
                            <span>Proper Grounding</span>
                        </label>
                    </div>
                    <div class="form-group">
                        <label class="checkbox">
                            <input type="checkbox" id="cablesIntact" value="1" checked>
                            <span>Cables and Connectors Intact</span>
                        </label>
                    </div>
                    <div class="form-group">
                        <label for="safetyNotes">Notes</label>
                        <textarea id="safetyNotes" class="form-control" rows="3" 
                                  placeholder="Any observations or issues..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline modal-cancel">Cancel</button>
                <button class="btn btn-primary" id="confirmSafetyCheck">Record Check</button>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="../../assets/js/dashboard.js"></script>
    <script>
        // Initialize DataTable
        $(document).ready(function() {
            const table = $('#equipmentTable').DataTable({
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
            
            $('#statusFilter, #categoryFilter, #safetyFilter').on('change', function() {
                let column, value;
                const filterId = $(this).attr('id');
                
                if (filterId === 'statusFilter') {
                    column = 5;
                    value = $(this).val();
                } else if (filterId === 'categoryFilter') {
                    column = 2;
                    value = $(this).val();
                } else if (filterId === 'safetyFilter') {
                    column = 4;
                    value = $(this).val();
                    if (value === 'overdue') {
                        value = 'Overdue|Interlock Issue';
                    } else if (value === 'training') {
                        value = 'Training Required';
                    }
                }
                
                table.column(column).search(value).draw();
            });
            
            // Safety check button
            $('.btn-safety').on('click', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');
                showSafetyCheckModal(id, name);
            });
        });
        
        function showSafetyCheckModal(equipmentId, equipmentName = '') {
            $('#safetyEquipmentId').val(equipmentId);
            $('#safetyEquipmentName').val(equipmentName);
            $('#safetyCheckModal').addClass('show');
        }
        
        $('#confirmSafetyCheck').on('click', function() {
            const equipmentId = $('#safetyEquipmentId').val();
            const checkDate = $('#safetyDate').val();
            const inspector = $('#safetyInspector').val();
            const interlock = $('#interlockFunctional').is(':checked') ? 1 : 0;
            const notes = $('#safetyNotes').val();
            
            if (!checkDate || !inspector) {
                alert('Please fill in all required fields');
                return;
            }
            
            fetch('../../api/equipment.php?id=' + equipmentId, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'safety_check',
                    last_safety_check: checkDate,
                    interlock_functional: interlock,
                    notes: notes
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Safety check recorded successfully');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Network error occurred');
            });
        });
        
        function exportEquipment() {
            window.open('../../api/export/equipment.php?lab_type=physics&format=csv', '_blank');
        }
        
        // Form validation
        document.getElementById('equipmentForm')?.addEventListener('submit', function(e) {
            const serialNumber = document.getElementById('serial_number').value;
            const name = document.getElementById('name').value;
            const maxVoltage = document.getElementById('max_voltage_v').value;
            
            if (!serialNumber || !name) {
                e.preventDefault();
                alert('Please fill in all required fields');
                return false;
            }
            
            // Validate high voltage equipment
            if (maxVoltage && maxVoltage > 50) {
                const requiresTraining = document.querySelector('input[name="requires_safety_training"]').checked;
                if (!requiresTraining) {
                    if (!confirm('High voltage equipment detected. Safety training is highly recommended. Continue without requiring training?')) {
                        e.preventDefault();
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
// Helper functions for physics equipment
function getPhysicsEquipmentDetails($equipmentId) {
    global $db;
    
    try {
        $sql = "SELECT * FROM physics_equipment_details WHERE equipment_id = ?";
        $result = $db->query($sql, [$equipmentId]);
        return $result->fetch_assoc();
    } catch (Exception $e) {
        return null;
    }
}

function getEquipmentStats($labType) {
    global $db;
    
    $stats = [
        'total' => 0,
        'operational' => 0,
        'safety_overdue' => 0,
        'high_voltage' => 0
    ];
    
    try {
        // Total equipment
        $sql = "SELECT COUNT(*) as count FROM equipment WHERE lab_type = ?";
        $result = $db->query($sql, [$labType]);
        $stats['total'] = $result->fetch_assoc()['count'];
        
        // Operational equipment
        $sql = "SELECT COUNT(*) as count FROM equipment 
                WHERE lab_type = ? AND status = 'operational'";
        $result = $db->query($sql, [$labType]);
        $stats['operational'] = $result->fetch_assoc()['count'];
        
        // Safety overdue (more than 12 months)
        $sql = "SELECT COUNT(DISTINCT e.id) as count 
                FROM equipment e
                JOIN physics_equipment_details p ON e.id = p.equipment_id
                WHERE e.lab_type = ? 
                AND (p.last_safety_check IS NULL 
                     OR p.last_safety_check < DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                     OR p.interlock_functional = 0)";
        $result = $db->query($sql, [$labType]);
        $stats['safety_overdue'] = $result->fetch_assoc()['count'];
        
        // High voltage equipment (>50V)
        $sql = "SELECT COUNT(DISTINCT e.id) as count 
                FROM equipment e
                JOIN physics_equipment_details p ON e.id = p.equipment_id
                WHERE e.lab_type = ? AND p.max_voltage_v > 50";
        $result = $db->query($sql, [$labType]);
        $stats['high_voltage'] = $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        // Use default stats
    }
    
    return $stats;
}

function handleEquipmentForm($user) {
    global $db;
    
    $action = $_POST['action'];
    $id = $_POST['id'] ?? null;
    
    try {
        $db->getConnection()->begin_transaction();
        
        if ($action === 'add') {
            // Add new equipment
            $sql = "INSERT INTO equipment 
                   (serial_number, name, lab_type, category, manufacturer, model,
                    purchase_date, purchase_cost, warranty_until, status, location,
                    description, created_by) 
                   VALUES (?, ?, 'physics', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $equipmentId = $db->insert($sql, [
                $_POST['serial_number'],
                $_POST['name'],
                $_POST['category'],
                $_POST['manufacturer'] ?? null,
                $_POST['model'] ?? null,
                $_POST['purchase_date'] ?? null,
                $_POST['purchase_cost'] ?? null,
                $_POST['warranty_until'] ?? null,
                $_POST['status'] ?? 'operational',
                $_POST['location'] ?? null,
                $_POST['description'] ?? null,
                $user['id']
            ]);
            
            // Add physics details
            $detailsSql = "INSERT INTO physics_equipment_details 
                          (equipment_id, max_voltage_v, max_current_a, frequency_range_hz,
                           wavelength_nm, power_output_w, requires_safety_training,
                           last_safety_check, interlock_functional) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $db->query($detailsSql, [
                $equipmentId,
                $_POST['max_voltage_v'] ?? null,
                $_POST['max_current_a'] ?? null,
                $_POST['frequency_range_hz'] ?? null,
                $_POST['wavelength_nm'] ?? null,
                $_POST['power_output_w'] ?? null,
                isset($_POST['requires_safety_training']) ? 1 : 0,
                $_POST['last_safety_check'] ?? null,
                isset($_POST['interlock_functional']) ? 1 : 0
            ]);
            
            $message = "Equipment added successfully";
            
        } elseif ($action === 'edit' && $id) {
            // Update existing equipment
            $sql = "UPDATE equipment SET 
                   serial_number = ?, name = ?, category = ?, manufacturer = ?, model = ?,
                   purchase_date = ?, purchase_cost = ?, warranty_until = ?, status = ?,
                   location = ?, description = ?, updated_at = NOW() 
                   WHERE id = ? AND lab_type = 'physics'";
            
            $db->query($sql, [
                $_POST['serial_number'],
                $_POST['name'],
                $_POST['category'],
                $_POST['manufacturer'] ?? null,
                $_POST['model'] ?? null,
                $_POST['purchase_date'] ?? null,
                $_POST['purchase_cost'] ?? null,
                $_POST['warranty_until'] ?? null,
                $_POST['status'] ?? 'operational',
                $_POST['location'] ?? null,
                $_POST['description'] ?? null,
                $id
            ]);
            
            // Update physics details
            $checkSql = "SELECT equipment_id FROM physics_equipment_details WHERE equipment_id = ?";
            $checkResult = $db->query($checkSql, [$id]);
            
            if ($checkResult->num_rows > 0) {
                $detailsSql = "UPDATE physics_equipment_details SET 
                              max_voltage_v = ?, max_current_a = ?, frequency_range_hz = ?,
                              wavelength_nm = ?, power_output_w = ?, requires_safety_training = ?,
                              last_safety_check = ?, interlock_functional = ? 
                              WHERE equipment_id = ?";
            } else {
                $detailsSql = "INSERT INTO physics_equipment_details 
                              (equipment_id, max_voltage_v, max_current_a, frequency_range_hz,
                               wavelength_nm, power_output_w, requires_safety_training,
                               last_safety_check, interlock_functional) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            }
            
            $db->query($detailsSql, [
                $_POST['max_voltage_v'] ?? null,
                $_POST['max_current_a'] ?? null,
                $_POST['frequency_range_hz'] ?? null,
                $_POST['wavelength_nm'] ?? null,
                $_POST['power_output_w'] ?? null,
                isset($_POST['requires_safety_training']) ? 1 : 0,
                $_POST['last_safety_check'] ?? null,
                isset($_POST['interlock_functional']) ? 1 : 0,
                $id
            ]);
            
            $message = "Equipment updated successfully";
        }
        
        $db->getConnection()->commit();
        
        // Redirect to equipment list
        header("Location: equipment.php?success=" . urlencode($message));
        exit();
        
    } catch (Exception $e) {
        $db->getConnection()->rollback();
        $error = "Error: " . $e->getMessage();
        header("Location: equipment.php?error=" . urlencode($error));
        exit();
    }
}
?>