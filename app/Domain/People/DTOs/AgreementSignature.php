<?php

declare(strict_types=1);

namespace App\Domain\People\DTOs;

/** A validated signature for the artist license agreement. */
final readonly class AgreementSignature
{
    public function __construct(
        public string $name,
        public string $email,
        public string $png,
        public ?string $ip,
    ) {}
}
