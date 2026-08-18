<?php
/** @var array $user */
/** @var array $stats */
/** @var string $pageTitle */
?>

<h1>Dashboard</h1>
<p>Selamat datang, <strong><?= htmlspecialchars($user['username'] ?? 'User') ?></strong>!</p>

<!-- Statistics Section -->
<div class="dashboard-stats">
    <div class="stat-card">
        <div class="stat-value"><?= $stats['total_posts'] ?></div>
        <div class="stat-label">Total Artikel</div>
    </div>
    <div class="stat-card stat-published">
        <div class="stat-value"><?= $stats['published_posts'] ?></div>
        <div class="stat-label">Published</div>
    </div>
    <div class="stat-card stat-draft">
        <div class="stat-value"><?= $stats['draft_posts'] ?></div>
        <div class="stat-label">Draft</div>
    </div>
</div>

<!-- Quick Actions -->
<div class="dashboard-actions">
    <a href="/posts/create" class="btn btn-primary">+ Tulis Artikel Baru</a>
    <a href="/posts" class="btn">Lihat Semua Artikel</a>
    <a href="/blog" class="btn">Baca Blog Publik</a>
</div>

<!-- Recent Posts Section -->
<div class="dashboard-section">
    <h2>Artikel Terbaru</h2>
    
    <?php if (!empty($stats['recent_posts'])): ?>
        <table class="posts-table">
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Status</th>
                    <th>Tanggal Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stats['recent_posts'] as $post): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($post['title']) ?></strong><br>
                            <small>Slug: <code><?= htmlspecialchars($post['slug']) ?></code></small>
                        </td>
                        <td>
                            <span class="badge badge-<?= $post['status'] === 'published' ? 'success' : 'warning' ?>">
                                <?= $post['status'] === 'published' ? '📌 Published' : '📝 Draft' ?>
                            </span>
                        </td>
                        <td><?= date('d M Y H:i', strtotime($post['created_at'])) ?></td>
                        <td>
                            <a href="/posts/<?= $post['id'] ?>/edit" class="btn-small">Edit</a>
                            <form method="POST" action="/posts/<?= $post['id'] ?>/delete" style="display:inline;">
                                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(\App\Core\SessionHelper::generateCsrfToken()) ?>">
                                <button type="submit" class="btn-small btn-danger" onclick="return confirm('Yakin hapus artikel ini?');">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty-state">
            <p>Belum ada artikel. <a href="/posts/create">Mulai tulis sekarang</a></p>
        </div>
    <?php endif; ?>
</div>

<style>
    .dashboard-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin: 2rem 0;
    }

    .stat-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 2rem;
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        text-align: center;
    }

    .stat-card.stat-published {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }

    .stat-card.stat-draft {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }

    .stat-value {
        font-size: 2.5rem;
        font-weight: bold;
        margin-bottom: 0.5rem;
    }

    .stat-label {
        font-size: 0.9rem;
        opacity: 0.9;
    }

    .dashboard-actions {
        display: flex;
        gap: 1rem;
        margin: 2rem 0;
        flex-wrap: wrap;
    }

    .dashboard-section {
        margin: 2rem 0;
    }

    .dashboard-section h2 {
        margin-bottom: 1.5rem;
        color: #333;
    }

    .posts-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 1rem;
    }

    .posts-table thead {
        background-color: #f5f5f5;
    }

    .posts-table th,
    .posts-table td {
        padding: 1rem;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }

    .posts-table th {
        font-weight: 600;
        color: #333;
    }

    .posts-table tbody tr:hover {
        background-color: #f9f9f9;
    }

    .badge {
        display: inline-block;
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 500;
    }

    .badge-success {
        background-color: #dcfce7;
        color: #166534;
    }

    .badge-warning {
        background-color: #fef3c7;
        color: #92400e;
    }

    .btn-small {
        display: inline-block;
        padding: 0.4rem 0.8rem;
        font-size: 0.85rem;
        background-color: #2563eb;
        color: white;
        text-decoration: none;
        border-radius: 4px;
        border: none;
        cursor: pointer;
        margin-right: 0.5rem;
    }

    .btn-small:hover {
        background-color: #1d4ed8;
    }

    .btn-small.btn-danger {
        background-color: #dc2626;
    }

    .btn-small.btn-danger:hover {
        background-color: #b91c1c;
    }

    .empty-state {
        text-align: center;
        padding: 3rem;
        background-color: #f5f5f5;
        border-radius: 8px;
    }

    .empty-state p {
        margin: 0;
        color: #666;
    }

    .empty-state a {
        color: #2563eb;
        text-decoration: none;
        font-weight: 600;
    }

    .empty-state a:hover {
        text-decoration: underline;
    }

    code {
        background-color: #f0f0f0;
        padding: 0.2rem 0.4rem;
        border-radius: 3px;
        font-family: 'Courier New', monospace;
        font-size: 0.9rem;
    }
</style>
