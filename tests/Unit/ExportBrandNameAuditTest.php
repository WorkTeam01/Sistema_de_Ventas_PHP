<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * El nombre del producto es configurable (APP_NAME): las exportaciones y demás textos del JavaScript
 * propio usan la constante APP_NAME en vez de escribirlo a mano.
 */
final class ExportBrandNameAuditTest extends TestCase
{
    public function test_own_javascript_does_not_hardcode_the_product_name(): void
    {
        $root    = dirname(__DIR__, 2) . '/public/js/';
        $files   = array_merge(glob($root . 'core/*.js') ?: [], glob($root . 'modules/*/*.js') ?: []);
        $offends = [];

        foreach ($files as $file) {
            if (stripos((string) file_get_contents($file), 'sistema de ventas') !== false) {
                $offends[] = substr($file, strlen($root));
            }
        }

        $this->assertNotEmpty($files);
        $this->assertSame([], $offends, 'Usar APP_NAME en lugar del nombre escrito a mano.');
    }
}
