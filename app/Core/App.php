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

        foreach ($this->routes[$method] ?? [] as $pattern => $route) {
            $params = $this->matchRoute($pattern, $uri);

            //Jika tidak cocok, cek pattern berikutnya
            if ($params === null) {
                continue;
            }
            //Jika cocok, jalankan middleware untuk cek authenticate
            foreach ($route['middleware'] as $middleware) {
                $result = is_string($middleware)
                ? $middleware::handle(...$params)
                : $middleware->handle(...$params);
                if ($result !== null) {
                    header('Location: ' . $result['redirect']);
                    exit;
                }
            }

            //Jalankan handler dengan parameteer dinamis
            $handler = $route['handler'];
            $handler(...$params);
            return;
        }

        // Loop selesai tanpa ada yang match → 404
        http_response_code(404);
        echo '<h1>404 Not Found</h1>';
    }

    /**
     * Cocokkan pattern route dengan URI, capture parameter dinamis.
     *
     * @param string $pattern  Pattern route, mis. /posts/{id}/edit
     * @param string $uri      URI aktual, mis. /posts/5/edit
     * @return array|null      Array param capture, atau null jika tidak cocok
     */
    private function matchRoute(string $pattern, string $uri): ?array
    {
        $patternSegments = explode('/', trim($pattern, '/'));
        $uriSegments = explode('/', trim($uri, '/'));

        if (count($patternSegments) !== count($uriSegments)) {
            return null;
        }

        $params = [];
        foreach ($patternSegments as $i => $segment) {
            if (preg_match('/^\{(\w+)\}$/', $segment, $matches)) {
                $name = $matches[1];
                $value = $uriSegments[$i];

                //KAsus khusus {id}, harus berupa integer
                if ($name === 'id') {
                    if (!ctype_digit($value)) {
                        return null;
                    }
                    $params[$name] = (int)$value;
                } else {
                    $params[$name] = $value;
                }
                continue;
            }

            if ($segment !== $uriSegments[$i]) {
                return null;
            }
        }
        return $params;
    }

    //methode untuk rendering pages
    public function render(string $view, array $data = []): void
    {
        extract($data);

        $pageTitle = $pageTitle ?? 'Blog CMS';
        $flashMessage = SessionHelper::getFlash('flash_message');

        ob_start();
        require __DIR__ . '/../Views/'. $view . '.php';
        $content = ob_get_clean();

        require __DIR__ . '/../Views/layouts/main.php';
    }
}
