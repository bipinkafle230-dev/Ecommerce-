<?php
/**
 * NEON-X E-Commerce - Orders API
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/config.php';
require_once '../config/Database.php';
require_once '../classes/Auth.php';
require_once '../classes/Order.php';
require_once '../classes/Cart.php';

try {
    $db = Database::connect();
    $auth = new Auth($db);

    // Check authentication
    if (!$auth->isAuthenticated()) {
        Response::error('Unauthorized', 401);
    }

    $user = $auth->getCurrentUser();
    $order = new Order($db, $user['id']);

    $method = $_SERVER['REQUEST_METHOD'];
    $path = parse_url($_GET['path'] ?? '', PHP_URL_PATH);
    $segments = array_filter(explode('/', $path));

    switch ($method) {
        case 'GET':
            handleGetRequest($segments, $order, $auth);
            break;

        case 'POST':
            handlePostRequest($segments, $order);
            break;

        case 'PUT':
            handlePutRequest($segments, $order, $auth);
            break;

        case 'DELETE':
            handleDeleteRequest($segments, $order);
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
function handleGetRequest($segments, $order, $auth) {
    if (empty($segments)) {
        // Get user orders
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 10);
        
        $orders = $order->getUserOrders($limit, $page);
        $count = $order->getOrderCount();

        Response::success([
            'orders' => $orders,
            'total' => $count,
            'page' => $page,
            'limit' => $limit
        ]);

    } elseif (is_numeric($segments[0])) {
        // Get order details
        $orderDetails = $order->getOrderDetails($segments[0]);
        
        if (!$orderDetails) {
            Response::error('Order not found', 404);
        }

        Response::success(['order' => $orderDetails]);

    } elseif ($segments[0] === 'stats') {
        // Get order statistics
        if (!$auth->isAdmin()) {
            Response::error('Unauthorized', 401);
        }

        $stats = $order->getAllOrders([], 1, 1);
        Response::success(['statistics' => $stats]);

    } else {
        Response::error('Invalid request', 400);
    }
}

/**
 * Handle POST requests
 */
function handlePostRequest($segments, $order) {
    $data = json_decode(file_get_contents('php://input'), true);

    if ($segments[0] === 'create') {
        // Create order from cart
        if (!isset($data['shipping_address']) || !isset($data['payment_method'])) {
            Response::error('Missing required fields', 400);
        }

        $shippingAddress = $data['shipping_address'];
        $billingAddress = $data['billing_address'] ?? $shippingAddress;
        $shippingMethod = $data['shipping_method'] ?? 'standard';
        $paymentMethod = $data['payment_method'];
        $couponCode = $data['coupon_code'] ?? null;

        $result = $order->createFromCart(
            $shippingAddress,
            $billingAddress,
            $shippingMethod,
            $paymentMethod,
            $couponCode
        );

        if ($result['success']) {
            Response::success($result, 201);
        } else {
            Response::error($result['message'], 400);
        }

    } elseif ($segments[0] === 'return' && is_numeric($segments[1])) {
        // Initiate return
        if (!isset($data['reason'])) {
            Response::error('Return reason required', 400);
        }

        $result = $order->initiateReturn($segments[1], $data['reason'], $data['items'] ?? null);
        
        if ($result['success']) {
            Response::success($result);
        } else {
            Response::error($result['message'], 400);
        }

    } else {
        Response::error('Invalid request', 400);
    }
}

/**
 * Handle PUT requests
 */
function handlePutRequest($segments, $order, $auth) {
    if (!is_numeric($segments[0])) {
        Response::error('Invalid order ID', 400);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    if ($segments[1] === 'status') {
        // Update order status (Admin only)
        if (!$auth->isAdmin()) {
            Response::error('Unauthorized', 401);
        }

        if (!isset($data['status'])) {
            Response::error('Status required', 400);
        }

        $result = $order->updateStatus($segments[0], $data['status']);
        Response::success($result);

    } else {
        Response::error('Invalid request', 400);
    }
}

/**
 * Handle DELETE requests
 */
function handleDeleteRequest($segments, $order) {
    if (!is_numeric($segments[0])) {
        Response::error('Invalid order ID', 400);
    }

    $result = $order->cancelOrder($segments[0]);
    
    if ($result['success']) {
        Response::success($result);
    } else {
        Response::error($result['message'], 400);
    }
}
?>
