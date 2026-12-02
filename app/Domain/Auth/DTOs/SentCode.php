<?php

declare(strict_types=1);

namespace App\Domain\Auth\DTOs;

/** A two-step code was emailed: where to (masked) and when another may be sent. */
final readonly class SentCode
{
    public function __construct(public string $sentTo, public int $resendIn) {}

    /** @return array{sentTo: string, resendIn: int} */
    public function toArray(): array
    {
        return ['sentTo' => $this->sentTo, 'resendIn' => $this->resendIn];
    }
}
