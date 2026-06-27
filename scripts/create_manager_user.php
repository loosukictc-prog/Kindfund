<?php
require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;

function usage() {
    echo "Usage: php create_manager_user.php --name=" . '"First Last"' . " --email=manager@example.com --password=Passw0rd! [--company=1]\n";
    exit(1);
}

$opts = getopt('', ['name:', 'email:', 'password:', 'company::']);
if (empty($opts['name']) || empty($opts['email']) || empty($opts['password'])) usage();

$name = trim($opts['name']);
$email = trim($opts['email']);
$password = $opts['password'];
$companyId = isset($opts['company']) ? (int)$opts['company'] : 1;

try {
    $db = Database::getInstance();

    // Ensure role exists
    $role = $db->fetchOne('SELECT id FROM roles WHERE slug = ?', ['home_manager']);
    if (!$role) {
        $db->insert('roles', [
            'name' => 'Home Manager',
            'slug' => 'home_manager',
            'description' => 'Manages a home and its care team',
            'is_system' => 1,
        ]);
        $role = $db->fetchOne('SELECT id FROM roles WHERE slug = ?', ['home_manager']);
    }

    // Create employee
    $count = $db->fetchColumn("SELECT COUNT(*) FROM employees WHERE company_id = ?", [$companyId]);
    $empNumber = 'KF-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    $parts = explode(' ', $name, 2);
    $first = $parts[0] ?? $name;
    $last  = $parts[1] ?? '';

    $employeeId = $db->insert('employees', [
        'company_id' => $companyId,
        'employee_number' => $empNumber,
        'first_name' => $first,
        'last_name' => $last,
        'email' => $email,
        'employment_type' => 'full_time',
        'employment_status' => 'active',
        'hire_date' => date('Y-m-d'),
        'created_by' => null,
    ]);

    // Create user linked to employee
    $hash = password_hash($password, PASSWORD_ARGON2ID);
    $userId = $db->insert('users', [
        'company_id' => $companyId,
        'role_id'    => $role['id'],
        'employee_id'=> $employeeId,
        'name'       => $name,
        'email'      => $email,
        'password'   => $hash,
        'is_active'  => 1,
        'email_verified_at' => date('Y-m-d H:i:s'),
        'must_change_password' => 1,
    ]);

    echo "Created employee id={$employeeId}, user id={$userId}\n";
    echo "Credentials: {$email} / (the password you provided)\n";
    echo "Assigned role: home_manager\n";
    exit(0);

} catch (\Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
