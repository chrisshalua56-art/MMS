<?php

namespace App\Controllers;

use App\Models\Investment;
use App\Models\Client;
use Core\Auth;

class InvestmentController {
    public function index() {
        Auth::requireLogin();

        $investmentModel = new Investment();
        $investments = $investmentModel->getAllInvestments();

        $pageTitle = "Investment Management";
        require __DIR__ . '/../../views/investments/index.php';
    }

    public function products() {
        Auth::requireLogin();

        $investmentModel = new Investment();
        $products = $investmentModel->getAllProducts();

        $pageTitle = "Investment Products";
        require __DIR__ . '/../../views/investments/products.php';
    }

    public function create() {
        Auth::requireRole(['Admin', 'Manager', 'Loan Officer']);

        $clientModel = new Client();
        $investmentModel = new Investment();

        $clients = $clientModel->all();
        $products = $investmentModel->getAllProducts();
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $clientId   = (int)($_POST['client_id'] ?? 0);
            $productId  = (int)($_POST['product_id'] ?? 0);
            $principal  = round((float)($_POST['principal_amount'] ?? 0), 2);
            $rate       = (float)($_POST['interest_rate'] ?? 0);
            $termMonths = (int)($_POST['term_months'] ?? 0);
            $startDate  = trim($_POST['start_date'] ?? date('Y-m-d'));

            $product = $investmentModel->getProduct($productId);
            if (!$product || $product['status'] !== 'Active') {
                $error = "Please select an active investment product.";
            } elseif ($principal < (float)$product['min_amount'] || ($product['max_amount'] !== null && $principal > (float)$product['max_amount'])) {
                $error = "Principal amount is outside the allowed product range.";
            } elseif ($rate < 0 || $termMonths <= 0) {
                $error = "Invalid interest rate or term.";
            } else {
                $data = [
                    'client_id'        => $clientId,
                    'product_id'       => $productId,
                    'principal_amount' => $principal,
                    'interest_rate'    => $rate,
                    'term_months'      => $termMonths,
                    'start_date'       => $startDate,
                ];

                $fundingChannel = trim($_POST['funding_channel'] ?? 'Cash');
                $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
                $investmentId = $investmentModel->create($data, $fundingChannel, $userId);

                if ($investmentId) {
                    \App\Models\Audit::log('Investment Created', "Created investment ID: $investmentId for client ID: {$clientId}");
                    header('Location: ' . url('investments/view?id=' . $investmentId));
                    exit;
                }
                $error = "Failed to create investment.";
            }
        }

        $pageTitle = "Create Investment";
        require __DIR__ . '/../../views/investments/create.php';
    }

    public function view() {
        Auth::requireLogin();

        $id = $_GET['id'] ?? null;
        if (!$id) {
            header('Location: ' . url('investments'));
            exit;
        }

        $investmentModel = new Investment();
        $investment = $investmentModel->find($id);

        if (!$investment) {
            http_response_code(404);
            die("Investment not found");
        }

        $transactions = $investmentModel->getTransactions($id);

        $pageTitle = "Investment Details - " . $investment['investment_number'];
        require __DIR__ . '/../../views/investments/view.php';
    }

    public function creditInterest() {
        Auth::requireRole(['Manager', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('investments'));
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        $amount = round((float)($_POST['interest_amount'] ?? 0), 2);

        if ($id > 0 && $amount > 0) {
            $investmentModel = new Investment();
            $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
            $success = $investmentModel->creditInterest($id, $amount, $userId);

            if ($success) {
                \App\Models\Audit::log('Interest Credit', "Credited interest of $amount to investment ID: $id");
                header('Location: ' . url('investments/view?id=' . $id . '&msg=interest_credited'));
                exit;
            }
        }

        header('Location: ' . url('investments/view?id=' . $id . '&error=action_failed'));
        exit;
    }

    public function mature() {
        Auth::requireRole(['Manager', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('investments'));
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);

        if ($id > 0) {
            $investmentModel = new Investment();
            $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
            $success = $investmentModel->processMaturity($id, $userId);

            if ($success) {
                \App\Models\Audit::log('Investment Maturity', "Processed maturity for investment ID: $id");
                header('Location: ' . url('investments/view?id=' . $id . '&msg=matured'));
                exit;
            }
        }

        header('Location: ' . url('investments/view?id=' . $id . '&error=action_failed'));
        exit;
    }
}
