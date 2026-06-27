<?php
// Create a test admin user and attempt API login for smoke tests
require_once __DIR__ . '/../vendor/autoload.php';

// Load .env similar to public/index.php
if (class_exists('Dotenv\Dotenv')) {
    $dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
    $dotenv->safeLoad();
} else {
    if (file_exists(dirname(__DIR__) . '/.env')) {
        $lines = file(dirname(__DIR__) . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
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

use App\Core\Database;

try {
    $db = Database::getInstance();
} catch (\Throwable $e) {
    echo "DB connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

$email = 'smoke-admin@example.test';
$password = 'Admin@123';
$companyId = 1;

// Ensure super_admin role exists
$role = $db->fetchOne('SELECT id FROM roles WHERE slug = ?', ['super_admin']);
if (!$role) {
    $db->insert('roles', ['name'=>'Super Admin','slug'=>'super_admin','description'=>'System super admin','is_system'=>1]);
    $role = $db->fetchOne('SELECT id FROM roles WHERE slug = ?', ['super_admin']);
}
$roleId = $role['id'] ?? null;

// Upsert user by email
$existing = $db->fetchOne('SELECT id FROM users WHERE email = ?', [$email]);
$hashed = password_hash($password, PASSWORD_ARGON2ID);
if ($existing) {
    $db->update('users', ['password' => $hashed, 'is_active' => 1, 'role_id' => $roleId], ['id' => $existing['id']]);
    echo "Updated existing user: {$email}\n";
} else {
    $userData = [
        'company_id' => $companyId,
        'branch_id' => null,
        'role_id' => $roleId,
        'name' => 'Smoke Admin',
        'email' => $email,
        'password' => $hashed,
        'is_active' => 1,
        'employee_id' => null,
        'email_verified_at' => date('Y-m-d H:i:s'),
        'must_change_password' => 0,
    ];
    $id = $db->insert('users', $userData);
    echo "Created user id {$id} with email {$email}\n";
}

// Attempt API login
$loginUrl = 'http://127.0.0.1:8000/api/v1/auth/login';
$payload = json_encode(['email' => $email, 'password' => $password]);
$opts = [
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => $payload,
        'ignore_errors' => true,
        'timeout' => 5,
    ]
];
$context = stream_context_create($opts);
$result = @file_get_contents($loginUrl, false, $context);
$http_response_header = $http_response_header ?? [];
$statusLine = $http_response_header[0] ?? 'No response';

echo "Login attempt response: {$statusLine}\n";
echo "Body: \n" . ($result ?: 'no body') . "\n";

?>