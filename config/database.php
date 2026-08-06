<?php

require_once __DIR__ . '/config.php';

return [
    'host'    => env('DB_HOST', '127.0.0.1'),
    'port'    => env('DB_PORT', '3306'),
    'name'    => env('DB_NAME', 'blog_cms'),
    'user'    => env('DB_USER', 'root'),
    'pass'    => env('DB_PASS', ''),
    'charset' => 'utf8mb4',
    'test'    => [
        'name' => env('DB_TEST_NAME', 'blog_cms_test'),
    ],
];