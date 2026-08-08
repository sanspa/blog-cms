<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Database;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

/**
 * Base TestCase untuk semua integration test.
 *
 * Setiap test method dibungkus dalam database transaction
 * yang otomatis di-rollback setelah test selesai.
 */
abstract class TestCase extends PHPUnitTestCase
{
    protected Database $db;

    protected function setUp(): void
    {
        parent::setUp();

        $config = require __DIR__ . '/../config/database.php';

        $this->db = new Database([
            'host'    => $config['host'],
            'port'    => $config['port'],
            'name'    => $config['test']['name'],
            'user'    => $config['user'],
            'pass'    => $config['pass'],
            'charset' => $config['charset'],
        ]);

        // Mulai transaction — akan di-rollback di tearDown
        $this->db->connect()->beginTransaction();
    }

    protected function tearDown(): void
    {
        // Rollback transaction — semua perubahan data test dihapus
        if ($this->db->isConnected()) {
            $pdo = $this->db->connect();
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->db->disconnect();
        }

        parent::tearDown();
    }
}