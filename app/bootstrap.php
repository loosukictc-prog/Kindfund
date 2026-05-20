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
ini_set('display_errors', $debug ? '1' : '0');

// Log errors to file
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php_errors.log');

// CORS headers for API requests
$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header("Access-Control-Allow-Origin: {$origin}");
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
