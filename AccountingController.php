<?php

namespace App\Controllers;

use Core\Auth;
use Core\Database;
use App\Models\Loan;
use App\Models\Savings;
use App\Models\Client;
use App\Models\PaymentRequest;
use App\Models\Audit;
use App\Services\LedgerService;
use App\Services\NotificationService;

class AccountingController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    private function hasTellerTable(): bool {
        try {
            return (bool)$this->db->query("SHOW TABLES LIKE 'teller_sessions'")->fetch();
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function index() {
        Auth::requireRole(['Admin', 'Manager', 'Cashier']);

        $prModel         = new PaymentRequest();
        $pendingRequests = $prModel->getPending();
        $recentRequests  = $prModel->getRecent(15);

        $glReady         = LedgerService::isReady();
        $trialBalance    = LedgerService::getTrialBalance();
        $incomeStatement = LedgerService::getIncomeStatement();
        $balanceSheet    = LedgerService::getBalanceSheet();
        $journalEntries  = LedgerService::getRecentJournalEntries(25);
        $parAging        = LedgerService::getParAgingReport();

        // Teller EOD session state for current user + recent closed sessions
        $tellerReady    = $this->hasTellerTable();
        $activeSession  = null;
        $sessionMetrics = ['cash_in' => 0.0, 'cash_out' => 0.0, 'expected_closing' => 0.0];
        $tellerHistory  = [];

        if ($tellerReady) {
            $userId = (int)($_SESSION['user_id'] ?? 0);
            $stmt = $this->db->prepare("SELECT * FROM teller_sessions WHERE user_id = ? AND status = 'Open' ORDER BY opened_at DESC LIMIT 1");
            $stmt->execute([$userId]);
            $activeSession = $stmt->fetch() ?: null;

            if ($activeSession) {
                $since = $activeSession['opened_at'];

                // Cash In: Cash loan repayments + Cash savings deposits since till opened
                $qRep = $this->db->prepare(
                    "SELECT COALESCE(SUM(amount), 0) as t FROM payment_transactions
                     WHERE payment_method = 'Cash' AND received_by = ? AND created_at >= ?"
                );
                $qRep->execute([$userId, $since]);
                $cashRepayments = (float)$qRep->fetch()['t'];

                $qSavIn = $this->db->prepare(
                    "SELECT COALESCE(SUM(amount), 0) as t FROM savings_transactions
                     WHERE transaction_type = 'Deposit' AND created_at >= ?"
                );
                $qSavIn->execute([$since]);
                $cashSavIn = (float)$qSavIn->fetch()['t'];

                // Cash Out: Cash savings withdrawals + Cash disbursements since till opened
                $qSavOut = $this->db->prepare(
                    "SELECT COALESCE(SUM(amount), 0) as t FROM savings_transactions
                     WHERE transaction_type = 'Withdrawal' AND created_at >= ?"
                );
                $qSavOut->execute([$since]);
                $cashSavOut = (float)$qSavOut->fetch()['t'];

                $qDisb = $this->db->prepare(
                    "SELECT COALESCE(SUM(amount), 0) as t FROM loans
                     WHERE status IN ('Disbursed','Paid','Defaulted') AND disbursed_by = ? AND updated_at >= ?"
                );
                $qDisb->execute([$userId, $since]);
                $cashDisb = (float)$qDisb->fetch()['t'];

                $cashIn  = round($cashRepayments + $cashSavIn, 2);
                $cashOut = round($cashSavOut + $cashDisb, 2);

                $sessionMetrics = [
                    'cash_in'          => $cashIn,
                    'cash_out'         => $cashOut,
                    'expected_closing' => round((float)$activeSession['opening_float'] + $cashIn - $cashOut, 2),
                ];
            }

            $tellerHistory = $this->db->query(
                "SELECT ts.*, u.name as cashier_name
                 FROM teller_sessions ts
                 JOIN users u ON ts.user_id = u.id
                 ORDER BY ts.opened_at DESC LIMIT 15"
            )->fetchAll();
        }

        $successMsg = $_SESSION['acct_success'] ?? null;
        $errorMsg   = $_SESSION['acct_error'] ?? null;
        unset($_SESSION['acct_success'], $_SESSION['acct_error']);

        $pageTitle = "Accounting & Treasury";
        require __DIR__ . '/../../views/accounting/index.php';
    }

    public function approvePaymentRequest() {
        Auth::requireRole(['Admin', 'Manager', 'Cashier']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('accounting'));
            exit;
        }

        $id      = (int)($_POST['id'] ?? 0);
        $notes   = trim($_POST['review_notes'] ?? 'Verified by cashier');
        $actorId = (int)($_SESSION['user_id'] ?? 0);

        $prModel = new PaymentRequest();
        $req = $prModel->find($id);

        if (!$req || $req['status'] !== 'Pending') {
            $_SESSION['acct_error'] = "Payment request not found or already processed.";
            header('Location: ' . url('accounting'));
            exit;
        }

        $ok = false;
        if ($req['request_type'] === 'Loan Repayment' && !empty($req['repayment_id'])) {
            $loanModel = new Loan();
            $ref = $req['transaction_reference'] ?: ('VER-' . $req['id'] . '-' . date('YmdHis'));
            $ok = $loanModel->recordPayment(
                (int)$req['repayment_id'],
                (float)$req['amount'],
                (string)$req['payment_method'],
                $ref,
                $actorId
            );
            if ($ok) {
                $clientModel = new Client();
                $client = $clientModel->find($req['client_id']);
                if ($client && !empty($req['loan_id'])) {
                    $quote = $loanModel->getEarlyPayoffQuote((int)$req['loan_id']);
                    NotificationService::notifyLoanRepayment($client, (float)$req['amount'], $quote['total']);
                }
            }
        } elseif ($req['request_type'] === 'Savings Deposit' && !empty($req['savings_account_id'])) {
            $savingsModel = new Savings();
            $channel = Loan::normalizePaymentMethod((string)$req['payment_method']);
            $remarks = "Verified client deposit via {$req['payment_method']}" . (!empty($req['transaction_reference']) ? " (Ref: {$req['transaction_reference']})" : '');
            $ok = $savingsModel->recordTransaction(
                (int)$req['savings_account_id'],
                'Deposit',
                (float)$req['amount'],
                $remarks,
                $channel,
                $actorId
            );
            if ($ok) {
                $acct = $savingsModel->find($req['savings_account_id']);
                $clientModel = new Client();
                $client = $clientModel->find($req['client_id']);
                if ($client && $acct) {
                    NotificationService::notifySavingsDeposit($client, (float)$req['amount'], (float)$acct['balance']);
                }
            }
        }

        if ($ok) {
            $prModel->markReviewed($id, 'Verified', $actorId, $notes);
            Audit::log('Payment Request Verified', "Verified {$req['request_type']} Request #{$id} (TZS " . number_format((float)$req['amount'], 2) . ").");
            $_SESSION['acct_success'] = "Payment Request #{$id} verified and posted to ledgers & General Ledger.";
        } else {
            $_SESSION['acct_error'] = "Failed to post Payment Request #{$id} (possible duplicate receipt, closed loan, or inactive account).";
        }

        header('Location: ' . url('accounting'));
        exit;
    }

    public function rejectPaymentRequest() {
        Auth::requireRole(['Admin', 'Manager', 'Cashier']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('accounting'));
            exit;
        }

        $id      = (int)($_POST['id'] ?? 0);
        $notes   = trim($_POST['review_notes'] ?? 'Could not verify receipt');
        $actorId = (int)($_SESSION['user_id'] ?? 0);

        $prModel = new PaymentRequest();
        if ($prModel->markReviewed($id, 'Rejected', $actorId, $notes)) {
            Audit::log('Payment Request Rejected', "Rejected Payment Request #{$id}. Reason: {$notes}");
            $_SESSION['acct_success'] = "Payment Request #{$id} rejected.";
        } else {
            $_SESSION['acct_error'] = "Could not reject Payment Request #{$id}.";
        }

        header('Location: ' . url('accounting'));
        exit;
    }

    public function openTill() {
        Auth::requireRole(['Admin', 'Manager', 'Cashier']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->hasTellerTable()) {
            header('Location: ' . url('accounting'));
            exit;
        }

        $userId        = (int)($_SESSION['user_id'] ?? 0);
        $openingFloat  = round(max(0.0, (float)($_POST['opening_float'] ?? 0)), 2);

        $check = $this->db->prepare("SELECT id FROM teller_sessions WHERE user_id = ? AND status = 'Open'");
        $check->execute([$userId]);
        if ($check->fetch()) {
            $_SESSION['acct_error'] = "You already have an open teller till session.";
        } else {
            $stmt = $this->db->prepare(
                "INSERT INTO teller_sessions (user_id, opened_at, opening_float, status) VALUES (?, NOW(), ?, 'Open')"
            );
            $stmt->execute([$userId, $openingFloat]);
            Audit::log('Teller Till Opened', "Opened cash drawer with float TZS " . number_format($openingFloat, 2));
            $_SESSION['acct_success'] = "Cashier till opened with float TZS " . number_format($openingFloat, 2) . ".";
        }

        header('Location: ' . url('accounting'));
        exit;
    }

    public function closeTill() {
        Auth::requireRole(['Admin', 'Manager', 'Cashier']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->hasTellerTable()) {
            header('Location: ' . url('accounting'));
            exit;
        }

        $sessionId       = (int)($_POST['session_id'] ?? 0);
        $expectedClosing = round((float)($_POST['expected_closing'] ?? 0), 2);
        $physicalClosing = round(max(0.0, (float)($_POST['physical_closing'] ?? 0)), 2);
        $notes           = trim($_POST['notes'] ?? '');
        $variance        = round($physicalClosing - $expectedClosing, 2);

        $stmt = $this->db->prepare(
            "UPDATE teller_sessions
             SET closed_at = NOW(), expected_closing = ?, physical_closing = ?, variance = ?, status = 'Closed', notes = ?
             WHERE id = ? AND status = 'Open'"
        );
        if ($stmt->execute([$expectedClosing, $physicalClosing, $variance, $notes ?: null, $sessionId])) {
            Audit::log('Teller Till Closed', "Closed till session #{$sessionId}. Expected: {$expectedClosing}, Physical: {$physicalClosing}, Variance: {$variance}");
            $_SESSION['acct_success'] = "Teller till closed and reconciled. Cash variance: TZS " . number_format($variance, 2) . ".";
        } else {
            $_SESSION['acct_error'] = "Could not close teller session.";
        }

        header('Location: ' . url('accounting'));
        exit;
    }
}

