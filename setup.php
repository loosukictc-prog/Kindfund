<?php
/**
 * Kindfund ERP — Production Setup Script
 * ══════════════════════════════════════
 * CLI ONLY. Never exposed via web.
 *
 * Usage:
 *   php setup.php            — interactive first-time install
 *   php setup.php --reset    — reset admin password only
 *   php setup.php --check    — verify installation health
 *   php setup.php --force    — re-run even if already installed
 */

// ── Must be CLI ───────────────────────────────────────────────────
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script may only be run from the command line.');
}

define('BASE_PATH', __DIR__);
define('LOCK_FILE', BASE_PATH . '/storage/.install.lock');
define('SETUP_VERSION', '1.2.0');

$args  = array_slice($argv, 1);
$reset = in_array('--reset', $args);
$check = in_array('--check', $args);
$force = in_array('--force', $args);

// ── Helpers ───────────────────────────────────────────────────────
function line(string $msg = ''): void { echo $msg . PHP_EOL; }
function ok(string $msg):   void { echo "\033[32m  ✓ \033[0m{$msg}" . PHP_EOL; }
function err(string $msg):  void { echo "\033[31m  ✗ \033[0m{$msg}" . PHP_EOL; }
function warn(string $msg): void { echo "\033[33m  ⚠ \033[0m{$msg}" . PHP_EOL; }
function info(string $msg): void { echo "\033[36m  › \033[0m{$msg}" . PHP_EOL; }
function heading(string $msg): void {
    line();
    echo "\033[1;34m" . $msg . "\033[0m" . PHP_EOL;
    echo str_repeat('─', min(60, strlen($msg))) . PHP_EOL;
}
function ask(string $prompt, string $default = ''): string {
    $hint = $default ? " [{$default}]" : '';
    echo "  {$prompt}{$hint}: ";
    $val = trim(fgets(STDIN));
    return $val !== '' ? $val : $default;
}
function askSecret(string $prompt): string {
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        // Windows: no stty, use plain input with warning
        warn('Password will be visible on Windows — clear screen after setup.');
        echo "  {$prompt}: ";
        return trim(fgets(STDIN));
    }
    echo "  {$prompt}: ";
    system('stty -echo');
    $val = trim(fgets(STDIN));
    system('stty echo');
    echo PHP_EOL;
    return $val;
}
function confirm(string $prompt): bool {
    echo "  {$prompt} [y/N]: ";
    return strtolower(trim(fgets(STDIN))) === 'y';
}
function abort(string $msg, int $code = 1): never {
    err($msg);
    line();
    exit($code);
}

// ── Banner ────────────────────────────────────────────────────────
echo PHP_EOL;
echo "\033[1;37m╔══════════════════════════════════════════════════════╗\033[0m" . PHP_EOL;
echo "\033[1;37m║       KINDFUND ERP — Production Setup v" . SETUP_VERSION . "       ║\033[0m" . PHP_EOL;
echo "\033[1;37m╚══════════════════════════════════════════════════════╝\033[0m" . PHP_EOL;
echo PHP_EOL;

// ── Load .env ─────────────────────────────────────────────────────
heading('Step 1 — Loading environment');

$envFile = BASE_PATH . '/.env';
if (!file_exists($envFile)) {
    abort(".env file not found at: {$envFile}\n  Copy .env.example to .env and fill in your credentials first.");
}

if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
    $dotenv = Dotenv\Dotenv::createImmutable(BASE_PATH);
    $dotenv->safeLoad();
} else {
    abort("Composer dependencies not installed.\n  Run: composer install --no-dev --optimize-autoloader");
}

$dbHost = $_ENV['DB_HOST']     ?? '127.0.0.1';
$dbPort = $_ENV['DB_PORT']     ?? '3306';
$dbName = $_ENV['DB_DATABASE'] ?? '';
$dbUser = $_ENV['DB_USERNAME'] ?? '';
$dbPass = $_ENV['DB_PASSWORD'] ?? '';
$appUrl = rtrim($_ENV['APP_URL'] ?? '', '/');
$jwtSecret = $_ENV['JWT_SECRET'] ?? '';
$appKey    = $_ENV['APP_KEY']    ?? '';

// Validate critical env values
$envErrors = [];
if (empty($dbName))    $envErrors[] = 'DB_DATABASE is not set';
if (empty($dbUser))    $envErrors[] = 'DB_USERNAME is not set';
if (empty($appUrl))    $envErrors[] = 'APP_URL is not set';
if (str_contains($jwtSecret, 'CHANGE_THIS') || strlen($jwtSecret) < 16)
    $envErrors[] = 'JWT_SECRET is still the default — generate a real secret';
if (str_contains($appKey, 'CHANGE_THIS'))
    $envErrors[] = 'APP_KEY is still the default — run: php -r "echo \'base64:\'.base64_encode(random_bytes(32));"';
if ($_ENV['APP_ENV'] ?? '' === 'development' && !$force)
    warn('APP_ENV is "development" — set to "production" before go-live');

if (!empty($envErrors)) {
    foreach ($envErrors as $e) err($e);
    line();
    abort('Fix .env errors above before continuing.');
}

ok('.env loaded');
info("DB:  {$dbUser}@{$dbHost}:{$dbPort}/{$dbName}");
info("URL: {$appUrl}");

// ── PHP requirements ──────────────────────────────────────────────
heading('Step 2 — Checking PHP requirements');

$phpChecks = [
    ['PHP >= 8.1',    version_compare(PHP_VERSION, '8.1.0', '>=')],
    ['PDO extension', extension_loaded('pdo')],
    ['PDO MySQL',     extension_loaded('pdo_mysql')],
    ['mbstring',      extension_loaded('mbstring')],
    ['openssl',       extension_loaded('openssl')],
    ['json',          extension_loaded('json')],
    ['Argon2id',      defined('PASSWORD_ARGON2ID')],
];
$phpFailed = 0;
foreach ($phpChecks as [$label, $pass]) {
    if ($pass) ok($label); else { err($label . ' — MISSING'); $phpFailed++; }
}
if ($phpFailed > 0) abort("{$phpFailed} PHP requirement(s) not met.");

// ── Storage directories ───────────────────────────────────────────
heading('Step 3 — Storage directories');

$dirs = [
    '/storage/logs',
    '/storage/backups',
    '/storage/uploads/avatars',
    '/storage/uploads/documents',
    '/storage/uploads/children',
    '/storage/exports',
];
foreach ($dirs as $d) {
    $path = BASE_PATH . $d;
    if (!is_dir($path)) {
        @mkdir($path, 0755, true);
        ok('Created: ' . $d);
    } else {
        ok('Exists:  ' . $d);
    }
}

// Protect logs from web access
$logHtaccess = BASE_PATH . '/storage/logs/.htaccess';
if (!file_exists($logHtaccess)) {
    file_put_contents($logHtaccess, "Require all denied\n");
    ok('Protected storage/logs with .htaccess');
}
$backupHtaccess = BASE_PATH . '/storage/backups/.htaccess';
if (!file_exists($backupHtaccess)) {
    file_put_contents($backupHtaccess, "Require all denied\n");
    ok('Protected storage/backups with .htaccess');
}

// ── Database connection ───────────────────────────────────────────
heading('Step 4 — Database connection');

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4",
        $dbUser, $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    ok("Connected to MySQL at {$dbHost}:{$dbPort}");
} catch (\PDOException $e) {
    abort("Cannot connect to MySQL: " . $e->getMessage() . "\n  Check DB_HOST, DB_USERNAME, DB_PASSWORD in .env");
}

// Create database if missing
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$dbName}`");
ok("Database `{$dbName}` ready");

// ── Check if already installed ────────────────────────────────────
$alreadyInstalled = false;
if (file_exists(LOCK_FILE) && !$force && !$reset && !$check) {
    warn('Installation lock file found: storage/.install.lock');
    warn('System appears to already be installed.');
    line();
    if (!confirm('Re-run installation anyway? (This will not delete existing data)')) {
        info('Use --check to verify health, --reset to change admin password.');
        line();
        exit(0);
    }
    $force = true;
}

// ── Health check mode ─────────────────────────────────────────────
if ($check) {
    heading('Health Check');
    try {
        $pdo->exec("USE `{$dbName}`");
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        ok(count($tables) . ' tables found in database');

        $users = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE is_active=1')->fetchColumn();
        ok("{$users} active user(s)");

        $roles = (int)$pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn();
        ok("{$roles} role(s) configured");

        $company = $pdo->query('SELECT name FROM companies LIMIT 1')->fetchColumn();
        ok("Company: {$company}");

        if (file_exists(LOCK_FILE)) {
            $lockData = json_decode(file_get_contents(LOCK_FILE), true);
            ok("Installed: " . ($lockData['installed_at'] ?? 'unknown') . ' (v' . ($lockData['version'] ?? '?') . ')');
        } else {
            warn('Lock file missing — run setup.php to create it');
        }
    } catch (\Throwable $e) {
        err('Health check failed: ' . $e->getMessage());
        exit(1);
    }
    line();
    ok('Health check passed');
    line();
    exit(0);
}

// ── Reset admin mode ──────────────────────────────────────────────
if ($reset) {
    heading('Reset Admin Password');
    info('This changes only the super_admin password. No data is deleted.');
    line();

    $email = ask('Admin email', 'admin@kindfund.org');
    do {
        $pwd1 = askSecret('New password (min 10 chars)');
        if (strlen($pwd1) < 10) { err('Too short — minimum 10 characters.'); continue; }
        $pwd2 = askSecret('Confirm new password');
        if ($pwd1 !== $pwd2) err('Passwords do not match. Try again.');
    } while (strlen($pwd1) < 10 || $pwd1 !== $pwd2);

    try {
        $pdo->exec("USE `{$dbName}`");
        $hash = password_hash($pwd1, PASSWORD_ARGON2ID, ['memory_cost'=>65536,'time_cost'=>4,'threads'=>1]);
        $stmt = $pdo->prepare('UPDATE users SET password=?, must_change_password=0 WHERE email=?');
        $rows = $stmt->execute([$hash, $email]);
        if ($stmt->rowCount() === 0) abort("No user found with email: {$email}");
        ok("Password updated for: {$email}");
    } catch (\Throwable $e) {
        abort('Reset failed: ' . $e->getMessage());
    }
    line();
    info("Login at: {$appUrl}/login");
    line();
    exit(0);
}

// ── Schema installation ───────────────────────────────────────────
heading('Step 5 — Installing database schema');

function runSqlFile(PDO $pdo, string $file): array {
    $warnings = [];
    if (!file_exists($file)) { return ["File not found: {$file}"]; }
    $sql = file_get_contents($file);
    // Strip comments
    $sql = preg_replace('/--[^\n]*/', '', $sql);
    $sql = preg_replace('#/\*.*?\*/#s', '', $sql);
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    foreach ($statements as $stmt) {
        $up = strtoupper(preg_replace('/\s+/', ' ', trim($stmt)));
        if (empty($up) || in_array($up, ['START TRANSACTION','COMMIT','BEGIN',''])) continue;
        try {
            $pdo->exec($stmt);
        } catch (\PDOException $e) {
            $code = $e->getCode();
            // Skip non-fatal: table already exists, duplicate column, duplicate key, syntax on SET
            if (!in_array((string)$code, ['42S01','42S21','23000'])) {
                $warnings[] = substr($stmt, 0, 80) . ' → ' . $e->getMessage();
            }
        }
    }
    return $warnings;
}

$schemaFile = BASE_PATH . '/database/kindfund_erp.sql';
$warns = runSqlFile($pdo, $schemaFile);
ok("Main schema applied (" . count($warns) . " warnings)");
foreach ($warns as $w) warn($w);

// Migrations
$migDir   = BASE_PATH . '/database/migrations';
$migFiles = glob($migDir . '/*.sql') ?: [];
sort($migFiles);
foreach ($migFiles as $mf) {
    $mWarns = runSqlFile($pdo, $mf);
    ok('Migration: ' . basename($mf) . ' (' . count($mWarns) . ' warnings)');
    foreach ($mWarns as $w) warn($w);
}

// ── Seed data ─────────────────────────────────────────────────────
heading('Step 6 — Seeding required data');

// Company
$company = $pdo->query('SELECT id FROM companies ORDER BY id LIMIT 1')->fetch();
if (!$company) {
    $pdo->prepare('INSERT INTO companies (name,email,phone,city,country,currency,is_active) VALUES (?,?,?,?,?,?,1)')
        ->execute(['Kindfund','admin@kindfund.org','+254000000000','Nairobi','Kenya','KES']);
    $cid = (int)$pdo->lastInsertId();
    ok("Company created (ID {$cid})");
} else {
    $cid = (int)$company['id'];
    ok("Company exists (ID {$cid})");
}

// Branch
$br = $pdo->prepare('SELECT id FROM branches WHERE company_id=? LIMIT 1');
$br->execute([$cid]);
$branch = $br->fetch();
if (!$branch) {
    $pdo->prepare('INSERT INTO branches (company_id,name,code,city,is_active) VALUES (?,?,?,?,1)')
        ->execute([$cid,'Head Office','HO','Nairobi']);
    $bid = (int)$pdo->lastInsertId();
    ok("Branch created (ID {$bid})");
} else {
    $bid = (int)$branch['id'];
    ok("Branch exists (ID {$bid})");
}

// Roles
$allRoles = [
    ['Super Admin','super_admin','Full system administrator with all permissions',1],
    ['Director','director','Senior leadership — oversight of all homes and approvals',1],
    ['Home Manager','home_manager','Manages a single children\'s home',1],
    ['Finance Officer','finance_officer','Payroll processing and expense approvals',1],
    ['HR Admin','hr_admin','Human resources records management',1],
    ['HR Manager','hr_manager','HR operations manager',1],
    ['Payroll Officer','payroll_officer','Runs and reviews payroll periods',1],
    ['Auditor','auditor','Read-only compliance and audit access',1],
    ['IT Admin','it_admin','System configuration and user management support',1],
];
$rids = [];
foreach ($allRoles as [$rn,$rs,$rd,$ri]) {
    $q = $pdo->prepare('SELECT id FROM roles WHERE slug=?');
    $q->execute([$rs]);
    $row = $q->fetch();
    if (!$row) {
        $pdo->prepare('INSERT INTO roles (name,slug,description,is_system) VALUES (?,?,?,?)')->execute([$rn,$rs,$rd,$ri]);
        $rids[$rs] = (int)$pdo->lastInsertId();
    } else {
        $rids[$rs] = (int)$row['id'];
    }
}
ok(count($rids) . ' roles verified');

// ── Admin account ─────────────────────────────────────────────────
heading('Step 7 — Super Admin account');

line();
info('Create your Super Admin account. This is the master system administrator.');
info('You will be prompted to change this password on first login.');
line();

$adminEmail = ask('Admin email', 'admin@kindfund.org');
$adminName  = ask('Admin full name', 'System Administrator');

do {
    $pwd1 = askSecret('Admin password (min 10 chars, required)');
    if (strlen($pwd1) < 10) { err('Too short. Minimum 10 characters.'); continue; }
    $pwd2 = askSecret('Confirm password');
    if ($pwd1 !== $pwd2) err('Passwords do not match. Try again.');
} while (strlen($pwd1) < 10 || $pwd1 !== $pwd2);

$hash = password_hash($pwd1, PASSWORD_ARGON2ID, ['memory_cost'=>65536,'time_cost'=>4,'threads'=>1]);

$ex = $pdo->prepare('SELECT id FROM users WHERE email=?');
$ex->execute([$adminEmail]);
$existing = $ex->fetch();

if ($existing) {
    $pdo->prepare('UPDATE users SET company_id=?,branch_id=?,role_id=?,name=?,password=?,is_active=1,must_change_password=1,email_verified_at=NOW() WHERE id=?')
        ->execute([$cid,$bid,$rids['super_admin'],$adminName,$hash,$existing['id']]);
    ok("Super Admin updated: {$adminEmail}");
} else {
    $pdo->prepare('INSERT INTO users (company_id,branch_id,role_id,name,email,password,is_active,email_verified_at,must_change_password) VALUES (?,?,?,?,?,?,1,NOW(),1)')
        ->execute([$cid,$bid,$rids['super_admin'],$adminName,$adminEmail,$hash]);
    ok("Super Admin created: {$adminEmail}");
}

// ── Supporting default users ──────────────────────────────────────
heading('Step 8 — Default role accounts');

info('Creating default accounts for each role (password change required on first login).');
line();

$defaults = [
    ['National Director',   'director@kindfund.org',  'Director@2025!',  'director'],
    ['Finance Officer',     'finance@kindfund.org',   'Finance@2025!',   'finance_officer'],
    ['Home Manager Demo',   'manager@kindfund.org',   'Manager@2025!',   'home_manager'],
];

foreach ($defaults as [$uName,$uEmail,$uPwd,$uRole]) {
    $q = $pdo->prepare('SELECT id FROM users WHERE email=?');
    $q->execute([$uEmail]);
    if (!$q->fetch()) {
        $uHash = password_hash($uPwd, PASSWORD_ARGON2ID, ['memory_cost'=>65536,'time_cost'=>4,'threads'=>1]);
        $pdo->prepare('INSERT INTO users (company_id,branch_id,role_id,name,email,password,is_active,email_verified_at,must_change_password) VALUES (?,?,?,?,?,?,1,NOW(),1)')
            ->execute([$cid,$bid,$rids[$uRole],$uName,$uEmail,$uHash]);
        ok("Created: {$uEmail} ({$uRole})");
    } else {
        info("Exists:  {$uEmail}");
    }
}

// ── Write lock file ───────────────────────────────────────────────
$lockData = [
    'version'      => SETUP_VERSION,
    'installed_at' => date('Y-m-d H:i:s'),
    'db_name'      => $dbName,
    'admin_email'  => $adminEmail,
    'php_version'  => PHP_VERSION,
];
file_put_contents(LOCK_FILE, json_encode($lockData, JSON_PRETTY_PRINT));

// ── Done ──────────────────────────────────────────────────────────
line();
echo "\033[1;32m╔══════════════════════════════════════════════════════╗\033[0m" . PHP_EOL;
echo "\033[1;32m║              ✅  INSTALLATION COMPLETE               ║\033[0m" . PHP_EOL;
echo "\033[1;32m╚══════════════════════════════════════════════════════╝\033[0m" . PHP_EOL;
line();
echo "\033[1;37m  Login URL : \033[0m{$appUrl}/login" . PHP_EOL;
echo "\033[1;37m  Admin     : \033[0m{$adminEmail}" . PHP_EOL;
echo "\033[1;37m  Password  : \033[0m[your chosen password]" . PHP_EOL;
line();
echo "\033[1;33m  Default accounts (change passwords immediately):\033[0m" . PHP_EOL;
echo "  director@kindfund.org  /  Director@2025!" . PHP_EOL;
echo "  finance@kindfund.org   /  Finance@2025!" . PHP_EOL;
echo "  manager@kindfund.org   /  Manager@2025!" . PHP_EOL;
line();
echo "\033[33m  ⚠  All accounts are forced to change password on first login.\033[0m" . PHP_EOL;
echo "\033[33m  ⚠  Delete or lock default accounts after going live.\033[0m" . PHP_EOL;
line();
