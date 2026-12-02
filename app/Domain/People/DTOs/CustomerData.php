<?php

declare(strict_types=1);

namespace App\Domain\People\DTOs;

/** Validated fields of the Add / Edit customer sheet (username and email only on create). */
final readonly class CustomerData
{
    public function __construct(
        public string $name,
        public string $phone,
        public ?string $address,
        public ?string $city,
        public ?string $state,
        public ?string $zipcode,
        public ?string $username = null,
        public ?string $email = null,
        public bool $sendInvite = true,
    ) {}

    /** @return array<string, string|null> */
    public function profile(): array
    {
        return [
            'name' => $this->name,
            'phone' => $this->phone,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'zipcode' => $this->zipcode,
        ];
    }
}
