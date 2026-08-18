<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Database;
use App\Core\SessionHelper;
use App\Models\PostModel;

class AuthorMiddleware
{
    /**
     * Cek apakah user yang login adalah pemilik post.
     *
     * @param int $id ID post yang diakses
     * @return array|null Null jika authorized, array redirect jika tidak
     */
    public static function handle(int $id, ?PostModel $postModel = null): ?array
    {
        SessionHelper::start();

        // Harus login dulu
        if (!SessionHelper::isAuthenticated()) {
            SessionHelper::flash('flash_message', 'Silakan login terlebih dahulu.');
            return ['redirect' => '/login'];
        }

        // Cek kepemilikan post
        if ($postModel === null) {
            $config = require __DIR__ . '/../../config/database.php';
            $database = new Database($config);
            $postModel = new PostModel($database);
        }
        $post = $postModel->findById($id);

        if (!$post) {
            SessionHelper::flash('flash_message', 'Artikel tidak ditemukan.');
            return ['redirect' => '/posts'];
        }

        $currentUserId = SessionHelper::currentUser()['id'];

        if ((int) $post['user_id'] !== $currentUserId) {
            SessionHelper::flash('flash_message', 'Anda tidak memiliki akses ke artikel ini.');
            return ['redirect' => '/posts'];
        }

        return null;
    }
}
