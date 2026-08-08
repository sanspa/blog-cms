<?php

namespace Tests\Unit\Models;

use App\Models\UserModel;
use Tests\TestCase;

/**
 * Unit test untuk UserModel.
 * Mewarisi TestCase yang menyediakan transaction rollback otomatis.
 */
class UserModelTest extends TestCase
{
     private UserModel $userModel;    
     
   
    protected function setUp(): void
    {
        parent::setUp();
        $this->userModel = new UserModel($this->db);
    }

    // ──────────────────────────────────────────
    // TEST 1: Registrasi Berhasil
    // ──────────────────────────────────────────
    public function test_register_creates_user_successfully(): void
    {
        $result = $this->userModel->register('john_doe', 'john@example.com', 'SecurePass123');

        $this->assertTrue($result['success']);
        $this->assertNotNull($result['user_id']);
        $this->assertEmpty($result['errors']);

        // Verify data tersimpan di database
        $user = $this->userModel->findById($result['user_id']);
        $this->assertIsArray($user);
        $this->assertEquals('john_doe', $user['username']);
        $this->assertEquals('john@example.com', $user['email']);
    }

    // ──────────────────────────────────────────
    // TEST 2: Password Disimpan sebagai Hash (bukan plaintext)
    // ──────────────────────────────────────────
    public function test_register_stores_bcrypt_hash_not_plaintext(): void
    {
        $result = $this->userModel->register('jane_doe', 'jane@example.com', 'MySecretPass99');

        $user = $this->userModel->findById($result['user_id']);

        // Password hash TIDAK BOLEH sama dengan plaintext
        $this->assertNotEquals('MySecretPass99', $user['password_hash']);

        // Harus valid bcrypt hash (dimulai dengan $2y$)
        $this->assertStringStartsWith('$2y$', $user['password_hash']);

        // Dan harus bisa diverifikasi
        $this->assertTrue($this->userModel->verifyPassword('MySecretPass99', $user['password_hash']));
    }

     // ──────────────────────────────────────────
    // TEST 3: Validasi Menolak Input Kosong
    // ──────────────────────────────────────────
    public function test_register_fails_with_empty_input(): void
    {
        $result = $this->userModel->register('', '', '');

        $this->assertFalse($result['success']);
        $this->assertNull($result['user_id']);
        $this->assertNotEmpty($result['errors']);
        $this->assertContains('Username wajib diisi', $result['errors']);
        $this->assertContains('Email wajib diisi', $result['errors']);
        $this->assertContains('Password wajib diisi', $result['errors']);
    }

    // ──────────────────────────────────────────
    // TEST 4: Validasi Menolak Email Tidak Valid
    // ──────────────────────────────────────────
    public function test_register_fails_with_invalid_email(): void
    {
        $result = $this->userModel->register('valid_user', 'not-an-email', 'SecurePass123');

        $this->assertFalse($result['success']);
        $this->assertContains('Format email tidak valid', $result['errors']);
    }

     // ──────────────────────────────────────────
    // TEST 5: Validasi Menolak Password Terlalu Pendek
    // ──────────────────────────────────────────
    public function test_register_fails_with_short_password(): void
    {
        $result = $this->userModel->register('valid_user', 'valid@email.com', 'Short1');

        $this->assertFalse($result['success']);
        $this->assertContains('Password minimal 8 karakter', $result['errors']);
    }

    // ──────────────────────────────────────────
    // TEST 6: Duplicate Email Ditolak
    // ──────────────────────────────────────────
    public function test_register_fails_with_duplicate_email(): void
    {
        // Arrange — buat user pertama
        $this->userModel->register('user_one', 'duplicate@example.com', 'SecurePass123');

        // Act — coba daftar dengan email yang sama
        $result = $this->userModel->register('user_two', 'duplicate@example.com', 'SecurePass456');

        // Assert
        $this->assertFalse($result['success']);
        $this->assertContains('Email sudah terdaftar', $result['errors']);
    }

     // ──────────────────────────────────────────
    // TEST 7: Duplicate Username Ditolak
    // ──────────────────────────────────────────
    public function test_register_fails_with_duplicate_username(): void
    {
        // Arrange
        $this->userModel->register('duplicate_user', 'first@example.com', 'SecurePass123');

        // Act
        $result = $this->userModel->register('duplicate_user', 'second@example.com', 'SecurePass456');

        // Assert
        $this->assertFalse($result['success']);
        $this->assertContains('Username sudah digunakan', $result['errors']);
    }

     // ──────────────────────────────────────────
    // TEST 8: findByEmail Returns False untuk User yang Tidak Ada
    // ──────────────────────────────────────────
    public function test_find_by_email_returns_false_when_not_found(): void
    {
        $result = $this->userModel->findByEmail('nonexistent@example.com');
        $this->assertFalse($result);
    }

     // ──────────────────────────────────────────
    // TEST 9: Username dengan Karakter Spesial Ditolak
    // ──────────────────────────────────────────
    public function test_register_fails_with_special_characters_in_username(): void
    {
        $result = $this->userModel->register('user@name!', 'valid@email.com', 'SecurePass123');

        $this->assertFalse($result['success']);
        $this->assertContains('Username hanya boleh huruf, angka, dan underscore', $result['errors']);
    }


    // ──────────────────────────────────────────
    // TEST 10: verifyCredentials Berhasil dengan Kredensial Valid
    // ──────────────────────────────────────────
    public function test_verify_credentials_return_user_with_valid_credentials(): void
    {
        $this->userModel->register('login_user', 'login@example.com', 'CorrectPass123');

        //Act
        $user = $this->userModel->verifyCredentials('login@example.com', 'CorrectPass123');

        //Assert
        $this->assertIsArray($user);
        $this->assertEquals('login_user', $user['username']);
        $this->assertEquals('login@example.com', $user['email']);

    }

    // ──────────────────────────────────────────
    // TEST 11: verifyCredentials Return False dengan Password Salah
    // ──────────────────────────────────────────
    public function test_verify_credentials_returns_false_with_wrong_password(): void
    {
        // Arrange
        $this->userModel->register('login_user2', 'login2@example.com', 'CorrectPass123');

        // Act
        $result = $this->userModel->verifyCredentials('login2@example.com', 'WrongPassword999');

        // Assert
        $this->assertFalse($result);
    }

    // ──────────────────────────────────────────
    // TEST 12: verifyCredentials Return False dengan Email Tidak Ada
    // ──────────────────────────────────────────
    public function test_verify_credentials_returns_false_with_nonexistent_email(): void
    {
        $result = $this->userModel->verifyCredentials('ghost@example.com', 'AnyPassword123');

        $this->assertFalse($result);
    }

    

}

