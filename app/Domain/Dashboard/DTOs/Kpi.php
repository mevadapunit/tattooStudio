<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\DTOs;

/** One number on the dashboard (StatCard). */
final readonly class Kpi
{
    public function __construct(
        public string $key,
        public string $label,
        public int|float $value,
        public ?string $hint = null,
        public bool $money = false,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter([
            'key' => $this->key,
            'label' => $this->label,
            'value' => $this->value,
            'hint' => $this->hint,
            'format' => $this->money ? 'money' : null,
        ], fn ($v) => $v !== null);
    }
}
