<?php /** @var array $post */ ?>

<article class="post-detail">
    <h1><?=  htmlspecialchars($post['title']) ?></h1>

     <div class="post-meta">
        <span>Oleh: <?= htmlspecialchars($post['author_name']) ?></span>
        <span><?= date('d F Y', strtotime($post['created_at'])) ?></span>
        <span class="badge badge-<?= $post['status'] ?>"><?= ucfirst($post['status']) ?></span>
        <span>± <?= $readingTime ?> menit baca</span>
    </div>

    <?php if (!empty($post['featured_image'])): ?>
        <img src="/<?= htmlspecialchars($post['featured_image']) ?>"
             alt="<?= htmlspecialchars($post['title']) ?>"
             class="featured-image">
    <?php endif; ?>

    <div class="post-body">
        <?= nl2br(htmlspecialchars($post['body'])) ?>
    </div>

</article>

<?php if (\App\Core\SessionHelper::isAuthenticated()
    && (int) $post['user_id'] === (\App\Core\SessionHelper::currentUser()['id'] ?? null)): ?>
    <div class="post-actions">
        <a href="/posts/<?= $post['id'] ?>/edit" class="btn">Edit</a>
        <form method="POST" action="/posts/<?= $post['id'] ?>/delete" style="display:inline;">
            <input type="hidden" name="_csrf_token"
                   value="<?= htmlspecialchars(\App\Core\SessionHelper::generateCsrfToken()) ?>">
            <button type="submit" class="btn btn-danger"
                    onclick="return confirm('Yakin hapus?')">Hapus</button>
        </form>
    </div>
<?php endif; ?>