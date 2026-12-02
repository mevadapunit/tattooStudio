<?php

declare(strict_types=1);

namespace App\Domain\Customer\DTOs;

/** A picked slot: shop-time day + "HH:mm", and whether the travel notice was accepted. */
final readonly class SlotChoice
{
    public function __construct(public string $date, public string $time, public bool $travelConfirmed) {}
}
