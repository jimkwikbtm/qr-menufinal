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

// Handle user actions
$action = $_GET['action'] ?? '';
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;
    
    switch ($action) {
        case 'create':
            // Create new user
            $required = ['name', 'email', 'password', 'role'];
            $errors = [];
            
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    $errors[] = ucfirst($field) . ' is required';
                }
            }
            
            if (empty($errors)) {
                // Check if email already exists
                $existing = $db->fetch("SELECT id FROM users WHERE email = ?", [$data['email']]);
                if ($existing) {
                    $message = 'Email already exists';
                    $messageType = 'error';
                } else {
                    // Get role ID
                    $roleData = $db->fetch("SELECT id FROM roles WHERE name = ?", [$data['role']]);
                    if (!$roleData) {
                        $message = 'Invalid role';
                        $messageType = 'error';
                    } else {
                        $userData = [
                            'name' => $data['name'],
                            'email' => $data['email'],
                            'password' => $auth->hashPassword($data['password']),
                            'role_id' => $roleData['id'],
                            'phone' => $data['phone'] ?? '',
                            'restaurant_id' => $data['restaurant_id'] ?? null,
                            'branch_id' => $data['branch_id'] ?? null,
                            'status' => $data['status'] ?? 1
                        ];
                        
                        $userId = $db->insert('users', $userData);
                        if ($userId) {
                            $message = 'User created successfully';
                            $messageType = 'success';
                        } else {
                            $message = 'Failed to create user';
                            $messageType = 'error';
                        }
                    }
                }
            } else {
                $message = implode(', ', $errors);
                $messageType = 'error';
            }
            break;
            
        case 'update':
            // Update existing user
            $userId = $data['user_id'];
            $updateData = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? '',
                'restaurant_id' => $data['restaurant_id'] ?? null,
                'branch_id' => $data['branch_id'] ?? null,
                'status' => $data['status'] ?? 1
            ];
            
            // Update password if provided
            if (!empty($data['password'])) {
                $updateData['password'] = $auth->hashPassword($data['password']);
            }
            
            // Update role if changed
            if (!empty($data['role'])) {
                $roleData = $db->fetch("SELECT id FROM roles WHERE name = ?", [$data['role']]);
                if ($roleData) {
                    $updateData['role_id'] = $roleData['id'];
                }
            }
            
            $updated = $db->update('users', $updateData, 'id = ?', [$userId]);
            if ($updated !== false) {
                $message = 'User updated successfully';
                $messageType = 'success';
            } else {
                $message = 'Failed to update user';
                $messageType = 'error';
            }
            break;
            
        case 'delete':
            // Delete user
            $userId = $data['user_id'];
            
            // Prevent deletion of super admin
            $user = $db->fetch("SELECT u.*, r.name as role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?", [$userId]);
            if ($user && $user['role_name'] === 'super_admin') {
                $message = 'Cannot delete super admin user';
                $messageType = 'error';
            } else {
                $deleted = $db->delete('users', 'id = ?', [$userId]);
                if ($deleted) {
                    $message = 'User deleted successfully';
                    $messageType = 'success';
                } else {
                    $message = 'Failed to delete user';
                    $messageType = 'error';
                }
            }
            break;
    }
}

// Get all users with role information
$users = $db->fetchAll("
    SELECT u.*, r.name as role_name, r.permissions 
    FROM users u 
    JOIN roles r ON u.role_id = r.id 
    ORDER BY u.created_at DESC
");

// Get all roles
$roles = $db->fetchAll("SELECT * FROM roles ORDER BY name");

// Get all restaurants for assignment
$restaurants = $db->fetchAll("SELECT * FROM restaurants ORDER BY name");

// Get all branches for assignment
$branches = $db->fetchAll("SELECT b.*, r.name as restaurant_name FROM branches b JOIN restaurants r ON b.restaurant_id = r.id ORDER BY r.name, b.name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - QR Menu System</title>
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
                    <a href="users.php" class="menu-item active">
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
                    <h1 class="page-title">User Management</h1>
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
                        <h2>User Management</h2>
                        <p>Manage system users, roles, and permissions.</p>
                    </div>
                    <div class="page-header-actions">
                        <button class="btn btn-primary" onclick="showCreateModal()">
                            <i class="fas fa-user-plus"></i>
                            Add User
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
                
                <!-- Users Statistics -->
                <div class="stats-grid">
                    <div class="stat-card primary">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-value"><?php echo count($users); ?></div>
                        <div class="stat-label">Total Users</div>
                    </div>
                    
                    <div class="stat-card success">
                        <div class="stat-icon">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="stat-value"><?php echo count(array_filter($users, fn($u) => $u['status'] == 1)); ?></div>
                        <div class="stat-label">Active Users</div>
                    </div>
                    
                    <div class="stat-card warning">
                        <div class="stat-icon">
                            <i class="fas fa-user-times"></i>
                        </div>
                        <div class="stat-value"><?php echo count(array_filter($users, fn($u) => $u['status'] == 0)); ?></div>
                        <div class="stat-label">Inactive Users</div>
                    </div>
                    
                    <div class="stat-card danger">
                        <div class="stat-icon">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <div class="stat-value"><?php echo count(array_filter($users, fn($u) => $u['role_name'] === 'super_admin')); ?></div>
                        <div class="stat-label">Super Admins</div>
                    </div>
                </div>
                
                <!-- Users List -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">All Users</h3>
                        <div class="card-actions">
                            <div class="table-search">
                                <input type="text" class="form-control" placeholder="Search users..." id="userSearch">
                            </div>
                            <button class="btn btn-sm btn-outline" onclick="exportUsers()">
                                <i class="fas fa-download"></i>
                                Export
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table data-table">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Restaurant</th>
                                        <th>Branch</th>
                                        <th>Status</th>
                                        <th>Last Login</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td>
                                                <div class="user-info">
                                                    <div class="user-avatar-small">
                                                        <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                                    </div>
                                                    <div class="user-details">
                                                        <div class="user-name"><?php echo htmlspecialchars($user['name']); ?></div>
                                                        <div class="user-phone"><?php echo htmlspecialchars($user['phone'] ?: 'No phone'); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                                            </td>
                                            <td>
                                                <span class="badge badge-info"><?php echo htmlspecialchars($user['role_name']); ?></span>
                                            </td>
                                            <td>
                                                <?php 
                                                $restaurantName = 'N/A';
                                                if ($user['restaurant_id']) {
                                                    $restaurant = array_filter($restaurants, fn($r) => $r['id'] == $user['restaurant_id']);
                                                    if ($restaurant) {
                                                        $restaurantName = htmlspecialchars(reset($restaurant)['name']);
                                                    }
                                                }
                                                echo $restaurantName;
                                                ?>
                                            </td>
                                            <td>
                                                <?php 
                                                $branchName = 'N/A';
                                                if ($user['branch_id']) {
                                                    $branch = array_filter($branches, fn($b) => $b['id'] == $user['branch_id']);
                                                    if ($branch) {
                                                        $branchName = htmlspecialchars(reset($branch)['name']);
                                                    }
                                                }
                                                echo $branchName;
                                                ?>
                                            </td>
                                            <td>
                                                <?php if ($user['status'] == 1): ?>
                                                    <span class="badge badge-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="last-login">
                                                    <?php echo $user['last_login'] ? formatDate($user['last_login']) : 'Never'; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="user-actions">
                                                    <button class="btn btn-sm btn-outline" onclick="editUser(<?php echo $user['id']; ?>)" title="Edit User">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    
                                                    <?php if ($user['role_name'] !== 'super_admin'): ?>
                                                        <button class="btn btn-sm btn-warning" onclick="toggleUserStatus(<?php echo $user['id']; ?>, <?php echo $user['status']; ?>)" title="<?php echo $user['status'] == 1 ? 'Deactivate' : 'Activate'; ?>">
                                                            <i class="fas fa-<?php echo $user['status'] == 1 ? 'pause' : 'play'; ?>"></i>
                                                        </button>
                                                        
                                                        <button class="btn btn-sm btn-danger" onclick="deleteUser(<?php echo $user['id']; ?>)" title="Delete User">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Create User Modal -->
    <div class="modal" id="createModal">
        <div class="modal-backdrop"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create New User</h3>
                <button class="modal-close" onclick="closeModal('createModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="createForm" method="POST" action="users.php?action=create">
                    <div class="form-group">
                        <label class="form-label">Full Name *</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Email Address *</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Password *</label>
                        <input type="password" class="form-control" name="password" required>
                        <div class="form-text">Minimum 6 characters</div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" name="phone">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Role *</label>
                        <select class="form-select" name="role" required>
                            <option value="">Select Role</option>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo htmlspecialchars($role['name']); ?>"><?php echo htmlspecialchars($role['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Restaurant</label>
                        <select class="form-select" name="restaurant_id" id="createRestaurant">
                            <option value="">Select Restaurant</option>
                            <?php foreach ($restaurants as $restaurant): ?>
                                <option value="<?php echo $restaurant['id']; ?>"><?php echo htmlspecialchars($restaurant['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Branch</label>
                        <select class="form-select" name="branch_id" id="createBranch">
                            <option value="">Select Branch</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('createModal')">Cancel</button>
                <button class="btn btn-primary" onclick="submitCreateForm()">
                    <i class="fas fa-user-plus"></i>
                    Create User
                </button>
            </div>
        </div>
    </div>
    
    <!-- Edit User Modal -->
    <div class="modal" id="editModal">
        <div class="modal-backdrop"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit User</h3>
                <button class="modal-close" onclick="closeModal('editModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="editForm" method="POST" action="users.php?action=update">
                    <input type="hidden" name="user_id" id="editUserId">
                    
                    <div class="form-group">
                        <label class="form-label">Full Name *</label>
                        <input type="text" class="form-control" name="name" id="editName" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Email Address *</label>
                        <input type="email" class="form-control" name="email" id="editEmail" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" id="editPassword">
                        <div class="form-text">Leave blank to keep current password</div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" name="phone" id="editPhone">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Role *</label>
                        <select class="form-select" name="role" id="editRole" required>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo htmlspecialchars($role['name']); ?>"><?php echo htmlspecialchars($role['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Restaurant</label>
                        <select class="form-select" name="restaurant_id" id="editRestaurant">
                            <option value="">Select Restaurant</option>
                            <?php foreach ($restaurants as $restaurant): ?>
                                <option value="<?php echo $restaurant['id']; ?>"><?php echo htmlspecialchars($restaurant['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Branch</label>
                        <select class="form-select" name="branch_id" id="editBranch">
                            <option value="">Select Branch</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" id="editStatus">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('editModal')">Cancel</button>
                <button class="btn btn-primary" onclick="submitEditForm()">
                    <i class="fas fa-save"></i>
                    Update User
                </button>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/admin.js"></script>
    <script>
        // User management functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize user search
            const searchInput = document.getElementById('userSearch');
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
            
            // Initialize restaurant/branch dropdowns
            initializeRestaurantDropdowns();
        });
        
        function initializeRestaurantDropdowns() {
            const createRestaurant = document.getElementById('createRestaurant');
            const createBranch = document.getElementById('createBranch');
            const editRestaurant = document.getElementById('editRestaurant');
            const editBranch = document.getElementById('editBranch');
            
            // Create form dropdowns
            if (createRestaurant && createBranch) {
                createRestaurant.addEventListener('change', function() {
                    updateBranchDropdown(this.value, createBranch);
                });
            }
            
            // Edit form dropdowns
            if (editRestaurant && editBranch) {
                editRestaurant.addEventListener('change', function() {
                    updateBranchDropdown(this.value, editBranch);
                });
            }
        }
        
        function updateBranchDropdown(restaurantId, branchSelect) {
            branchSelect.innerHTML = '<option value="">Select Branch</option>';
            
            if (restaurantId) {
                // Fetch branches for selected restaurant
                fetch('../api/admin/index.php?endpoint=branches&restaurant_id=' + restaurantId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            data.data.forEach(branch => {
                                const option = document.createElement('option');
                                option.value = branch.id;
                                option.textContent = branch.name;
                                branchSelect.appendChild(option);
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching branches:', error);
                    });
            }
        }
        
        function showCreateModal() {
            document.getElementById('createModal').classList.add('active');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        
        function submitCreateForm() {
            const form = document.getElementById('createForm');
            if (validateForm('createForm')) {
                form.submit();
            }
        }
        
        function editUser(userId) {
            // Fetch user data
            fetch('../api/admin/index.php?endpoint=users&id=' + userId)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        const user = data.data;
                        
                        // Populate form fields
                        document.getElementById('editUserId').value = user.id;
                        document.getElementById('editName').value = user.name;
                        document.getElementById('editEmail').value = user.email;
                        document.getElementById('editPhone').value = user.phone || '';
                        document.getElementById('editRole').value = user.role_name;
                        document.getElementById('editRestaurant').value = user.restaurant_id || '';
                        document.getElementById('editBranch').value = user.branch_id || '';
                        document.getElementById('editStatus').value = user.status;
                        
                        // Update branch dropdown
                        if (user.restaurant_id) {
                            updateBranchDropdown(user.restaurant_id, document.getElementById('editBranch'));
                        }
                        
                        // Show modal
                        document.getElementById('editModal').classList.add('active');
                    } else {
                        showNotification('Failed to load user data', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error fetching user:', error);
                    showNotification('Network error. Please try again.', 'error');
                });
        }
        
        function submitEditForm() {
            const form = document.getElementById('editForm');
            if (validateForm('editForm')) {
                form.submit();
            }
        }
        
        function toggleUserStatus(userId, currentStatus) {
            const newStatus = currentStatus == 1 ? 0 : 1;
            const action = newStatus == 1 ? 'activate' : 'deactivate';
            
            confirmAction(`Are you sure you want to ${action} this user?`, () => {
                fetch('users.php?action=update', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `user_id=${userId}&status=${newStatus}`
                })
                .then(response => response.text())
                .then(() => {
                    showNotification(`User ${action}d successfully`, 'success');
                    setTimeout(() => location.reload(), 1500);
                })
                .catch(error => {
                    console.error('Toggle status error:', error);
                    showNotification('Network error. Please try again.', 'error');
                });
            });
        }
        
        function deleteUser(userId) {
            confirmAction('Are you sure you want to delete this user? This action cannot be undone.', () => {
                fetch('users.php?action=delete', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `user_id=${userId}`
                })
                .then(response => response.text())
                .then(() => {
                    showNotification('User deleted successfully', 'success');
                    setTimeout(() => location.reload(), 1500);
                })
                .catch(error => {
                    console.error('Delete error:', error);
                    showNotification('Network error. Please try again.', 'error');
                });
            });
        }
        
        function exportUsers() {
            // Create CSV content
            let csv = 'Name,Email,Role,Restaurant,Branch,Status,Last Login\n';
            
            document.querySelectorAll('.table tbody tr').forEach(row => {
                const cells = row.querySelectorAll('td');
                const name = cells[0].querySelector('.user-name').textContent;
                const email = cells[1].textContent;
                const role = cells[2].textContent;
                const restaurant = cells[3].textContent;
                const branch = cells[4].textContent;
                const status = cells[5].textContent;
                const lastLogin = cells[6].textContent;
                
                csv += `"${name}","${email}","${role}","${restaurant}","${branch}","${status}","${lastLogin}"\n`;
            });
            
            // Download CSV file
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'users_export.csv';
            a.click();
            window.URL.revokeObjectURL(url);
        }
        
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
        }
    </script>
    
    <style>
        /* User management specific styles */
        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .user-avatar-small {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #3498db;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        .user-details {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }
        
        .user-phone {
            font-size: 12px;
            color: #666;
        }
        
        .user-email {
            font-size: 14px;
            color: #666;
        }
        
        .last-login {
            font-size: 12px;
            color: #666;
        }
        
        .user-actions {
            display: flex;
            gap: 4px;
        }
        
        .modal-content {
            max-width: 600px;
        }
        
        @media (max-width: 768px) {
            .user-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            
            .user-actions {
                flex-direction: column;
            }
            
            .modal-content {
                margin: 20px;
                max-width: calc(100% - 40px);
            }
        }
    </style>
</body>
</html>