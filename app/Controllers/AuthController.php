<?php

namespace App\Controllers;

use App\Core\Database;
use App\Models\UserModel;

/**
 * AuthController menangani HTTP request untuk autentikasi.
 *
 * Di sprint ini hanya implementasi register.
 * Login/logout akan ditambahkan di Sprint 3.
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
    public function ShowRegistrationForm(): void
    {
        $pageTitle = 'Register';
        $errors = $_SESSION['register_errors'] ?? [];
        $oldInput = $_SESSION['register_old_input'] ?? [];

        //Clear flash data setelah dibaca
        unset($_SESSION['register_errors'], $_SESSION['register_old_input']);

        require __DIR__.'/../Views/pages/register.php';
    }

    /**
     * POST /register — Proses registrasi
     */
    public function handleRegister(): array
    {
        if(session_status() === PHP_SESSION_NONE){
            session_start();
        }

        $username = $_POST['username'] ?? '';
        $email    = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        $result = $this->userModel->register($username, $email, $password);

        if ($result['success']) {
            // Redirect ke halaman login dengan pesan sukses
            $_SESSION['flash_message'] = 'Registrasi berhasil! Silakan login.';
            
            return [
                'redirect' => '/login',
                'flash_key' =>'flash_message',
                'flash_value' => 'Registrasi berhasil! Silakan login.',
            ];
        }

        //Simpan errors dan old input ke session (flash)
        $_SESSION['register_errors'] = $result['errors'];
        $_SESSION['register_old_input'] = [
            'username' => $username,
            'email'    => $email,
        ];

         // Redirect back ke form (PRG pattern — Post/Redirect/Get)
        return [
            'redirect'    => '/register',
            'flash_key'   => 'register_errors',
            'flash_value' => $result['errors'],
        ];
    }

}
