<?php

declare(strict_types=1);

namespace App\Domain\Customer\Services;

use App\Domain\Customer\Enums\AppointmentStatus as S;
use App\Domain\Customer\Support\ShopTime;
use App\Models\Appointment;

/** What the customer may do with an appointment (reference `permissions()`). */
final class AppointmentPermissions
{
    public function __construct(private readonly QuotePricing $pricing) {}

    public function deposit(Appointment $a): float
    {
        return $this->pricing->deposit($a->quote);
    }

    public function heldExpired(Appointment $a): bool
    {
        return ! ShopTime::isFuture($a->start_datetime) && $this->deposit($a) > 0
            && in_array($a->appointment_status, ['BOOKED_DEPOSIT_REQUIRED', 'DEPOSIT_VERIFICATION_FAILED'], true);
    }

    /** @return array<string, mixed> */
    public function for(Appointment $a): array
    {
        $s = $a->appointment_status;
        $future = ShopTime::isFuture($a->start_datetime);
        $deposit = $this->deposit($a);
        $unpaidLegacy = in_array($s, ['RESCHEDULED', 'RESCHEDULE_REQUESTED'], true) && $deposit > 0 && ! ((float) ($a->deposit_amount ?? 0)) && ! $a->transaction_id;
        $canPay = $deposit > 0 && $future && (in_array($s, ['BOOKED_DEPOSIT_REQUIRED', 'DEPOSIT_VERIFICATION_FAILED'], true) || $unpaidLegacy);
        $closed = S::isClosed($s);
        $count = (int) ($a->reschedule_count ?? 0);
        $used = $count >= S::RESCHEDULE_LIMIT;
        $canReschedule = $s !== null && in_array($s, S::RESCHEDULABLE, true) && ! $used && $future;

        $blocked = null;
        if (! $canReschedule) {
            $blocked = match (true) {
                $closed => 'This appointment is cancelled.',
                ! $future => 'This appointment has already started or passed.',
                $used => 'You have already rescheduled this appointment twice. Further rescheduling is not allowed. Please contact the artist for any changes.',
                default => "This appointment can't be rescheduled right now.",
            };
        }

        return [
            'canPay' => $canPay,
            'heldExpired' => $this->heldExpired($a),
            'canReschedule' => $canReschedule,
            'canCancel' => ! $closed && $future,
            'canConfirm' => $s !== null && in_array($s, S::CONFIRMABLE, true) && $s !== 'CONFIRMED' && $future,
            'rescheduleBlockedReason' => $blocked,
            'rescheduleUsed' => $used,
            'reschedulesLeft' => max(0, S::RESCHEDULE_LIMIT - $count),
            'rescheduleLimit' => S::RESCHEDULE_LIMIT,
        ];
    }
}
