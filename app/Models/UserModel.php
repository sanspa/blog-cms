<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;


/**
 * UserModel menangani semua operasi terkait user.
 *
 * Security notes:
 * - Password SELALU di-hash dengan bcrypt sebelum disimpan
 * - Semua query menggunakan prepared statements (anti SQL injection)
 * - Validasi dilakukan SEBELUM interaksi database
 */

class UserModel
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Registrasi user baru.
     *
     * @return array ['success' => bool, 'user_id' => int|null, 'errors' => array]
     */
    public function register(string $username, string $email, string $password): array
    {
        // 1. Validasi input
        $errors = $this->validateRegistration($username, $email, $password);
        if (!empty($errors)) {
            return ['success' => false, 'user_id' => null, 'errors' => $errors];
        }

        // 2. Cek duplikasi email dan username
        if ($this->findByEmail($email)) {
            $errors[] = 'Email sudah terdaftar';
        }
        if ($this->findByUsername($username)) {
            $errors[] = 'Username sudah digunakan';
        }
        if (!empty($errors)) {
            return ['success' => false, 'user_id' => null, 'errors' => $errors];
        }

        // 3. Hash password dengan bcrypt (cost 12)
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        // 4. Insert ke database menggunakan prepared statement
        $userId = $this->db->insert('users', [
            'username'      => $username,
            'email'         => $email,
            'password_hash' => $passwordHash,
        ]);

        return ['success' => true, 'user_id' => (int) $userId, 'errors' => []];
    }

    /**
     * Validasi input registrasi.
     *
     * @return array List error messages (empty = valid)
     */
    public function validateRegistration(string $username, string $email, string $password): array
    {
        $errors = [];

        // Username validation
        $username = trim($username);
        if (empty($username)) {
            $errors[] = 'Username wajib diisi';
        } elseif (strlen($username) < 3) {
            $errors[] = 'Username minimal 3 karakter';
        } elseif (strlen($username) > 50) {
            $errors[] = 'Username maksimal 50 karakter';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $errors[] = 'Username hanya boleh huruf, angka, dan underscore';
        }

        // Email validation
        $email = trim($email);
        if (empty($email)) {
            $errors[] = 'Email wajib diisi';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid';
        } elseif (strlen($email) > 255) {
            $errors[] = 'Email maksimal 255 karakter';
        }

        // Password validation
        if (empty($password)) {
            $errors[] = 'Password wajib diisi';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password minimal 8 karakter';
        } elseif (strlen($password) > 128) {
            $errors[] = 'Password maksimal 128 karakter';
        }

        return $errors;
    }

    /**
     * Cari user berdasarkan email.
     *
     * @return array|false User data atau false jika tidak ditemukan
     */
    public function findByEmail(string $email): array|false
    {
        return $this->db->fetchOne(
            'SELECT * FROM users WHERE email = ?',
            [trim($email)]
        );
    }

    /**
     * Cari user berdasarkan username.
     *
     * @return array|false User data atau false jika tidak ditemukan
     */
    public function findByUsername(string $username): array|false
    {
        return $this->db->fetchOne(
            'SELECT * FROM users WHERE username = ?',
            [trim($username)]
        );
    }

    /**
     * Cari user berdasarkan ID.
     *
     * @return array|false User data atau false jika tidak ditemukan
     */
    public function findById(int $id): array|false
    {
        return $this->db->fetchOne(
            'SELECT * FROM users WHERE id = ?',
            [$id]
        );
    }

    /**
     * Verifikasi password terhadap hash yang tersimpan.
     */
    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Verifikasi kredensial login
     * 
     * @return array/false User data jika valid, false jika invalid
     */
    public function verifyCredentials(string $email, string $password): array|false
    {
        $user = $this->findByEmail($email);

        if ($user === false) {
            return false;
        }

        if (!$this->verifyPassword($password, $user['password_hash'])) {
            return false;
        }

        return $user;
    }
}