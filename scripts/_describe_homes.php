<?php
require dirname(__DIR__).'/vendor/autoload.php';
$d = Dotenv\Dotenv::createImmutable(dirname(__DIR__)); $d->safeLoad();
$pdo = new PDO('mysql:host='.($_ENV['DB_HOST']??'127.0.0.1').';dbname='.($_ENV['DB_DATABASE']??'kindfund_erp').';charset=utf8mb4',
    $_ENV['DB_USERNAME']??'root', $_ENV['DB_PASSWORD']??'');
echo "=== homes ===\n";
foreach($pdo->query('DESCRIBE homes')->fetchAll(PDO::FETCH_ASSOC) as $r)
    echo sprintf("  %-25s %-30s null:%-4s default:%s\n", $r['Field'], $r['Type'], $r['Null'], $r['Default']??'NULL');
echo "\n=== routes with /homes ===\n";
echo file_get_contents(dirname(__DIR__).'/routes/web.php');
