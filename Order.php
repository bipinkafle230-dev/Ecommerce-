<?php
/**
 * NEON-X E-Commerce - Order Class
 */

class Order {
    private $db;
    private $userId;

    public function __construct($db, $userId) {
        $this->db = $db;
        $this->userId = $userId;
    }

    /**
     * Create order from cart
     */
    public function createFromCart($shippingAddress, $billingAddress, $shippingMethod, $paymentMethod, $couponCode = null) {
        try {
            $this->db->beginTransaction();

            // Get cart
            $cartItems = $this->db->getAll(
                'SELECT * FROM shopping_carts WHERE user_id = ? AND saved_for_later = 0',
                [$this->userId]
            );

            if (empty($cartItems)) {
                throw new Exception('Cart is empty');
            }

            // Calculate order summary
            $cart = new Cart($this->db, $this->userId);
            $summary = $cart->getCartSummary($shippingMethod, $couponCode);

            // Create order
            $orderData = [
                'user_id' => $this->userId,
                'order_number' => $this->generateOrderNumber(),
                'subtotal' => $summary['subtotal'],
                'tax_amount' => $summary['tax'],
                'shipping_cost' => $summary['shipping'],
                'coupon_code' => $couponCode,
                'discount_amount' => $summary['discount'],
                'total_amount' => $summary['total'],
                'shipping_method' => $shippingMethod,
                'payment_method' => $paymentMethod,
                'shipping_address' => json_encode($shippingAddress),
                'billing_address' => json_encode($billingAddress),
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s')
            ];

            $orderId = $this->db->insert('orders', $orderData);

            if (!$orderId) {
                throw new Exception('Failed to create order');
            }

            // Add order items
            foreach ($cartItems as $item) {
                $itemData = [
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'selected_options' => $item['selected_options']
                ];

                $this->db->insert('order_items', $itemData);

                // Update inventory
                $this->db->query(
                    'UPDATE product_inventory SET available_stock = available_stock - ? 
                     WHERE product_id = ?',
                    [$item['quantity'], $item['product_id']]
                );
            }

            // Clear cart
            $cart->clearCart();

            $this->db->commit();

            return [
                'success' => true,
                'order_id' => $orderId,
                'order_number' => $orderData['order_number'],
                'total' => $summary['total']
            ];
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get user orders
     */
    public function getUserOrders($limit = 10, $page = 1) {
        $offset = ($page - 1) * $limit;

        return $this->db->getAll(
            'SELECT * FROM orders WHERE user_id = ? 
             ORDER BY created_at DESC LIMIT ? OFFSET ?',
            [$this->userId, $limit, $offset]
        );
    }

    /**
     * Get order details
     */
    public function getOrderDetails($orderId) {
        // Get order
        $order = $this->db->getRow(
            'SELECT * FROM orders WHERE id = ? AND user_id = ?',
            [$orderId, $this->userId]
        );

        if (!$order) {
            return null;
        }

        // Parse JSON fields
        $order['shipping_address'] = json_decode($order['shipping_address'], true);
        $order['billing_address'] = json_decode($order['billing_address'], true);

        // Get order items
        $order['items'] = $this->db->getAll(
            'SELECT oi.*, p.name, p.image_url, p.category_id 
             FROM order_items oi 
             LEFT JOIN products p ON oi.product_id = p.id 
             WHERE oi.order_id = ?',
            [$orderId]
        );

        foreach ($order['items'] as &$item) {
            $item['selected_options'] = json_decode($item['selected_options'], true);
        }

        // Get payment info if exists
        $order['payment'] = $this->db->getRow(
            'SELECT * FROM payment_transactions WHERE order_id = ?',
            [$orderId]
        );

        return $order;
    }

    /**
     * Update order status (Admin)
     */
    public function updateStatus($orderId, $newStatus) {
        $validStatuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded'];

        if (!in_array($newStatus, $validStatuses)) {
            return ['success' => false, 'message' => 'Invalid status'];
        }

        $result = $this->db->update('orders', [
            'status' => $newStatus,
            'updated_at' => date('Y-m-d H:i:s')
        ], ['id' => $orderId]);

        return [
            'success' => $result,
            'message' => 'Order status updated'
        ];
    }

    /**
     * Cancel order
     */
    public function cancelOrder($orderId) {
        $order = $this->db->getRow(
            'SELECT status FROM orders WHERE id = ? AND user_id = ?',
            [$orderId, $this->userId]
        );

        if (!$order) {
            return ['success' => false, 'message' => 'Order not found'];
        }

        if (!in_array($order['status'], ['pending', 'confirmed'])) {
            return ['success' => false, 'message' => 'Cannot cancel order in this status'];
        }

        return $this->updateStatus($orderId, 'cancelled');
    }

    /**
     * Initiate return/refund
     */
    public function initiateReturn($orderId, $reason, $items = null) {
        $order = $this->db->getRow(
            'SELECT status FROM orders WHERE id = ? AND user_id = ?',
            [$orderId, $this->userId]
        );

        if (!$order) {
            return ['success' => false, 'message' => 'Order not found'];
        }

        if ($order['status'] != 'delivered') {
            return ['success' => false, 'message' => 'Can only return delivered orders'];
        }

        $returnData = [
            'order_id' => $orderId,
            'user_id' => $this->userId,
            'reason' => $reason,
            'items' => json_encode($items),
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s')
        ];

        $this->db->insert('returns', $returnData);

        return [
            'success' => true,
            'message' => 'Return request submitted'
        ];
    }

    /**
     * Track order
     */
    public function trackOrder($orderId) {
        $tracking = $this->db->getAll(
            'SELECT * FROM order_tracking WHERE order_id = ? 
             ORDER BY created_at DESC',
            [$orderId]
        );

        return $tracking ?: [];
    }

    /**
     * Get all orders (Admin)
     */
    public function getAllOrders($filters = [], $limit = 20, $page = 1) {
        $offset = ($page - 1) * $limit;
        $sql = 'SELECT o.*, u.first_name, u.last_name, u.email FROM orders o 
                LEFT JOIN users u ON o.user_id = u.id WHERE 1=1';
        $params = [];

        // Add status filter
        if (isset($filters['status'])) {
            $sql .= ' AND o.status = ?';
            $params[] = $filters['status'];
        }

        // Add date range filter
        if (isset($filters['date_from'])) {
            $sql .= ' AND DATE(o.created_at) >= ?';
            $params[] = $filters['date_from'];
        }
        if (isset($filters['date_to'])) {
            $sql .= ' AND DATE(o.created_at) <= ?';
            $params[] = $filters['date_to'];
        }

        // Add search
        if (isset($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $sql .= ' AND (o.order_number LIKE ? OR u.email LIKE ?)';
            $params[] = $search;
            $params[] = $search;
        }

        $sql .= ' ORDER BY o.created_at DESC LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;

        return $this->db->getAll($sql, $params);
    }

    /**
     * Generate unique order number
     */
    private function generateOrderNumber() {
        $prefix = 'ORD';
        $timestamp = date('Ymd');
        $random = strtoupper(bin2hex(random_bytes(4)));
        return $prefix . $timestamp . $random;
    }

    /**
     * Get order count
     */
    public function getOrderCount() {
        $result = $this->db->getRow(
            'SELECT COUNT(*) as count FROM orders WHERE user_id = ?',
            [$this->userId]
        );

        return $result['count'] ?? 0;
    }

    /**
     * Get total spent
     */
    public function getTotalSpent() {
        $result = $this->db->getRow(
            'SELECT SUM(total_amount) as total FROM orders 
             WHERE user_id = ? AND status != "cancelled"',
            [$this->userId]
        );

        return $result['total'] ?? 0;
    }
}
?>
