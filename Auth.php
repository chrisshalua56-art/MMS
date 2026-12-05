<?php

namespace Core;

class Auth {
    private static function isSecureRequest(): bool {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) == 443);
    }

    public static function hashToken(string $rawToken): string {
        return hash('sha256', $rawToken);
    }

    public static function setRememberCookie(string $name, string $rawToken, int $days = 30): void {
        setcookie($name, $rawToken, [
            'expires'  => time() + ($days * 86400),
            'path'     => '/',
            'domain'   => '',
            'secure'   => self::isSecureRequest(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function clearCookie(string $name): void {
        setcookie($name, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'domain'   => '',
            'secure'   => self::isSecureRequest(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    // --- Simple session-scoped login rate limiting ---
    public static function isRateLimited(string $bucket, int $maxAttempts = 5, int $windowSeconds = 900): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $key = 'rate_limit_' . $bucket;
        $attempts = $_SESSION[$key] ?? [];
        $cutoff = time() - $windowSeconds;
        $attempts = array_values(array_filter($attempts, fn($ts) => $ts >= $cutoff));
        $_SESSION[$key] = $attempts;
        return count($attempts) >= $maxAttempts;
    }

    public static function recordFailedAttempt(string $bucket): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $key = 'rate_limit_' . $bucket;
        $_SESSION[$key][] = time();
    }

    public static function clearFailedAttempts(string $bucket): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION['rate_limit_' . $bucket]);
    }

    // --- Staff Authentication ---
    public static function login($user) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);
        // Isolate staff session from any previous client portal session
        unset($_SESSION['client_id'], $_SESSION['client_name'], $_SESSION['client_id_number']);

        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['name'];
    }

    public static function logout() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (isset($_SESSION['user_id'])) {
            $db = Database::getInstance();
            $stmt = $db->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
        }
        if (isset($_COOKIE['remember_user'])) {
            self::clearCookie('remember_user');
        }
        unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['user_name'], $_SESSION['csrf_token']);
        session_destroy();
        $_SESSION = [];
    }

    public static function isLoggedIn() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (isset($_SESSION['user_id'])) {
            return true;
        }
        if (isset($_COOKIE['remember_user'])) {
            $tokenHash = self::hashToken($_COOKIE['remember_user']);
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT * FROM users WHERE remember_token = ?");
            $stmt->execute([$tokenHash]);
            $user = $stmt->fetch();
            if ($user) {
                self::login($user);
                return true;
            }
            self::clearCookie('remember_user');
        }
        return false;
    }

    public static function getRole() {
        return $_SESSION['user_role'] ?? null;
    }

    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
            exit;
        }
    }

    public static function requireRole($roles) {
        self::requireLogin();
        $userRole = self::getRole();

        $allowed = is_array($roles) ? $roles : [$roles];
        if (!in_array($userRole, $allowed, true) && $userRole !== 'Admin') {
            http_response_code(403);
            die("Unauthorized: This action requires " . implode(' or ', $allowed) . " privileges.");
        }
    }

    // --- Client Authentication ---
    public static function clientLogin($client) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);
        // Isolate client portal session from any previous staff session
        unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['user_name']);

        $_SESSION['client_id']        = $client['id'];
        $_SESSION['client_name']      = $client['first_name'] . ' ' . $client['last_name'];
        $_SESSION['client_id_number'] = $client['id_number'];
    }

    public static function clientLogout() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (isset($_SESSION['client_id'])) {
            $db = Database::getInstance();
            $stmt = $db->prepare("UPDATE clients SET remember_token = NULL WHERE id = ?");
            $stmt->execute([$_SESSION['client_id']]);
        }
        if (isset($_COOKIE['remember_client'])) {
            self::clearCookie('remember_client');
        }
        unset($_SESSION['client_id'], $_SESSION['client_name'], $_SESSION['client_id_number'], $_SESSION['csrf_token']);
        session_destroy();
        $_SESSION = [];
    }

    public static function isClientLoggedIn() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $db = Database::getInstance();

        if (isset($_SESSION['client_id'])) {
            $stmt = $db->prepare("SELECT status FROM clients WHERE id = ?");
            $stmt->execute([$_SESSION['client_id']]);
            $row = $stmt->fetch();
            if ($row && ($row['status'] ?? 'Active') === 'Active') {
                return true;
            }
            unset($_SESSION['client_id'], $_SESSION['client_name'], $_SESSION['client_id_number']);
            return false;
        }
        if (isset($_COOKIE['remember_client'])) {
            $tokenHash = self::hashToken($_COOKIE['remember_client']);
            $stmt = $db->prepare("SELECT * FROM clients WHERE remember_token = ? AND status = 'Active'");
            $stmt->execute([$tokenHash]);
            $client = $stmt->fetch();
            if ($client) {
                self::clientLogin($client);
                return true;
            }
            self::clearCookie('remember_client');
        }
        return false;
    }

    public static function requireClientLogin() {
        if (!self::isClientLoggedIn()) {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/client/login');
            exit;
        }
    }
}
