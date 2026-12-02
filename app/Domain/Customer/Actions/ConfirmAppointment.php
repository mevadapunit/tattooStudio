<?php

declare(strict_types=1);

namespace App\Domain\Customer\Actions;

use App\core\notification\NotificationInterface;
use App\Domain\Customer\Enums\AppointmentStatus;
use App\Domain\Customer\Exceptions\CustomerRuleViolation;
use App\Domain\Customer\Queries\CustomerRecords;
use App\Domain\Customer\Support\ShopTime;
use App\Models\Appointment;

/** "Confirm" link from emails: only from statuses already cleared to go ahead. Returns [appointment, already]. */
final class ConfirmAppointment
{
    public function __construct(
        private readonly NotificationInterface $notifications,
        private readonly CustomerRecords $records,
    ) {}

    /** @return array{0: Appointment, 1: bool} */
    public function handle(Appointment $a): array
    {
        $s = $a->appointment_status;
        if ($s === 'CONFIRMED') {
            return [$a, true];
        }
        if ($s === null || ! in_array($s, AppointmentStatus::CONFIRMABLE, true)) {
            throw CustomerRuleViolation::conflict(match (true) {
                AppointmentStatus::isClosed($s) => "This appointment was cancelled and can't be confirmed.",
                in_array($s, ['BOOKED_DEPOSIT_REQUIRED', 'DEPOSIT_VERIFICATION_FAILED'], true) => 'Please submit your deposit first. The appointment is confirmed once the artist verifies it.',
                $s === 'DEPOSIT_SUBMITTED' => "Your deposit is waiting for the artist to verify it. You'll be confirmed automatically once it's verified.",
                default => "This appointment can't be confirmed right now.",
            });
        }
        if (! ShopTime::isFuture($a->start_datetime)) {
            throw CustomerRuleViolation::conflict('This appointment has already passed.');
        }
        if (Appointment::whereKey($a->id)->where('appointment_status', $s)->update(['appointment_status' => 'CONFIRMED']) === 0) {
            throw CustomerRuleViolation::conflict('This appointment changed in the meantime. Please refresh and try again.');
        }

        $fresh = $this->records->reload($a);
        try {
            $this->notifications->createNotification([
                'receiver_id' => $fresh->artist_id,
                'sender_id' => $fresh->user_id,
                'title' => 'Appointment confirmed by customer – #'.$fresh->appointment_identifier,
                'message' => ($fresh->user->name ?? 'The customer').' confirmed "'.($fresh->design_name ?: 'their appointment').'" on '
                    .ShopTime::dateLabel($fresh->start_datetime).' at '.ShopTime::timeLabel($fresh->start_datetime).'.',
                'eRead' => false,
                'created_at' => now('America/Los_Angeles'),
            ]);
        } catch (\Throwable) {
            // The confirmation stands even if the bell can't be written.
        }

        return [$fresh, false];
    }
}
