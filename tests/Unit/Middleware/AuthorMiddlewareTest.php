<?php

declare(strict_types=1);

namespace Tests\Unit\Middleware;

use App\Core\Database;
use App\Core\SessionHelper;
use Tests\TestCase;
use App\Models\UserModel;
use App\Models\PostModel;
use App\Middleware\AuthorMiddleware;

class AuthorMiddlewareTest extends TestCase
{
    private UserModel $userModel;
    private PostModel $postModel;
    private AuthorMiddleware $middleware;
    private int $ownerId;
    private int $otherUserId;
    private int $ownedPostId;

    protected function setUp(): void
    {
        parent::setUp();

        SessionHelper::start();

        unset(
            $_SESSION['user_id'],
            $_SESSION['username'],
            $_SESSION['email'],
            $_SESSION['_flash']
        );

        // Gunakan $this->db dari parent — BUKAN new Database($config)
        $this->userModel = new UserModel($this->db);
        $this->postModel = new PostModel($this->db);
        $this->middleware = new AuthorMiddleware($this->postModel);

        // Buat dua user
        $result = $this->userModel->register('owner', 'owner@test.com', 'Password123!');
        $this->ownerId = $result['user_id'];

        $result = $this->userModel->register('other', 'other@test.com', 'Password123!');
        $this->otherUserId = $result['user_id'];

        // Buat post milik owner
        $this->ownedPostId = $this->postModel->create([
            'user_id' => $this->ownerId,
            'title'   => 'Post Milik Owner',
            'slug'    => 'post-owner-' . time(),
            'body'    => str_repeat('Konten owner. ', 10),
            'status'  => 'draft',
        ]);
    }

    protected function tearDown(): void
    {
        unset(
            $_SESSION['user_id'],
            $_SESSION['username'],
            $_SESSION['email'],
            $_SESSION['_flash']
        );

        parent::tearDown();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['email']);


        $result = $this->middleware->handle($this->ownedPostId);

        $this->assertNotNull($result);
        $this->assertEquals('/login', $result['redirect']);
    }

    public function test_owner_can_access_own_post(): void
    {
        $_SESSION['user_id'] = $this->ownerId;
        $_SESSION['username'] = 'owner';
        $_SESSION['email'] = 'owner@test.com';
        $savedPostId = $this->postModel->findById($this->ownedPostId);

        $result = $this->middleware->handle($this->ownedPostId);
        $this->assertEquals($savedPostId['user_id'], $this->ownerId);
        $this->assertNull($result);
    }

    public function test_other_user_cannot_access_others_post(): void
    {
        $_SESSION['user_id'] = $this->otherUserId;
        $_SESSION['username'] = 'other';
        $_SESSION['email'] = 'other@test.com';


        $result = $this->middleware->handle($this->ownedPostId);

        $this->assertNotNull($result);
        $this->assertEquals('/posts', $result['redirect']);
    }

    public function test_nonexistent_post_redirects_to_posts_list(): void
    {
        $_SESSION['user_id'] = $this->ownerId;
        $_SESSION['username'] = 'owner';
        $_SESSION['email'] = 'owner@test.com';

        $result = $this->middleware->handle(99999);

        $this->assertNotNull($result);
        $this->assertEquals('/posts', $result['redirect']);
    }
}
