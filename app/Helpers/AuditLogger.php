<?php
namespace App\Helpers;

use App\Core\Database;
use App\Core\Session;
use App\Core\JWT;

class AuditLogger {
    public static function log(
        string $action,
        string $module = '',
        string $recordType = '',
        mixed $recordId = null,
        mixed $oldValues = null,
        mixed $newValues = null,
        string $description = ''
    ): void {
        try {
            $db = Database::getInstance();
            $userId = null;

            // Try from session or JWT
            $token = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
            if (preg_match('/Bearer\s+(.+)/', $token, $m)) {
                $payload = JWT::payload($m[1]);
                $userId  = $payload['sub'] ?? null;
            }
            if (!$userId) $userId = Session::get('user_id');

            $db->insert('audit_logs', [
                'user_id'     => $userId,
                'ip_address'  => self::getIp(),
                'user_agent'  => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 300),
                'action'      => $action,
                'module'      => $module,
                'record_type' => $recordType,
                'record_id'   => (string)$recordId,
                'old_values'  => $oldValues ? json_encode($oldValues) : null,
                'new_values'  => $newValues ? json_encode($newValues) : null,
                'description' => $description,
            ]);
        } catch (\Throwable $e) {
            error_log("AuditLogger error: " . $e->getMessage());
        }
    }

    private static function getIp(): string {
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $k) {
            if (!empty($_SERVER[$k])) {
                $ip = trim(explode(',', $_SERVER[$k])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
            }
        }
        return '0.0.0.0';
    }
}
