<?php

declare(strict_types=1);

namespace App\Domain\People\DTOs;

/** Sales user form values. Username and email are only set on create. */
final readonly class SalesUserData
{
    public function __construct(
        public string $name,
        public string $phone,
        public ?string $password,
        public ?string $username = null,
        public ?string $email = null,
    ) {}
}
