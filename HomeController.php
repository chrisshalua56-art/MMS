<?php

namespace App\Controllers;

use App\Models\Loan;
use App\Models\Client;
use App\Models\Savings;
use App\Models\User;
use Core\Auth;
use Core\Database;

class HomeController {
    public function index() {
        Auth::requireLogin();

        $loanModel    = new Loan();
        $clientModel  = new Client();
        $savingsModel = new Savings();
        $userModel    = new User();
        $investModel  = new \App\Models\Investment();
        $db           = Database::getInstance();

        // Principal / Interest breakdown (scoped consistently to active/defaulted loans)
        $totalPrincipal     = $loanModel->getTotalPrincipal();
        $totalPrincipalPaid = $loanModel->getTotalPrincipalPaid();
        $principalBalance   = max(0, $totalPrincipal - $totalPrincipalPaid);

        $totalInterest      = $loanModel->getTotalInterestCharged();
        $totalInterestPaid  = $loanModel->getTotalInterestPaid();
        $interestBalance    = max(0, $totalInterest - $totalInterestPaid);

        $totalPenalties     = $loanModel->getTotalPenalties();
        $loanBalance        = $principalBalance + $interestBalance;
        $totalLoanBalance   = $loanBalance + $totalPenalties;

        $defaulted          = $loanModel->getDefaultedAmounts();
        $collectionRate     = $loanModel->getCollectionRate();

        // Audit logs visible only to Admin & Manager
        $auditLogs = [];
        if (in_array(Auth::getRole(), ['Admin', 'Manager'], true)) {
            $auditLogs = $db->query(
                "SELECT al.*, u.name as user_name
                 FROM audit_logs al
                 LEFT JOIN users u ON al.user_id = u.id
                 ORDER BY al.created_at DESC LIMIT 8"
            )->fetchAll();
        }

        $pendingLoans    = $loanModel->countByStatus('Requested');
        $overdueCount    = $loanModel->countOverdueLoans();

        $stats = [
            'total_clients'         => $clientModel->count(),
            'total_staff'           => $userModel->count(),
            'active_loans'          => $loanModel->countActive(),
            'total_disbursed_count' => $loanModel->countTotalDisbursed(),
            'total_disbursed_amt'   => $loanModel->getTotalDisbursedAmount(),
            'total_repayments'      => $loanModel->getTotalRepaymentsReceived(),
            'repayments_today'      => $loanModel->getRepaymentsToday(),
            'total_savings'         => $savingsModel->getTotalSavings(),
            'total_investments'     => $investModel->getTotalInvestments(),
            'overdue_loans'         => $overdueCount,
            'total_revenue'         => $loanModel->getTotalRevenue(),
            'pending_loans'         => $pendingLoans,

            'new_clients_month'     => $clientModel->countNewThisMonth(),
            'pending_approval'      => $clientModel->countPendingApproval(),

            'active_loans_amount'   => $loanModel->getTotalOutstanding(),
            'collection_rate'       => $collectionRate,
            'outstanding_portfolio' => $loanModel->getTotalOutstanding(),
            'par_percentage'        => $loanModel->getPortfolioAtRisk(),
            'loans_requested'       => $loanModel->countByStatus('Requested'),
            'loans_appraised'       => $loanModel->countByStatus('Appraised'),
            'loans_approved'        => $loanModel->countByStatus('Approved'),
            'loans_disbursed'       => $loanModel->countActive(),
            'loans_paid'            => $loanModel->countByStatus('Paid'),
            'loans_defaulted'       => $loanModel->countByStatus('Defaulted'),

            'principal_total'       => $totalPrincipal,
            'principal_paid'        => $totalPrincipalPaid,
            'principal_balance'     => $principalBalance,
            'interest_total'        => $totalInterest,
            'interest_paid'         => $totalInterestPaid,
            'interest_balance'      => $interestBalance,

            'loan_balance'          => $loanBalance,
            'total_loan_balance'    => $totalLoanBalance,
            'total_penalties'       => $totalPenalties,

            'defaulted_principal'   => $defaulted['principal'],
            'defaulted_interest'    => $defaulted['interest'],
            'defaulted_total'       => $defaulted['total'],

            'savings_accounts'      => $savingsModel->countActiveAccounts(),
            'deposits_today'        => $savingsModel->getTotalDepositsToday(),
            'withdrawals_today'     => $savingsModel->getTotalWithdrawalsToday(),
        ];

        // Chart: Monthly Disbursements & Repayments
        $months6  = $this->getLast6Months();
        $disbRows = $loanModel->getMonthlyDisbursements();
        $repRows  = $loanModel->getMonthlyRepayments();

        $disbMap = array_column($disbRows, 'total', 'month');
        $repMap  = array_column($repRows,  'total', 'month');

        $disbData = array_map(fn($m) => (float)($disbMap[$m] ?? 0), $months6);
        $repData  = array_map(fn($m) => (float)($repMap[$m]  ?? 0), $months6);

        $statusDist   = $loanModel->getStatusDistribution();
        $statusLabels = ['Disbursed','Requested','Approved','Paid','Defaulted'];
        $statusColors = ['#10b981','#f59e0b','#3b82f6','#94a3b8','#ef4444'];
        $statusData   = array_map(fn($s) => (int)($statusDist[$s] ?? 0), $statusLabels);

        $chartData = [
            'disbursements' => ['labels' => $months6, 'data' => $disbData],
            'repayments'    => ['labels' => $months6, 'data' => $repData],
            'loan_status'   => ['labels' => $statusLabels, 'data' => $statusData, 'colors' => $statusColors],
        ];

        $recentLoans       = $loanModel->getRecent(6);
        $recentClients     = $clientModel->getRecent(5);
        $dueToday          = $loanModel->getDueToday();
        $overdueList       = $loanModel->getOverdueRepayments(6);
        $recentPayments    = $loanModel->getRecentPayments(6);
        $recentSavingsTxns = $savingsModel->getRecentTransactions(5);
        $staffList         = in_array(Auth::getRole(), ['Admin', 'Manager'], true) ? $userModel->all() : [];

        $pageTitle = "Dashboard";
        require __DIR__ . '/../../views/dashboard.php';
    }

    private function getLast6Months(): array {
        $months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        $cur = (int)date('n') - 1;
        $result = [];
        for ($i = 5; $i >= 0; $i--) {
            $result[] = $months[($cur - $i + 12) % 12];
        }
        return $result;
    }

    public function search() {
        Auth::requireLogin();

        $q = trim($_GET['q'] ?? '');

        $clients = [];
        $loans = [];
        $savings = [];

        if (!empty($q)) {
            $db = Database::getInstance();
            $likeQuery = "%{$q}%";

            $stmt = $db->prepare(
                "SELECT * FROM clients
                 WHERE first_name LIKE ?
                    OR middle_name LIKE ?
                    OR last_name LIKE ?
                    OR email LIKE ?
                    OR phone LIKE ?
                    OR id_number LIKE ?
                    OR tin_number LIKE ?"
            );
            $stmt->execute([$likeQuery, $likeQuery, $likeQuery, $likeQuery, $likeQuery, $likeQuery, $likeQuery]);
            $clients = $stmt->fetchAll();

            $stmt = $db->prepare(
                "SELECT l.*, c.first_name, c.last_name
                 FROM loans l
                 JOIN clients c ON l.client_id = c.id
                 WHERE l.loan_number LIKE ?
                    OR l.status LIKE ?
                    OR l.loan_type LIKE ?"
            );
            $stmt->execute([$likeQuery, $likeQuery, $likeQuery]);
            $loans = $stmt->fetchAll();

            $stmt = $db->prepare(
                "SELECT sa.*, c.first_name, c.last_name
                 FROM savings_accounts sa
                 JOIN clients c ON sa.client_id = c.id
                 WHERE sa.account_number LIKE ?"
            );
            $stmt->execute([$likeQuery]);
            $savings = $stmt->fetchAll();
        }

        $pageTitle = "Search Results";
        require __DIR__ . '/../../views/search.php';
    }

    public function searchApi() {
        Auth::requireLogin();
        header('Content-Type: application/json');

        $q = trim($_GET['q'] ?? '');

        if (strlen($q) < 2) {
            echo json_encode(['clients' => [], 'loans' => [], 'savings' => []]);
            exit;
        }

        $db      = Database::getInstance();
        $like    = '%' . $q . '%';
        $results = ['clients' => [], 'loans' => [], 'savings' => []];

        $stmt = $db->prepare(
            "SELECT id, first_name, last_name, phone, email, id_number, kyc_status
             FROM clients
             WHERE first_name LIKE ? OR last_name LIKE ?
                OR CONCAT(first_name,' ',last_name) LIKE ?
                OR phone LIKE ? OR email LIKE ? OR id_number LIKE ?
             LIMIT 5"
        );
        $stmt->execute([$like, $like, $like, $like, $like, $like]);
        foreach ($stmt->fetchAll() as $r) {
            $results['clients'][] = [
                'id'    => $r['id'],
                'label' => $r['first_name'] . ' ' . $r['last_name'],
                'sub'   => $r['phone'] ?? $r['email'] ?? $r['id_number'],
                'badge' => $r['kyc_status'],
                'url'   => url('clients/view?id=' . $r['id']),
            ];
        }

        $stmt = $db->prepare(
            "SELECT l.id, l.loan_number, l.loan_type, l.amount, l.status,
                    c.first_name, c.last_name
             FROM loans l
             JOIN clients c ON l.client_id = c.id
             WHERE l.loan_number LIKE ? OR l.loan_type LIKE ?
                OR CONCAT(c.first_name,' ',c.last_name) LIKE ?
             LIMIT 5"
        );
        $stmt->execute([$like, $like, $like]);
        foreach ($stmt->fetchAll() as $r) {
            $results['loans'][] = [
                'id'    => $r['id'],
                'label' => $r['loan_number'] . ' — ' . $r['first_name'] . ' ' . $r['last_name'],
                'sub'   => 'TZS ' . number_format((float)$r['amount'], 0) . ' · ' . $r['loan_type'],
                'badge' => $r['status'],
                'url'   => url('loans/view?id=' . $r['id']),
            ];
        }

        $stmt = $db->prepare(
            "SELECT sa.id, sa.account_number, sa.balance, sa.status,
                    c.first_name, c.last_name
             FROM savings_accounts sa
             JOIN clients c ON sa.client_id = c.id
             WHERE sa.account_number LIKE ?
                OR CONCAT(c.first_name,' ',c.last_name) LIKE ?
             LIMIT 5"
        );
        $stmt->execute([$like, $like]);
        foreach ($stmt->fetchAll() as $r) {
            $results['savings'][] = [
                'id'    => $r['id'],
                'label' => $r['account_number'] . ' — ' . $r['first_name'] . ' ' . $r['last_name'],
                'sub'   => 'Balance: TZS ' . number_format((float)$r['balance'], 0),
                'badge' => $r['status'],
                'url'   => url('savings/view?id=' . $r['id']),
            ];
        }

        echo json_encode($results);
        exit;
    }
}
