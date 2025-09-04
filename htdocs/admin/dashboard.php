<?php
// Define admin root path
define('ADMIN_ROOT', dirname(__FILE__));

require_once __DIR__ . '/../config/config.php';
require_once APP_ROOT . '/includes/auth.php';
require_once APP_ROOT . '/includes/utils.php';

// Fix for Shared Hosting Session Path
$session_path = APP_ROOT . '/cache/sessions';
if (!is_dir($session_path)) {
    mkdir($session_path, 0755, true);
}
ini_set('session.save_path', $session_path);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
$auth = Auth::getInstance();
if (!$auth->isLoggedIn()) {
    header('Location: index.php');
    exit;
}

// Check if user has admin access
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

// Get current user
$currentUser = $auth->getCurrentUser();
if (!$currentUser) {
    header('Location: index.php');
    exit;
}

// Update last activity
$_SESSION['admin_last_activity'] = time();

// Redirect based on role
$role = $currentUser['role'];
switch ($role) {
    case 'super_admin':
        header('Location: superadmin/dashboard.php');
        break;
    case 'restaurant_owner':
        header('Location: owner/dashboard.php');
        break;
    case 'manager':
        header('Location: manager/dashboard.php');
        break;
    case 'branch_manager':
        header('Location: branch_manager/dashboard.php');
        break;
    case 'chef':
        header('Location: chef/dashboard.php');
        break;
    case 'waiter':
        header('Location: waiter/dashboard.php');
        break;
    case 'restaurant_staff':
        header('Location: restaurant_staff/dashboard.php');
        break;
    default:
        // If role is not recognized, redirect to login
        header('Location: index.php');
        break;
}
exit;
?>