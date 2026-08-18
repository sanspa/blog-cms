<?php

namespace App\Middleware;

use App\Core\SessionHelper;

/**
 * AuthMiddleware memproteksi route yang membutuhkan autentikasi.
 *
 * Usage di routes/web.php:
 *   $router->get('/dashboard', [AuthMiddleware::class, 'handle'], function () { ... });
 *
 * Atau via Router helper:
 *   $router->group(['middleware' => 'auth'], function ($router) { ... });
 */
class AuthMiddleware
{
    /**
     * Handle request — cek apakah user authenticated.
     *
     * @return array|null Null jika authorized, array redirect jika tidak
     */
    public static function handle(mixed ...$routeParams): ?array
    {
        SessionHelper::start();

        if(!SessionHelper::isAuthenticated()) {
            SessionHelper::flash('flash_message', 'Silakan login terlebih dahulu');
            return ['redirect' => '/login'];
        }

        return null;
    }
}