<?php

declare(strict_types=1);

namespace App\Domain\Auth\Support;

/** "Chrome on Windows" from a user agent: browser family + OS, so browser updates don't look new. */
final class DeviceName
{
    public static function from(?string $ua): string
    {
        if (! $ua) {
            return 'Unknown device';
        }
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') => 'Opera',
            (bool) preg_match('/Chrome\/|CriOS\//', $ua) => 'Chrome',
            (bool) preg_match('/Firefox\/|FxiOS\//', $ua) => 'Firefox',
            str_contains($ua, 'Safari/') => 'Safari',
            (bool) preg_match('/curl/i', $ua) => 'API client',
            default => 'Browser',
        };
        $os = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Mac OS X') => 'macOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'CrOS') => 'ChromeOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => '',
        };

        return $os !== '' ? "{$browser} on {$os}" : $browser;
    }
}
