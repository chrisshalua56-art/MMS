<?php

namespace App\Models;

use Core\Database;
use PDO;

class User {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function all() {
        return $this->db->query("SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC")->fetchAll();
    }

    public function search(string $term) {
        $like = '%' . $term . '%';
        $stmt = $this->db->prepare(
            "SELECT id, name, email, role, created_at FROM users
             WHERE name LIKE ? OR email LIKE ? OR role LIKE ?
             ORDER BY created_at DESC"
        );
        $stmt->execute([$like, $like, $like]);
        return $stmt->fetchAll();
    }

    public function count() {
        return (int)$this->db->query("SELECT COUNT(*) as c FROM users")->fetch()['c'];
    }

    public function create($data) {
        $sql = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['name'],
            $data['email'],
            password_hash($data['password'], PASSWORD_BCRYPT),
            $data['role']
        ]);
    }

    public function findByEmail($email) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function findById($id) {
        $stmt = $this->db->prepare("SELECT id, name, email, role, created_at FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
