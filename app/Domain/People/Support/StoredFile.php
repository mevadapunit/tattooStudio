<?php

declare(strict_types=1);

namespace App\Domain\People\Support;

use Illuminate\Support\Facades\File;

/** Files the legacy app keeps under public/storage/<folder>/<name>. */
final class StoredFile
{
    public static function url(string $folder, ?string $name): ?string
    {
        $path = self::path($folder, $name);

        return $path && File::exists(public_path($path)) ? asset($path) : null;
    }

    /** @return array{name: string, url: string|null, isPdf: bool, missing: bool}|null */
    public static function ref(string $folder, ?string $name): ?array
    {
        $path = self::path($folder, $name);
        if ($path === null) {
            return null;
        }
        $missing = ! File::exists(public_path($path));

        return [
            'name' => basename((string) $name),
            'url' => $missing ? null : asset($path),
            'isPdf' => str_ends_with(strtolower((string) $name), '.pdf'),
            'missing' => $missing,
        ];
    }

    private static function path(string $folder, ?string $name): ?string
    {
        if ($name === null || trim($name) === '') {
            return null;
        }

        return 'storage/'.($folder === '' ? '' : trim($folder, '/').'/').ltrim($name, '/');
    }
}
