<?php
require_once __DIR__ . '/../../config/config.php';
require_once APP_ROOT . '/includes/auth.php';
require_once APP_ROOT . '/includes/utils.php';

// Check authentication and role
$auth = Auth::getInstance();
if (!$auth->isLoggedIn() || !$auth->requireRole('waiter')) {
    header('Location: ../index.php');
    exit;
}

// Update last activity
$_SESSION['admin_last_activity'] = time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waiter Dashboard - QR Menu System</title>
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
                <div class="user-role">Waiter</div>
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
                    <div class="menu-title">Service</div>
                    <a href="#" class="menu-item">
                        <i class="fas fa-qrcode"></i>
                        QR Codes
                    </a>
                    <a href="#" class="menu-item">
                        <i class="fas fa-utensils"></i>
                        Menu
                    </a>
                    <a href="#" class="menu-item">
                        <i class="fas fa-shopping-cart"></i>
                        Orders
                    </a>
                    <a href="#" class="menu-item">
                        <i class="fas fa-concierge-bell"></i>
                        Table Service
                    </a>
                </div>
                
                <div class="menu-section">
                    <div class="menu-title">Reports</div>
                    <a href="#" class="menu-item">
                        <i class="fas fa-chart-line"></i>
                        Service Analytics
                    </a>
                    <a href="#" class="menu-item">
                        <i class="fas fa-star"></i>
                        Customer Feedback
                    </a>
                </div>
                
                <div class="menu-section">
                    <div class="menu-title">Settings</div>
                    <a href="#" class="menu-item">
                        <i class="fas fa-user"></i>
                        Profile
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
                            <div class="user-menu-role">Waiter</div>
                        </div>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    
                    <div class="user-dropdown">
                        <a href="#" class="dropdown-item">
                            <i class="fas fa-user"></i>
                            Profile
                        </a>
                        <a href="#" class="dropdown-item">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
                        </a>
                    </div>
                </div>
            </header>
            
            <!-- Content -->
            <div class="content">
                <div class="card">
                    <div class="card-body" style="text-align: center; padding: 60px 20px;">
                        <i class="fas fa-concierge-bell" style="font-size: 64px; color: #3498db; margin-bottom: 20px;"></i>
                        <h2>Waiter Dashboard</h2>
                        <p style="color: #666; margin-bottom: 30px;">Welcome to your service dashboard. This section is being developed with tools specifically for waiters and service staff.</p>
                        <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
                            <div style="padding: 20px; background: #f8f9fa; border-radius: 8px; min-width: 200px;">
                                <i class="fas fa-table" style="font-size: 24px; color: #27ae60; margin-bottom: 10px;"></i>
                                <h4>Table Management</h4>
                                <p style="font-size: 14px; color: #666;">Table assignments</p>
                            </div>
                            <div style="padding: 20px; background: #f8f9fa; border-radius: 8px; min-width: 200px;">
                                <i class="fas fa-receipt" style="font-size: 24px; color: #f39c12; margin-bottom: 10px;"></i>
                                <h4>Order Taking</h4>
                                <p style="font-size: 14px; color: #666;">Customer orders</p>
                            </div>
                            <div style="padding: 20px; background: #f8f9fa; border-radius: 8px; min-width: 200px;">
                                <i class="fas fa-comments" style="font-size: 24px; color: #e74c3c; margin-bottom: 10px;"></i>
                                <h4>Customer Service</h4>
                                <p style="font-size: 14px; color: #666;">Guest interaction</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/admin.js"></script>
</body>
</html>