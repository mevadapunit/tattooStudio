<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\DTOs;

use Illuminate\Http\UploadedFile;

/** A validated convention submission (tattoome-next conventionBody), with its banner. */
final readonly class ConventionInput
{
    public function __construct(
        public string $contactPerson,
        public string $contactEmail,
        public ?string $phoneNumber,
        public string $eventName,
        public ?string $eventId,
        public ?string $eventLocationName,
        public string $streetAddress,
        public string $city,
        public string $state,
        public string $zip,
        public string $eventStartDate,
        public string $eventEndDate,
        public string $eventDescription,
        public ?string $facebook,
        public ?string $instagram,
        public ?string $eventWebsite,
        public ?string $tickets,
        public ?string $email,
        public ?string $boothInformation,
        public ?int $numberOfArtists,
        public ?int $numberOfVendors,
        public ?float $latitude,
        public ?float $longitude,
        public UploadedFile $banner,
    ) {}
}
