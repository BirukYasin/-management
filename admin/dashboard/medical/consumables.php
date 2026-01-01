<?php
require_once '../../includes/auth.php';
requirePermission('medical_manager', 'medical');
require_once '../../includes/functions.php';

$user = $auth->getCurrentUser();
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handleConsumableForm($user);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Consumables - <?php echo APP_NAME; ?></title>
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
                <h1>Medical Consumables Inventory</h1>
                <p class="subtitle">Manage medical supplies and reagents</p>
            </div>
            <div class="header-right">
                <div class="header-actions">
                    <a href="?action=add" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Consumable
                    </a>
                    <button class="btn btn-warning" onclick="showRestockModal()">
                        <i class="fas fa-box"></i> Bulk Restock
                    </button>
                    <button class="btn btn-outline" onclick="exportConsumables()">
                        <i class="fas fa-download"></i> Export
                    </button>
                </div>
            </div>
        </header>
        
        <!-- Alerts -->
        <?php
        $lowStock = getLowStockItems();
        $expiringSoon = getExpiringItems();
        
        if (!empty($lowStock) || !empty($expiringSoon)): ?>
        <div class="alerts-section">
            <?php if (!empty($lowStock)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Low Stock Alert</strong>
                    <p><?php echo count($lowStock); ?> items are below minimum quantity</p>
                </div>
                <a href="?filter=low_stock" class="alert-action">View</a>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($expiringSoon)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-hourglass-end"></i>
                <div>
                    <strong>Expiry Alert</strong>
                    <p><?php echo count($expiringSoon); ?> items are expiring soon</p>
                </div>
                <a href="?filter=expiring" class="alert-action">View</a>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($action === 'add' || $action === 'edit'): ?>
            <!-- Add/Edit Consumable Form -->
            <div class="form-container">
                <div class="form-card">
                    <h2><?php echo $action === 'add' ? 'Add New Consumable' : 'Edit Consumable'; ?></h2>
                    <form method="POST" action="" class="dashboard-form" id="consumableForm">
                        <input type="hidden" name="action" value="<?php echo $action; ?>">
                        <?php if ($id): ?>
                        <input type="hidden" name="id" value="<?php echo $id; ?>">
                        <?php endif; ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">Item Name *</label>
                                <input type="text" id="name" name="name" required 
                                       class="form-control" value="<?php echo getFormValue('name'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="category">Category *</label>
                                <select id="category" name="category" required class="form-control">
                                    <option value="">Select Category</option>
                                    <option value="Reagents">Reagents</option>
                                    <option value="Test Kits">Test Kits</option>
                                    <option value="Disposables">Disposables</option>
                                    <option value="Chemicals">Chemicals</option>
                                    <option value="Glassware">Glassware</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="quantity">Current Quantity *</label>
                                <input type="number" id="quantity" name="quantity" required 
                                       class="form-control" min="0" 
                                       value="<?php echo getFormValue('quantity') ?: 0; ?>">
                            </div>
                            <div class="form-group">
                                <label for="unit">Unit *</label>
                                <select id="unit" name="unit" required class="form-control">
                                    <option value="">Select Unit</option>
                                    <option value="ml">ml</option>
                                    <option value="L">L</option>
                                    <option value="mg">mg</option>
                                    <option value="g">g</option>
                                    <option value="kg">kg</option>
                                    <option value="pieces">pieces</option>
                                    <option value="packs">packs</option>
                                    <option value="boxes">boxes</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="min_quantity">Minimum Quantity *</label>
                                <input type="number" id="min_quantity" name="min_quantity" required 
                                       class="form-control" min="1" 
                                       value="<?php echo getFormValue('min_quantity') ?: 10; ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="supplier">Supplier</label>
                                <input type="text" id="supplier" name="supplier" 
                                       class="form-control" value="<?php echo getFormValue('supplier'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="lot_number">Lot Number</label>
                                <input type="text" id="lot_number" name="lot_number" 
                                       class="form-control" value="<?php echo getFormValue('lot_number'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="expiry_date">Expiry Date</label>
                                <input type="date" id="expiry_date" name="expiry_date" 
                                       class="form-control" value="<?php echo getFormValue('expiry_date'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="storage_conditions">Storage Conditions</label>
                                <input type="text" id="storage_conditions" name="storage_conditions" 
                                       class="form-control" placeholder="e.g., 2-8°C, Room Temperature"
                                       value="<?php echo getFormValue('storage_conditions'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="unit_cost">Unit Cost ($)</label>
                                <input type="number" step="0.01" id="unit_cost" name="unit_cost" 
                                       class="form-control" value="<?php echo getFormValue('unit_cost'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Consumable
                            </button>
                            <a href="consumables.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
            
        <?php elseif ($action === 'view' && $id): ?>
            <!-- View Consumable Details -->
            <?php
            $consumable = getConsumableDetails($id);
            if (!$consumable) {
                echo '<div class="alert alert-danger">Consumable not found</div>';
                exit;
            }
            ?>
            <div class="consumable-details">
                <div class="detail-header">
                    <div class="detail-title">
                        <h2><?php echo $consumable['name']; ?></h2>
                        <p class="category"><?php echo $consumable['category']; ?></p>
                    </div>
                    <div class="detail-actions">
                        <a href="?action=edit&id=<?php echo $id; ?>" class="btn btn-outline">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <button class="btn btn-primary" onclick="showUsageModal(<?php echo $id; ?>)">
                            <i class="fas fa-minus-circle"></i> Record Usage
                        </button>
                        <a href="consumables.php" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                    </div>
                </div>
                
                <div class="detail-grid">
                    <div class="detail-card">
                        <h3>Stock Information</h3>
                        <div class="detail-item">
                            <span class="detail-label">Current Quantity:</span>
                            <span class="detail-value">
                                <?php echo $consumable['quantity']; ?> <?php echo $consumable['unit']; ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Minimum Quantity:</span>
                            <span class="detail-value">
                                <?php echo $consumable['min_quantity']; ?> <?php echo $consumable['unit']; ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Stock Status:</span>
                            <span class="detail-value">
                                <?php if ($consumable['quantity'] < $consumable['min_quantity']): ?>
                                <span class="badge badge-danger">Low Stock</span>
                                <?php elseif ($consumable['quantity'] <= $consumable['min_quantity'] * 1.5): ?>
                                <span class="badge badge-warning">Adequate</span>
                                <?php else: ?>
                                <span class="badge badge-success">Good</span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Unit Cost:</span>
                            <span class="detail-value">
                                $<?php echo number_format($consumable['unit_cost'], 2); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="detail-card">
                        <h3>Supplier Information</h3>
                        <div class="detail-item">
                            <span class="detail-label">Supplier:</span>
                            <span class="detail-value"><?php echo $consumable['supplier'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Lot Number:</span>
                            <span class="detail-value"><?php echo $consumable['lot_number'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Expiry Date:</span>
                            <span class="detail-value">
                                <?php
                                if ($consumable['expiry_date']) {
                                    echo formatDate($consumable['expiry_date']);
                                    $today = new DateTime();
                                    $expiry = new DateTime($consumable['expiry_date']);
                                    
                                    if ($expiry < $today) {
                                        echo ' <span class="badge badge-danger">Expired</span>';
                                    } elseif ($expiry->diff($today)->days <= 30) {
                                        echo ' <span class="badge badge-warning">Expiring Soon</span>';
                                    }
                                } else {
                                    echo 'N/A';
                                }
                                ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Storage Conditions:</span>
                            <span class="detail-value"><?php echo $consumable['storage_conditions'] ?? 'N/A'; ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Usage History -->
                <div class="detail-card">
                    <h3>Recent Usage History</h3>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>User</th>
                                    <th>Quantity Used</th>
                                    <th>Purpose</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $usageHistory = getUsageHistory($id);
                                foreach ($usageHistory as $usage):
                                ?>
                                <tr>
                                    <td><?php echo formatDate($usage['used_at'], 'M d, Y H:i'); ?></td>
                                    <td><?php echo $usage['user_name'] ?? 'System'; ?></td>
                                    <td><?php echo $usage['quantity_used']; ?> <?php echo $consumable['unit']; ?></td>
                                    <td><?php echo $usage['purpose']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
        <?php else: ?>
            <!-- Consumables List -->
            <div class="table-container">
                <div class="table-header">
                    <h2>Medical Consumables Inventory</h2>
                    <div class="table-filters">
                        <input type="text" id="searchInput" placeholder="Search consumables..." class="form-control">
                        <select id="categoryFilter" class="form-control">
                            <option value="">All Categories</option>
                            <?php
                            $categories = getConsumableCategories();
                            foreach ($categories as $category) {
                                echo "<option value=\"$category\">$category</option>";
                            }
                            ?>
                        </select>
                        <select id="stockFilter" class="form-control">
                            <option value="">All Stock</option>
                            <option value="low">Low Stock</option>
                            <option value="adequate">Adequate</option>
                            <option value="good">Good</option>
                        </select>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table id="consumablesTable" class="data-table">
                        <thead>
                            <tr>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th>Quantity</th>
                                <th>Min Quantity</th>
                                <th>Expiry Date</th>
                                <th>Storage</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $filter = $_GET['filter'] ?? '';
                            $consumables = getConsumablesList($filter);
                            foreach ($consumables as $item):
                                $statusClass = '';
                                $statusText = '';
                                
                                if ($item['quantity'] < $item['min_quantity']) {
                                    $statusClass = 'danger';
                                    $statusText = 'Low Stock';
                                } elseif ($item['quantity'] <= $item['min_quantity'] * 1.5) {
                                    $statusClass = 'warning';
                                    $statusText = 'Adequate';
                                } else {
                                    $statusClass = 'success';
                                    $statusText = 'Good';
                                }
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo $item['name']; ?></strong><br>
                                    <?php if ($item['supplier']): ?>
                                    <small class="text-muted">Supplier: <?php echo $item['supplier']; ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $item['category']; ?></td>
                                <td>
                                    <strong><?php echo $item['quantity']; ?></strong> <?php echo $item['unit']; ?>
                                </td>
                                <td><?php echo $item['min_quantity']; ?> <?php echo $item['unit']; ?></td>
                                <td>
                                    <?php
                                    if ($item['expiry_date']) {
                                        echo formatDate($item['expiry_date'], 'M d, Y');
                                        
                                        $today = new DateTime();
                                        $expiry = new DateTime($item['expiry_date']);
                                        
                                        if ($expiry < $today) {
                                            echo '<br><span class="badge badge-danger">Expired</span>';
                                        } elseif ($expiry->diff($today)->days <= 30) {
                                            echo '<br><span class="badge badge-warning">Expiring Soon</span>';
                                        }
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </td>
                                <td><?php echo $item['storage_conditions'] ?? 'N/A'; ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $statusClass; ?>">
                                        <?php echo $statusText; ?>
                                    </span>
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
                                    <button class="btn btn-sm btn-outline btn-use" 
                                            data-id="<?php echo $item['id']; ?>" 
                                            data-name="<?php echo $item['name']; ?>"
                                            data-unit="<?php echo $item['unit']; ?>"
                                            title="Record Usage">
                                        <i class="fas fa-minus-circle"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline btn-restock" 
                                            data-id="<?php echo $item['id']; ?>" 
                                            data-name="<?php echo $item['name']; ?>"
                                            data-unit="<?php echo $item['unit']; ?>"
                                            title="Restock">
                                        <i class="fas fa-plus-circle"></i>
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
                $stats = getConsumableStats();
                ?>
                <div class="stat-card">
                    <div class="stat-icon medical">
                        <i class="fas fa-prescription-bottle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_items']; ?></h3>
                        <p>Total Items</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon danger">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['low_stock']; ?></h3>
                        <p>Low Stock</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-hourglass-end"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['expiring_soon']; ?></h3>
                        <p>Expiring Soon</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-info">
                        <h3>$<?php echo number_format($stats['total_value'], 2); ?></h3>
                        <p>Total Inventory Value</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Modals -->
    <div id="usageModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3>Record Usage</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="usageForm">
                    <input type="hidden" id="usageItemId">
                    <div class="form-group">
                        <label for="usageQuantity">Quantity Used *</label>
                        <div class="input-group">
                            <input type="number" id="usageQuantity" class="form-control" min="1" required>
                            <span class="input-group-text" id="usageUnit"></span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="usagePurpose">Purpose *</label>
                        <input type="text" id="usagePurpose" class="form-control" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline modal-cancel">Cancel</button>
                <button class="btn btn-primary" id="confirmUsage">Record Usage</button>
            </div>
        </div>
    </div>
    
    <div id="restockModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3>Restock Item</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="restockForm">
                    <input type="hidden" id="restockItemId">
                    <div class="form-group">
                        <label for="restockQuantity">Quantity to Add *</label>
                        <div class="input-group">
                            <input type="number" id="restockQuantity" class="form-control" min="1" required>
                            <span class="input-group-text" id="restockUnit"></span>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline modal-cancel">Cancel</button>
                <button class="btn btn-primary" id="confirmRestock">Restock</button>
            </div>
        </div>
    </div>
    
    <div id="bulkRestockModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3>Bulk Restock</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="bulkRestockForm">
                    <div class="form-group">
                        <label for="bulkItems">Select Items</label>
                        <select id="bulkItems" class="form-control" multiple style="height: 200px;">
                            <?php
                            $items = getConsumablesList();
                            foreach ($items as $item) {
                                echo "<option value=\"{$item['id']}\">{$item['name']} ({$item['quantity']} {$item['unit']})</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="bulkQuantity">Quantity to Add to Each *</label>
                        <input type="number" id="bulkQuantity" class="form-control" min="1" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline modal-cancel">Cancel</button>
                <button class="btn btn-primary" id="confirmBulkRestock">Restock Selected</button>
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
            const table = $('#consumablesTable').DataTable({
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
            
            $('#categoryFilter, #stockFilter').on('change', function() {
                const column = $(this).attr('id') === 'categoryFilter' ? 1 : 6;
                const value = $(this).val();
                table.column(column).search(value).draw();
            });
            
            // Usage button handling
            $('.btn-use').on('click', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');
                const unit = $(this).data('unit');
                
                $('#usageItemId').val(id);
                $('#usageUnit').text(unit);
                $('#usageModal .modal-header h3').text('Record Usage - ' + name);
                
                $('#usageModal').addClass('show');
            });
            
            // Restock button handling
            $('.btn-restock').on('click', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');
                const unit = $(this).data('unit');
                
                $('#restockItemId').val(id);
                $('#restockUnit').text(unit);
                $('#restockModal .modal-header h3').text('Restock - ' + name);
                
                $('#restockModal').addClass('show');
            });
        });
        
        // Confirm usage
        $('#confirmUsage').on('click', function() {
            const itemId = $('#usageItemId').val();
            const quantity = $('#usageQuantity').val();
            const purpose = $('#usagePurpose').val();
            
            if (!quantity || !purpose) {
                alert('Please fill in all required fields');
                return;
            }
            
            fetch('../../api/inventory.php?type=consumables', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    id: itemId,
                    action: 'use',
                    quantity: parseInt(quantity),
                    purpose: purpose
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Usage recorded successfully');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Network error occurred');
            });
        });
        
        // Confirm restock
        $('#confirmRestock').on('click', function() {
            const itemId = $('#restockItemId').val();
            const quantity = $('#restockQuantity').val();
            
            if (!quantity) {
                alert('Please enter quantity');
                return;
            }
            
            fetch('../../api/inventory.php?type=consumables', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    id: itemId,
                    action: 'restock',
                    quantity: parseInt(quantity)
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Restocked successfully');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Network error occurred');
            });
        });
        
        // Bulk restock
        function showRestockModal() {
            $('#bulkRestockModal').addClass('show');
        }
        
        $('#confirmBulkRestock').on('click', function() {
            const items = $('#bulkItems').val();
            const quantity = $('#bulkQuantity').val();
            
            if (!items || items.length === 0) {
                alert('Please select at least one item');
                return;
            }
            
            if (!quantity) {
                alert('Please enter quantity');
                return;
            }
            
            // Process each item
            let processed = 0;
            let errors = [];
            
            items.forEach(itemId => {
                fetch('../../api/inventory.php?type=consumables', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id: itemId,
                        action: 'restock',
                        quantity: parseInt(quantity)
                    })
                })
                .then(response => response.json())
                .then(data => {
                    processed++;
                    
                    if (!data.success) {
                        errors.push(data.message);
                    }
                    
                    if (processed === items.length) {
                        if (errors.length === 0) {
                            alert('All items restocked successfully');
                            location.reload();
                        } else {
                            alert('Some items could not be restocked: ' + errors.join(', '));
                        }
                    }
                })
                .catch(error => {
                    processed++;
                    errors.push('Network error');
                    
                    if (processed === items.length) {
                        alert('Some items could not be restocked: ' + errors.join(', '));
                    }
                });
            });
        });
        
        function exportConsumables() {
            window.open('../../api/export/inventory.php?lab_type=medical&format=csv', '_blank');
        }
        
        // Form validation
        document.getElementById('consumableForm')?.addEventListener('submit', function(e) {
            const name = document.getElementById('name').value;
            const quantity = document.getElementById('quantity').value;
            const minQuantity = document.getElementById('min_quantity').value;
            
            if (!name || !quantity || !minQuantity) {
                e.preventDefault();
                alert('Please fill in all required fields');
                return false;
            }
            
            if (parseInt(quantity) < 0) {
                e.preventDefault();
                alert('Quantity cannot be negative');
                return false;
            }
            
            if (parseInt(minQuantity) <= 0) {
                e.preventDefault();
                alert('Minimum quantity must be greater than 0');
                return false;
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

function getConsumableDetails($id) {
    global $db;
    
    try {
        $sql = "SELECT * FROM consumables WHERE id = ? AND lab_type = 'medical'";
        $result = $db->query($sql, [$id]);
        return $result->fetch_assoc();
    } catch (Exception $e) {
        return null;
    }
}

function getConsumablesList($filter = '') {
    global $db;
    
    try {
        $sql = "SELECT * FROM consumables WHERE lab_type = 'medical'";
        
        switch ($filter) {
            case 'low_stock':
                $sql .= " AND quantity < min_quantity";
                break;
            case 'expiring':
                $sql .= " AND expiry_date IS NOT NULL AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
                break;
        }
        
        $sql .= " ORDER BY 
                 CASE WHEN quantity < min_quantity THEN 1 ELSE 2 END,
                 expiry_date ASC,
                 name ASC";
        
        $result = $db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getConsumableCategories() {
    global $db;
    
    try {
        $sql = "SELECT DISTINCT category FROM consumables WHERE lab_type = 'medical' ORDER BY category";
        $result = $db->query($sql);
        $categories = [];
        
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row['category'];
        }
        
        return $categories;
    } catch (Exception $e) {
        return [];
    }
}

function getUsageHistory($consumableId) {
    global $db;
    
    try {
        $sql = "SELECT cu.*, u.full_name as user_name 
                FROM consumable_usage cu
                LEFT JOIN users u ON cu.user_id = u.id
                WHERE cu.consumable_id = ?
                ORDER BY cu.used_at DESC
                LIMIT 10";
        
        $result = $db->query($sql, [$consumableId]);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getLowStockItems() {
    global $db;
    
    try {
        $sql = "SELECT * FROM consumables 
                WHERE lab_type = 'medical' AND quantity < min_quantity
                ORDER BY (min_quantity - quantity) DESC";
        
        $result = $db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getExpiringItems() {
    global $db;
    
    try {
        $sql = "SELECT * FROM consumables 
                WHERE lab_type = 'medical' 
                AND expiry_date IS NOT NULL 
                AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                ORDER BY expiry_date ASC";
        
        $result = $db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getConsumableStats() {
    global $db;
    
    $stats = [
        'total_items' => 0,
        'low_stock' => 0,
        'expiring_soon' => 0,
        'total_value' => 0
    ];
    
    try {
        // Total items
        $sql = "SELECT COUNT(*) as count FROM consumables WHERE lab_type = 'medical'";
        $result = $db->query($sql);
        $stats['total_items'] = $result->fetch_assoc()['count'];
        
        // Low stock items
        $sql = "SELECT COUNT(*) as count FROM consumables 
                WHERE lab_type = 'medical' AND quantity < min_quantity";
        $result = $db->query($sql);
        $stats['low_stock'] = $result->fetch_assoc()['count'];
        
        // Expiring soon (within 30 days)
        $sql = "SELECT COUNT(*) as count FROM consumables 
                WHERE lab_type = 'medical' 
                AND expiry_date IS NOT NULL 
                AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        $result = $db->query($sql);
        $stats['expiring_soon'] = $result->fetch_assoc()['count'];
        
        // Total inventory value
        $sql = "SELECT SUM(quantity * unit_cost) as total_value 
                FROM consumables 
                WHERE lab_type = 'medical' AND unit_cost IS NOT NULL";
        $result = $db->query($sql);
        $stats['total_value'] = $result->fetch_assoc()['total_value'] ?? 0;
        
    } catch (Exception $e) {
        // Use default stats
    }
    
    return $stats;
}

function handleConsumableForm($user) {
    global $db;
    
    $action = $_POST['action'];
    $id = $_POST['id'] ?? null;
    
    try {
        if ($action === 'add') {
            // Add new consumable
            $sql = "INSERT INTO consumables 
                   (name, lab_type, category, quantity, unit, min_quantity,
                    supplier, lot_number, expiry_date, storage_conditions, unit_cost) 
                   VALUES (?, 'medical', ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $db->query($sql, [
                $_POST['name'],
                $_POST['category'],
                $_POST['quantity'],
                $_POST['unit'],
                $_POST['min_quantity'],
                $_POST['supplier'] ?? null,
                $_POST['lot_number'] ?? null,
                $_POST['expiry_date'] ?? null,
                $_POST['storage_conditions'] ?? null,
                $_POST['unit_cost'] ?? null
            ]);
            
            $message = "Consumable added successfully";
            
        } elseif ($action === 'edit' && $id) {
            // Update existing consumable
            $sql = "UPDATE consumables SET 
                   name = ?, category = ?, quantity = ?, unit = ?, min_quantity = ?,
                   supplier = ?, lot_number = ?, expiry_date = ?, 
                   storage_conditions = ?, unit_cost = ?, updated_at = NOW() 
                   WHERE id = ? AND lab_type = 'medical'";
            
            $db->query($sql, [
                $_POST['name'],
                $_POST['category'],
                $_POST['quantity'],
                $_POST['unit'],
                $_POST['min_quantity'],
                $_POST['supplier'] ?? null,
                $_POST['lot_number'] ?? null,
                $_POST['expiry_date'] ?? null,
                $_POST['storage_conditions'] ?? null,
                $_POST['unit_cost'] ?? null,
                $id
            ]);
            
            $message = "Consumable updated successfully";
        }
        
        // Redirect to consumables list
        header("Location: consumables.php?success=" . urlencode($message));
        exit();
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
        header("Location: consumables.php?error=" . urlencode($error));
        exit();
    }
}
?>