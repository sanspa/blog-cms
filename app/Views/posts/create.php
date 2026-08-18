<?php /** @var array $oldInput @var array $errors */ 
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

<form method="POST" action="/posts" enctype="multipart/form-data">
    <input type="hidden" name="_csrf_token"
           value="<?= htmlspecialchars(SessionHelper::generateCsrfToken()) ?>">

    <div class="form-group">
        <label for="title">Judul Artikel *</label>
        <input type="text" id="title" name="title" required maxlength="255"
               value="<?= htmlspecialchars($oldInput['title'] ?? '') ?>">
    </div>

    <div class="form-group">
        <label for="body">Konten *</label>
        <textarea id="body" name="body" rows="15" required
                  minlength="50"><?= htmlspecialchars($oldInput['body'] ?? '') ?></textarea>
    </div>

    <div class="form-group">
        <label for="featured_image">Gambar Utama (JPEG/PNG/GIF/WebP, maks 2MB)</label>
        <input type="file" id="featured_image" name="featured_image"
               accept="image/jpeg,image/png,image/gif,image/webp">
    </div>

    <div class="form-group">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="draft" <?= ($oldInput['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>
                Draft
            </option>
            <option value="published" <?= ($oldInput['status'] ?? '') === 'published' ? 'selected' : '' ?>>
                Published
            </option>
        </select>
    </div>

    <button type="submit" class="btn btn-primary">Simpan Artikel</button>
    <a href="/posts" class="btn">Batal</a>
</form>