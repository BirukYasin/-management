<?php
require_once '../../includes/auth.php';
requirePermission('software_manager', 'software');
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
    <title>Software Equipment - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link rel="stylesheet" href="../../assets/css/responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
</head>
<body class="dashboard" data-lab-type="software">
    <!-- Sidebar -->
    <?php include '../../includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header class="dashboard-header">
            <div class="header-left">
                <h1>Software Lab Equipment Management</h1>
                <p class="subtitle">Manage computers, servers, and software licenses</p>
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
                        <input type="hidden" name="lab_type" value="software">
                        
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
                                    <option value="Workstation">Workstation</option>
                                    <option value="Laptop">Laptop</option>
                                    <option value="Server">Server</option>
                                    <option value="Network Device">Network Device</option>
                                    <option value="Printer">Printer</option>
                                    <option value="VR Headset">VR Headset</option>
                                    <option value="Microcontroller">Microcontroller</option>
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
                        
                        <h3>Software Equipment Specifications</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="operating_system">Operating System</label>
                                <input type="text" id="operating_system" name="operating_system" 
                                       class="form-control" placeholder="e.g., Windows 11 Pro, Ubuntu 22.04"
                                       value="<?php echo getFormValue('operating_system'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="cpu">CPU</label>
                                <input type="text" id="cpu" name="cpu" 
                                       class="form-control" placeholder="e.g., Intel i9-13900K, AMD Ryzen 9"
                                       value="<?php echo getFormValue('cpu'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="ram_gb">RAM (GB)</label>
                                <input type="number" id="ram_gb" name="ram_gb" 
                                       class="form-control" min="1" max="512"
                                       value="<?php echo getFormValue('ram_gb'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="storage_gb">Storage (GB)</label>
                                <input type="number" id="storage_gb" name="storage_gb" 
                                       class="form-control" min="1"
                                       value="<?php echo getFormValue('storage_gb'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="gpu_model">GPU Model</label>
                                <input type="text" id="gpu_model" name="gpu_model" 
                                       class="form-control" placeholder="e.g., NVIDIA RTX 4090"
                                       value="<?php echo getFormValue('gpu_model'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="mac_address">MAC Address</label>
                                <input type="text" id="mac_address" name="mac_address" 
                                       class="form-control" placeholder="AA:BB:CC:DD:EE:FF"
                                       value="<?php echo getFormValue('mac_address'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="ip_address">IP Address</label>
                                <input type="text" id="ip_address" name="ip_address" 
                                       class="form-control" placeholder="192.168.1.100"
                                       value="<?php echo getFormValue('ip_address'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="installed_software">Installed Software (JSON)</label>
                            <textarea id="installed_software" name="installed_software" class="form-control" rows="3"
                                      placeholder='["VS Code", "Python 3.11", "Docker", "PostgreSQL"]'><?php echo getFormValue('installed_software'); ?></textarea>
                            <small class="text-muted">Enter as JSON array of software names</small>
                        </div>
                        
                        <div class="form-group">
                            <label class="checkbox">
                                <input type="checkbox" name="requires_vpn" value="1"
                                       <?php echo getFormValue('requires_vpn') ? 'checked' : ''; ?>>
                                <span>Requires VPN for Remote Access</span>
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
            
            $details = getSoftwareEquipmentDetails($id);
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
                        <button class="btn btn-primary" onclick="remoteAccess(<?php echo $id; ?>)">
                            <i class="fas fa-desktop"></i> Remote Access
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
                        <h3>Hardware Specifications</h3>
                        <?php if ($details): ?>
                        <div class="detail-item">
                            <span class="detail-label">Operating System:</span>
                            <span class="detail-value"><?php echo $details['operating_system'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">CPU:</span>
                            <span class="detail-value"><?php echo $details['cpu'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">RAM:</span>
                            <span class="detail-value"><?php echo $details['ram_gb'] ?? 'N/A'; ?> GB</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Storage:</span>
                            <span class="detail-value"><?php echo $details['storage_gb'] ?? 'N/A'; ?> GB</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">GPU:</span>
                            <span class="detail-value"><?php echo $details['gpu_model'] ?? 'N/A'; ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="detail-card">
                        <h3>Network Information</h3>
                        <?php if ($details): ?>
                        <div class="detail-item">
                            <span class="detail-label">MAC Address:</span>
                            <span class="detail-value"><?php echo $details['mac_address'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">IP Address:</span>
                            <span class="detail-value"><?php echo $details['ip_address'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">VPN Required:</span>
                            <span class="detail-value">
                                <?php echo $details['requires_vpn'] ? '<span class="badge badge-info">Yes</span>' : '<span class="badge badge-secondary">No</span>'; ?>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ($details && $details['installed_software']): 
                    $software = json_decode($details['installed_software'], true);
                    if ($software && is_array($software)):
                ?>
                <div class="detail-card">
                    <h3>Installed Software</h3>
                    <div class="software-list">
                        <?php foreach ($software as $app): ?>
                        <span class="software-tag"><?php echo $app; ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; endif; ?>
                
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
                    <a href="../software/maintenance.php?equipment_id=<?php echo $id; ?>" class="btn btn-outline">
                        <i class="fas fa-tools"></i> Maintenance History
                    </a>
                    <a href="../software/bookings.php?equipment_id=<?php echo $id; ?>" class="btn btn-outline">
                        <i class="fas fa-calendar"></i> Booking History
                    </a>
                    <button class="btn btn-success" onclick="showRemoteAccessModal(<?php echo $id; ?>)">
                        <i class="fas fa-desktop"></i> Remote Desktop
                    </button>
                </div>
            </div>
            
        <?php else: ?>
            <!-- Equipment List -->
            <div class="table-container">
                <div class="table-header">
                    <h2>Software Equipment List</h2>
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
                            $categories = getEquipmentCategories('software');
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
                                <th>Specifications</th>
                                <th>Status</th>
                                <th>Location</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $equipmentList = getEquipmentList('software');
                            foreach ($equipmentList as $item):
                                $details = getSoftwareEquipmentDetails($item['id']);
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
                                        OS: <?php echo $details['operating_system'] ?? 'N/A'; ?><br>
                                        CPU: <?php echo $details['cpu'] ?? 'N/A'; ?><br>
                                        RAM: <?php echo $details['ram_gb'] ?? 'N/A'; ?>GB
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td><?php echo getEquipmentStatusBadge($item['status']); ?></td>
                                <td><?php echo $item['location']; ?></td>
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
                                    <button class="btn btn-sm btn-outline btn-remote" 
                                            data-id="<?php echo $item['id']; ?>"
                                            data-name="<?php echo $item['name']; ?>"
                                            title="Remote Access">
                                        <i class="fas fa-desktop"></i>
                                    </button>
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
                $stats = getEquipmentStats('software');
                ?>
                <div class="stat-card">
                    <div class="stat-icon software">
                        <i class="fas fa-desktop"></i>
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
                    <div class="stat-icon info">
                        <i class="fas fa-network-wired"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['servers']; ?></h3>
                        <p>Servers</p>
                    </div>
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
                <p>Are you sure you want to delete <strong id="deleteItemName"></strong>?</p>
                <p class="text-danger">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline modal-cancel">Cancel</button>
                <button class="btn btn-danger" id="confirmDelete">Delete</button>
            </div>
        </div>
    </div>
    
    <div id="remoteAccessModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3>Remote Access</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div id="remoteAccessInfo">
                    <p>Connecting to <strong id="remoteComputerName"></strong>...</p>
                    <div class="connection-details">
                        <div class="form-group">
                            <label>IP Address:</label>
                            <input type="text" id="remoteIp" class="form-control" readonly>
                        </div>
                        <div class="form-group">
                            <label>Connection Method:</label>
                            <select id="connectionMethod" class="form-control">
                                <option value="rdp">RDP (Windows)</option>
                                <option value="ssh">SSH (Linux)</option>
                                <option value="vnc">VNC</option>
                                <option value="web">Web Console</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline modal-cancel">Cancel</button>
                <button class="btn btn-primary" id="connectRemote">Connect</button>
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
            
            $('#statusFilter, #categoryFilter').on('change', function() {
                const column = $(this).attr('id') === 'statusFilter' ? 4 : 2;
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
            
            // Remote access button
            $('.btn-remote').on('click', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');
                showRemoteAccessModal(id, name);
            });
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
        
        function showRemoteAccessModal(equipmentId, equipmentName = '') {
            // Fetch equipment details
            fetch(`../../api/equipment.php?id=${equipmentId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        $('#remoteComputerName').text(data.data.name);
                        $('#remoteIp').val(data.data.details?.ip_address || 'Not configured');
                        $('#remoteAccessModal').addClass('show');
                    } else {
                        alert('Failed to load equipment details');
                    }
                })
                .catch(error => {
                    alert('Network error occurred');
                });
        }
        
        $('#connectRemote').on('click', function() {
            const method = $('#connectionMethod').val();
            const ip = $('#remoteIp').val();
            
            if (!ip || ip === 'Not configured') {
                alert('IP address not configured for this equipment');
                return;
            }
            
            let url = '';
            switch(method) {
                case 'rdp':
                    url = `rdp://${ip}`;
                    break;
                case 'ssh':
                    url = `ssh://admin@${ip}`;
                    break;
                case 'vnc':
                    url = `vnc://${ip}:5900`;
                    break;
                case 'web':
                    url = `http://${ip}:8080`;
                    break;
            }
            
            if (url) {
                window.open(url, '_blank');
                $('#remoteAccessModal').removeClass('show');
            }
        });
        
        function exportEquipment() {
            window.open('../../api/export/equipment.php?lab_type=software&format=csv', '_blank');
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
            
            // Validate JSON for installed software
            const softwareJson = document.getElementById('installed_software').value;
            if (softwareJson) {
                try {
                    JSON.parse(softwareJson);
                } catch (error) {
                    e.preventDefault();
                    alert('Invalid JSON format for installed software');
                    return false;
                }
            }
            
            return true;
        });
    </script>
</body>
</html>

<?php
// Helper functions for software equipment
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

function getEquipmentStats($labType) {
    global $db;
    
    $stats = [
        'total' => 0,
        'operational' => 0,
        'maintenance' => 0,
        'servers' => 0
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
        
        // Servers
        $sql = "SELECT COUNT(*) as count FROM equipment 
                WHERE lab_type = ? AND category = 'Server'";
        $result = $db->query($sql, [$labType]);
        $stats['servers'] = $result->fetch_assoc()['count'];
        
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
                   VALUES (?, ?, 'software', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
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
            
            // Add software details
            $detailsSql = "INSERT INTO software_equipment_details 
                          (equipment_id, operating_system, cpu, ram_gb, storage_gb,
                           gpu_model, mac_address, ip_address, installed_software, requires_vpn) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $db->query($detailsSql, [
                $equipmentId,
                $_POST['operating_system'] ?? null,
                $_POST['cpu'] ?? null,
                $_POST['ram_gb'] ?? null,
                $_POST['storage_gb'] ?? null,
                $_POST['gpu_model'] ?? null,
                $_POST['mac_address'] ?? null,
                $_POST['ip_address'] ?? null,
                $_POST['installed_software'] ? json_encode(json_decode($_POST['installed_software'])) : '[]',
                isset($_POST['requires_vpn']) ? 1 : 0
            ]);
            
            $message = "Equipment added successfully";
            
        } elseif ($action === 'edit' && $id) {
            // Update existing equipment
            $sql = "UPDATE equipment SET 
                   serial_number = ?, name = ?, category = ?, manufacturer = ?, model = ?,
                   purchase_date = ?, purchase_cost = ?, warranty_until = ?, status = ?,
                   location = ?, description = ?, updated_at = NOW() 
                   WHERE id = ? AND lab_type = 'software'";
            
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
            
            // Update software details
            $checkSql = "SELECT equipment_id FROM software_equipment_details WHERE equipment_id = ?";
            $checkResult = $db->query($checkSql, [$id]);
            
            if ($checkResult->num_rows > 0) {
                $detailsSql = "UPDATE software_equipment_details SET 
                              operating_system = ?, cpu = ?, ram_gb = ?, storage_gb = ?,
                              gpu_model = ?, mac_address = ?, ip_address = ?, 
                              installed_software = ?, requires_vpn = ? 
                              WHERE equipment_id = ?";
            } else {
                $detailsSql = "INSERT INTO software_equipment_details 
                              (equipment_id, operating_system, cpu, ram_gb, storage_gb,
                               gpu_model, mac_address, ip_address, installed_software, requires_vpn) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            }
            
            $db->query($detailsSql, [
                $_POST['operating_system'] ?? null,
                $_POST['cpu'] ?? null,
                $_POST['ram_gb'] ?? null,
                $_POST['storage_gb'] ?? null,
                $_POST['gpu_model'] ?? null,
                $_POST['mac_address'] ?? null,
                $_POST['ip_address'] ?? null,
                $_POST['installed_software'] ? json_encode(json_decode($_POST['installed_software'])) : '[]',
                isset($_POST['requires_vpn']) ? 1 : 0,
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