<?php
/**
 * NEON-X E-Commerce - User API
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
require_once '../classes/User.php';

try {
    $db = Database::connect();
    $auth = new Auth($db);

    // Check authentication
    if (!$auth->isAuthenticated()) {
        Response::error('Unauthorized', 401);
    }

    $user = new User($db);
    $currentUser = $auth->getCurrentUser();

    $method = $_SERVER['REQUEST_METHOD'];
    $path = parse_url($_GET['path'] ?? '', PHP_URL_PATH);
    $segments = array_filter(explode('/', $path));

    switch ($method) {
        case 'GET':
            handleGetRequest($segments, $currentUser, $user, $auth);
            break;

        case 'POST':
            handlePostRequest($segments, $currentUser, $user);
            break;

        case 'PUT':
            handlePutRequest($segments, $currentUser, $user);
            break;

        case 'DELETE':
            handleDeleteRequest($segments, $currentUser, $user);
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
function handleGetRequest($segments, $currentUser, $user, $auth) {
    if (empty($segments) || $segments[0] === 'profile') {
        // Get user profile
        $profile = $user->getProfile($currentUser['id']);
        Response::success(['profile' => $profile]);

    } elseif ($segments[0] === 'addresses') {
        // Get user addresses
        $addresses = $user->getAddresses($currentUser['id']);
        Response::success(['addresses' => $addresses]);

    } elseif ($segments[0] === 'default-address') {
        // Get default address
        $address = $user->getDefaultAddress($currentUser['id']);
        Response::success(['address' => $address]);

    } elseif ($segments[0] === 'wishlist') {
        // Get wishlist
        $limit = (int)($_GET['limit'] ?? 20);
        $wishlist = $user->getWishlist($currentUser['id'], $limit);
        Response::success(['wishlist' => $wishlist]);

    } elseif ($segments[0] === 'preferences') {
        // Get preferences
        $preferences = $user->getPreferences($currentUser['id']);
        Response::success(['preferences' => $preferences]);

    } elseif ($segments[0] === 'activity') {
        // Get activity
        $limit = (int)($_GET['limit'] ?? 10);
        $activity = $user->getActivity($currentUser['id'], $limit);
        Response::success(['activity' => $activity]);

    } elseif ($segments[0] === 'reviews') {
        // Get user reviews
        $limit = (int)($_GET['limit'] ?? 10);
        $reviews = $user->getUserReviews($currentUser['id'], $limit);
        Response::success(['reviews' => $reviews]);

    } elseif ($segments[0] === 'wishlist' && $segments[1] === 'check' && is_numeric($segments[2])) {
        // Check if product in wishlist
        $inWishlist = $user->isInWishlist($currentUser['id'], $segments[2]);
        Response::success(['in_wishlist' => $inWishlist]);

    } else {
        Response::error('Invalid request', 400);
    }
}

/**
 * Handle POST requests
 */
function handlePostRequest($segments, $currentUser, $user) {
    $data = json_decode(file_get_contents('php://input'), true);

    if ($segments[0] === 'addresses' && $segments[1] === 'add') {
        // Add address
        if (!isset($data['street']) || !isset($data['city'])) {
            Response::error('Missing required fields', 400);
        }

        $result = $user->addAddress($currentUser['id'], $data);
        
        if ($result['success']) {
            Response::success($result, 201);
        } else {
            Response::error($result['message'], 400);
        }

    } elseif ($segments[0] === 'wishlist' && $segments[1] === 'add' && is_numeric($segments[2])) {
        // Add to wishlist
        $result = $user->addToWishlist($currentUser['id'], $segments[2]);
        
        if ($result['success']) {
            Response::success($result, 201);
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
function handlePutRequest($segments, $currentUser, $user) {
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($segments) || $segments[0] === 'profile') {
        // Update profile
        $result = $user->updateProfile($currentUser['id'], $data);
        
        if ($result['success']) {
            Response::success($result);
        } else {
            Response::error($result['message'], 400);
        }

    } elseif ($segments[0] === 'avatar') {
        // Update avatar
        if (!isset($data['avatar_url'])) {
            Response::error('Avatar URL required', 400);
        }

        $result = $user->updateAvatar($currentUser['id'], $data['avatar_url']);
        Response::success($result);

    } elseif ($segments[0] === 'addresses' && is_numeric($segments[1])) {
        // Update address
        $result = $user->updateAddress($currentUser['id'], $segments[1], $data);
        
        if ($result['success']) {
            Response::success($result);
        } else {
            Response::error($result['message'], 400);
        }

    } elseif ($segments[0] === 'preferences') {
        // Update preferences
        $result = $user->updatePreferences($currentUser['id'], $data);
        Response::success($result);

    } else {
        Response::error('Invalid request', 400);
    }
}

/**
 * Handle DELETE requests
 */
function handleDeleteRequest($segments, $currentUser, $user) {
    if ($segments[0] === 'addresses' && is_numeric($segments[1])) {
        // Delete address
        $result = $user->deleteAddress($currentUser['id'], $segments[1]);
        
        if ($result['success']) {
            Response::success($result);
        } else {
            Response::error($result['message'], 400);
        }

    } elseif ($segments[0] === 'wishlist' && is_numeric($segments[1])) {
        // Remove from wishlist
        $result = $user->removeFromWishlist($currentUser['id'], $segments[1]);
        
        if ($result['success']) {
            Response::success($result);
        } else {
            Response::error($result['message'], 400);
        }

    } elseif ($segments[0] === 'account') {
        // Delete account (with confirmation token)
        if (!isset($_POST['confirm']) || $_POST['confirm'] !== 'delete') {
            Response::error('Account deletion not confirmed', 400);
        }

        $result = $user->deleteAccount($currentUser['id']);
        
        if ($result['success']) {
            Response::success($result);
        } else {
            Response::error($result['message'], 400);
        }

    } else {
        Response::error('Invalid request', 400);
    }
}
?>
