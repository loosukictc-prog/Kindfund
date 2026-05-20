<?php
/**
 * Database Cleanup Script
 * Removes duplicates and orphaned records from the ERP system.
 * Resets data to a clean state for the Director portal rollout.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use Dotenv\Dotenv;
use App\Core\Database;

$dotenv = Dotenv::createImmutable(dirname(__DIR__));
$dotenv->load();

$db = Database::getInstance();
$cleaned = 0;

echo "════════════════════════════════════════════════════════════\n";
echo "KINDFUND ERP - DATABASE CLEANUP & DEDUPLICATION\n";
echo "════════════════════════════════════════════════════════════\n\n";

// 1. USERS - Remove duplicate emails (keep first, delete rest)
echo "⚙️  Cleaning USERS table...\n";
$duplicateUsers = $db->fetchAll(
    "SELECT email, COUNT(*) as cnt FROM users WHERE email IS NOT NULL AND email != '' 
     GROUP BY email HAVING cnt > 1",
    []
);
foreach ($duplicateUsers as $dup) {
    $kept = $db->fetchOne("SELECT id FROM users WHERE email = ? ORDER BY created_at ASC LIMIT 1", [$dup['email']]);
    $deleted = $db->query(
        "DELETE FROM users WHERE email = ? AND id != ?",
        [$dup['email'], $kept['id']]
    );
    echo "  • Email '{$dup['email']}': kept ID {$kept['id']}, deleted " . ($dup['cnt'] - 1) . " duplicates\n";
    $cleaned += $dup['cnt'] - 1;
}

// 2. HOMES - Remove duplicate codes
echo "\n⚙️  Cleaning HOMES table...\n";
$duplicateHomes = $db->fetchAll(
    "SELECT code, COUNT(*) as cnt FROM homes WHERE code IS NOT NULL AND code != '' 
     GROUP BY code HAVING cnt > 1",
    []
);
foreach ($duplicateHomes as $dup) {
    $kept = $db->fetchOne("SELECT id FROM homes WHERE code = ? ORDER BY created_at ASC LIMIT 1", [$dup['code']]);
    $db->query(
        "DELETE FROM homes WHERE code = ? AND id != ?",
        [$dup['code'], $kept['id']]
    );
    echo "  • Code '{$dup['code']}': kept ID {$kept['id']}, deleted " . ($dup['cnt'] - 1) . " duplicates\n";
    $cleaned += $dup['cnt'] - 1;
}

// 3. EMPLOYEES - Remove duplicate email or employee_number
echo "\n⚙️  Cleaning EMPLOYEES table...\n";
$dupEmails = $db->fetchAll(
    "SELECT email, COUNT(*) as cnt FROM employees WHERE email IS NOT NULL AND email != '' 
     GROUP BY email HAVING cnt > 1",
    []
);
foreach ($dupEmails as $dup) {
    $kept = $db->fetchOne("SELECT id FROM employees WHERE email = ? ORDER BY created_at ASC LIMIT 1", [$dup['email']]);
    $db->query(
        "DELETE FROM employees WHERE email = ? AND id != ?",
        [$dup['email'], $kept['id']]
    );
    echo "  • Email '{$dup['email']}': kept ID {$kept['id']}, deleted " . ($dup['cnt'] - 1) . " duplicates\n";
    $cleaned += $dup['cnt'] - 1;
}

// 4. CHILDREN - Remove duplicate child_number
echo "\n⚙️  Cleaning CHILDREN table...\n";
$dupChildren = $db->fetchAll(
    "SELECT child_number, COUNT(*) as cnt FROM children WHERE child_number IS NOT NULL AND child_number != '' 
     GROUP BY child_number HAVING cnt > 1",
    []
);
foreach ($dupChildren as $dup) {
    $kept = $db->fetchOne("SELECT id FROM children WHERE child_number = ? ORDER BY created_at ASC LIMIT 1", [$dup['child_number']]);
    $db->query(
        "DELETE FROM children WHERE child_number = ? AND id != ?",
        [$dup['child_number'], $kept['id']]
    );
    echo "  • Child #{$dup['child_number']}: kept ID {$kept['id']}, deleted " . ($dup['cnt'] - 1) . " duplicates\n";
    $cleaned += $dup['cnt'] - 1;
}

// 5. BRANCHES - Remove duplicate codes
echo "\n⚙️  Cleaning BRANCHES table...\n";
$dupBranches = $db->fetchAll(
    "SELECT code, COUNT(*) as cnt FROM branches WHERE code IS NOT NULL AND code != '' 
     GROUP BY code HAVING cnt > 1",
    []
);
foreach ($dupBranches as $dup) {
    $kept = $db->fetchOne("SELECT id FROM branches WHERE code = ? ORDER BY created_at ASC LIMIT 1", [$dup['code']]);
    $db->query(
        "DELETE FROM branches WHERE code = ? AND id != ?",
        [$dup['code'], $kept['id']]
    );
    echo "  • Code '{$dup['code']}': kept ID {$kept['id']}, deleted " . ($dup['cnt'] - 1) . " duplicates\n";
    $cleaned += $dup['cnt'] - 1;
}

// 6. Remove orphaned records
echo "\n⚙️  Removing orphaned records...\n";

// Orphaned children in deleted homes
$stmt = $db->query(
    "DELETE FROM children WHERE home_id IS NOT NULL AND home_id NOT IN (SELECT id FROM homes)",
    []
);
$orphaned = $stmt->rowCount();
echo "  • Removed $orphaned orphaned child home links\n";
$cleaned += $orphaned;

// 7. Update Director role description
echo "\n⚙️  Updating Director role...\n";
$directorRole = $db->fetchOne("SELECT id FROM roles WHERE slug = 'director'", []);
if ($directorRole) {
    $db->update('roles', [
        'description' => 'Oversees all children\'s homes nationally. Creates home managers and homes, approves budgets and payments, monitors operations, views reports, and manages child welfare across the organization.'
    ], ['id' => $directorRole['id']]);
    echo "  ✓ Director role updated\n";
} else {
    $db->insert('roles', [
        'name'        => 'Director',
        'slug'        => 'director',
        'description' => 'Oversees all children\'s homes nationally. Creates home managers and homes, approves budgets and payments, monitors operations, views reports, and manages child welfare across the organization.',
        'is_system'   => 1,
    ]);
    echo "  ✓ Director role created\n";
}

// 8. Update Home Manager role
echo "\n⚙️  Updating Home Manager role...\n";
$hmRole = $db->fetchOne("SELECT id FROM roles WHERE slug = 'home_manager'", []);
if ($hmRole) {
    $db->update('roles', [
        'description' => 'Manages a children\'s home, supervises care team, manages budgets, reports to Director.'
    ], ['id' => $hmRole['id']]);
    echo "  ✓ Home Manager role updated\n";
} else {
    $db->insert('roles', [
        'name'        => 'Home Manager',
        'slug'        => 'home_manager',
        'description' => 'Manages a children\'s home, supervises care team, manages budgets, reports to Director.',
        'is_system'   => 1,
    ]);
    echo "  ✓ Home Manager role created\n";
}

echo "\n════════════════════════════════════════════════════════════\n";
echo "✅ CLEANUP COMPLETE\n";
echo "   Records removed: $cleaned\n";
echo "════════════════════════════════════════════════════════════\n";
