<?php
require_once 'config/config.php';
require_once 'includes/database.php';

$db = Database::getInstance();

// Check if admin user exists
$user = $db->fetch("SELECT u.*, r.name as role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.email = ?", ['admin@qrmenu.com']);

if ($user) {
    echo "Admin user found:\n";
    echo "Name: " . $user['name'] . "\n";
    echo "Email: " . $user['email'] . "\n";
    echo "Role: " . $user['role_name'] . "\n";
    echo "Status: " . $user['status'] . "\n";
} else {
    echo "Admin user not found. Creating one...\n";
    
    // Get super_admin role
    $role = $db->fetch("SELECT id FROM roles WHERE name = 'super_admin'");
    if ($role) {
        $db->insert('users', [
            'email' => 'admin@qrmenu.com',
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'name' => 'Super Admin',
            'role_id' => $role['id'],
            'status' => 1
        ]);
        echo "Admin user created successfully!\n";
    } else {
        echo "Super admin role not found. Please initialize the database first.\n";
    }
}

// Check roles
$roles = $db->fetchAll("SELECT * FROM roles");
echo "\nAvailable roles:\n";
foreach ($roles as $role) {
    echo "- " . $role['name'] . ": " . $role['description'] . "\n";
}
?>