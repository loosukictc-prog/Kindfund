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

    $users = [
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
        if ($existing->fetch()) {
            echo "User already exists: {$userData['email']}\n";
            continue;
        }

        $roleId = $availableRoles[$userData['role']] ?? null;
        if (!$roleId) {
            echo "Missing role for user: {$userData['role']}\n";
            continue;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO users (company_id, branch_id, role_id, name, email, password, is_active, email_verified_at, must_change_password) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), 1)'
        );
        $stmt->execute([
            1,
            1,
            $roleId,
            $userData['name'],
            $userData['email'],
            password_hash($userData['password'], PASSWORD_ARGON2ID),
            1,
        ]);
        echo "Created user: {$userData['email']} ({$userData['role']})\n";
    }

    echo "\nSeeding complete.\n";
} catch (PDOException $e) {
    echo 'Database error: ' . $e->getMessage() . "\n";
    exit(1);
}
