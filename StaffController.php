<?php

namespace App\Controllers;

use App\Models\User;
use Core\Auth;

class StaffController {
    private const ALLOWED_ROLES = ['Admin', 'Loan Officer', 'Manager', 'Cashier', 'Recovery Officer'];

    public function index() {
        Auth::requireRole('Admin');

        $userModel = new User();
        $search = trim($_GET['search'] ?? '');

        if ($search !== '') {
            $staff = $userModel->search($search);
        } else {
            $staff = $userModel->all();
        }

        $pageTitle = "Staff Management";
        require __DIR__ . '/../../views/staff/index.php';
    }

    public function create() {
        Auth::requireRole('Admin');

        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name     = trim($_POST['name'] ?? '');
            $email    = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $role     = $_POST['role'] ?? 'Loan Officer';

            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Valid name and email are required.";
            } elseif (strlen($password) < 8) {
                $error = "Password must be at least 8 characters.";
            } elseif (!in_array($role, self::ALLOWED_ROLES, true)) {
                $error = "Invalid role selected.";
            } else {
                $userModel = new User();
                if ($userModel->findByEmail($email)) {
                    $error = "A staff account with that email already exists.";
                } else {
                    $data = [
                        'name'     => $name,
                        'email'    => $email,
                        'password' => $password,
                        'role'     => $role,
                    ];

                    if ($userModel->create($data)) {
                        \App\Models\Audit::log('Staff Created', "New user: {$email} with role: {$role}");
                        header('Location: ' . url('staff'));
                        exit;
                    }
                    $error = "Failed to create staff member.";
                }
            }
        }

        $pageTitle = "Add New Staff";
        require __DIR__ . '/../../views/staff/create.php';
    }

    public function delete() {
        Auth::requireRole('Admin');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);

            if ($id === (int)($_SESSION['user_id'] ?? 0)) {
                header('Location: ' . url('staff?error=self_delete'));
                exit;
            }

            if ($id > 0) {
                $userModel = new User();
                if ($userModel->delete($id)) {
                    \App\Models\Audit::log('Staff Deleted', "Deleted user ID: $id");
                }
            }

            header('Location: ' . url('staff'));
            exit;
        }
    }

    public function resetPassword() {
        Auth::requireRole('Admin');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            $newPassword = $_POST['new_password'] ?? '';

            if (strlen($newPassword) < 8) {
                header('Location: ' . url('staff?error=password_too_short'));
                exit;
            }

            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

            $db = \Core\Database::getInstance();
            $stmt = $db->prepare("UPDATE users SET password = ?, remember_token = NULL, reset_token = NULL, reset_expires = NULL WHERE id = ?");
            if ($stmt->execute([$hashedPassword, $id])) {
                \App\Models\Audit::log('Staff Password Reset', "Admin reset password for user ID: $id");
                header('Location: ' . url('staff?success=password_reset'));
                exit;
            }
        }

        header('Location: ' . url('staff'));
        exit;
    }
}
