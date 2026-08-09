<?php
// XSS prevention: escape SEMUA output yang berasal dari user input
$flashMessage = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);

ob_start();
?>

<h1>Register</h1>

<?php if (!empty($errors)): ?>
    <div class="errors">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="/register">
    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken ?? \App\Core\SessionHelper::generateCsrfToken()) ?>">

    <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username"
               value="<?= htmlspecialchars($oldInput['username'] ?? '') ?>"
               required maxlength="50">
    </div>

    <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email"
               value="<?= htmlspecialchars($oldInput['email'] ?? '') ?>"
               required maxlength="255">
    </div>

    <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password"
               required minlength="8" maxlength="128">
    </div>

    <button type="submit">Daftar</button>
</form>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/main.php';
?>