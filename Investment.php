<?php

namespace App\Models;

use Core\Database;
use App\Services\LedgerService;
use PDO;

class Investment {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getAllProducts() {
        $sql = "SELECT * FROM investment_products WHERE status = 'Active' ORDER BY product_type, product_name";
        return $this->db->query($sql)->fetchAll();
    }

    public function getProduct($id) {
        $stmt = $this->db->prepare("SELECT * FROM investment_products WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getAllInvestments() {
        $sql = "SELECT ci.*, c.first_name, c.last_name, ip.product_name, ip.product_type
                FROM client_investments ci
                JOIN clients c ON ci.client_id = c.id
                JOIN investment_products ip ON ci.product_id = ip.id
                ORDER BY ci.created_at DESC";
        return $this->db->query($sql)->fetchAll();
    }

    public function getClientInvestments($clientId) {
        $sql = "SELECT ci.*, ip.product_name, ip.product_type
                FROM client_investments ci
                JOIN investment_products ip ON ci.product_id = ip.id
                WHERE ci.client_id = ?
                ORDER BY ci.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$clientId]);
        return $stmt->fetchAll();
    }

    public function find($id) {
        $sql = "SELECT ci.*, c.first_name, c.last_name, c.phone, c.email,
                       ip.product_name, ip.product_type
                FROM client_investments ci
                JOIN clients c ON ci.client_id = c.id
                JOIN investment_products ip ON ci.product_id = ip.id
                WHERE ci.id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($data, string $fundingChannel = 'Cash', ?int $actorUserId = null) {
        $principal = round((float)($data['principal_amount'] ?? 0), 2);
        $rate      = (float)($data['interest_rate'] ?? 0);
        $term      = (int)($data['term_months'] ?? 0);

        if ($principal <= 0 || $rate < 0 || $term <= 0) {
            return false;
        }

        $investmentNumber = 'INV' . date('Y') . str_pad((string)random_int(1, 99999), 5, '0', STR_PAD_LEFT);

        $startDate = new \DateTime($data['start_date']);
        $maturityDate = clone $startDate;
        $maturityDate->modify("+{$term} months");

        $this->db->beginTransaction();
        try {
            // If funded from Client Savings, debit unlocked savings balance atomically
            if ($fundingChannel === 'Client Savings') {
                $saStmt = $this->db->prepare("SELECT * FROM savings_accounts WHERE client_id = ? FOR UPDATE");
                $saStmt->execute([$data['client_id']]);
                $sa = $saStmt->fetch();
                if (!$sa || $sa['status'] !== 'Active') {
                    throw new \Exception("Client has no Active savings account.");
                }
                $available = round((float)$sa['balance'] - (float)($sa['locked_balance'] ?? 0), 2);
                if ($available < $principal) {
                    throw new \Exception("Insufficient unlocked savings balance.");
                }
                $newBal = round((float)$sa['balance'] - $principal, 2);
                $this->db->prepare("UPDATE savings_accounts SET balance = ? WHERE id = ?")->execute([$newBal, $sa['id']]);
                $this->db->prepare(
                    "INSERT INTO savings_transactions (account_id, transaction_type, amount, balance_after, remarks)
                     VALUES (?, 'Withdrawal', ?, ?, ?)"
                )->execute([$sa['id'], $principal, $newBal, "Funded Investment {$investmentNumber}"]);
            }

            $sql = "INSERT INTO client_investments
                    (client_id, product_id, investment_number, principal_amount, interest_rate,
                     term_months, maturity_date, current_value, start_date, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $data['client_id'],
                $data['product_id'],
                $investmentNumber,
                $principal,
                $rate,
                $term,
                $maturityDate->format('Y-m-d'),
                $principal,
                $data['start_date'],
            ]);

            $investmentId = (int)$this->db->lastInsertId();
            $this->recordTransaction($investmentId, 'Investment', $principal, $principal, "Initial investment via {$fundingChannel}");

            LedgerService::postInvestmentCreated($investmentId, $principal, $fundingChannel, $actorUserId);

            $this->db->commit();
            return $investmentId;
        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log("Investment create failed: " . $e->getMessage());
            return false;
        }
    }

    public function recordTransaction($investmentId, $type, $amount, $balanceAfter, $remarks = '') {
        $sql = "INSERT INTO investment_transactions
                (investment_id, transaction_type, amount, balance_after, remarks)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$investmentId, $type, round((float)$amount, 2), round((float)$balanceAfter, 2), $remarks]);
    }

    public function getTransactions($investmentId) {
        $stmt = $this->db->prepare("SELECT * FROM investment_transactions WHERE investment_id = ? ORDER BY created_at DESC");
        $stmt->execute([$investmentId]);
        return $stmt->fetchAll();
    }

    public function creditInterest($investmentId, $interestAmount, ?int $actorUserId = null) {
        $interestAmount = round((float)$interestAmount, 2);
        if ($interestAmount <= 0) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT current_value, status FROM client_investments WHERE id = ? FOR UPDATE");
            $stmt->execute([$investmentId]);
            $inv = $stmt->fetch();

            if (!$inv || $inv['status'] !== 'Active') {
                throw new \Exception("Investment is not active.");
            }

            $newValue = round((float)$inv['current_value'] + $interestAmount, 2);

            $stmt = $this->db->prepare("UPDATE client_investments SET current_value = ? WHERE id = ?");
            $stmt->execute([$newValue, $investmentId]);

            $this->recordTransaction($investmentId, 'Interest Credit', $interestAmount, $newValue, 'Interest credited');
            LedgerService::postInvestmentInterest((int)$investmentId, $interestAmount, $actorUserId);

            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log("Investment creditInterest failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Process investment maturity: pays out directly to the client's Active savings account
     * (or Cash if no active savings account) and posts balanced Double-Entry GL entry.
     */
    public function processMaturity($investmentId, ?int $actorUserId = null) {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT * FROM client_investments WHERE id = ? FOR UPDATE");
            $stmt->execute([$investmentId]);
            $inv = $stmt->fetch();

            if (!$inv || $inv['status'] !== 'Active') {
                throw new \Exception("Investment is already matured or inactive.");
            }

            $payoutAmount = round((float)$inv['current_value'], 2);

            // Credit client's active savings account automatically so money flow is closed cleanly
            $payoutChannel = 'Cash';
            $saStmt = $this->db->prepare("SELECT id, balance, status FROM savings_accounts WHERE client_id = ? FOR UPDATE");
            $saStmt->execute([$inv['client_id']]);
            $sa = $saStmt->fetch();
            if ($sa && $sa['status'] === 'Active' && $payoutAmount > 0) {
                $newBal = round((float)$sa['balance'] + $payoutAmount, 2);
                $this->db->prepare("UPDATE savings_accounts SET balance = ? WHERE id = ?")->execute([$newBal, $sa['id']]);
                $this->db->prepare(
                    "INSERT INTO savings_transactions (account_id, transaction_type, amount, balance_after, remarks)
                     VALUES (?, 'Deposit', ?, ?, ?)"
                )->execute([$sa['id'], $payoutAmount, $newBal, "Investment {$inv['investment_number']} maturity payout"]);
                $payoutChannel = 'Client Savings';
            }

            $stmt = $this->db->prepare("UPDATE client_investments SET status = 'Matured', current_value = 0.00 WHERE id = ?");
            $stmt->execute([$investmentId]);

            $this->recordTransaction(
                $investmentId,
                'Maturity Payout',
                $payoutAmount,
                0.00,
                "Investment matured and paid out via {$payoutChannel}"
            );

            LedgerService::postInvestmentMaturity((int)$investmentId, $payoutAmount, $payoutChannel, $actorUserId);

            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log("Investment processMaturity failed: " . $e->getMessage());
            return false;
        }
    }

    public function getTotalInvestments() {
        $sql = "SELECT COALESCE(SUM(current_value), 0) as total FROM client_investments WHERE status = 'Active'";
        return (float)($this->db->query($sql)->fetch()['total'] ?? 0);
    }

    public function getInvestmentStats() {
        $sql = "SELECT
                    COUNT(*) as total_count,
                    COALESCE(SUM(current_value), 0) as total_value,
                    COALESCE(SUM(CASE WHEN status = 'Active' THEN current_value ELSE 0 END), 0) as active_value,
                    COALESCE(SUM(CASE WHEN status = 'Matured' THEN 1 ELSE 0 END), 0) as matured_count
                FROM client_investments";
        return $this->db->query($sql)->fetch();
    }
}
