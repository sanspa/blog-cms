<?php

declare(strict_types=1);
/**
 * Memuat variabel dari file .env
 * Pattern ini meniru cara Laravel/Framework besar handle config
 */

function env(string $key, mixed $default=null): mixed
{
    static $env = null;

    if ($env === null)
        {
            $envFile = dirname(__DIR__).'/.env';
            if(!file_exists($envFile))
                {
                    return $default;
                }
            $env = [];
            $lines = file($envFile, FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line){
                $line = trim($line);
                if(str_starts_with($line, '#') || !str_contains($line, '=')){
                    continue;
                }
                [$key, $value] = explode('=', $line, 2);
                $env[trim($key)] = trim($value, " \t\n\r\0\x0B\"'" );
            }
        }
        return $env[$key] ?? $default;
}

function csrf_field(): string
{
    require_once __DIR__.'/../app/Core/SessionHelper.php';
    $token = \App\Core\SessionHelper::generateCsrfToken();
    return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars($token) . '">';
}

return [
    'app_name' => env('APP_NAME', 'Blog CMS'),
    'app_env'  => env('APP_ENV', 'production'),
    'app_debug' => env('APP_DEBUG', false),
    'app_url'  => env('APP_URL', 'http://localhost'),
];
