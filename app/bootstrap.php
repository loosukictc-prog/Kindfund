<?php
/**
 * Kindfund ERP — Application Bootstrap
 */

use App\Core\Router;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Core\Session;

// Error reporting (controlled by APP_DEBUG)
$debug = filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN);
error_reporting($debug ? E_ALL : E_ERROR | E_PARSE);
ini_set('display_errors', '0'); // Never display errors to browser
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php_errors.log');

// Global exception handler — never expose stack traces to the client
set_exception_handler(function (\Throwable $e) use ($debug) {
    error_log('[EXCEPTION] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $debug ? $e->getMessage() : 'An unexpected error occurred. Please try again.',
    ]);
    exit;
});

set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline) use ($debug) {
    if (!(error_reporting() & $errno)) return false;
    error_log("[ERROR {$errno}] {$errstr} in {$errfile}:{$errline}");
    return true; // suppress PHP default output
});

// CORS — only allow the configured APP_URL origin
$allowedOrigin = rtrim($_ENV['APP_URL'] ?? '', '/');
$requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($requestOrigin && $requestOrigin === $allowedOrigin) {
    header("Access-Control-Allow-Origin: {$requestOrigin}");
} elseif ($requestOrigin) {
    // Origin mismatch — still set header to block credentials silently
    header("Access-Control-Allow-Origin: {$allowedOrigin}");
} else {
    header("Access-Control-Allow-Origin: {$allowedOrigin}");
}
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-Token');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Max-Age: 86400');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Initialize session
Session::start();

// Initialize database (lazy connection)
try {
    Database::getInstance();
} catch (\RuntimeException $e) {
    // DB not available — still serve web pages (login etc.)
    error_log($e->getMessage());
}

// Load routes
$router = new Router();
require_once BASE_PATH . '/routes/web.php';
require_once BASE_PATH . '/routes/api.php';

// Dispatch request
$request  = new Request();
$response = new Response();
$router->dispatch($request, $response);
