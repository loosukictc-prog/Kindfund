<?php
require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;

function ensureRole(Database $db, string $slug, string $name, string $desc) {
    $r = $db->fetchOne('SELECT id FROM roles WHERE slug = ?', [$slug]);
    if ($r) return $r;
    $db->insert('roles', ['name'=>$name,'slug'=>$slug,'description'=>$desc,'is_system'=>1]);
    return $db->fetchOne('SELECT id FROM roles WHERE slug = ?', [$slug]);
}

try {
    $db = Database::getInstance();

    $dirRole = ensureRole($db, 'director', 'Director', 'Senior leadership role, can create home managers and assign homes');
    $finRole = ensureRole($db, 'finance_officer', 'Finance Officer', 'Validates financial figures and approvals');

    $users = [
        ['email'=>'director@example.com','name'=>'Director User','role'=>$dirRole,'password'=>'Passw0rd!','company'=>1],
        ['email'=>'finance@example.com','name'=>'Finance User','role'=>$finRole,'password'=>'Passw0rd!','company'=>1],
    ];

    foreach ($users as $u) {
        $exists = $db->fetchOne('SELECT id FROM users WHERE email = ?', [$u['email']]);
        if ($exists) { echo "User {$u['email']} already exists (id={$exists['id']})\n"; continue; }

        // Create employee
        $count = $db->fetchColumn('SELECT COUNT(*) FROM employees WHERE company_id = ?', [$u['company']]);
        $empNumber = 'KF-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
        $parts = explode(' ', $u['name'], 2);
        $first = $parts[0] ?? $u['name'];
        $last  = $parts[1] ?? '';
        $employeeId = $db->insert('employees', [
            'company_id'=>$u['company'], 'employee_number'=>$empNumber,
            'first_name'=>$first,'last_name'=>$last,'email'=>$u['email'],
            'employment_type'=>'full_time','employment_status'=>'active','hire_date'=>date('Y-m-d')
        ]);

        $hash = password_hash($u['password'], PASSWORD_ARGON2ID);
        $userId = $db->insert('users', [
            'company_id'=>$u['company'],'role_id'=>$u['role']['id'],'employee_id'=>$employeeId,
            'name'=>$u['name'],'email'=>$u['email'],'password'=>$hash,
            'is_active'=>1,'email_verified_at'=>date('Y-m-d H:i:s'),'must_change_password'=>1
        ]);

        echo "Created {$u['email']} user id={$userId} employee id={$employeeId}\n";
    }

} catch (\Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
