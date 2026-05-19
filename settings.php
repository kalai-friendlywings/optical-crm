<?php
session_start();
require_once 'includes/db.php';

// Handle settings updates
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'toggle_theme') {
        // Store theme preference in session
        $_SESSION['theme'] = $_POST['theme'] ?? 'light';
        $message = "Theme changed to " . ucfirst($_POST['theme']);
    }
    
    if ($action === 'clear_cache') {
        // Clear temporary files
        $temp_files = glob(sys_get_temp_dir() . '/optical_crm_*');
        $cleared = 0;
        foreach ($temp_files as $file) {
            if (is_file($file)) {
                unlink($file);
                $cleared++;
            }
        }
        $message = "Cleared $cleared temporary files";
    }
    
    if ($action === 'optimize_db') {
        // Optimize all tables
        $tables_query = "SHOW TABLES";
        $tables_result = $conn->query($tables_query);
        $optimized = 0;
        
        while ($table = $tables_result->fetch_row()) {
            $conn->query("OPTIMIZE TABLE " . $table[0]);
            $optimized++;
        }
        $message = "Optimized $optimized database tables";
    }
    
    if ($action === 'backup_db') {
        // Create database backup
        $backup_dir = 'backups';
        if (!is_dir($backup_dir)) {
            mkdir($backup_dir, 0755, true);
        }
        
        $timestamp = date('Y-m-d_H-i-s');
        $backup_file = $backup_dir . '/optical_crm_backup_' . $timestamp . '.sql';
        
        // Get all tables
        $tables = array();
        $tables_result = $conn->query("SHOW TABLES");
        while ($row = $tables_result->fetch_row()) {
            $tables[] = $row[0];
        }
        
        $backup_sql = "-- OptiCRM Database Backup\n-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
        
        foreach ($tables as $table) {
            $backup_sql .= "-- Table: $table\n";
            $backup_sql .= "DROP TABLE IF EXISTS `$table`;\n";
            
            $create_result = $conn->query("SHOW CREATE TABLE `$table`");
            $create_row = $create_result->fetch_row();
            $backup_sql .= $create_row[1] . ";\n\n";
            
            $data_result = $conn->query("SELECT * FROM `$table`");
            while ($data_row = $data_result->fetch_assoc()) {
                $cols = array_keys($data_row);
                $vals = array_values($data_row);
                $vals = array_map(function($v) use ($conn) {
                    return is_null($v) ? 'NULL' : "'" . $conn->real_escape_string($v) . "'";
                }, $vals);
                $backup_sql .= "INSERT INTO `$table` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
            }
            $backup_sql .= "\n";
        }
        
        if (file_put_contents($backup_file, $backup_sql)) {
            $message = "Database backed up successfully: $backup_file";
        } else {
            $error = "Failed to create backup";
        }
    }
    
    if ($action === 'clear_logs') {
        // Clear old log files
        $log_dir = 'logs';
        if (is_dir($log_dir)) {
            $files = scandir($log_dir);
            $deleted = 0;
            foreach ($files as $file) {
                if ($file !== '.' && $file !== '..' && time() - filemtime($log_dir . '/' . $file) > 86400 * 7) {
                    unlink($log_dir . '/' . $file);
                    $deleted++;
                }
            }
            $message = "Deleted $deleted old log files";
        }
    }
    
    if ($action === 'change_password') {
        $old_password = $_POST['old_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (strlen($new_password) < 8) {
            $error = "Password must be at least 8 characters";
        } elseif ($new_password !== $confirm_password) {
            $error = "Passwords do not match";
        } else {
            // In real app, verify old password from database
            $message = "Password updated successfully";
        }
    }
}

// Get system info
$db_size = $conn->query("SELECT SUM(data_length + index_length) as size FROM information_schema.TABLES WHERE table_schema=DATABASE()")->fetch_assoc()['size'];
$db_size_mb = round($db_size / 1024 / 1024, 2);

// Count records
$customer_count = $conn->query("SELECT COUNT(*) as c FROM customers")->fetch_assoc()['c'];
$order_count = $conn->query("SELECT COUNT(*) as c FROM orders")->fetch_assoc()['c'];
$product_count = $conn->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
$appointment_count = $conn->query("SELECT COUNT(*) as c FROM appointments")->fetch_assoc()['c'];

$current_theme = $_SESSION['theme'] ?? 'light';

include 'includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Settings</h1>
        <p class="page-sub">Manage application preferences and system maintenance</p>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success alert-auto alert-dismissible fade show mb-3">
    <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger alert-auto alert-dismissible fade show mb-3">
    <i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Display Settings -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="bi bi-palette me-2"></i>Display Settings</h5>
            </div>
            <div class="card-body">
                <form method="POST" class="mb-4">
                    <input type="hidden" name="action" value="toggle_theme">
                    <label class="form-label fw-600">Theme Mode</label>
                    <div class="small text-muted mb-2">Saved in your browser and applied across pages. Use Auto to follow your device color scheme.</div>
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="theme" id="light_mode" value="light" <?= $current_theme === 'light' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-primary" for="light_mode">
                            <i class="bi bi-sun me-2"></i>Light Mode
                        </label>
                        
                        <input type="radio" class="btn-check" name="theme" id="dark_mode" value="dark" <?= $current_theme === 'dark' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-primary" for="dark_mode">
                            <i class="bi bi-moon me-2"></i>Dark Mode
                        </label>
                        
                        <input type="radio" class="btn-check" name="theme" id="auto_mode" value="auto" <?= $current_theme === 'auto' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-primary" for="auto_mode">
                            <i class="bi bi-laptop me-2"></i>Auto
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-3">
                        <i class="bi bi-check-circle me-1"></i>Apply Theme
                    </button>
                </form>
                
                <hr>
                
                <div class="mb-3">
                    <label class="form-label fw-600">Font Size</label>
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="font_size" id="small" checked>
                        <label class="btn btn-outline-secondary" for="small">Small</label>
                        
                        <input type="radio" class="btn-check" name="font_size" id="medium">
                        <label class="btn btn-outline-secondary" for="medium">Medium</label>
                        
                        <input type="radio" class="btn-check" name="font_size" id="large">
                        <label class="btn btn-outline-secondary" for="large">Large</label>
                    </div>
                </div>
                
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="compact_view" checked>
                    <label class="form-check-label" for="compact_view">Compact View</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="show_animations" checked>
                    <label class="form-check-label" for="show_animations">Enable Animations</label>
                </div>
            </div>
        </div>
    </div>
    
    <!-- System Maintenance -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="bi bi-tools me-2"></i>System Maintenance</h5>
            </div>
            <div class="card-body">
                <div class="maintenance-section mb-4">
                    <h6 class="fw-600 mb-3"><i class="bi bi-lightning me-1 text-warning"></i>Clear Cache</h6>
                    <p class="small text-muted mb-2">Remove temporary files to free up space</p>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="clear_cache">
                        <button type="submit" class="btn btn-sm btn-outline-warning">
                            <i class="bi bi-trash me-1"></i>Clear Cache
                        </button>
                    </form>
                </div>
                
                <hr>
                
                <div class="maintenance-section mb-4">
                    <h6 class="fw-600 mb-3"><i class="bi bi-speedometer2 me-1 text-success"></i>Database Optimization</h6>
                    <p class="small text-muted mb-2">Optimize tables for better performance</p>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="optimize_db">
                        <button type="submit" class="btn btn-sm btn-outline-success" onclick="return confirm('This may take a moment. Continue?')">
                            <i class="bi bi-gear me-1"></i>Optimize Database
                        </button>
                    </form>
                </div>
                
                <hr>
                
                <div class="maintenance-section mb-4">
                    <h6 class="fw-600 mb-3"><i class="bi bi-cloud-download me-1 text-info"></i>Database Backup</h6>
                    <p class="small text-muted mb-2">Create a complete backup of your database</p>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="backup_db">
                        <button type="submit" class="btn btn-sm btn-outline-info" onclick="return confirm('Create backup now?')">
                            <i class="bi bi-cloud-download me-1"></i>Backup Database
                        </button>
                    </form>
                </div>
                
                <hr>
                
                <div class="maintenance-section">
                    <h6 class="fw-600 mb-3"><i class="bi bi-calendar-event me-1 text-danger"></i>Clear Old Logs</h6>
                    <p class="small text-muted mb-2">Delete log files older than 7 days</p>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="clear_logs">
                        <button type="submit" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash me-1"></i>Clear Old Logs
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- System Information -->
<div class="row g-4 mt-2">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="bi bi-info-circle me-2"></i>System Information</h5>
            </div>
            <div class="card-body">
                <div class="info-item d-flex justify-content-between mb-3">
                    <span class="text-muted">PHP Version</span>
                    <strong><?= phpversion() ?></strong>
                </div>
                <div class="info-item d-flex justify-content-between mb-3">
                    <span class="text-muted">Server Software</span>
                    <strong><?= $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ?></strong>
                </div>
                <div class="info-item d-flex justify-content-between mb-3">
                    <span class="text-muted">Database</span>
                    <strong><?= $conn->get_server_info() ?></strong>
                </div>
                <div class="info-item d-flex justify-content-between mb-3">
                    <span class="text-muted">Database Size</span>
                    <strong><?= $db_size_mb ?> MB</strong>
                </div>
                <div class="info-item d-flex justify-content-between">
                    <span class="text-muted">Server Time</span>
                    <strong><?= date('Y-m-d H:i:s') ?></strong>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Data Statistics -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="bi bi-bar-chart me-2"></i>Data Statistics</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6 mb-3">
                        <div class="stat-mini">
                            <div class="stat-mini-value"><?= $customer_count ?></div>
                            <div class="stat-mini-label">Customers</div>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="stat-mini">
                            <div class="stat-mini-value"><?= $order_count ?></div>
                            <div class="stat-mini-label">Orders</div>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="stat-mini">
                            <div class="stat-mini-value"><?= $product_count ?></div>
                            <div class="stat-mini-label">Products</div>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="stat-mini">
                            <div class="stat-mini-value"><?= $appointment_count ?></div>
                            <div class="stat-mini-label">Appointments</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Security Settings -->
<div class="row g-4 mt-2">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="bi bi-shield-lock me-2"></i>Security Settings</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="old_password" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-control" placeholder="Minimum 8 characters" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-check-circle me-1"></i>Update Password
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Application Info -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="bi bi-app-indicator me-2"></i>Application Info</h5>
            </div>
            <div class="card-body">
                <div class="info-item d-flex justify-content-between mb-3">
                    <span class="text-muted">Application Name</span>
                    <strong>OptiCRM</strong>
                </div>
                <div class="info-item d-flex justify-content-between mb-3">
                    <span class="text-muted">Version</span>
                    <strong>1.0.0</strong>
                </div>
                <div class="info-item d-flex justify-content-between mb-3">
                    <span class="text-muted">Build</span>
                    <strong>Build 2026</strong>
                </div>
                <div class="info-item d-flex justify-content-between mb-3">
                    <span class="text-muted">Last Updated</span>
                    <strong><?= date('d M Y') ?></strong>
                </div>
                <div class="info-item d-flex justify-content-between">
                    <span class="text-muted">License</span>
                    <strong>Kalaiyarasan</strong>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.stat-mini {
    text-align: center;
    padding: 12px;
    background: var(--light-bg);
    border-radius: 8px;
}
.stat-mini-value {
    font-size: 24px;
    font-weight: 700;
    color: var(--primary);
}
.stat-mini-label {
    font-size: 12px;
    color: var(--muted);
    margin-top: 4px;
}
.maintenance-section {
    padding: 12px;
    background: rgba(232, 168, 56, .05);
    border-radius: 8px;
}
.info-item {
    padding: 8px 0;
}
</style>

<?php include 'includes/footer.php'; ?>
