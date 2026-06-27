<?php
require dirname(__DIR__).'/vendor/autoload.php';
$d = Dotenv\Dotenv::createImmutable(dirname(__DIR__)); $d->safeLoad();
$pdo = new PDO(
    'mysql:host='.($_ENV['DB_HOST']??'127.0.0.1').';dbname='.($_ENV['DB_DATABASE']??'kindfund_erp').';charset=utf8mb4',
    $_ENV['DB_USERNAME']??'root', $_ENV['DB_PASSWORD']??'',
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]
);

// 1. All live tables
$liveTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
echo "=== LIVE TABLES (".count($liveTables).") ===\n";
foreach($liveTables as $t) echo "  $t\n";

// 2. homes columns
echo "\n=== homes columns ===\n";
foreach($pdo->query('DESCRIBE homes')->fetchAll(PDO::FETCH_ASSOC) as $r)
    echo "  {$r['Field']}  {$r['Type']}  {$r['Null']}  default:{$r['Default']}\n";

// 3. employees columns (check for home_id)
echo "\n=== employees columns ===\n";
foreach($pdo->query('DESCRIBE employees')->fetchAll(PDO::FETCH_ASSOC) as $r)
    echo "  {$r['Field']}  {$r['Type']}\n";

// 4. Indexes/constraints
echo "\n=== UNIQUE indexes ===\n";
$stmt = $pdo->query("SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA=DATABASE() AND NON_UNIQUE=0 AND INDEX_NAME!='PRIMARY'
    GROUP BY TABLE_NAME,INDEX_NAME ORDER BY TABLE_NAME");
foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $r)
    echo "  {$r['TABLE_NAME']} : {$r['INDEX_NAME']}\n";

// 5. FK constraints
echo "\n=== FOREIGN KEYS (sample) ===\n";
$stmt = $pdo->query("SELECT TABLE_NAME,CONSTRAINT_NAME FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA=DATABASE() ORDER BY TABLE_NAME LIMIT 40");
foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $r)
    echo "  {$r['TABLE_NAME']} -> {$r['CONSTRAINT_NAME']}\n";
