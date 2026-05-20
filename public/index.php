<?php
/**
 * Kindfund ERP — Main Entry Point
 * All requests routed through public/index.php
 */

define('BASE_PATH', dirname(__DIR__));
define('APP_START', microtime(true));

// Autoloader
require_once BASE_PATH . '/vendor/autoload.php';

// Load environment
if (class_exists('Dotenv\Dotenv')) {
    $dotenv = Dotenv\Dotenv::createImmutable(BASE_PATH);
    $dotenv->safeLoad();
} else {
    // Fallback simple .env loader if composer dependencies are missing
    if (file_exists(BASE_PATH . '/.env')) {
        $lines = file(BASE_PATH . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) continue;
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

// Bootstrap application
require_once BASE_PATH . '/app/bootstrap.php';
