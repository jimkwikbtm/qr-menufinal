<?php
require_once __DIR__ . '/../../config/config.php';
require_once APP_ROOT . '/includes/auth.php';
require_once APP_ROOT . '/includes/utils.php';
require_once APP_ROOT . '/includes/module_manager.php';

// Check authentication and role
$auth = Auth::getInstance();
if (!$auth->isLoggedIn() || !$auth->requireRole('super_admin')) {
    header('Location: ../index.php');
    exit;
}

// Update last activity
$_SESSION['admin_last_activity'] = time();

// Get module manager instance
$moduleManager = ModuleManager::getInstance();

// Handle module actions
$action = $_GET['action'] ?? '';
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    switch ($action) {
        case 'enable':
            $result = $moduleManager->enableModule($data['module_id']);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'error';
            break;
            
        case 'disable':
            $result = $moduleManager->disableModule($data['module_id']);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'error';
            break;
            
        case 'install':
            if (isset($_FILES['module_file'])) {
                $result = $moduleManager->installModule($_FILES['module_file']);
                $message = $result['message'];
                $messageType = $result['success'] ? 'success' : 'error';
            }
            break;
            
        case 'delete':
            $result = $moduleManager->deleteModule($data['module_id']);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'error';
            break;
    }
}

// Get all modules
$modules = $moduleManager->getAvailableModules();
$enabledModules = $moduleManager->getEnabledModules();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modules Management - QR Menu System</title>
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
                    <a href="modules.php" class="menu-item active">
                        <i class="fas fa-puzzle-piece"></i>
                        Modules
                    </a>
                    <a href="settings.php" class="menu-item">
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
                    <h1 class="page-title">Modules Management</h1>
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
                        <h2>Modules Management</h2>
                        <p>Manage system modules, install new ones, and configure existing modules.</p>
                    </div>
                    <div class="page-header-actions">
                        <button class="btn btn-primary" onclick="showInstallModal()">
                            <i class="fas fa-plus"></i>
                            Install Module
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
                
                <!-- Modules Statistics -->
                <div class="stats-grid">
                    <div class="stat-card primary">
                        <div class="stat-icon">
                            <i class="fas fa-puzzle-piece"></i>
                        </div>
                        <div class="stat-value"><?php echo count($modules); ?></div>
                        <div class="stat-label">Total Modules</div>
                    </div>
                    
                    <div class="stat-card success">
                        <div class="stat-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-value"><?php echo count($enabledModules); ?></div>
                        <div class="stat-label">Active Modules</div>
                    </div>
                    
                    <div class="stat-card warning">
                        <div class="stat-icon">
                            <i class="fas fa-pause-circle"></i>
                        </div>
                        <div class="stat-value"><?php echo count($modules) - count($enabledModules); ?></div>
                        <div class="stat-label">Inactive Modules</div>
                    </div>
                    
                    <div class="stat-card danger">
                        <div class="stat-icon">
                            <i class="fas fa-download"></i>
                        </div>
                        <div class="stat-value">0</div>
                        <div class="stat-label">Available Updates</div>
                    </div>
                </div>
                
                <!-- Modules List -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Available Modules</h3>
                        <div class="card-actions">
                            <div class="table-search">
                                <input type="text" class="form-control" placeholder="Search modules..." id="moduleSearch">
                            </div>
                            <button class="btn btn-sm btn-outline" onclick="refreshModules()">
                                <i class="fas fa-sync-alt"></i>
                                Refresh
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table data-table">
                                <thead>
                                    <tr>
                                        <th>Module</th>
                                        <th>Version</th>
                                        <th>Description</th>
                                        <th>Author</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($modules as $module): ?>
                                        <tr>
                                            <td>
                                                <div class="module-info">
                                                    <div class="module-name"><?php echo htmlspecialchars($module['name']); ?></div>
                                                    <div class="module-id"><?php echo htmlspecialchars($module['id']); ?></div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge badge-info"><?php echo htmlspecialchars($module['version']); ?></span>
                                            </td>
                                            <td>
                                                <div class="module-description"><?php echo htmlspecialchars($module['description']); ?></div>
                                            </td>
                                            <td>
                                                <span class="module-author"><?php echo htmlspecialchars($module['author']); ?></span>
                                            </td>
                                            <td>
                                                <?php if ($module['enabled']): ?>
                                                    <span class="badge badge-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="module-actions">
                                                    <?php if ($module['enabled']): ?>
                                                        <button class="btn btn-sm btn-warning" onclick="toggleModule('<?php echo $module['id']; ?>', 'disable')" title="Disable Module">
                                                            <i class="fas fa-pause"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <button class="btn btn-sm btn-success" onclick="toggleModule('<?php echo $module['id']; ?>', 'enable')" title="Enable Module">
                                                            <i class="fas fa-play"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <button class="btn btn-sm btn-outline" onclick="viewModuleDetails('<?php echo $module['id']; ?>')" title="View Details">
                                                        <i class="fas fa-info-circle"></i>
                                                    </button>
                                                    
                                                    <button class="btn btn-sm btn-danger" onclick="deleteModule('<?php echo $module['id']; ?>')" title="Delete Module">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Module Installation Guide -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Installation Guide</h3>
                    </div>
                    <div class="card-body">
                        <div class="installation-guide">
                            <div class="guide-section">
                                <h4><i class="fas fa-file-archive"></i> Supported Formats</h4>
                                <p>Modules should be packaged as ZIP files containing the following structure:</p>
                                <ul>
                                    <li><code>config.json</code> - Module configuration file</li>
                                    <li><code>install.php</code> - Installation script (optional)</li>
                                    <li><code>uninstall.php</code> - Uninstallation script (optional)</li>
                                    <li><code>hooks.php</code> - Event hooks (optional)</li>
                                    <li><code>routes.php</code> - Route definitions (optional)</li>
                                    <li><code>assets/</code> - CSS, JS, and image files (optional)</li>
                                </ul>
                            </div>
                            
                            <div class="guide-section">
                                <h4><i class="fas fa-cog"></i> Configuration File</h4>
                                <p>The <code>config.json</code> file should contain:</p>
                                <pre><code>{
  "name": "Module Name",
  "version": "1.0.0",
  "description": "Module description",
  "author": "Author Name",
  "type": "addon",
  "dependencies": [],
  "hooks": {},
  "permissions": [],
  "settings": {}
}</code></pre>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Install Module Modal -->
    <div class="modal" id="installModal">
        <div class="modal-backdrop"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3>Install New Module</h3>
                <button class="modal-close" onclick="closeModal('installModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="installForm" enctype="multipart/form-data">
                    <div class="form-group">
                        <label class="form-label">Module File (ZIP)</label>
                        <input type="file" class="form-control" name="module_file" accept=".zip" required>
                        <div class="form-text">Upload a ZIP file containing the module files.</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('installModal')">Cancel</button>
                <button class="btn btn-primary" onclick="installModule()">
                    <i class="fas fa-upload"></i>
                    Install Module
                </button>
            </div>
        </div>
    </div>
    
    <!-- Module Details Modal -->
    <div class="modal" id="detailsModal">
        <div class="modal-backdrop"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3>Module Details</h3>
                <button class="modal-close" onclick="closeModal('detailsModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="moduleDetails">
                <!-- Module details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('detailsModal')">Close</button>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/admin.js"></script>
    <script>
        // Module management functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize module search
            const searchInput = document.getElementById('moduleSearch');
            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    const searchTerm = this.value.toLowerCase();
                    const rows = document.querySelectorAll('.table tbody tr');
                    
                    rows.forEach(row => {
                        const text = row.textContent.toLowerCase();
                        row.style.display = text.includes(searchTerm) ? '' : 'none';
                    });
                });
            }
        });
        
        function showInstallModal() {
            document.getElementById('installModal').classList.add('active');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        
        function installModule() {
            const form = document.getElementById('installForm');
            const formData = new FormData(form);
            
            fetch('modules.php?action=install', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Module installed successfully', 'success');
                    closeModal('installModal');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showNotification(data.message || 'Installation failed', 'error');
                }
            })
            .catch(error => {
                console.error('Installation error:', error);
                showNotification('Network error. Please try again.', 'error');
            });
        }
        
        function toggleModule(moduleId, action) {
            const actionText = action === 'enable' ? 'enable' : 'disable';
            
            confirmAction(`Are you sure you want to ${actionText} this module?`, () => {
                fetch('modules.php?action=' + action, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ module_id: moduleId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification(`Module ${actionText}d successfully`, 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showNotification(data.message || `${actionText} failed`, 'error');
                    }
                })
                .catch(error => {
                    console.error('Toggle error:', error);
                    showNotification('Network error. Please try again.', 'error');
                });
            });
        }
        
        function deleteModule(moduleId) {
            confirmAction('Are you sure you want to delete this module? This action cannot be undone.', () => {
                fetch('modules.php?action=delete', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ module_id: moduleId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Module deleted successfully', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showNotification(data.message || 'Delete failed', 'error');
                    }
                })
                .catch(error => {
                    console.error('Delete error:', error);
                    showNotification('Network error. Please try again.', 'error');
                });
            });
        }
        
        function viewModuleDetails(moduleId) {
            fetch('../api/modules/index.php?action=config&module_id=' + moduleId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const config = data.data;
                        const detailsHtml = `
                            <div class="module-details">
                                <div class="detail-row">
                                    <strong>Name:</strong> ${config.name || 'N/A'}
                                </div>
                                <div class="detail-row">
                                    <strong>Version:</strong> ${config.version || 'N/A'}
                                </div>
                                <div class="detail-row">
                                    <strong>Description:</strong> ${config.description || 'N/A'}
                                </div>
                                <div class="detail-row">
                                    <strong>Author:</strong> ${config.author || 'N/A'}
                                </div>
                                <div class="detail-row">
                                    <strong>Type:</strong> ${config.type || 'N/A'}
                                </div>
                                <div class="detail-row">
                                    <strong>Dependencies:</strong> ${config.dependencies ? config.dependencies.join(', ') : 'None'}
                                </div>
                                <div class="detail-row">
                                    <strong>Permissions:</strong> ${config.permissions ? config.permissions.join(', ') : 'None'}
                                </div>
                            </div>
                        `;
                        document.getElementById('moduleDetails').innerHTML = detailsHtml;
                        document.getElementById('detailsModal').classList.add('active');
                    } else {
                        showNotification('Failed to load module details', 'error');
                    }
                })
                .catch(error => {
                    console.error('Details error:', error);
                    showNotification('Network error. Please try again.', 'error');
                });
        }
        
        function refreshModules() {
            location.reload();
        }
    </script>
    
    <style>
        /* Module management specific styles */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .page-header-content h2 {
            font-size: 28px;
            font-weight: 700;
            color: #333;
            margin-bottom: 8px;
        }
        
        .page-header-content p {
            color: #666;
            font-size: 16px;
        }
        
        .module-info {
            display: flex;
            flex-direction: column;
        }
        
        .module-name {
            font-weight: 600;
            color: #333;
        }
        
        .module-id {
            font-size: 12px;
            color: #666;
        }
        
        .module-description {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .module-author {
            font-size: 14px;
            color: #666;
        }
        
        .module-actions {
            display: flex;
            gap: 4px;
        }
        
        .installation-guide {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }
        
        .guide-section h4 {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .guide-section p {
            color: #666;
            margin-bottom: 12px;
        }
        
        .guide-section ul {
            margin-left: 20px;
            color: #666;
        }
        
        .guide-section li {
            margin-bottom: 4px;
        }
        
        .guide-section pre {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            padding: 12px;
            overflow-x: auto;
            font-size: 12px;
        }
        
        .module-details {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-row strong {
            color: #333;
            min-width: 120px;
        }
        
        .table-search {
            position: relative;
        }
        
        .table-search input {
            padding-left: 35px;
        }
        
        .table-search::before {
            content: '\f002';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
        }
        
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                gap: 20px;
                align-items: flex-start;
            }
            
            .installation-guide {
                grid-template-columns: 1fr;
            }
            
            .module-actions {
                flex-direction: column;
            }
        }
    </style>
</body>
</html>