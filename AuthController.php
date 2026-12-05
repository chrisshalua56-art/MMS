<?php

namespace App\Controllers;

use App\Models\User;
use Core\Auth;

class AuthController {
    public function login() {
        if (Auth::isLoggedIn()) {
            header('Location: ' . url(''));
            exit;
        }

        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (Auth::isRateLimited('staff_login')) {
                $error = "Too many failed login attempts. Please wait 15 minutes and try again.";
            } else {
                $email    = trim($_POST['email'] ?? '');
                $password = $_POST['password'] ?? '';

                $userModel = new User();
                $user = $userModel->findByEmail($email);

                if ($user && password_verify($password, $user['password'])) {
                    Auth::clearFailedAttempts('staff_login');
                    Auth::login($user);

                    // Handle Remember Me (store SHA-256 hash in DB, hardened cookie flags)
                    if (isset($_POST['remember'])) {
                        $token = bin2hex(random_bytes(32));
                        $tokenHash = Auth::hashToken($token);
                        $db = \Core\Database::getInstance();
                        $stmt = $db->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                        $stmt->execute([$tokenHash, $user['id']]);
                        Auth::setRememberCookie('remember_user', $token, 30);
                    }

                    \App\Models\Audit::log('User Login', "User: {$user['email']} logged in.");
                    header('Location: ' . url(''));
                    exit;
                } else {
                    Auth::recordFailedAttempt('staff_login');
                    $error = "Invalid email or password";
                }
            }
        }

        require __DIR__ . '/../../views/login.php';
    }

    public function logout() {
        Auth::logout();
        header('Location: ' . url('login'));
        exit;
    }

    public function forgotPassword() {
        $error = null;
        $success = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $db = \Core\Database::getInstance();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                $token = bin2hex(random_bytes(32));
                $tokenHash = Auth::hashToken($token);

                $stmt = $db->prepare("UPDATE users SET reset_token = ?, reset_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?");
                $stmt->execute([$tokenHash, $user['id']]);

                $resetUrl = full_url('reset-password?token=' . urlencode($token));

                $emailMessage = "Dear " . ($user['name'] ?? 'User') . ",\n\n" .
                                "You have requested to reset your password. Please click the link below to reset it:\n" .
                                $resetUrl . "\n\n" .
                                "This link expires in 1 hour. If you did not request this, please ignore this email.\n\n" .
                                "Best regards,\nMMS Team";

                \App\Services\NotificationService::sendEmail($email, "Password Reset Request", $emailMessage, true);
            }

            // Generic message to prevent account enumeration
            $success = "If an account with that email address exists, a password reset link has been sent.";
        }

        require __DIR__ . '/../../views/forgot_password.php';
    }

    public function resetPassword() {
        $error = null;
        $token = $_GET['token'] ?? '';

        if (!$token) {
            http_response_code(400);
            die("Invalid request: missing token.");
        }

        $tokenHash = Auth::hashToken($token);
        $db = \Core\Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM users WHERE reset_token = ? AND reset_expires > NOW()");
        $stmt->execute([$tokenHash]);
        $user = $stmt->fetch();

        if (!$user) {
            http_response_code(400);
            die("Invalid or expired reset token.");
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if (strlen($password) < 8) {
                $error = "Password must be at least 8 characters.";
            } elseif ($password !== $confirmPassword) {
                $error = "Passwords do not match.";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare(
                    "UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL, remember_token = NULL WHERE id = ?"
                );
                $stmt->execute([$hashedPassword, $user['id']]);

                header('Location: ' . url('login?reset_success=1'));
                exit;
            }
        }

        require __DIR__ . '/../../views/reset_password.php';
    }
}
