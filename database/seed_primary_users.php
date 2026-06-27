<?php
/**
 * Seed new platform roles and primary user accounts for Director and Home Manager.
 * Run this once after deployment or on an existing database.
 * Usage: php database/seed_primary_users.php
 */

define('BASE_PATH', dirname(__DIR__));

if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
    $dotenv = Dotenv\Dotenv::createImmutable(BASE_PATH);
    $dotenv->safeLoad();
} else {
    $envFile = BASE_PATH . '/.env';
    if (file_exists($envFile)) {
        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

$host   = $_ENV['DB_HOST']     ?? '127.0.0.1';
$port   = $_ENV['DB_PORT']     ?? '3306';
$dbname = $_ENV['DB_DATABASE'] ?? 'kindfund_erp';
$user   = $_ENV['DB_USERNAME'] ?? 'root';
$pass   = $_ENV['DB_PASSWORD'] ?? '';

try {
    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $roles = [
        ['name' => 'Super Admin', 'slug' => 'super_admin', 'description' => 'Full system administrator with all permissions', 'is_system' => 1],
        ['name' => 'Director', 'slug' => 'director', 'description' => 'Senior leadership role, can create home managers and assign homes', 'is_system' => 1],
        ['name' => 'Home Manager', 'slug' => 'home_manager', 'description' => 'Manages a home and its care team', 'is_system' => 1],
    ];

    foreach ($roles as $role) {
        $existing = $pdo->prepare('SELECT id FROM roles WHERE slug = ?');
        $existing->execute([$role['slug']]);
        if (!$existing->fetch()) {
            $stmt = $pdo->prepare('INSERT INTO roles (name, slug, description, is_system) VALUES (?, ?, ?, ?)');
            $stmt->execute([$role['name'], $role['slug'], $role['description'], $role['is_system']]);
            echo "Added role: {$role['slug']}\n";
        } else {
            echo "Role already exists: {$role['slug']}\n";
        }
    }

    $availableRoles = [];
    foreach ($pdo->query('SELECT id, slug FROM roles') as $row) {
        $availableRoles[$row['slug']] = $row['id'];
    }

    $company = $pdo->query('SELECT id FROM companies ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    if (!$company) {
        $stmt = $pdo->prepare('INSERT INTO companies (name, email, phone, country) VALUES (?, ?, ?, ?)');
        $stmt->execute(['Kindfund ERP', 'admin@kindfund.com', '0000000000', 'Kenya']);
        $companyId = (int)$pdo->lastInsertId();
        echo "Created default company: {$companyId}\n";
    } else {
        $companyId = (int)$company['id'];
        echo "Using existing company: {$companyId}\n";
    }

    $branchStmt = $pdo->prepare('SELECT id FROM branches WHERE company_id = ? ORDER BY id LIMIT 1');
    $branchStmt->execute([$companyId]);
    $branch = $branchStmt->fetch(PDO::FETCH_ASSOC);
    if (!$branch) {
        $stmt = $pdo->prepare('INSERT INTO branches (company_id, name, code, city, is_active) VALUES (?, ?, ?, ?, 1)');
        $stmt->execute([$companyId, 'Head Office', 'HO', 'Nairobi']);
        $branchId = (int)$pdo->lastInsertId();
        echo "Created default branch: {$branchId}\n";
    } else {
        $branchId = (int)$branch['id'];
        echo "Using existing branch: {$branchId}\n";
    }

    $users = [
        [
            'name' => 'Admin',
            'email' => 'admin@kindfund.com',
            'password' => 'Admin@2024!',
            'role' => 'super_admin',
        ],
        [
            'name' => 'Director',
            'email' => 'director@kindfund.com',
            'password' => 'Director@2024!',
            'role' => 'director',
        ],
        [
            'name' => 'Home Manager',
            'email' => 'homemanager@kindfund.com',
            'password' => 'HomeManager@2024!',
            'role' => 'home_manager',
        ],
    ];

    foreach ($users as $userData) {
        $existing = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $existing->execute([$userData['email']]);
        $user = $existing->fetch();

        $roleId = $availableRoles[$userData['role']] ?? null;
        if (!$roleId) {
            echo "Missing role for user: {$userData['role']}\n";
            continue;
        }

        $passwordHash = password_hash($userData['password'], PASSWORD_ARGON2ID);
        if ($user) {
            $stmt = $pdo->prepare(
                'UPDATE users SET company_id = ?, branch_id = ?, role_id = ?, name = ?, password = ?, is_active = ?, email_verified_at = NOW(), must_change_password = 1 WHERE id = ?'
            );
            $stmt->execute([
                1,
                1,
                $roleId,
                $userData['name'],
                $passwordHash,
                1,
                $user['id'],
            ]);
            echo "Updated existing user: {$userData['email']} ({$userData['role']})\n";
            continue;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO users (company_id, branch_id, role_id, name, email, password, is_active, email_verified_at, must_change_password) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), 1)'
        );
        $stmt->execute([
            $companyId,
            $branchId,
            $roleId,
            $userData['name'],
            $userData['email'],
            $passwordHash,
            1,
        ]);
        echo "Created user: {$userData['email']} ({$userData['role']})\n";
    }

    echo "\nSeeding complete.\n";
} catch (PDOException $e) {
    echo 'Database error: ' . $e->getMessage() . "\n";
    exit(1);
}
