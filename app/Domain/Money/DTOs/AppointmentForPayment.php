<?php

declare(strict_types=1);

namespace App\Domain\Money\DTOs;

use App\Models\Appointment;

/** An appointment about to take a payment, with what it already carries. */
final readonly class AppointmentForPayment
{
    public function __construct(
        public Appointment $appointment,
        public float $depositPaid,
        public float $price,
        public ?int $placementId,
        public string $design,
    ) {}
}
