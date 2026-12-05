<?php

namespace App\Controllers;

use Core\Auth;
use Core\Database;

class NotificationController {

    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function index() {
        Auth::requireLogin();

        $userId = $_SESSION['user_id'] ?? null;
        $role = Auth::getRole();

        if ($role === 'Admin') {
            $stmt = $this->db->query(
                "SELECT n.*, u.name as user_name
                 FROM notifications n
                 LEFT JOIN users u ON n.user_id = u.id
                 ORDER BY n.created_at DESC"
            );
            $notifications = $stmt->fetchAll();
        } else {
            $stmt = $this->db->prepare(
                "SELECT * FROM notifications
                 WHERE user_id = ? OR user_id IS NULL
                 ORDER BY created_at DESC"
            );
            $stmt->execute([$userId]);
            $notifications = $stmt->fetchAll();
        }

        $pageTitle = "Notifications";
        require __DIR__ . '/../../views/notifications/index.php';
    }

    public function markAsRead() {
        Auth::requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('notifications'));
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            header('Location: ' . url('notifications'));
            exit;
        }

        $userId = $_SESSION['user_id'] ?? null;
        $role = Auth::getRole();

        // Only allow marking user's own notification (or any notification if Admin)
        if ($role === 'Admin') {
            $stmt = $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
            $stmt->execute([$id]);
        } else {
            $stmt = $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $userId]);
        }

        $stmt = $this->db->prepare("SELECT link FROM notifications WHERE id = ?");
        $stmt->execute([$id]);
        $notif = $stmt->fetch();

        if ($notif && !empty($notif['link'])) {
            header('Location: ' . url($notif['link']));
        } else {
            header('Location: ' . url('notifications'));
        }
        exit;
    }

    public function markAllAsRead() {
        Auth::requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('notifications'));
            exit;
        }

        $userId = $_SESSION['user_id'] ?? null;

        // Only mark the current user's own notifications (never clear global broadcast notifications for everyone)
        $stmt = $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$userId]);

        $_SESSION['success_msg'] = 'All notifications marked as read';
        header('Location: ' . url('notifications'));
        exit;
    }

    public function getUnreadCount() {
        Auth::requireLogin();

        $userId = $_SESSION['user_id'] ?? null;

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) as count FROM notifications
             WHERE is_read = 0 AND (user_id = ? OR user_id IS NULL)"
        );
        $stmt->execute([$userId]);
        $result = $stmt->fetch();

        return (int)($result['count'] ?? 0);
    }

    public static function create($userId, $type, $title, $message, $link = null) {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "INSERT INTO notifications (user_id, type, title, message, link)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$userId, $type, $title, $message, $link]);
    }
}
