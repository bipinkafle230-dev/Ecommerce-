<?php
/**
 * NEON-X E-Commerce - Product Class
 */

class Product {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    /**
     * Get all products with filters
     */
    public function getAllProducts($filters = []) {
        $sql = "SELECT p.*, c.name as category_name FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.is_active = 1";
        $params = [];

        // Add category filter
        if (isset($filters['category_id'])) {
            $sql .= " AND p.category_id = ?";
            $params[] = $filters['category_id'];
        }

        // Add search filter
        if (isset($filters['search'])) {
            $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
        }

        // Add price range filter
        if (isset($filters['min_price'])) {
            $sql .= " AND p.price >= ?";
            $params[] = $filters['min_price'];
        }
        if (isset($filters['max_price'])) {
            $sql .= " AND p.price <= ?";
            $params[] = $filters['max_price'];
        }

        // Add sorting
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'DESC';
        $sql .= " ORDER BY p.$sortBy $sortOrder";

        // Add pagination
        $page = $filters['page'] ?? 1;
        $limit = $filters['limit'] ?? ITEMS_PER_PAGE;
        $offset = ($page - 1) * $limit;
        $sql .= " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        return $this->db->getAll($sql, $params);
    }

    /**
     * Get product by ID
     */
    public function getProductById($id) {
        $product = $this->db->getRow(
            'SELECT p.*, c.name as category_name FROM products p 
             LEFT JOIN categories c ON p.category_id = c.id 
             WHERE p.id = ? AND p.is_active = 1',
            [$id]
        );

        if ($product) {
            $product['gallery_images'] = json_decode($product['gallery_images'], true);
            $product['tags'] = json_decode($product['tags'], true);
            $product['specifications'] = json_decode($product['specifications'], true);
        }

        return $product;
    }

    /**
     * Get featured products
     */
    public function getFeaturedProducts($limit = 8) {
        return $this->db->getAll(
            'SELECT * FROM products WHERE is_featured = 1 AND is_active = 1 
             ORDER BY created_at DESC LIMIT ?',
            [$limit]
        );
    }

    /**
     * Get products by category
     */
    public function getByCategory($categoryId, $limit = ITEMS_PER_PAGE) {
        return $this->db->getAll(
            'SELECT * FROM products WHERE category_id = ? AND is_active = 1 
             ORDER BY created_at DESC LIMIT ?',
            [$categoryId, $limit]
        );
    }

    /**
     * Search products
     */
    public function searchProducts($query, $limit = ITEMS_PER_PAGE) {
        $search = "%$query%";
        return $this->db->getAll(
            'SELECT * FROM products WHERE (name LIKE ? OR description LIKE ?) AND is_active = 1 
             ORDER BY created_at DESC LIMIT ?',
            [$search, $search, $limit]
        );
    }

    /**
     * Get related products (same category)
     */
    public function getRelatedProducts($productId, $limit = 4) {
        $product = $this->getProductById($productId);
        if (!$product) return [];

        return $this->db->getAll(
            'SELECT * FROM products WHERE category_id = ? AND id != ? AND is_active = 1 
             ORDER BY created_at DESC LIMIT ?',
            [$product['category_id'], $productId, $limit]
        );
    }

    /**
     * Get product reviews
     */
    public function getProductReviews($productId, $limit = 10) {
        return $this->db->getAll(
            'SELECT r.*, u.first_name, u.last_name, u.avatar_url FROM reviews r 
             LEFT JOIN users u ON r.user_id = u.id 
             WHERE r.product_id = ? AND r.status = "approved" 
             ORDER BY r.created_at DESC LIMIT ?',
            [$productId, $limit]
        );
    }

    /**
     * Add product review
     */
    public function addReview($productId, $userId, $rating, $title, $comment) {
        // Check if user purchased this product
        $purchased = $this->db->exists(
            'order_items',
            ['product_id' => $productId, 'order_id' => 
                '(SELECT id FROM orders WHERE user_id = ? LIMIT 1)']
        );

        $data = [
            'product_id' => $productId,
            'user_id' => $userId,
            'rating' => $rating,
            'title' => $title,
            'comment' => $comment,
            'is_verified_purchase' => $purchased ? 1 : 0,
            'status' => 'pending'
        ];

        return $this->db->insert('reviews', $data);
    }

    /**
     * Create product (Admin)
     */
    public function createProduct($data) {
        $data['gallery_images'] = json_encode($data['gallery_images'] ?? []);
        $data['tags'] = json_encode($data['tags'] ?? []);
        $data['specifications'] = json_encode($data['specifications'] ?? []);
        $data['created_at'] = date('Y-m-d H:i:s');

        return $this->db->insert('products', $data);
    }

    /**
     * Update product (Admin)
     */
    public function updateProduct($id, $data) {
        if (isset($data['gallery_images'])) {
            $data['gallery_images'] = json_encode($data['gallery_images']);
        }
        if (isset($data['tags'])) {
            $data['tags'] = json_encode($data['tags']);
        }
        if (isset($data['specifications'])) {
            $data['specifications'] = json_encode($data['specifications']);
        }
        $data['updated_at'] = date('Y-m-d H:i:s');

        return $this->db->update('products', $data, ['id' => $id]);
    }

    /**
     * Delete product (Admin)
     */
    public function deleteProduct($id) {
        return $this->db->delete('products', ['id' => $id]);
    }

    /**
     * Update product inventory
     */
    public function updateInventory($productId, $quantity, $reason = 'manual') {
        // Get current inventory
        $inventory = $this->db->getRow(
            'SELECT total_stock FROM product_inventory WHERE product_id = ?',
            [$productId]
        );

        $previousStock = $inventory['total_stock'] ?? 0;
        $newStock = $previousStock + $quantity;

        // Update inventory
        if ($this->db->exists('product_inventory', ['product_id' => $productId])) {
            $this->db->update('product_inventory', ['total_stock' => $newStock], ['product_id' => $productId]);
        } else {
            $this->db->insert('product_inventory', ['product_id' => $productId, 'total_stock' => $newStock]);
        }

        // Log audit trail
        $this->db->insert('audit_trail', [
            'product_id' => $productId,
            'previous_stock' => $previousStock,
            'new_stock' => $newStock,
            'change_reason' => $reason,
            'changed_by' => $_SESSION['user_id'] ?? null
        ]);

        return true;
    }

    /**
     * Get product by slug
     */
    public function getBySlug($slug) {
        $product = $this->db->getRow(
            'SELECT p.*, c.name as category_name FROM products p 
             LEFT JOIN categories c ON p.category_id = c.id 
             WHERE p.slug = ? AND p.is_active = 1',
            [$slug]
        );

        if ($product) {
            $product['gallery_images'] = json_decode($product['gallery_images'], true);
            $product['tags'] = json_decode($product['tags'], true);
            $product['specifications'] = json_decode($product['specifications'], true);
        }

        return $product;
    }

    /**
     * Check if product is in stock
     */
    public function isInStock($productId) {
        $inventory = $this->db->getRow(
            'SELECT available_stock FROM product_inventory WHERE product_id = ?',
            [$productId]
        );

        return $inventory && $inventory['available_stock'] > 0;
    }

    /**
     * Get product stock
     */
    public function getStock($productId) {
        $inventory = $this->db->getRow(
            'SELECT available_stock FROM product_inventory WHERE product_id = ?',
            [$productId]
        );

        return $inventory['available_stock'] ?? 0;
    }
}
?>
