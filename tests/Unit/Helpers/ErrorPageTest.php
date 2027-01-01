<?php

declare(strict_types=1);

namespace Tests\Unit\Helpers;

use App\Helpers\ErrorPage;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

final class ErrorPageTest extends TestCase
{
    #[RunInSeparateProcess]
    public function test_forbidden_sets_403_and_prints_the_message_and_home_link(): void
    {
        define('BASE_URL', 'http://localhost/app');
        define('APP_VERSION', '0.0.0');

        ob_start();
        ErrorPage::forbidden('No puedes ver </script> esta venta.', '/profile');
        $html = (string) ob_get_clean();

        $this->assertSame(403, http_response_code());
        $this->assertStringContainsString('Acceso denegado', $html);
        $this->assertStringContainsString('href="http://localhost/app/profile"', $html);
        $this->assertStringContainsString('ToastUtils.error(', $html);
        $this->assertStringNotContainsString('No puedes ver </script>', $html);
    }

    #[RunInSeparateProcess]
    public function test_forbidden_without_message_prints_no_toast(): void
    {
        define('BASE_URL', 'http://localhost/app');
        define('APP_VERSION', '0.0.0');

        ob_start();
        ErrorPage::forbidden();
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('href="http://localhost/app/"', $html);
        $this->assertStringNotContainsString('ToastUtils.error(', $html);
    }
}
