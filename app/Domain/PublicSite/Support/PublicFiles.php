<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Support;

use Illuminate\Support\Facades\Storage;

/** Public URLs for files on the `public` disk (storage/app/public → /storage), for the public artist pages. */
final class PublicFiles
{
    public function url(?string $dir, ?string $file): ?string
    {
        $file = trim((string) $file);
        if ($file === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $file)) {
            return $file;
        }
        $path = ltrim(($dir ? $dir.'/' : '').$file, '/');

        return asset('storage/'.$path);
    }

    /** Only when the file is really there (profile photos: missing ones show initials instead). */
    public function existing(string $dir, ?string $file): ?string
    {
        $file = trim((string) $file);

        return $file !== '' && Storage::disk('public')->exists($dir.'/'.$file) ? $this->url($dir, $file) : null;
    }
}
