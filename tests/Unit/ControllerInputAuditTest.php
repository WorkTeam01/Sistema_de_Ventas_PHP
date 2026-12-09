<?php

namespace Tests\Unit;

use Tests\TestCase;

/**
 * `trim($this->input(...))` revienta con TypeError (500) cuando el campo llega como array (`campo[]=x`).
 * Los controladores leen texto con postString()/getString(), que devuelven '' ante un array.
 */
final class ControllerInputAuditTest extends TestCase
{
    /**
     * @return list<string> líneas `archivo:n` que pasan input() directamente a trim()
     */
    public static function offenders(string $controllersDir): array
    {
        $found = [];

        foreach (glob($controllersDir . '/*.php') ?: [] as $file) {
            foreach (file($file) ?: [] as $index => $line) {
                if (preg_match('/\btrim\(\s*\$this->input\(/', $line) === 1) {
                    $found[] = basename($file) . ':' . ($index + 1);
                }
            }
        }

        return $found;
    }

    public function test_controllers_do_not_trim_raw_input(): void
    {
        $this->assertSame([], self::offenders(dirname(__DIR__, 2) . '/app/Controllers'));
    }

    public function test_detects_the_old_pattern(): void
    {
        $dir = sys_get_temp_dir() . '/input_audit_' . uniqid();
        mkdir($dir);
        file_put_contents($dir . '/DemoController.php', "<?php\n\$x = trim(\$this->input('nombre') ?? '');\n");

        try {
            $this->assertSame(['DemoController.php:2'], self::offenders($dir));
        } finally {
            unlink($dir . '/DemoController.php');
            rmdir($dir);
        }
    }
}
