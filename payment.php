<?php
/**
 * NEON-X E-Commerce - Payment API
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/config.php';
require_once '../config/Database.php';
require_once '../classes/Auth.php';
require_once '../classes/Payment.php';

try {
    $db = Database::connect();
    $auth = new Auth($db);

    // Check authentication (except for verification endpoints)
    $path = parse_url($_GET['path'] ?? '', PHP_URL_PATH);
    $segments = array_filter(explode('/', $path));
    
    if (!($segments[0] === 'verify')) {
        if (!$auth->isAuthenticated()) {
            Response::error('Unauthorized', 401);
        }
    }

    $payment = new Payment($db);
    $method = $_SERVER['REQUEST_METHOD'];

    switch ($method) {
        case 'GET':
            handleGetRequest($segments, $payment);
            break;

        case 'POST':
            handlePostRequest($segments, $payment);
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
function handleGetRequest($segments, $payment) {
    if ($segments[0] === 'transaction' && is_numeric($segments[1])) {
        // Get payment transaction
        $transaction = $payment->getTransaction($segments[1]);
        
        if (!$transaction) {
            Response::error('Transaction not found', 404);
        }

        Response::success(['transaction' => $transaction]);

    } else {
        Response::error('Invalid request', 400);
    }
}

/**
 * Handle POST requests
 */
function handlePostRequest($segments, $payment) {
    $data = json_decode(file_get_contents('php://input'), true);

    if ($segments[0] === 'esewa') {
        handleESewaPayment($segments, $data, $payment);

    } elseif ($segments[0] === 'khalti') {
        handleKhaltiPayment($segments, $data, $payment);

    } elseif ($segments[0] === 'google-pay') {
        handleGooglePayPayment($segments, $data, $payment);

    } elseif ($segments[0] === 'stripe') {
        handleStripePayment($segments, $data, $payment);

    } elseif ($segments[0] === 'verify') {
        handlePaymentVerification($segments, $data, $payment);

    } elseif ($segments[0] === 'refund') {
        handleRefund($segments, $data, $payment);

    } else {
        Response::error('Invalid payment gateway', 400);
    }
}

/**
 * Handle eSewa payment
 */
function handleESewaPayment($segments, $data, $payment) {
    if (!isset($data['order_id'])) {
        Response::error('Order ID required', 400);
    }

    $result = $payment->initiateESewaPayment($data['order_id'], $data['return_url'] ?? null);
    
    if ($result['success']) {
        Response::success($result);
    } else {
        Response::error($result['message'], 400);
    }
}

/**
 * Handle Khalti payment
 */
function handleKhaltiPayment($segments, $data, $payment) {
    if (!isset($data['order_id'])) {
        Response::error('Order ID required', 400);
    }

    $result = $payment->initiateKhaltiPayment($data['order_id'], $data['return_url'] ?? null);
    
    if ($result['success']) {
        Response::success($result);
    } else {
        Response::error($result['message'], 400);
    }
}

/**
 * Handle Google Pay payment
 */
function handleGooglePayPayment($segments, $data, $payment) {
    if (!isset($data['order_id'])) {
        Response::error('Order ID required', 400);
    }

    $result = $payment->initiateGooglePayPayment($data['order_id']);
    
    if ($result['success']) {
        Response::success($result);
    } else {
        Response::error($result['message'], 400);
    }
}

/**
 * Handle Stripe payment
 */
function handleStripePayment($segments, $data, $payment) {
    if (!isset($data['order_id'])) {
        Response::error('Order ID required', 400);
    }

    $result = $payment->initiateStripePayment($data['order_id']);
    
    if ($result['success']) {
        Response::success($result);
    } else {
        Response::error($result['message'], 400);
    }
}

/**
 * Handle payment verification
 */
function handlePaymentVerification($segments, $data, $payment) {
    if (empty($segments[1])) {
        Response::error('Payment gateway required', 400);
    }

    $gateway = $segments[1];

    if ($gateway === 'esewa') {
        if (!isset($data['transaction_id'])) {
            Response::error('Transaction ID required', 400);
        }

        $result = $payment->verifyESewaPayment($data['transaction_id']);
        
        if ($result['success']) {
            Response::success($result);
        } else {
            Response::error($result['message'], 400);
        }

    } elseif ($gateway === 'khalti') {
        if (!isset($data['transaction_id']) || !isset($data['token'])) {
            Response::error('Transaction ID and token required', 400);
        }

        $result = $payment->verifyKhaltiPayment($data['transaction_id'], $data['token']);
        
        if ($result['success']) {
            Response::success($result);
        } else {
            Response::error($result['message'], 400);
        }

    } elseif ($gateway === 'google-pay') {
        if (!isset($data['token']) || !isset($data['order_id'])) {
            Response::error('Token and order ID required', 400);
        }

        $result = $payment->verifyGooglePayToken($data['token'], $data['order_id']);
        
        if ($result['success']) {
            Response::success($result);
        } else {
            Response::error($result['message'], 400);
        }

    } else {
        Response::error('Invalid payment gateway', 400);
    }
}

/**
 * Handle refund
 */
function handleRefund($segments, $data, $payment) {
    if (!isset($data['order_id'])) {
        Response::error('Order ID required', 400);
    }

    $result = $payment->processRefund($data['order_id']);
    
    if ($result['success']) {
        Response::success($result);
    } else {
        Response::error($result['message'], 400);
    }
}
?>
