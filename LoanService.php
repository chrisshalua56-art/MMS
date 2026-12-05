<?php

namespace App\Services;

class LoanService {
    private static function periodsPerYear(string $frequency): int {
        return match ($frequency) {
            'Daily'     => 365,
            'Weekly'    => 52,
            'Biweekly'  => 26,
            'Quarterly' => 4,
            default     => 12, // Monthly
        };
    }

    private static function advanceDueDate(\DateTime $date, string $frequency): void {
        if ($frequency === 'Weekly') {
            $date->modify('+7 days');
        } elseif ($frequency === 'Biweekly') {
            $date->modify('+14 days');
        } elseif ($frequency === 'Daily') {
            $date->modify('+1 day');
        } elseif ($frequency === 'Quarterly') {
            $date->modify('+3 months');
        } else {
            $date->modify('+1 month');
        }
    }

    /**
     * Generates a flat-rate repayment schedule with accurate annual-rate pro-rating
     * and final-installment rounding reconciliation.
     */
    public static function generateFlatSchedule($amount, $interestRate, $installments, $frequency = 'Monthly', $startDate = null) {
        $amount       = (float)$amount;
        $interestRate = max(0.0, (float)$interestRate);
        $installments = max(1, (int)$installments);

        if ($amount <= 0) {
            throw new \InvalidArgumentException("Loan principal amount must be positive.");
        }

        // Pro-rate annual interest rate by actual duration
        $periodsPerYear = self::periodsPerYear($frequency);
        $durationYears  = $installments / $periodsPerYear;
        $totalInterest  = round($amount * ($interestRate / 100) * $durationYears, 2);

        $basePrincipal = round($amount / $installments, 2);
        $baseInterest  = round($totalInterest / $installments, 2);

        $schedule = [];
        $dueDate = $startDate ? new \DateTime($startDate) : new \DateTime();

        $allocatedPrincipal = 0.0;
        $allocatedInterest  = 0.0;

        for ($i = 1; $i <= $installments; $i++) {
            self::advanceDueDate($dueDate, $frequency);

            if ($i === $installments) {
                $principalDue = round($amount - $allocatedPrincipal, 2);
                $interestDue  = round($totalInterest - $allocatedInterest, 2);
            } else {
                $principalDue = $basePrincipal;
                $interestDue  = $baseInterest;
                $allocatedPrincipal += $principalDue;
                $allocatedInterest  += $interestDue;
            }

            $schedule[] = [
                'installment_number' => $i,
                'principal_due'      => $principalDue,
                'interest_due'       => $interestDue,
                'amount_due'         => round($principalDue + $interestDue, 2),
                'due_date'           => $dueDate->format('Y-m-d'),
            ];
        }

        return $schedule;
    }

    /**
     * Generates a reducing-balance repayment schedule supporting all frequencies,
     * zero-interest loans, and exact final-installment balance closure.
     */
    public static function generateReducingSchedule($amount, $interestRate, $installments, $frequency = 'Monthly', $startDate = null) {
        $amount       = (float)$amount;
        $interestRate = max(0.0, (float)$interestRate);
        $installments = max(1, (int)$installments);

        if ($amount <= 0) {
            throw new \InvalidArgumentException("Loan principal amount must be positive.");
        }

        $periodsPerYear = self::periodsPerYear($frequency);
        $periodRate     = ($interestRate / 100) / $periodsPerYear;

        if ($periodRate <= 0.0) {
            return self::generateFlatSchedule($amount, 0.0, $installments, $frequency, $startDate);
        }

        $factor = pow(1 + $periodRate, $installments);
        $periodPayment = $amount * ($periodRate * $factor) / ($factor - 1);

        $schedule = [];
        $dueDate = $startDate ? new \DateTime($startDate) : new \DateTime();
        $balance = $amount;

        for ($i = 1; $i <= $installments; $i++) {
            self::advanceDueDate($dueDate, $frequency);

            $interestDue = round($balance * $periodRate, 2);
            if ($i === $installments) {
                $principalDue = round($balance, 2);
            } else {
                $principalDue = round($periodPayment - $interestDue, 2);
                if ($principalDue > $balance) {
                    $principalDue = round($balance, 2);
                }
            }
            $balance = round($balance - $principalDue, 2);

            $schedule[] = [
                'installment_number' => $i,
                'principal_due'      => $principalDue,
                'interest_due'       => $interestDue,
                'amount_due'         => round($principalDue + $interestDue, 2),
                'due_date'           => $dueDate->format('Y-m-d'),
            ];
        }

        return $schedule;
    }

    /**
     * Calculate loan affordability based on client income.
     */
    public static function calculateAffordability($monthlyIncome, $existingObligations = 0) {
        $maxAffordablePayment = ((float)$monthlyIncome - (float)$existingObligations) * 0.4;
        return max(0.0, $maxAffordablePayment);
    }

    /**
     * Calculate maximum loan amount based on affordability.
     */
    public static function calculateMaxLoanAmount($monthlyIncome, $interestRate, $termMonths, $existingObligations = 0) {
        $maxPayment = self::calculateAffordability($monthlyIncome, $existingObligations);
        $termMonths = max(1, (int)$termMonths);
        $monthlyRate = ((float)$interestRate / 100) / 12;

        if ($monthlyRate <= 0.0) {
            return round($maxPayment * $termMonths, 2);
        }

        $factor = pow(1 + $monthlyRate, $termMonths);
        $maxLoan = $maxPayment * ($factor - 1) / ($monthlyRate * $factor);

        return round($maxLoan, 2);
    }

    /**
     * Restructure an active/defaulted loan without deleting payment_transactions history.
     */
    public static function restructureLoan($loanId, $newInterestRate, $newTermMonths, $scheduleType = 'flat') {
        $newInterestRate = (float)$newInterestRate;
        $newTermMonths   = (int)$newTermMonths;

        if ($newInterestRate < 0 || $newTermMonths <= 0) {
            return false;
        }

        $db = \Core\Database::getInstance();
        $loanModel = new \App\Models\Loan();

        $db->beginTransaction();

        try {
            $stmt = $db->prepare("SELECT * FROM loans WHERE id = ? FOR UPDATE");
            $stmt->execute([$loanId]);
            $loan = $stmt->fetch();
            if (!$loan || !in_array($loan['status'], ['Disbursed', 'Defaulted'], true)) {
                throw new \Exception("Only Disbursed or Defaulted loans can be restructured.");
            }

            // Compute remaining unpaid principal, interest, and penalties
            $stmt = $db->prepare(
                "SELECT
                    COALESCE(SUM(GREATEST(0, principal_due - principal_paid)), 0) as rem_principal,
                    COALESCE(SUM(GREATEST(0, interest_due - interest_paid)), 0) as rem_interest,
                    COALESCE(SUM(penalty_amount), 0) as rem_penalties
                 FROM repayments
                 WHERE loan_id = ? AND status != 'Paid'"
            );
            $stmt->execute([$loanId]);
            $rem = $stmt->fetch();

            $remainingBalance = round(
                (float)$rem['rem_principal'] + (float)$rem['rem_interest'] + (float)$rem['rem_penalties'],
                2
            );

            if ($remainingBalance <= 0) {
                throw new \Exception("No remaining balance to restructure.");
            }

            // Preserve all partial installments (so linked payment_transactions are NEVER cascade-deleted)
            $stmt = $db->prepare(
                "UPDATE repayments
                 SET principal_due = principal_paid,
                     interest_due = interest_paid,
                     amount_due = amount_paid,
                     penalty_amount = 0.00,
                     status = 'Paid'
                 WHERE loan_id = ? AND status != 'Paid' AND amount_paid > 0"
            );
            $stmt->execute([$loanId]);

            // Safe to delete only completely unpaid installments with zero linked payment transactions
            $stmt = $db->prepare(
                "DELETE r FROM repayments r
                 LEFT JOIN payment_transactions pt ON pt.repayment_id = r.id
                 WHERE r.loan_id = ? AND r.status != 'Paid' AND r.amount_paid = 0 AND pt.id IS NULL"
            );
            $stmt->execute([$loanId]);

            // Generate new schedule from today based on total remaining balance
            $schedule = ($scheduleType === 'reducing')
                ? self::generateReducingSchedule($remainingBalance, $newInterestRate, $newTermMonths)
                : self::generateFlatSchedule($remainingBalance, $newInterestRate, $newTermMonths);

            $stmt = $db->prepare("SELECT IFNULL(MAX(installment_number), 0) + 1 as next_num FROM repayments WHERE loan_id = ?");
            $stmt->execute([$loanId]);
            $nextInstallmentNum = (int)$stmt->fetch()['next_num'];

            $lastDueDate = null;
            foreach ($schedule as $installment) {
                $loanModel->createRepayment([
                    'loan_id'            => $loanId,
                    'installment_number' => $nextInstallmentNum++,
                    'principal_due'      => $installment['principal_due'],
                    'interest_due'       => $installment['interest_due'],
                    'amount_due'         => $installment['amount_due'],
                    'due_date'           => $installment['due_date'],
                    'status'             => 'Pending',
                ]);
                $lastDueDate = $installment['due_date'];
            }

            $stmt = $db->prepare(
                "UPDATE loans SET interest_rate = ?, term_months = ?, status = 'Disbursed', expected_completion_date = ? WHERE id = ?"
            );
            $stmt->execute([$newInterestRate, $newTermMonths, $lastDueDate, $loanId]);

            \App\Models\Audit::log(
                'Loan Restructuring',
                "Restructured Loan ID: $loanId (Remaining balance: $remainingBalance). New rate: $newInterestRate%, New term: $newTermMonths months."
            );

            $db->commit();
            return true;
        } catch (\Exception $e) {
            $db->rollBack();
            error_log("Loan restructure failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Monotonic tiered annual interest rate schedule (no downward cliff inversions).
     */
    public static function getDynamicInterestRate($amount) {
        $amount = (float)$amount;
        if ($amount <= 100000) {
            return 20.00;
        } elseif ($amount <= 500000) {
            return 18.00;
        } elseif ($amount <= 2000000) {
            return 15.00;
        } elseif ($amount <= 5000000) {
            return 13.00;
        } else {
            return 12.00;
        }
    }

    public static function getMicroTermDays($amount) {
        $amount = (float)$amount;
        if ($amount <= 20000) {
            return 7;
        } elseif ($amount <= 50000) {
            return 14;
        } elseif ($amount <= 100000) {
            return 21;
        } else {
            return 30;
        }
    }

    public static function generateMicroSchedule($amount, $interestRate, $days, $startDate = null) {
        $amount        = (float)$amount;
        $interestRate  = max(0.0, (float)$interestRate);
        $days          = max(1, (int)$days);
        $totalInterest = round($amount * ($interestRate / 100) * ($days / 365), 2);
        $totalPayable  = round($amount + $totalInterest, 2);

        $dueDate = $startDate ? new \DateTime($startDate) : new \DateTime();
        $dueDate->modify("+$days days");

        return [
            [
                'installment_number' => 1,
                'principal_due'      => round($amount, 2),
                'interest_due'       => $totalInterest,
                'amount_due'         => $totalPayable,
                'due_date'           => $dueDate->format('Y-m-d'),
            ]
        ];
    }
}
