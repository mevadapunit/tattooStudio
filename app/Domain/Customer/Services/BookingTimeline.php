<?php

declare(strict_types=1);

namespace App\Domain\Customer\Services;

use App\Domain\Customer\Enums\AppointmentStatus as S;
use App\Domain\Customer\Support\ShopTime;
use App\Models\Appointment;

/** "What happens next?": booking → deposit → verification → booked → tattoo day (reference `timeline()`). */
final class BookingTimeline
{
    public function __construct(private readonly AppointmentPermissions $permissions) {}

    /** @return list<array{key: string, title: string, body: string, state: string}> */
    public function for(Appointment $a): array
    {
        $s = $a->appointment_status;
        $deposit = $this->permissions->deposit($a) > 0;
        $picked = ShopTime::dateLabel($a->created_at);
        $steps = [
            $deposit
                ? $this->step('held', 'Time held for you', "Picked on {$picked}. Pay the deposit to turn it into a booked appointment.", 'done')
                : $this->step('booked', 'Time picked', "Picked on {$picked}.", 'done'),
        ];

        if (S::isClosed($s)) {
            $refund = str_starts_with((string) $s, 'REFUND');
            $steps[] = $this->step(
                'cancelled',
                $s === 'REFUND_COMPLETED' ? 'Refund completed' : ($s === 'REFUND_INITIATED' ? 'Refund initiated' : 'Cancelled'),
                $refund ? 'Your deposit refund has been processed by the artist.' : "This appointment was cancelled. Deposit refunds are at the artist's discretion.",
                $refund ? 'done' : 'failed',
            );

            return $steps;
        }

        $paid = in_array($s, ['DEPOSIT_SUBMITTED', 'DEPOSIT_VERIFIED', 'CONFIRMED', 'RESCHEDULED', 'BOOKED_NO_DEPOSIT'], true);
        $verified = in_array($s, ['DEPOSIT_VERIFIED', 'CONFIRMED', 'RESCHEDULED', 'BOOKED_NO_DEPOSIT'], true);
        $expired = $this->permissions->heldExpired($a);

        if ($deposit) {
            $body = match (true) {
                $expired => "The deposit wasn't paid before the held time, so it wasn't booked.",
                $s === 'DEPOSIT_VERIFICATION_FAILED' => "The artist couldn't verify your payment".($a->reason ? ": {$a->reason}" : '.').' Please submit it again.',
                $paid => 'Sent'.($a->payment_method ? " by {$a->payment_method}" : '').'.',
                default => 'Send it to the artist and tell us the confirmation number.',
            };
            $steps[] = $this->step('deposit', 'Pay your deposit', $body, $s === 'DEPOSIT_VERIFICATION_FAILED' || $expired ? 'failed' : ($paid ? 'done' : 'current'));
            $steps[] = $this->step('verify', 'Artist verifies payment', $verified ? 'Deposit verified.' : 'Usually within 24–48 hours.', $verified ? 'done' : ($s === 'DEPOSIT_SUBMITTED' ? 'current' : 'upcoming'));
        }

        $confirmed = in_array($s, S::GOING_AHEAD, true);
        $steps[] = $this->step(
            'confirmed',
            'Appointment booked',
            $confirmed ? "You're booked. See you on the day!" : ($deposit ? "Booked as soon as your deposit is paid. We'll email you." : "You'll get an email as soon as it's confirmed."),
            $confirmed ? 'done' : 'upcoming',
        );

        $start = ShopTime::parse($a->start_datetime);
        $past = $start !== null && $start->lessThan(ShopTime::now());
        $steps[] = $this->step(
            'session',
            'Tattoo day',
            match (true) {
                $past && ! $confirmed => "This held time has passed without a deposit, so it wasn't booked. Contact the artist or request a new quote.",
                $start !== null => ShopTime::longDate($start).' at '.ShopTime::timeLabel($start).". You'll receive a consent form before your session.",
                default => 'Date to be confirmed.',
            },
            $past && $confirmed ? 'done' : ($past ? 'failed' : ($confirmed ? 'current' : 'upcoming')),
        );

        return $steps;
    }

    /** @return array{key: string, title: string, body: string, state: string} */
    private function step(string $key, string $title, string $body, string $state): array
    {
        return ['key' => $key, 'title' => $title, 'body' => $body, 'state' => $state];
    }
}
