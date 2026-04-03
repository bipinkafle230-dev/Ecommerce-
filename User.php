<?php
/**
 * NEON-X E-Commerce - User Class
 */

class User {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    /**
     * Get user profile
     */
    public function getProfile($userId) {
        $user = $this->db->getRow(
            'SELECT id, email, first_name, last_name, phone, avatar_url, bio, 
                    gender, date_of_birth, created_at, last_login 
             FROM users WHERE id = ?',
            [$userId]
        );

        if ($user) {
            // Get order statistics
            $stats = $this->db->getRow(
                'SELECT COUNT(*) as total_orders, SUM(total_amount) as total_spent
                 FROM orders WHERE user_id = ? AND status != "cancelled"',
                [$userId]
            );

            $user['total_orders'] = $stats['total_orders'] ?? 0;
            $user['total_spent'] = $stats['total_spent'] ?? 0;

            // Get wishlist count
            $wishlist = $this->db->getRow(
                'SELECT COUNT(*) as count FROM wishlists WHERE user_id = ?',
                [$userId]
            );
            $user['wishlist_count'] = $wishlist['count'] ?? 0;
        }

        return $user;
    }

    /**
     * Update user profile
     */
    public function updateProfile($userId, $data) {
        $allowedFields = ['first_name', 'last_name', 'phone', 'avatar_url', 'bio', 'gender', 'date_of_birth'];
        
        $updateData = [];
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (empty($updateData)) {
            return ['success' => false, 'message' => 'No valid fields to update'];
        }

        $updateData['updated_at'] = date('Y-m-d H:i:s');
        $result = $this->db->update('users', $updateData, ['id' => $userId]);

        return [
            'success' => $result,
            'message' => $result ? 'Profile updated successfully' : 'Failed to update profile'
        ];
    }

    /**
     * Update avatar
     */
    public function updateAvatar($userId, $filePath) {
        $result = $this->db->update('users', ['avatar_url' => $filePath], ['id' => $userId]);
        
        return [
            'success' => $result,
            'message' => $result ? 'Avatar updated' : 'Failed to update avatar',
            'avatar_url' => $filePath
        ];
    }

    /**
     * Get user addresses
     */
    public function getAddresses($userId) {
        return $this->db->getAll(
            'SELECT * FROM user_addresses WHERE user_id = ? 
             ORDER BY is_default DESC, created_at DESC',
            [$userId]
        );
    }

    /**
     * Add address
     */
    public function addAddress($userId, $addressData) {
        $addressData['user_id'] = $userId;
        $addressData['created_at'] = date('Y-m-d H:i:s');

        // If marking as default, unmark others
        if ($addressData['is_default'] ?? 0) {
            $this->db->update('user_addresses', ['is_default' => 0], ['user_id' => $userId]);
        }

        $id = $this->db->insert('user_addresses', $addressData);

        return [
            'success' => $id ? true : false,
            'id' => $id,
            'message' => $id ? 'Address added' : 'Failed to add address'
        ];
    }

    /**
     * Update address
     */
    public function updateAddress($userId, $addressId, $addressData) {
        // Verify address belongs to user
        $address = $this->db->getRow(
            'SELECT id FROM user_addresses WHERE id = ? AND user_id = ?',
            [$addressId, $userId]
        );

        if (!$address) {
            return ['success' => false, 'message' => 'Address not found'];
        }

        // If marking as default, unmark others
        if ($addressData['is_default'] ?? 0) {
            $this->db->update('user_addresses', ['is_default' => 0], ['user_id' => $userId]);
        }

        $result = $this->db->update('user_addresses', $addressData, ['id' => $addressId]);

        return [
            'success' => $result,
            'message' => $result ? 'Address updated' : 'Failed to update address'
        ];
    }

    /**
     * Delete address
     */
    public function deleteAddress($userId, $addressId) {
        $result = $this->db->delete('user_addresses', [
            'id' => $addressId,
            'user_id' => $userId
        ]);

        return [
            'success' => $result,
            'message' => $result ? 'Address deleted' : 'Failed to delete address'
        ];
    }

    /**
     * Get default address
     */
    public function getDefaultAddress($userId) {
        return $this->db->getRow(
            'SELECT * FROM user_addresses 
             WHERE user_id = ? AND is_default = 1 LIMIT 1',
            [$userId]
        );
    }

    /**
     * Add to wishlist
     */
    public function addToWishlist($userId, $productId) {
        // Check if already in wishlist
        $exists = $this->db->exists('wishlists', [
            'user_id' => $userId,
            'product_id' => $productId
        ]);

        if ($exists) {
            return ['success' => false, 'message' => 'Product already in wishlist'];
        }

        $id = $this->db->insert('wishlists', [
            'user_id' => $userId,
            'product_id' => $productId,
            'added_at' => date('Y-m-d H:i:s')
        ]);

        return [
            'success' => $id ? true : false,
            'message' => $id ? 'Added to wishlist' : 'Failed to add to wishlist'
        ];
    }

    /**
     * Remove from wishlist
     */
    public function removeFromWishlist($userId, $productId) {
        $result = $this->db->delete('wishlists', [
            'user_id' => $userId,
            'product_id' => $productId
        ]);

        return [
            'success' => $result,
            'message' => $result ? 'Removed from wishlist' : 'Failed to remove from wishlist'
        ];
    }

    /**
     * Get wishlist
     */
    public function getWishlist($userId, $limit = 20) {
        return $this->db->getAll(
            'SELECT w.*, p.name, p.price, p.image_url, p.is_active 
             FROM wishlists w 
             LEFT JOIN products p ON w.product_id = p.id 
             WHERE w.user_id = ? 
             ORDER BY w.added_at DESC LIMIT ?',
            [$userId, $limit]
        );
    }

    /**
     * Check if product in wishlist
     */
    public function isInWishlist($userId, $productId) {
        return $this->db->exists('wishlists', [
            'user_id' => $userId,
            'product_id' => $productId
        ]);
    }

    /**
     * Get user preferences
     */
    public function getPreferences($userId) {
        $prefs = $this->db->getRow(
            'SELECT * FROM user_preferences WHERE user_id = ?',
            [$userId]
        );

        return $prefs ?: [
            'user_id' => $userId,
            'newsletter' => 1,
            'promotions' => 1,
            'sms_notifications' => 0,
            'email_notifications' => 1
        ];
    }

    /**
     * Update preferences
     */
    public function updatePreferences($userId, $preferences) {
        $preferences['user_id'] = $userId;
        $preferences['updated_at'] = date('Y-m-d H:i:s');

        if ($this->db->exists('user_preferences', ['user_id' => $userId])) {
            $this->db->update('user_preferences', $preferences, ['user_id' => $userId]);
        } else {
            $this->db->insert('user_preferences', $preferences);
        }

        return ['success' => true, 'message' => 'Preferences updated'];
    }

    /**
     * Get user activity
     */
    public function getActivity($userId, $limit = 10) {
        return $this->db->getAll(
            'SELECT id, "login" as type, created_at FROM user_activity 
             WHERE user_id = ? 
             ORDER BY created_at DESC LIMIT ?',
            [$userId, $limit]
        );
    }

    /**
     * Log activity
     */
    public function logActivity($userId, $type, $details = null) {
        return $this->db->insert('user_activity', [
            'user_id' => $userId,
            'type' => $type,
            'details' => $details,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Get user reviews
     */
    public function getUserReviews($userId, $limit = 10) {
        return $this->db->getAll(
            'SELECT r.*, p.name, p.image_url 
             FROM reviews r 
             LEFT JOIN products p ON r.product_id = p.id 
             WHERE r.user_id = ? 
             ORDER BY r.created_at DESC LIMIT ?',
            [$userId, $limit]
        );
    }

    /**
     * Get admin users
     */
    public function getAdminUsers($limit = 10) {
        return $this->db->getAll(
            'SELECT id, email, first_name, last_name, phone, created_at, last_login 
             FROM users WHERE role = "admin" 
             ORDER BY created_at DESC LIMIT ?',
            [$limit]
        );
    }

    /**
     * Update user role (Admin)
     */
    public function updateRole($userId, $role) {
        if (!in_array($role, ['user', 'admin', 'moderator'])) {
            return ['success' => false, 'message' => 'Invalid role'];
        }

        $result = $this->db->update('users', ['role' => $role], ['id' => $userId]);

        return [
            'success' => $result,
            'message' => $result ? 'Role updated' : 'Failed to update role'
        ];
    }

    /**
     * Ban/Unban user (Admin)
     */
    public function toggleBan($userId, $ban = true) {
        $result = $this->db->update('users', ['is_banned' => $ban ? 1 : 0], ['id' => $userId]);

        return [
            'success' => $result,
            'message' => $result ? ($ban ? 'User banned' : 'User unbanned') : 'Failed to update user'
        ];
    }

    /**
     * Delete user account
     */
    public function deleteAccount($userId) {
        try {
            $this->db->beginTransaction();

            // Delete user data
            $this->db->delete('shopping_carts', ['user_id' => $userId]);
            $this->db->delete('wishlists', ['user_id' => $userId]);
            $this->db->delete('user_addresses', ['user_id' => $userId]);
            $this->db->delete('user_preferences', ['user_id' => $userId]);
            $this->db->delete('reviews', ['user_id' => $userId]);

            // Anonymize orders
            $this->db->update('orders', ['user_id' => NULL], ['user_id' => $userId]);

            // Delete user
            $this->db->delete('users', ['id' => $userId]);

            $this->db->commit();

            return ['success' => true, 'message' => 'Account deleted'];
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => 'Failed to delete account'];
        }
    }
}
?>
