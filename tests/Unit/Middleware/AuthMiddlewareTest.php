<?php

namespace Tests\Unit\Middleware;

use App\Core\SessionHelper;
use App\Middleware\AuthMiddleware;
use Tests\TestCase;

class AuthMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SessionHelper::start();
    }

    protected function tearDown(): void
    {
        // Cleanup session state agar test berikutnya tidak terpengaruh.
        //
        // PENTING: session_regenerate_id(true) di SessionHelper::login()
        // bisa merusak internal session handler di CLI/PHPUnit.
        // Setelah regenerate, $_SESSION bisa gagal ditulis secara silent
        // karena PHP kehilangan referensi ke storage yang benar.
        //
        // Solusi: tutup session, lalu buka ulang agar handler fresh.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        // Bersihkan superglobals
        unset(
            $_SESSION['user_id'],
            $_SESSION['username'],
            $_SESSION['email'],
            $_SESSION['_flash'],
            $_SESSION['_csrf_token']
        );

        parent::tearDown();
    }


    // ──────────────────────────────────────────
    // TEST 1: Guest Diredirect ke Login
    // ──────────────────────────────────────────
    public function test_guest_is_redirected_to_login(): void
    {
        // Pastikan tidak ada user di session
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['email']);

        $result = AuthMiddleware::handle();

        $this->assertNotNull($result);
        $this->assertEquals('/login', $result['redirect']);
    }

    // ──────────────────────────────────────────
    // TEST 2: Authenticated User Dibiarkan Lewat
    // ──────────────────────────────────────────
    public function test_authenticated_user_passes_through(): void
    {
        // Simulate logged-in state
        SessionHelper::login([
            'id' => 1,
            'username' => 'authorized_user',
            'email' => 'auth@example.com',
        ]);

        $result = AuthMiddleware::handle();

        $this->assertNull($result); // null = authorized
    }

    // ──────────────────────────────────────────
    // TEST 3: Guest Mendapatkan Flash Message
    // ──────────────────────────────────────────
    public function test_guest_receives_flash_message(): void
    {
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['email']);

        AuthMiddleware::handle();

        $this->assertTrue(SessionHelper::hasFlash('flash_message'));
    }

}
