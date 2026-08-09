<?php

use App\Core\App;
use App\Core\Database;
use App\Controllers\AuthController;
use App\Core\SessionHelper;
use App\Middleware\AuthMiddleware;

/** @var App $router */
/** @var Database $db */

SessionHelper::start();

$authController = new AuthController($db);

// ──────────────────────────────────────────
// Public Routes (tidak butuh auth)
// ──────────────────────────────────────────

// Home page
$router->get('/', function () {
    $pageTitle = 'Blog CMS';
    $flashMessage = SessionHelper::getFlash('flash_message');
    echo '<h1>Blog CMS</h1>';
    if ($flashMessage) {
        echo '<div class="flash">' . htmlspecialchars($flashMessage) . '</div>';
    }
    echo '<p>Welcome! <a href="/register">Register</a> or <a href="/login">Login</a></p>';
});

// Registration
$router->get('/register', fn() => $authController->showRegisterForm());
$router->post('/register', function() use ($authController){
    $result = $authController->handleRegister();
    header('Location: ' . $result['redirect']);
    exit;
});

// Login
$router->get('/login', fn() => $authController->showLoginForm());
$router->post('/login', function () use ($authController) {
    $result = $authController->handleLogin();
    header('Location: ' . $result['redirect']);
    exit;
});

// Logout (POST only — mencegah CSRF via GET link)
$router->post('/logout', function () use ($authController) {
    $result = $authController->handleLogout();
    header('Location: ' . $result['redirect']);
    exit;
});


// ──────────────────────────────────────────
// Protected Routes (butuh auth — pakai middleware)
// ──────────────────────────────────────────

// Dashboard placeholder
$router->get('/dashboard', function () {
    $pageTitle = 'Dashboard';
    $user = SessionHelper::currentUser();
    $flashMessage = SessionHelper::getFlash('flash_message');

    ob_start();
    ?>
    <h1>Dashboard</h1>
    <?php if ($flashMessage): ?>
        <div class="flash"><?= htmlspecialchars($flashMessage) ?></div>
    <?php endif; ?>
    <p>Selamat datang, <?= htmlspecialchars($user['username'] ?? 'User') ?>!</p>
    <p>Halaman dashboard akan dikembangkan di Sprint 4 (CRUD Posts).</p>
    <?php
    $content = ob_get_clean();
    require __DIR__ . '/../app/Views/layouts/main.php';
}, [AuthMiddleware::class]);


