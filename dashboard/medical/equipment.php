<?php
require_once '../../includes/auth.php';
requirePermission('medical_manager', 'medical');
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
    <title>Medical Equipment - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link rel="stylesheet" href="../../assets/css/responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
</head>
<body class="dashboard" data-lab-type="medical">
    <!-- Sidebar -->
    <?php include '../../includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header class="dashboard-header">
            <div class="header-left">
                <h1>Medical Equipment Management</h1>
                <p class="subtitle">Manage all medical laboratory equipment</p>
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
                                    <option value="Analyzer">Analyzer</option>
                                    <option value="Microscope">Microscope</option>
                                    <option value="Centrifuge">Centrifuge</option>
                                    <option value="Incubator">Incubator</option>
                                    <option value="Sterilizer">Sterilizer</option>
                                    <option value="Spectrophotometer">Spectrophotometer</option>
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
                        
                        <h3>Medical Equipment Details</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="calibration_due_date">Calibration Due Date</label>
                                <input type="date" id="calibration_due_date" name="calibration_due_date" 
                                       class="form-control" value="<?php echo getFormValue('calibration_due_date'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="last_calibration_date">Last Calibration Date</label>
                                <input type="date" id="last_calibration_date" name="last_calibration_date" 
                                       class="form-control" value="<?php echo getFormValue('last_calibration_date'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="certification_number">Certification Number</label>
                                <input type="text" id="certification_number" name="certification_number" 
                                       class="form-control" value="<?php echo getFormValue('certification_number'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="bio_safety_level">Bio Safety Level</label>
                                <select id="bio_safety_level" name="bio_safety_level" class="form-control">
                                    <option value="">Select Level</option>
                                    <option value="1">BSL-1</option>
                                    <option value="2">BSL-2</option>
                                    <option value="3">BSL-3</option>
                                    <option value="4">BSL-4</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="temperature_range">Temperature Range</label>
                                <input type="text" id="temperature_range" name="temperature_range" 
                                       class="form-control" placeholder="e.g., +2°C to +10°C"
                                       value="<?php echo getFormValue('temperature_range'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="speed_rpm">Speed (RPM)</label>
                                <input type="number" id="speed_rpm" name="speed_rpm" 
                                       class="form-control" value="<?php echo getFormValue('speed_rpm'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="checkbox">
                                <input type="checkbox" name="requires_cleaning_log" value="1"
                                       <?php echo getFormValue('requires_cleaning_log') ? 'checked' : ''; ?>>
                                <span>Requires Daily Cleaning Log</span>
                            </label>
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
                        <h3>Purchase Information</h3>
                        <div class="detail-item">
                            <span class="detail-label">Purchase Date:</span>
                            <span class="detail-value"><?php echo formatDate($equipment['purchase_date']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Purchase Cost:</span>
                            <span class="detail-value">$<?php echo number_format($equipment['purchase_cost'], 2); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Warranty Until:</span>
                            <span class="detail-value"><?php echo formatDate($equipment['warranty_until']); ?></span>
                        </div>
                    </div>
                    
                    <div class="detail-card">
                        <h3>Medical Specifications</h3>
                        <div class="detail-item">
                            <span class="detail-label">Last Calibration:</span>
                            <span class="detail-value"><?php echo formatDate($equipment['last_calibration_date']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Next Calibration:</span>
                            <span class="detail-value"><?php echo formatDate($equipment['calibration_due_date']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Bio Safety Level:</span>
                            <span class="detail-value">BSL-<?php echo $equipment['bio_safety_level'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Temperature Range:</span>
                            <span class="detail-value"><?php echo $equipment['temperature_range'] ?? 'N/A'; ?></span>
                        </div>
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
                    <a href="../medical/maintenance.php?equipment_id=<?php echo $id; ?>" class="btn btn-outline">
                        <i class="fas fa-tools"></i> Maintenance History
                    </a>
                    <a href="../medical/bookings.php?equipment_id=<?php echo $id; ?>" class="btn btn-outline">
                        <i class="fas fa-calendar"></i> Booking History
                    </a>
                </div>
            </div>
            
        <?php else: ?>
            <!-- Equipment List -->
            <div class="table-container">
                <div class="table-header">
                    <h2>Medical Equipment List</h2>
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
                            $categories = getEquipmentCategories('medical');
                            foreach ($categories as $category) {
                                echo "<option value=\"$category\">$category</option>";
                            }
                            ?>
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
                                <th>Status</th>
                                <th>Location</th>
                                <th>Calibration Due</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $equipmentList = getEquipmentList('medical');
                            foreach ($equipmentList as $item):
                            ?>
                            <tr>
                                <td><code><?php echo $item['serial_number']; ?></code></td>
                                <td>
                                    <strong><?php echo $item['name']; ?></strong><br>
                                    <small class="text-muted"><?php echo $item['manufacturer'] . ' ' . $item['model']; ?></small>
                                </td>
                                <td><?php echo $item['category']; ?></td>
                                <td><?php echo getEquipmentStatusBadge($item['status']); ?></td>
                                <td><?php echo $item['location']; ?></td>
                                <td>
                                    <?php
                                    $dueDate = $item['calibration_due_date'];
                                    if ($dueDate) {
                                        $today = new DateTime();
                                        $due = new DateTime($dueDate);
                                        $interval = $today->diff($due);
                                        
                                        if ($due < $today) {
                                            echo '<span class="badge badge-danger">Overdue</span><br>';
                                            echo '<small>' . formatDate($dueDate, 'M d, Y') . '</small>';
                                        } elseif ($interval->days <= 7) {
                                            echo '<span class="badge badge-warning">Soon</span><br>';
                                            echo '<small>' . formatDate($dueDate, 'M d, Y') . '</small>';
                                        } else {
                                            echo formatDate($dueDate, 'M d, Y');
                                        }
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </td>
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
                                    <button class="btn btn-sm btn-outline btn-delete" 
                                            data-id="<?php echo $item['id']; ?>" 
                                            data-name="<?php echo $item['name']; ?>"
                                            title="Delete">
                                        <i class="fas fa-trash"></i>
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
                $stats = getEquipmentStats('medical');
                ?>
                <div class="stat-card">
                    <div class="stat-icon medical">
                        <i class="fas fa-microscope"></i>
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
                        <i class="fas fa-tools"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['maintenance']; ?></h3>
                        <p>Under Maintenance</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon danger">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['calibration_due']; ?></h3>
                        <p>Calibration Due</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3>Confirm Delete</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete <strong id="deleteItemName"></strong>?</p>
                <p class="text-danger">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline modal-cancel">Cancel</button>
                <button class="btn btn-danger" id="confirmDelete">Delete</button>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="../../assets/js/dashboard.js"></script>
    <script src="../../assets/js/equipment.js"></script>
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
            
            $('#statusFilter, #categoryFilter').on('change', function() {
                const column = $(this).attr('id') === 'statusFilter' ? 3 : 2;
                const value = $(this).val();
                table.column(column).search(value).draw();
            });
            
            // Delete button handling
            $('.btn-delete').on('click', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');
                
                $('#deleteItemName').text(name);
                $('#confirmDelete').data('id', id);
                
                $('#deleteModal').addClass('show');
            });
            
            // Confirm delete
            $('#confirmDelete').on('click', function() {
                const id = $(this).data('id');
                
                fetch('../../api/equipment.php?id=' + id, {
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
        });
        
        function exportEquipment() {
            window.open('../../api/export/equipment.php?lab_type=medical&format=csv', '_blank');
        }
        
        // Form validation
        document.getElementById('equipmentForm')?.addEventListener('submit', function(e) {
            const serialNumber = document.getElementById('serial_number').value;
            const name = document.getElementById('name').value;
            
            if (!serialNumber || !name) {
                e.preventDefault();
                alert('Please fill in all required fields');
                return false;
            }
            
            // Check calibration dates
            const lastCalibration = document.getElementById('last_calibration_date').value;
            const nextCalibration = document.getElementById('calibration_due_date').value;
            
            if (lastCalibration && nextCalibration) {
                const lastDate = new Date(lastCalibration);
                const nextDate = new Date(nextCalibration);
                
                if (nextDate <= lastDate) {
                    e.preventDefault();
                    alert('Next calibration date must be after last calibration date');
                    return false;
                }
            }
            
            return true;
        });
    </script>
</body>
</html>

<?php
// Helper functions
function getFormValue($field) {
    return $_POST[$field] ?? '';
}

function getEquipmentDetails($id) {
    global $db;
    
    try {
        $sql = "SELECT e.*, m.calibration_due_date, m.last_calibration_date, 
                       m.certification_number, m.bio_safety_level, m.temperature_range,
                       m.speed_rpm, m.requires_cleaning_log
                FROM equipment e
                LEFT JOIN medical_equipment_details m ON e.id = m.equipment_id
                WHERE e.id = ? AND e.lab_type = 'medical'";
        
        $result = $db->query($sql, [$id]);
        return $result->fetch_assoc();
    } catch (Exception $e) {
        return null;
    }
}

function getEquipmentList($labType) {
    global $db;
    
    try {
        $sql = "SELECT e.*, m.calibration_due_date
                FROM equipment e
                LEFT JOIN medical_equipment_details m ON e.id = m.equipment_id
                WHERE e.lab_type = ?
                ORDER BY e.created_at DESC";
        
        $result = $db->query($sql, [$labType]);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getEquipmentCategories($labType) {
    global $db;
    
    try {
        $sql = "SELECT DISTINCT category FROM equipment WHERE lab_type = ? ORDER BY category";
        $result = $db->query($sql, [$labType]);
        $categories = [];
        
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row['category'];
        }
        
        return $categories;
    } catch (Exception $e) {
        return [];
    }
}

function getEquipmentStats($labType) {
    global $db;
    
    $stats = [
        'total' => 0,
        'operational' => 0,
        'maintenance' => 0,
        'calibration_due' => 0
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
        
        // Under maintenance
        $sql = "SELECT COUNT(*) as count FROM equipment 
                WHERE lab_type = ? AND status = 'under_maintenance'";
        $result = $db->query($sql, [$labType]);
        $stats['maintenance'] = $result->fetch_assoc()['count'];
        
        // Calibration due (within 7 days)
        $sql = "SELECT COUNT(*) as count 
                FROM equipment e
                JOIN medical_equipment_details m ON e.id = m.equipment_id
                WHERE e.lab_type = ? 
                AND m.calibration_due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                AND m.calibration_due_date >= CURDATE()";
        $result = $db->query($sql, [$labType]);
        $stats['calibration_due'] = $result->fetch_assoc()['count'];
        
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
                   VALUES (?, ?, 'medical', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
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
            
            // Add medical details
            $detailsSql = "INSERT INTO medical_equipment_details 
                          (equipment_id, calibration_due_date, last_calibration_date,
                           certification_number, bio_safety_level, temperature_range,
                           speed_rpm, requires_cleaning_log) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            
            $db->query($detailsSql, [
                $equipmentId,
                $_POST['calibration_due_date'] ?? null,
                $_POST['last_calibration_date'] ?? null,
                $_POST['certification_number'] ?? null,
                $_POST['bio_safety_level'] ?? null,
                $_POST['temperature_range'] ?? null,
                $_POST['speed_rpm'] ?? null,
                isset($_POST['requires_cleaning_log']) ? 1 : 0
            ]);
            
            $message = "Equipment added successfully";
            
        } elseif ($action === 'edit' && $id) {
            // Update existing equipment
            $sql = "UPDATE equipment SET 
                   serial_number = ?, name = ?, category = ?, manufacturer = ?, model = ?,
                   purchase_date = ?, purchase_cost = ?, warranty_until = ?, status = ?,
                   location = ?, description = ?, updated_at = NOW() 
                   WHERE id = ? AND lab_type = 'medical'";
            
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
            
            // Update medical details
            $checkSql = "SELECT equipment_id FROM medical_equipment_details WHERE equipment_id = ?";
            $checkResult = $db->query($checkSql, [$id]);
            
            if ($checkResult->num_rows > 0) {
                $detailsSql = "UPDATE medical_equipment_details SET 
                              calibration_due_date = ?, last_calibration_date = ?,
                              certification_number = ?, bio_safety_level = ?, 
                              temperature_range = ?, speed_rpm = ?, requires_cleaning_log = ? 
                              WHERE equipment_id = ?";
            } else {
                $detailsSql = "INSERT INTO medical_equipment_details 
                              (equipment_id, calibration_due_date, last_calibration_date,
                               certification_number, bio_safety_level, temperature_range,
                               speed_rpm, requires_cleaning_log) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            }
            
            $db->query($detailsSql, [
                $_POST['calibration_due_date'] ?? null,
                $_POST['last_calibration_date'] ?? null,
                $_POST['certification_number'] ?? null,
                $_POST['bio_safety_level'] ?? null,
                $_POST['temperature_range'] ?? null,
                $_POST['speed_rpm'] ?? null,
                isset($_POST['requires_cleaning_log']) ? 1 : 0,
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