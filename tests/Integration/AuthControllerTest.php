<?php

namespace Tests\Integration;

use App\Controllers\AuthController;
use App\Core\SessionHelper;
use App\Models\UserModel;
use Tests\TestCase;

/**
 * Integration test untuk AuthController.
 * Memverifikasi seluruh flow registration dari controller ke database.
 */
class AuthControllerTest extends TestCase
{
    private AuthController $controller;
    private UserModel $userModel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new AuthController($this->db);
        $this->userModel = new UserModel($this->db);

        //Start session untuk flash data
        if(session_status() === PHP_SESSION_NONE){
            SessionHelper::start();
        }
    }

    // ──────────────────────────────────────────
    // TEST 1: Full Registration Flow via Controller
    // ──────────────────────────────────────────
    public function test_handle_register_creates_user_and_redirects(): void
    {
        $_SESSION['_csrf_token'] = 'test-csrf-token';
        // Arrange — simulate POST data
        $_POST['username'] = 'integration_user';
        $_POST['email'] = 'integration@example.com';
        $_POST['password'] = 'IntegrationPass123';
        $_POST['_csrf_token'] = 'test-csrf-token';
        $_SERVER['REQUEST_METHOD'] = 'POST';

        // Act — controller return array, tidak panggil header()/exit
        $result = $this->controller->handleRegister();
      

        // Assert — user tersimpan di database
        $user = $this->userModel->findByEmail('integration@example.com');
        $this->assertIsArray($user);
        $this->assertEquals('integration_user', $user['username']);

        // Assert — flash message tersimpan di session
        $this->assertArrayHasKey('_flash', $_SESSION);
        $this->assertArrayHasKey('flash_message', $_SESSION['_flash']);
        $this->assertStringContainsString('berhasil', $_SESSION['_flash']['flash_message']);

        // Cleanup superglobals
        unset($_POST['username'], $_POST['email'], $_POST['password']);

    }

    // ──────────────────────────────────────────
    // TEST 2: Failed Registration Stores Errors in Session
    // ──────────────────────────────────────────
    public function test_handle_register_stores_errors_on_validation_failure(): void
    {
        // Arrange — invalid data

        $_SESSION['_csrf_token'] = 'test-csrf-token';
        $_POST['username'] = '';
        $_POST['email'] = 'invalid';
        $_POST['password'] = 'short';
        $_POST['_csrf_token'] = 'test-csrf-token';
        $_SERVER['REQUEST_METHOD'] = 'POST';

       // Act — controller return array, tidak panggil header()/exit
        $result = $this->controller->handleRegister();


        // Assert
        $this->assertArrayHasKey('_flash', $_SESSION);
        $this->assertArrayHasKey('register_errors', $_SESSION['_flash']);
        $this->assertNotEmpty($_SESSION['_flash']['register_errors']);

        $this->assertArrayHasKey('register_old_input', $_SESSION['_flash']);
        $this->assertEquals('invalid', $_SESSION['_flash']['register_old_input']['email']);

        // Cleanup
        unset($_POST['username'], $_POST['email'], $_POST['password']);
    }
}