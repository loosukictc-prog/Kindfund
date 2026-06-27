<?php
require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;
use App\Core\JWT;
use App\Core\Request;
use App\Core\Response;
use App\Controllers\Api\MonthlyReportController;

echo "Testing MonthlyReportController::generateDraft as manager user...\n";

$db = Database::getInstance();
$user = $db->fetchOne('SELECT u.*, r.slug AS role_slug FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ?', ['manager@example.com']);
if (!$user) { echo "Manager user not found.\n"; exit(1); }

$payload = [
    'sub' => $user['id'],
    'email' => $user['email'],
    'name' => $user['name'],
    'role' => $user['role_slug'],
    'company' => $user['company_id'],
    'branch' => $user['branch_id'],
];

$token = JWT::generate($payload);

// Set auth header and POST data
$_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
$_SERVER['CONTENT_TYPE'] = 'application/json';
$_POST['period'] = date('Y-m');

$request = new Request();
$response = new Response();

$controller = new MonthlyReportController();

// This will echo JSON and exit via Response::json
$controller->generateDraft($request, $response);

echo "Should not reach here.\n";
