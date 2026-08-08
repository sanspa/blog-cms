<?php

namespace Tests\Integration;

use App\Controllers\AuthController;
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
            session_start();
        }
    }

    // ──────────────────────────────────────────
    // TEST 1: Full Registration Flow via Controller
    // ──────────────────────────────────────────
    public function test_handle_register_creates_user_and_redirects(): void
    {
        // Arrange — simulate POST data
        $_POST['username'] = 'integration_user';
        $_POST['email'] = 'integration@example.com';
        $_POST['password'] = 'IntegrationPass123';
        $_SERVER['REQUEST_METHOD'] = 'POST';

        // Act — controller return array, tidak panggil header()/exit
        $result = $this->controller->handleRegister();
      

        // Assert — user tersimpan di database
        $user = $this->userModel->findByEmail('integration@example.com');
        $this->assertIsArray($user);
        $this->assertEquals('integration_user', $user['username']);

        // Assert — flash message tersimpan di session
        $this->assertArrayHasKey('flash_message', $_SESSION);
        $this->assertStringContainsString('berhasil', $_SESSION['flash_message']);

        // Cleanup superglobals
        unset($_POST['username'], $_POST['email'], $_POST['password']);

    }

    // ──────────────────────────────────────────
    // TEST 2: Failed Registration Stores Errors in Session
    // ──────────────────────────────────────────
    public function test_handle_register_stores_errors_on_validation_failure(): void
    {
        // Arrange — invalid data
        $_POST['username'] = '';
        $_POST['email'] = 'invalid';
        $_POST['password'] = 'short';
        $_SERVER['REQUEST_METHOD'] = 'POST';

       // Act — controller return array, tidak panggil header()/exit
        $result = $this->controller->handleRegister();

        // Assert — errors tersimpan di session
        $this->assertArrayHasKey('register_errors', $_SESSION);
        $this->assertNotEmpty($_SESSION['register_errors']);

        // Assert — old input tersimpan untuk repopulate form
        $this->assertArrayHasKey('register_old_input', $_SESSION);
        $this->assertEquals('invalid', $_SESSION['register_old_input']['email']);

        // Cleanup
        unset($_POST['username'], $_POST['email'], $_POST['password']);
    }
}