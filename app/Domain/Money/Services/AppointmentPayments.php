<?php

declare(strict_types=1);

namespace App\Domain\Money\Services;

use App\Domain\Money\DTOs\AppointmentForPayment;
use App\Domain\Money\Exceptions\MoneyFailure;
use App\Domain\Money\Support\Money;
use App\Domain\Money\Support\MoneyContext;
use App\Models\Appointment;
use App\Models\BodyPlacementMapping;

/** "Make payment" on an appointment: the appointment (by id or identifier) and its prefill. */
final class AppointmentPayments
{
    /** Appointment statuses that can't take a payment. */
    public const CLOSED = ['CANCELLED', 'CANCELLATION_REQUESTED', 'REFUND_INITIATED', 'REFUND_COMPLETED'];

    /** Statuses whose deposit counts as paid. */
    private const DEPOSIT_COUNTS = ['CONFIRMED', 'RESCHEDULED', 'DEPOSIT_VERIFIED', 'RESCHEDULE_REQUESTED'];

    public function __construct(private readonly MoneyContext $ctx) {}

    public function load(string $ref): AppointmentForPayment
    {
        $appt = Appointment::query()->with(['quote', 'user:id,name,email,phone'])->where('appointment_identifier', $ref)->first()
            ?? (ctype_digit($ref) ? Appointment::query()->with(['quote', 'user:id,name,email,phone'])->find((int) $ref) : null);
        if (! $appt || ! $this->ctx->allows($appt->artist_id ? (int) $appt->artist_id : null)) {
            throw MoneyFailure::notFound('Appointment');
        }
        $quote = $appt->quote;
        $deposit = Money::num($appt->deposit_amount);
        $depositPaid = $deposit > 0 && ($appt->transaction_id || in_array($appt->appointment_status, self::DEPOSIT_COUNTS, true)) ? $deposit : 0.0;
        $price = Money::num($appt->total_quote) ?: (Money::num($quote?->discounted_price) ?: Money::num($quote?->provide_price));

        $placementId = null;
        $views = array_values(array_filter(array_map('trim', explode(',', (string) ($quote?->front_back_view ?? '')))));
        if ($views !== []) {
            $placementId = BodyPlacementMapping::query()->whereIn('body_placement_value', $views)->whereNotNull('placement_id')->value('placement_id');
        }
        if (! $placementId && $quote?->placement && ctype_digit((string) $quote->placement)) {
            $placementId = (int) $quote->placement;
        }

        return new AppointmentForPayment($appt, $depositPaid, $price, $placementId ? (int) $placementId : null, (string) ($appt->design_name ?: ($quote?->design_name ?? '')));
    }

    public function isClosed(Appointment $a): bool
    {
        return in_array((string) $a->appointment_status, self::CLOSED, true);
    }
}
