<?php

namespace App\Controllers;

use App\Core\Database;
use App\Models\PostModel;
use App\Core\SessionHelper;

class PostController
{
    private PostModel $postModel;

    public function __construct(Database $db)
    {
        $this->postModel = new PostModel($db);
    }

    /**
     * Show Dashboard
     */

    public function dashboard(): array
    {
        SessionHelper::start();

        $currentUser = SessionHelper::currentUser();
        $userId = (int) $currentUser['id'];

        return [
            'view' => 'dashboard',
            'data' => [
                'user' => $currentUser,
                'stats' => $this->postModel->getDashboardStats($userId),
                'pageTitle' => 'Dashboard',
            ],
        ];
    }

    /**
     * GET /blog — List published posts (halaman publik)
     */
    public function publishedIndex(): array
    {
        $rawPage = $_GET['page'] ?? '1';
        $page = ctype_digit((string) $rawPage) ? max(1, (int) $rawPage) : 1;
        $result = $this->postModel->getPublished($page);

        if ($result['total_pages'] > 0 && $page > $result['total_pages']) {
            $result = $this->postModel->getPublished($result['total_pages']);
        }

        return [
            'view' => 'posts/published_index',
            'data' => [
                'posts'       => $result['data'],
                'pagination'  => $result,
                'pageTitle'   => 'Blog',
                'meta' => [
                    'title' => 'Blog',
                    'description' => 'Baca artikel terbaru dari Blog CMS.',
                ],
            ],
        ];
    }

    /**
     * GET /posts — List posts milik user yang login (dashboard author)
     */
    public function index(): array
    {
        SessionHelper::start();
        $currentUser = SessionHelper::currentUser();
        $currentUserId = $currentUser['id'] ?? null;

        if ($currentUserId !== (int) $_SESSION['user_id']) {
            SessionHelper::flash('flash_message', 'Artikel tidak ditemukan.');
            return ['redirect' => '/blog'];
        }



        $page = max(1, (int) ($_GET['page'] ?? 1));
        $result = $this->postModel->getByAuthor($currentUserId, $page);

        return [
            'view' => 'posts/index',
            'data' => [
                'posts'       => $result['data'],
                'pagination'  => $result,
                'pageTitle'   => 'Artikel Saya',
            ],
        ];
    }

    /**
     * GET /blog/{slug} — Tampilkan single post (publik)
     */
    public function show(string $slug): array
    {
        $post = $this->postModel->findBySlug($slug);

        if (!$post) {
            SessionHelper::flash('flash_message', 'Artikel tidak ditemukan.');
            return ['redirect' => '/blog'];
        }

        // Hanya tampilkan published post untuk guest/non-owner
        if ($post['status'] === 'draft') {
            SessionHelper::start();
            $currentUser = SessionHelper::currentUser();
            $currentUserId = $currentUser['id'] ?? null;

            if ($currentUserId !== (int) $post['user_id']) {
                SessionHelper::flash('flash_message', 'Artikel tidak ditemukan.');
                return ['redirect' => '/blog'];
            }
        }

        return [
            'view' => 'posts/show',
            'data' => [
                'meta' => [
                    'title' => $post['title'],
                    'description' => mb_substr(
                        strip_tags($post['excerpt'] ?? ''),
                        0,
                        160
                    ),
                ],
                'post'      => $post,
                'pageTitle' => $post['title'],
                'readingTime' => PostModel::estimateReadingTime($post['body']),
            ],
        ];
    }

    /**
     * GET /posts/create — Form buat artikel baru
     */
    public function create(): array
    {
        SessionHelper::start();

        $oldInput = SessionHelper::hasFlash('post_old_input')
            ? SessionHelper::getFlash('post_old_input')
            : [];

        $errors = SessionHelper::hasFlash('post_errors')
            ? SessionHelper::getFlash('post_errors')
            : [];

        return [
            'view' => 'posts/create',
            'data' => [
                'oldInput'  => $oldInput,
                'errors'    => $errors,
                'pageTitle' => 'Buat Artikel Baru',
            ],
        ];
    }

    /**
     * POST /posts/store — Simpan artikel baru
     */
    public function store(): array
    {
        SessionHelper::start();

        // Validasi CSRF
        $csrfToken = $_POST['_csrf_token'] ?? '';
        if (!SessionHelper::validateCsrfToken($csrfToken)) {
            SessionHelper::flash('post_errors', ['Token CSRF tidak valid. Silakan coba lagi.']);
            return ['redirect' => '/posts/create'];
        }

        $title  = trim($_POST['title'] ?? '');
        $body   = trim($_POST['body'] ?? '');
        $status = $_POST['status'] ?? 'draft';

        // Generate slug
        $slug = $this->postModel->generateUniqueSlug($title);

        // Handle file upload
        $featuredImage = null;
        if (!empty($_FILES['featured_image']['name'])) {
            $uploadResult = $this->handleFileUpload($_FILES['featured_image']);
            if ($uploadResult['error']) {
                SessionHelper::flash('post_errors', [$uploadResult['error']]);
                SessionHelper::flash('post_old_input', [
                    'title'  => $title,
                    'body'   => $body,
                    'status' => $status,
                ]);
                return ['redirect' => '/posts/create'];
            }
            $featuredImage = $uploadResult['path'];
        }

        // Validasi
        $data = [
            'user_id'        => SessionHelper::currentUser()['id'],
            'title'          => $title,
            'slug'           => $slug,
            'body'           => $body,
            'featured_image' => $featuredImage,
            'status'         => $status,
        ];

        $errors = $this->postModel->validate($data);

        if (!empty($errors)) {
            SessionHelper::flash('post_errors', $errors);
            SessionHelper::flash('post_old_input', [
                'title'  => $title,
                'body'   => $body,
                'status' => $status,
            ]);
            return ['redirect' => '/posts/create'];
        }

        // Auto-generate excerpt jika kosong
        if (empty($data['excerpt'])) {
            $data['excerpt'] = mb_substr(strip_tags($body), 0, 200) . '...';
        }

        $newPostId = $this->postModel->create($data);
        if ($status === 'published') {
            $this->postModel->publish($newPostId);
        }

        SessionHelper::flash('flash_message', 'Artikel berhasil disimpan.');
        return ['redirect' => '/posts'];
    }

    /**
     * GET /posts/{id}/edit — Form edit artikel
     */
    public function edit(int $id): array
    {
        SessionHelper::start();

        $post = $this->postModel->findById($id);

        if (!$post) {
            SessionHelper::flash('flash_message', 'Artikel tidak ditemukan.');
            return ['redirect' => '/posts'];
        }

        $oldInput = SessionHelper::hasFlash('post_old_input')
            ? SessionHelper::getFlash('post_old_input')
            : $post;

        $errors = SessionHelper::hasFlash('post_errors')
            ? SessionHelper::getFlash('post_errors')
            : [];

        return [
            'view' => 'posts/edit',
            'data' => [
                'post'      => $post,
                'oldInput'  => $oldInput,
                'errors'    => $errors,
                'pageTitle' => 'Edit Artikel',
            ],
        ];
    }

    /**
     * POST /posts/{id}/update — Update artikel
     */
    public function update(int $id): array
    {
        SessionHelper::start();

        // Validasi CSRF
        $csrfToken = $_POST['_csrf_token'] ?? '';
        if (!SessionHelper::validateCsrfToken($csrfToken)) {
            SessionHelper::flash('post_errors', ['Token CSRF tidak valid. Silakan coba lagi.']);
            return ['redirect' => "/posts/{$id}/edit"];
        }

        $title  = trim($_POST['title'] ?? '');
        $body   = trim($_POST['body'] ?? '');
        $status = $_POST['status'] ?? 'draft';

        // Generate slug baru jika title berubah
        $existingPost = $this->postModel->findById($id);
        $slug = $this->postModel->generateUniqueSlug($title, $id);

        // Handle file upload (opsional saat update)
        $oldFeaturedImage = $existingPost['featured_image'] ?? null;
        $featuredImage = $oldFeaturedImage;

        if (!empty($_FILES['featured_image']['name'])) {
            $uploadResult = $this->handleFileUpload($_FILES['featured_image']);
            if ($uploadResult['error']) {
                SessionHelper::flash('post_errors', [$uploadResult['error']]);
                SessionHelper::flash('post_old_input', [
                    'title'  => $title,
                    'body'   => $body,
                    'status' => $status,
                ]);
                return ['redirect' => "/posts/{$id}/edit"];
            }
            $featuredImage = $uploadResult['path'];
        }

        // Validasi
        $data = [
            'title'          => $title,
            'slug'           => $slug,
            'body'           => $body,
            'excerpt'        => $existingPost['excerpt'] ?? null,
            'featured_image' => $featuredImage,
            'status'         => $status,
        ];

        $errors = $this->postModel->validate($data, $id);

        if (!empty($errors)) {
            SessionHelper::flash('post_errors', $errors);
            SessionHelper::flash('post_old_input', [
                'title'  => $title,
                'body'   => $body,
                'status' => $status,
            ]);
            return ['redirect' => "/posts/{$id}/edit"];
        }

        // Auto-generate excerpt ulang jika kosong (mis. body berubah signifikan)
        if (empty($data['excerpt'])) {
            $data['excerpt'] = mb_substr(strip_tags($body), 0, 200) . '...';
        }

        $updated = $this->postModel->update($id, $data);

        if ($updated && $status === 'published') {
            $this->postModel->publish($id);
        }

        if (
            $updated
            && $featuredImage !== $oldFeaturedImage
            && $oldFeaturedImage
        ) {
            $oldFile = __DIR__ . '/../../public/' . $oldFeaturedImage;

            if (is_file($oldFile)) {
                unlink($oldFile);
            }
        }

        SessionHelper::flash('flash_message', 'Artikel berhasil diperbarui.');
        return ['redirect' => '/posts'];
    }

    /**
     * POST /posts/{id}/delete — Hapus artikel
     */
    public function destroy(int $id): array
    {
        SessionHelper::start();

        // Validasi CSRF
        $csrfToken = $_POST['_csrf_token'] ?? '';
        if (!SessionHelper::validateCsrfToken($csrfToken)) {
            SessionHelper::flash('flash_message', 'Token CSRF tidak valid.');
            return ['redirect' => '/posts'];
        }

        $this->postModel->delete($id);

        SessionHelper::flash('flash_message', 'Artikel berhasil dihapus.');
        return ['redirect' => '/posts'];
    }

    /**
     * Handle file upload dengan validasi.
     *
     * @return array{path: string|null, error: string|null}
     */
    private function handleFileUpload(array $file): array
    {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 2 * 1024 * 1024; // 2MB

        // Cek error upload
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['path' => null, 'error' => 'Gagal mengunggah gambar.'];
        }

        // Validasi tipe file
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (!in_array($mimeType, $allowedTypes, true)) {
            return ['path' => null, 'error' => 'Format gambar tidak didukung. Gunakan JPEG, PNG, GIF, atau WebP.'];
        }

        // Validasi ukuran
        if ($file['size'] > $maxSize) {
            return ['path' => null, 'error' => 'Ukuran gambar maksimal 2MB.'];
        }

        // Generate filename unik
        $extension = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',
            default      => 'jpg',
        };

        $filename = uniqid('post_', true) . '.' . $extension;
        $uploadDir = __DIR__ . '/../../public/uploads/';

        // Pastikan direktori ada
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $destination = $uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return ['path' => null, 'error' => 'Gagal menyimpan gambar.'];
        }

        return ['path' => 'uploads/' . $filename, 'error' => null];
    }
}
