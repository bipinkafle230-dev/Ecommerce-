<?php
/**
 * NEON-X E-Commerce - Cart Class
 */

class Cart {
    private $db;
    private $userId;

    public function __construct($db, $userId) {
        $this->db = $db;
        $this->userId = $userId;
    }

    /**
     * Add item to cart
     */
    public function addItem($productId, $quantity = 1, $selectedOptions = []) {
        // Check if product exists and is active
        $product = $this->db->getRow(
            'SELECT id, price FROM products WHERE id = ? AND is_active = 1',
            [$productId]
        );

        if (!$product) {
            return ['success' => false, 'message' => 'Product not found'];
        }

        // Check stock
        $inventory = $this->db->getRow(
            'SELECT available_stock FROM product_inventory WHERE product_id = ?',
            [$productId]
        );

        if (!$inventory || $inventory['available_stock'] < $quantity) {
            return ['success' => false, 'message' => 'Insufficient stock'];
        }

        // Check if item already in cart
        $existingItem = $this->db->getRow(
            'SELECT id, quantity FROM shopping_carts 
             WHERE user_id = ? AND product_id = ? AND selected_options = ?',
            [$this->userId, $productId, json_encode($selectedOptions)]
        );

        if ($existingItem) {
            // Update quantity
            $newQuantity = $existingItem['quantity'] + $quantity;
            return $this->updateQuantity($existingItem['id'], $newQuantity);
        }

        // Add new item
        $cartItem = [
            'user_id' => $this->userId,
            'product_id' => $productId,
            'quantity' => $quantity,
            'price' => $product['price'],
            'selected_options' => json_encode($selectedOptions),
            'added_at' => date('Y-m-d H:i:s')
        ];

        $this->db->insert('shopping_carts', $cartItem);

        return [
            'success' => true,
            'message' => 'Item added to cart',
            'cart_count' => $this->getCartCount()
        ];
    }

    /**
     * Remove item from cart
     */
    public function removeItem($cartItemId) {
        $result = $this->db->delete('shopping_carts', [
            'id' => $cartItemId,
            'user_id' => $this->userId
        ]);

        return [
            'success' => $result,
            'message' => $result ? 'Item removed from cart' : 'Failed to remove item',
            'cart_count' => $this->getCartCount()
        ];
    }

    /**
     * Update item quantity
     */
    public function updateQuantity($cartItemId, $quantity) {
        if ($quantity <= 0) {
            return $this->removeItem($cartItemId);
        }

        // Check available stock
        $cartItem = $this->db->getRow(
            'SELECT product_id FROM shopping_carts WHERE id = ? AND user_id = ?',
            [$cartItemId, $this->userId]
        );

        if (!$cartItem) {
            return ['success' => false, 'message' => 'Cart item not found'];
        }

        $inventory = $this->db->getRow(
            'SELECT available_stock FROM product_inventory WHERE product_id = ?',
            [$cartItem['product_id']]
        );

        if (!$inventory || $inventory['available_stock'] < $quantity) {
            return ['success' => false, 'message' => 'Insufficient stock'];
        }

        $result = $this->db->update('shopping_carts', ['quantity' => $quantity], [
            'id' => $cartItemId,
            'user_id' => $this->userId
        ]);

        return [
            'success' => $result,
            'message' => 'Quantity updated',
            'cart_total' => $this->getCartTotal()
        ];
    }

    /**
     * Get cart items
     */
    public function getCart() {
        $items = $this->db->getAll(
            'SELECT sc.*, p.name, p.image_url, p.category_id, c.name as category_name 
             FROM shopping_carts sc 
             LEFT JOIN products p ON sc.product_id = p.id 
             LEFT JOIN categories c ON p.category_id = c.id 
             WHERE sc.user_id = ? 
             ORDER BY sc.added_at DESC',
            [$this->userId]
        );

        foreach ($items as &$item) {
            $item['selected_options'] = json_decode($item['selected_options'], true);
            $item['subtotal'] = $item['price'] * $item['quantity'];
        }

        return $items;
    }

    /**
     * Get cart count
     */
    public function getCartCount() {
        $result = $this->db->getRow(
            'SELECT COUNT(*) as count FROM shopping_carts WHERE user_id = ?',
            [$this->userId]
        );

        return $result['count'] ?? 0;
    }

    /**
     * Get cart total
     */
    public function getCartTotal() {
        $result = $this->db->getRow(
            'SELECT SUM(price * quantity) as total FROM shopping_carts WHERE user_id = ?',
            [$this->userId]
        );

        return $result['total'] ?? 0;
    }

    /**
     * Get cart summary with tax and shipping
     */
    public function getCartSummary($shippingMethod = 'standard', $couponCode = null) {
        $subtotal = $this->getCartTotal();
        
        // Get shipping cost
        $shippingCost = 0;
        if ($subtotal > 0) {
            $shipping = $this->db->getRow(
                'SELECT cost FROM settings WHERE setting_key = ?',
                ["shipping_$shippingMethod"]
            );
            $shippingCost = $shipping ? (float)$shipping['setting_value'] : 0;
        }

        // Get coupon discount
        $discountAmount = 0;
        if ($couponCode) {
            $coupon = $this->db->getRow(
                'SELECT discount_type, discount_value FROM coupons 
                 WHERE code = ? AND status = "active"',
                [$couponCode]
            );

            if ($coupon) {
                if ($coupon['discount_type'] == 'percentage') {
                    $discountAmount = ($subtotal * $coupon['discount_value']) / 100;
                } else {
                    $discountAmount = $coupon['discount_value'];
                }
            }
        }

        // Get tax
        $taxRate = $this->db->getRow(
            'SELECT setting_value FROM settings WHERE setting_key = "tax_rate"'
        );
        $taxRate = $taxRate ? (float)$taxRate['setting_value'] : 0;
        $taxAmount = ($subtotal - $discountAmount) * ($taxRate / 100);

        $total = $subtotal - $discountAmount + $taxAmount + $shippingCost;

        return [
            'subtotal' => $subtotal,
            'discount' => $discountAmount,
            'tax' => $taxAmount,
            'shipping' => $shippingCost,
            'total' => $total,
            'tax_rate' => $taxRate,
            'shipping_method' => $shippingMethod
        ];
    }

    /**
     * Clear cart
     */
    public function clearCart() {
        return $this->db->delete('shopping_carts', ['user_id' => $this->userId]);
    }

    /**
     * Validate coupon code
     */
    public function validateCoupon($couponCode) {
        $coupon = $this->db->getRow(
            'SELECT * FROM coupons WHERE code = ? AND status = "active"',
            [$couponCode]
        );

        if (!$coupon) {
            return ['valid' => false, 'message' => 'Invalid coupon code'];
        }

        // Check expiry
        if ($coupon['expiry_date'] && strtotime($coupon['expiry_date']) < time()) {
            return ['valid' => false, 'message' => 'Coupon has expired'];
        }

        // Check usage limit
        if ($coupon['usage_limit']) {
            $usageCount = $this->db->getRow(
                'SELECT COUNT(*) as count FROM orders WHERE coupon_code = ?',
                [$couponCode]
            );
            if ($usageCount['count'] >= $coupon['usage_limit']) {
                return ['valid' => false, 'message' => 'Coupon usage limit exceeded'];
            }
        }

        return [
            'valid' => true,
            'message' => 'Coupon applied successfully',
            'discount_type' => $coupon['discount_type'],
            'discount_value' => $coupon['discount_value']
        ];
    }

    /**
     * Save cart for later
     */
    public function saveCartForLater($cartItemId) {
        return $this->db->update('shopping_carts', ['saved_for_later' => 1], [
            'id' => $cartItemId,
            'user_id' => $this->userId
        ]);
    }

    /**
     * Get saved items
     */
    public function getSavedItems() {
        return $this->db->getAll(
            'SELECT sc.*, p.name, p.image_url, p.price 
             FROM shopping_carts sc 
             LEFT JOIN products p ON sc.product_id = p.id 
             WHERE sc.user_id = ? AND sc.saved_for_later = 1 
             ORDER BY sc.added_at DESC',
            [$this->userId]
        );
    }

    /**
     * Move saved item back to cart
     */
    public function moveToCart($cartItemId) {
        return $this->db->update('shopping_carts', ['saved_for_later' => 0], [
            'id' => $cartItemId,
            'user_id' => $this->userId
        ]);
    }
}
?>
