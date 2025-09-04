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

// Get system statistics
$stats = [
    'total_users' => $db->fetch("SELECT COUNT(*) as count FROM users")['count'],
    'total_restaurants' => $db->fetch("SELECT COUNT(*) as count FROM restaurants")['count'],
    'total_branches' => $db->fetch("SELECT COUNT(*) as count FROM branches")['count'],
    'total_orders' => $db->fetch("SELECT COUNT(*) as count FROM orders")['count'],
    'total_modules' => $db->fetch("SELECT COUNT(*) as count FROM modules")['count'],
    'active_modules' => $db->fetch("SELECT COUNT(*) as count FROM modules WHERE status = 1")['count']
];

// Get recent activities
$recentActivities = $db->fetchAll("
    SELECT 'user' as type, name, created_at, 'User created' as action 
    FROM users 
    UNION ALL
    SELECT 'restaurant' as type, name, created_at, 'Restaurant created' as action 
    FROM restaurants 
    UNION ALL
    SELECT 'branch' as type, name, created_at, 'Branch created' as action 
    FROM branches 
    ORDER BY created_at DESC 
    LIMIT 10
");

// Get system health
$systemHealth = [
    'database_size' => filesize(DB_PATH),
    'uptime' => exec('uptime'),
    'php_version' => PHP_VERSION,
    'server_load' => sys_getloadavg()
];

// Get enabled modules
$enabledModules = [];
if (file_exists(ENABLED_MODULES_FILE)) {
    $content = file_get_contents(ENABLED_MODULES_FILE);
    $enabledModules = json_decode($content, true) ?: [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard - QR Menu System</title>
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
                    <a href="dashboard.php" class="menu-item active">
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
                    <h1 class="page-title">Dashboard</h1>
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
                <!-- Welcome Section -->
                <div class="welcome-section">
                    <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
                    <p>Here's what's happening with your QR Menu System today.</p>
                </div>
                
                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card primary">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($stats['total_users']); ?></div>
                        <div class="stat-label">Total Users</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>12% from last month</span>
                        </div>
                    </div>
                    
                    <div class="stat-card success">
                        <div class="stat-icon">
                            <i class="fas fa-store"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($stats['total_restaurants']); ?></div>
                        <div class="stat-label">Restaurants</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>8% from last month</span>
                        </div>
                    </div>
                    
                    <div class="stat-card warning">
                        <div class="stat-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($stats['total_branches']); ?></div>
                        <div class="stat-label">Branches</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>15% from last month</span>
                        </div>
                    </div>
                    
                    <div class="stat-card danger">
                        <div class="stat-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($stats['total_orders']); ?></div>
                        <div class="stat-label">Total Orders</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>23% from last month</span>
                        </div>
                    </div>
                </div>
                
                <!-- System Overview -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">System Overview</h3>
                        <div class="card-actions">
                            <button class="btn btn-sm btn-outline">
                                <i class="fas fa-sync-alt"></i>
                                Refresh
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="system-grid">
                            <div class="system-item">
                                <div class="system-icon">
                                    <i class="fas fa-puzzle-piece"></i>
                                </div>
                                <div class="system-info">
                                    <div class="system-label">Modules</div>
                                    <div class="system-value"><?php echo $stats['active_modules']; ?> / <?php echo $stats['total_modules']; ?> Active</div>
                                </div>
                            </div>
                            
                            <div class="system-item">
                                <div class="system-icon">
                                    <i class="fas fa-database"></i>
                                </div>
                                <div class="system-info">
                                    <div class="system-label">Database Size</div>
                                    <div class="system-value"><?php echo round($systemHealth['database_size'] / 1024 / 1024, 2); ?> MB</div>
                                </div>
                            </div>
                            
                            <div class="system-item">
                                <div class="system-icon">
                                    <i class="fas fa-server"></i>
                                </div>
                                <div class="system-info">
                                    <div class="system-label">Server Load</div>
                                    <div class="system-value"><?php echo round($systemHealth['server_load'][0], 2); ?></div>
                                </div>
                            </div>
                            
                            <div class="system-item">
                                <div class="system-icon">
                                    <i class="fas fa-code"></i>
                                </div>
                                <div class="system-info">
                                    <div class="system-label">PHP Version</div>
                                    <div class="system-value"><?php echo $systemHealth['php_version']; ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Activities -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Activities</h3>
                        <div class="card-actions">
                            <a href="analytics.php" class="btn btn-sm btn-outline">
                                <i class="fas fa-chart-line"></i>
                                View All
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="activities-list">
                            <?php if (empty($recentActivities)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-inbox"></i>
                                    <p>No recent activities</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($recentActivities as $activity): ?>
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <i class="fas fa-<?php echo $activity['type'] === 'user' ? 'user' : ($activity['type'] === 'restaurant' ? 'store' : 'map-marker-alt'); ?>"></i>
                                        </div>
                                        <div class="activity-content">
                                            <div class="activity-title"><?php echo htmlspecialchars($activity['action']); ?></div>
                                            <div class="activity-name"><?php echo htmlspecialchars($activity['name']); ?></div>
                                            <div class="activity-time"><?php echo formatDate($activity['created_at']); ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Quick Actions</h3>
                    </div>
                    <div class="card-body">
                        <div class="quick-actions">
                            <a href="users.php?action=create" class="quick-action-btn">
                                <i class="fas fa-user-plus"></i>
                                <span>Add User</span>
                            </a>
                            <a href="restaurants.php?action=create" class="quick-action-btn">
                                <i class="fas fa-store"></i>
                                <span>Add Restaurant</span>
                            </a>
                            <a href="modules.php" class="quick-action-btn">
                                <i class="fas fa-puzzle-piece"></i>
                                <span>Manage Modules</span>
                            </a>
                            <a href="settings.php" class="quick-action-btn">
                                <i class="fas fa-cog"></i>
                                <span>System Settings</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/admin.js"></script>
    <script>
        // Dashboard-specific functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-refresh statistics every 30 seconds
            setInterval(refreshDashboard, 30000);
            
            // Initialize real-time updates
            initializeRealTimeUpdates();
        });
        
        function refreshDashboard() {
            // Refresh statistics
            fetch('../api/admin/index.php?endpoint=dashboard')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateStatistics(data.data);
                    }
                })
                .catch(error => {
                    console.error('Error refreshing dashboard:', error);
                });
        }
        
        function updateStatistics(data) {
            // Update stat cards with new data
            const statCards = document.querySelectorAll('.stat-value');
            // Implementation would update the values
        }
        
        function initializeRealTimeUpdates() {
            // Simulate real-time updates for demo
            // In production, this would use WebSockets or Server-Sent Events
            setInterval(() => {
                // Update notification badge randomly
                const badge = document.querySelector('.notification-badge');
                if (badge) {
                    const currentCount = parseInt(badge.textContent);
                    const newCount = currentCount + Math.floor(Math.random() * 3);
                    badge.textContent = newCount;
                }
            }, 60000); // Update every minute
        }
        
        // Format date helper
        function formatDate(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diffTime = Math.abs(now - date);
            const diffDays = Math.floor(diffTime / (1000 * 60 * 60 * 24));
            
            if (diffDays === 0) {
                return 'Today at ' + date.toLocaleTimeString();
            } else if (diffDays === 1) {
                return 'Yesterday at ' + date.toLocaleTimeString();
            } else {
                return date.toLocaleDateString() + ' at ' + date.toLocaleTimeString();
            }
        }
    </script>
    
    <style>
        /* Dashboard-specific styles */
        .welcome-section {
            margin-bottom: 30px;
        }
        
        .welcome-section h2 {
            font-size: 28px;
            font-weight: 700;
            color: #333;
            margin-bottom: 8px;
        }
        
        .welcome-section p {
            color: #666;
            font-size: 16px;
        }
        
        .system-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .system-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .system-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: #3498db;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }
        
        .system-info {
            flex: 1;
        }
        
        .system-label {
            font-size: 12px;
            color: #666;
            margin-bottom: 2px;
        }
        
        .system-value {
            font-size: 14px;
            font-weight: 600;
            color: #333;
        }
        
        .activities-list {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .activity-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #f8f9fa;
            color: #666;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-title {
            font-size: 14px;
            font-weight: 600;
            color: #333;
            margin-bottom: 2px;
        }
        
        .activity-name {
            font-size: 12px;
            color: #666;
            margin-bottom: 2px;
        }
        
        .activity-time {
            font-size: 11px;
            color: #999;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }
        
        .quick-action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            text-decoration: none;
            color: #666;
            transition: all 0.3s ease;
        }
        
        .quick-action-btn:hover {
            background: #e9ecef;
            color: #333;
            transform: translateY(-2px);
        }
        
        .quick-action-btn i {
            font-size: 24px;
            color: #3498db;
        }
        
        .quick-action-btn span {
            font-size: 12px;
            font-weight: 500;
            text-align: center;
        }
        
        .version {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.6);
            text-align: center;
        }
        
        .user-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            min-width: 200px;
            z-index: 1000;
            display: none;
        }
        
        .user-dropdown.active {
            display: block;
        }
        
        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            color: #666;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .dropdown-item:hover {
            background: #f8f9fa;
            color: #333;
        }
        
        .dropdown-item i {
            width: 16px;
            text-align: center;
        }
        
        .notification-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            min-width: 300px;
            z-index: 1000;
            display: none;
        }
        
        .notification-dropdown.active {
            display: block;
        }
    </style>
</body>
</html>