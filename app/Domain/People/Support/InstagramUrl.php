<?php

declare(strict_types=1);

namespace App\Domain\People\Support;

/** Profile URL for a stored Instagram handle or link (a story / post link → the account). */
final class InstagramUrl
{
    public static function for(?string $handle): ?string
    {
        $h = trim((string) $handle);
        if ($h === '') {
            return null;
        }
        if (preg_match('#^(?:https?://)?(?:www\.|m\.)?instagram\.com/(?:stories/)?(?!(?:p|reel|reels|tv|explore)(?:[/?\#]|$))([A-Za-z0-9._]+)#i', $h, $m) && strtolower($m[1]) !== 'stories') {
            return 'https://www.instagram.com/'.$m[1];
        }
        if (preg_match('#^https?://#i', $h)) {
            return $h;
        }

        return 'https://www.instagram.com/'.ltrim($h, '@');
    }
}
