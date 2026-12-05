<?php
namespace Core;

class CSRF {
    /**
     * Generate a cryptographically secure CSRF token and store it in session.
     */
    public static function generateToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Retrieve the current CSRF token from session.
     */
    public static function getToken() {
        return $_SESSION['csrf_token'] ?? self::generateToken();
    }

    /**
     * Render a hidden HTML input carrying the CSRF token.
     */
    public static function field(): string {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(self::getToken(), ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Verify that a given token matches the one stored in session.
     */
    public static function verify($token) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $stored = $_SESSION['csrf_token'] ?? '';
        if (empty($stored) || !is_string($token) || empty($token)) {
            return false;
        }
        return hash_equals($stored, $token);
    }

    /**
     * Helper to validate that POST requests include a valid CSRF token.
     */
    public static function validateRequest() {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!self::verify($token)) {
                http_response_code(403);
                die("Forbidden: CSRF validation failed.");
            }
        }
    }
}
