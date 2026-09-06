<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class PostModel
{
    private PDO $db;

    public function __construct(Database $database)
    {
        $this->db = $database->connect();
    }

    /**
     * Buat post baru.
     *
     * @return int ID post yang baru dibuat
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO posts (user_id, title, slug, body, excerpt, featured_image, status)
                VALUES (:user_id, :title, :slug, :body, :excerpt, :featured_image, :status)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id'        => $data['user_id'],
            ':title'          => $data['title'],
            ':slug'           => $data['slug'],
            ':body'           => $data['body'],
            ':excerpt'        => $data['excerpt'] ?? null,
            ':featured_image' => $data['featured_image'] ?? null,
            ':status'         => $data['status'] ?? 'draft',
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Cari post berdasarkan ID.
     */
    public function findById(int $id): array|false
    {
        $sql = "SELECT p.*, u.username AS author_name
                FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE p.id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Cari post berdasarkan slug.
     */
    public function findBySlug(string $slug): array|false
    {
        $sql = "SELECT p.*, u.username AS author_name
                FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE p.slug = :slug";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':slug' => $slug]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Update post.
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE posts SET
                    title = :title,
                    slug = :slug,
                    body = :body,
                    excerpt = :excerpt,
                    featured_image = :featured_image,
                    status = :status
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':title'          => $data['title'],
            ':slug'           => $data['slug'],
            ':body'           => $data['body'],
            ':excerpt'        => $data['excerpt'] ?? null,
            ':featured_image' => $data['featured_image'] ?? null,
            ':status'         => $data['status'] ?? 'draft',
            ':id'             => $id,
        ]);
    }

    /**
     * Hapus post.
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM posts WHERE id = :id";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }

    /**
     * Ambil semua post milik user tertentu dengan pagination.
     *
     * @return array{data: array, total: int, page: int, per_page: int, total_pages: int}
     */
    public function getByAuthor(int $userId, int $page = 1, int $perPage = 10): array
    {
        $offset = ($page - 1) * $perPage;

        // Hitung total
        $countSql = "SELECT COUNT(*) FROM posts WHERE user_id = :user_id";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute([':user_id' => $userId]);
        $total = (int) $countStmt->fetchColumn();

        // Ambil data
        $sql = "SELECT * FROM posts
                WHERE user_id = :user_id
                ORDER BY created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data'        => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Ambil semua published posts dengan pagination (untuk halaman publik).
     *
     * @return array{data: array, total: int, page: int, per_page: int, total_pages: int}
     */
    public function getPublished(int $page = 1, int $perPage = 10): array
    {
        $offset = ($page - 1) * $perPage;

        $countSql = "SELECT COUNT(*) FROM posts WHERE status = 'published'";
        $countStmt = $this->db->query($countSql);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT p.*, u.username AS author_name
                FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE p.status = 'published'
                ORDER BY p.published_at DESC, p.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data'        => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Validasi data post sebelum create/update.
     *
     * @return array Array errors (kosong jika valid)
     */
    public function validate(array $data, ?int $excludePostId = null): array
    {
        $errors = [];

        // Title
        if (empty(trim($data['title'] ?? ''))) {
            $errors[] = 'Judul artikel wajib diisi.';
        } elseif (strlen(trim($data['title'])) > 255) {
            $errors[] = 'Judul maksimal 255 karakter.';
        }

        // Body
        if (empty(trim($data['body'] ?? ''))) {
            $errors[] = 'Konten artikel wajib diisi.';
        } elseif (strlen(trim($data['body'])) < 50) {
            $errors[] = 'Konten artikel minimal 50 karakter.';
        }

        // Slug uniqueness
        $slug = $data['slug'] ?? '';
        if (!empty($slug)) {
            $sql = "SELECT id FROM posts WHERE slug = :slug";
            $params = [':slug' => $slug];

            if ($excludePostId !== null) {
                $sql .= " AND id != :exclude_id";
                $params[':exclude_id'] = $excludePostId;
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            if ($stmt->fetch()) {
                $errors[] = 'Slug sudah digunakan. Silakan gunakan judul yang berbeda.';
            }
        }

        // Status
        $allowedStatuses = ['draft', 'published'];
        if (!in_array($data['status'] ?? '', $allowedStatuses, true)) {
            $errors[] = 'Status tidak valid.';
        }

        return $errors;
    }

    /**
     * Generate slug unik dari title.
     * Jika slug sudah ada, tambahkan suffix numerik.
     */
    public function generateUniqueSlug(string $title, ?int $excludePostId = null): string
    {
        $slug = $this->slugify($title);
        $originalSlug = $slug;
        $counter = 1;

        while (true) {
            $sql = "SELECT id FROM posts WHERE slug = :slug";
            $params = [':slug' => $slug];

            if ($excludePostId !== null) {
                $sql .= " AND id != :exclude_id";
                $params[':exclude_id'] = $excludePostId;
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            if (!$stmt->fetch()) {
                break;
            }

            $counter++;
            $slug = $originalSlug . '-' . $counter;
        }
        return $slug;
    }


    /**
     * Konversi string ke URL-friendly slug.
     */
    private function slugify(string $text): string
    {
        // Transliterasi karakter non-ASCII
        $text = transliterator_transliterate(
            'Any-Latin; Latin-ASCII; Lower()',
            $text
        ) ?: strtolower($text);

        // Ganti karakter non-alphanumeric dengan hyphen
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);

        // Hapus hyphen di awal dan akhir
        $text = trim($text, '-');

        // Fallback jika hasil kosong
        if (empty($text)) {
            $text = 'post-' . time();
        }

        return $text;
    }

    public function getDashboardStats(int $userId): array
    {
        $totalStatement  = $this->db->prepare(
            'SELECT COUNT(*) FROM posts WHERE user_id = :user_id'
        );
        $totalStatement->execute(['user_id' => $userId]);
        $totalPosts = (int) $totalStatement->fetchColumn();

        $publishedStatement = $this->db->prepare(
            "SELECT COUNT(*) FROM posts
            WHERE user_id = :user_id AND status = 'published'"
        );

        $publishedStatement->execute(['user_id' => $userId]);
        $publishedPosts = (int) $publishedStatement->fetchColumn();

        $recentStatement = $this->db->prepare(
            'SELECT id, user_id, title, slug, status, created_at
            FROM posts
            WHERE user_id = :user_id
            ORDER BY created_at DESC
            LIMIT 5'
        );

        $recentStatement->execute([':user_id' => $userId]);

        return [
            'total_posts' => $totalPosts,
            'published_posts' => $publishedPosts,
            'draft_posts' => $totalPosts - $publishedPosts,
            'recent_posts' => $recentStatement->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    public function publish(int $id): bool
    {
        $sql = "UPDATE posts
        SET status = 'published',
        published_at = COALESCE(published_at, CURRENT_TIMESTAMP)
        WHERE id = :id";

        $stmt  = $this->db->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }

    public static function estimateReadingTime(string $body): int
    {
        $wordCount = str_word_count(strip_tags($body));

        return max(1, (int) ceil($wordCount / 200));
    }
}
