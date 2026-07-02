<?php
namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

class Database {
    private static ?Database $instance = null;
    private PDO $pdo;

    private function __construct() {
        $host     = $_ENV['DB_HOST']     ?? '127.0.0.1';
        $port     = $_ENV['DB_PORT']     ?? '3306';
        $dbname   = $_ENV['DB_DATABASE'] ?? 'kindfund_erp';
        $username = $_ENV['DB_USERNAME'] ?? 'root';
        $password = $_ENV['DB_PASSWORD'] ?? '';

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ];

        try {
            $this->pdo = new PDO($dsn, $username, $password, $options);
        } catch (PDOException $e) {
            error_log("DB Connection failed: " . $e->getMessage());
            throw new RuntimeException("Database connection failed. Please check configuration.");
        }
    }

    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getPDO(): PDO {
        return $this->pdo;
    }

    public function query(string $sql, array $params = []): \PDOStatement {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (\PDOException $e) {
            // Log with sanitized query (no param values in log)
            error_log('[DB ERROR] ' . $e->getMessage() . ' | Query: ' . preg_replace('/\s+/', ' ', substr($sql, 0, 200)));
            throw $e;
        }
    }

    public function fetchAll(string $sql, array $params = []): array {
        return $this->query($sql, $params)->fetchAll();
    }

    public function fetchOne(string $sql, array $params = []): array|false {
        return $this->query($sql, $params)->fetch();
    }

    public function fetchColumn(string $sql, array $params = []): mixed {
        return $this->query($sql, $params)->fetchColumn();
    }

    public function insert(string $table, array $data): int|string {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_map(fn($k) => ":$k", array_keys($data)));
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $this->query($sql, $data);
        return $this->pdo->lastInsertId();
    }

    public function update(string $table, array $data, array $where): int {
        $set   = implode(', ', array_map(fn($k) => "{$k} = :{$k}", array_keys($data)));
        $cond  = implode(' AND ', array_map(fn($k) => "{$k} = :where_{$k}", array_keys($where)));
        $params = $data;
        foreach ($where as $k => $v) { $params["where_{$k}"] = $v; }
        $sql   = "UPDATE {$table} SET {$set} WHERE {$cond}";
        $stmt  = $this->query($sql, $params);
        return $stmt->rowCount();
    }

    public function delete(string $table, array $where): int {
        $cond  = implode(' AND ', array_map(fn($k) => "{$k} = :{$k}", array_keys($where)));
        $stmt  = $this->query("DELETE FROM {$table} WHERE {$cond}", $where);
        return $stmt->rowCount();
    }

    public function beginTransaction(): void { $this->pdo->beginTransaction(); }
    public function commit(): void           { $this->pdo->commit(); }
    public function rollback(): void         { $this->pdo->rollBack(); }

    /**
     * Run a callable inside a transaction.
     * Automatically commits on success, rolls back on any exception.
     */
    public function transaction(callable $fn): mixed {
        $this->beginTransaction();
        try {
            $result = $fn($this);
            $this->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function lastInsertId(): string { return $this->pdo->lastInsertId(); }

    private function __clone() {}
}
