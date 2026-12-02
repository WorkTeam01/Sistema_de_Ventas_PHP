<?php

declare(strict_types=1);

namespace Tests\Unit\Helpers;

use App\Core\Config;
use App\Helpers\BusinessInfo;
use PHPUnit\Framework\TestCase;

final class BusinessInfoTest extends TestCase
{
    private const VARS = ['BUSINESS_ADDRESS', 'BUSINESS_PHONES', 'BUSINESS_CITY'];

    private array $saved = [];

    protected function setUp(): void
    {
        // Cargar el .env real antes de limpiar: así un .env local no reaparece después del unset.
        Config::load();
        foreach (self::VARS as $var) {
            $this->saved[$var] = $_ENV[$var] ?? null;
            unset($_ENV[$var]);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->saved as $var => $value) {
            if ($value === null) {
                unset($_ENV[$var]);
            } else {
                $_ENV[$var] = $value;
            }
        }
    }

    public function testMissingKeysKeepTheHistoricalHeader(): void
    {
        $this->assertSame(
            '<br>Tercer anillo interno, Av. Bush<br>3113646 - 78569885<br>SANTA CRUZ - BOLIVIA',
            BusinessInfo::contactHtml()
        );
    }

    public function testConfiguredValuesReplaceTheDefaults(): void
    {
        $_ENV['BUSINESS_ADDRESS'] = 'Av. Banzer 123';
        $_ENV['BUSINESS_PHONES'] = '3000000 - 70000000';
        $_ENV['BUSINESS_CITY'] = 'COCHABAMBA - BOLIVIA';

        $this->assertSame(
            '<br>Av. Banzer 123<br>3000000 - 70000000<br>COCHABAMBA - BOLIVIA',
            BusinessInfo::contactHtml()
        );
    }

    public function testEmptyKeyOmitsOnlyThatLine(): void
    {
        $_ENV['BUSINESS_ADDRESS'] = '';
        $_ENV['BUSINESS_PHONES'] = '   ';

        $this->assertSame('<br>SANTA CRUZ - BOLIVIA', BusinessInfo::contactHtml());
    }

    public function testAllEmptyYieldsNoContactLines(): void
    {
        foreach (self::VARS as $var) {
            $_ENV[$var] = '';
        }

        $this->assertSame('', BusinessInfo::contactHtml());
    }

    public function testValuesAreEscaped(): void
    {
        $_ENV['BUSINESS_ADDRESS'] = 'Calle <b>1</b> & "2"';

        $this->assertStringContainsString('Calle &lt;b&gt;1&lt;/b&gt; &amp; &quot;2&quot;', BusinessInfo::contactHtml());
        $this->assertStringNotContainsString('<b>1</b>', BusinessInfo::contactHtml());
    }
}
