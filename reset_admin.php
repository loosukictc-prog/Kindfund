<?php
require 'vendor/autoload.php';

// Simple .env loader if normal one fails
if (!class_exists('Dotenv\Dotenv')) {
    if (file_exists('.env')) {
        foreach (file('.env') as $line) {
            if (strpos(trim($line), '#') === 0) continue;
            @list($name, $value) = explode('=', $line, 2);
            if ($name) {
                $name = trim($name);
                $value = trim($value, " \t\n\r\0\x0B\"'");
                $_ENV[$name] = $value;
            }
        }
    }
} else {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
    $dotenv->safeLoad();
}

try {
    $dsn = "mysql:host=" . ($_ENV['DB_HOST'] ?? '127.0.0.1') . ";dbname=" . ($_ENV['DB_DATABASE'] ?? 'kindfund_erp');
    $pdo = new PDO($dsn, $_ENV['DB_USERNAME'] ?? 'root', $_ENV['DB_PASSWORD'] ?? '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $hash = password_hash('Admin@2024!', PASSWORD_ARGON2ID);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
    $stmt->execute([$hash, 'admin@kindfund.com']);

    echo "Admin password reset to: Admin@2024!\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
