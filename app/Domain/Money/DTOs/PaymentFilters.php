<?php

declare(strict_types=1);

namespace App\Domain\Money\DTOs;

/** Ledger filters (list, summary, export and the printed reports share them). */
final readonly class PaymentFilters
{
    public function __construct(
        public string $status = 'active',
        public ?string $from = null,
        public ?string $to = null,
        public ?int $customerId = null,
        public ?string $method = null,
        public ?int $artistId = null,
        public string $balance = 'all',
        public ?string $q = null,
    ) {}

    /** @param array<string, mixed> $in validated input */
    public static function from(array $in): self
    {
        return new self(
            status: (string) ($in['status'] ?? 'active'),
            from: $in['from'] ?? null,
            to: $in['to'] ?? null,
            customerId: isset($in['customerId']) ? (int) $in['customerId'] : null,
            method: isset($in['method']) && $in['method'] !== '' ? (string) $in['method'] : null,
            artistId: isset($in['artistId']) ? (int) $in['artistId'] : null,
            balance: (string) ($in['balance'] ?? 'all'),
            q: isset($in['q']) && trim((string) $in['q']) !== '' ? trim((string) $in['q']) : null,
        );
    }

    public function with(array $changes): self
    {
        return new self(...array_merge(get_object_vars($this), $changes));
    }
}
