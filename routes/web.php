<?php

use App\Core\App;
use App\Core\Database;
use App\Controllers\AuthController;
use App\Controllers\PostController;
use App\Core\SessionHelper;
use App\Middleware\AuthMiddleware;
use App\Middleware\AuthorMiddleware;

/** @var App $router */
/** @var Database $db */

SessionHelper::start();

$authController = new AuthController($db);
$postController = new PostController($db);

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
$router->get('/blog', function () use ($postController){
    $result = $postController->publishedIndex();
    extract($result['data']);
    $pageTitle = $pageTitle ?? 'Blog';
    $flashMessage = SessionHelper::getFlash('flash_message');
    ob_start();
    require __DIR__.'/../app/Views/'.$result['view'].'.php';
    $content = ob_get_clean();
    require __DIR__.'/../app/Views/layouts/main.php';
} );

$router->get('/blog/{slug}',function(string $slug) use($postController){
    $result = $postController->show($slug);

    //Handle redirect response
    if (isset($result['redirect'])){
        header('Location: ', $result['redirect']);
        exit;
    }
    extract($result['data']);
    $pageTitle = $pageTitle ?? 'Post';
    $flashMessage = SessionHelper::getFlash('flash_message');
    ob_start();
    require __DIR__ . '/../app/Views/' . $result['view'] . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/../app/Views/layouts/main.php';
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

// ──────────────────────────────────────────
// Post CRUD Routes (auth + author check)
// ──────────────────────────────────────────

// List all posts (author's own)
$router->get('/posts', function () use ($postController) {
    $result = $postController->index();
    extract($result['data']);
    $pageTitle = $pageTitle ?? 'My Posts';
    $flashMessage = SessionHelper::getFlash('flash_message');
    ob_start();
    require __DIR__ . '/../app/Views/' . $result['view'] . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/../app/Views/layouts/main.php';
}, [AuthMiddleware::class]);

// Create form
$router->get('/posts/create', function () use ($postController) {
    $result = $postController->create();
    extract($result['data']);
    $pageTitle = $pageTitle ?? 'New Post';
    $flashMessage = SessionHelper::getFlash('flash_message');
    ob_start();
    require __DIR__ . '/../app/Views/' . $result['view'] . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/../app/Views/layouts/main.php';
}, [AuthMiddleware::class]);

// Store new post
$router->post('/posts', function () use ($postController) {
    $result = $postController->store();

    if (isset($result['redirect'])) {
        header('Location: ' . $result['redirect']);
        exit;
    }

    // Validation failed — re-render form with errors
    extract($result['data']);
    $pageTitle = $pageTitle ?? 'New Post';
    $flashMessage = SessionHelper::getFlash('flash_message');
    ob_start();
    require __DIR__ . '/../app/Views/' . $result['view'] . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/../app/Views/layouts/main.php';
}, [AuthMiddleware::class]);

// Edit form
$router->get('/posts/{id}/edit', function (int $id) use ($postController) {
    $result = $postController->edit($id);

    if (isset($result['redirect'])) {
        header('Location: ' . $result['redirect']);
        exit;
    }

    extract($result['data']);
    $pageTitle = $pageTitle ?? 'Edit Post';
    $flashMessage = SessionHelper::getFlash('flash_message');
    ob_start();
    require __DIR__ . '/../app/Views/' . $result['view'] . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/../app/Views/layouts/main.php';
}, [AuthMiddleware::class, AuthorMiddleware::class]);

// Update post
$router->post('/posts/{id}', function (int $id) use ($postController) {
    $result = $postController->update($id);

    if (isset($result['redirect'])) {
        header('Location: ' . $result['redirect']);
        exit;
    }

    // Validation failed — re-render edit form with errors
    extract($result['data']);
    $pageTitle = $pageTitle ?? 'Edit Post';
    $flashMessage = SessionHelper::getFlash('flash_message');
    ob_start();
    require __DIR__ . '/../app/Views/' . $result['view'] . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/../app/Views/layouts/main.php';
}, [AuthMiddleware::class, AuthorMiddleware::class]);

// Delete post
$router->post('/posts/{id}/delete', function (int $id) use ($postController) {
    $result = $postController->destroy($id);
    header('Location: ' . $result['redirect']);
    exit;
}, [AuthMiddleware::class, AuthorMiddleware::class]);