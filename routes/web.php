<?php

use App\Core\App;
use App\Core\Database;
use App\Controllers\AuthController;

/** @var App $router */
/** @var Database $db */

$authController = new AuthController($db);

// Authentication routes
$router->get('/register', fn() => $authController->ShowRegistrationForm());
$router->post('/register', fn() => $authController->handleRegister());

// Home page (placeholder)
$router->get('/', function () {
    echo '<h1>Blog CMS</h1><p>Welcome! <a href="/register">Register</a> or <a href="/login">Login</a></p>';
});