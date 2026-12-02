<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\DTOs;

use Illuminate\Http\UploadedFile;

/** A validated "Advertise here" request with its image. */
final readonly class AdvertiseInput
{
    public function __construct(
        public ?string $companyName,
        public string $contactPerson,
        public ?string $companyWebsite,
        public string $email,
        public ?string $phone,
        public string $description,
        public string $link,
        public UploadedFile $image,
    ) {}
}
