<?php

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;

/**
 * Database class menggunakan PDO (PHP Data Objects)
 *
 * Kenapa PDO dan bukan mysqli?
 * - Support multiple database engines (MySQL, PostgreSQL, SQLite)
 * - Prepared statements yang lebih konsisten
 * - OOP interface yang lebih clean
 * - Industry standard di framework modern
 */

class Database
{
    private ?PDO $connection = null;
    private array $config;

    public function __construct(array $config){
        $this->config = $config;
    }

    /**
     * Membuat koneksi ke database
     * Menggunakan lazy connection — hanya connect saat dibutuhkan
     */

    public function connect(): PDO
    {
        if($this->connection !== null){
            return $this->connection;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $this->config['host'],
            $this->config['port'],
            $this->config['name'],
            $this->config['charset'] ?? 'utf8mb4'
        );

        try {
            $this->connection = new PDO($dsn, $this->config['user'], $this->config['pass'], [
                PDO::ATTR_ERRMODE =>PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            
        } catch (PDOException $e) {
            throw new PDOException(
                'Database connection failed: '. $e->getMessage(),
                (int) $e->getCode()
            );
        }

        return $this->connection;
    } 

    /**
     * Menutup koneksi database
     */
    public function disconnect(): void
    {
        $this->connection = null;
    }

    /**
     * Cek apakah koneksi aktiv
     */
    public function isConnected(): bool
    {
        return $this->connection !== null;
    }

    /**
     * Eksekusi query dengan prepared statement
     * Ini method yang paling sering dipakai — aman dari SQL injection
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        $pdo = $this->connect();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Ambil satu bariss hasil
     */
    public function fetchOne(string $sql, array $params = []): array|false
    {
        return $this->query($sql,$params)->fetch();
    }

    /**
     * Ambil semua baris hasil
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * ambil nilai tunggal (misal: COUNT)
     */
    public function fetchColumn(string $sql, array $params = []): mixed
    {
        return $this->query($sql, $params)->fetchColumn();
    }

    /**
     * Insert data dan return id yang diinsert-kan
     */
    public function insert(string $table, array $data): string
    {
        $column = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $sql = "INSERT INTO {$table} ({$column}) VALUES ($placeholders)";

        $this->query($sql, array_values($data));

        return $this->connect()->lastInsertId();
    }

    /**
     * Update data dan return jumlah baris yang terpengaruh
     */
    public function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $setParts = [];
        foreach (array_keys($data) as $column) {
            $setParts[] = "{$column} = ?";
        }
        $set = implode(', ', $setParts);

        $sql = "UPDATE {$table} SET {$set} WHERE {$where}";
        $stmt = $this->query($sql, array_merge(array_values($data), $whereParams));

        return $stmt->rowCount();
    }

    /**
     * Delete data dan return jumlah baris yang terpengaruh
     */
    public function delete(string $table, string $where, array $params = []): int
    {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        $stmt = $this->query($sql, $params);

        return $stmt->rowCount();
    }

    /**
     * Mendapatkan konfigurasi database
     */
    public function getConfig(): array
    {
        return $this->config;
    }
}

