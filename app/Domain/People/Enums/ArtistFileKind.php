<?php

declare(strict_types=1);

namespace App\Domain\People\Enums;

/**
 * Files on the artist profile form. Each lives in a legacy column and a folder of the public disk
 * (storage/app/public/<folder>): the tattoo license is users.banner_image, as in the Blade app.
 */
enum ArtistFileKind: string
{
    case Avatar = 'avatar';
    case Cover = 'cover';
    case License = 'license';
    case Bbp = 'bbp';
    case ZelleQr = 'zelleQr';
    case IntroVideo = 'introVideo';

    public function folder(): string
    {
        return match ($this) {
            self::Avatar => 'ProfileImage',
            self::Cover => 'CoverImage',
            self::License => 'BannerImage',
            self::Bbp => 'blood_borne',
            self::ZelleQr => 'zelle_qr',
            self::IntroVideo => 'IntroductionVideos',
        };
    }

    /** Column holding the file name; on `users` when onUser(), else on `artist_data`. */
    public function column(): string
    {
        return match ($this) {
            self::Avatar => 'profile_image',
            self::Cover => 'cover_image',
            self::License => 'banner_image',
            self::Bbp => 'blood_borne',
            self::ZelleQr => 'zelle_qr_code',
            self::IntroVideo => 'introduction_video',
        };
    }

    public function onUser(): bool
    {
        return $this === self::Avatar || $this === self::License;
    }

    public function label(): string
    {
        return match ($this) {
            self::Avatar => 'Profile photo',
            self::Cover => 'Cover photo',
            self::License => 'Tattoo license',
            self::Bbp => 'BBP certificate',
            self::ZelleQr => 'Zelle QR code',
            self::IntroVideo => 'Intro video',
        };
    }

    /** @return list<string> Laravel `mimes` values */
    public function mimes(): array
    {
        return match ($this) {
            self::Avatar => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
            self::Cover => ['jpg', 'jpeg', 'png', 'webp'],
            self::ZelleQr => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
            self::License, self::Bbp => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'],
            self::IntroVideo => ['mp4', 'mov', 'webm'],
        };
    }

    public function maxKb(): int
    {
        return match ($this) {
            self::Cover => 5 * 1024,
            self::IntroVideo => 50 * 1024,
            default => 10 * 1024,
        };
    }

    /** Big photos are scaled down (and stored as JPEG) like the Blade form did. */
    public function resizes(): bool
    {
        return $this === self::Avatar || $this === self::ZelleQr;
    }
}
