<?php

declare(strict_types=1);

namespace App\Domain\Billing\DTOs;

/** A plan as entered on Admin › Plans & features. */
final readonly class PlanData
{
    public function __construct(
        public string $name,
        public float $price,
        public ?string $description,
    ) {}
}
