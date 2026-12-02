<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\Domain\People\Enums\ArtistFileKind;
use App\Helper\ImageHelper;
use App\Models\ArtistData;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Upload / remove the profile form's files (photo, cover, license, BBP, Zelle QR, intro video) on the
 * public disk, in the legacy folders and columns. A document's expiry date goes with it.
 */
final class ArtistFileStore
{
    public const COVER_MIN_WIDTH = 1200;

    public const COVER_MIN_HEIGHT = 400;

    /** @return array{name: string, url: ?string, isPdf: bool, missing: bool}|null */
    public function ref(ArtistFileKind $kind, ?string $name): ?array
    {
        if ($name === null || $name === '') {
            return null;
        }
        $path = $kind->folder().'/'.$name;
        $missing = ! Storage::disk('public')->exists($path);

        return [
            'name' => $name,
            'url' => $missing ? null : asset('storage/'.$path),
            'isPdf' => str_ends_with(strtolower($name), '.pdf'),
            'missing' => $missing,
        ];
    }

    public function current(User $artist, ArtistFileKind $kind): ?string
    {
        if ($kind->onUser()) {
            return $artist->{$kind->column()} ?: null;
        }
        $data = $artist->artistData;
        if ($kind === ArtistFileKind::IntroVideo && $data?->introduction_video_type !== 'upload') {
            return null;
        }

        return $data?->{$kind->column()} ?: null;
    }

    /** @return array{kind: string, url: ?string, isPdf: bool} */
    public function store(User $artist, ArtistFileKind $kind, UploadedFile $file, ?string $expiresOn = null): array
    {
        if ($kind === ArtistFileKind::Cover) {
            $this->assertCoverSize($file);
        }
        $old = $this->current($artist, $kind);
        $name = $this->put($kind, $file);

        if ($kind->onUser()) {
            $artist->forceFill([$kind->column() => $name])->save();
        }
        $data = $this->data($artist);
        if (! $kind->onUser()) {
            $data->{$kind->column()} = $name;
        }
        if ($kind === ArtistFileKind::IntroVideo) {
            $data->introduction_video_type = 'upload';
        }
        if ($kind === ArtistFileKind::Bbp && $expiresOn) {
            $data->bbp_expiration = $expiresOn;
            $data->bbp_reminder_count = 0;
        }
        if ($kind === ArtistFileKind::License && $expiresOn) {
            $data->license_expiration = date('Y-m-t', (int) strtotime($expiresOn.'-01'));
        }
        if ($data->isDirty()) {
            $data->save();
        }
        if ($old !== null && $old !== $name) {
            Storage::disk('public')->delete($kind->folder().'/'.$old);
        }
        $ref = $this->ref($kind, $name);

        return ['kind' => $kind->value, 'url' => $ref['url'] ?? null, 'isPdf' => $ref['isPdf'] ?? false];
    }

    /** @return array{kind: string, removed: true} */
    public function remove(User $artist, ArtistFileKind $kind): array
    {
        $old = $this->current($artist, $kind);
        if ($kind->onUser()) {
            $artist->forceFill([$kind->column() => null])->save();
        }
        $data = $artist->artistData;
        if ($data !== null) {
            if (! $kind->onUser()) {
                $data->{$kind->column()} = null;
            }
            match ($kind) {
                ArtistFileKind::Bbp => $data->forceFill(['bbp_expiration' => null, 'bbp_reminder_count' => 0]),
                ArtistFileKind::License => $data->forceFill(['license_expiration' => null]),
                ArtistFileKind::IntroVideo => $data->forceFill(['introduction_video_type' => null]),
                default => null,
            };
            $data->save();
        }
        if ($old !== null) {
            Storage::disk('public')->delete($kind->folder().'/'.$old);
        }

        return ['kind' => $kind->value, 'removed' => true];
    }

    private function put(ArtistFileKind $kind, UploadedFile $file): string
    {
        if ($kind->resizes()) {
            $name = ImageHelper::resizeToMaxSize($file, 'public/'.$kind->folder(), 500, 800, 800);
            if (is_string($name) && $name !== '') {
                return $name;
            }
        }
        $ext = strtolower($file->getClientOriginalExtension() ?: ($file->guessExtension() ?? 'bin'));
        $name = time().'_'.Str::random(10).'.'.$ext;
        Storage::disk('public')->putFileAs($kind->folder(), $file, $name);

        return $name;
    }

    private function data(User $artist): ArtistData
    {
        $data = $artist->artistData ?? new ArtistData;
        $data->artist_id = $artist->id;

        return $data;
    }

    private function assertCoverSize(UploadedFile $file): void
    {
        $size = @getimagesize($file->getRealPath());
        if ($size === false) {
            throw ValidationException::withMessages(['file' => "This image can't be opened. Try a different file."]);
        }
        [$w, $h] = $size;
        if ($w < self::COVER_MIN_WIDTH || $h < self::COVER_MIN_HEIGHT) {
            throw ValidationException::withMessages(['file' => sprintf('This image is %d × %d px. The cover needs at least %d × %d px.', $w, $h, self::COVER_MIN_WIDTH, self::COVER_MIN_HEIGHT)]);
        }
    }
}
