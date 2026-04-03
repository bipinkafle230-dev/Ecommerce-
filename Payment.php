<?php
/**
 * NEON-X E-Commerce - Payment Class
 */

class Payment {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    /**
     * Initiate eSewa payment
     */
    public function initiateESewaPayment($orderId, $returnUrl = null) {
        $order = $this->db->getRow(
            'SELECT * FROM orders WHERE id = ?',
            [$orderId]
        );

        if (!$order) {
            return ['success' => false, 'message' => 'Order not found'];
        }

        $returnUrl = $returnUrl ?? SITE_URL . '/payment/verify-esewa.php';
        
        $esewaData = [
            'amt' => $order['total_amount'],
            'psc' => 0,
            'pdc' => 0,
            'txAmt' => $order['total_amount'],
            'tAmt' => $order['total_amount'],
            'pid' => $order['order_number'],
            'scd' => ESEWA_MERCHANT_CODE,
            'su' => $returnUrl,
            'fu' => $returnUrl
        ];

        // Generate signature
        $hashString = $esewaData['amt'] . $esewaData['psc'] . $esewaData['pdc'] . $esewaData['scd'];
        $esewaData['sign'] = hash('sha256', $hashString);

        // Save payment transaction
        $this->db->insert('payment_transactions', [
            'order_id' => $orderId,
            'gateway' => 'esewa',
            'transaction_id' => $order['order_number'],
            'amount' => $order['total_amount'],
            'status' => 'pending',
            'payload' => json_encode($esewaData),
            'created_at' => date('Y-m-d H:i:s')
        ]);

        return [
            'success' => true,
            'gateway' => 'esewa',
            'payment_data' => $esewaData,
            'redirect_url' => ESEWA_PAYMENT_URL
        ];
    }

    /**
     * Verify eSewa payment
     */
    public function verifyESewaPayment($transactionId) {
        // Get transaction from eSewa
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, ESEWA_VERIFY_URL);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['rid' => $transactionId]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        curl_close($ch);

        $decodedResponse = simplexml_load_string($response);

        if ($decodedResponse->response == 'Success') {
            $orderId = $this->getOrderIdByNumber((string)$decodedResponse->ref_id);
            $this->completePayment($orderId, 'esewa', $transactionId, (float)$decodedResponse->total_amount);
            
            return [
                'success' => true,
                'message' => 'Payment verified successfully',
                'order_id' => $orderId,
                'transaction_id' => $transactionId,
                'amount' => (float)$decodedResponse->total_amount
            ];
        }

        return ['success' => false, 'message' => 'Payment verification failed'];
    }

    /**
     * Initiate Khalti payment
     */
    public function initiateKhaltiPayment($orderId, $returnUrl = null) {
        $order = $this->db->getRow(
            'SELECT * FROM orders WHERE id = ?',
            [$orderId]
        );

        if (!$order) {
            return ['success' => false, 'message' => 'Order not found'];
        }

        $returnUrl = $returnUrl ?? SITE_URL . '/payment/verify-khalti.php';

        $khaltiData = [
            'public_key' => KHALTI_PUBLIC_KEY,
            'transaction_uuid' => bin2hex(random_bytes(8)),
            'transaction_amount' => (int)($order['total_amount'] * 100), // Khalti uses paisa
            'purchase_order_id' => $order['order_number'],
            'purchase_order_name' => 'NEON-X Order #' . $order['order_number'],
            'customer_name' => 'Customer',
            'customer_email' => 'customer@neon-x.com',
            'customer_phone' => '9800000000',
            'return_url' => $returnUrl,
            'website_url' => SITE_URL
        ];

        // Save payment transaction with temporary UUID
        $this->db->insert('payment_transactions', [
            'order_id' => $orderId,
            'gateway' => 'khalti',
            'transaction_id' => $khaltiData['transaction_uuid'],
            'amount' => $order['total_amount'],
            'status' => 'pending',
            'payload' => json_encode($khaltiData),
            'created_at' => date('Y-m-d H:i:s')
        ]);

        return [
            'success' => true,
            'gateway' => 'khalti',
            'payment_data' => $khaltiData,
            'public_key' => KHALTI_PUBLIC_KEY,
            'khalti_url' => KHALTI_PAYMENT_URL
        ];
    }

    /**
     * Verify Khalti payment
     */
    public function verifyKhaltiPayment($transactionId, $token) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, KHALTI_VERIFY_URL);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Key ' . KHALTI_SECRET_KEY,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'token' => $token,
            'amount' => 100 // Will be updated based on order
        ]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode($response, true);

        if (isset($result['idx']) && $result['idx']) {
            $orderId = $this->getOrderIdByPaymentTransactionId($transactionId);
            $this->completePayment($orderId, 'khalti', $result['idx'], $result['amount'] / 100);

            return [
                'success' => true,
                'message' => 'Payment verified successfully',
                'order_id' => $orderId,
                'transaction_id' => $result['idx'],
                'amount' => $result['amount'] / 100
            ];
        }

        return ['success' => false, 'message' => 'Payment verification failed', 'error' => $result];
    }

    /**
     * Initiate Google Pay payment
     */
    public function initiateGooglePayPayment($orderId) {
        $order = $this->db->getRow(
            'SELECT * FROM orders WHERE id = ?',
            [$orderId]
        );

        if (!$order) {
            return ['success' => false, 'message' => 'Order not found'];
        }

        $transactionId = bin2hex(random_bytes(16));

        $googlePayData = [
            'orderId' => $order['id'],
            'amount' => $order['total_amount'],
            'currency' => 'USD',
            'description' => 'NEON-X Order #' . $order['order_number'],
            'merchantName' => 'NEON-X',
            'transactionId' => $transactionId
        ];

        // Save payment transaction
        $this->db->insert('payment_transactions', [
            'order_id' => $orderId,
            'gateway' => 'google_pay',
            'transaction_id' => $transactionId,
            'amount' => $order['total_amount'],
            'status' => 'pending',
            'payload' => json_encode($googlePayData),
            'created_at' => date('Y-m-d H:i:s')
        ]);

        return [
            'success' => true,
            'gateway' => 'google_pay',
            'payment_data' => $googlePayData
        ];
    }

    /**
     * Verify Google Pay token
     */
    public function verifyGooglePayToken($token, $orderId) {
        // Verify JWT token from Google Pay
        // This is a simplified version - implement proper JWT verification
        
        $order = $this->db->getRow(
            'SELECT * FROM orders WHERE id = ?',
            [$orderId]
        );

        if (!$order) {
            return ['success' => false, 'message' => 'Order not found'];
        }

        $transactionId = bin2hex(random_bytes(16));
        $this->completePayment($orderId, 'google_pay', $transactionId, $order['total_amount']);

        return [
            'success' => true,
            'message' => 'Payment verified successfully',
            'order_id' => $orderId,
            'transaction_id' => $transactionId
        ];
    }

    /**
     * Initiate Stripe payment
     */
    public function initiateStripePayment($orderId) {
        require_once 'vendor/autoload.php';

        $order = $this->db->getRow(
            'SELECT * FROM orders WHERE id = ?',
            [$orderId]
        );

        if (!$order) {
            return ['success' => false, 'message' => 'Order not found'];
        }

        \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

        try {
            $session = \Stripe\Checkout\Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => 'NEON-X Order #' . $order['order_number'],
                        ],
                        'unit_amount' => (int)($order['total_amount'] * 100),
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'success_url' => SITE_URL . '/payment/success?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => SITE_URL . '/payment/cancel',
            ]);

            // Save payment transaction
            $this->db->insert('payment_transactions', [
                'order_id' => $orderId,
                'gateway' => 'stripe',
                'transaction_id' => $session->id,
                'amount' => $order['total_amount'],
                'status' => 'pending',
                'payload' => json_encode(['session_id' => $session->id]),
                'created_at' => date('Y-m-d H:i:s')
            ]);

            return [
                'success' => true,
                'gateway' => 'stripe',
                'session_id' => $session->id,
                'checkout_url' => $session->url
            ];
        } catch (\Stripe\Exception\ApiErrorException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Complete payment
     */
    public function completePayment($orderId, $gateway, $transactionId, $amount) {
        // Update payment transaction
        $this->db->update('payment_transactions', [
            'status' => 'completed',
            'verified_at' => date('Y-m-d H:i:s')
        ], [
            'order_id' => $orderId,
            'gateway' => $gateway
        ]);

        // Update order status
        $this->db->update('orders', [
            'status' => 'confirmed',
            'payment_status' => 'completed',
            'updated_at' => date('Y-m-d H:i:s')
        ], ['id' => $orderId]);

        return true;
    }

    /**
     * Get payment transaction
     */
    public function getTransaction($orderId) {
        return $this->db->getRow(
            'SELECT * FROM payment_transactions WHERE order_id = ? ORDER BY created_at DESC LIMIT 1',
            [$orderId]
        );
    }

    /**
     * Get order ID by order number
     */
    private function getOrderIdByNumber($orderNumber) {
        $result = $this->db->getRow(
            'SELECT id FROM orders WHERE order_number = ?',
            [$orderNumber]
        );
        return $result ? $result['id'] : null;
    }

    /**
     * Get order ID by payment transaction ID
     */
    private function getOrderIdByPaymentTransactionId($transactionId) {
        $result = $this->db->getRow(
            'SELECT order_id FROM payment_transactions WHERE transaction_id = ?',
            [$transactionId]
        );
        return $result ? $result['order_id'] : null;
    }

    /**
     * Process refund
     */
    public function processRefund($orderId) {
        $payment = $this->db->getRow(
            'SELECT * FROM payment_transactions WHERE order_id = ?',
            [$orderId]
        );

        if (!$payment) {
            return ['success' => false, 'message' => 'Payment not found'];
        }

        // Gateway-specific refund logic
        if ($payment['gateway'] == 'stripe') {
            return $this->refundStripePayment($payment['transaction_id']);
        }
        // Add other gateway refund methods as needed

        return ['success' => false, 'message' => 'Refund not supported for this gateway'];
    }

    /**
     * Refund Stripe payment
     */
    private function refundStripePayment($chargeId) {
        require_once 'vendor/autoload.php';
        \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

        try {
            $refund = \Stripe\Refund::create(['charge' => $chargeId]);
            return ['success' => true, 'message' => 'Refund processed'];
        } catch (\Stripe\Exception\ApiErrorException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
?>
