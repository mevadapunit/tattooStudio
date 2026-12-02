<?php

declare(strict_types=1);

namespace App\Domain\Customer\Actions;

use App\Domain\Customer\DTOs\SlotChoice;
use App\Domain\Customer\Exceptions\CustomerRuleViolation;
use App\Domain\Customer\Queries\CustomerRecords;
use App\Domain\Customer\Services\AppointmentPermissions;
use App\Domain\Customer\Services\BookingMailer;
use App\Domain\Customer\Services\QuotePricing;
use App\Domain\Customer\Services\SlotFinder;
use App\Domain\Customer\Support\ShopTime;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Reschedule (up to AppointmentStatus::RESCHEDULE_LIMIT times). After a rejected deposit the booking
 * goes back to Deposit Required; while a deposit is pending the status is kept; otherwise RESCHEDULED.
 */
final class RescheduleAppointment
{
    public function __construct(
        private readonly AppointmentPermissions $permissions,
        private readonly SlotFinder $slots,
        private readonly QuotePricing $pricing,
        private readonly BookingMailer $mailer,
        private readonly CustomerRecords $records,
    ) {}

    public function handle(Appointment $a, SlotChoice $slot): Appointment
    {
        $perm = $this->permissions->for($a);
        if (! $perm['canReschedule']) {
            throw CustomerRuleViolation::conflict($perm['rescheduleBlockedReason'] ?? "This appointment can't be rescheduled.");
        }
        if (! $a->artist_id) {
            throw CustomerRuleViolation::conflict('This appointment has no artist.');
        }
        $start = ShopTime::at($slot->date, $slot->time);
        $current = ShopTime::parse($a->start_datetime);
        if ($current !== null && $current->equalTo($start)) {
            throw CustomerRuleViolation::badRequest("That's your current time. Pick a different slot to reschedule.", ['time' => 'Pick a different slot.']);
        }

        $hours = $this->hours($a);
        $prev = $a->appointment_status;
        $next = match ($prev) {
            'DEPOSIT_VERIFICATION_FAILED' => 'BOOKED_DEPOSIT_REQUIRED',
            'BOOKED_DEPOSIT_REQUIRED', 'DEPOSIT_SUBMITTED' => $prev,
            default => 'RESCHEDULED',
        };

        DB::transaction(function () use ($a, $slot, $start, $hours, $prev, $next): void {
            User::whereKey($a->artist_id)->lockForUpdate()->first();
            $travel = $this->slots->assertBookable((int) $a->artist_id, $slot->date, $slot->time, $hours, $slot->travelConfirmed, $a);
            $data = [
                'old_start_datetime' => $a->start_datetime,
                'old_end_datetime' => $a->end_datetime,
                'start_datetime' => $start->format('Y-m-d H:i:s'),
                'end_datetime' => $start->addMinutes((int) round($hours * 60))->format('Y-m-d H:i:s'),
                'availability' => $slot->date,
                'reschedule_count' => (int) ($a->reschedule_count ?? 0) + 1,
                'appointment_status' => $next,
            ];
            if ($travel) {
                $data['message'] = $this->slots->travelLine($travel);
            } elseif (SlotFinder::travelFromMessage($a->message) !== null) {
                $data['message'] = null;
            }
            if ($prev === 'DEPOSIT_VERIFICATION_FAILED') {
                $data += ['deposit_amount' => null, 'transaction_id' => null, 'payment_method' => null, 'reason' => null];
            }
            $updated = Appointment::whereKey($a->id)
                ->where('reschedule_count', $a->reschedule_count)
                ->where('appointment_status', $prev)
                ->update($data);
            if ($updated === 0) {
                throw CustomerRuleViolation::conflict('This appointment changed while you were rescheduling. Please refresh and try again.');
            }
        });

        $fresh = $this->records->reload($a);
        if ($prev === 'DEPOSIT_VERIFICATION_FAILED') {
            // Re-booking after a rejected deposit: one deposit email.
            $this->mailer->safely(fn () => $this->mailer->sendDepositRequired($fresh, $fresh->artist, $fresh->quote->loadMissing('user')));
        } else {
            $this->mailer->safely(fn () => $this->mailer->sendRescheduledToCustomer($fresh));
            $this->mailer->safely(fn () => $this->mailer->sendRescheduledToArtist($fresh));
        }

        return $fresh;
    }

    /** Session length: the quote's estimate, else the booked length, else 1 h. */
    private function hours(Appointment $a): float
    {
        if ($a->quote?->estimate_time) {
            return $this->pricing->hours($a->quote->estimate_time);
        }
        $s = ShopTime::parse($a->start_datetime);
        $e = ShopTime::parse($a->end_datetime);

        return $s && $e ? min(max(($e->getTimestamp() - $s->getTimestamp()) / 3600, 0.5), 12.0) : 1.0;
    }
}
