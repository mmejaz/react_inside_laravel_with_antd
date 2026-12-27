<?php

namespace Tests\Unit;

use App\Support\BrowserName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BrowserNameTest extends TestCase
{
    public static function browsers(): array
    {
        $webkit = 'AppleWebKit/537.36 (KHTML, like Gecko)';

        return [
            ['Chrome on Windows', false, "Mozilla/5.0 (Windows NT 10.0; Win64; x64) $webkit Chrome/143.0.0.0 Safari/537.36"],
            ['Edge on Windows', false, "Mozilla/5.0 (Windows NT 10.0; Win64; x64) $webkit Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0"],
            ['Firefox on Linux', false, 'Mozilla/5.0 (X11; Linux x86_64; rv:140.0) Gecko/20100101 Firefox/140.0'],
            ['Safari on Mac', false, 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Safari/605.1.15'],
            ['Chrome on Android', true, "Mozilla/5.0 (Linux; Android 10; K) $webkit Chrome/143.0.0.0 Mobile Safari/537.36"],
            ['Chrome on iPhone', true, 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/143.0 Mobile/15E148 Safari/604.1'],
            ['Unknown browser', false, 'curl/8.0'],
            ['Unknown browser', false, null],
        ];
    }

    #[DataProvider('browsers')]
    public function test_the_name(string $name, bool $isMobile, ?string $userAgent): void
    {
        $this->assertSame($name, BrowserName::from($userAgent));
        $this->assertSame($isMobile, BrowserName::isMobile($userAgent));
    }
}
