<?php
declare(strict_types=1);

namespace App\Core;

use ErrorException;
use Throwable;

class ErrorHandler
{
    public function __construct(
        private readonly bool $debug,
        private readonly string $logFile
    )
    {
        //throw new \Exception('Not implemented');
    }

    public function register(): void
    {
        set_exception_handler([$this, 'handleException']);
        set_error_handler([$this, 'handleError']);
    }

    public function handleError(
        int $severity,
        string $message,
        string $file,
        int $line
    ): bool
    {
        if (!(error_reporting() & $severity)){
            return false;
        }

        throw new ErrorException($message, 0, $severity, $file, $line);
    }

    public function handleException(Throwable $exception): void
    {
        $this->log($exception);

        http_response_code(500);

        if ($this->debug){
            echo '<h1>Application Error</h1>';
            echo '<pre>';
            echo htmlspecialchars((string) $exception);
            echo '</pre>';
            return;
        }

        echo '<h1>Terjadi kesalahan pada server.</h1>';
        echo '<p>Silakan coba lagi nanti.</p>';
    }

    private function log(Throwable $exception): void
    {
        $directory = dirname($this->logFile);

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        error_log(
            '[' . date('c') . '] ' . (string) $exception . PHP_EOL,
            3,
            $this->logFile
        );
    }
}