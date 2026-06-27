<?php
require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;

function usage() {
    echo "Usage: php reset_default_credentials.php --user=admin|director|home_manager [--password=NewPass123] [--require-change=0|1]\n";
    echo "  --user: admin | director | home_manager\n";
    echo "  --password: Optional. Defaults: Admin@2024!, Director@2024!, HomeManager@2024!\n";
    echo "  --require-change: Optional. 1 to require change on next login, 0 to clear it. Default is 1.\n";
    exit(1);
}

$opts = getopt('', ['user:', 'password::', 'require-change::']);
if (empty($opts['user'])) {
    usage();
}

$userMap = [
    'admin' => ['email' => 'admin@kindfund.com', 'password' => 'Admin@2024!', 'role' => 'super_admin'],
    'director' => ['email' => 'director@kindfund.com', 'password' => 'Director@2024!', 'role' => 'director'],
    'home_manager' => ['email' => 'homemanager@kindfund.com', 'password' => 'HomeManager@2024!', 'role' => 'home_manager'],
];

$userKey = strtolower($opts['user']);
if (!isset($userMap[$userKey])) {
    echo "Unknown user key: {$opts['user']}\n";
    usage();
}

$target = $userMap[$userKey];
$password = $opts['password'] ?? $target['password'];
$requireChange = array_key_exists('require-change', $opts) ? (int)$opts['require-change'] : 1;

try {
    $db = Database::getInstance();
    $user = $db->fetchOne('SELECT id, email, role_id FROM users WHERE email = ?', [$target['email']]);
    if (!$user) {
        echo "User not found: {$target['email']}\n";
        exit(2);
    }

    $hash = password_hash($password, PASSWORD_ARGON2ID);
    $db->update('users', [
        'password' => $hash,
        'must_change_password' => $requireChange ? 1 : 0,
        'is_active' => 1,
    ], ['id' => $user['id']]);

    echo "Reset credentials for {$target['email']} (id={$user['id']}).\n";
    echo "  Password: {$password}\n";
    echo "  must_change_password: " . ($requireChange ? '1' : '0') . "\n";
    exit(0);
} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
