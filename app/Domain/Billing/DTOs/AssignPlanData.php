<?php

declare(strict_types=1);

namespace App\Domain\Billing\DTOs;

use App\Domain\Billing\Enums\AssignDuration;

/** Admin › Manage subscription: plan, how long, and a note for the audit log. */
final readonly class AssignPlanData
{
    public function __construct(
        public int $planId,
        public AssignDuration $duration,
        public ?string $expiryDate,
        public ?int $years,
        public ?string $notes,
    ) {}
}
