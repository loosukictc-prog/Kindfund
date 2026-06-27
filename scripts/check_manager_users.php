<?php
require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;

try {
    $db = Database::getInstance();

    $rows = $db->fetchAll(
        "SELECT u.id, u.name, u.email, u.is_active, u.must_change_password, u.created_at, r.slug AS role_slug
         FROM users u
         JOIN roles r ON r.id = u.role_id
         WHERE r.slug = 'home_manager'
         ORDER BY u.created_at DESC
         LIMIT 50"
    );

    echo json_encode(['status' => 'ok', 'count' => count($rows), 'rows' => $rows], JSON_PRETTY_PRINT);
    exit(0);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    exit(1);
}
