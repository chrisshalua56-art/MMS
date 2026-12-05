<?php

namespace App\Models;

use Core\Database;
use PDO;

class LoanNote {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new loan note.
     *
     * @param array $data
     * @return bool
     */
    public function create($data) {
        $sql = "INSERT INTO loan_notes (loan_id, user_id, note_type, note) 
                VALUES (:loan_id, :user_id, :note_type, :note)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':loan_id' => $data['loan_id'],
            ':user_id' => $data['user_id'],
            ':note_type' => $data['note_type'],
            ':note' => $data['note']
        ]);
    }

    /**
     * Get all notes for a specific loan.
     *
     * @param int $loanId
     * @return array
     */
    public function getByLoanId($loanId) {
        $sql = "SELECT ln.*, u.name as author_name, u.role as author_role 
                FROM loan_notes ln 
                LEFT JOIN users u ON ln.user_id = u.id 
                WHERE ln.loan_id = ? 
                ORDER BY ln.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$loanId]);
        return $stmt->fetchAll();
    }
}
