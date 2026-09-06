<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Models\UserModel;
use App\Models\PostModel;
use App\Controllers\PostController;
use App\Core\SessionHelper;

class PostControllerTest extends TestCase
{
    private PostController $controller;
    private UserModel $userModel;
    private PostModel $postModel;
    private int $testUserId;
    private int $otherUserId;

    protected function setUp(): void
    {
        parent::setUp();

        // Gunakan $this->db dari parent TestCase
        $this->userModel = new UserModel($this->db);
        $this->postModel = new PostModel($this->db);
        $this->controller = new PostController($this->db);

        //Start session untuk flash data
        if (session_status() === PHP_SESSION_NONE) {
            SessionHelper::start();
        }

        // Buat test users
        $result = $this->userModel->register(
            'post_tester',
            'posttester@test.com',
            'Password123!'
        );
        $this->testUserId = $result['user_id'];

        $otherResult = $this->userModel->register(
            'other_user',
            'otheruser@test.com',
            'Password123!'
        );
        $this->otherUserId = $otherResult['user_id'];

        // Login sebagai test user
        $_SESSION['user_id'] = $this->testUserId;
        $_SESSION['username'] = 'post_tester';
        $_SESSION['email'] = 'posttester@test.com';

        // Setup CSRF token
        $token = bin2hex(random_bytes(32));
        $_SESSION['_csrf_token'] = $token;
        $_POST['_csrf_token'] = $token;

        $_SERVER['REQUEST_METHOD'] = 'POST';
    }

    protected function tearDown(): void
    {

        session_write_close();
        unset($_POST['_csrf_token'], $_SERVER['REQUEST_METHOD']);
        parent::tearDown();
    }

    // ──────────────────────────────────────
    // DASHBOARD
    // ──────────────────────────────────────

    public function test_dashboard_returns_correct_post_statistics(): void
    {
        $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Draft Dashboard',
            'slug'    => 'draft-dashboard',
            'body'    => str_repeat('Konten draft dashboard. ', 10),
            'status'  => 'draft'
        ]);

        $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Published Dashboard One',
            'slug'    => 'published-dashboard-one',
            'body'    => str_repeat('Konten published dashboard satu. ', 10),
            'status'  => 'published',
        ]);

        $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Published Dashboard Two',
            'slug'    => 'published-dashboard-two',
            'body'    => str_repeat('Konten published dashboard dua. ', 10),
            'status'  => 'published',
        ]);

        // Post user lain tidak boleh masuk statistik dashboard.
        $this->postModel->create([
            'user_id' => $this->otherUserId,
            'title'   => 'Post Other User',
            'slug'    => 'post-other-dashboard',
            'body'    => str_repeat('Konten user lain. ', 10),
            'status'  => 'published',
        ]);

        $result = $this->controller->dashboard();

        $this->assertSame('dashboard', $result['view']);
        $this->assertSame($this->testUserId, $result['data']['user']['id']);

        $stats = $result['data']['stats'];

        $this->assertSame(3, $stats['total_posts']);
        $this->assertSame(2, $stats['published_posts']);
        $this->assertSame(1, $stats['draft_posts']);
        $this->assertCount(3, $stats['recent_posts']);

        foreach ($stats['recent_posts'] as $post) {
            $this->assertSame($this->testUserId, (int) $post['user_id']);
        }
    }

    // ──────────────────────────────────────
    // DASHBOARD WITH EMPTY STATISTICS
    // ──────────────────────────────────────
    public function test_dashboard_returns_empty_post_statistics_for_author_without_posts(): void
    {
        $result = $this->controller->dashboard();

        $stats = $result['data']['stats'];

        $this->assertSame(0, $stats['total_posts']);
        $this->assertSame(0, $stats['published_posts']);
        $this->assertSame(0, $stats['draft_posts']);
        $this->assertSame([], $stats['recent_posts']);
    }

    // ──────────────────────────────────────
    // STORE
    // ──────────────────────────────────────

    public function test_store_creates_post_successfully(): void
    {
        $_POST['title'] = 'Artikel Integration Test';
        $_POST['body'] = str_repeat('Konten integration test yang cukup panjang. ', 10);
        $_POST['status'] = 'published';

        $result = $this->controller->store();

        $this->assertIsArray($result);
        $this->assertEquals('/posts', $result['redirect']);

        // Verifikasi post tersimpan di database
        $post = $this->postModel->findBySlug('artikel-integration-test');
        $this->assertIsArray($post);
        $this->assertEquals('Artikel Integration Test', $post['title']);
        $this->assertEquals('published', $post['status']);
        $this->assertEquals($this->testUserId, (int) $post['user_id']);

        // Verifikasi flash message
        $this->assertArrayHasKey('_flash', $_SESSION);
        $this->assertArrayHasKey('flash_message', $_SESSION['_flash']);
        $this->assertStringContainsString('berhasil', $_SESSION['_flash']['flash_message']);

        unset($_POST['title'], $_POST['body'], $_POST['status']);
    }

    public function test_store_validates_required_fields(): void
    {
        $_POST['title'] = '';
        $_POST['body'] = '';
        $_POST['status'] = 'draft';

        $result = $this->controller->store();

        $this->assertEquals('/posts/create', $result['redirect']);

        // Errors tersimpan di flash
        $this->assertArrayHasKey('_flash', $_SESSION);
        $this->assertArrayHasKey('post_errors', $_SESSION['_flash']);
        $this->assertNotEmpty($_SESSION['_flash']['post_errors']);

        // Old input tersimpan
        $this->assertArrayHasKey('post_old_input', $_SESSION['_flash']);

        unset($_POST['title'], $_POST['body'], $_POST['status']);
    }

    public function test_store_rejects_invalid_csrf_token(): void
    {
        $_POST['_csrf_token'] = 'invalid-token';
        $_POST['title'] = 'CSRF Test';
        $_POST['body'] = str_repeat('Body csrf test. ', 10);
        $_POST['status'] = 'draft';

        $result = $this->controller->store();

        $this->assertEquals('/posts/create', $result['redirect']);
        $this->assertArrayHasKey('post_errors', $_SESSION['_flash']);

        // Restore valid token untuk tearDown
        $_POST['_csrf_token'] = $_SESSION['_csrf_token'];

        unset($_POST['title'], $_POST['body'], $_POST['status']);
    }

    public function test_store_generates_excerpt_automatically(): void
    {
        $longBody = str_repeat('Kalimat panjang untuk testing auto excerpt generation. ', 20);

        $_POST['title'] = 'Auto Excerpt Test';
        $_POST['body'] = $longBody;
        $_POST['status'] = 'draft';

        $this->controller->store();

        $post = $this->postModel->findBySlug('auto-excerpt-test');
        $this->assertIsArray($post);
        $this->assertNotEmpty($post['excerpt']);
        $this->assertLessThanOrEqual(203, strlen($post['excerpt'])); // 200 + "..."

        unset($_POST['title'], $_POST['body'], $_POST['status']);
    }


    public function test_store_with_published_status_sets_published_at(): void
    {
        $_POST['title'] = 'Langsung Published';
        $_POST['body'] = str_repeat('Konten langsung publish. ', 10);
        $_POST['status'] = 'published';

        $this->controller->store();

        $post = $this->postModel->findBySlug('langsung-published');

        $this->assertSame('published', $post['status']);
        $this->assertNotNull($post['published_at']);
    }

    // ──────────────────────────────────────
    // UPDATE
    // ──────────────────────────────────────

    public function test_update_modifies_existing_post(): void
    {
        // Arrange: buat post
        $postId = $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Judul Original',
            'slug'    => 'judul-original',
            'body'    => str_repeat('Konten original. ', 10),
            'status'  => 'draft',
        ]);

        // Act
        $_POST['title'] = 'Judul Diperbarui';
        $_POST['body'] = str_repeat('Konten diperbarui. ', 10);
        $_POST['status'] = 'published';

        $result = $this->controller->update($postId);

        // Assert
        $this->assertEquals('/posts', $result['redirect']);

        $post = $this->postModel->findById($postId);
        $this->assertEquals('Judul Diperbarui', $post['title']);
        $this->assertEquals('published', $post['status']);

        unset($_POST['title'], $_POST['body'], $_POST['status']);
    }

    public function test_update_preserves_featured_image_when_not_reuploaded(): void
    {
        $postId = $this->postModel->create([
            'user_id'        => $this->testUserId,
            'title'          => 'With Image',
            'slug'           => 'with-image',
            'body'           => str_repeat('Konten image. ', 10),
            'featured_image' => 'uploads/existing.jpg',
            'status'         => 'draft',
        ]);

        $_POST['title'] = 'With Image Updated';
        $_POST['body'] = str_repeat('Konten updated. ', 10);
        $_POST['status'] = 'draft';
        // Tidak set $_FILES['featured_image']
        $oldFile = __DIR__ . '/../../public/uploads/existing.jpg';
        file_put_contents($oldFile, 'old image content');

        $this->controller->update($postId);

        $post = $this->postModel->findById($postId);

        $this->assertTrue(is_file($oldFile));
        $this->assertEquals('uploads/existing.jpg', $post['featured_image']);

        if (is_file($oldFile)) {
            unlink($oldFile);
        }

        unset($_POST['title'], $_POST['body'], $_POST['status']);
    }

    // ──────────────────────────────────────
    // DELETE
    // ──────────────────────────────────────

    public function test_destroy_removes_post(): void
    {
        $postId = $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Akan Dihapus Integration',
            'slug'    => 'akan-dihapus-integration',
            'body'    => str_repeat('Konten hapus. ', 10),
            'status'  => 'draft',
        ]);

        $result = $this->controller->destroy($postId);

        $this->assertEquals('/posts', $result['redirect']);

        $post = $this->postModel->findById($postId);
        $this->assertFalse($post);
    }

    // ──────────────────────────────────────
    // SHOW
    // ──────────────────────────────────────

    public function test_show_returns_published_post(): void
    {
        $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Published Show Test',
            'slug'    => 'published-show-test',
            'body'    => str_repeat('Konten show. ', 10),
            'status'  => 'published',
        ]);

        $result = $this->controller->show('published-show-test');

        $this->assertArrayHasKey('view', $result);
        $this->assertEquals('posts/show', $result['view']);
        $this->assertEquals('Published Show Test', $result['data']['post']['title']);
    }

    public function test_show_redirects_for_nonexistent_slug(): void
    {
        $result = $this->controller->show('slug-tidak-ada');

        $this->assertEquals('/blog', $result['redirect']);
    }

    public function test_show_allows_owner_to_view_draft(): void
    {
        $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Draft Owner View',
            'slug'    => 'draft-owner-view',
            'body'    => str_repeat('Konten draft owner. ', 10),
            'status'  => 'draft',
        ]);

        $result = $this->controller->show('draft-owner-view');

        $this->assertArrayHasKey('view', $result);
        $this->assertEquals('posts/show', $result['view']);
    }

    public function test_show_blocks_non_owner_from_draft(): void
    {
        // Buat draft milik other user
        $this->postModel->create([
            'user_id' => $this->otherUserId,
            'title'   => 'Draft Other User',
            'slug'    => 'draft-other-user',
            'body'    => str_repeat('Konten other draft. ', 10),
            'status'  => 'draft',
        ]);

        // Current user adalah testUserId, bukan otherUserId
        $result = $this->controller->show('draft-other-user');

        $this->assertEquals('/blog', $result['redirect']);
    }

    // ──────────────────────────────────────
    // INDEX & PAGINATION
    // ──────────────────────────────────────

    public function test_index_returns_only_own_posts(): void
    {
        // Buat post milik test user
        $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'My Post',
            'slug'    => 'my-post-index',
            'body'    => str_repeat('Konten my post. ', 10),
            'status'  => 'draft',
        ]);

        // Buat post milik other user
        $this->postModel->create([
            'user_id' => $this->otherUserId,
            'title'   => 'Other Post',
            'slug'    => 'other-post-index',
            'body'    => str_repeat('Konten other. ', 10),
            'status'  => 'draft',
        ]);

        $result = $this->controller->index();

        $this->assertCount(1, $result['data']['posts']);
        $this->assertEquals('My Post', $result['data']['posts'][0]['title']);
    }

    public function test_published_index_falls_back_to_last_page_when_page_exceeds_total(): void
    {
        $id = $this->postModel->create([
            'user_id' => $this->testUserId,
            'title'   => 'Only Published Post',
            'slug'    => 'only-published-post',
            'body'    => str_repeat('Konten satu-satunya. ', 10),
            'status'  => 'draft',
        ]);
        $this->postModel->publish($id);

        $_GET['page'] = '99';

        $result = $this->controller->publishedIndex();

        $this->assertSame(1, $result['data']['pagination']['page']);
        $this->assertCount(1, $result['data']['posts']);

        unset($_GET['page']);
    }

    public function test_show_returns_seo_meta_data(): void
    {
        $this->postModel->create([
            'user_id'  => $this->testUserId,
            'title'    => 'SEO Test Article',
            'slug'     => 'seo-test-article',
            'body'     => str_repeat('Konten SEO test. ', 10),
            'excerpt'  => 'Deskripsi SEO untuk artikel.',
            'status'   => 'published',
        ]);
        $result = $this->controller->show('seo-test-article');

        $this->assertSame('SEO Test Article', $result['data']['meta']['title']);
        $this->assertSame(
            'Deskripsi SEO untuk artikel.',
            $result['data']['meta']['description']
        );
    }

    public function test_update_preserves_excerpt_when_body_unchanged_in_form(): void
{
    $postId = $this->postModel->create([
        'user_id' => $this->testUserId,
        'title'   => 'Excerpt Preserve Test',
        'slug'    => 'excerpt-preserve-test',
        'body'    => str_repeat('Konten asli. ', 10),
        'excerpt' => 'Excerpt asli yang sudah ada.',
        'status'  => 'draft',
    ]);

    $_POST['title'] = 'Excerpt Preserve Test Updated';
    $_POST['body'] = str_repeat('Konten asli yang diperbarui. ', 10);
    $_POST['status'] = 'published';

    $this->controller->update($postId);

    $post = $this->postModel->findById($postId);

    $this->assertNotEmpty($post['excerpt']);
}
}
