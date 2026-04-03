<?php
/**
 * NEON-X E-Commerce - Configuration & Constants
 */

// Settings
define('SITE_NAME', 'NEON-X');
define('SITE_URL', 'http://localhost/ecommerce/');
define('API_URL', SITE_URL . 'api/');

// Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'neon_x_ecommerce');
define('DB_USER', 'root');
define('DB_PASS', '');

// Security
define('JWT_SECRET', 'your_jwt_secret_key_change_this_in_production');
define('JWT_ALGO', 'HS256');
define('JWT_EXPIRE', 86400 * 7); // 7 days

// Payment Gateways
define('ESEWA_MERCHANT_CODE', 'EPAYTEST'); // Change in production
define('ESEWA_MERCHANT_URL', 'https://uat.esewa.com.np/epay/main');
define('ESEWA_VERIFY_URL', 'https://uat.esewa.com.np/epay/transrec');

define('KHALTI_PUBLIC_KEY', 'test_public_key_here'); // Change in production
define('KHALTI_SECRET_KEY', 'test_secret_key_here');
define('KHALTI_PAYMENT_URL', 'https://khalti.com/api/v2/payment/initiate/');
define('KHALTI_VERIFY_URL', 'https://khalti.com/api/v2/payment/verify/');

define('GOOGLE_PAY_MERCHANT_ID', 'your_merchant_id');

// Email Settings
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USER', 'your_email@gmail.com');
define('MAIL_PASS', 'your_app_password');
define('MAIL_FROM', 'noreply@neon-x.com');
define('MAIL_FROM_NAME', 'NEON-X Support');

// Pagination
define('ITEMS_PER_PAGE', 12);

// Upload paths
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('PRODUCT_IMAGES', UPLOAD_DIR . 'products/');
define('USER_AVATARS', UPLOAD_DIR . 'avatars/');

// File upload limits
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// Error messages
define('ERROR_INVALID_EMAIL', 'Invalid email format');
define('ERROR_USER_EXISTS', 'User already exists');
define('ERROR_INVALID_CREDENTIALS', 'Invalid email or password');
define('ERROR_UNAUTHORIZED', 'Unauthorized access');
define('SUCCESS_OPERATION', 'Operation completed successfully');

// API Response handler
class Response {
    public static function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function success($message, $data = null, $statusCode = 200) {
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data
        ];
        self::json($response, $statusCode);
    }

    public static function error($message, $errors = null, $statusCode = 400) {
        $response = [
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ];
        self::json($response, $statusCode);
    }
}

// CORS headers
header('Access-Control-Allow-Origin: ' . SITE_URL);
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Set timezone
date_default_timezone_set('UTC');
?>
