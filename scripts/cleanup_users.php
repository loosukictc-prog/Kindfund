<?php
require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;

function usage() {
    echo "Usage: php cleanup_users.php [--list] [--older-than=30] [--delete]\n";
    echo "  --list           List matching inactive users (default)\n";
    echo "  --older-than=N   Only include users created more than N days ago\n";
    echo "  --delete         Permanently delete the matching users (irreversible)\n";
    exit(1);
}

$opts = getopt('', ['list', 'older-than::', 'delete']);
$olderThan = isset($opts['older-than']) ? (int)$opts['older-than'] : null;
$doDelete  = isset($opts['delete']);

try {
    $db = Database::getInstance();

    $sql = "SELECT u.id, u.name, u.email, u.is_active, u.created_at, r.slug AS role_slug
            FROM users u
            LEFT JOIN roles r ON r.id = u.role_id
            WHERE u.is_active = 0";
    $params = [];
    if ($olderThan) {
        $sql .= " AND u.created_at < ?";
        $params[] = date('Y-m-d H:i:s', strtotime("-{$olderThan} days"));
    }
    $sql .= " ORDER BY u.created_at ASC";

    $rows = $db->fetchAll($sql, $params);

    echo json_encode(['status' => 'ok', 'count' => count($rows), 'rows' => $rows], JSON_PRETTY_PRINT) . "\n";

    if ($doDelete && count($rows) > 0) {
        $ids = array_column($rows, 'id');
        // Delete users only
        $in = implode(',', array_fill(0, count($ids), '?'));
        $db->query("DELETE FROM users WHERE id IN ($in)", $ids);
        echo "Deleted " . count($ids) . " user(s).\n";
    } elseif ($doDelete) {
        echo "No users matched; nothing deleted.\n";
    }

    exit(0);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]) . "\n";
    exit(1);
}
