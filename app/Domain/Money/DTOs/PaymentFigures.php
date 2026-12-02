<?php

declare(strict_types=1);

namespace App\Domain\Money\DTOs;

/** Everything derived from a payment's log and its artist's fee settings. */
final readonly class PaymentFigures
{
    /** @param list<LogEntry> $log */
    public function __construct(
        public array $log,
        public float $price,
        public float $paid,
        public float $due,
        public float $tips,
        public float $cardGross,
        public float $nonCardGross,
        public float $pendingCard,
        public float $ccFeesTotal,
        public float $ccFeesPending,
        public float $tipCcFees,
        public float $tipFeePending,
        public float $shopAmount,
        public float $artistAmount,
        /** Artist's share + tips − card fees they bear. */
        public float $artistNet,
        /** Legacy "DUE ARTIST": share + tips − card fees still outstanding. */
        public float $dueArtist,
        public bool $cardTipPending,
        public bool $hasPendingCard,
    ) {}

    public function installments(): int
    {
        return count(array_filter($this->log, fn (LogEntry $e): bool => ! $e->synthetic));
    }
}
