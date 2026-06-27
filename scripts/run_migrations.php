<?php
// Simple migration runner for Kindfund — runs SQL files against configured DB
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/vendor/autoload.php';

// Load .env if available (same logic as public/index.php)
if (class_exists('Dotenv\Dotenv')) {
    $dotenv = Dotenv\Dotenv::createImmutable(BASE_PATH);
    $dotenv->safeLoad();
} else {
    if (file_exists(BASE_PATH . '/.env')) {
        $lines = file(BASE_PATH . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) continue;
            if (strpos($line, '=') === false) continue;
            list($name, $value) = explode('=', $line, 2);
            $name  = trim($name);
            $value = trim($value, " \t\n\r\0\x0B\"'");
            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                putenv("{$name}={$value}");
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

echo "Starting migration runner...\n";

try {
    $db = App\Core\Database::getInstance()->getPDO();
} catch (Throwable $e) {
    echo "Database connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

$sqlFile = BASE_PATH . '/database/migrations/2026_06_04_create_home_related_tables.sql';
if (!file_exists($sqlFile)) {
    echo "Migration file not found: {$sqlFile}\n";
    exit(1);
}

$sql = file_get_contents($sqlFile);
// Split statements by semicolon followed by newline (basic)
$parts = preg_split('/;\s*\n/', $sql);
$count = 0;
foreach ($parts as $part) {
    $stmt = trim($part);
    if ($stmt === '') continue;
    try {
        $db->exec($stmt);
        $count++;
        echo "Executed statement OK\n";
    } catch (Throwable $e) {
        echo "Error executing statement: " . $e->getMessage() . "\n";
        echo "Statement: " . substr($stmt, 0, 200) . "...\n";
    }
}

echo "Migration runner finished. Statements executed: {$count}\n";
