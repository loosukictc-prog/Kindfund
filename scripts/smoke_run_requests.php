<?php
// Perform authenticated smoke tests: create/update/delete financial record
require_once __DIR__ . '/../vendor/autoload.php';

// Load .env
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

$loginUrl = 'http://127.0.0.1:8000/api/v1/auth/login';
$creds = ['email' => 'smoke-admin@example.test', 'password' => 'Admin@123'];
$opts = [
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => json_encode($creds),
        'ignore_errors' => true,
        'timeout' => 5,
    ]
];
$context = stream_context_create($opts);
$res = @file_get_contents($loginUrl, false, $context);
if (!$res) { echo "Login request failed\n"; exit(1); }
$j = json_decode($res, true);
if (!($j['success'] ?? false)) { echo "Login failed: " . ($j['message'] ?? 'no message') . "\n"; exit(1); }
$token = $j['data']['access_token'] ?? null;
if (!$token) { echo "No token returned\n"; exit(1); }

echo "Logged in, token retrieved.\n";

$apiBase = 'http://127.0.0.1:8000/api/v1';
$homeId = 1;

// Create financial record
$payload = ['amount' => 1234.56, 'entry_date' => date('Y-m-d'), 'type' => 'expenditure', 'notes' => 'Smoke test'];
$opts = [
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\nAuthorization: Bearer {$token}\r\n",
        'content' => json_encode($payload),
        'ignore_errors' => true,
        'timeout' => 8,
    ]
];
$context = stream_context_create($opts);
$create = @file_get_contents("{$apiBase}/homes/{$homeId}/financials", false, $context);
$cc = json_decode($create, true);
echo "Create response: " . ($create ?: 'no body') . "\n";
if (!($cc['success'] ?? false)) { echo "Create failed\n"; exit(1); }
$fid = $cc['data']['id'] ?? null;
if (!$fid) { echo "No id returned on create\n"; exit(1); }

// Update financial record
$updPayload = ['notes' => 'Smoke update note', 'amount' => 2000];
$opts = [
    'http' => [
        'method' => 'PUT',
        'header' => "Content-Type: application/json\r\nAuthorization: Bearer {$token}\r\n",
        'content' => json_encode($updPayload),
        'ignore_errors' => true,
        'timeout' => 8,
    ]
];
$context = stream_context_create($opts);
$update = @file_get_contents("{$apiBase}/homes/{$homeId}/financials/{$fid}", false, $context);
echo "Update response: " . ($update ?: 'no body') . "\n";
$uc = json_decode($update, true);

// Delete financial record
$opts = [
    'http' => [
        'method' => 'DELETE',
        'header' => "Authorization: Bearer {$token}\r\n",
        'ignore_errors' => true,
        'timeout' => 8,
    ]
];
$context = stream_context_create($opts);
$delete = @file_get_contents("{$apiBase}/homes/{$homeId}/financials/{$fid}", false, $context);
echo "Delete response: " . ($delete ?: 'no body') . "\n";

echo "Smoke requests completed.\n";

?>