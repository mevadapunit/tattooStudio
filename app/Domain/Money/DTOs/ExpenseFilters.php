<?php

declare(strict_types=1);

namespace App\Domain\Money\DTOs;

final readonly class ExpenseFilters
{
    public function __construct(
        public string $status = 'active',
        public ?string $from = null,
        public ?string $to = null,
        public ?int $itemId = null,
        public ?string $category = null,
        public ?string $paymentMethod = null,
        public ?int $artistId = null,
        public ?string $q = null,
    ) {}

    /** @param array<string, mixed> $in */
    public static function from(array $in): self
    {
        $s = fn (string $k): ?string => isset($in[$k]) && trim((string) $in[$k]) !== '' ? trim((string) $in[$k]) : null;

        return new self((string) ($in['status'] ?? 'active'), $s('from'), $s('to'), isset($in['itemId']) ? (int) $in['itemId'] : null, $s('category'), $s('paymentMethod'), isset($in['artistId']) ? (int) $in['artistId'] : null, $s('q'));
    }

    public function with(array $changes): self
    {
        return new self(...array_merge(get_object_vars($this), $changes));
    }
}
