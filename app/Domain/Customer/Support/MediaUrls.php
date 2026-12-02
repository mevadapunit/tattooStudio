<?php

declare(strict_types=1);

namespace App\Domain\Customer\Support;

use Illuminate\Support\Facades\Storage;

/** Public URLs of the legacy upload folders on the `public` disk (null when the file is gone). */
final class MediaUrls
{
    public function avatar(?string $file): ?string
    {
        return $this->existing('ProfileImage', $file);
    }

    public function shopLogo(?string $file): ?string
    {
        return $this->existing('ShopImage', $file);
    }

    public function artwork(?string $file): ?string
    {
        return $this->url('ArtworkImage', $file);
    }

    public function banner(?string $file): ?string
    {
        return $this->url('BannerImage', $file);
    }

    public function carousel(?string $file): ?string
    {
        return $this->url('Carousel', $file);
    }

    public function zelleQr(?string $file): ?string
    {
        return $this->existing('zelle_qr', $file);
    }

    public function quoteImage(?string $file): ?string
    {
        return $this->url('quoteImage', $file);
    }

    private function url(string $folder, ?string $file): ?string
    {
        if ($file === null || $file === '') {
            return null;
        }

        return preg_match('#^https?://#', $file) ? $file : asset("storage/{$folder}/{$file}");
    }

    private function existing(string $folder, ?string $file): ?string
    {
        if ($file === null || $file === '') {
            return null;
        }

        return Storage::disk('public')->exists("{$folder}/{$file}") ? $this->url($folder, $file) : null;
    }
}
