<?php

namespace App\Services;

use Core\Database;
use PDO;

/**
 * Double-Entry General Ledger, Financial Statements, PAR Aging & Teller EOD Engine.
 *
 * Enforces accounting equation balance (SUM(debits) === SUM(credits)) on every posted journal entry.
 */
class LedgerService {
    private static ?bool $glTablesExist = null;
    private static array $accountIdCache = [];

    public static function isReady(): bool {
        if (self::$glTablesExist !== null) {
            return self::$glTablesExist;
        }
        try {
            $db = Database::getInstance();
            $stmt = $db->query("SHOW TABLES LIKE 'gl_accounts'");
            self::$glTablesExist = (bool)$stmt->fetch();
        } catch (\Throwable $e) {
            self::$glTablesExist = false;
        }
        return self::$glTablesExist;
    }

    public static function channelToGlCode(string $channel): string {
        return match ($channel) {
            'Bank Transfer', 'Cheque' => '1020', // Bank Operating Account
            'Mobile Money'            => '1030', // Mobile Money Float
            'Client Savings'          => '2010', // Client Savings Deposits Liability
            default                   => '1010', // Cash in Vault / Teller Till
        };
    }

    private static function getAccountId(string $code): ?int {
        if (isset(self::$accountIdCache[$code])) {
            return self::$accountIdCache[$code];
        }
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id FROM gl_accounts WHERE code = ? LIMIT 1");
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        self::$accountIdCache[$code] = (int)$row['id'];
        return self::$accountIdCache[$code];
    }

    /**
     * Post a balanced double-entry journal entry.
     * $lines = [['code' => '1010', 'debit' => 50000, 'credit' => 0], ...]
     */
    public static function postEntry(
        string $referenceType,
        ?int $referenceId,
        string $description,
        array $lines,
        ?int $postedBy = null,
        ?string $entryDate = null
    ): bool {
        if (!self::isReady() || empty($lines)) {
            return false;
        }

        $totalDebit  = 0.0;
        $totalCredit = 0.0;
        $resolved    = [];

        foreach ($lines as $line) {
            $debit  = round(max(0.0, (float)($line['debit'] ?? 0)), 2);
            $credit = round(max(0.0, (float)($line['credit'] ?? 0)), 2);
            if ($debit <= 0 && $credit <= 0) {
                continue;
            }
            $acctId = self::getAccountId((string)$line['code']);
            if (!$acctId) {
                error_log("LedgerService: Unknown GL account code {$line['code']}");
                return false;
            }
            $totalDebit  += $debit;
            $totalCredit += $credit;
            $resolved[] = ['account_id' => $acctId, 'debit' => $debit, 'credit' => $credit];
        }

        // Fundamental double-entry invariant: Total Debits MUST equal Total Credits
        if (empty($resolved) || abs(round($totalDebit, 2) - round($totalCredit, 2)) > 0.005) {
            error_log("LedgerService: Rejected unbalanced journal entry ({$referenceType}): DR={$totalDebit} vs CR={$totalCredit}");
            return false;
        }

        $db = Database::getInstance();
        $startedTx = false;
        if (!$db->inTransaction()) {
            $db->beginTransaction();
            $startedTx = true;
        }

        try {
            $entryNumber = 'JE-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $stmt = $db->prepare(
                "INSERT INTO journal_entries (entry_number, entry_date, reference_type, reference_id, description, posted_by)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $entryNumber,
                $entryDate ?: date('Y-m-d'),
                $referenceType,
                $referenceId,
                substr($description, 0, 255),
                $postedBy,
            ]);
            $jeId = (int)$db->lastInsertId();

            $lineStmt = $db->prepare(
                "INSERT INTO journal_lines (journal_entry_id, gl_account_id, debit, credit) VALUES (?, ?, ?, ?)"
            );
            foreach ($resolved as $r) {
                $lineStmt->execute([$jeId, $r['account_id'], $r['debit'], $r['credit']]);
            }

            if ($startedTx) {
                $db->commit();
            }
            return true;
        } catch (\Throwable $e) {
            if ($startedTx && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log("LedgerService::postEntry error: " . $e->getMessage());
            return false;
        }
    }

    // ── Domain Posting Helpers ──────────────────────────────────────────────

    public static function postLoanDisbursement(int $loanId, float $principal, float $originationFee, string $channel, ?int $postedBy): bool {
        $principal      = round($principal, 2);
        $originationFee = round(max(0.0, min($principal, $originationFee)), 2);
        $netOutflow     = round($principal - $originationFee, 2);
        $sourceCode     = self::channelToGlCode($channel);

        $lines = [
            ['code' => '1100', 'debit' => $principal, 'credit' => 0],
            ['code' => $sourceCode, 'debit' => 0, 'credit' => $netOutflow],
        ];
        if ($originationFee > 0) {
            $lines[] = ['code' => '4030', 'debit' => 0, 'credit' => $originationFee];
        }

        return self::postEntry(
            'Loan Disbursement',
            $loanId,
            "Disbursed Loan #{$loanId} via {$channel}" . ($originationFee > 0 ? " (Fee: TZS " . number_format($originationFee, 2) . ")" : ''),
            $lines,
            $postedBy
        );
    }

    public static function postLoanRepayment(int $txnId, float $principal, float $interest, float $penalty, string $method, ?int $postedBy): bool {
        $total = round($principal + $interest + $penalty, 2);
        if ($total <= 0) {
            return false;
        }
        $debitCode = self::channelToGlCode($method);

        $lines = [
            ['code' => $debitCode, 'debit' => $total, 'credit' => 0],
        ];
        if ($principal > 0) $lines[] = ['code' => '1100', 'debit' => 0, 'credit' => round($principal, 2)];
        if ($interest > 0)  $lines[] = ['code' => '4010', 'debit' => 0, 'credit' => round($interest, 2)];
        if ($penalty > 0)   $lines[] = ['code' => '4020', 'debit' => 0, 'credit' => round($penalty, 2)];

        return self::postEntry(
            'Loan Repayment',
            $txnId,
            "Loan repayment Txn #{$txnId} via {$method}",
            $lines,
            $postedBy
        );
    }

    public static function postPaymentReversal(int $origTxnId, float $principal, float $interest, float $penalty, string $method, ?int $postedBy): bool {
        $total = round($principal + $interest + $penalty, 2);
        if ($total <= 0) {
            return false;
        }
        $creditCode = self::channelToGlCode($method);

        $lines = [
            ['code' => $creditCode, 'debit' => 0, 'credit' => $total],
        ];
        if ($principal > 0) $lines[] = ['code' => '1100', 'debit' => round($principal, 2), 'credit' => 0];
        if ($interest > 0)  $lines[] = ['code' => '4010', 'debit' => round($interest, 2), 'credit' => 0];
        if ($penalty > 0)   $lines[] = ['code' => '4020', 'debit' => round($penalty, 2), 'credit' => 0];

        return self::postEntry(
            'Payment Reversal',
            $origTxnId,
            "Contra-reversal of Payment Txn #{$origTxnId}",
            $lines,
            $postedBy
        );
    }

    public static function postSavingsDeposit(int $accountId, float $amount, string $method = 'Cash', ?int $postedBy = null): bool {
        $debitCode = self::channelToGlCode($method);
        return self::postEntry(
            'Savings Deposit',
            $accountId,
            "Savings deposit to Account #{$accountId} via {$method}",
            [
                ['code' => $debitCode, 'debit' => $amount, 'credit' => 0],
                ['code' => '2010', 'debit' => 0, 'credit' => $amount],
            ],
            $postedBy
        );
    }

    public static function postSavingsWithdrawal(int $accountId, float $amount, string $method = 'Cash', ?int $postedBy = null): bool {
        $creditCode = self::channelToGlCode($method);
        return self::postEntry(
            'Savings Withdrawal',
            $accountId,
            "Savings withdrawal from Account #{$accountId} via {$method}",
            [
                ['code' => '2010', 'debit' => $amount, 'credit' => 0],
                ['code' => $creditCode, 'debit' => 0, 'credit' => $amount],
            ],
            $postedBy
        );
    }

    public static function postSavingsInterest(int $accountId, float $amount): bool {
        return self::postEntry(
            'Savings Interest',
            $accountId,
            "Daily interest accrual for Savings Account #{$accountId}",
            [
                ['code' => '5010', 'debit' => $amount, 'credit' => 0],
                ['code' => '2010', 'debit' => 0, 'credit' => $amount],
            ],
            null
        );
    }

    public static function postInvestmentCreated(int $invId, float $principal, string $channel = 'Cash', ?int $postedBy = null): bool {
        $debitCode = self::channelToGlCode($channel);
        return self::postEntry(
            'Investment Created',
            $invId,
            "New client investment #{$invId} funded via {$channel}",
            [
                ['code' => $debitCode, 'debit' => $principal, 'credit' => 0],
                ['code' => '2020', 'debit' => 0, 'credit' => $principal],
            ],
            $postedBy
        );
    }

    public static function postInvestmentInterest(int $invId, float $interest, ?int $postedBy = null): bool {
        return self::postEntry(
            'Investment Interest',
            $invId,
            "Interest credited to Investment #{$invId}",
            [
                ['code' => '5010', 'debit' => $interest, 'credit' => 0],
                ['code' => '2020', 'debit' => 0, 'credit' => $interest],
            ],
            $postedBy
        );
    }

    public static function postInvestmentMaturity(int $invId, float $payout, string $channel = 'Client Savings', ?int $postedBy = null): bool {
        $creditCode = self::channelToGlCode($channel);
        return self::postEntry(
            'Investment Maturity',
            $invId,
            "Maturity payout for Investment #{$invId} via {$channel}",
            [
                ['code' => '2020', 'debit' => $payout, 'credit' => 0],
                ['code' => $creditCode, 'debit' => 0, 'credit' => $payout],
            ],
            $postedBy
        );
    }

    public static function postLoanWriteOff(int $loanId, float $unpaidPrincipal, ?int $postedBy = null): bool {
        if ($unpaidPrincipal <= 0) {
            return false;
        }
        return self::postEntry(
            'Loan Write-Off',
            $loanId,
            "Write-off of uncollectible Loan #{$loanId} principal",
            [
                ['code' => '5020', 'debit' => $unpaidPrincipal, 'credit' => 0],
                ['code' => '1100', 'debit' => 0, 'credit' => $unpaidPrincipal],
            ],
            $postedBy
        );
    }

    // ── Financial Statements & Reports ──────────────────────────────────────

    public static function getTrialBalance(?string $asOfDate = null): array {
        if (!self::isReady()) {
            return ['rows' => [], 'total_debits' => 0.0, 'total_credits' => 0.0, 'balanced' => true];
        }
        $db = Database::getInstance();
        $dateClause = $asOfDate ? "AND je.entry_date <= ?" : "";
        $sql = "SELECT
                    ga.code, ga.name, ga.account_type, ga.normal_balance,
                    COALESCE(SUM(jl.debit), 0) as total_debit,
                    COALESCE(SUM(jl.credit), 0) as total_credit
                FROM gl_accounts ga
                LEFT JOIN journal_lines jl ON jl.gl_account_id = ga.id
                LEFT JOIN journal_entries je ON je.id = jl.journal_entry_id {$dateClause}
                GROUP BY ga.id
                ORDER BY ga.code ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute($asOfDate ? [$asOfDate] : []);
        $rows = $stmt->fetchAll();

        $totDr = 0.0;
        $totCr = 0.0;
        foreach ($rows as &$r) {
            $dr = (float)$r['total_debit'];
            $cr = (float)$r['total_credit'];
            $totDr += $dr;
            $totCr += $cr;
            $r['net_balance'] = ($r['normal_balance'] === 'Debit') ? round($dr - $cr, 2) : round($cr - $dr, 2);
        }

        return [
            'rows'          => $rows,
            'total_debits'  => round($totDr, 2),
            'total_credits' => round($totCr, 2),
            'balanced'      => abs(round($totDr, 2) - round($totCr, 2)) < 0.01,
        ];
    }

    public static function getIncomeStatement(): array {
        $tb = self::getTrialBalance();
        $income = [];
        $expenses = [];
        $totalIncome = 0.0;
        $totalExpenses = 0.0;

        foreach ($tb['rows'] as $r) {
            if ($r['account_type'] === 'Income') {
                $income[] = $r;
                $totalIncome += (float)$r['net_balance'];
            } elseif ($r['account_type'] === 'Expense') {
                $expenses[] = $r;
                $totalExpenses += (float)$r['net_balance'];
            }
        }

        return [
            'income'         => $income,
            'expenses'       => $expenses,
            'total_income'   => round($totalIncome, 2),
            'total_expenses' => round($totalExpenses, 2),
            'net_profit'     => round($totalIncome - $totalExpenses, 2),
        ];
    }

    public static function getBalanceSheet(): array {
        $tb = self::getTrialBalance();
        $is = self::getIncomeStatement();

        $assets = []; $liabilities = []; $equity = [];
        $totAssets = 0.0; $totLiab = 0.0; $totEq = 0.0;

        foreach ($tb['rows'] as $r) {
            if ($r['account_type'] === 'Asset') {
                $assets[] = $r;
                $totAssets += (float)$r['net_balance'];
            } elseif ($r['account_type'] === 'Liability') {
                $liabilities[] = $r;
                $totLiab += (float)$r['net_balance'];
            } elseif ($r['account_type'] === 'Equity') {
                $equity[] = $r;
                $totEq += (float)$r['net_balance'];
            }
        }

        $totalEquityWithEarnings = round($totEq + $is['net_profit'], 2);

        return [
            'assets'                     => $assets,
            'liabilities'                => $liabilities,
            'equity'                     => $equity,
            'retained_earnings'          => $is['net_profit'],
            'total_assets'               => round($totAssets, 2),
            'total_liabilities'          => round($totLiab, 2),
            'total_equity'               => $totalEquityWithEarnings,
            'total_liabilities_equity'   => round($totLiab + $totalEquityWithEarnings, 2),
            'balanced'                   => abs(round($totAssets, 2) - round($totLiab + $totalEquityWithEarnings, 2)) < 0.01,
        ];
    }

    public static function getRecentJournalEntries(int $limit = 25): array {
        if (!self::isReady()) {
            return [];
        }
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT je.*, u.name as posted_by_name,
                    COALESCE(SUM(jl.debit), 0) as total_amount
             FROM journal_entries je
             LEFT JOIN users u ON je.posted_by = u.id
             LEFT JOIN journal_lines jl ON jl.journal_entry_id = je.id
             GROUP BY je.id
             ORDER BY je.created_at DESC LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Bank of Tanzania Tier-2 Microfinance PAR Aging & Loan Loss Provisioning Schedule.
     */
    public static function getParAgingReport(): array {
        $db = Database::getInstance();

        // Compute per-loan outstanding principal & max days overdue for active/defaulted loans
        $sql = "SELECT
                    l.id, l.loan_number, l.status,
                    COALESCE(SUM(GREATEST(0, r.principal_due - r.principal_paid)), 0) as outstanding_principal,
                    COALESCE(MAX(CASE WHEN r.status != 'Paid' AND r.due_date < CURRENT_DATE THEN DATEDIFF(CURRENT_DATE, r.due_date) ELSE 0 END), 0) as max_overdue_days
                FROM loans l
                JOIN repayments r ON r.loan_id = l.id
                WHERE l.status IN ('Disbursed', 'Defaulted')
                GROUP BY l.id";
        $loans = $db->query($sql)->fetchAll();

        $buckets = [
            'current'      => ['label' => 'Current (0 days)',         'rate' => 1.0,   'count' => 0, 'balance' => 0.0, 'provision' => 0.0],
            'watch'        => ['label' => '1 – 30 Days (Watch)',      'rate' => 5.0,   'count' => 0, 'balance' => 0.0, 'provision' => 0.0],
            'substandard'  => ['label' => '31 – 60 Days (Substandard)','rate' => 25.0, 'count' => 0, 'balance' => 0.0, 'provision' => 0.0],
            'doubtful'     => ['label' => '61 – 90 Days (Doubtful)',  'rate' => 50.0,  'count' => 0, 'balance' => 0.0, 'provision' => 0.0],
            'loss'         => ['label' => '90+ Days (Loss/Default)',  'rate' => 100.0, 'count' => 0, 'balance' => 0.0, 'provision' => 0.0],
        ];

        $totalPortfolio = 0.0;
        $totalProvision = 0.0;
        $par30Balance   = 0.0;

        foreach ($loans as $l) {
            $bal  = (float)$l['outstanding_principal'];
            $days = (int)$l['max_overdue_days'];
            $totalPortfolio += $bal;

            if ($days <= 0)       $key = 'current';
            elseif ($days <= 30)  $key = 'watch';
            elseif ($days <= 60)  $key = 'substandard';
            elseif ($days <= 90)  $key = 'doubtful';
            else                  $key = 'loss';

            if ($days > 30) {
                $par30Balance += $bal;
            }

            $prov = round($bal * ($buckets[$key]['rate'] / 100), 2);
            $buckets[$key]['count']++;
            $buckets[$key]['balance']   = round($buckets[$key]['balance'] + $bal, 2);
            $buckets[$key]['provision'] = round($buckets[$key]['provision'] + $prov, 2);
            $totalProvision += $prov;
        }

        return [
            'buckets'          => $buckets,
            'total_portfolio'  => round($totalPortfolio, 2),
            'total_provision'  => round($totalProvision, 2),
            'par30_balance'    => round($par30Balance, 2),
            'par30_pct'        => $totalPortfolio > 0 ? round(($par30Balance / $totalPortfolio) * 100, 1) : 0.0,
        ];
    }
}

