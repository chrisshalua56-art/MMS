<?php

namespace App\Models;

use Core\Database;

class Notification {
    
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Create a new notification
     */
    public function create($userId, $type, $title, $message, $link = null) {
        $stmt = $this->db->prepare(
            "INSERT INTO notifications (user_id, type, title, message, link) 
             VALUES (?, ?, ?, ?, ?)"
        );
        return $stmt->execute([$userId, $type, $title, $message, $link]);
    }
    
    /**
     * Get all notifications for a user
     */
    public function getByUser($userId) {
        $stmt = $this->db->prepare(
            "SELECT * FROM notifications 
             WHERE user_id = ? OR user_id IS NULL 
             ORDER BY created_at DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get unread count for a user
     */
    public function getUnreadCount($userId) {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) as count FROM notifications 
             WHERE is_read = 0 AND (user_id = ? OR user_id IS NULL)"
        );
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        return (int)($result['count'] ?? 0);
    }
    
    /**
     * Mark notification as read
     */
    public function markAsRead($id) {
        $stmt = $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead($userId) {
        $stmt = $this->db->prepare(
            "UPDATE notifications SET is_read = 1 WHERE user_id = ? OR user_id IS NULL"
        );
        return $stmt->execute([$userId]);
    }
    
    /**
     * Delete old read notifications (older than 30 days)
     */
    public function cleanupOld() {
        $stmt = $this->db->prepare(
            "DELETE FROM notifications 
             WHERE is_read = 1 
             AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)"
        );
        return $stmt->execute();
    }
    
    /**
     * Helper: Create loan-related notifications
     */
    public static function notifyLoanAction($userId, $action, $loanNumber, $amount) {
        $notif = new self();
        
        $messages = [
            'requested' => [
                'type' => 'info',
                'title' => 'New Loan Application',
                'message' => "Loan #{$loanNumber} for TZS " . number_format($amount) . " has been submitted for review.",
                'link' => 'loans/view?id='
            ],
            'approved' => [
                'type' => 'success',
                'title' => 'Loan Approved',
                'message' => "Loan #{$loanNumber} for TZS " . number_format($amount) . " has been approved.",
                'link' => 'loans/view?id='
            ],
            'disbursed' => [
                'type' => 'success',
                'title' => 'Loan Disbursed',
                'message' => "Loan #{$loanNumber} for TZS " . number_format($amount) . " has been disbursed.",
                'link' => 'loans/view?id='
            ],
            'rejected' => [
                'type' => 'danger',
                'title' => 'Loan Rejected',
                'message' => "Loan #{$loanNumber} for TZS " . number_format($amount) . " has been rejected.",
                'link' => 'loans/view?id='
            ],
            'overdue' => [
                'type' => 'warning',
                'title' => 'Loan Payment Overdue',
                'message' => "Loan #{$loanNumber} has an overdue payment of TZS " . number_format($amount) . ".",
                'link' => 'loans/view?id='
            ]
        ];
        
        if (isset($messages[$action])) {
            $msg = $messages[$action];
            $notif->create($userId, $msg['type'], $msg['title'], $msg['message'], $msg['link']);
        }
    }
}
