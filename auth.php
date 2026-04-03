<?php
/**
 * NEON-X E-Commerce - Auth API
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/config.php';
require_once '../config/Database.php';
require_once '../classes/Auth.php';

try {
    $db = Database::connect();
    $auth = new Auth($db);

    $method = $_SERVER['REQUEST_METHOD'];
    $path = parse_url($_GET['path'] ?? '', PHP_URL_PATH);
    $segments = array_filter(explode('/', $path));

    switch ($method) {
        case 'GET':
            handleGetRequest($segments, $auth);
            break;

        case 'POST':
            handlePostRequest($segments, $auth);
            break;

        default:
            Response::error('Method not allowed', 405);
    }

} catch (Exception $e) {
    Response::error($e->getMessage(), 500);
}

/**
 * Handle GET requests
 */
function handleGetRequest($segments, $auth) {
    if ($segments[0] === 'me') {
        // Get current user
        if (!$auth->isAuthenticated()) {
            Response::error('Unauthorized', 401);
        }

        $user = $auth->getCurrentUser();
        Response::success(['user' => $user]);

    } elseif ($segments[0] === 'verify-token') {
        // Verify token
        $token = $_GET['token'] ?? null;
        
        if (!$token) {
            Response::error('Token required', 400);
        }

        $verified = $auth->verifyToken($token);
        
        if ($verified) {
            Response::success(['valid' => true, 'user' => $verified]);
        } else {
            Response::error('Invalid token', 401);
        }

    } else {
        Response::error('Invalid request', 400);
    }
}

/**
 * Handle POST requests
 */
function handlePostRequest($segments, $auth) {
    $data = json_decode(file_get_contents('php://input'), true);

    if ($segments[0] === 'register') {
        handleRegister($data, $auth);

    } elseif ($segments[0] === 'login') {
        handleLogin($data, $auth);

    } elseif ($segments[0] === 'logout') {
        handleLogout();

    } elseif ($segments[0] === 'refresh-token') {
        handleRefreshToken($data, $auth);

    } elseif ($segments[0] === 'change-password') {
        handleChangePassword($data, $auth);

    } elseif ($segments[0] === 'forgot-password') {
        handleForgotPassword($data, $auth);

    } elseif ($segments[0] === 'reset-password') {
        handleResetPassword($data, $auth);

    } else {
        Response::error('Invalid request', 400);
    }
}

/**
 * Handle user registration
 */
function handleRegister($data, $auth) {
    // Validate input
    if (!isset($data['email']) || !isset($data['password']) || !isset($data['first_name'])) {
        Response::error('Missing required fields', 400);
    }

    // Simple email validation
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        Response::error('Invalid email format', 400);
    }

    // Password validation
    if (strlen($data['password']) < 8) {
        Response::error('Password must be at least 8 characters', 400);
    }

    // Attempt registration
    $result = $auth->register(
        $data['email'],
        $data['password'],
        $data['first_name'],
        $data['last_name'] ?? '',
        $data['phone'] ?? ''
    );

    if ($result['success']) {
        Response::success([
            'message' => 'Registration successful',
            'user' => $result['user'],
            'token' => $result['token']
        ], 201);
    } else {
        Response::error($result['message'], 400);
    }
}

/**
 * Handle user login
 */
function handleLogin($data, $auth) {
    // Validate input
    if (!isset($data['email']) || !isset($data['password'])) {
        Response::error('Email and password required', 400);
    }

    // Attempt login
    $result = $auth->login($data['email'], $data['password']);

    if ($result['success']) {
        Response::success([
            'message' => 'Login successful',
            'user' => $result['user'],
            'token' => $result['token'],
            'expires_in' => 86400 // 24 hours
        ]);
    } else {
        Response::error($result['message'], 401);
    }
}

/**
 * Handle logout
 */
function handleLogout() {
    // Clear session on client side via token invalidation
    // In a real app, you'd maintain a token blacklist
    Response::success(['message' => 'Logged out successfully']);
}

/**
 * Handle token refresh
 */
function handleRefreshToken($data, $auth) {
    if (!isset($data['token'])) {
        Response::error('Token required', 400);
    }

    // Verify existing token
    $user = $auth->verifyToken($data['token']);
    
    if (!$user) {
        Response::error('Invalid token', 401);
    }

    // Generate new token
    $newToken = $auth->generateToken($user);

    Response::success([
        'token' => $newToken,
        'expires_in' => 86400
    ]);
}

/**
 * Handle password change
 */
function handleChangePassword($data, $auth) {
    if (!$auth->isAuthenticated()) {
        Response::error('Unauthorized', 401);
    }

    if (!isset($data['current_password']) || !isset($data['new_password'])) {
        Response::error('Missing required fields', 400);
    }

    $user = $auth->getCurrentUser();
    $result = $auth->changePassword($user['id'], $data['current_password'], $data['new_password']);

    if ($result['success']) {
        Response::success(['message' => 'Password changed successfully']);
    } else {
        Response::error($result['message'], 400);
    }
}

/**
 * Handle forgot password
 */
function handleForgotPassword($data, $auth) {
    if (!isset($data['email'])) {
        Response::error('Email required', 400);
    }

    $result = $auth->forgotPassword($data['email']);

    // Always return success for security reasons
    Response::success(['message' => 'Check your email for password reset instructions']);
}

/**
 * Handle password reset
 */
function handleResetPassword($data, $auth) {
    if (!isset($data['token']) || !isset($data['new_password'])) {
        Response::error('Token and new password required', 400);
    }

    // Validate reset token
    $user = $auth->verifyToken($data['token']);
    
    if (!$user) {
        Response::error('Invalid reset token', 401);
    }

    $result = $auth->resetPassword($user['id'], $data['new_password']);

    if ($result['success']) {
        Response::success(['message' => 'Password reset successfully']);
    } else {
        Response::error($result['message'], 400);
    }
}
?>
