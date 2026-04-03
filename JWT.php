<?php
/**
 * JWT - Simple JWT Token Handler
 */

class JWT {
    /**
     * Encode JWT token
     */
    public static function encode($payload, $secret, $algorithm = 'HS256') {
        $header = [
            'typ' => 'JWT',
            'alg' => $algorithm
        ];

        $headerEncoded = self::base64UrlEncode(json_encode($header));
        $payloadEncoded = self::base64UrlEncode(json_encode($payload));

        $signature = self::generateSignature(
            "$headerEncoded.$payloadEncoded",
            $secret,
            $algorithm
        );

        return "$headerEncoded.$payloadEncoded.$signature";
    }

    /**
     * Decode JWT token
     */
    public static function decode($token, $secret, $allowedAlgorithms) {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            throw new Exception('Invalid token format');
        }

        list($headerEncoded, $payloadEncoded, $signatureEncoded) = $parts;

        // Decode header
        $header = json_decode(self::base64UrlDecode($headerEncoded), true);
        if (!in_array($header['alg'], $allowedAlgorithms)) {
            throw new Exception('Algorithm not allowed');
        }

        // Decode payload
        $payload = json_decode(self::base64UrlDecode($payloadEncoded), true);

        // Verify signature
        $signature = self::generateSignature(
            "$headerEncoded.$payloadEncoded",
            $secret,
            $header['alg']
        );

        if (!hash_equals($signature, $signatureEncoded)) {
            throw new Exception('Invalid signature');
        }

        // Check expiration
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            throw new Exception('Token expired');
        }

        return (object)$payload;
    }

    /**
     * Generate signature
     */
    private static function generateSignature($message, $secret, $algorithm) {
        if ($algorithm === 'HS256') {
            $hash = hash_hmac('sha256', $message, $secret, true);
        } elseif ($algorithm === 'HS512') {
            $hash = hash_hmac('sha512', $message, $secret, true);
        } else {
            throw new Exception('Unsupported algorithm');
        }

        return self::base64UrlEncode($hash);
    }

    /**
     * Base64 URL encode
     */
    private static function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64 URL decode
     */
    private static function base64UrlDecode($data) {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
?>
