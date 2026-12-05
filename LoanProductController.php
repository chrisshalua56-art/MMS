<?php

namespace App\Controllers;

use Core\Auth;
use Core\Database;

class LoanProductController {

    private $db;

    private const ALLOWED_FREQUENCIES = ['Daily', 'Weekly', 'Biweekly', 'Monthly', 'Quarterly'];
    private const ALLOWED_STATUSES    = ['Active', 'Inactive'];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function index() {
        Auth::requireLogin();

        $stmt = $this->db->query("SELECT * FROM loan_products ORDER BY created_at DESC");
        $products = $stmt->fetchAll();

        $pageTitle = "Loan Products";
        $successMsg = $_SESSION['success_msg'] ?? null;
        $errorMsg = $_SESSION['error_msg'] ?? null;
        unset($_SESSION['success_msg'], $_SESSION['error_msg']);

        require __DIR__ . '/../../views/loan_products/index.php';
    }

    private function validateProductInput(array $post): array {
        $name         = trim($post['name'] ?? '');
        $description  = trim($post['description'] ?? '');
        $interestRate = (float)($post['interest_rate'] ?? -1);
        $termMonths   = (int)($post['term_months'] ?? 0);
        $minAmount    = round((float)($post['min_amount'] ?? 0), 2);
        $maxAmount    = round((float)($post['max_amount'] ?? 0), 2);
        $frequency    = $post['repayment_frequency'] ?? 'Monthly';
        $graceDays    = max(0, (int)($post['grace_period_days'] ?? 0));
        $penaltyRate  = max(0.0, (float)($post['penalty_rate'] ?? 0));
        $collateral   = trim($post['collateral_required'] ?? '');
        $status       = $post['status'] ?? 'Active';

        if ($name === '') {
            throw new \InvalidArgumentException('Product name is required.');
        }
        if ($interestRate < 0 || $interestRate > 200) {
            throw new \InvalidArgumentException('Interest rate must be between 0% and 200%.');
        }
        if ($termMonths < 1 || $termMonths > 120) {
            throw new \InvalidArgumentException('Term must be between 1 and 120 months.');
        }
        if ($minAmount <= 0 || $maxAmount < $minAmount) {
            throw new \InvalidArgumentException('Maximum amount must be greater than or equal to minimum amount (and > 0).');
        }
        if (!in_array($frequency, self::ALLOWED_FREQUENCIES, true)) {
            throw new \InvalidArgumentException('Invalid repayment frequency.');
        }
        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            $status = 'Active';
        }

        return [
            $name, $description, $interestRate, $termMonths, $minAmount, $maxAmount,
            $frequency, $graceDays, $penaltyRate, $collateral, $status
        ];
    }

    public function create() {
        Auth::requireLogin();
        Auth::requireRole(['Admin', 'Manager']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $params = $this->validateProductInput($_POST);

                $stmt = $this->db->prepare(
                    "INSERT INTO loan_products
                    (name, description, interest_rate, term_months, min_amount, max_amount,
                     repayment_frequency, grace_period_days, penalty_rate, collateral_required, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute($params);

                \App\Models\Audit::log('Loan Product Created', 'Created loan product: ' . $params[0]);

                $_SESSION['success_msg'] = 'Loan product created successfully!';
                header('Location: ' . url('loan-products'));
                exit;
            } catch (\Exception $e) {
                $_SESSION['error_msg'] = 'Failed to create loan product: ' . $e->getMessage();
            }
        }

        $pageTitle = "Create Loan Product";
        require __DIR__ . '/../../views/loan_products/create.php';
    }

    public function edit() {
        Auth::requireLogin();
        Auth::requireRole(['Admin', 'Manager']);

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            header('Location: ' . url('loan-products'));
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $params = $this->validateProductInput($_POST);
                $params[] = $id;

                $stmt = $this->db->prepare(
                    "UPDATE loan_products SET
                    name = ?, description = ?, interest_rate = ?, term_months = ?,
                    min_amount = ?, max_amount = ?, repayment_frequency = ?,
                    grace_period_days = ?, penalty_rate = ?, collateral_required = ?, status = ?
                    WHERE id = ?"
                );
                $stmt->execute($params);

                \App\Models\Audit::log('Loan Product Updated', 'Updated loan product ID: ' . $id);

                $_SESSION['success_msg'] = 'Loan product updated successfully!';
                header('Location: ' . url('loan-products'));
                exit;
            } catch (\Exception $e) {
                $_SESSION['error_msg'] = 'Failed to update loan product: ' . $e->getMessage();
            }
        }

        $stmt = $this->db->prepare("SELECT * FROM loan_products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if (!$product) {
            $_SESSION['error_msg'] = 'Loan product not found';
            header('Location: ' . url('loan-products'));
            exit;
        }

        $pageTitle = "Edit Loan Product";
        require __DIR__ . '/../../views/loan_products/edit.php';
    }

    public function view() {
        Auth::requireLogin();

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            header('Location: ' . url('loan-products'));
            exit;
        }

        $stmt = $this->db->prepare("SELECT * FROM loan_products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if (!$product) {
            $_SESSION['error_msg'] = 'Loan product not found';
            header('Location: ' . url('loan-products'));
            exit;
        }

        $stmt = $this->db->prepare(
            "SELECT l.*, c.first_name, c.last_name
             FROM loans l
             JOIN clients c ON l.client_id = c.id
             WHERE l.product_id = ?
             ORDER BY l.created_at DESC
             LIMIT 10"
        );
        $stmt->execute([$id]);
        $recentLoans = $stmt->fetchAll();

        $stmt = $this->db->prepare(
            "SELECT
                COUNT(*) as total_loans,
                COALESCE(SUM(CASE WHEN status IN ('Disbursed', 'Defaulted') THEN 1 ELSE 0 END), 0) as active_loans,
                COALESCE(SUM(CASE WHEN status IN ('Disbursed', 'Paid', 'Defaulted') THEN amount ELSE 0 END), 0) as total_disbursed,
                COALESCE(SUM(CASE WHEN status = 'Paid' THEN amount ELSE 0 END), 0) as total_repaid
             FROM loans
             WHERE product_id = ?"
        );
        $stmt->execute([$id]);
        $stats = $stmt->fetch();

        $pageTitle = "Loan Product Details";
        require __DIR__ . '/../../views/loan_products/view.php';
    }

    public function toggleStatus() {
        Auth::requireLogin();
        Auth::requireRole(['Admin', 'Manager']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('loan-products'));
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            header('Location: ' . url('loan-products'));
            exit;
        }

        $stmt = $this->db->prepare(
            "UPDATE loan_products SET status = IF(status = 'Active', 'Inactive', 'Active') WHERE id = ?"
        );
        $stmt->execute([$id]);

        \App\Models\Audit::log('Loan Product Status Toggled', 'Toggled status for loan product ID: ' . $id);
        $_SESSION['success_msg'] = 'Loan product status updated';
        header('Location: ' . url('loan-products'));
        exit;
    }
}
