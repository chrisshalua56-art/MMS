<?php

namespace App\Models;

use Core\Database;
use App\Services\LedgerService;
use PDO;

class Loan {
    private $db;
    private static ?array $loanColumns = null;
    private static ?array $ptColumns = null;

    const ALLOWED_TRANSITIONS = [
        'Requested'   => ['Appraised', 'Approved', 'Rejected'],
        'Appraised'   => ['Approved', 'Rejected'],
        'Approved'    => ['Disbursed', 'Rejected'],
        'Disbursed'   => ['Paid', 'Defaulted', 'Written Off'],
        'Defaulted'   => ['Disbursed', 'Paid', 'Written Off'],
        'Paid'        => ['Disbursed'], // Allowed when reversing a payment that closed a loan
        'Rejected'    => [],
        'Written Off' => [],
    ];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    private function hasLoanColumn(string $col): bool {
        if (self::$loanColumns === null) {
            self::$loanColumns = $this->db->query("SHOW COLUMNS FROM loans")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        }
        return in_array($col, self::$loanColumns, true);
    }

    private function hasPtColumn(string $col): bool {
        if (self::$ptColumns === null) {
            self::$ptColumns = $this->db->query("SHOW COLUMNS FROM payment_transactions")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        }
        return in_array($col, self::$ptColumns, true);
    }

    public function all() {
        $sql = "SELECT l.*, c.first_name, c.last_name
                FROM loans l
                JOIN clients c ON l.client_id = c.id
                ORDER BY l.created_at DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function getRecent($limit = 6) {
        $stmt = $this->db->prepare(
            "SELECT l.*, c.first_name, c.last_name
             FROM loans l
             JOIN clients c ON l.client_id = c.id
             ORDER BY l.created_at DESC LIMIT ?"
        );
        $stmt->execute([(int)$limit]);
        return $stmt->fetchAll();
    }

    private function generateUniqueLoanNumber(): string {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $loanNumber = 'LN' . date('Y') . str_pad((string)random_int(1, 99999), 5, '0', STR_PAD_LEFT);
            $stmt = $this->db->prepare("SELECT id FROM loans WHERE loan_number = ?");
            $stmt->execute([$loanNumber]);
            if (!$stmt->fetch()) {
                return $loanNumber;
            }
        }
        return 'LN' . date('Y') . strtoupper(bin2hex(random_bytes(4)));
    }

    public static function normalizeLoanType(string $type): string {
        $valid = ['Personal', 'Business', 'Emergency', 'Agricultural', 'Education'];
        foreach ($valid as $v) {
            if (strcasecmp(trim($type), $v) === 0) {
                return $v;
            }
        }
        return 'Personal';
    }

    public static function normalizePaymentMethod(string $method): string {
        $valid = ['Cash', 'Bank Transfer', 'Mobile Money', 'Cheque', 'Client Savings'];
        foreach ($valid as $v) {
            if (strcasecmp(trim($method), $v) === 0) {
                return $v;
            }
        }
        return 'Mobile Money';
    }

    public function create($data) {
        $loanNumber = $this->generateUniqueLoanNumber();

        $fields = [
            'client_id'     => $data['client_id'],
            'product_id'    => $data['product_id'] ?? null,
            'loan_number'   => $loanNumber,
            'loan_type'     => self::normalizeLoanType((string)($data['loan_type'] ?? 'Personal')),
            'amount'        => (float)$data['amount'],
            'interest_rate' => (float)$data['interest_rate'],
            'term_months'   => (int)$data['term_months'],
            'purpose'       => $data['purpose'] ?? '',
            'status'        => $data['status'] ?? 'Requested',
        ];

        if ($this->hasLoanColumn('schedule_type')) {
            $st = ($data['schedule_type'] ?? 'flat') === 'reducing' ? 'reducing' : 'flat';
            $fields['schedule_type'] = $st;
        }
        if ($this->hasLoanColumn('origination_fee')) {
            $fields['origination_fee'] = round(max(0.0, (float)($data['origination_fee'] ?? 0)), 2);
        }

        $cols = array_keys($fields);
        $placeholders = array_map(fn($c) => ':' . $c, $cols);
        $sql = "INSERT INTO loans (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($fields);

        return $this->db->lastInsertId();
    }

    public function find($id) {
        $stmt = $this->db->prepare("SELECT * FROM loans WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function findWithClient($id) {
        $sql = "SELECT l.*, c.first_name, c.last_name, c.id_number, c.phone, c.email as client_email, c.address, c.kyc_status,
                       u_app.name as appraised_by_name, u_apr.name as approved_by_name, u_dis.name as disbursed_by_name
                FROM loans l
                JOIN clients c ON l.client_id = c.id
                LEFT JOIN users u_app ON l.appraised_by = u_app.id
                LEFT JOIN users u_apr ON l.approved_by = u_apr.id
                LEFT JOIN users u_dis ON l.disbursed_by = u_dis.id
                WHERE l.id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function canTransition(string $fromStatus, string $toStatus): bool {
        return in_array($toStatus, self::ALLOWED_TRANSITIONS[$fromStatus] ?? [], true);
    }

    public function updateStatus($id, $newStatus, $actorUserId = null) {
        $loan = $this->find($id);
        if (!$loan || !$this->canTransition($loan['status'], $newStatus)) {
            return false;
        }

        if ($newStatus === 'Appraised') {
            $stmt = $this->db->prepare("UPDATE loans SET status = 'Appraised', appraised_by = ? WHERE id = ?");
            return $stmt->execute([$actorUserId, $id]);
        }
        if ($newStatus === 'Approved') {
            $stmt = $this->db->prepare("UPDATE loans SET status = 'Approved', approved_by = ? WHERE id = ?");
            return $stmt->execute([$actorUserId, $id]);
        }

        $stmt = $this->db->prepare("UPDATE loans SET status = ? WHERE id = ?");
        return $stmt->execute([$newStatus, $id]);
    }

    public function getRepayments($loanId) {
        $stmt = $this->db->prepare("SELECT * FROM repayments WHERE loan_id = ? ORDER BY installment_number ASC, due_date ASC");
        $stmt->execute([$loanId]);
        return $stmt->fetchAll();
    }

    public function getLoanPayments($loanId) {
        $stmt = $this->db->prepare(
            "SELECT pt.*, r.installment_number, u.name as received_by_name
             FROM payment_transactions pt
             JOIN repayments r ON pt.repayment_id = r.id
             LEFT JOIN users u ON pt.received_by = u.id
             WHERE r.loan_id = ?
             ORDER BY pt.created_at DESC"
        );
        $stmt->execute([$loanId]);
        return $stmt->fetchAll();
    }

    public function getEarlyPayoffQuote($loanId): array {
        $stmt = $this->db->prepare(
            "SELECT
                COALESCE(SUM(GREATEST(0, principal_due - principal_paid)), 0) as rem_principal,
                COALESCE(SUM(GREATEST(0, interest_due - interest_paid)), 0) as rem_interest,
                COALESCE(SUM(penalty_amount), 0) as rem_penalties
             FROM repayments
             WHERE loan_id = ? AND status != 'Paid'"
        );
        $stmt->execute([$loanId]);
        $row = $stmt->fetch();
        $principal = round((float)($row['rem_principal'] ?? 0), 2);
        $interest  = round((float)($row['rem_interest'] ?? 0), 2);
        $penalties = round((float)($row['rem_penalties'] ?? 0), 2);
        return [
            'principal' => $principal,
            'interest'  => $interest,
            'penalties' => $penalties,
            'total'     => round($principal + $interest + $penalties, 2),
        ];
    }

    /**
     * Disburse an approved loan with explicit payout channel, origination fee handling,
     * optional direct credit to Client Savings, schedule date re-anchoring, and Double-Entry GL posting.
     */
    public function disburse($id, $date, $actorUserId = null, string $channel = 'Cash', string $reference = '', ?float $originationFee = null) {
        $allowedChannels = ['Cash', 'Bank Transfer', 'Mobile Money', 'Client Savings'];
        if (!in_array($channel, $allowedChannels, true)) {
            $channel = 'Cash';
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT * FROM loans WHERE id = ? FOR UPDATE");
            $stmt->execute([$id]);
            $loan = $stmt->fetch();

            if (!$loan || !$this->canTransition($loan['status'], 'Disbursed')) {
                $this->db->rollBack();
                return false;
            }

            $principal = round((float)$loan['amount'], 2);
            $fee = $originationFee !== null
                ? round(max(0.0, min($principal, $originationFee)), 2)
                : round(max(0.0, (float)($loan['origination_fee'] ?? 0)), 2);
            $netPayout = round($principal - $fee, 2);

            // If disbursing directly to Client Savings, credit the borrower's active savings account atomically
            if ($channel === 'Client Savings') {
                $saStmt = $this->db->prepare("SELECT id, balance, status FROM savings_accounts WHERE client_id = ? FOR UPDATE");
                $saStmt->execute([$loan['client_id']]);
                $sa = $saStmt->fetch();
                if (!$sa || $sa['status'] !== 'Active') {
                    throw new \Exception("Client has no Active savings account for direct savings disbursement.");
                }
                $newBal = round((float)$sa['balance'] + $netPayout, 2);
                $this->db->prepare("UPDATE savings_accounts SET balance = ? WHERE id = ?")->execute([$newBal, $sa['id']]);
                $this->db->prepare(
                    "INSERT INTO savings_transactions (account_id, transaction_type, amount, balance_after, remarks)
                     VALUES (?, 'Deposit', ?, ?, ?)"
                )->execute([
                    $sa['id'],
                    $netPayout,
                    $newBal,
                    "Loan {$loan['loan_number']} net disbursement" . ($fee > 0 ? " (Fee deducted: TZS " . number_format($fee, 2) . ")" : ''),
                ]);
            }

            // Re-anchor due dates relative to actual disbursement date
            $frequency = 'Monthly';
            if (!empty($loan['product_id'])) {
                $pStmt = $this->db->prepare("SELECT repayment_frequency FROM loan_products WHERE id = ?");
                $pStmt->execute([$loan['product_id']]);
                $prod = $pStmt->fetch();
                if ($prod && !empty($prod['repayment_frequency'])) {
                    $frequency = $prod['repayment_frequency'];
                }
            }

            $repStmt = $this->db->prepare("SELECT id, installment_number FROM repayments WHERE loan_id = ? ORDER BY installment_number ASC");
            $repStmt->execute([$id]);
            $repayments = $repStmt->fetchAll();

            $dueDate = new \DateTime($date);
            $lastDueDate = $date;
            $updRep = $this->db->prepare("UPDATE repayments SET due_date = ?, days_overdue = 0, status = 'Pending' WHERE id = ?");

            foreach ($repayments as $rep) {
                if ($frequency === 'Weekly')         $dueDate->modify('+7 days');
                elseif ($frequency === 'Biweekly')   $dueDate->modify('+14 days');
                elseif ($frequency === 'Daily')      $dueDate->modify('+1 day');
                elseif ($frequency === 'Quarterly')  $dueDate->modify('+3 months');
                else                                 $dueDate->modify('+1 month');

                $lastDueDate = $dueDate->format('Y-m-d');
                $updRep->execute([$lastDueDate, $rep['id']]);
            }

            $sets = ["status = 'Disbursed'", "disbursement_date = ?", "expected_completion_date = ?", "disbursed_by = ?"];
            $params = [$date, $lastDueDate, $actorUserId];

            if ($this->hasLoanColumn('disbursement_channel')) {
                $sets[] = "disbursement_channel = ?";
                $params[] = $channel;
            }
            if ($this->hasLoanColumn('disbursement_reference')) {
                $sets[] = "disbursement_reference = ?";
                $params[] = $reference ?: null;
            }
            if ($this->hasLoanColumn('origination_fee')) {
                $sets[] = "origination_fee = ?";
                $params[] = $fee;
            }
            $params[] = $id;

            $stmt = $this->db->prepare("UPDATE loans SET " . implode(', ', $sets) . " WHERE id = ?");
            $stmt->execute($params);

            // Post balanced Double-Entry GL entry
            LedgerService::postLoanDisbursement((int)$id, $principal, $fee, $channel, $actorUserId ? (int)$actorUserId : null);

            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log("Disburse failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Write off an uncollectible loan with GL posting (DR 5020 Write-Off Expense / CR 1100 Loan Receivable).
     */
    public function writeOff(int $loanId, string $reason, ?int $actorUserId): bool {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT * FROM loans WHERE id = ? FOR UPDATE");
            $stmt->execute([$loanId]);
            $loan = $stmt->fetch();
            if (!$loan || !in_array($loan['status'], ['Disbursed', 'Defaulted'], true)) {
                $this->db->rollBack();
                return false;
            }

            $remStmt = $this->db->prepare(
                "SELECT COALESCE(SUM(GREATEST(0, principal_due - principal_paid)), 0) as unpaid_principal
                 FROM repayments WHERE loan_id = ? AND status != 'Paid'"
            );
            $remStmt->execute([$loanId]);
            $unpaidPrincipal = round((float)$remStmt->fetch()['unpaid_principal'], 2);

            $sets = ["status = 'Written Off'"];
            $params = [];
            if ($this->hasLoanColumn('written_off_by')) {
                $sets[] = "written_off_by = ?";
                $params[] = $actorUserId;
            }
            if ($this->hasLoanColumn('written_off_at')) {
                $sets[] = "written_off_at = NOW()";
            }
            if ($this->hasLoanColumn('write_off_reason')) {
                $sets[] = "write_off_reason = ?";
                $params[] = $reason;
            }
            $params[] = $loanId;

            $this->db->prepare("UPDATE loans SET " . implode(', ', $sets) . " WHERE id = ?")->execute($params);

            if ($unpaidPrincipal > 0) {
                LedgerService::postLoanWriteOff($loanId, $unpaidPrincipal, $actorUserId);
            }

            Audit::log('Loan Written Off', "Written off Loan ID: {$loanId} (Unpaid principal: TZS " . number_format($unpaidPrincipal, 2) . "). Reason: {$reason}");
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            error_log("Loan writeOff failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Record a loan repayment with OVERPAYMENT CASCADING across subsequent installments,
     * surplus refund to Client Savings, row locking, idempotency, and Double-Entry GL posting.
     */
    public function recordPayment($repaymentId, $amount, $paymentMethod = 'Cash', $transactionRef = '', $receivedBy = null) {
        $amount = round((float)$amount, 2);
        if ($amount <= 0) {
            return false;
        }

        $normalizedMethod = self::normalizePaymentMethod((string)$paymentMethod);
        $transactionRef   = trim((string)$transactionRef);

        if ($normalizedMethod === 'Mobile Money' && strcasecmp($paymentMethod, 'Mobile Money') !== 0) {
            $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$paymentMethod));
            if ($transactionRef !== '' && stripos($transactionRef, $prefix) !== 0) {
                $transactionRef = $prefix . ':' . $transactionRef;
            }
        }

        $startedTx = false;
        if (!$this->db->inTransaction()) {
            $this->db->beginTransaction();
            $startedTx = true;
        }

        try {
            if ($transactionRef !== '') {
                $dupStmt = $this->db->prepare("SELECT id FROM payment_transactions WHERE transaction_reference = ? LIMIT 1");
                $dupStmt->execute([$transactionRef]);
                if ($dupStmt->fetch()) {
                    if ($startedTx) $this->db->rollBack();
                    return false;
                }
            }

            // Lock target repayment & loan
            $stmt = $this->db->prepare(
                "SELECT r.*, l.status as loan_status, l.client_id, l.loan_number
                 FROM repayments r
                 JOIN loans l ON r.loan_id = l.id
                 WHERE r.id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$repaymentId]);
            $targetRep = $stmt->fetch();

            if (!$targetRep) {
                throw new \Exception("Repayment not found.");
            }
            if (!in_array($targetRep['loan_status'], ['Disbursed', 'Defaulted'], true)) {
                throw new \Exception("Loan is not payable in status {$targetRep['loan_status']}.");
            }

            $loanId   = (int)$targetRep['loan_id'];
            $clientId = (int)$targetRep['client_id'];

            // Lock all unpaid installments for this loan, prioritizing target installment first then chronological order
            $allStmt = $this->db->prepare(
                "SELECT * FROM repayments
                 WHERE loan_id = ? AND status != 'Paid'
                 ORDER BY (id = ?) DESC, installment_number ASC
                 FOR UPDATE"
            );
            $allStmt->execute([$loanId, $repaymentId]);
            $unpaidInstallments = $allStmt->fetchAll();

            if (empty($unpaidInstallments)) {
                throw new \Exception("Loan has no remaining unpaid installments.");
            }

            $remainingPayment = $amount;
            $installmentIndex = 0;

            $updRepStmt = $this->db->prepare(
                "UPDATE repayments
                 SET amount_paid = ?,
                     principal_paid = principal_paid + ?,
                     interest_paid = interest_paid + ?,
                     penalty_amount = ?,
                     status = ?,
                     payment_date = ?
                 WHERE id = ?"
            );
            $insPtStmt = $this->db->prepare(
                "INSERT INTO payment_transactions
                 (repayment_id, payment_method, transaction_reference, amount, principal_portion, interest_portion, penalty_portion, received_by, payment_date)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            foreach ($unpaidInstallments as $rep) {
                if ($remainingPayment <= 0.005) {
                    break;
                }

                $totalRequired = round((float)$rep['amount_due'] + (float)$rep['penalty_amount'], 2);
                $alreadyPaid   = (float)$rep['amount_paid'];
                $remainingDue  = max(0.0, round($totalRequired - $alreadyPaid, 2));
                if ($remainingDue <= 0.005) {
                    continue;
                }

                $appliedAmount = min($remainingPayment, $remainingDue);
                $remainingPayment = round($remainingPayment - $appliedAmount, 2);

                // Waterfall allocation: Penalty -> Interest -> Principal
                $remPenalty   = max(0.0, round((float)$rep['penalty_amount'], 2));
                $remInterest  = max(0.0, round((float)$rep['interest_due'] - (float)$rep['interest_paid'], 2));
                $remPrincipal = max(0.0, round((float)$rep['principal_due'] - (float)$rep['principal_paid'], 2));

                $left = $appliedAmount;
                $penaltyPortion = min($left, $remPenalty);
                $left = round($left - $penaltyPortion, 2);

                $interestPortion = min($left, $remInterest);
                $left = round($left - $interestPortion, 2);

                $principalPortion = min($left, $remPrincipal);

                $newAmountPaid = round($alreadyPaid + $appliedAmount, 2);
                $newStatus     = ($newAmountPaid + 0.005 >= $totalRequired) ? 'Paid' : 'Partial';
                $newPenalty    = max(0.0, round($remPenalty - $penaltyPortion, 2));

                $updRepStmt->execute([
                    $newAmountPaid,
                    $principalPortion,
                    $interestPortion,
                    $newPenalty,
                    $newStatus,
                    date('Y-m-d'),
                    $rep['id'],
                ]);

                // Keep transaction_reference unique when cascading across multiple installments
                $partRef = null;
                if ($transactionRef !== '') {
                    $partRef = ($installmentIndex === 0) ? $transactionRef : ($transactionRef . '-P' . ($installmentIndex + 1));
                }

                $insPtStmt->execute([
                    $rep['id'],
                    $normalizedMethod,
                    $partRef,
                    $appliedAmount,
                    $principalPortion,
                    $interestPortion,
                    $penaltyPortion,
                    $receivedBy,
                    date('Y-m-d'),
                ]);
                $txnId = (int)$this->db->lastInsertId();

                // Post Double-Entry GL entry for this repayment slice
                LedgerService::postLoanRepayment(
                    $txnId,
                    $principalPortion,
                    $interestPortion,
                    $penaltyPortion,
                    $normalizedMethod,
                    $receivedBy ? (int)$receivedBy : null
                );

                $installmentIndex++;
            }

            // If surplus still remains after closing the entire loan, refund surplus into Client Savings!
            if ($remainingPayment >= 0.01 && $normalizedMethod !== 'Client Savings') {
                $saStmt = $this->db->prepare("SELECT id, balance, status FROM savings_accounts WHERE client_id = ? FOR UPDATE");
                $saStmt->execute([$clientId]);
                $sa = $saStmt->fetch();
                if ($sa && $sa['status'] === 'Active') {
                    $newBal = round((float)$sa['balance'] + $remainingPayment, 2);
                    $this->db->prepare("UPDATE savings_accounts SET balance = ? WHERE id = ?")->execute([$newBal, $sa['id']]);
                    $this->db->prepare(
                        "INSERT INTO savings_transactions (account_id, transaction_type, amount, balance_after, remarks)
                         VALUES (?, 'Deposit', ?, ?, ?)"
                    )->execute([
                        $sa['id'],
                        $remainingPayment,
                        $newBal,
                        "Overpayment surplus refund from Loan {$targetRep['loan_number']}",
                    ]);
                    LedgerService::postSavingsDeposit((int)$sa['id'], $remainingPayment, $normalizedMethod, $receivedBy ? (int)$receivedBy : null);
                }
            }

            $this->checkLoanClosure($loanId);

            if ($startedTx) {
                $this->db->commit();
            }
            return true;
        } catch (\Exception $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("recordPayment failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Pay a loan installment directly from the borrower's unlocked savings account balance.
     */
    public function payFromSavings(int $loanId, int $repaymentId, float $amount, ?int $actorUserId = null): bool {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $loanStmt = $this->db->prepare("SELECT id, client_id, loan_number, status FROM loans WHERE id = ? FOR UPDATE");
            $loanStmt->execute([$loanId]);
            $loan = $loanStmt->fetch();
            if (!$loan || !in_array($loan['status'], ['Disbursed', 'Defaulted'], true)) {
                throw new \Exception("Loan not active for savings payment.");
            }

            // Cap transfer to total remaining loan balance so we never over-debit savings
            $quote = $this->getEarlyPayoffQuote($loanId);
            $transferAmt = min($amount, $quote['total']);
            if ($transferAmt <= 0) {
                throw new \Exception("No remaining balance on loan.");
            }

            $saStmt = $this->db->prepare("SELECT * FROM savings_accounts WHERE client_id = ? FOR UPDATE");
            $saStmt->execute([$loan['client_id']]);
            $sa = $saStmt->fetch();
            if (!$sa || $sa['status'] !== 'Active') {
                throw new \Exception("No active savings account found.");
            }

            $locked = (float)($sa['locked_balance'] ?? 0);
            $available = round((float)$sa['balance'] - $locked, 2);
            if ($available < $transferAmt) {
                throw new \Exception("Insufficient unlocked savings balance.");
            }

            $newBal = round((float)$sa['balance'] - $transferAmt, 2);
            $this->db->prepare("UPDATE savings_accounts SET balance = ? WHERE id = ?")->execute([$newBal, $sa['id']]);
            $this->db->prepare(
                "INSERT INTO savings_transactions (account_id, transaction_type, amount, balance_after, remarks)
                 VALUES (?, 'Withdrawal', ?, ?, ?)"
            )->execute([$sa['id'], $transferAmt, $newBal, "Auto-transfer repayment for Loan {$loan['loan_number']}"]);

            $ref = 'SAVPAY-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
            $ok = $this->recordPayment($repaymentId, $transferAmt, 'Client Savings', $ref, $actorUserId);
            if (!$ok) {
                throw new \Exception("Repayment posting failed.");
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            error_log("payFromSavings failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Audited contra-reversal of a mistaken payment transaction (never deletes financial records).
     */
    public function reversePayment(int $txnId, string $reason, ?int $actorUserId): bool {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT pt.*, r.loan_id, r.amount_due, r.amount_paid, r.principal_paid, r.interest_paid, r.penalty_amount
                 FROM payment_transactions pt
                 JOIN repayments r ON pt.repayment_id = r.id
                 WHERE pt.id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$txnId]);
            $pt = $stmt->fetch();
            if (!$pt) {
                throw new \Exception("Payment transaction not found.");
            }
            if ($this->hasPtColumn('is_reversed') && (int)($pt['is_reversed'] ?? 0) === 1) {
                throw new \Exception("Payment transaction is already reversed.");
            }

            $newAmountPaid = max(0.0, round((float)$pt['amount_paid'] - (float)$pt['amount'], 2));
            $newPrinPaid   = max(0.0, round((float)$pt['principal_paid'] - (float)$pt['principal_portion'], 2));
            $newIntPaid    = max(0.0, round((float)$pt['interest_paid'] - (float)$pt['interest_portion'], 2));
            $newPenalty    = round((float)$pt['penalty_amount'] + (float)$pt['penalty_portion'], 2);
            $newStatus     = ($newAmountPaid <= 0.005) ? 'Pending' : 'Partial';

            $this->db->prepare(
                "UPDATE repayments
                 SET amount_paid = ?, principal_paid = ?, interest_paid = ?, penalty_amount = ?, status = ?
                 WHERE id = ?"
            )->execute([$newAmountPaid, $newPrinPaid, $newIntPaid, $newPenalty, $newStatus, $pt['repayment_id']]);

            if ($this->hasPtColumn('is_reversed')) {
                $this->db->prepare(
                    "UPDATE payment_transactions SET is_reversed = 1, reversed_by = ?, reversal_reason = ? WHERE id = ?"
                )->execute([$actorUserId, $reason, $txnId]);
            }

            // Reopen loan if it had auto-closed to Paid
            $this->db->prepare("UPDATE loans SET status = 'Disbursed' WHERE id = ? AND status = 'Paid'")->execute([$pt['loan_id']]);

            // Post GL contra-entry
            LedgerService::postPaymentReversal(
                $txnId,
                (float)$pt['principal_portion'],
                (float)$pt['interest_portion'],
                (float)$pt['penalty_portion'],
                (string)$pt['payment_method'],
                $actorUserId
            );

            Audit::log('Payment Reversed', "Reversed payment Txn #{$txnId} (TZS " . number_format((float)$pt['amount'], 2) . "). Reason: {$reason}");
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            error_log("reversePayment failed: " . $e->getMessage());
            return false;
        }
    }

    // ── Portfolio & KPI Queries ─────────────────────────────────────────────

    public function getTotalOutstanding() {
        $sql = "SELECT COALESCE(SUM(GREATEST(0, (r.amount_due + r.penalty_amount) - r.amount_paid)), 0) as total
                FROM repayments r
                JOIN loans l ON r.loan_id = l.id
                WHERE l.status IN ('Disbursed', 'Defaulted')
                  AND r.status != 'Paid'";
        return (float)($this->db->query($sql)->fetch()['total'] ?? 0);
    }

    public function getPortfolioAtRisk() {
        $totalOutstanding = $this->getTotalOutstanding();
        if ($totalOutstanding <= 0) {
            return 0.0;
        }
        $sql = "SELECT COALESCE(SUM(GREATEST(0, (r.amount_due + r.penalty_amount) - r.amount_paid)), 0) as at_risk
                FROM repayments r
                JOIN loans l ON r.loan_id = l.id
                WHERE l.status IN ('Disbursed', 'Defaulted')
                  AND r.status IN ('Late', 'Defaulted')";
        $atRisk = (float)($this->db->query($sql)->fetch()['at_risk'] ?? 0);
        return round(($atRisk / $totalOutstanding) * 100, 1);
    }

    public function countByStatus($status) {
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM loans WHERE status = ?");
        $stmt->execute([$status]);
        return (int)$stmt->fetch()['count'];
    }

    public function countActive() {
        return $this->countByStatus('Disbursed');
    }

    public function getTotalPrincipal() {
        $row = $this->db->query(
            "SELECT COALESCE(SUM(amount), 0) as total FROM loans WHERE status IN ('Disbursed','Defaulted')"
        )->fetch();
        return (float)$row['total'];
    }

    public function getTotalPrincipalPaid() {
        $row = $this->db->query(
            "SELECT COALESCE(SUM(r.principal_paid), 0) as total
             FROM repayments r
             JOIN loans l ON r.loan_id = l.id
             WHERE l.status IN ('Disbursed','Defaulted')"
        )->fetch();
        return (float)$row['total'];
    }

    public function getTotalInterestCharged() {
        $row = $this->db->query(
            "SELECT COALESCE(SUM(r.interest_due), 0) as total
             FROM repayments r
             JOIN loans l ON r.loan_id = l.id
             WHERE l.status IN ('Disbursed','Defaulted')"
        )->fetch();
        return (float)$row['total'];
    }

    public function getTotalInterestPaid() {
        $row = $this->db->query(
            "SELECT COALESCE(SUM(r.interest_paid), 0) as total
             FROM repayments r
             JOIN loans l ON r.loan_id = l.id
             WHERE l.status IN ('Disbursed','Defaulted')"
        )->fetch();
        return (float)$row['total'];
    }

    public function getTotalRevenue() {
        $revFilter = $this->hasPtColumn('is_reversed') ? "WHERE pt.is_reversed = 0" : "";
        $row = $this->db->query(
            "SELECT COALESCE(SUM(pt.interest_portion + pt.penalty_portion), 0) as total
             FROM payment_transactions pt {$revFilter}"
        )->fetch();
        return (float)$row['total'];
    }

    public function getDefaultedAmounts() {
        $row = $this->db->query(
            "SELECT
                COALESCE(SUM(GREATEST(0, r.principal_due - r.principal_paid)), 0) as principal,
                COALESCE(SUM(GREATEST(0, r.interest_due  - r.interest_paid)),  0) as interest
             FROM repayments r
             JOIN loans l ON r.loan_id = l.id
             WHERE l.status = 'Defaulted' AND r.status != 'Paid'"
        )->fetch();
        return [
            'principal' => (float)$row['principal'],
            'interest'  => (float)$row['interest'],
            'total'     => (float)($row['principal'] + $row['interest']),
        ];
    }

    public function getTotalPenalties() {
        $row = $this->db->query(
            "SELECT COALESCE(SUM(r.penalty_amount), 0) as total
             FROM repayments r
             JOIN loans l ON r.loan_id = l.id
             WHERE l.status IN ('Disbursed', 'Defaulted') AND r.status != 'Paid'"
        )->fetch();
        return (float)$row['total'];
    }

    public function getCollectionRate() {
        $row = $this->db->query(
            "SELECT COALESCE(SUM(r.amount_due), 0) as due,
                    COALESCE(SUM(r.amount_paid), 0) as paid
             FROM repayments r
             JOIN loans l ON r.loan_id = l.id
             WHERE l.status IN ('Disbursed', 'Paid', 'Defaulted')"
        )->fetch();
        $due = (float)($row['due'] ?? 0);
        if ($due <= 0) return 0.0;
        return round(((float)$row['paid'] / $due) * 100, 1);
    }

    public function getStatusDistribution() {
        return $this->db->query("SELECT status, COUNT(*) as cnt FROM loans GROUP BY status")->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    public function getDueToday() {
        $stmt = $this->db->prepare(
            "SELECT r.*, l.loan_number, c.first_name, c.last_name, c.phone
             FROM repayments r
             JOIN loans l ON r.loan_id = l.id
             JOIN clients c ON l.client_id = c.id
             WHERE l.status IN ('Disbursed', 'Defaulted')
               AND r.due_date = CURDATE()
               AND r.status IN ('Pending','Partial')
             ORDER BY r.amount_due DESC LIMIT 10"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getOverdueRepayments($limit = 8) {
        $stmt = $this->db->prepare(
            "SELECT r.*, l.loan_number, c.first_name, c.last_name, c.phone
             FROM repayments r
             JOIN loans l ON r.loan_id = l.id
             JOIN clients c ON l.client_id = c.id
             WHERE l.status IN ('Disbursed', 'Defaulted')
               AND r.status IN ('Late', 'Defaulted')
             ORDER BY r.days_overdue DESC LIMIT ?"
        );
        $stmt->execute([(int)$limit]);
        return $stmt->fetchAll();
    }

    public function getMonthlyDisbursements() {
        return $this->db->query(
            "SELECT DATE_FORMAT(disbursement_date, '%b') as month,
                    COALESCE(SUM(amount), 0) as total
             FROM loans
             WHERE disbursement_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
               AND status IN ('Disbursed','Paid','Defaulted')
             GROUP BY DATE_FORMAT(disbursement_date, '%Y-%m'), DATE_FORMAT(disbursement_date, '%b')
             ORDER BY MIN(disbursement_date) ASC"
        )->fetchAll();
    }

    public function getTotalRepaymentsReceived() {
        $revFilter = $this->hasPtColumn('is_reversed') ? "WHERE is_reversed = 0" : "";
        return (float)$this->db->query("SELECT COALESCE(SUM(amount),0) as t FROM payment_transactions {$revFilter}")->fetch()['t'];
    }

    public function getRepaymentsToday() {
        $revFilter = $this->hasPtColumn('is_reversed') ? "AND is_reversed = 0" : "";
        return (float)$this->db->query("SELECT COALESCE(SUM(amount),0) as t FROM payment_transactions WHERE DATE(created_at)=CURDATE() {$revFilter}")->fetch()['t'];
    }

    public function countOverdueLoans() {
        return (int)$this->db->query(
            "SELECT COUNT(DISTINCT r.loan_id) as c
             FROM repayments r
             JOIN loans l ON r.loan_id = l.id
             WHERE l.status IN ('Disbursed', 'Defaulted') AND r.status IN ('Late', 'Defaulted')"
        )->fetch()['c'];
    }

    public function countTotalDisbursed() {
        return (int)$this->db->query("SELECT COUNT(*) as c FROM loans WHERE status IN ('Disbursed','Paid','Defaulted')")->fetch()['c'];
    }

    public function getTotalDisbursedAmount() {
        return (float)$this->db->query("SELECT COALESCE(SUM(amount),0) as t FROM loans WHERE status IN ('Disbursed','Paid','Defaulted')")->fetch()['t'];
    }

    public function getRecentPayments($limit = 6) {
        $revFilter = $this->hasPtColumn('is_reversed') ? "WHERE pt.is_reversed = 0" : "";
        $stmt = $this->db->prepare(
            "SELECT pt.*, r.loan_id, r.installment_number,
                    l.loan_number, l.loan_type, c.first_name, c.last_name
             FROM payment_transactions pt
             JOIN repayments r ON pt.repayment_id = r.id
             JOIN loans l ON r.loan_id = l.id
             JOIN clients c ON l.client_id = c.id
             {$revFilter}
             ORDER BY pt.created_at DESC LIMIT ?"
        );
        $stmt->execute([(int)$limit]);
        return $stmt->fetchAll();
    }

    public function getMonthlyRepayments() {
        $revFilter = $this->hasPtColumn('is_reversed') ? "AND is_reversed = 0" : "";
        return $this->db->query(
            "SELECT DATE_FORMAT(created_at,'%b') as month,
                    COALESCE(SUM(amount),0) as total
             FROM payment_transactions
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) {$revFilter}
             GROUP BY DATE_FORMAT(created_at,'%Y-%m'), DATE_FORMAT(created_at,'%b')
             ORDER BY MIN(created_at) ASC"
        )->fetchAll();
    }

    public function createRepayment($data) {
        $sql = "INSERT INTO repayments (loan_id, installment_number, principal_due, interest_due, amount_due, due_date, status)
                VALUES (:loan_id, :installment_number, :principal_due, :interest_due, :amount_due, :due_date, :status)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function addCollateral($loanId, $collateralType, $description, $estimatedValue, $documentPath = '') {
        $sql = "INSERT INTO loan_collateral (loan_id, collateral_type, description, estimated_value, document_path)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$loanId, $collateralType, $description, (float)$estimatedValue, $documentPath]);
    }

    public function getCollateral($loanId) {
        $stmt = $this->db->prepare("SELECT * FROM loan_collateral WHERE loan_id = ?");
        $stmt->execute([$loanId]);
        return $stmt->fetchAll();
    }

    public function addGuarantor($loanId, $data) {
        $sql = "INSERT INTO loan_guarantors (loan_id, guarantor_name, guarantor_id_number, guarantor_phone, guarantor_address, relationship)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $loanId,
            $data['guarantor_name'],
            $data['guarantor_id_number'],
            $data['guarantor_phone'] ?? '',
            $data['guarantor_address'] ?? '',
            $data['relationship'] ?? '',
        ]);
    }

    public function getGuarantors($loanId) {
        $stmt = $this->db->prepare("SELECT * FROM loan_guarantors WHERE loan_id = ?");
        $stmt->execute([$loanId]);
        return $stmt->fetchAll();
    }

    public function getPaymentHistory($repaymentId) {
        $stmt = $this->db->prepare(
            "SELECT pt.*, u.name as received_by_name
             FROM payment_transactions pt
             LEFT JOIN users u ON pt.received_by = u.id
             WHERE pt.repayment_id = ?
             ORDER BY pt.created_at DESC"
        );
        $stmt->execute([$repaymentId]);
        return $stmt->fetchAll();
    }

    public function updateOverdueStatus() {
        $sql = "UPDATE repayments r
                JOIN loans l ON r.loan_id = l.id
                SET r.days_overdue = DATEDIFF(CURRENT_DATE, r.due_date),
                    r.status = 'Late'
                WHERE l.status IN ('Disbursed', 'Defaulted')
                  AND r.status IN ('Pending', 'Partial', 'Late')
                  AND r.due_date < CURRENT_DATE";
        return $this->db->query($sql);
    }

    private function checkLoanClosure($loanId) {
        $stmt = $this->db->prepare("SELECT COUNT(*) as pending FROM repayments WHERE loan_id = ? AND status != 'Paid'");
        $stmt->execute([$loanId]);
        $pending = (int)$stmt->fetch()['pending'];

        if ($pending === 0) {
            $this->db->prepare("UPDATE loans SET status = 'Paid' WHERE id = ?")->execute([$loanId]);
        }
    }
}
