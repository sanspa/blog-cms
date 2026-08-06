<?php

namespace Tests;

use App\Core\Database;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

/**
 * Test suite untuk class Database
 *
 * Test ini menggunakan database terpisah (blog_cms_test)
 * agar tidak mengganggu data production.
 *
 * Pattern: Arrange → Act → Assert (AAA)
 */
class DatabaseTest extends TestCase
{
    private Database $db;
    private array $testConfig;

    protected function setUp(): void
    {
        //Load config and override dengan test database
        $config = require __DIR__ . '/../config/database.php';

        $this->testConfig = [
            'host'    => $config['host'],
            'port'    => $config['port'],
            'name'    => $config['test']['name'],
            'user'    => $config['user'],
            'pass'    => $config['pass'],
            'charset' => $config['charset'],
        ];

        $this->db = new Database($this->testConfig);
    }

    protected function tearDown(): void
    {
        //Selalu bersihkan koneksi setelah setiap test
        $this->db->disconnect();
    }

    // ──────────────────────────────────────────
    // TEST 1: Tes Koneksi
    // ──────────────────────────────────────────
    public function test_connect_returns_pdo_instance(): void
    {
        $connection = $this->db->connect();

        //Assert
        $this->assertInstanceOf(PDO::class, $connection);
        $this->assertTrue($this->db->isConnected());
    }

    // ──────────────────────────────────────────
    // TEST 2: Koneksi Gagal dengan Config Buruk
    // ──────────────────────────────────────────
    public function test_connect_throws_exception_with_invalid_credential(): void
    {
        //Arrange  - config with uncorrect password
        $badConfig = array_merge($this->testConfig, [
            'user' => 'invalid_user_xxx',
            'pass' => 'invalid_pass_xxx',
        ]);
        $db = new Database($badConfig);

        //Act & assert
        $this->expectException(PDOException::class);
        $db->connect();
    }

    // ──────────────────────────────────────────
    // TEST 3: Disconnect Bekerja dengan Benar
    // ──────────────────────────────────────────
    public function test_disconnect_closes_connection():void
    {
        //Arrange - make sure there is an active connection
        $this->db->connect();
        $this->assertTrue($this->db->isConnected());

        //Act
        $this->db->disconnect();

        //Assert
        $this->assertFalse($this->db->isConnected());
    }

    // ──────────────────────────────────────────
    // TEST 4: Query Sederhana (SELECT 1)
    // ──────────────────────────────────────────
    public function test_query_execute_simple_select(): void
    {
        //Act
        $result = $this->db->fetchColumn('SELECT 1 + 1');

        //Assert
        $this->assertEquals(2,$result);
    }

    // ──────────────────────────────────────────
    // TEST 5: Prepared Statement dengan Parameter
    // ──────────────────────────────────────────
    public function test_query_with_prepared_statement(): void
    {
        //Arange
        $value1 = 10;
        $value2 = 20;

        //Act - using prepared statement (against SQL injection)
        $result = $this->db->fetchColumn(
            'SELECT ? + ?', [$value1, $value2]
        );

        //Assert
        $this->assertEquals(30, $result);
    }

     // ──────────────────────────────────────────
    // TEST 6: Insert, Select, dan Cleanup
    // ──────────────────────────────────────────
    public function test_insert_and_fetch_data(): void
    {
        //Arrange - buat tabel sementara  untuk test
        $this->db->query('
           CREATE TABLE IF NOT EXISTS test_items (
           id INT AUTO_INCREMENT PRIMARY KEY,
           name VARCHAR(100) NOT NULL,
           created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)
        ');

        //Act - insert data
        $id = $this->db->insert('test_items', ['name' => 'Test Item']);

        //Assert - insert success and return ID
        $this->assertNotEmpty($id);

        //Act - fetch data just inserted
        $item = $this->db->fetchOne(
            'SELECT * FROM test_items WHERE id = ?', [$id]
        );

        //Assert - data matched
        $this->assertIsArray($item);
        $this->assertEquals('Test Item', $item['name']);

        //Cleanup - delete tabel test so that we can repeat the test
        $this->db->query('DROP TABLE IF EXISTS test_items');
    }

     // ──────────────────────────────────────────
    // TEST 7: Koneksi Singleton (Re-use Connection)
    // ──────────────────────────────────────────
    public function test_connect_returns_same_connection(): void
    {
        // Act — connect dua kali
        $conn1 = $this->db->connect();
        $conn2 = $this->db->connect();

        // Assert — harus instance yang sama (tidak bikin koneksi baru)
        $this->assertSame($conn1, $conn2);
    }



}