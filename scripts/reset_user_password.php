<?php
require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;

function usage() {
    echo "Usage: php reset_user_password.php --email=user@example.com --password=NewPass123\n";
    exit(1);
}

$opts = getopt('', ['email:', 'password:']);
if (empty($opts['email']) || empty($opts['password'])) usage();

$email = trim($opts['email']);
$password = $opts['password'];

try {
    $db = Database::getInstance();

    $user = $db->fetchOne('SELECT id, email FROM users WHERE email = ?', [$email]);
    if (!$user) {
        echo "User not found: {$email}\n";
        exit(2);
    }

    $hash = password_hash($password, PASSWORD_ARGON2ID);
    $db->update('users', ['password' => $hash, 'must_change_password' => 1], ['id' => $user['id']]);

    echo "Password reset for {$email} (user id={$user['id']}). must_change_password set to 1.\n";
    exit(0);
} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
