<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\SessionHelper;
use App\Models\UserModel;

/**
 * AuthController menangani HTTP request untuk autentikasi.
 *
 * Semua method action return array agar testable tanpa header()/exit.
 * Route handler di web.php yang menangani HTTP side effects.
 */
class AuthController
{
    private UserModel $userModel;

    public function __construct(Database $db)
    {
        $this->userModel = new UserModel($db);
    }

    /**
     * GET /register — Tampilkan form registrasi
     */
    public function showRegisterForm(): void
    {

        $pageTitle = 'Register';
        $csrfToken = SessionHelper::generateCsrfToken();
        $errors = SessionHelper::getFlash('register_errors', []);
        $oldInput = SessionHelper::getFlash('register_old_input', []);
        $flashMessage = SessionHelper::getFlash('flas_message');

        require __DIR__ . '/../Views/pages/register.php';
    }

    /**
     * POST /register — Proses registrasi
     *
     * @return array ['redirect' => string]
     */
    public function handleRegister(): array
    {
        SessionHelper::start();

        //Validasi CSRF
        $csrfToken = $_POST['_csrf_token'] ?? '';
        if (!SessionHelper::validateCsrfToken($csrfToken)) {
            SessionHelper::flash('register_errors', ['Token CSRF tidak valid. Silakan coba lagi.']);
            return ['redirect' => '/register'];
        }

        $username = $_POST['username'] ?? '';
        $email    = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        $result = $this->userModel->register($username, $email, $password);

        if ($result['success']) {
            SessionHelper::flash('flash_message', 'Registrasi berhasil! Silakan login.');
            return ['redirect' => '/login'];
        }

        SessionHelper::flash('register_errors', $result['errors']);
        SessionHelper::flash('register_old_input', [
            'username' => $username,
            'email'    => $email,
        ]);

        return ['redirect' => '/register'];
    }

    /**
     * GET /login - Tampilkan form login
     */
    public function showLoginForm(): void
    {
        $pageTitle = 'Login';
        $errors = SessionHelper::getFlash('login_errors', []);
        $oldInput = SessionHelper::getFlash('login_old_input', []);
        $flashMessage = SessionHelper::getFlash('flash_message');
        $csrfToken = SessionHelper::generateCsrfToken();

        require __DIR__ . '/../Views/pages/login.php';
    }

    /**
     * POST /login — Proses login
     *
     * @return array ['redirect' => string]
     */
    public function handleLogin(): array
    {
        SessionHelper::start();

        // Validasi CSRF
        $csrfToken = $_POST['_csrf_token'] ?? '';
        if (!SessionHelper::validateCsrfToken($csrfToken)) {
            SessionHelper::flash('login_errors', ['Token CSRF tidak valid. Silakan coba lagi.']);
            return ['redirect' => '/login'];
        }

        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Validasi dasar
        if (empty($email) || empty($password)) {
            SessionHelper::flash('login_errors', ['Email dan password wajib diisi.']);
            SessionHelper::flash('login_old_input', ['email' => $email]);
            return ['redirect' => '/login'];
        }

        // Verifikasi kredensial
        $user = $this->userModel->verifyCredentials($email, $password);

        if ($user === false) {
            // Generic error message — jangan beri tahu apakah email/password yang salah
            SessionHelper::flash('login_errors', ['Email atau password salah.']);
            SessionHelper::flash('login_old_input', ['email' => $email]);
            unset($_SESSION['user_id']);
            unset($_SESSION['username']);

            return ['redirect' => '/login'];
        }

        // Login berhasil — set session dan regenerate ID
        SessionHelper::login($user);
        SessionHelper::flash('flash_message', 'Selamat datang, ' . htmlspecialchars($user['username']) . '!');

        return ['redirect' => '/dashboard'];
    }

    /**
     * POST /logout — Proses logout
     *
     * @return array ['redirect' => string]
     */
    public function handleLogout(): array
    {
        SessionHelper::start();

        SessionHelper::logout();

        // Start new session untuk flash message setelah destroy
        SessionHelper::start();
        SessionHelper::flash('flash_message', 'Anda telah logout.');

        return ['redirect' => '/login'];
    }
}
