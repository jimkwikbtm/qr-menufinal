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

// Get analytics data
$analytics = [
    'total_users' => $db->fetch("SELECT COUNT(*) as count FROM users")['count'],
    'active_users' => $db->fetch("SELECT COUNT(*) as count FROM users WHERE status = 1")['count'],
    'total_restaurants' => $db->fetch("SELECT COUNT(*) as count FROM restaurants")['count'],
    'active_restaurants' => $db->fetch("SELECT COUNT(*) as count FROM restaurants WHERE status = 1")['count'],
    'total_branches' => $db->fetch("SELECT COUNT(*) as count FROM branches")['count'],
    'active_branches' => $db->fetch("SELECT COUNT(*) as count FROM branches WHERE status = 1")['count'],
    'total_orders' => $db->fetch("SELECT COUNT(*) as count FROM orders")['count'],
    'total_revenue' => $db->fetch("SELECT SUM(total_amount) as total FROM orders")['total'] || 0,
    'orders_today' => $db->fetch("SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = DATE('now')")['count'],
    'revenue_today' => $db->fetch("SELECT SUM(total_amount) as total FROM orders WHERE DATE(created_at) = DATE('now')")['total'] || 0,
    'orders_this_month' => $db->fetch("SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) >= DATE('now', 'start of month')")['count'],
    'revenue_this_month' => $db->fetch("SELECT SUM(total_amount) as total FROM orders WHERE DATE(created_at) >= DATE('now', 'start of month')")['total'] || 0
];

// Get user growth data (last 30 days)
$userGrowth = [];
for ($i = 29; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $count = $db->fetch("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = ?", [$date])['count'];
    $userGrowth[] = [
        'date' => $date,
        'count' => $count
    ];
}

// Get order trends data (last 30 days)
$orderTrends = [];
for ($i = 29; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $count = $db->fetch("SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = ?", [$date])['count'];
    $revenue = $db->fetch("SELECT SUM(total_amount) as total FROM orders WHERE DATE(created_at) = ?", [$date])['total'] || 0;
    $orderTrends[] = [
        'date' => $date,
        'count' => $count,
        'revenue' => $revenue
    ];
}

// Get top restaurants by orders
$topRestaurants = $db->fetchAll("
    SELECT r.name, COUNT(o.id) as order_count, SUM(o.total_amount) as revenue
    FROM restaurants r
    LEFT JOIN orders o ON r.id = o.restaurant_id
    GROUP BY r.id, r.name
    ORDER BY order_count DESC
    LIMIT 10
");

// Get user role distribution
$roleDistribution = $db->fetchAll("
    SELECT r.name as role_name, COUNT(u.id) as user_count
    FROM roles r
    LEFT JOIN users u ON r.id = u.role_id
    GROUP BY r.id, r.name
    ORDER BY user_count DESC
");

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
    UNION ALL
    SELECT 'order' as type, id as name, created_at, 'Order placed' as action 
    FROM orders 
    ORDER BY created_at DESC 
    LIMIT 20
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - QR Menu System</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    <a href="settings.php" class="menu-item">
                        <i class="fas fa-cog"></i>
                        Settings
                    </a>
                    <a href="analytics.php" class="menu-item active">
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
                    <h1 class="page-title">Analytics</h1>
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
                        <h2>System Analytics</h2>
                        <p>Comprehensive analytics and insights for your QR Menu System.</p>
                    </div>
                    <div class="page-header-actions">
                        <button class="btn btn-outline" onclick="exportReport()">
                            <i class="fas fa-download"></i>
                            Export Report
                        </button>
                        <button class="btn btn-primary" onclick="refreshAnalytics()">
                            <i class="fas fa-sync-alt"></i>
                            Refresh Data
                        </button>
                    </div>
                </div>
                
                <!-- Overview Statistics -->
                <div class="stats-grid">
                    <div class="stat-card primary">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($analytics['total_users']); ?></div>
                        <div class="stat-label">Total Users</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span><?php echo round(($analytics['active_users'] / $analytics['total_users']) * 100, 1); ?>% active</span>
                        </div>
                    </div>
                    
                    <div class="stat-card success">
                        <div class="stat-icon">
                            <i class="fas fa-store"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($analytics['total_restaurants']); ?></div>
                        <div class="stat-label">Restaurants</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span><?php echo round(($analytics['active_restaurants'] / $analytics['total_restaurants']) * 100, 1); ?>% active</span>
                        </div>
                    </div>
                    
                    <div class="stat-card warning">
                        <div class="stat-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($analytics['total_orders']); ?></div>
                        <div class="stat-label">Total Orders</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span><?php echo $analytics['orders_today']; ?> today</span>
                        </div>
                    </div>
                    
                    <div class="stat-card danger">
                        <div class="stat-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="stat-value"><?php echo formatCurrency($analytics['total_revenue']); ?></div>
                        <div class="stat-label">Total Revenue</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i>
                            <span><?php echo formatCurrency($analytics['revenue_today']); ?> today</span>
                        </div>
                    </div>
                </div>
                
                <!-- Charts Row -->
                <div class="charts-row">
                    <!-- User Growth Chart -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">User Growth (Last 30 Days)</h3>
                            <div class="card-actions">
                                <button class="btn btn-sm btn-outline" onclick="downloadChart('userGrowthChart')">
                                    <i class="fas fa-download"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <canvas id="userGrowthChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                    
                    <!-- Order Trends Chart -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Order Trends (Last 30 Days)</h3>
                            <div class="card-actions">
                                <button class="btn btn-sm btn-outline" onclick="downloadChart('orderTrendsChart')">
                                    <i class="fas fa-download"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <canvas id="orderTrendsChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Secondary Charts Row -->
                <div class="charts-row">
                    <!-- Role Distribution Chart -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">User Role Distribution</h3>
                            <div class="card-actions">
                                <button class="btn btn-sm btn-outline" onclick="downloadChart('roleDistributionChart')">
                                    <i class="fas fa-download"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <canvas id="roleDistributionChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                    
                    <!-- Top Restaurants Chart -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Top Restaurants by Orders</h3>
                            <div class="card-actions">
                                <button class="btn btn-sm btn-outline" onclick="downloadChart('topRestaurantsChart')">
                                    <i class="fas fa-download"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <canvas id="topRestaurantsChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Activities -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Activities</h3>
                        <div class="card-actions">
                            <button class="btn btn-sm btn-outline" onclick="loadMoreActivities()">
                                <i class="fas fa-plus"></i>
                                Load More
                            </button>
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
                                            <i class="fas fa-<?php 
                                                echo $activity['type'] === 'user' ? 'user' : 
                                                     ($activity['type'] === 'restaurant' ? 'store' : 
                                                     ($activity['type'] === 'branch' ? 'map-marker-alt' : 'shopping-cart')); 
                                            ?>"></i>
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
                
                <!-- Performance Metrics -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Performance Metrics</h3>
                    </div>
                    <div class="card-body">
                        <div class="performance-grid">
                            <div class="performance-item">
                                <div class="performance-label">Average Orders per Day</div>
                                <div class="performance-value"><?php echo round($analytics['total_orders'] / max(1, floor((time() - strtotime('2024-01-01')) / 86400)), 1); ?></div>
                            </div>
                            <div class="performance-item">
                                <div class="performance-label">Average Revenue per Order</div>
                                <div class="performance-value"><?php echo formatCurrency($analytics['total_orders'] > 0 ? $analytics['total_revenue'] / $analytics['total_orders'] : 0); ?></div>
                            </div>
                            <div class="performance-item">
                                <div class="performance-label">User Conversion Rate</div>
                                <div class="performance-value"><?php echo round(($analytics['active_users'] / max(1, $analytics['total_users'])) * 100, 1); ?>%</div>
                            </div>
                            <div class="performance-item">
                                <div class="performance-label">Restaurant Efficiency</div>
                                <div class="performance-value"><?php echo round($analytics['total_restaurants'] > 0 ? $analytics['total_orders'] / $analytics['total_restaurants'] : 0, 1); ?> orders/rest</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/admin.js"></script>
    <script>
        // Analytics functionality
        document.addEventListener('DOMContentLoaded', function() {
            initializeCharts();
            
            // Auto-refresh analytics every 5 minutes
            setInterval(refreshAnalytics, 300000);
        });
        
        function initializeCharts() {
            // User Growth Chart
            const userGrowthCtx = document.getElementById('userGrowthChart').getContext('2d');
            new Chart(userGrowthCtx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode(array_map(fn($d) => date('M j', strtotime($d['date'])), $userGrowth)); ?>,
                    datasets: [{
                        label: 'New Users',
                        data: <?php echo json_encode(array_map(fn($d) => $d['count'], $userGrowth)); ?>,
                        borderColor: '#3498db',
                        backgroundColor: 'rgba(52, 152, 219, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
            
            // Order Trends Chart
            const orderTrendsCtx = document.getElementById('orderTrendsChart').getContext('2d');
            new Chart(orderTrendsCtx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode(array_map(fn($d) => date('M j', strtotime($d['date'])), $orderTrends)); ?>,
                    datasets: [{
                        label: 'Orders',
                        data: <?php echo json_encode(array_map(fn($d) => $d['count'], $orderTrends)); ?>,
                        borderColor: '#27ae60',
                        backgroundColor: 'rgba(39, 174, 96, 0.1)',
                        tension: 0.4,
                        yAxisID: 'y'
                    }, {
                        label: 'Revenue',
                        data: <?php echo json_encode(array_map(fn($d) => $d['revenue'], $orderTrends)); ?>,
                        borderColor: '#f39c12',
                        backgroundColor: 'rgba(243, 156, 18, 0.1)',
                        tension: 0.4,
                        yAxisID: 'y1'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            beginAtZero: true
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            beginAtZero: true,
                            grid: {
                                drawOnChartArea: false,
                            },
                        }
                    }
                }
            });
            
            // Role Distribution Chart
            const roleDistributionCtx = document.getElementById('roleDistributionChart').getContext('2d');
            new Chart(roleDistributionCtx, {
                type: 'doughnut',
                data: {
                    labels: <?php echo json_encode(array_map(fn($r) => $r['role_name'], $roleDistribution)); ?>,
                    datasets: [{
                        data: <?php echo json_encode(array_map(fn($r) => $r['user_count'], $roleDistribution)); ?>,
                        backgroundColor: [
                            '#3498db',
                            '#27ae60',
                            '#f39c12',
                            '#e74c3c',
                            '#9b59b6',
                            '#1abc9c',
                            '#34495e'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
            
            // Top Restaurants Chart
            const topRestaurantsCtx = document.getElementById('topRestaurantsChart').getContext('2d');
            new Chart(topRestaurantsCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode(array_map(fn($r) => substr($r['name'], 0, 15) . '...', $topRestaurants)); ?>,
                    datasets: [{
                        label: 'Orders',
                        data: <?php echo json_encode(array_map(fn($r) => $r['order_count'], $topRestaurants)); ?>,
                        backgroundColor: '#3498db'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
        
        function refreshAnalytics() {
            showNotification('Refreshing analytics data...', 'info');
            
            // Simulate refresh (in production, this would fetch new data)
            setTimeout(() => {
                location.reload();
            }, 1000);
        }
        
        function exportReport() {
            // Create comprehensive report
            let report = 'QR Menu System Analytics Report\n';
            report += 'Generated on: ' + new Date().toLocaleString() + '\n\n';
            
            report += '=== OVERVIEW ===\n';
            report += 'Total Users: ' + <?php echo $analytics['total_users']; ?> + '\n';
            report += 'Active Users: ' + <?php echo $analytics['active_users']; ?> + '\n';
            report += 'Total Restaurants: ' + <?php echo $analytics['total_restaurants']; ?> + '\n';
            report += 'Active Restaurants: ' + <?php echo $analytics['active_restaurants']; ?> + '\n';
            report += 'Total Orders: ' + <?php echo $analytics['total_orders']; ?> + '\n';
            report += 'Total Revenue: ' + <?php echo $analytics['total_revenue']; ?> + '\n\n';
            
            report += '=== TODAY\'S PERFORMANCE ===\n';
            report += 'Orders Today: ' + <?php echo $analytics['orders_today']; ?> + '\n';
            report += 'Revenue Today: ' + <?php echo $analytics['revenue_today']; ?> + '\n\n';
            
            report += '=== MONTHLY PERFORMANCE ===\n';
            report += 'Orders This Month: ' + <?php echo $analytics['orders_this_month']; ?> + '\n';
            report += 'Revenue This Month: ' + <?php echo $analytics['revenue_this_month']; ?> + '\n\n';
            
            report += '=== TOP RESTAURANTS ===\n';
            <?php foreach ($topRestaurants as $restaurant): ?>
                report += '<?php echo addslashes($restaurant['name']); ?>: <?php echo $restaurant['order_count']; ?> orders, <?php echo $restaurant['revenue']; ?> revenue\n';
            <?php endforeach; ?>
            
            report += '\n=== ROLE DISTRIBUTION ===\n';
            <?php foreach ($roleDistribution as $role): ?>
                report += '<?php echo addslashes($role['role_name']); ?>: <?php echo $role['user_count']; ?> users\n';
            <?php endforeach; ?>
            
            // Download report
            const blob = new Blob([report], { type: 'text/plain' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'analytics_report_' + new Date().toISOString().split('T')[0] + '.txt';
            a.click();
            window.URL.revokeObjectURL(url);
            
            showNotification('Report exported successfully', 'success');
        }
        
        function downloadChart(chartId) {
            const canvas = document.getElementById(chartId);
            const url = canvas.toDataURL('image/png');
            const a = document.createElement('a');
            a.href = url;
            a.download = chartId + '_' + new Date().toISOString().split('T')[0] + '.png';
            a.click();
        }
        
        function loadMoreActivities() {
            showNotification('Loading more activities...', 'info');
            // In production, this would fetch more activities via AJAX
            setTimeout(() => {
                showNotification('All activities loaded', 'success');
            }, 1000);
        }
        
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
        
        function formatCurrency(amount) {
            return new Intl.NumberFormat('en-BD', {
                style: 'currency',
                currency: 'BDT'
            }).format(amount);
        }
    </script>
    
    <style>
        /* Analytics specific styles */
        .charts-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .performance-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .performance-item {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .performance-label {
            font-size: 14px;
            color: #666;
            margin-bottom: 8px;
        }
        
        .performance-value {
            font-size: 24px;
            font-weight: 700;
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
        
        @media (max-width: 768px) {
            .charts-row {
                grid-template-columns: 1fr;
            }
            
            .performance-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
            
            .performance-value {
                font-size: 20px;
            }
        }
    </style>
</body>
</html>