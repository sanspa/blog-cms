<?php

namespace Tests\Unit\Models;

use App\Core\Database;
use App\Models\PostModel;
use App\Models\UserModel;
use Override;
use Tests\TestCase;

class PostModelTest extends TestCase
{
    private PostModel $postModel;
    private UserModel $userModel;
    private int $testUserId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->postModel = new PostModel($this->db);
        $this->userModel = new UserModel($this->db);


        //buat test user
        $result = $this->userModel->register(
            'post_author',
            'postauthor@test.com',
            'Password123!'
        );

        if (!$result['success']) {
            fwrite(STDERR, "Register failed: " . print_r($result['errors'], true) . "\n");
        }

        $this->testUserId = $result['user_id'];
    }

    protected function tearDown(): void
    {
        session_write_close();
        parent::tearDown();
    }

    // ──────────────────────────────────────
    // CREATE
    // ──────────────────────────────────────

    public function test_create_returns_post_id(): void
    {
        $postId = $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Artikel Pertama',
            'slug'    => 'artikel-pertama',
            'body'    => str_repeat('Konten artikel yang cukup panjang. ', 10),
            'status'  => 'draft',
        ]);

        $this->assertIsInt($postId);
        $this->assertGreaterThan(0, $postId);
    }

    public function test_create_with_all_fields(): void
    {
        $postId = $this->postModel->create([
            'user_id'        => $this->testUserId,
            'title'          => 'Artikel Lengkap',
            'slug'           => 'artikel-lengkap',
            'body'           => str_repeat('Konten lengkap. ', 20),
            'excerpt'        => 'Ringkasan singkat',
            'featured_image' => 'uploads/test.jpg',
            'status'         => 'published',
        ]);

        $post = $this->postModel->findById($postId);

        $this->assertEquals('Artikel Lengkap', $post['title']);
        $this->assertEquals('artikel-lengkap', $post['slug']);
        $this->assertEquals('Ringkasan singkat', $post['excerpt']);
        $this->assertEquals('uploads/test.jpg', $post['featured_image']);
        $this->assertEquals('published', $post['status']);
    }

    public function test_create_default_status_is_draft(): void
    {
        $postId = $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Tanpa Status',
            'slug'    => 'tanpa-status',
            'body'    => str_repeat('Konten default. ', 10),
        ]);

        $post = $this->postModel->findById($postId);
        $this->assertEquals('draft', $post['status']);
    }

    // ──────────────────────────────────────
    // FIND
    // ──────────────────────────────────────

    public function test_find_by_id_returns_post_with_author(): void
    {
        $postId = $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Cari Berdasarkan ID',
            'slug'    => 'cari-id',
            'body'    => str_repeat('Konten pencarian. ', 10),
            'status'  => 'published',
        ]);

        $post = $this->postModel->findById($postId);

        $this->assertIsArray($post);
        $this->assertEquals('Cari Berdasarkan ID', $post['title']);
        $this->assertEquals('post_author', $post['author_name']);
    }

    public function test_find_by_id_returns_false_for_nonexistent(): void
    {
        $result = $this->postModel->findById(99999);
        $this->assertFalse($result);
    }

    public function test_find_by_slug_returns_post(): void
    {
        $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Cari Berdasarkan Slug',
            'slug'    => 'cari-slug-unik',
            'body'    => str_repeat('Konten slug. ', 10),
            'status'  => 'published',
        ]);

        $post = $this->postModel->findBySlug('cari-slug-unik');

        $this->assertIsArray($post);
        $this->assertEquals('Cari Berdasarkan Slug', $post['title']);
    }

    public function test_find_by_slug_returns_false_for_nonexistent(): void
    {
        $result = $this->postModel->findBySlug('slug-tidak-ada');
        $this->assertFalse($result);
    }

    // ──────────────────────────────────────
    // UPDATE
    // ──────────────────────────────────────

    public function test_update_modifies_post(): void
    {
        $postId = $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Judul Lama',
            'slug'    => 'judul-lama',
            'body'    => str_repeat('Konten lama. ', 10),
            'status'  => 'draft',
        ]);

        $this->postModel->update($postId, [
            'title'  => 'Judul Baru',
            'slug'   => 'judul-baru',
            'body'   => str_repeat('Konten baru. ', 10),
            'status' => 'published',
        ]);

        $post = $this->postModel->findById($postId);

        $this->assertEquals('Judul Baru', $post['title']);
        $this->assertEquals('judul-baru', $post['slug']);
        $this->assertEquals('published', $post['status']);
    }

    public function test_update_returns_true_on_success(): void
    {
        $postId = $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Update Return',
            'slug'    => 'update-return',
            'body'    => str_repeat('Konten return. ', 10),
            'status'  => 'draft',
        ]);

        $result = $this->postModel->update($postId, [
            'title'  => 'Updated',
            'slug'   => 'updated',
            'body'   => str_repeat('Konten updated. ', 10),
            'status' => 'draft',
        ]);

        $this->assertTrue($result);
    }

    // ──────────────────────────────────────
    // DELETE
    // ──────────────────────────────────────

    public function test_delete_removes_post(): void
    {
        $postId = $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Akan Dihapus',
            'slug'    => 'akan-dihapus',
            'body'    => str_repeat('Konten hapus. ', 10),
            'status'  => 'draft',
        ]);

        $this->postModel->delete($postId);

        $result = $this->postModel->findById($postId);
        $this->assertFalse($result);
    }

    // ──────────────────────────────────────
    // PAGINATION
    // ──────────────────────────────────────

    public function test_get_by_author_returns_paginated_results(): void
    {
        // Buat 3 post
        for ($i = 1; $i <= 3; $i++) {
            $this->postModel->create([
                'user_id' => $this->testUserId,
                'title'   => "Post Author {$i}",
                'slug'    => "post-author-{$i}",
                'body'    => str_repeat("Konten post {$i}. ", 10),
                'status'  => 'draft',
            ]);
        }

        $result = $this->postModel->getByAuthor($this->testUserId, 1, 2);

        $this->assertCount(2, $result['data']);
        $this->assertEquals(3, $result['total']);
        $this->assertEquals(1, $result['page']);
        $this->assertEquals(2, $result['per_page']);
        $this->assertEquals(2, $result['total_pages']);
    }

    public function test_get_published_excludes_drafts(): void
    {
        $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Draft Post',
            'slug'    => 'draft-post',
            'body'    => str_repeat('Konten draft. ', 10),
            'status'  => 'draft',
        ]);

        $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Published Post',
            'slug'    => 'published-post',
            'body'    => str_repeat('Konten published. ', 10),
            'status'  => 'published',
        ]);

        $result = $this->postModel->getPublished(1, 10);

        $this->assertEquals(1, $result['total']);
        $this->assertEquals('Published Post', $result['data'][0]['title']);
    }

    // ──────────────────────────────────────
    // VALIDATION
    // ──────────────────────────────────────

    public function test_validate_rejects_empty_title(): void
    {
        $errors = $this->postModel->validate([
            'title'  => '',
            'body'   => str_repeat('Valid body. ', 10),
            'slug'   => 'valid-slug',
            'status' => 'draft',
        ]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Judul', $errors[0]);
    }

    public function test_validate_rejects_short_body(): void
    {
        $errors = $this->postModel->validate([
            'title'  => 'Valid Title',
            'body'   => 'Terlalu pendek',
            'slug'   => 'valid-slug-body',
            'status' => 'draft',
        ]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('minimal 50 karakter', $errors[0]);
    }

    public function test_validate_rejects_duplicate_slug(): void
    {
        $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Existing Post',
            'slug'    => 'slug-existing',
            'body'    => str_repeat('Konten existing. ', 10),
            'status'  => 'draft',
        ]);

        $errors = $this->postModel->validate([
            'title'  => 'New Post',
            'body'   => str_repeat('Konten baru. ', 10),
            'slug'   => 'slug-existing',
            'status' => 'draft',
        ]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Slug sudah digunakan', $errors[0]);
    }

    public function test_validate_allows_same_slug_on_self_update(): void
    {
        $postId = $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Self Update',
            'slug'    => 'self-update-slug',
            'body'    => str_repeat('Konten self. ', 10),
            'status'  => 'draft',
        ]);

        $errors = $this->postModel->validate([
            'title'  => 'Self Update Modified',
            'body'   => str_repeat('Konten modified. ', 10),
            'slug'   => 'self-update-slug',
            'status' => 'draft',
        ], $postId);

        $this->assertEmpty($errors);
    }

    public function test_validate_rejects_invalid_status(): void
    {
        $errors = $this->postModel->validate([
            'title'  => 'Valid Title',
            'body'   => str_repeat('Valid body. ', 10),
            'slug'   => 'valid-status-slug',
            'status' => 'invalid_status',
        ]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Status tidak valid', $errors[0]);
    }

    public function test_validate_passes_with_valid_data(): void
    {
        $errors = $this->postModel->validate([
            'title'  => 'Judul Valid',
            'body'   => str_repeat('Konten yang cukup panjang untuk validasi. ', 5),
            'slug'   => 'slug-valid-unique-' . time(),
            'status' => 'published',
        ]);

        $this->assertEmpty($errors);
    }

    // ──────────────────────────────────────
    // SLUG GENERATION
    // ──────────────────────────────────────

    public function test_generate_unique_slug_creates_url_friendly_slug(): void
    {
        $slug = $this->postModel->generateUniqueSlug('Cara Membuat Blog dengan PHP');
        $this->assertEquals('cara-membuat-blog-dengan-php', $slug);
    }

    public function test_generate_unique_slug_adds_suffix_on_duplicate(): void
    {
        $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Duplikat Test',
            'slug'    => 'duplikat-test',
            'body'    => str_repeat('Konten duplikat. ', 10),
            'status'  => 'draft',
        ]);

        $slug = $this->postModel->generateUniqueSlug('Duplikat Test');
        $this->assertEquals('duplikat-test-2', $slug);
    }

    public function test_generate_unique_slug_handles_special_characters(): void
    {
        $slug = $this->postModel->generateUniqueSlug('Héllo Wörld! @#$%');
        $this->assertMatchesRegularExpression('/^[a-z0-9\-]+$/', $slug);
    }

    public function test_publish_sets_status_and_published_at(): void
    {
        $postId = $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Draft Publish Test',
            'slug'    => 'draft-publish-test',
            'body'    => str_repeat('Konten draft publish. ', 10),
            'status'  => 'draft',
        ]);

        $before = $this->postModel->findById($postId);
        $this->assertSame('draft', $before['status']);
        $this->assertNull($before['published_at']);

        $isPublihed = $this->postModel->publish($postId);
        $this->assertTrue($isPublihed);

        $after = $this->postModel->findById($postId);
        $this->assertSame('published', $after['status']);
        $this->assertNotNull($after['published_at']);
    }

    public function test_get_published_orders_by_published_at_desc(): void
    {
        $id1 = $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Post A',
            'slug'    => 'post-a',
            'body'    => str_repeat('Konten A. ', 10),
            'status'  => 'draft',
        ]);

        $id2 = $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Post B',
            'slug'    => 'post-b',
            'body'    => str_repeat('Konten B. ', 10),
            'status'  => 'draft',
        ]);

        $this->postModel->publish($id1);
        usleep(1_100_000); // 1.1 detik biar timestamp beda
        $this->postModel->publish($id2);

        $result = $this->postModel->getPublished(1, 10);

        $this->assertNotEmpty($result['data']);
        $this->assertSame('post-b', $result['data'][0]['slug']);
    }

    public function test_get_published_paginates_with_correct_metadata(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            $id = $this->postModel->create([
                'user_id'  => $this->testUserId,
                'title'   => "Post PAgination {$i}",
                'slug'   => "post-pagination-{$i}",
                'body'  => str_repeat('Konten pagination, ', 10),
                'status' => 'draft',
            ]);
            $this->postModel->publish($id);
        }

        $page1 = $this->postModel->getPublished(1, 10);

        $this->assertCount(10, $page1['data']);
        $this->assertSame(15, $page1['total']);
        $this->assertSame(2, $page1['total_pages']);
        $this->assertSame(1, $page1['page']);

        $page2 = $this->postModel->getPublished(2, 10);

        $this->assertCount(5, $page2['data']);
        $this->assertSame(2, $page2['page']);
    }

    public function test_get_published_returns_empty_data_when_page_exceeds_total(): void
    {
        $id = $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Single Published',
            'slug'    => 'single-published',
            'body'    => str_repeat('Konten satu. ', 10),
            'status'  => 'draft',
        ]);
        $this->postModel->publish($id);

        $result = $this->postModel->getPublished(99, 10);

        $this->assertSame([], $result['data']);
        $this->assertSame(1, $result['total']);
        $this->assertSame(99, $result['page']);
    }

    public function test_reading_time_for_short_text_is_at_least_one_minute(): void
    {
        $minutes = PostModel::estimateReadingTime('short text');

        $this->assertSame(1, $minutes);
    }

    public function test_reading_time_for_400_words_is_two_minutes(): void
    {
        $body = str_repeat('word ', 400);

        $minutes = PostModel::estimateReadingTime($body);

        $this->assertSame(2, $minutes);
    }

    public function test_reading_time_for_empty_text_is_one_minute(): void
    {
        $minutes = PostModel::estimateReadingTime('');

        $this->assertSame(1, $minutes);
    }
}
