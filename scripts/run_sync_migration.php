<?php
/**
 * Run the 2026-06-19 sync migration against the live database.
 * Usage: php scripts/run_sync_migration.php
 */
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(BASE_PATH);
$dotenv->safeLoad();

$host   = $_ENV['DB_HOST']     ?? '127.0.0.1';
$port   = $_ENV['DB_PORT']     ?? '3306';
$dbname = $_ENV['DB_DATABASE'] ?? 'kindfund_erp';
$user   = $_ENV['DB_USERNAME'] ?? 'root';
$pass   = $_ENV['DB_PASSWORD'] ?? '';

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $user, $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "Connected to {$dbname}\n\n";

    $sql = file_get_contents(BASE_PATH . '/database/migrations/2026_06_19_sync_schema.sql');

    // Split on semicolons, skip empty/comment-only blocks
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        fn($s) => strlen(preg_replace('/^--.*$/m', '', $s)) > 10
    );

    $ok = 0; $skip = 0; $fail = 0;
    foreach ($statements as $stmt) {
        try {
            $pdo->exec($stmt);
            $ok++;
            echo "  ✅ OK\n";
        } catch (PDOException $e) {
            // Duplicate key or already-exists errors are acceptable
            if (str_contains($e->getMessage(), 'Duplicate') ||
                str_contains($e->getMessage(), 'already exists') ||
                str_contains($e->getMessage(), "Can't DROP")) {
                $skip++;
                echo "  ⏭️  Skipped (already applied)\n";
            } else {
                $fail++;
                echo "  ❌ ERROR: " . $e->getMessage() . "\n";
                echo "     SQL: " . substr($stmt, 0, 120) . "\n";
            }
        }
    }

    echo "\n--- Migration complete ---\n";
    echo "  Applied:  {$ok}\n";
    echo "  Skipped:  {$skip}\n";
    echo "  Failed:   {$fail}\n";

} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage() . "\n";
    exit(1);
}
