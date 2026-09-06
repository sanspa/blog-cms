<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Blog CMS') ?></title>
    <?php if (!empty($meta['description'])): ?>
        <meta
            name="description"
            content="<?= htmlspecialchars($meta['description']) ?>">
    <?php endif; ?>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
        }

        h1 {
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        label {
            display: block;
            margin-bottom: 0.25rem;
            font-weight: 600;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1rem;
        }

        textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1rem;
        }

        button {
            background: #2563eb;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 4px;
            font-size: 1rem;
            cursor: pointer;
        }

        button:hover {
            background: #1d4ed8;
        }

        .errors {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }

        .errors ul {
            margin-left: 1.25rem;
        }

        .flash {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #16a34a;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }

        nav {
            margin-bottom: 2rem;
            border-bottom: 1px solid #eee;
            padding-bottom: 1rem;
        }

        nav a {
            margin-right: 1rem;
            text-decoration: none;
            color: #2563eb;
        }
    </style>
</head>

<body>
    <nav>
        <a href="/">Home</a>
        <?php if (\App\Core\SessionHelper::isAuthenticated()): ?>
            <a href="/dashboard">Dashboard</a>
            <a href="/posts">Artikel Saya</a>
            <a href="/posts/create">Tulis Artikel</a>
            <form method="POST" action="/logout" style="display:inline;">
                <input type="hidden" name="_csrf_token"
                    value="<?= htmlspecialchars(\App\Core\SessionHelper::generateCsrfToken()) ?>">
                <button type="submit" style="background:none;border:none;color:#2563eb;cursor:pointer;text-decoration:underline;padding:0;font-size:inherit;">Logout</button>
            </form>
        <?php else: ?>
            <a href="/blog">Blog</a>
            <a href="/register">Register</a>
            <a href="/login">Login</a>
        <?php endif; ?>
    </nav>

    <?php if (!empty($flashMessage)): ?>
        <div class="flash"><?= htmlspecialchars($flashMessage) ?></div>
    <?php endif; ?>

    <?= $content ?? '' ?>
</body>

</html>