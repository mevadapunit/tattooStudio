<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\DTOs;

use App\Domain\PublicSite\Enums\ContactUserType;

/** A validated "Contact us" message. */
final readonly class ContactMessageInput
{
    public function __construct(
        public ContactUserType $userType,
        public string $fullName,
        public string $email,
        public string $phone,
        public string $message,
    ) {}
}
