<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\ErrorHandler;
use PHPUnit\Framework\TestCase;

class ErrorHandlerTest extends TestCase
{
    private string $logFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->logFile = sys_get_temp_dir() . '/blog-cms-test-' . uniqid() . '.log';
    }

    protected function tearDown(): void
    {


        if (is_file($this->logFile)) {
            unlink($this->logFile);
        }

        parent::tearDown();
    }

    public function test_debug_mode_shows_exception_details(): void
    {
        $handler = new ErrorHandler(true, $this->logFile);

        ob_start();
        $handler->handleException(new \RuntimeException('Debug message'));
        $output = ob_get_clean();

        $this->assertStringContainsString('Debug message', $output);
        $this->assertStringContainsString('Application Error', $output);
    }

    public function test_production_mode_hides_exception_details(): void
    {
        $handler = new ErrorHandler(false, $this->logFile);

        ob_start();
        $handler->handleException(new \RuntimeException('Sensitive internal detail'));
        $output = ob_get_clean();

        $this->assertStringNotContainsString('Sensitive internal detail', $output);
        $this->assertStringContainsString('Terjadi kesalahan', $output);
    }

    public function test_exception_is_logged_to_file(): void
    {
        $handler = new ErrorHandler(false, $this->logFile);

        ob_start();
        $handler->handleException(new \RuntimeException('Logged message'));
        ob_get_clean();

        $this->assertFileExists($this->logFile);
        $this->assertStringContainsString(
            'Logged message',
            file_get_contents($this->logFile)
        );
    }

    public function test_register_sets_exception_and_error_handlers(): void
    {
        $handler = new ErrorHandler(true, $this->logFile);

        $handler->register();

        try {
            // restore_error_handler() mengembalikan handler sebelumnya (yang baru kita set)
            // sehingga kalau ini bukan null berarti handler berhasil terdaftar.
            $previousError = set_error_handler(static fn() => true);
            $this->assertIsArray($previousError);

            restore_error_handler();
        } finally {
            restore_error_handler();
            restore_exception_handler();
        }
    }
}
