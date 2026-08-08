<?php
// Variabel $errors, $oldInput, $flashMessage, $csrfToken
// sudah diset oleh AuthController::showLoginForm()

ob_start();
?>

<h1>Login</h1>

<?php if (!empty($flashMessage)): ?>
    <div class="flash"><?= htmlspecialchars($flashMessage) ?></div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="errors">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="/login">
    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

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

    <button type="submit">Masuk</button>
</form>

<p style="margin-top: 1rem;">Belum punya akun? <a href="/register">Daftar di sini</a></p>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/main.php';
?>