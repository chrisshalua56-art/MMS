<?php

namespace App\Controllers;

use Core\Auth;
use Core\Database;

class ReportsController {
    private static function csvSafe($value): string {
        $str = (string)($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }

    public function index() {
        Auth::requireRole(['Admin', 'Manager']);
        $pageTitle = "Reports Central";
        require __DIR__ . '/../../views/reports/index.php';
    }

    public function portfolio() {
        Auth::requireRole(['Admin', 'Manager']);

        $db = Database::getInstance();

        $sql = "SELECT
                    status,
                    COUNT(*) as loan_count,
                    COALESCE(SUM(amount), 0) as total_principal
                FROM loans
                GROUP BY status";
        $portfolioSummary = $db->query($sql)->fetchAll();

        $startDate = $_GET['start_date'] ?? '';
        $endDate   = $_GET['end_date'] ?? '';

        // Strictly scope overdue/late installments to active/defaulted disbursed loans
        $whereClause = "WHERE l.status IN ('Disbursed', 'Defaulted')
                        AND (r.status = 'Late' OR (r.status IN ('Pending', 'Partial') AND r.due_date < CURRENT_DATE))";
        $params = [];

        if ($startDate) {
            $whereClause .= " AND r.due_date >= ?";
            $params[] = $startDate;
        }
        if ($endDate) {
            $whereClause .= " AND r.due_date <= ?";
            $params[] = $endDate;
        }

        $sql = "SELECT r.*, c.first_name, c.last_name, l.amount as loan_amount
                FROM repayments r
                JOIN loans l ON r.loan_id = l.id
                JOIN clients c ON l.client_id = c.id
                $whereClause
                ORDER BY r.due_date ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $lateInstallments = $stmt->fetchAll();

        $pageTitle = "Portfolio Quality Report";
        require __DIR__ . '/../../views/reports/portfolio.php';
    }

    private function getTransactionsQuery() {
        $startDate = $_GET['start_date'] ?? '';
        $endDate   = $_GET['end_date'] ?? '';

        $savingsWhere = "";
        $loanWhere    = "";
        $params       = [];

        if ($startDate && $endDate) {
            $savingsWhere = "WHERE st.created_at BETWEEN ? AND ?";
            $loanWhere    = "WHERE pt.created_at BETWEEN ? AND ?";
            $params = [$startDate . ' 00:00:00', $endDate . ' 23:59:59', $startDate . ' 00:00:00', $endDate . ' 23:59:59'];
        } elseif ($startDate) {
            $savingsWhere = "WHERE st.created_at >= ?";
            $loanWhere    = "WHERE pt.created_at >= ?";
            $params = [$startDate . ' 00:00:00', $startDate . ' 00:00:00'];
        } elseif ($endDate) {
            $savingsWhere = "WHERE st.created_at <= ?";
            $loanWhere    = "WHERE pt.created_at <= ?";
            $params = [$endDate . ' 23:59:59', $endDate . ' 23:59:59'];
        }

        // Query payment_transactions directly so ALL repayments (including Partial) are captured
        $sql = "SELECT 'Savings' as source, st.transaction_type as type, st.amount, st.created_at, c.first_name, c.last_name
                FROM savings_transactions st
                JOIN savings_accounts sa ON st.account_id = sa.id
                JOIN clients c ON sa.client_id = c.id
                $savingsWhere
                UNION ALL
                SELECT 'Loan' as source, 'Repayment' as type, pt.amount, pt.created_at, c.first_name, c.last_name
                FROM payment_transactions pt
                JOIN repayments r ON pt.repayment_id = r.id
                JOIN loans l ON r.loan_id = l.id
                JOIN clients c ON l.client_id = c.id
                $loanWhere
                ORDER BY created_at DESC";

        return ['sql' => $sql, 'params' => $params];
    }

    public function transactions() {
        Auth::requireRole(['Admin', 'Manager', 'Loan Officer', 'Cashier', 'Recovery Officer']);

        $db = Database::getInstance();
        $queryData = $this->getTransactionsQuery();

        $stmt = $db->prepare($queryData['sql'] . " LIMIT 100");
        $stmt->execute($queryData['params']);
        $transactions = $stmt->fetchAll();

        $pageTitle = "Transaction Listing Report";
        require __DIR__ . '/../../views/reports/transactions.php';
    }

    public function exportTransactions() {
        Auth::requireRole(['Admin', 'Manager', 'Loan Officer', 'Cashier', 'Recovery Officer']);

        $db = Database::getInstance();
        $queryData = $this->getTransactionsQuery();

        $stmt = $db->prepare($queryData['sql']);
        $stmt->execute($queryData['params']);
        $transactions = $stmt->fetchAll();

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="transactions_' . date('Y-m-d') . '.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['Date', 'Source', 'Client', 'Type', 'Amount']);

        foreach ($transactions as $t) {
            fputcsv($output, [
                self::csvSafe($t['created_at']),
                self::csvSafe($t['source']),
                self::csvSafe($t['first_name'] . ' ' . $t['last_name']),
                self::csvSafe($t['type']),
                $t['amount'],
            ]);
        }
        fclose($output);
        exit;
    }

    public function audit() {
        Auth::requireRole('Admin');

        $logs = \App\Models\Audit::all();

        $pageTitle = "System Audit Logs";
        require __DIR__ . '/../../views/reports/audit.php';
    }
}
