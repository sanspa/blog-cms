<?php

namespace App\Core;

/**
 * Simple router dengan dukungan middleware.
 *
 * Fitur:
 * - GET dan POST routing
 * - Middleware per-route
 * - Trailing slash normalization
 * - 404 handling
 */
class App
{
    private array $routes = [];

     /**
     * Register GET route.
     *
     * @param string        $uri        URI path
     * @param callable      $handler    Route handler
     * @param array         $middleware  List middleware class names
     */
     public function get(string $uri, callable $handler, array $middleware = []): void
    {
        $this->routes['GET'][$uri] = [
            'handler'    => $handler,
            'middleware'  => $middleware,
        ];
    }

    /**
     * Register POST route.
     *
     * @param string        $uri        URI path
     * @param callable      $handler    Route handler
     * @param array         $middleware  List middleware class names
     */
    public function post(string $uri, callable $handler, array $middleware = []): void
    {
        $this->routes['POST'][$uri] = [
            'handler'    => $handler,
            'middleware'  => $middleware,
        ];
    }

    /**
     * Jalankan router — match request ke route yang terdaftar.
     */
    public function run(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // Normalisasi trailing slash
        $uri = rtrim($uri, '/') ?: '/';

        if (!isset($this->routes[$method][$uri])) {
            http_response_code(404);
            echo '<h1>404 Not Found</h1>';
            return;
        }

        $route = $this->routes[$method][$uri];

        // Jalankan middleware (jika ada)
        foreach ($route['middleware'] as $middlewareClass) {
            $result = $middlewareClass::handle();
            if ($result !== null) {
                // Middleware mengembalikan redirect
                header('Location: ' . $result['redirect']);
                exit;
            }
        }

        // Jalankan handler
        call_user_func($route['handler']);
    }
}