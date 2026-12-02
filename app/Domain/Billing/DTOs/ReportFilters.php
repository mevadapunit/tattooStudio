<?php

declare(strict_types=1);

namespace App\Domain\Billing\DTOs;

/** Filters of Admin › Subscription report (also used by its exports). */
final readonly class ReportFilters
{
    public function __construct(
        public ?string $search = null,
        public ?int $planId = null,
        public ?string $status = null,
        public string $paymentOption = 'all',
        public ?string $from = null,
        public ?string $to = null,
    ) {}

    public function subtitle(): string
    {
        return $this->from || $this->to ? 'Created '.($this->from ?? '…').' – '.($this->to ?? '…') : 'All dates';
    }
}
