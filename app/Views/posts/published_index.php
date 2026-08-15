<?php /** @var array $posts @var array $pagination */ ?>

<h1><?= htmlspecialchars($pageTitle) ?></h1>

<?php if (empty($posts)): ?>
    <p>Belum ada artikel yang dipublikasikan.</p>
<?php else: ?>
    <div class="post-list">
        <?php foreach ($posts as $post): ?>
            <article class="post-card">
                <h2>
                    <a href="/blog/<?= htmlspecialchars($post['slug']) ?>">
                        <?= htmlspecialchars($post['title']) ?>
                    </a>
                </h2>
                <div class="post-meta">
                    <span>Oleh: <?= htmlspecialchars($post['author_name']) ?></span>
                    <span><?= date('d F Y', strtotime($post['created_at'])) ?></span>
                </div>
                <?php if (!empty($post['excerpt'])): ?>
                    <p><?= htmlspecialchars($post['excerpt']) ?></p>
                <?php endif; ?>
                <a href="/blog/<?= htmlspecialchars($post['slug']) ?>" class="read-more">Baca selengkapnya →</a>
            </article>
        <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($pagination['total_pages'] > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                <a href="/blog?page=<?= $i ?>"
                   class="<?= $i === $pagination['page'] ? 'active' : '' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>