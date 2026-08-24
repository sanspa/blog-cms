<?php

use App\Core\App;
use App\Core\Database;
use App\Controllers\AuthController;
use App\Controllers\PostController;
use App\Core\SessionHelper;
use App\Middleware\AuthMiddleware;
use App\Middleware\AuthorMiddleware;
use App\Models\PostModel;

/** @var App $router */
/** @var Database $db */

SessionHelper::start();

$authController = new AuthController($db);
$postController = new PostController($db);
$postModel = new PostModel($db);
$authorMiddleware = new AuthorMiddleware($postModel);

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

//Blog - public listing & single post

$router->get('/blog', function () use ($postController, $router) {
    $result = $postController->publishedIndex();
    $router->render(
        $result['view'],
        $result['data']
    );
});

$router->get('/blog/{slug}',function(string $slug) use($postController,$router){
    $result = $postController->show($slug);

    //Handle redirect response
    if (isset($result['redirect'])){
        header('Location: '. $result['redirect']);
        exit;
    }
    $router->render(
        $result['view'],
        $result['data']
    );
});



// ──────────────────────────────────────────
// Protected Routes (butuh auth — pakai middleware)
// ──────────────────────────────────────────

// Dashboard placeholder
$router->get('/dashboard', function () use ($postController, $router) {
    $result = $postController->dashboard();

    $router->render(
        $result['view'],
        $result['data']
    );
   
}, [AuthMiddleware::class]);

// ──────────────────────────────────────────
// Post CRUD Routes (auth + author check)
// ──────────────────────────────────────────

// List all posts (author's own)
$router->get('/posts', function () use ($postController, $router) {
    $result = $postController->index();
    $router->render(
        $result['view'],
        $result['data']
    );
}, [AuthMiddleware::class]);

// Create form
$router->get('/posts/create', function () use ($postController, $router) {
    $result = $postController->create();
     $router->render(
        $result['view'],
        $result['data']
    );
}, [AuthMiddleware::class]);

// Store new post
$router->post('/posts', function () use ($postController, $router) {
    $result = $postController->store();

    if (isset($result['redirect'])) {
        header('Location: ' . $result['redirect']);
        exit;
    }

    // Validation failed — re-render form with errors
    $router->render(
        $result['view'],
        $result['data']
    );
}, [AuthMiddleware::class]);

// Edit form
$router->get('/posts/{id}/edit', function (int $id) use ($postController,$router) {
    $result = $postController->edit($id);

    if (isset($result['redirect'])) {
        header('Location: ' . $result['redirect']);
        exit;
    }

    $router->render(
        $result['view'],
        $result['data']
    );
}, [AuthMiddleware::class, $authorMiddleware]);

// Update post
$router->post('/posts/{id}', function (int $id) use ($postController, $router) {
    $result = $postController->update($id);

    if (isset($result['redirect'])) {
        header('Location: ' . $result['redirect']);
        exit;
    }

    // Validation failed — re-render edit form with errors
    $router->render(
        $result['view'],
        $result['data']
    );
}, [AuthMiddleware::class, $authorMiddleware]);

// Delete post
$router->post('/posts/{id}/delete', function (int $id) use ($postController) {
    $result = $postController->destroy($id);
    header('Location: ' . $result['redirect']);
    exit;
}, [AuthMiddleware::class, $authorMiddleware]);