<?php

namespace Tests\Integration;

use App\Controllers\AuthController;
use App\Core\SessionHelper;
use App\Models\UserModel;
use Tests\TestCase;

/**
 * Integration test untuk login dan logout flow.
 */
class LoginFlowTest extends TestCase
{
    private AuthController $controller;
    private UserModel $userModel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new AuthController($this->db);
        $this->userModel = new UserModel($this->db);

        //Start session untuk test
        SessionHelper::start();

        //Generate CSRF token untuk test
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    protected function tearDown(): void
    {
        //Cleanup superglobals
        unset($_POST['email'],$_POST['password'], $_POST['_csrf_token']);
        // Cleanup session state agar test berikutnya tidak terpengaruh
        // (test_login_succeeds set user_id via SessionHelper::login,
        //  tanpa cleanup ini test berikutnya akan membaca isAuthenticated() = true)
        unset(
            $_SESSION['user_id'],
            $_SESSION['username'],
            $_SESSION['email'],
            $_SESSION['_flash']
        );
        parent::tearDown();
    
    }

    // ──────────────────────────────────────────
    // TEST 1: Login Berhasil dengan Kredensial Valid
    // ──────────────────────────────────────────
    public function test_login_succeeds_with_valid_credentials(): void
    {
        // Arrange — buat user dulu
        $this->userModel->register('login_tester', 'logintest@example.com', 'ValidPass123');

        $_POST['email'] = 'logintest@example.com';
        $_POST['password'] = 'ValidPass123';
        $_POST['_csrf_token'] = $_SESSION['_csrf_token'];

        // Act
        $result = $this->controller->handleLogin();

        // Assert — redirect ke dashboard
        $this->assertEquals('/dashboard', $result['redirect']);

        // Assert — session ter-set
        $this->assertTrue(SessionHelper::isAuthenticated());
        $this->assertEquals('login_tester', $_SESSION['username']);
    }

    // ──────────────────────────────────────────
    // TEST 2: Login Gagal dengan Password Salah
    // ──────────────────────────────────────────
    public function test_login_fails_with_wrong_password(): void
    {
        // Arrange
        $this->userModel->register('login_tester2', 'logintest2@example.com', 'ValidPass123');

        $_POST['email'] = 'logintest2@example.com';
        $_POST['password'] = 'WrongPassword999';
        $_POST['_csrf_token'] = $_SESSION['_csrf_token'];

        // Act
        $result = $this->controller->handleLogin();

        // Assert — redirect back ke login
        $this->assertEquals('/login', $result['redirect']);

        // Assert — user TIDAK authenticated
        $this->assertFalse(SessionHelper::isAuthenticated());

        // Assert — error tersimpan di flash
        $this->assertTrue(SessionHelper::hasFlash('login_errors'));
    }

    // ──────────────────────────────────────────
    // TEST 3: Login Gagal dengan Email Tidak Ada
    // ──────────────────────────────────────────
    public function test_login_fails_with_nonexistent_email(): void
    {
        $_POST['email'] = 'nobody@example.com';
        $_POST['password'] = 'AnyPassword123';
        $_POST['_csrf_token'] = $_SESSION['_csrf_token'];

        $result = $this->controller->handleLogin();

        $this->assertEquals('/login', $result['redirect']);
        $this->assertFalse(SessionHelper::isAuthenticated());
    }


    // ──────────────────────────────────────────
    // TEST 4: Logout Menghapus Session
    // ──────────────────────────────────────────
    public function test_logout_destroys_session(): void
    {
        // Arrange — simulate logged-in state
        SessionHelper::login([
            'id' => 999,
            'username' => 'temp_user',
            'email' => 'temp@example.com',
        ]);
        $this->assertTrue(SessionHelper::isAuthenticated());

        // Act
        $result = $this->controller->handleLogout();

        // Assert — redirect ke login
        $this->assertEquals('/login', $result['redirect']);

        // Re-start session (handleLogout sudah destroy, tapi kita cek flash)
        SessionHelper::start();

        // Assert — flash message ada
        $this->assertTrue(SessionHelper::hasFlash('flash_message'));
    }

    // ──────────────────────────────────────────
    // TEST 5: Login Ditolak Tanpa CSRF Token
    // ──────────────────────────────────────────
    public function test_login_rejected_without_csrf_token(): void
    {
        // Arrange
        $this->userModel->register('csrf_tester', 'csrf@example.com', 'ValidPass123');

        $_POST['email'] = 'csrf@example.com';
        $_POST['password'] = 'ValidPass123';
        // Sengaja TIDAK set _csrf_token

        // Act
        $result = $this->controller->handleLogin();

        // Assert — redirect back, tidak login
        $this->assertEquals('/login', $result['redirect']);
        $this->assertFalse(SessionHelper::isAuthenticated());
    }
}