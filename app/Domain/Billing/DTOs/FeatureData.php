<?php

declare(strict_types=1);

namespace App\Domain\Billing\DTOs;

/** A matrix feature as entered on Admin › Plans & features. */
final readonly class FeatureData
{
    public function __construct(
        public string $section,
        public string $name,
        public ?string $note,
        public int $sortOrder,
        public int $sectionOrder,
        public ?bool $isActive = null,
    ) {}

    /** @return array<string, mixed> */
    public function attributes(): array
    {
        return array_filter([
            'section' => strtoupper($this->section),
            'name' => $this->name,
            'note' => $this->note !== null && $this->note !== '' ? $this->note : null,
            'sort_order' => $this->sortOrder,
            'section_order' => $this->sectionOrder,
            'is_active' => $this->isActive,
        ], static fn (mixed $v, string $k): bool => $v !== null || $k === 'note', ARRAY_FILTER_USE_BOTH);
    }
}
