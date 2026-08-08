<?php

use App\Core\App;
use App\Core\Database;
use App\Controllers\AuthController;

/** @var App $router */
/** @var Database $db */

$authController = new AuthController($db);

// Authentication routes
$router->get('/register', fn() => $authController->ShowRegistrationForm());
$router->post('/register', function() use ($authController){
    $result = $authController->handleRegister();
    header('Location: ' . $result['redirect']);
    exit;
});

// Home page (placeholder)
$router->get('/', function () {
    echo '<h1>Blog CMS</h1><p>Welcome! Bolg CMS<a href="/register">Register</a> or <a href="/login">Login</a></p>';
});