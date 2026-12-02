<?php

declare(strict_types=1);

namespace App\Domain\Site\Services;

use App\Domain\Site\Exceptions\SiteRuleViolation;
use App\Models\Spa\Site\SiteMedia;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * The editor's media library: uploads land in public/uploads/site/{Y}/{m}. JPG / PNG / WebP pictures are turned
 * upright, scaled to 2400px wide at most and saved as WebP (as tattoome-next does); GIF / AVIF and videos are
 * stored as uploaded.
 */
final class SiteMediaStore
{
    public const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'];

    public const VIDEO_TYPES = ['video/mp4', 'video/webm', 'video/quicktime'];

    private const MAX_WIDTH = 2400;

    private const MAX_IMAGE_BYTES = 15 * 1024 * 1024;

    public function store(UploadedFile $file, ?int $userId): SiteMedia
    {
        $mime = (string) $file->getMimeType();
        $isImage = in_array($mime, self::IMAGE_TYPES, true);
        if (! $isImage && ! in_array($mime, self::VIDEO_TYPES, true)) {
            throw SiteRuleViolation::badRequest('Upload a JPG, PNG, WebP, GIF or AVIF image, or an MP4 / WebM / MOV video.');
        }
        $size = (int) $file->getSize();
        if ($isImage && $size > self::MAX_IMAGE_BYTES) {
            throw SiteRuleViolation::badRequest('Images must be less than 15 MB.');
        }
        $dir = 'uploads/site/'.now()->format('Y/m');
        if (! is_dir(public_path($dir))) {
            mkdir(public_path($dir), 0775, true);
        }
        $base = Str::random(20);
        [$name, $width, $height] = $isImage ? $this->storeImage($file, $mime, $dir, $base) : $this->storeVideo($file, $mime, $dir, $base);

        $media = SiteMedia::query()->create([
            'url' => "/{$dir}/{$name}",
            'kind' => $isImage ? 'image' : 'video',
            'name' => mb_substr($file->getClientOriginalName(), 0, 200),
            'width' => $width,
            'height' => $height,
            'size' => $size,
            'created_by_id' => $userId,
        ]);
        Log::info('site_pages.media_upload', ['id' => $media->id, 'name' => $media->name]);

        return $media;
    }

    /** @return array{0: string, 1: null, 2: null} */
    private function storeVideo(UploadedFile $file, string $mime, string $dir, string $base): array
    {
        $ext = match ($mime) {
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            default => 'mov',
        };
        $file->move(public_path($dir), "{$base}.{$ext}");

        return ["{$base}.{$ext}", null, null];
    }

    /** @return array{0: string, 1: ?int, 2: ?int} */
    private function storeImage(UploadedFile $file, string $mime, string $dir, string $base): array
    {
        $src = (string) $file->getRealPath();
        $img = $this->load($src, $mime);
        if ($img === null || ! function_exists('imagewebp')) {
            $ext = match ($mime) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/gif' => 'gif',
                default => 'avif',
            };
            $info = @getimagesize($src);
            copy($src, public_path("{$dir}/{$base}.{$ext}"));

            return ["{$base}.{$ext}", $info ? (int) $info[0] : null, $info ? (int) $info[1] : null];
        }
        $img = $this->upright($img, $src, $mime);
        if (imagesx($img) > self::MAX_WIDTH) {
            $scaled = imagescale($img, self::MAX_WIDTH, (int) round(imagesy($img) * self::MAX_WIDTH / imagesx($img)), IMG_BICUBIC);
            $img = $scaled instanceof GdImage ? $scaled : $img;
        }
        imagesavealpha($img, true);
        imagewebp($img, public_path("{$dir}/{$base}.webp"), 82);

        return ["{$base}.webp", imagesx($img), imagesy($img)];
    }

    private function load(string $src, string $mime): ?GdImage
    {
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($src),
            'image/png' => @imagecreatefrompng($src),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false,
            default => false,
        };

        return $img instanceof GdImage ? $img : null;
    }

    private function upright(GdImage $img, string $src, string $mime): GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($src);
        $rotate = [3 => 180, 6 => -90, 8 => 90][(int) (is_array($exif) ? ($exif['Orientation'] ?? 1) : 1)] ?? 0;
        $rotated = $rotate ? imagerotate($img, $rotate, 0) : $img;

        return $rotated instanceof GdImage ? $rotated : $img;
    }
}
