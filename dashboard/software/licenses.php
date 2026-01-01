<?php
require_once '../../includes/auth.php';
requirePermission('software_manager', 'software');
require_once '../../includes/functions.php';

$user = $auth->getCurrentUser();
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handleLicenseForm($user);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Software Licenses - <?php echo APP_NAME; ?></title>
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
                <h1>Software License Management</h1>
                <p class="subtitle">Manage software licenses and subscriptions</p>
            </div>
            <div class="header-right">
                <div class="header-actions">
                    <a href="?action=add" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add License
                    </a>
                    <button class="btn btn-warning" onclick="showRenewalReport()">
                        <i class="fas fa-file-contract"></i> Renewal Report
                    </button>
                    <button class="btn btn-outline" onclick="exportLicenses()">
                        <i class="fas fa-download"></i> Export
                    </button>
                </div>
            </div>
        </header>
        
        <!-- Alerts -->
        <?php
        $expiringSoon = getExpiringLicenses();
        $lowSeats = getLowSeatLicenses();
        
        if (!empty($expiringSoon) || !empty($lowSeats)): ?>
        <div class="alerts-section">
            <?php if (!empty($expiringSoon)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>License Expiry Alert</strong>
                    <p><?php echo count($expiringSoon); ?> licenses expiring within 30 days</p>
                </div>
                <a href="?filter=expiring" class="alert-action">View</a>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($lowSeats)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-users"></i>
                <div>
                    <strong>Low Seat Availability</strong>
                    <p><?php echo count($lowSeats); ?> licenses have high seat usage</p>
                </div>
                <a href="?filter=low_seats" class="alert-action">View</a>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($action === 'add' || $action === 'edit'): ?>
            <!-- Add/Edit License Form -->
            <div class="form-container">
                <div class="form-card">
                    <h2><?php echo $action === 'add' ? 'Add New License' : 'Edit License'; ?></h2>
                    <form method="POST" action="" class="dashboard-form" id="licenseForm">
                        <input type="hidden" name="action" value="<?php echo $action; ?>">
                        <?php if ($id): ?>
                        <input type="hidden" name="id" value="<?php echo $id; ?>">
                        <?php endif; ?>
                        <input type="hidden" name="lab_type" value="software">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="software_name">Software Name *</label>
                                <input type="text" id="software_name" name="software_name" required 
                                       class="form-control" value="<?php echo getFormValue('software_name'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="version">Version</label>
                                <input type="text" id="version" name="version" 
                                       class="form-control" value="<?php echo getFormValue('version'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="license_key">License Key *</label>
                                <div class="input-group">
                                    <input type="text" id="license_key" name="license_key" required 
                                           class="form-control" value="<?php echo getFormValue('license_key'); ?>">
                                    <button type="button" class="btn btn-outline" onclick="toggleLicenseKey()">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline" onclick="generateLicenseKey()">
                                        <i class="fas fa-key"></i> Generate
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="seats_available">Total Seats *</label>
                                <input type="number" id="seats_available" name="seats_available" required 
                                       class="form-control" min="1" 
                                       value="<?php echo getFormValue('seats_available') ?: 1; ?>">
                            </div>
                            <div class="form-group">
                                <label for="seats_used">Currently Used Seats</label>
                                <input type="number" id="seats_used" name="seats_used" 
                                       class="form-control" min="0" 
                                       value="<?php echo getFormValue('seats_used') ?: 0; ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="vendor">Vendor/Publisher</label>
                                <input type="text" id="vendor" name="vendor" 
                                       class="form-control" value="<?php echo getFormValue('vendor'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="purchase_date">Purchase Date</label>
                                <input type="date" id="purchase_date" name="purchase_date" 
                                       class="form-control" value="<?php echo getFormValue('purchase_date'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="renewal_date">Renewal Date</label>
                                <input type="date" id="renewal_date" name="renewal_date" 
                                       class="form-control" value="<?php echo getFormValue('renewal_date'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cost">License Cost ($)</label>
                                <input type="number" step="0.01" id="cost" name="cost" 
                                       class="form-control" value="<?php echo getFormValue('cost'); ?>">
                            </div>
                            <div class="form-group">
                                <label class="checkbox">
                                    <input type="checkbox" name="is_subscription" value="1"
                                           <?php echo getFormValue('is_subscription') ? 'checked' : ''; ?>>
                                    <span>Subscription-based License</span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save License
                            </button>
                            <a href="licenses.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
            
        <?php elseif ($action === 'view' && $id): ?>
            <!-- View License Details -->
            <?php
            $license = getLicenseDetails($id);
            if (!$license) {
                echo '<div class="alert alert-danger">License not found</div>';
                exit;
            }
            ?>
            <div class="license-details">
                <div class="detail-header">
                    <div class="detail-title">
                        <h2><?php echo $license['software_name']; ?></h2>
                        <p class="version">Version: <?php echo $license['version'] ?? 'N/A'; ?></p>
                    </div>
                    <div class="detail-actions">
                        <a href="?action=edit&id=<?php echo $id; ?>" class="btn btn-outline">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <button class="btn btn-primary" onclick="allocateSeat(<?php echo $id; ?>)">
                            <i class="fas fa-user-plus"></i> Allocate Seat
                        </button>
                        <a href="licenses.php" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                    </div>
                </div>
                
                <div class="detail-grid">
                    <div class="detail-card">
                        <h3>License Information</h3>
                        <div class="detail-item">
                            <span class="detail-label">License Key:</span>
                            <span class="detail-value">
                                <code id="licenseKeyDisplay"><?php echo maskLicenseKey($license['license_key']); ?></code>
                                <button class="btn btn-sm btn-outline" onclick="toggleLicenseDisplay()">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Vendor:</span>
                            <span class="detail-value"><?php echo $license['vendor'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Subscription:</span>
                            <span class="detail-value">
                                <?php echo $license['is_subscription'] ? '<span class="badge badge-info">Yes</span>' : '<span class="badge badge-secondary">No</span>'; ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="detail-card">
                        <h3>Seat Management</h3>
                        <div class="seat-progress">
                            <div class="progress">
                                <div class="progress-bar" role="progressbar" 
                                     style="width: <?php echo ($license['seats_used'] / $license['seats_available']) * 100; ?>%"
                                     aria-valuenow="<?php echo $license['seats_used']; ?>" 
                                     aria-valuemin="0" 
                                     aria-valuemax="<?php echo $license['seats_available']; ?>">
                                </div>
                            </div>
                            <div class="seat-stats">
                                <span><?php echo $license['seats_used']; ?> / <?php echo $license['seats_available']; ?> seats used</span>
                                <span><?php echo $license['seats_available'] - $license['seats_used']; ?> seats available</span>
                            </div>
                        </div>
                        <?php if ($license['seats_used'] / $license['seats_available'] >= 0.9): ?>
                        <div class="alert alert-danger mt-2">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Warning:</strong> High seat usage!
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="detail-card">
                        <h3>Financial Information</h3>
                        <div class="detail-item">
                            <span class="detail-label">Purchase Date:</span>
                            <span class="detail-value"><?php echo formatDate($license['purchase_date']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Renewal Date:</span>
                            <span class="detail-value">
                                <?php echo formatDate($license['renewal_date']); ?>
                                <?php
                                if ($license['renewal_date']) {
                                    $today = new DateTime();
                                    $renewal = new DateTime($license['renewal_date']);
                                    $days = $renewal->diff($today)->days;
                                    
                                    if ($renewal < $today) {
                                        echo '<br><span class="badge badge-danger">Expired ' . $days . ' days ago</span>';
                                    } elseif ($days <= 30) {
                                        echo '<br><span class="badge badge-warning">Renews in ' . $days . ' days</span>';
                                    }
                                }
                                ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Cost:</span>
                            <span class="detail-value">$<?php echo number_format($license['cost'], 2); ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Allocation History -->
                <div class="detail-card">
                    <h3>Allocation History</h3>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $allocations = getAllocationHistory($id);
                                foreach ($allocations as $allocation):
                                ?>
                                <tr>
                                    <td><?php echo formatDate($allocation['created_at'], 'M d, Y H:i'); ?></td>
                                    <td><?php echo $allocation['user_name'] ?? 'System'; ?></td>
                                    <td>
                                        <?php if ($allocation['action'] === 'allocate'): ?>
                                        <span class="badge badge-success">Allocated</span>
                                        <?php else: ?>
                                        <span class="badge badge-danger">Released</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $allocation['notes'] ?? 'N/A'; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
        <?php else: ?>
            <!-- Licenses List -->
            <div class="table-container">
                <div class="table-header">
                    <h2>Software Licenses</h2>
                    <div class="table-filters">
                        <input type="text" id="searchInput" placeholder="Search licenses..." class="form-control">
                        <select id="statusFilter" class="form-control">
                            <option value="">All Status</option>
                            <option value="expiring">Expiring Soon</option>
                            <option value="low_seats">Low Seats</option>
                            <option value="subscription">Subscriptions</option>
                        </select>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table id="licensesTable" class="data-table">
                        <thead>
                            <tr>
                                <th>Software</th>
                                <th>Version</th>
                                <th>Seats</th>
                                <th>Vendor</th>
                                <th>Renewal Date</th>
                                <th>Cost</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $filter = $_GET['filter'] ?? '';
                            $licenses = getLicensesList($filter);
                            foreach ($licenses as $license):
                                $usagePercent = ($license['seats_used'] / $license['seats_available']) * 100;
                                $statusClass = '';
                                $statusText = '';
                                
                                if ($usagePercent >= 90) {
                                    $statusClass = 'danger';
                                    $statusText = 'High Usage';
                                } elseif ($usagePercent >= 75) {
                                    $statusClass = 'warning';
                                    $statusText = 'Moderate';
                                } else {
                                    $statusClass = 'success';
                                    $statusText = 'Good';
                                }
                                
                                $renewalStatus = '';
                                if ($license['renewal_date']) {
                                    $today = new DateTime();
                                    $renewal = new DateTime($license['renewal_date']);
                                    $days = $renewal->diff($today)->days;
                                    
                                    if ($renewal < $today) {
                                        $renewalStatus = '<span class="badge badge-danger">Expired</span>';
                                    } elseif ($days <= 7) {
                                        $renewalStatus = '<span class="badge badge-danger">Soon</span>';
                                    } elseif ($days <= 30) {
                                        $renewalStatus = '<span class="badge badge-warning">Upcoming</span>';
                                    }
                                }
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo $license['software_name']; ?></strong>
                                    <?php if ($license['is_subscription']): ?>
                                    <br><small class="text-muted"><i class="fas fa-sync"></i> Subscription</small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $license['version'] ?? 'N/A'; ?></td>
                                <td>
                                    <div class="seat-info">
                                        <div class="progress sm">
                                            <div class="progress-bar bg-<?php echo $statusClass; ?>" 
                                                 style="width: <?php echo $usagePercent; ?>%"></div>
                                        </div>
                                        <small><?php echo $license['seats_used']; ?>/<?php echo $license['seats_available']; ?></small>
                                    </div>
                                </td>
                                <td><?php echo $license['vendor'] ?? 'N/A'; ?></td>
                                <td>
                                    <?php echo formatDate($license['renewal_date'], 'M d, Y'); ?>
                                    <?php echo $renewalStatus; ?>
                                </td>
                                <td>$<?php echo number_format($license['cost'], 2); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $statusClass; ?>">
                                        <?php echo $statusText; ?>
                                    </span>
                                </td>
                                <td class="actions">
                                    <a href="?action=view&id=<?php echo $license['id']; ?>" class="btn btn-sm btn-outline" 
                                       title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="?action=edit&id=<?php echo $license['id']; ?>" class="btn btn-sm btn-outline" 
                                       title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button class="btn btn-sm btn-outline btn-allocate" 
                                            data-id="<?php echo $license['id']; ?>" 
                                            data-name="<?php echo $license['software_name']; ?>"
                                            data-available="<?php echo $license['seats_available'] - $license['seats_used']; ?>"
                                            title="Allocate Seat">
                                        <i class="fas fa-user-plus"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline btn-release" 
                                            data-id="<?php echo $license['id']; ?>" 
                                            data-name="<?php echo $license['software_name']; ?>"
                                            data-used="<?php echo $license['seats_used']; ?>"
                                            title="Release Seat">
                                        <i class="fas fa-user-minus"></i>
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
                $stats = getLicenseStats();
                ?>
                <div class="stat-card">
                    <div class="stat-icon software">
                        <i class="fas fa-key"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total']; ?></h3>
                        <p>Total Licenses</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['expiring_soon']; ?></h3>
                        <p>Expiring Soon</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon danger">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['high_usage']; ?></h3>
                        <p>High Usage (>90%)</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-info">
                        <h3>$<?php echo number_format($stats['total_cost'], 2); ?></h3>
                        <p>Total License Cost</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Modals -->
    <div id="allocateModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3>Allocate License Seat</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="allocateForm">
                    <input type="hidden" id="allocateLicenseId">
                    <div class="form-group">
                        <label>Software:</label>
                        <input type="text" id="allocateSoftwareName" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label>Available Seats:</label>
                        <input type="text" id="allocateAvailableSeats" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label for="allocateUser">User *</label>
                        <select id="allocateUser" class="form-control" required>
                            <option value="">Select User</option>
                            <?php
                            $users = getActiveUsers();
                            foreach ($users as $user) {
                                echo "<option value=\"{$user['id']}\">{$user['full_name']} ({$user['username']})</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="allocateNotes">Notes</label>
                        <textarea id="allocateNotes" class="form-control" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline modal-cancel">Cancel</button>
                <button class="btn btn-primary" id="confirmAllocate">Allocate</button>
            </div>
        </div>
    </div>
    
    <div id="releaseModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3>Release License Seat</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="releaseForm">
                    <input type="hidden" id="releaseLicenseId">
                    <div class="form-group">
                        <label>Software:</label>
                        <input type="text" id="releaseSoftwareName" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label>Currently Used Seats:</label>
                        <input type="text" id="releaseUsedSeats" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label for="releaseUser">User *</label>
                        <select id="releaseUser" class="form-control" required>
                            <option value="">Select User</option>
                            <?php
                            $users = getActiveUsers();
                            foreach ($users as $user) {
                                echo "<option value=\"{$user['id']}\">{$user['full_name']} ({$user['username']})</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="releaseNotes">Notes</label>
                        <textarea id="releaseNotes" class="form-control" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline modal-cancel">Cancel</button>
                <button class="btn btn-danger" id="confirmRelease">Release</button>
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
            const table = $('#licensesTable').DataTable({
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
                if (value === 'expiring') {
                    table.column(4).search('.*(Expired|Soon|Upcoming).*', true, false).draw();
                } else if (value === 'low_seats') {
                    table.column(6).search('High Usage|Moderate', true, false).draw();
                } else {
                    table.columns().search('').draw();
                }
            });
            
            // Allocate button handling
            $('.btn-allocate').on('click', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');
                const available = $(this).data('available');
                
                if (available <= 0) {
                    alert('No seats available for allocation');
                    return;
                }
                
                $('#allocateLicenseId').val(id);
                $('#allocateSoftwareName').val(name);
                $('#allocateAvailableSeats').val(available);
                
                $('#allocateModal').addClass('show');
            });
            
            // Release button handling
            $('.btn-release').on('click', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');
                const used = $(this).data('used');
                
                if (used <= 0) {
                    alert('No seats currently in use');
                    return;
                }
                
                $('#releaseLicenseId').val(id);
                $('#releaseSoftwareName').val(name);
                $('#releaseUsedSeats').val(used);
                
                $('#releaseModal').addClass('show');
            });
        });
        
        // Confirm allocate
        $('#confirmAllocate').on('click', function() {
            const licenseId = $('#allocateLicenseId').val();
            const userId = $('#allocateUser').val();
            const notes = $('#allocateNotes').val();
            
            if (!userId) {
                alert('Please select a user');
                return;
            }
            
            fetch('../../api/inventory.php?type=licenses', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    id: licenseId,
                    action: 'allocate',
                    user_id: userId,
                    notes: notes
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Seat allocated successfully');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Network error occurred');
            });
        });
        
        // Confirm release
        $('#confirmRelease').on('click', function() {
            const licenseId = $('#releaseLicenseId').val();
            const userId = $('#releaseUser').val();
            const notes = $('#releaseNotes').val();
            
            if (!userId) {
                alert('Please select a user');
                return;
            }
            
            fetch('../../api/inventory.php?type=licenses', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    id: licenseId,
                    action: 'release',
                    user_id: userId,
                    notes: notes
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Seat released successfully');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Network error occurred');
            });
        });
        
        function toggleLicenseKey() {
            const input = document.getElementById('license_key');
            input.type = input.type === 'password' ? 'text' : 'password';
        }
        
        function toggleLicenseDisplay() {
            const display = document.getElementById('licenseKeyDisplay');
            const licenseKey = '<?php echo $license['license_key'] ?? ''; ?>';
            
            if (display.textContent.includes('*')) {
                display.textContent = licenseKey;
            } else {
                display.textContent = maskLicenseKey(licenseKey);
            }
        }
        
        function maskLicenseKey(key) {
            if (key.length <= 8) return '********';
            return key.substring(0, 4) + '****' + key.substring(key.length - 4);
        }
        
        function generateLicenseKey() {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
            let key = '';
            for (let i = 0; i < 20; i++) {
                if (i > 0 && i % 4 === 0) key += '-';
                key += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            document.getElementById('license_key').value = key;
        }
        
        function allocateSeat(licenseId) {
            const btn = $(`.btn-allocate[data-id="${licenseId}"]`);
            if (btn.length) {
                btn.click();
            }
        }
        
        function showRenewalReport() {
            window.open('../../api/reports/licenses.php?type=renewal', '_blank');
        }
        
        function exportLicenses() {
            window.open('../../api/export/licenses.php?format=csv', '_blank');
        }
        
        // Form validation
        document.getElementById('licenseForm')?.addEventListener('submit', function(e) {
            const softwareName = document.getElementById('software_name').value;
            const licenseKey = document.getElementById('license_key').value;
            const seatsAvailable = document.getElementById('seats_available').value;
            const seatsUsed = document.getElementById('seats_used').value;
            
            if (!softwareName || !licenseKey || !seatsAvailable) {
                e.preventDefault();
                alert('Please fill in all required fields');
                return false;
            }
            
            if (parseInt(seatsUsed) > parseInt(seatsAvailable)) {
                e.preventDefault();
                alert('Used seats cannot exceed available seats');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>

<?php
// Helper functions for licenses
function getFormValue($field) {
    return $_POST[$field] ?? '';
}

function maskLicenseKey($key) {
    if (strlen($key) <= 8) return '********';
    return substr($key, 0, 4) . '****' . substr($key, -4);
}

function getLicenseDetails($id) {
    global $db;
    
    try {
        $sql = "SELECT * FROM software_licenses WHERE id = ? AND lab_type = 'software'";
        $result = $db->query($sql, [$id]);
        return $result->fetch_assoc();
    } catch (Exception $e) {
        return null;
    }
}

function getLicensesList($filter = '') {
    global $db;
    
    try {
        $sql = "SELECT * FROM software_licenses WHERE lab_type = 'software'";
        
        switch ($filter) {
            case 'expiring':
                $sql .= " AND renewal_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
                break;
            case 'low_seats':
                $sql .= " AND seats_used >= seats_available * 0.75";
                break;
            case 'subscription':
                $sql .= " AND is_subscription = 1";
                break;
        }
        
        $sql .= " ORDER BY renewal_date ASC, software_name ASC";
        
        $result = $db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getExpiringLicenses() {
    global $db;
    
    try {
        $sql = "SELECT * FROM software_licenses 
                WHERE lab_type = 'software' 
                AND renewal_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                AND renewal_date > CURDATE()
                ORDER BY renewal_date ASC
                LIMIT 5";
        
        $result = $db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getLowSeatLicenses() {
    global $db;
    
    try {
        $sql = "SELECT * FROM software_licenses 
                WHERE lab_type = 'software' 
                AND seats_used >= seats_available * 0.9
                ORDER BY (seats_used / seats_available) DESC
                LIMIT 5";
        
        $result = $db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getAllocationHistory($licenseId) {
    global $db;
    
    try {
        $sql = "SELECT al.*, u.full_name as user_name 
                FROM allocation_logs al
                LEFT JOIN users u ON al.user_id = u.id
                WHERE al.license_id = ?
                ORDER BY al.created_at DESC
                LIMIT 10";
        
        $result = $db->query($sql, [$licenseId]);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getActiveUsers() {
    global $db;
    
    try {
        $sql = "SELECT id, username, full_name FROM users 
                WHERE is_active = 1 
                AND role IN ('student', 'researcher', 'technician')
                ORDER BY full_name";
        
        $result = $db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getLicenseStats() {
    global $db;
    
    $stats = [
        'total' => 0,
        'expiring_soon' => 0,
        'high_usage' => 0,
        'total_cost' => 0
    ];
    
    try {
        // Total licenses
        $sql = "SELECT COUNT(*) as count FROM software_licenses WHERE lab_type = 'software'";
        $result = $db->query($sql);
        $stats['total'] = $result->fetch_assoc()['count'];
        
        // Expiring soon (within 30 days)
        $sql = "SELECT COUNT(*) as count FROM software_licenses 
                WHERE lab_type = 'software' 
                AND renewal_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                AND renewal_date > CURDATE()";
        $result = $db->query($sql);
        $stats['expiring_soon'] = $result->fetch_assoc()['count'];
        
        // High usage (>90%)
        $sql = "SELECT COUNT(*) as count FROM software_licenses 
                WHERE lab_type = 'software' 
                AND seats_used >= seats_available * 0.9";
        $result = $db->query($sql);
        $stats['high_usage'] = $result->fetch_assoc()['count'];
        
        // Total cost
        $sql = "SELECT SUM(cost) as total_cost FROM software_licenses 
                WHERE lab_type = 'software' AND cost IS NOT NULL";
        $result = $db->query($sql);
        $stats['total_cost'] = $result->fetch_assoc()['total_cost'] ?? 0;
        
    } catch (Exception $e) {
        // Use default stats
    }
    
    return $stats;
}

function handleLicenseForm($user) {
    global $db;
    
    $action = $_POST['action'];
    $id = $_POST['id'] ?? null;
    
    try {
        if ($action === 'add') {
            // Add new license
            $sql = "INSERT INTO software_licenses 
                   (software_name, lab_type, license_key, version, seats_available,
                    seats_used, vendor, purchase_date, renewal_date, cost, is_subscription) 
                   VALUES (?, 'software', ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $db->query($sql, [
                $_POST['software_name'],
                $_POST['license_key'],
                $_POST['version'] ?? null,
                $_POST['seats_available'],
                $_POST['seats_used'] ?? 0,
                $_POST['vendor'] ?? null,
                $_POST['purchase_date'] ?? null,
                $_POST['renewal_date'] ?? null,
                $_POST['cost'] ?? null,
                isset($_POST['is_subscription']) ? 1 : 0
            ]);
            
            $message = "License added successfully";
            
        } elseif ($action === 'edit' && $id) {
            // Update existing license
            $sql = "UPDATE software_licenses SET 
                   software_name = ?, license_key = ?, version = ?, seats_available = ?,
                   seats_used = ?, vendor = ?, purchase_date = ?, renewal_date = ?, 
                   cost = ?, is_subscription = ?, updated_at = NOW() 
                   WHERE id = ? AND lab_type = 'software'";
            
            $db->query($sql, [
                $_POST['software_name'],
                $_POST['license_key'],
                $_POST['version'] ?? null,
                $_POST['seats_available'],
                $_POST['seats_used'] ?? 0,
                $_POST['vendor'] ?? null,
                $_POST['purchase_date'] ?? null,
                $_POST['renewal_date'] ?? null,
                $_POST['cost'] ?? null,
                isset($_POST['is_subscription']) ? 1 : 0,
                $id
            ]);
            
            $message = "License updated successfully";
        }
        
        // Redirect to licenses list
        header("Location: licenses.php?success=" . urlencode($message));
        exit();
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
        header("Location: licenses.php?error=" . urlencode($error));
        exit();
    }
}
?>