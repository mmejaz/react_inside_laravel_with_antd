<?php

namespace App\Support;

/** "Chrome on Windows", from what the browser says about itself. */
class BrowserName
{
    // In this order: Edge and Opera also call themselves Chrome, and Chrome calls itself Safari.
    private const BROWSERS = [
        'Edge' => '/Edg(e|A|iOS)?\//',
        'Opera' => '/OPR\//',
        'Samsung Internet' => '/SamsungBrowser\//',
        'Firefox' => '/(Firefox|FxiOS)\//',
        'Chrome' => '/(Chrome|CriOS)\//',
        'Safari' => '/Safari\//',
    ];

    // Android also says Linux, and an iPhone "like Mac OS X".
    private const SYSTEMS = [
        'iPhone' => '/iPhone/',
        'iPad' => '/iPad/',
        'Android' => '/Android/',
        'Windows' => '/Windows/',
        'Mac' => '/Macintosh/',
        'Linux' => '/Linux/',
    ];

    public static function from(?string $userAgent): string
    {
        $browser = self::match(self::BROWSERS, $userAgent) ?? 'Unknown browser';
        $system = self::match(self::SYSTEMS, $userAgent);

        return $system ? "{$browser} on {$system}" : $browser;
    }

    public static function isMobile(?string $userAgent): bool
    {
        return in_array(self::match(self::SYSTEMS, $userAgent), ['iPhone', 'iPad', 'Android'], true);
    }

    private static function match(array $patterns, ?string $userAgent): ?string
    {
        foreach ($patterns as $name => $pattern) {
            if (preg_match($pattern, $userAgent ?? '')) {
                return $name;
            }
        }

        return null;
    }
}
