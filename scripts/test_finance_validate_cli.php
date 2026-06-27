<?php
require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;
use App\Core\JWT;
use App\Core\Request;
use App\Core\Response;
use App\Controllers\Api\MonthlyReportController;

echo "Running finance validate test...\n";
$db = Database::getInstance();
$user = $db->fetchOne('SELECT u.*, r.slug AS role_slug FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ?', ['finance@example.com']);
if (!$user) { echo "Finance user not found. Run create_director_and_finance_users.php first.\n"; exit(1); }

$payload = ['sub'=>$user['id'],'email'=>$user['email'],'name'=>$user['name'],'role'=>$user['role_slug'],'company'=>$user['company_id'],'branch'=>$user['branch_id']];
$token = JWT::generate($payload);
$_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
$_SERVER['CONTENT_TYPE'] = 'application/json';

$idx = __DIR__ . '/../storage/exports/monthly_reports/index.json';
if (!file_exists($idx)) { echo "No reports index found. Generate a draft first.\n"; exit(1); }
$all = json_decode(file_get_contents($idx), true) ?: [];
$report = $all[0] ?? null;
if (!$report) { echo "No report found in index.\n"; exit(1); }
$id = $report['id'];

$_POST = []; // no body needed for financeValidate

$req = new Request(); $res = new Response(); $ctrl = new MonthlyReportController();
$ctrl->financeValidate($req, $res);
