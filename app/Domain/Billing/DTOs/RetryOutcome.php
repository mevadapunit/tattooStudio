<?php

declare(strict_types=1);

namespace App\Domain\Billing\DTOs;

/** Result of a payment retry: ok | invalid | unauthenticated | redirect | processing | failed. */
final readonly class RetryOutcome
{
    /** @param array<string, mixed> $extra */
    public function __construct(
        public string $state,
        public ?string $message = null,
        public array $extra = [],
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['state' => $this->state, 'message' => $this->message] + $this->extra;
    }
}
