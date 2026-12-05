<?php

namespace App\Models;

use Core\Database;
use PDO;

class Client {
    private $db;
    private static ?array $tableColumns = null;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    private function getTableColumns(): array {
        if (self::$tableColumns === null) {
            $cols = $this->db->query("SHOW COLUMNS FROM clients")->fetchAll(PDO::FETCH_COLUMN);
            self::$tableColumns = $cols ?: [];
        }
        return self::$tableColumns;
    }

    public function all() {
        $stmt = $this->db->query("SELECT * FROM clients ORDER BY created_at DESC");
        return $stmt->fetchAll();
    }

    /**
     * Schema-resilient insert: only binds columns that exist in the `clients` table,
     * preventing fatal Unknown Column crashes during schema transitions while supporting all extended fields.
     */
    public function create($data) {
        $defaults = [
            'first_name'          => '',
            'middle_name'         => null,
            'last_name'           => '',
            'id_number'           => '',
            'nida_number'         => null,
            'tin_number'          => null,
            'phone'               => null,
            'email'               => null,
            'address'             => null,
            'date_of_birth'       => null,
            'gender'              => null,
            'occupation'          => null,
            'employer'            => null,
            'monthly_income'      => null,
            'kyc_status'          => 'Pending',
            'risk_rating'         => 'Medium',
            'status'              => 'Active',
            'business_name'       => null,
            'business_type'       => null,
            'business_location'   => null,
            'id_document_path'    => null,
            'business_photo_path' => null,
            'car_plate_number'    => null,
            'car_model'           => null,
            'car_chassis_number'  => null,
            'car_card_path'       => null,
        ];

        $merged = array_merge($defaults, $data);
        $existingCols = $this->getTableColumns();

        $insertCols = [];
        $placeholders = [];
        $params = [];

        foreach ($merged as $col => $val) {
            if (in_array($col, $existingCols, true)) {
                $insertCols[] = "`{$col}`";
                $placeholders[] = ":{$col}";
                $params[$col] = ($val === '') ? null : $val;
            }
        }

        $sql = "INSERT INTO clients (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $this->db->prepare($sql);
        if ($stmt->execute($params)) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    public function update($id, $data) {
        $sql = "UPDATE clients SET
                first_name = :first_name,
                last_name = :last_name,
                phone = :phone,
                email = :email,
                address = :address,
                date_of_birth = :date_of_birth,
                gender = :gender,
                occupation = :occupation,
                employer = :employer,
                monthly_income = :monthly_income,
                kyc_status = :kyc_status,
                risk_rating = :risk_rating,
                status = :status
                WHERE id = :id";
        $data['id'] = $id;
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function updateKycStatus($clientId, $kycStatus, $riskRating = null, $status = null) {
        $allowedKyc    = ['Pending', 'Verified', 'Rejected'];
        $allowedRisk   = ['Low', 'Medium', 'High'];
        $allowedStatus = ['Active', 'Inactive', 'Blacklisted'];

        if (!in_array($kycStatus, $allowedKyc, true)) {
            return false;
        }

        $sets = ['kyc_status = ?'];
        $params = [$kycStatus];

        if ($riskRating !== null && in_array($riskRating, $allowedRisk, true)) {
            $sets[] = 'risk_rating = ?';
            $params[] = $riskRating;
        }
        if ($status !== null && in_array($status, $allowedStatus, true)) {
            $sets[] = 'status = ?';
            $params[] = $status;
        }

        $params[] = $clientId;
        $stmt = $this->db->prepare("UPDATE clients SET " . implode(', ', $sets) . " WHERE id = ?");
        return $stmt->execute($params);
    }

    public function updateCreditScore($clientId, $score) {
        $stmt = $this->db->prepare("UPDATE clients SET credit_score = ? WHERE id = ?");
        return $stmt->execute([(int)$score, $clientId]);
    }

    public function findByIdNumber($idNumber) {
        $stmt = $this->db->prepare("SELECT * FROM clients WHERE id_number = ?");
        $stmt->execute([$idNumber]);
        return $stmt->fetch();
    }

    public function findByEmail($email) {
        $stmt = $this->db->prepare("SELECT * FROM clients WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function getClientLoans($clientId) {
        $stmt = $this->db->prepare("SELECT * FROM loans WHERE client_id = ? ORDER BY created_at DESC");
        $stmt->execute([$clientId]);
        return $stmt->fetchAll();
    }

    public function getClientSavings($clientId) {
        $stmt = $this->db->prepare("SELECT * FROM savings_accounts WHERE client_id = ?");
        $stmt->execute([$clientId]);
        return $stmt->fetch();
    }

    public function getClientInvestments($clientId) {
        $stmt = $this->db->prepare("SELECT ci.*, ip.product_name FROM client_investments ci JOIN investment_products ip ON ci.product_id = ip.id WHERE ci.client_id = ? ORDER BY ci.created_at DESC");
        $stmt->execute([$clientId]);
        return $stmt->fetchAll();
    }

    public function addDocument($clientId, $documentType, $documentName, $filePath, $uploadedBy) {
        $sql = "INSERT INTO client_documents (client_id, document_type, document_name, file_path, uploaded_by)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$clientId, $documentType, $documentName, $filePath, $uploadedBy]);
    }

    public function getDocuments($clientId) {
        $stmt = $this->db->prepare("SELECT cd.*, u.name as uploaded_by_name FROM client_documents cd LEFT JOIN users u ON cd.uploaded_by = u.id WHERE cd.client_id = ? ORDER BY cd.uploaded_at DESC");
        $stmt->execute([$clientId]);
        return $stmt->fetchAll();
    }

    public function getClientSummary($clientId) {
        $client = $this->find($clientId);
        if (!$client) return null;

        $stmt = $this->db->prepare("SELECT COUNT(*) as loan_count, COALESCE(SUM(amount), 0) as total_borrowed FROM loans WHERE client_id = ? AND status IN ('Disbursed', 'Paid', 'Defaulted')");
        $stmt->execute([$clientId]);
        $loanStats = $stmt->fetch();

        $stmt = $this->db->prepare("SELECT balance FROM savings_accounts WHERE client_id = ?");
        $stmt->execute([$clientId]);
        $savingsRow = $stmt->fetch();
        $savingsBalance = $savingsRow ? $savingsRow['balance'] : 0;

        $stmt = $this->db->prepare("SELECT COALESCE(SUM(current_value), 0) as total_investments FROM client_investments WHERE client_id = ? AND status = 'Active'");
        $stmt->execute([$clientId]);
        $investmentValue = $stmt->fetch()['total_investments'] ?? 0;

        return [
            'client'           => $client,
            'loan_count'       => $loanStats['loan_count'] ?? 0,
            'total_borrowed'   => $loanStats['total_borrowed'] ?? 0,
            'savings_balance'  => $savingsBalance,
            'investment_value' => $investmentValue,
        ];
    }

    public function find($id) {
        $stmt = $this->db->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function count() {
        return (int)$this->db->query("SELECT COUNT(*) as count FROM clients")->fetch()['count'];
    }

    public function countNewThisMonth() {
        return (int)$this->db->query(
            "SELECT COUNT(*) as count FROM clients
             WHERE MONTH(created_at) = MONTH(CURDATE())
               AND YEAR(created_at)  = YEAR(CURDATE())"
        )->fetch()['count'];
    }

    public function countPendingApproval() {
        return (int)$this->db->query(
            "SELECT COUNT(*) as count FROM clients WHERE kyc_status = 'Pending'"
        )->fetch()['count'];
    }

    public function getRecent($limit = 5) {
        $stmt = $this->db->prepare(
            "SELECT * FROM clients ORDER BY created_at DESC LIMIT ?"
        );
        $stmt->execute([(int)$limit]);
        return $stmt->fetchAll();
    }
}
