<?php
namespace App\Services;

use App\Core\Database;

/**
 * Notification Service — creates in-app notifications
 */
class NotificationService {
    private Database $db;

    public function __construct() { $this->db = Database::getInstance(); }

    public function send(int $userId, string $type, string $title, string $message, array $data = []): int {
        return $this->db->insert('notifications', [
            'user_id' => $userId,
            'type'    => $type,
            'title'   => $title,
            'message' => $message,
            'data'    => $data ? json_encode($data) : null,
        ]);
    }

    public function notifyHR(int $companyId, string $type, string $title, string $message, array $data = []): void {
        $hrUsers = $this->db->fetchAll(
            "SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.company_id = ? AND r.slug IN ('super_admin','hr_admin','hr_manager') AND u.is_active = 1",
            [$companyId]
        );
        foreach ($hrUsers as $u) $this->send($u['id'], $type, $title, $message, $data);
    }

    public function notifyUser(int $userId, string $type, string $title, string $message): void {
        $this->send($userId, $type, $title, $message);
    }

    public function getUnread(int $userId, int $limit = 20): array {
        return $this->db->fetchAll(
            "SELECT * FROM notifications WHERE user_id = ? AND read_at IS NULL ORDER BY created_at DESC LIMIT ?",
            [$userId, $limit]
        );
    }

    public function getAll(int $userId, int $limit = 50): array {
        return $this->db->fetchAll(
            "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?",
            [$userId, $limit]
        );
    }

    public function markRead(int $notificationId, int $userId): void {
        $this->db->update('notifications', ['read_at' => date('Y-m-d H:i:s')], ['id' => $notificationId, 'user_id' => $userId]);
    }

    public function markAllRead(int $userId): void {
        $this->db->query("UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL", [$userId]);
    }

    public function countUnread(int $userId): int {
        return (int)$this->db->fetchColumn("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL", [$userId]);
    }
}
