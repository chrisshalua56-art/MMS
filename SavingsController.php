<?php

namespace App\Controllers;

use App\Models\Savings;
use App\Models\Client;
use Core\Auth;

class SavingsController {
    public function index() {
        Auth::requireLogin();

        $savingsModel = new Savings();
        $accounts = $savingsModel->all();

        $pageTitle = "Savings Accounts";
        require __DIR__ . '/../../views/savings/index.php';
    }

    public function create() {
        Auth::requireRole(['Admin', 'Manager', 'Loan Officer']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $clientId = (int)($_POST['client_id'] ?? 0);
            if ($clientId > 0) {
                $savingsModel = new Savings();
                if (!$savingsModel->getByClientId($clientId)) {
                    $savingsModel->create($clientId);
                    \App\Models\Audit::log('Savings Account Opened', "Opened savings account for client ID: $clientId");
                }
            }

            header('Location: ' . url('savings'));
            exit;
        }

        $clientModel = new Client();
        $clients = $clientModel->all();

        $pageTitle = "Open Savings Account";
        require __DIR__ . '/../../views/savings/create.php';
    }

    public function view() {
        Auth::requireLogin();

        $id = $_GET['id'] ?? null;
        if (!$id) {
            header('Location: ' . url('savings'));
            exit;
        }

        $savingsModel = new Savings();
        $account = $savingsModel->find($id);

        if (!$account) {
            http_response_code(404);
            die("Account not found");
        }

        $transactions = $savingsModel->getTransactions($id);

        $pageTitle = "Account Details - " . $account['account_number'];
        require __DIR__ . '/../../views/savings/view.php';
    }

    public function deposit() {
        Auth::requireRole(['Admin', 'Manager', 'Cashier']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $accountId = (int)($_POST['account_id'] ?? 0);
            $amount    = round((float)($_POST['amount'] ?? 0), 2);
            $remarks   = trim($_POST['remarks'] ?? '');

            if ($accountId > 0 && $amount > 0) {
                $savingsModel = new Savings();
                $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
                if ($savingsModel->recordTransaction($accountId, 'Deposit', $amount, $remarks, 'Cash', $userId)) {
                    \App\Models\Audit::log('Savings Deposit', "Amount: $amount to Account: $accountId");

                    $account = $savingsModel->find($accountId);
                    if ($account) {
                        $clientModel = new Client();
                        $client = $clientModel->find($account['client_id']);
                        if ($client) {
                            \App\Services\NotificationService::notifySavingsDeposit($client, $amount, $account['balance']);
                        }
                    }
                    header('Location: ' . url('savings/view?id=' . $accountId . '&success=deposit'));
                    exit;
                }
            }

            header('Location: ' . url('savings/view?id=' . $accountId . '&error=transaction_failed'));
            exit;
        }
    }

    public function withdraw() {
        Auth::requireRole(['Admin', 'Manager', 'Cashier']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $accountId = (int)($_POST['account_id'] ?? 0);
            $amount    = round((float)($_POST['amount'] ?? 0), 2);
            $remarks   = trim($_POST['remarks'] ?? '');

            if ($accountId > 0 && $amount > 0) {
                $savingsModel = new Savings();
                $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
                if ($savingsModel->recordTransaction($accountId, 'Withdrawal', $amount, $remarks, 'Cash', $userId)) {
                    \App\Models\Audit::log('Savings Withdrawal', "Amount: $amount from Account: $accountId");

                    $account = $savingsModel->find($accountId);
                    if ($account) {
                        $clientModel = new Client();
                        $client = $clientModel->find($account['client_id']);
                        if ($client) {
                            \App\Services\NotificationService::notifySavingsWithdrawal($client, $amount, $account['balance']);
                        }
                    }
                    header('Location: ' . url('savings/view?id=' . $accountId . '&success=withdrawal'));
                    exit;
                }
            }

            header('Location: ' . url('savings/view?id=' . $accountId . '&error=insufficient_balance'));
            exit;
        }
    }
}
