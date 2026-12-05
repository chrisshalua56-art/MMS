<?php

namespace App\Models;

use Core\Database;

class Audit {
    public static function log($action, $details = '') {
        $db = Database::getInstance();
        $userId = $_SESSION['user_id'] ?? null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        $sql = "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        return $stmt->execute([$userId, $action, $details, $ip]);
    }

    public static function all() {
        $db = Database::getInstance();
        $sql = "SELECT a.*, u.name as user_name 
                FROM audit_logs a 
                LEFT JOIN users u ON a.user_id = u.id 
                ORDER BY a.created_at DESC 
                LIMIT 200";
        return $db->query($sql)->fetchAll();
    }
}
