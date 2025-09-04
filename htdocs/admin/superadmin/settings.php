<?php
require_once __DIR__ . '/../../config/config.php';
require_once APP_ROOT . '/includes/auth.php';
require_once APP_ROOT . '/includes/utils.php';

// Check authentication and role
$auth = Auth::getInstance();
if (!$auth->isLoggedIn() || !$auth->requireRole('super_admin')) {
    header('Location: ../index.php');
    exit;
}

// Update last activity
$_SESSION['admin_last_activity'] = time();

// Get database instance
$db = Database::getInstance();

// Handle settings update
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;
    
    foreach ($data as $key => $value) {
        if (strpos($key, 'setting_') === 0) {
            $settingKey = str_replace('setting_', '', $key);
            
            // Check if setting exists
            $existing = $db->fetch("SELECT id FROM settings WHERE key = ?", [$settingKey]);
            
            if ($existing) {
                // Update existing setting
                $db->update('settings', ['value' => $value], 'key = ?', [$settingKey]);
            } else {
                // Insert new setting
                $db->insert('settings', [
                    'key' => $settingKey,
                    'value' => $value,
                    'description' => 'System setting'
                ]);
            }
        }
    }
    
    $message = 'Settings updated successfully';
    $messageType = 'success';
}

// Get current settings
$settings = [];
$settingsData = $db->fetchAll("SELECT key, value FROM settings");
foreach ($settingsData as $setting) {
    $settings[$setting['key']] = $setting['value'];
}

// Default settings
$defaultSettings = [
    'site_name' => 'QR Menu System',
    'site_description' => 'Digital QR Menu System',
    'currency' => 'BDT',
    'currency_symbol' => '৳',
    'tax_rate' => '15',
    'service_charge' => '10',
    'qr_expiry_time' => '24',
    'max_order_items' => '50',
    'enable_notifications' => '1',
    'maintenance_mode' => '0',
    'allow_registration' => '1',
    'email_verification' => '0',
    'session_timeout' => '7200',
    'max_login_attempts' => '5',
    'file_upload_limit' => '5',
    'enable_analytics' => '1',
    'debug_mode' => '0'
];

// Merge with defaults
$settings = array_merge($defaultSettings, $settings);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - QR Menu System</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <i class="fas fa-qrcode"></i>
                    <h1>QR Menu</h1>
                </div>
                <div class="version">v1.0.0</div>
            </div>
            
            <div class="sidebar-user">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                </div>
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                <div class="user-role">Super Administrator</div>
            </div>
            
            <nav class="sidebar-menu">
                <div class="menu-section">
                    <div class="menu-title">Main</div>
                    <a href="dashboard.php" class="menu-item">
                        <i class="fas fa-tachometer-alt"></i>
                        Dashboard
                    </a>
                </div>
                
                <div class="menu-section">
                    <div class="menu-title">Management</div>
                    <a href="users.php" class="menu-item">
                        <i class="fas fa-users"></i>
                        Users
                    </a>
                    <a href="restaurants.php" class="menu-item">
                        <i class="fas fa-store"></i>
                        Restaurants
                    </a>
                    <a href="branches.php" class="menu-item">
                        <i class="fas fa-map-marker-alt"></i>
                        Branches
                    </a>
                </div>
                
                <div class="menu-section">
                    <div class="menu-title">System</div>
                    <a href="modules.php" class="menu-item">
                        <i class="fas fa-puzzle-piece"></i>
                        Modules
                    </a>
                    <a href="settings.php" class="menu-item active">
                        <i class="fas fa-cog"></i>
                        Settings
                    </a>
                    <a href="analytics.php" class="menu-item">
                        <i class="fas fa-chart-line"></i>
                        Analytics
                    </a>
                </div>
                
                <div class="menu-section">
                    <div class="menu-title">Support</div>
                    <a href="#" class="menu-item">
                        <i class="fas fa-question-circle"></i>
                        Help
                    </a>
                    <a href="#" class="menu-item">
                        <i class="fas fa-file-alt"></i>
                        Documentation
                    </a>
                </div>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <header class="header">
                <div class="header-left">
                    <button class="menu-toggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1 class="page-title">System Settings</h1>
                </div>
                
                <div class="header-right">
                    <div class="header-actions">
                        <button class="header-btn notification-btn">
                            <i class="fas fa-bell"></i>
                            <span class="notification-badge">3</span>
                        </button>
                        <button class="header-btn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                    
                    <div class="user-menu">
                        <div class="user-menu-avatar">
                            <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                        </div>
                        <div class="user-menu-info">
                            <div class="user-menu-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                            <div class="user-menu-role">Super Admin</div>
                        </div>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    
                    <div class="user-dropdown">
                        <a href="#" class="dropdown-item">
                            <i class="fas fa-user"></i>
                            Profile
                        </a>
                        <a href="#" class="dropdown-item">
                            <i class="fas fa-cog"></i>
                            Settings
                        </a>
                        <hr>
                        <a href="#" class="dropdown-item logout-btn">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
                        </a>
                    </div>
                </div>
            </header>
            
            <!-- Content -->
            <div class="content">
                <!-- Page Header -->
                <div class="page-header">
                    <div class="page-header-content">
                        <h2>System Settings</h2>
                        <p>Configure system-wide settings and preferences.</p>
                    </div>
                    <div class="page-header-actions">
                        <button class="btn btn-outline" onclick="resetSettings()">
                            <i class="fas fa-undo"></i>
                            Reset to Defaults
                        </button>
                    </div>
                </div>
                
                <!-- Message Alert -->
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Settings Form -->
                <form method="POST" id="settingsForm">
                    <!-- General Settings -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-cog"></i>
                                General Settings
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="settings-grid">
                                <div class="form-group">
                                    <label class="form-label">Site Name</label>
                                    <input type="text" class="form-control" name="setting_site_name" 
                                           value="<?php echo htmlspecialchars($settings['site_name']); ?>" required>
                                    <div class="form-text">The name of your QR Menu system</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Site Description</label>
                                    <input type="text" class="form-control" name="setting_site_description" 
                                           value="<?php echo htmlspecialchars($settings['site_description']); ?>">
                                    <div class="form-text">Brief description of your system</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Currency</label>
                                    <select class="form-select" name="setting_currency">
                                        <option value="BDT" <?php echo $settings['currency'] === 'BDT' ? 'selected' : ''; ?>>BDT (Bangladeshi Taka)</option>
                                        <option value="USD" <?php echo $settings['currency'] === 'USD' ? 'selected' : ''; ?>>USD (US Dollar)</option>
                                        <option value="EUR" <?php echo $settings['currency'] === 'EUR' ? 'selected' : ''; ?>>EUR (Euro)</option>
                                        <option value="GBP" <?php echo $settings['currency'] === 'GBP' ? 'selected' : ''; ?>>GBP (British Pound)</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Currency Symbol</label>
                                    <input type="text" class="form-control" name="setting_currency_symbol" 
                                           value="<?php echo htmlspecialchars($settings['currency_symbol']); ?>" required>
                                    <div class="form-text">Currency symbol to display</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Order Settings -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-shopping-cart"></i>
                                Order Settings
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="settings-grid">
                                <div class="form-group">
                                    <label class="form-label">Tax Rate (%)</label>
                                    <input type="number" class="form-control" name="setting_tax_rate" 
                                           value="<?php echo htmlspecialchars($settings['tax_rate']); ?>" min="0" max="100" step="0.1">
                                    <div class="form-text">Default tax rate for orders</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Service Charge (%)</label>
                                    <input type="number" class="form-control" name="setting_service_charge" 
                                           value="<?php echo htmlspecialchars($settings['service_charge']); ?>" min="0" max="100" step="0.1">
                                    <div class="form-text">Default service charge rate</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">QR Code Expiry (hours)</label>
                                    <input type="number" class="form-control" name="setting_qr_expiry_time" 
                                           value="<?php echo htmlspecialchars($settings['qr_expiry_time']); ?>" min="1" max="168">
                                    <div class="form-text">How long QR codes remain valid</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Max Order Items</label>
                                    <input type="number" class="form-control" name="setting_max_order_items" 
                                           value="<?php echo htmlspecialchars($settings['max_order_items']); ?>" min="1" max="1000">
                                    <div class="form-text">Maximum items per order</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Security Settings -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-shield-alt"></i>
                                Security Settings
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="settings-grid">
                                <div class="form-group">
                                    <label class="form-label">Session Timeout (seconds)</label>
                                    <input type="number" class="form-control" name="setting_session_timeout" 
                                           value="<?php echo htmlspecialchars($settings['session_timeout']); ?>" min="300" max="86400">
                                    <div class="form-text">User session timeout duration</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Max Login Attempts</label>
                                    <input type="number" class="form-control" name="setting_max_login_attempts" 
                                           value="<?php echo htmlspecialchars($settings['max_login_attempts']); ?>" min="1" max="20">
                                    <div class="form-text">Maximum login attempts before lockout</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Email Verification</label>
                                    <select class="form-select" name="setting_email_verification">
                                        <option value="1" <?php echo $settings['email_verification'] === '1' ? 'selected' : ''; ?>>Enabled</option>
                                        <option value="0" <?php echo $settings['email_verification'] === '0' ? 'selected' : ''; ?>>Disabled</option>
                                    </select>
                                    <div class="form-text">Require email verification for new accounts</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Allow Registration</label>
                                    <select class="form-select" name="setting_allow_registration">
                                        <option value="1" <?php echo $settings['allow_registration'] === '1' ? 'selected' : ''; ?>>Enabled</option>
                                        <option value="0" <?php echo $settings['allow_registration'] === '0' ? 'selected' : ''; ?>>Disabled</option>
                                    </select>
                                    <div class="form-text">Allow new user registration</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- System Settings -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-server"></i>
                                System Settings
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="settings-grid">
                                <div class="form-group">
                                    <label class="form-label">File Upload Limit (MB)</label>
                                    <input type="number" class="form-control" name="setting_file_upload_limit" 
                                           value="<?php echo htmlspecialchars($settings['file_upload_limit']); ?>" min="1" max="100">
                                    <div class="form-text">Maximum file upload size</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Enable Notifications</label>
                                    <select class="form-select" name="setting_enable_notifications">
                                        <option value="1" <?php echo $settings['enable_notifications'] === '1' ? 'selected' : ''; ?>>Enabled</option>
                                        <option value="0" <?php echo $settings['enable_notifications'] === '0' ? 'selected' : ''; ?>>Disabled</option>
                                    </select>
                                    <div class="form-text">Enable system notifications</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Enable Analytics</label>
                                    <select class="form-select" name="setting_enable_analytics">
                                        <option value="1" <?php echo $settings['enable_analytics'] === '1' ? 'selected' : ''; ?>>Enabled</option>
                                        <option value="0" <?php echo $settings['enable_analytics'] === '0' ? 'selected' : ''; ?>>Disabled</option>
                                    </select>
                                    <div class="form-text">Enable system analytics tracking</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Debug Mode</label>
                                    <select class="form-select" name="setting_debug_mode">
                                        <option value="1" <?php echo $settings['debug_mode'] === '1' ? 'selected' : ''; ?>>Enabled</option>
                                        <option value="0" <?php echo $settings['debug_mode'] === '0' ? 'selected' : ''; ?>>Disabled</option>
                                    </select>
                                    <div class="form-text">Enable debug mode for development</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Maintenance Mode -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-tools"></i>
                                Maintenance Mode
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label class="form-label">Maintenance Mode</label>
                                <select class="form-select" name="setting_maintenance_mode">
                                    <option value="1" <?php echo $settings['maintenance_mode'] === '1' ? 'selected' : ''; ?>>Enabled</option>
                                    <option value="0" <?php echo $settings['maintenance_mode'] === '0' ? 'selected' : ''; ?>>Disabled</option>
                                </select>
                                <div class="form-text">
                                    <strong>Warning:</strong> Enabling maintenance mode will make the system inaccessible to regular users.
                                    Only administrators will be able to access the system.
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Save Button -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Save Settings
                        </button>
                        <button type="button" class="btn btn-outline" onclick="location.reload()">
                            <i class="fas fa-times"></i>
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/admin.js"></script>
    <script>
        // Settings management functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize form validation
            const form = document.getElementById('settingsForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    if (validateSettingsForm()) {
                        // Show loading state
                        const submitBtn = form.querySelector('button[type="submit"]');
                        const originalText = submitBtn.innerHTML;
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
                        submitBtn.disabled = true;
                        
                        // Submit form
                        form.submit();
                    }
                });
            }
        });
        
        function validateSettingsForm() {
            const form = document.getElementById('settingsForm');
            const inputs = form.querySelectorAll('input[required]');
            let isValid = true;
            
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    showFieldError(input, 'This field is required');
                    isValid = false;
                } else {
                    clearFieldError(input);
                }
                
                // Validate numeric inputs
                if (input.type === 'number') {
                    const value = parseFloat(input.value);
                    const min = parseFloat(input.min);
                    const max = parseFloat(input.max);
                    
                    if (value < min || value > max) {
                        showFieldError(input, `Value must be between ${min} and ${max}`);
                        isValid = false;
                    }
                }
            });
            
            return isValid;
        }
        
        function resetSettings() {
            confirmAction('Are you sure you want to reset all settings to their default values? This action cannot be undone.', () => {
                fetch('settings.php?action=reset', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Settings reset to defaults successfully', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showNotification(data.message || 'Reset failed', 'error');
                    }
                })
                .catch(error => {
                    console.error('Reset error:', error);
                    showNotification('Network error. Please try again.', 'error');
                });
            });
        }
        
        function showFieldError(field, message) {
            field.style.borderColor = '#e74c3c';
            field.style.backgroundColor = '#fee';
            
            // Remove existing error message
            const existingError = field.parentNode.querySelector('.field-error');
            if (existingError) {
                existingError.remove();
            }
            
            // Add error message
            const errorDiv = document.createElement('div');
            errorDiv.className = 'field-error';
            errorDiv.style.color = '#e74c3c';
            errorDiv.style.fontSize = '12px';
            errorDiv.style.marginTop = '4px';
            errorDiv.textContent = message;
            field.parentNode.appendChild(errorDiv);
        }
        
        function clearFieldError(field) {
            field.style.borderColor = '#ddd';
            field.style.backgroundColor = 'white';
            
            const existingError = field.parentNode.querySelector('.field-error');
            if (existingError) {
                existingError.remove();
            }
        }
    </script>
    
    <style>
        /* Settings page specific styles */
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .form-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-start;
            margin-top: 30px;
        }
        
        .card-title i {
            margin-right: 8px;
            color: #3498db;
        }
        
        /* Warning styles for maintenance mode */
        .form-text strong {
            color: #e74c3c;
        }
        
        /* Responsive design */
        @media (max-width: 768px) {
            .settings-grid {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .form-actions .btn {
                width: 100%;
            }
        }
        
        /* Loading state */
        .btn.loading {
            opacity: 0.7;
            pointer-events: none;
        }
        
        /* Field error styles */
        .field-error {
            animation: shake 0.5s ease-in-out;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
    </style>
</body>
</html>