<?php

declare(strict_types=1);

namespace App\Domain\People\DTOs;

/** Validated "Refer an artist" form. Phone is 10 digits (legacy storage) or null. */
final readonly class ReferralData
{
    public function __construct(
        public string $firstName,
        public ?string $lastName,
        public ?string $phone,
        public string $email,
        public string $instagram,
    ) {}

    /** @return array<string, string|null> */
    public function columns(): array
    {
        return [
            'referred_firstname' => $this->firstName,
            'referred_lastname' => $this->lastName,
            'referred_phone' => $this->phone,
            'referred_email' => $this->email,
            'referred_instagram_id' => $this->instagram,
        ];
    }
}
