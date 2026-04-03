<?php
/**
 * NEON-X E-Commerce - Authentication Class
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/JWT.php';

class Auth {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    /**
     * Register new user
     */
    public function register($email, $password, $firstName, $lastName) {
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => ERROR_INVALID_EMAIL];
        }

        // Check if user exists
        if ($this->db->exists('users', ['email' => $email])) {
            return ['success' => false, 'message' => ERROR_USER_EXISTS];
        }

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        // Insert user
        $data = [
            'email' => $email,
            'password' => $hashedPassword,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'status' => 'active'
        ];

        $userId = $this->db->insert('users', $data);
        
        if ($userId) {
            return [
                'success' => true,
                'message' => 'User registered successfully',
                'user_id' => $userId
            ];
        }

        return ['success' => false, 'message' => 'Registration failed'];
    }

    /**
     * Login user
     */
    public function login($email, $password) {
        // Get user
        $user = $this->db->getRow(
            'SELECT id, email, password, role, status FROM users WHERE email = ?',
            [$email]
        );

        if (!$user) {
            return ['success' => false, 'message' => ERROR_INVALID_CREDENTIALS];
        }

        if ($user['status'] !== 'active') {
            return ['success' => false, 'message' => 'Account is inactive'];
        }

        // Verify password
        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => ERROR_INVALID_CREDENTIALS];
        }

        // Update last login
        $this->db->update('users', ['last_login' => date('Y-m-d H:i:s')], ['id' => $user['id']]);

        // Generate JWT token
        $token = JWT::encode([
            'id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
            'iat' => time(),
            'exp' => time() + JWT_EXPIRE
        ], JWT_SECRET, JWT_ALGO);

        return [
            'success' => true,
            'message' => 'Login successful',
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'email' => $user['email'],
                'role' => $user['role']
            ]
        ];
    }

    /**
     * Verify JWT token
     */
    public function verifyToken($token) {
        try {
            $decoded = JWT::decode($token, JWT_SECRET, [JWT_ALGO]);
            return ['success' => true, 'data' => $decoded];
        } catch (Exception $e) {
            return ['success' => false, 'message' => ERROR_UNAUTHORIZED];
        }
    }

    /**
     * Get current user from token
     */
    public function getCurrentUser() {
        $headers = getallheaders();
        
        if (!isset($headers['Authorization'])) {
            return ['success' => false, 'message' => ERROR_UNAUTHORIZED];
        }

        $parts = explode(' ', $headers['Authorization']);
        if (count($parts) !== 2 || $parts[0] !== 'Bearer') {
            return ['success' => false, 'message' => ERROR_UNAUTHORIZED];
        }

        return $this->verifyToken($parts[1]);
    }

    /**
     * Change password
     */
    public function changePassword($userId, $oldPassword, $newPassword) {
        // Get user
        $user = $this->db->getRow('SELECT password FROM users WHERE id = ?', [$userId]);

        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }

        // Verify old password
        if (!password_verify($oldPassword, $user['password'])) {
            return ['success' => false, 'message' => 'Invalid current password'];
        }

        // Hash new password
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

        // Update password
        if ($this->db->update('users', ['password' => $hashedPassword], ['id' => $userId])) {
            return ['success' => true, 'message' => 'Password changed successfully'];
        }

        return ['success' => false, 'message' => 'Failed to change password'];
    }

    /**
     * Forgot password - generate reset token
     */
    public function forgotPassword($email) {
        $user = $this->db->getRow('SELECT id FROM users WHERE email = ?', [$email]);

        if (!$user) {
            // Return success to prevent email enumeration
            return ['success' => true, 'message' => 'If email exists, reset link sent'];
        }

        // Generate reset token
        $resetToken = bin2hex(random_bytes(32));
        $resetTokenHash = hash('sha256', $resetToken);
        $expireTime = date('Y-m-d H:i:s', time() + 3600); // 1 hour

        // Store in database (you'll need to add these columns)
        // $this->db->update('users', ['reset_token' => $resetTokenHash, 'reset_expires' => $expireTime], ['id' => $user['id']]);

        // Send email with reset link (implement email sending)
        // $resetLink = SITE_URL . 'reset-password?token=' . $resetToken;

        return ['success' => true, 'message' => 'If email exists, reset link sent'];
    }

    /**
     * Reset password with token
     */
    public function resetPassword($token, $newPassword) {
        $resetTokenHash = hash('sha256', $token);

        // Find user with valid reset token
        $user = $this->db->getRow(
            'SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()',
            [$resetTokenHash]
        );

        if (!$user) {
            return ['success' => false, 'message' => 'Invalid or expired reset token'];
        }

        // Hash new password
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

        // Update password and clear reset token
        if ($this->db->update('users', 
            ['password' => $hashedPassword, 'reset_token' => null, 'reset_expires' => null], 
            ['id' => $user['id']]
        )) {
            return ['success' => true, 'message' => 'Password reset successfully'];
        }

        return ['success' => false, 'message' => 'Password reset failed'];
    }

    /**
     * Check if user is authenticated
     */
    public function isAuthenticated() {
        $result = $this->getCurrentUser();
        return $result['success'];
    }

    /**
     * Check if user is admin
     */
    public function isAdmin() {
        $result = $this->getCurrentUser();
        if ($result['success'] && $result['data']->role === 'admin') {
            return true;
        }
        return false;
    }

    /**
     * Require authentication
     */
    public function requireAuth() {
        if (!$this->isAuthenticated()) {
            Response::error(ERROR_UNAUTHORIZED, null, 401);
        }
    }

    /**
     * Require admin role
     */
    public function requireAdmin() {
        if (!$this->isAdmin()) {
            Response::error(ERROR_UNAUTHORIZED, null, 403);
        }
    }
}
?>
