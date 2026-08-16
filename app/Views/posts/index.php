</php /** @var array $posts @var array $pagination */ ?>


<h1><?= htmlspecialchars($pageTitle) ?></h1>
<a href="/posts/create" class="btn btn-primary">+ Tulis Artikel Baru</a>

<?php if (empty($posts)): ?>
    <p>Belum ada artikel. Mulai menulis!</p>
<?php else: ?>
    <table class="post-table">
        <thead>
            <tr>
                <th>Judul</th>
                <th>Status</th>
                <th>Tanggal</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($posts as $post): ?>
                <tr>
                    <td>
                        <a href="/blog/<?= htmlspecialchars($post['slug']) ?>">
                            <?= htmlspecialchars($post['title']) ?>
                        </a>
                    </td>
                    <td>
                        <span class="badge badge-<?= $post['status'] ?>">
                            <?= ucfirst($post['status']) ?>
                        </span>
                    </td>
                    <td><?= date('d M Y', strtotime($post['created_at'])) ?></td>
                    <td>
                        <a href="/posts/<?= $post['id'] ?>/edit" class="btn btn-sm">Edit</a>
                        <form method="POST" action="/posts/<?= $post['id'] ?>/delete"
                              style="display:inline;"
                              onsubmit="return confirm('Yakin ingin menghapus artikel ini?')">
                            <input type="hidden" name="_csrf_token"
                                   value="<?= htmlspecialchars(\App\Core\SessionHelper::generateCsrfToken()) ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <?php if ($pagination['total_pages'] > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                <a href="/posts?page=<?= $i ?>"
                   class="<?= $i === $pagination['page'] ? 'active' : '' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>