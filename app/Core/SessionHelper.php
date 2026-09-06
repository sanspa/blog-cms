<?php

namespace App\Core;

/**
 * SessionHelper mengenkapsulasi operasi session.
 *
 * Security features:
 * - Session regeneration setelah login (mencegah session fixation)
 * - Secure cookie parameters
 * - Flash message support
 * - CSRF token management
 */
class SessionHelper
{
    /**
     * Pastikan session sudah dimulai dengan konfigurasi aman.
     */
     public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $appEnv = getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? 'production');
            $isProduction = $appEnv === 'production';
            // Set secure cookie parameters SEBELUM session_start
            session_set_cookie_params([
                'lifetime' => 0,          // Session cookie (hilang saat browser tutup)
                'path'     => '/',
                'domain'   => '',
                'secure'   =>  $isProduction,       // Set true di production (HTTPS)
                'httponly'  => true,       // Cegah JavaScript akses cookie
                'samesite' => 'Lax',      // Proteksi CSRF cross-site
            ]);

            session_start();
        }
    }

    /**
     * Regenerate session ID setelah login.
     * Mencegah session fixation attack.
     */
    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true); // true = hapus session lama
        }
    }

    /**
     * Set flash message (sekali baca).
     */
    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }

    /**
     * Ambil dan hapus flash message.
     */
    public static function getFlash(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    /**
     * Cek apakah ada flash message.
     */
    public static function hasFlash(string $key): bool
    {
        return isset($_SESSION['_flash'][$key]);
    }

    /**
     * Generate CSRF token dan simpan di session.
     */
    public static function generateCsrfToken(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }

    /**
     * Validasi CSRF token dari request.
     */
    public static function validateCsrfToken(?string $token): bool
    {
        if (empty($token) || empty($_SESSION['_csrf_token'])) {
            return false;
        }

        return hash_equals($_SESSION['_csrf_token'], $token);
    }

    /**
     * Destroy session sepenuhnya (logout).
     */
    public static function destroy(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];

            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }

            session_destroy();
        }
    }

    /**
     * Set user sebagai authenticated.
     */
    public static function login(array $user): void
    {
        self::regenerate();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
    }

    /**
     * Cek apakah user sedang login.
     */
    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    /**
     * Ambil data user yang sedang login.
     *
     * @return array|null Data user atau null jika belum login
     */
    public static function currentUser(): ?array
    {
        if (!self::isAuthenticated()) {
            return null;
        }

        return [
            'id'       => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'email'    => $_SESSION['email'],
        ];
    }  
    
     /**
     * Logout: hapus semua session data dan destroy.
     */
    public static function logout(): void
    {
        self::destroy();
    }

}