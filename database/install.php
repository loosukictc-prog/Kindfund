<?php
/**
 * Kindfund ERP — Database Installer / Setup Script
 * Run this ONCE via CLI or browser after configuring .env
 * Usage: php database/install.php
 */

define('BASE_PATH', dirname(__DIR__));

// Load autoloader if available, else fallback
if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
    $dotenv = Dotenv\Dotenv::createImmutable(BASE_PATH);
    $dotenv->safeLoad();
} else {
    // Manual .env parse
    $envFile = BASE_PATH . '/.env';
    if (file_exists($envFile)) {
        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
            [$key, $val] = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($val);
        }
    }
}

$host   = $_ENV['DB_HOST']     ?? '127.0.0.1';
$port   = $_ENV['DB_PORT']     ?? '3306';
$dbname = $_ENV['DB_DATABASE'] ?? 'kindfund_erp';
$user   = $_ENV['DB_USERNAME'] ?? 'root';
$pass   = $_ENV['DB_PASSWORD'] ?? '';

echo "╔══════════════════════════════════════╗\n";
echo "║   KINDFUND ERP — Database Installer  ║\n";
echo "╚══════════════════════════════════════╝\n\n";

try {
    // Connect without DB first to create it
    $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    echo "✓ Connected to MySQL server\n";

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database '{$dbname}' ready\n";

    $pdo->exec("USE `{$dbname}`");

    // Run schema
    $schemaFile = BASE_PATH . '/database/kindfund_erp.sql';
    if (!file_exists($schemaFile)) {
        throw new RuntimeException("Schema file not found: {$schemaFile}");
    }
    $schema = file_get_contents($schemaFile);
    // Split on statement delimiter
    $statements = array_filter(
        array_map('trim', explode(';', $schema)),
        fn($s) => !empty($s) && !in_array(strtoupper($s), ['START TRANSACTION','COMMIT'])
    );

    $count = 0;
    foreach ($statements as $sql) {
        if (empty(trim($sql))) continue;
        try {
            $pdo->exec($sql);
            $count++;
        } catch (PDOException $e) {
            // Skip already-exists errors
            if (!in_array($e->getCode(), ['42S01','42000'])) {
                echo "  ⚠ Warning on statement: " . substr($sql, 0, 60) . "...\n    → " . $e->getMessage() . "\n";
            }
        }
    }
    echo "✓ Schema executed ({$count} statements)\n";

    // Ensure a default company exists for initial users
    $company = $pdo->query('SELECT id FROM companies ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    if (!$company) {
        $pdo->prepare('INSERT INTO companies (name, email, phone, country) VALUES (?, ?, ?, ?)')
            ->execute(['Kindfund ERP', 'admin@kindfund.com', '0000000000', 'Kenya']);
        $companyId = (int)$pdo->lastInsertId();
        echo "✓ Created default company (ID {$companyId})\n";
    } else {
        $companyId = (int)$company['id'];
        echo "✓ Using existing company ID {$companyId}\n";
    }

    // Ensure a default branch exists for the company
    $branchStmt = $pdo->prepare('SELECT id FROM branches WHERE company_id = ? ORDER BY id LIMIT 1');
    $branchStmt->execute([$companyId]);
    $branch = $branchStmt->fetch(PDO::FETCH_ASSOC);
    if (!$branch) {
        $pdo->prepare('INSERT INTO branches (company_id, name, code, city, is_active) VALUES (?, ?, ?, ?, 1)')
            ->execute([$companyId, 'Head Office', 'HO', 'Nairobi']);
        $branchId = (int)$pdo->lastInsertId();
        echo "✓ Created default branch (ID {$branchId})\n";
    } else {
        $branchId = (int)$branch['id'];
        echo "✓ Using existing branch ID {$branchId}\n";
    }

    // Ensure the Super Admin role exists
    $adminRole = $pdo->prepare('SELECT id FROM roles WHERE slug = ?');
    $adminRole->execute(['super_admin']);
    $role = $adminRole->fetch(PDO::FETCH_ASSOC);
    if (!$role) {
        $pdo->prepare('INSERT INTO roles (name, slug, description, is_system) VALUES (?, ?, ?, 1)')
            ->execute(['Super Admin', 'super_admin', 'Full system administrator with all permissions']);
        $roleId = (int)$pdo->lastInsertId();
        echo "✓ Created role: super_admin\n";
    } else {
        $roleId = (int)$role['id'];
    }

    // Hash the default admin password
    $defaultPassword = 'Admin@2024!';
    $hash = password_hash($defaultPassword, PASSWORD_ARGON2ID, ['memory_cost' => 65536, 'time_cost' => 4, 'threads' => 1]);

    $adminEmail = 'admin@kindfund.com';
    $existingAdmin = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $existingAdmin->execute([$adminEmail]);
    if ($existingAdmin->fetch()) {
        $pdo->prepare('UPDATE users SET company_id = ?, branch_id = ?, role_id = ?, password = ?, is_active = 1 WHERE email = ?')
            ->execute([$companyId, $branchId, $roleId, $hash, $adminEmail]);
        echo "✓ Admin user updated → {$adminEmail}\n";
    } else {
        $pdo->prepare(
            'INSERT INTO users (company_id, branch_id, role_id, name, email, password, is_active, email_verified_at, must_change_password) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), 1)'
        )->execute([
            $companyId,
            $branchId,
            $roleId,
            'Admin',
            $adminEmail,
            $hash,
            1,
        ]);
        echo "✓ Created admin user → {$adminEmail}\n";
    }

    echo "✓ Admin password set → admin@kindfund.com / Admin@2024!\n";

    // Create storage directories
    $dirs = [
        BASE_PATH . '/storage/logs',
        BASE_PATH . '/storage/uploads/avatars',
        BASE_PATH . '/storage/uploads/documents',
        BASE_PATH . '/storage/uploads/children',
        BASE_PATH . '/storage/exports',
    ];
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) { mkdir($dir, 0755, true); echo "✓ Created: storage/" . basename($dir) . "\n"; }
    }

    // Write .gitignore for storage
    file_put_contents(BASE_PATH . '/storage/.gitignore', "*\n!.gitignore\n");
    file_put_contents(BASE_PATH . '/storage/logs/.gitkeep', '');

    echo "\n══════════════════════════════════════\n";
    echo "✅  Installation COMPLETE!\n";
    echo "══════════════════════════════════════\n";
    echo "  URL:      http://localhost/kindfund/public\n";
    echo "  Email:    admin@kindfund.com\n";
    echo "  Password: Admin@2024!\n";
    echo "  Director: director@kindfund.com / Director@2024!\n";
    echo "  Home Manager: homemanager@kindfund.com / HomeManager@2024!\n";
    echo "\n  ⚠  Change the admin password immediately after login!\n\n";

} catch (PDOException $e) {
    echo "✗ FAILED: " . $e->getMessage() . "\n";
    echo "  Check your .env DB credentials\n";
    exit(1);
}
