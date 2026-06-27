<?php
require_once __DIR__ . '/../vendor/autoload.php';

// Load .env if Dotenv not present (consistent with other scripts)
if (class_exists('Dotenv\Dotenv')) {
    $dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
    $dotenv->safeLoad();
} else {
    if (file_exists(dirname(__DIR__) . '/.env')) {
        $lines = file(dirname(__DIR__) . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) continue;
            if (strpos($line, '=') === false) continue;
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value, " \t\n\r\0\x0B\"'");
            if (!array_key_exists($name, $_ENV)) $_ENV[$name] = $value;
        }
    }
}

use App\Core\Database;

try {
    $db = Database::getInstance();
} catch (Throwable $e) {
    echo "DB connection failed: " . $e->getMessage() . PHP_EOL;
    exit(1);
}

$pdo = $db->getPDO();
$tables = ['home_financials','home_assets','home_vehicles','home_food_programs'];
$out = [];
foreach ($tables as $t) {
    try {
        $cnt = $db->fetchColumn("SELECT COUNT(*) FROM {$t}");
        $out[$t] = (int)$cnt;
    } catch (Throwable $e) {
        $out[$t] = null;
        $out["{$t}_error"] = $e->getMessage();
    }
}

echo json_encode(['status' => 'ok', 'counts' => $out], JSON_PRETTY_PRINT) . PHP_EOL;
