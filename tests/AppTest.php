<?php

declare(strict_types=1);

namespace Tests;

use App\Core\App;
use PHPUnit\Framework\TestCase;

class AppTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_SERVER['REQUEST_METHOD'] = 'GET';
    }

    private function request(string $method, string $uri): void
    {
        $_SERVER['REQUEST_METHOD'] = $method;
        $_SERVER['REQUEST_URI'] = $uri;
    }

    //1. Route statis harus tetap match seperti sebelumnya
    public function test_static_route_harus_match(): void
    {
        $app = new App();
        $called = false;

        $app->get('/blog', function () use (&$called) {
            $called = true;
        });

        $this->request('GET', '/blog');
        $app->run();

        $this->assertTrue($called);
    }

     // 2. Dynamic segment {id} harus di-capture sebagai int
    public function test_dynamic_int_segment_is_captured_and_cast(): void
    {
        $app = new App();
        $receivedId = null;

        $app->get('/posts/{id}/edit', function (int $id) use (&$receivedId){
            $receivedId = $id;
        });

        $this->request('GET', '/posts/42/edit');
        $app->run();

        $this->assertSame(42,$receivedId);
        $this->assertIsInt($receivedId);
    }

    //3. Dynamic segment selain {id} tetap string (mis. {slug})
    public function test_dynamic_slug_segment_is_captured_as_string(): void
    {
        $app = new App();
        $receivedSlug = null;

        $app->get('/blog/{slug}', function (string $slug) use (&$receivedSlug) {
            $receivedSlug = $slug;
        });

        $this->request('GET', '/blog/hello-world');
        $app->run();

        $this->assertSame('hello-world', $receivedSlug);
    }

    // 4. URI yang tidak terdaftar harus 404, handler tidak boleh terpanggil
    public function test_unknown_route_returns_404(): void
    {
        $app = new App();
        $called = false;

        $app->get('/blog', function () use (&$called) {
            $called = true;
        });

        $this->request('GET', '/tidak-ada');
        $app->run();

        $this->assertFalse($called);
        $this->assertSame(404, http_response_code());
    }

    // 5. Parameter route diteruskan ke handler dengan nilai & urutan benar
    //    (kasus 2 dan 3 di atas sudah mencakup ini, tapi kita tambah kasus
    //    dengan 2 dynamic segment sekaligus supaya lebih meyakinkan)
    public function test_multiple_params_are_all_passed_to_handler(): void
    {
        $app = new App();
        $received = [];

        $app->get('/posts/{id}/comments/{slug}', function (int $id, string $slug) use (&$received) {
            $received = ['id' => $id, 'slug' => $slug];
        } );

        $this->request('GET', '/posts/7/comments/nice-comment');
        $app->run();

        $this->assertSame(['id'=>7, 'slug'=>'nice-comment'], $received);
    }

    //6. Parameter route diteruskan ke middleware, bukan cuma ke handler
    public function test_route_params_are_passed_to_middleware(): void
    {
        $app = new App();
        $handlerCalled = false;

        // Dummy middleware: harus static::handle(), return null = lolos
        $middlewareClass = new class {
            public static ?int $capturedId = null;

            public static function handle(int $id): ?array
            {
                self::$capturedId = $id;
                return null;
            }
        };

        $app->get('/posts/{id}/edit', function (int $id) use (&$handlerCalled) {
            $handlerCalled = true;
        }, [$middlewareClass::class]);

        $this->request('GET', '/posts/99/edit');
        $app->run();

        $this->assertSame(99, $middlewareClass::$capturedId);
        $this->assertTrue($handlerCalled);
    }

}