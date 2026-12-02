<?php

declare(strict_types=1);

namespace App\Domain\Customer\DTOs;

use Illuminate\Http\UploadedFile;

/** A validated Quote Now request. */
final readonly class QuoteRequestData
{
    public function __construct(
        public int $artistId,
        public string $designName,
        public string $size,
        public string $color,
        public string $ageGroup,
        public string $budget,
        public string $whenGetTattooed,
        public ?string $description,
        public ?string $frontBackView,
        public ?UploadedFile $referenceImage,
    ) {}
}
