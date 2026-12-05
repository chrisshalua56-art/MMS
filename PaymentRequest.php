<?php

namespace App\Models;

use Core\Database;

class PaymentRequest {
    private $db;
    private static ?bool $tableExists = null;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function isReady(): bool {
        if (self::$tableExists !== null) {
            return self::$tableExists;
        }
        try {
            $stmt = $this->db->query("SHOW TABLES LIKE 'pending_payment_requests'");
            self::$tableExists = (bool)$stmt->fetch();
        } catch (\Throwable $e) {
            self::$tableExists = false;
        }
        return self::$tableExists;
    }

    public function create(array $data): int|false {
        if (!$this->isReady()) {
            return false;
        }
        $stmt = $this->db->prepare(
            "INSERT INTO pending_payment_requests
             (client_id, request_type, loan_id, repayment_id, savings_account_id, amount, payment_method, transaction_reference, phone, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')"
        );
        $ok = $stmt->execute([
            (int)$data['client_id'],
            $data['request_type'],
            $data['loan_id'] ?? null,
            $data['repayment_id'] ?? null,
            $data['savings_account_id'] ?? null,
            round((float)$data['amount'], 2),
            $data['payment_method'],
            $data['transaction_reference'] ?? null,
            $data['phone'] ?? null,
        ]);
        return $ok ? (int)$this->db->lastInsertId() : false;
    }

    public function find(int $id) {
        if (!$this->isReady()) return false;
        $stmt = $this->db->prepare("SELECT * FROM pending_payment_requests WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getPending(): array {
        if (!$this->isReady()) return [];
        $sql = "SELECT ppr.*, c.first_name, c.last_name, c.phone as client_phone,
                       l.loan_number, sa.account_number
                FROM pending_payment_requests ppr
                JOIN clients c ON ppr.client_id = c.id
                LEFT JOIN loans l ON ppr.loan_id = l.id
                LEFT JOIN savings_accounts sa ON ppr.savings_account_id = sa.id
                WHERE ppr.status = 'Pending'
                ORDER BY ppr.created_at ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function getRecent(int $limit = 20): array {
        if (!$this->isReady()) return [];
        $stmt = $this->db->prepare(
            "SELECT ppr.*, c.first_name, c.last_name, u.name as reviewer_name,
                    l.loan_number, sa.account_number
             FROM pending_payment_requests ppr
             JOIN clients c ON ppr.client_id = c.id
             LEFT JOIN users u ON ppr.reviewed_by = u.id
             LEFT JOIN loans l ON ppr.loan_id = l.id
             LEFT JOIN savings_accounts sa ON ppr.savings_account_id = sa.id
             ORDER BY ppr.created_at DESC LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function markReviewed(int $id, string $status, ?int $reviewerId, string $notes = ''): bool {
        if (!$this->isReady()) return false;
        $stmt = $this->db->prepare(
            "UPDATE pending_payment_requests
             SET status = ?, reviewed_by = ?, review_notes = ?, reviewed_at = NOW()
             WHERE id = ? AND status = 'Pending'"
        );
        return $stmt->execute([$status, $reviewerId, $notes ?: null, $id]);
    }
}

