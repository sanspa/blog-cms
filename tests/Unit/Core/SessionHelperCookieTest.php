<?php

declare(strict_types=1);
namespace Tests\Unit\Core;

use App\Core\SessionHelper;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;


class SessionHelperCookieTest extends TestCase
{

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE){
            session_write_close();
        }
        putenv('APP_ENV');
        unset($_ENV['APP_ENV']);
        parent::tearDown();
    }

    #[RunInSeparateProcess]
    public function test_secure_cookie_is_false_when_env_is_not_production(): void
    {
        putenv('APP_ENV=testing');

        SessionHelper::start();

        $params = session_get_cookie_params();

        $this->assertFalse($params['secure']);
    }

    #[RunInSeparateProcess]
    public function test_secure_cookie_is_true_when_env_is_production(): void
    {
        putenv('APP_ENV=production');

        SessionHelper::start();

        $params = session_get_cookie_params();

        $this->assertTrue($params['secure']);
    }


}