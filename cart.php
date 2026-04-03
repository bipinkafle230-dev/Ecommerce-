<?php
/**
 * NEON-X E-Commerce - Cart API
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
require_once '../classes/Cart.php';

try {
    $db = Database::connect();
    $auth = new Auth($db);

    // Check authentication
    if (!$auth->isAuthenticated()) {
        Response::error('Unauthorized', 401);
    }

    $user = $auth->getCurrentUser();
    $cart = new Cart($db, $user['id']);

    $method = $_SERVER['REQUEST_METHOD'];
    $path = parse_url($_GET['path'] ?? '', PHP_URL_PATH);
    $segments = array_filter(explode('/', $path));

    switch ($method) {
        case 'GET':
            handleGetRequest($segments, $cart);
            break;

        case 'POST':
            handlePostRequest($segments, $cart);
            break;

        case 'PUT':
            handlePutRequest($segments, $cart);
            break;

        case 'DELETE':
            handleDeleteRequest($segments, $cart);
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
function handleGetRequest($segments, $cart) {
    if (empty($segments)) {
        // Get cart
        $cartItems = $cart->getCart();
        $summary = $cart->getCartSummary();
        
        Response::success([
            'items' => $cartItems,
            'count' => count($cartItems),
            'summary' => $summary
        ]);

    } elseif ($segments[0] === 'count') {
        // Get cart count
        $count = $cart->getCartCount();
        Response::success(['count' => $count]);

    } elseif ($segments[0] === 'summary') {
        // Get cart summary with optional shipping and coupon
        $shippingMethod = $_GET['shipping'] ?? 'standard';
        $couponCode = $_GET['coupon'] ?? null;
        
        $summary = $cart->getCartSummary($shippingMethod, $couponCode);
        Response::success(['summary' => $summary]);

    } elseif ($segments[0] === 'saved') {
        // Get saved items
        $savedItems = $cart->getSavedItems();
        Response::success(['items' => $savedItems]);

    } else {
        Response::error('Invalid request', 400);
    }
}

/**
 * Handle POST requests
 */
function handlePostRequest($segments, $cart) {
    $data = json_decode(file_get_contents('php://input'), true);

    if ($segments[0] === 'add') {
        // Add item to cart
        if (!isset($data['product_id']) || !isset($data['quantity'])) {
            Response::error('Missing required fields', 400);
        }

        $quantity = $data['quantity'] ?? 1;
        $selectedOptions = $data['selected_options'] ?? [];

        $result = $cart->addItem($data['product_id'], $quantity, $selectedOptions);
        
        if ($result['success']) {
            Response::success($result, 201);
        } else {
            Response::error($result['message'], 400);
        }

    } elseif ($segments[0] === 'validate-coupon') {
        // Validate coupon code
        if (!isset($data['coupon_code'])) {
            Response::error('Coupon code required', 400);
        }

        $validation = $cart->validateCoupon($data['coupon_code']);
        
        if ($validation['valid']) {
            Response::success($validation);
        } else {
            Response::error($validation['message'], 400);
        }

    } elseif ($segments[0] === 'save') {
        // Save item for later
        if (!isset($data['cart_item_id'])) {
            Response::error('Cart item ID required', 400);
        }

        $cart->saveCartForLater($data['cart_item_id']);
        Response::success(['message' => 'Item saved for later']);

    } else {
        Response::error('Invalid request', 400);
    }
}

/**
 * Handle PUT requests
 */
function handlePutRequest($segments, $cart) {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_numeric($segments[0])) {
        Response::error('Invalid cart item ID', 400);
    }

    if (isset($segments[1]) && $segments[1] === 'quantity') {
        // Update quantity
        if (!isset($data['quantity'])) {
            Response::error('Quantity required', 400);
        }

        $result = $cart->updateQuantity($segments[0], $data['quantity']);
        
        if ($result['success']) {
            Response::success($result);
        } else {
            Response::error($result['message'], 400);
        }

    } elseif (isset($segments[1]) && $segments[1] === 'move-to-cart') {
        // Move saved item back to cart
        $cart->moveToCart($segments[0]);
        Response::success(['message' => 'Item moved to cart']);

    } else {
        Response::error('Invalid request', 400);
    }
}

/**
 * Handle DELETE requests
 */
function handleDeleteRequest($segments, $cart) {
    if (!is_numeric($segments[0])) {
        Response::error('Invalid cart item ID', 400);
    }

    $result = $cart->removeItem($segments[0]);
    Response::success($result);
}
?>
