<?php

declare(strict_types=1);

namespace App\Domain\Money\DTOs;

/** Stored payment columns recomputed from the log. */
final readonly class LogTotals
{
    /** @param list<string> $paymentMethods */
    public function __construct(
        public float $depositTotal,
        public float $totalDue,
        public float $shopAmount,
        public float $artistAmount,
        public float $fees,
        public array $paymentMethods,
    ) {}

    /** @return array<string, mixed> payments columns */
    public function columns(): array
    {
        return [
            'deposit_total' => $this->depositTotal,
            'total_due' => $this->totalDue,
            'shop_percentage' => $this->shopAmount,
            'artist_percentage' => $this->artistAmount,
            'fees' => $this->fees,
            'payment_method' => implode(', ', $this->paymentMethods),
        ];
    }
}
