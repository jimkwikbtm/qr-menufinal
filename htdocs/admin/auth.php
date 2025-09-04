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

// Check if this is an AJAX request or form submission
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

class AdminAuth {
    private $auth;
    private $utils;

    public function __construct() {
        $this->auth = Auth::getInstance();
        $this->utils = new Utils();
    }

    public function handleRequest() {
        $method = $_SERVER['REQUEST_METHOD'];
        
        switch ($method) {
            case 'POST':
                $this->handleLogin();
                break;
            case 'GET':
                $this->handleCheck();
                break;
            default:
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                    exit;
                } else {
                    header('Location: index.php');
                    exit;
                }
        }
    }

    private function handleLogin() {
        global $isAjax;
        
        // Get data from JSON or POST form data
        if ($isAjax) {
            $data = json_decode(file_get_contents('php://input'), true);
        } else {
            $data = $_POST;
        }
        
        if (!$data) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Invalid request data']);
                exit;
            } else {
                $this->redirectWithError('Invalid request data');
            }
        }

        $required = ['email', 'password'];
        $errors = $this->utils->validateRequired($data, $required);
        
        if (!empty($errors)) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
                exit;
            } else {
                $this->redirectWithError(implode(', ', $errors));
            }
        }

        $email = $this->utils->sanitizeInput($data['email']);
        $password = $data['password'];

        if (!$this->utils->validateEmail($email)) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Invalid email format']);
                exit;
            } else {
                $this->redirectWithError('Invalid email format');
            }
        }

        $result = $this->auth->login($email, $password);
        
        if ($result['success']) {
            // Check if user has admin access
            $user = $result['user'];
            $adminRoles = ['super_admin', 'restaurant_owner', 'manager', 'branch_manager', 'chef', 'waiter', 'restaurant_staff'];
            
            if (!in_array($user['role_name'], $adminRoles)) {
                $this->auth->logout();
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'Access denied. Admin privileges required.']);
                    exit;
                } else {
                    $this->redirectWithError('Access denied. Admin privileges required.');
                }
            }

            // Set admin-specific session variables
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_role'] = $user['role_name'];
            $_SESSION['admin_last_activity'] = time();

            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'Login successful',
                    'redirect' => $this->getRedirectUrl($user['role_name'])
                ]);
                exit;
            } else {
                // For form submissions, redirect directly
                header('Location: ' . $this->getRedirectUrl($user['role_name']));
                exit;
            }
        } else {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $result['message']]);
                exit;
            } else {
                $this->redirectWithError($result['message']);
            }
        }
    }

    private function handleCheck() {
        global $isAjax;
        
        $isLoggedIn = $this->auth->isLoggedIn() && isset($_SESSION['admin_logged_in']);
        
        if ($isLoggedIn) {
            $currentUser = $this->auth->getCurrentUser();
            if ($isAjax) {
                $this->utils->jsonResponse([
                    'success' => true,
                    'authenticated' => true,
                    'user' => $currentUser
                ]);
            } else {
                // For non-AJAX requests, redirect to appropriate dashboard
                if ($currentUser && isset($currentUser['role'])) {
                    header('Location: ' . $this->getRedirectUrl($currentUser['role']));
                    exit;
                }
            }
        } else {
            if ($isAjax) {
                $this->utils->jsonResponse([
                    'success' => true,
                    'authenticated' => false
                ]);
            } else {
                header('Location: index.php');
                exit;
            }
        }
    }

    private function getRedirectUrl($role) {
        switch ($role) {
            case 'super_admin':
                return 'superadmin/dashboard.php';
            case 'restaurant_owner':
                return 'owner/dashboard.php';
            case 'manager':
                return 'manager/dashboard.php';
            case 'branch_manager':
                return 'branch_manager/dashboard.php';
            case 'chef':
                return 'chef/dashboard.php';
            case 'waiter':
                return 'waiter/dashboard.php';
            case 'restaurant_staff':
                return 'restaurant_staff/dashboard.php';
            default:
                return 'dashboard.php';
        }
    }

    private function redirectWithError($message) {
        // Store error in session and redirect back to login
        $_SESSION['login_error'] = $message;
        header('Location: index.php');
        exit;
    }
}

// Handle the request
$adminAuth = new AdminAuth();
$adminAuth->handleRequest();
?>