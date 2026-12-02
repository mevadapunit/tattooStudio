<?php

declare(strict_types=1);

namespace App\Domain\Money\DTOs;

final readonly class InstallmentInput
{
    public function __construct(
        public float $amount,
        public string $method,
        public float $tips,
        public ?string $tipMethod,
        public bool $sendReceipt,
    ) {}

    /** @param array<string, mixed> $v */
    public static function from(array $v): self
    {
        return new self((float) $v['amount'], (string) $v['method'], (float) ($v['tips'] ?? 0), isset($v['tipMethod']) && $v['tipMethod'] !== '' ? (string) $v['tipMethod'] : null, (bool) ($v['sendReceipt'] ?? true));
    }
}
