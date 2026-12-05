<?php

namespace App\Models;

use Core\Database;
use App\Services\LedgerService;
use PDO;

class Savings {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function all() {
        $sql = "SELECT s.*, c.first_name, c.last_name
                FROM savings_accounts s
                JOIN clients c ON s.client_id = c.id
                ORDER BY s.created_at DESC";
        return $this->db->query($sql)->fetchAll();
    }

    public function getTotalSavings() {
        $sql = "SELECT COALESCE(SUM(balance), 0) as total FROM savings_accounts";
        return (float)($this->db->query($sql)->fetch()['total'] ?? 0);
    }

    public function getTotalDepositsToday() {
        return (float)($this->db->query(
            "SELECT COALESCE(SUM(amount),0) as t FROM savings_transactions
             WHERE transaction_type='Deposit' AND DATE(created_at)=CURDATE()"
        )->fetch()['t'] ?? 0);
    }

    public function getTotalWithdrawalsToday() {
        return (float)($this->db->query(
            "SELECT COALESCE(SUM(amount),0) as t FROM savings_transactions
             WHERE transaction_type='Withdrawal' AND DATE(created_at)=CURDATE()"
        )->fetch()['t'] ?? 0);
    }

    public function countActiveAccounts() {
        return (int)$this->db->query("SELECT COUNT(*) as c FROM savings_accounts WHERE status='Active'")->fetch()['c'];
    }

    public function getRecentTransactions($limit = 6) {
        $stmt = $this->db->prepare(
            "SELECT st.*, sa.account_number, c.first_name, c.last_name
             FROM savings_transactions st
             JOIN savings_accounts sa ON st.account_id = sa.id
             JOIN clients c ON sa.client_id = c.id
             ORDER BY st.created_at DESC LIMIT ?"
        );
        $stmt->execute([(int)$limit]);
        return $stmt->fetchAll();
    }

    public function find($id) {
        $sql = "SELECT s.*, c.first_name, c.last_name, c.id_number
                FROM savings_accounts s
                JOIN clients c ON s.client_id = c.id
                WHERE s.id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getByClientId($clientId) {
        $stmt = $this->db->prepare("SELECT * FROM savings_accounts WHERE client_id = ?");
        $stmt->execute([$clientId]);
        return $stmt->fetch();
    }

    public function create($clientId) {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $accountNumber = 'SA' . date('Y') . str_pad((string)random_int(1, 99999), 5, '0', STR_PAD_LEFT);
            $check = $this->db->prepare("SELECT id FROM savings_accounts WHERE account_number = ?");
            $check->execute([$accountNumber]);
            if (!$check->fetch()) {
                $sql = "INSERT INTO savings_accounts (client_id, account_number) VALUES (?, ?)";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$clientId, $accountNumber]);
                return $this->db->lastInsertId();
            }
        }
        $accountNumber = 'SA' . strtoupper(bin2hex(random_bytes(5)));
        $stmt = $this->db->prepare("INSERT INTO savings_accounts (client_id, account_number) VALUES (?, ?)");
        $stmt->execute([$clientId, $accountNumber]);
        return $this->db->lastInsertId();
    }

    public function getTransactions($accountId) {
        $stmt = $this->db->prepare("SELECT * FROM savings_transactions WHERE account_id = ? ORDER BY created_at DESC");
        $stmt->execute([$accountId]);
        return $stmt->fetchAll();
    }

    /**
     * Record a savings transaction enforcing unlocked available balance (balance - locked_balance)
     * and posting balanced Double-Entry GL journal entries.
     */
    public function recordTransaction($accountId, $type, $amount, $remarks = '', string $channel = 'Cash', ?int $actorUserId = null, bool $postGl = true) {
        $allowedTypes = ['Deposit', 'Withdrawal', 'Interest', 'Fee'];
        $amount = round((float)$amount, 2);

        if (!in_array($type, $allowedTypes, true) || $amount <= 0) {
            return false;
        }

        $startedTx = false;
        if (!$this->db->inTransaction()) {
            $this->db->beginTransaction();
            $startedTx = true;
        }

        try {
            $stmt = $this->db->prepare("SELECT * FROM savings_accounts WHERE id = ? FOR UPDATE");
            $stmt->execute([$accountId]);
            $account = $stmt->fetch();

            if (!$account) {
                throw new \Exception("Savings account not found.");
            }
            if ($account['status'] !== 'Active') {
                throw new \Exception("Savings account is not Active.");
            }

            $currentBalance = (float)$account['balance'];
            $lockedBalance  = (float)($account['locked_balance'] ?? 0.0);
            $availableBal   = round($currentBalance - $lockedBalance, 2);

            $isCredit = ($type === 'Deposit' || $type === 'Interest');
            if (!$isCredit && $amount > $availableBal) {
                throw new \Exception("Insufficient unlocked balance (Available: {$availableBal}, Locked: {$lockedBalance}).");
            }

            $newBalance = $isCredit
                ? round($currentBalance + $amount, 2)
                : round($currentBalance - $amount, 2);

            $stmt = $this->db->prepare("UPDATE savings_accounts SET balance = ? WHERE id = ?");
            $stmt->execute([$newBalance, $accountId]);

            $stmt = $this->db->prepare(
                "INSERT INTO savings_transactions (account_id, transaction_type, amount, balance_after, remarks)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([$accountId, $type, $amount, $newBalance, $remarks]);

            if ($postGl) {
                if ($type === 'Deposit') {
                    LedgerService::postSavingsDeposit((int)$accountId, $amount, $channel, $actorUserId);
                } elseif ($type === 'Withdrawal' || $type === 'Fee') {
                    LedgerService::postSavingsWithdrawal((int)$accountId, $amount, $channel, $actorUserId);
                } elseif ($type === 'Interest') {
                    LedgerService::postSavingsInterest((int)$accountId, $amount);
                }
            }

            if ($startedTx) {
                $this->db->commit();
            }
            return true;
        } catch (\Exception $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("Savings recordTransaction failed: " . $e->getMessage());
            return false;
        }
    }
}
