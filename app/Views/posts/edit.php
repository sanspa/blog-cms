<?php 
/** @var array $post @var array $oldInput @var array $errors */ 
use App\Core\SessionHelper;
?>

<h1><?= htmlspecialchars($pageTitle) ?></h1>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="/posts/<?= $post['id'] ?>" enctype="multipart/form-data">
    <input type="hidden" name="_csrf_token"
           value="<?= htmlspecialchars(SessionHelper::generateCsrfToken()) ?>">

    <div class="form-group">
        <label for="title">Judul Artikel *</label>
        <input type="text" id="title" name="title" required maxlength="255"
               value="<?= htmlspecialchars($oldInput['title'] ?? $post['title']) ?>">
    </div>

    <div class="form-group">
        <label for="body">Konten *</label>
        <textarea id="body" name="body" rows="15" required
                  minlength="50"><?= htmlspecialchars($oldInput['body'] ?? $post['body']) ?></textarea>
    </div>

    <div class="form-group">
        <label for="featured_image">Gambar Utama</label>
        <?php if (!empty($post['featured_image'])): ?>
            <p>Gambar saat ini:
                <img src="/<?= htmlspecialchars($post['featured_image']) ?>"
                     alt="Current" style="max-width:100px;">
            </p>
        <?php endif; ?>
        <input type="file" id="featured_image" name="featured_image"
               accept="image/jpeg,image/png,image/gif,image/webp">
    </div>

    <div class="form-group">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="draft" <?= ($oldInput['status'] ?? $post['status']) === 'draft' ? 'selected' : '' ?>>
                Draft
            </option>
            <option value="published" <?= ($oldInput['status'] ?? $post['status']) === 'published' ? 'selected' : '' ?>>
                Published
            </option>
        </select>
    </div>

    <button type="submit" class="btn btn-primary">Perbarui Artikel</button>
    <a href="/posts" class="btn">Batal</a>
</form>