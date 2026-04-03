<?php
/**
 * NEON-X E-Commerce - Products API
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
require_once '../classes/Product.php';

try {
    $db = Database::connect();
    $product = new Product($db);
    $auth = new Auth($db);

    $method = $_SERVER['REQUEST_METHOD'];
    $path = parse_url($_GET['path'] ?? '', PHP_URL_PATH);
    $segments = array_filter(explode('/', $path));

    switch ($method) {
        case 'GET':
            handleGetRequest($segments, $product);
            break;

        case 'POST':
            handlePostRequest($segments, $auth, $product);
            break;

        case 'PUT':
            handlePutRequest($segments, $auth, $product);
            break;

        case 'DELETE':
            handleDeleteRequest($segments, $auth, $product);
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
function handleGetRequest($segments, $product) {
    if (empty($segments)) {
        // Get all products with filters
        $filters = [
            'category_id' => $_GET['category_id'] ?? null,
            'search' => $_GET['search'] ?? null,
            'min_price' => $_GET['min_price'] ?? null,
            'max_price' => $_GET['max_price'] ?? null,
            'sort_by' => $_GET['sort_by'] ?? 'created_at',
            'sort_order' => $_GET['sort_order'] ?? 'DESC',
            'page' => (int)($_GET['page'] ?? 1),
            'limit' => (int)($_GET['limit'] ?? 12)
        ];

        // Remove null filters
        $filters = array_filter($filters, function($v) { return $v !== null; });

        $products = $product->getAllProducts($filters);
        Response::success([
            'products' => $products,
            'page' => $filters['page'],
            'limit' => $filters['limit']
        ]);
    } elseif ($segments[0] === 'featured') {
        // Get featured products
        $limit = (int)($_GET['limit'] ?? 8);
        $featured = $product->getFeaturedProducts($limit);
        Response::success(['products' => $featured]);

    } elseif ($segments[0] === 'category' && isset($segments[1])) {
        // Get products by category
        $limit = (int)($_GET['limit'] ?? ITEMS_PER_PAGE);
        $products = $product->getByCategory($segments[1], $limit);
        Response::success(['products' => $products]);

    } elseif ($segments[0] === 'search' && isset($segments[1])) {
        // Search products
        $limit = (int)($_GET['limit'] ?? ITEMS_PER_PAGE);
        $products = $product->searchProducts($segments[1], $limit);
        Response::success(['products' => $products]);

    } elseif ($segments[0] === 'related' && isset($segments[1])) {
        // Get related products
        $limit = (int)($_GET['limit'] ?? 4);
        $related = $product->getRelatedProducts($segments[1], $limit);
        Response::success(['products' => $related]);

    } elseif (is_numeric($segments[0])) {
        // Get single product
        $productData = $product->getProductById($segments[0]);
        if (!$productData) {
            Response::error('Product not found', 404);
        }

        // Get reviews if requested
        if (isset($_GET['include_reviews']) && $_GET['include_reviews'] == '1') {
            $productData['reviews'] = $product->getProductReviews($segments[0]);
        }

        // Get related products if requested
        if (isset($_GET['include_related']) && $_GET['include_related'] == '1') {
            $productData['related'] = $product->getRelatedProducts($segments[0]);
        }

        Response::success(['product' => $productData]);

    } else {
        Response::error('Invalid request', 400);
    }
}

/**
 * Handle POST requests
 */
function handlePostRequest($segments, $auth, $product) {
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($segments)) {
        // Create new product (Admin only)
        if (!$auth->isAdmin()) {
            Response::error('Unauthorized', 401);
        }

        if (!isset($data['name']) || !isset($data['price'])) {
            Response::error('Missing required fields', 400);
        }

        $id = $product->createProduct($data);
        Response::success(['id' => $id, 'message' => 'Product created'], 201);

    } elseif ($segments[0] === 'review' && isset($segments[1])) {
        // Add product review
        if (!$auth->isAuthenticated()) {
            Response::error('Unauthorized', 401);
        }

        if (!isset($data['rating']) || !isset($data['comment'])) {
            Response::error('Missing required fields', 400);
        }

        $userId = $auth->getCurrentUser()['id'];
        $product->addReview(
            $segments[1],
            $userId,
            $data['rating'],
            $data['title'] ?? 'No title',
            $data['comment']
        );

        Response::success(['message' => 'Review submitted'], 201);

    } else {
        Response::error('Invalid request', 400);
    }
}

/**
 * Handle PUT requests
 */
function handlePutRequest($segments, $auth, $product) {
    if (!$auth->isAdmin()) {
        Response::error('Unauthorized', 401);
    }

    if (!is_numeric($segments[0])) {
        Response::error('Invalid product ID', 400);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    if (isset($segments[1]) && $segments[1] === 'inventory') {
        // Update inventory
        if (!isset($data['quantity']) || !isset($data['reason'])) {
            Response::error('Missing required fields', 400);
        }

        $product->updateInventory($segments[0], $data['quantity'], $data['reason']);
        Response::success(['message' => 'Inventory updated']);

    } else {
        // Update product
        if (!isset($data['name']) || !isset($data['price'])) {
            Response::error('Missing required fields', 400);
        }

        $product->updateProduct($segments[0], $data);
        Response::success(['message' => 'Product updated']);
    }
}

/**
 * Handle DELETE requests
 */
function handleDeleteRequest($segments, $auth, $product) {
    if (!$auth->isAdmin()) {
        Response::error('Unauthorized', 401);
    }

    if (!is_numeric($segments[0])) {
        Response::error('Invalid product ID', 400);
    }

    $product->deleteProduct($segments[0]);
    Response::success(['message' => 'Product deleted']);
}
?>
