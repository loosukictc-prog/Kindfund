<?php
require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;
use App\Core\JWT;
use App\Core\Request;
use App\Core\Response;
use App\Controllers\Api\MonthlyReportController;

echo "Running director approve test...\n";
$db = Database::getInstance();
$user = $db->fetchOne('SELECT u.*, r.slug AS role_slug FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ?', ['director@example.com']);
if (!$user) { echo "Director user not found. Run create_director_and_finance_users.php first.\n"; exit(1); }

$payload = ['sub'=>$user['id'],'email'=>$user['email'],'name'=>$user['name'],'role'=>$user['role_slug'],'company'=>$user['company_id'],'branch'=>$user['branch_id']];
$token = JWT::generate($payload);
$_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
$_SERVER['CONTENT_TYPE'] = 'application/json';

// pick latest report from index
$idx = __DIR__ . '/../storage/exports/monthly_reports/index.json';
if (!file_exists($idx)) { echo "No reports index found. Generate a draft first.\n"; exit(1); }
$all = json_decode(file_get_contents($idx), true) ?: [];
$report = $all[0] ?? null;
if (!$report) { echo "No report found in index.\n"; exit(1); }
$id = $report['id'];

// prepare request body
// simulate POST body by setting php://input via stream wrapper not trivial; use $_POST fallback and Request::input
$_POST['action'] = 'approve';
$_POST['notes'] = 'Approved by director via CLI test';

$req = new Request(); $res = new Response(); $ctrl = new MonthlyReportController();
$ctrl->directorAction($req, $res);
