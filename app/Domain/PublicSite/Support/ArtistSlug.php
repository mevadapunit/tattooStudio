<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Support;

/** Clean profile address part (tattoome-next artistSlug): "Tammy Green" → "tammy-green", used in /a/{slug}. */
final class ArtistSlug
{
    public static function of(string $username): string
    {
        $s = strtolower(trim($username));
        $s = (string) preg_replace('/[^a-z0-9._-]+/', '-', $s);
        $s = (string) preg_replace('/-{2,}/', '-', $s);

        return (string) preg_replace('/^[-.]+|[-.]+$/', '', $s);
    }
}
