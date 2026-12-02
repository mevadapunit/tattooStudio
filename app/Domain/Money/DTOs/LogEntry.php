<?php

declare(strict_types=1);

namespace App\Domain\Money\DTOs;

/** One collection on a payment (a legacy `deposit_log` entry), normalised. */
final class LogEntry
{
    public function __construct(
        public int $index,
        public string $date,
        public float $amount,
        public string $method,
        public bool $reimbursed,
        public float $tips = 0.0,
        public ?string $tipMethod = null,
        public float $tipCcFee = 0.0,
        public ?string $label = null,
        /** True for an entry made up for a legacy payment that has no log. */
        public bool $synthetic = false,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'index' => $this->index,
            'date' => $this->date,
            'amount' => $this->amount,
            'method' => $this->method,
            'reimbursed' => $this->reimbursed,
            'tips' => $this->tips,
            'tipMethod' => $this->tipMethod,
            'tipCcFee' => $this->tipCcFee,
            'label' => $this->label,
            'synthetic' => $this->synthetic,
        ];
    }
}
