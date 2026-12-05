<?php
namespace App\Controllers;

use Core\Auth;
use Core\Database;
use App\Models\Client;

class ClientAuthController {

    public function login() {
        if (Auth::isClientLoggedIn()) {
            header('Location: ' . url('client/dashboard'));
            exit;
        }

        $error = null;
        $success = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (Auth::isRateLimited('client_login')) {
                $error = "Too many failed login attempts. Please wait 15 minutes and try again.";
            } else {
                $email    = trim($_POST['email'] ?? '');
                $password = $_POST['password'] ?? '';

                $db = Database::getInstance();
                $stmt = $db->prepare("SELECT * FROM clients WHERE email = ?");
                $stmt->execute([$email]);
                $client = $stmt->fetch();

                if ($client && !empty($client['password']) && password_verify($password, $client['password'])) {
                    if (($client['status'] ?? 'Active') !== 'Active') {
                        $error = "Your account is currently {$client['status']}. Please contact support.";
                    } else {
                        Auth::clearFailedAttempts('client_login');
                        Auth::clientLogin($client);

                        if (isset($_POST['remember'])) {
                            $token = bin2hex(random_bytes(32));
                            $tokenHash = Auth::hashToken($token);
                            $stmt = $db->prepare("UPDATE clients SET remember_token = ? WHERE id = ?");
                            $stmt->execute([$tokenHash, $client['id']]);
                            Auth::setRememberCookie('remember_client', $token, 30);
                        }

                        \App\Models\Audit::log('Client Portal Login', "Client ID: {$client['id']} logged in to portal.");
                        header('Location: ' . url('client/dashboard'));
                        exit;
                    }
                } else {
                    Auth::recordFailedAttempt('client_login');
                    $error = "Invalid email or password. Please try again.";
                }
            }
        }

        require __DIR__ . '/../../views/client/login.php';
    }

    public function logout() {
        Auth::clientLogout();
        header('Location: ' . url('client/login'));
        exit;
    }

    public function forgotPassword() {
        $error = null;
        $success = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT * FROM clients WHERE email = ? AND status = 'Active'");
            $stmt->execute([$email]);
            $client = $stmt->fetch();

            if ($client) {
                $token = bin2hex(random_bytes(32));
                $tokenHash = Auth::hashToken($token);

                $stmt = $db->prepare("UPDATE clients SET reset_token = ?, reset_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?");
                $stmt->execute([$tokenHash, $client['id']]);

                $resetUrl = full_url('client/reset-password?token=' . urlencode($token));

                $emailMessage = "Dear " . ($client['first_name'] ?? 'Client') . ",\n\n" .
                                "You have requested to reset your password. Please click the link below to reset it:\n" .
                                $resetUrl . "\n\n" .
                                "This link expires in 1 hour. If you did not request this, please ignore this email.\n\n" .
                                "Best regards,\nMMS Team";

                \App\Services\NotificationService::sendEmail($email, "Password Reset Request", $emailMessage, true);
            }

            $success = "If an active account with that email address exists, a password reset link has been sent.";
        }

        require __DIR__ . '/../../views/client/forgot_password.php';
    }

    public function resetPassword() {
        $error = null;
        $token = $_GET['token'] ?? '';

        if (!$token) {
            http_response_code(400);
            die("Invalid request: missing token.");
        }

        $tokenHash = Auth::hashToken($token);
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM clients WHERE reset_token = ? AND reset_expires > NOW() AND status = 'Active'");
        $stmt->execute([$tokenHash]);
        $client = $stmt->fetch();

        if (!$client) {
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
                    "UPDATE clients SET password = ?, reset_token = NULL, reset_expires = NULL, remember_token = NULL WHERE id = ?"
                );
                $stmt->execute([$hashedPassword, $client['id']]);

                header('Location: ' . url('client/login?reset_success=1'));
                exit;
            }
        }

        require __DIR__ . '/../../views/client/reset_password.php';
    }

    public function register() {
        if (Auth::isClientLoggedIn()) {
            header('Location: ' . url('client/dashboard'));
            exit;
        }

        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $firstName        = trim($_POST['first_name']        ?? '');
            $middleName       = trim($_POST['middle_name']       ?? '');
            $lastName         = trim($_POST['last_name']         ?? '');
            $idNumber         = trim($_POST['id_number']         ?? '');
            $phone            = trim($_POST['phone']             ?? '');
            $email            = trim($_POST['email']             ?? '');
            $address          = trim($_POST['address']           ?? '');
            $dateOfBirth      = trim($_POST['date_of_birth']     ?? '');
            $gender           = trim($_POST['gender']            ?? '');
            $occupation       = trim($_POST['occupation']        ?? '');
            $employer         = trim($_POST['employer']          ?? '');
            $monthlyIncome    = max(0.0, floatval($_POST['monthly_income'] ?? 0));
            $businessName     = trim($_POST['business_name']     ?? '');
            $businessType     = trim($_POST['business_type']     ?? '');
            $businessLocation = trim($_POST['business_location'] ?? '');
            $password         = $_POST['password']               ?? '';

            $validGenders = ['Male', 'Female', 'Other'];

            if (!$firstName || !$lastName || !$idNumber || !$email || !$password || !in_array($gender, $validGenders, true) || !$dateOfBirth || !$occupation) {
                $error = "Please fill in all required fields.";
            } elseif (strlen($password) < 8) {
                $error = "Password must be at least 8 characters.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Please enter a valid email address.";
            } else {
                $db = Database::getInstance();

                $stmt = $db->prepare("SELECT id FROM clients WHERE id_number = ?");
                $stmt->execute([$idNumber]);
                if ($stmt->fetch()) {
                    $error = "An account with this National ID already exists.";
                } else {
                    $stmt = $db->prepare("SELECT id FROM clients WHERE email = ?");
                    $stmt->execute([$email]);
                    if ($stmt->fetch()) {
                        $error = "An account with this email address already exists.";
                    } else {
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                        $db->beginTransaction();
                        try {
                            $sql = "INSERT INTO clients
                                        (first_name, middle_name, last_name, id_number, phone, email, address,
                                         date_of_birth, gender, occupation, employer, monthly_income,
                                         business_name, business_type, business_location,
                                         password, kyc_status, risk_rating, status)
                                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'Pending','Medium','Active')";
                            $stmt = $db->prepare($sql);
                            $stmt->execute([
                                $firstName, $middleName ?: null, $lastName, $idNumber, $phone, $email, $address,
                                $dateOfBirth ?: null, $gender, $occupation, $employer, $monthlyIncome,
                                $businessName ?: null, $businessType ?: null, $businessLocation ?: null,
                                $hashedPassword
                            ]);

                            $clientId = $db->lastInsertId();

                            $accountNumber = 'SA-' . str_pad((string)$clientId, 6, '0', STR_PAD_LEFT);
                            $db->prepare("INSERT INTO savings_accounts (client_id, account_number, balance, status) VALUES (?,?,0.00,'Active')")
                               ->execute([$clientId, $accountNumber]);

                            $db->commit();

                            $stmt = $db->prepare("SELECT * FROM clients WHERE id = ?");
                            $stmt->execute([$clientId]);
                            $client = $stmt->fetch();

                            Auth::clientLogin($client);
                            \App\Models\Audit::log('Client Self-Registration', "Client ID: $clientId registered online.");

                            header('Location: ' . url('client/dashboard?welcome=1'));
                            exit;
                        } catch (\Exception $e) {
                            $db->rollBack();
                            error_log("Client registration failed: " . $e->getMessage());
                            $error = "Registration failed. Please try again.";
                        }
                    }
                }
            }
        }

        require __DIR__ . '/../../views/client/register.php';
    }
}
