<?php

declare(strict_types=1);

namespace App\Domain\Customer\Actions;

use App\Domain\Customer\Enums\AppointmentStatus;
use App\Domain\Customer\Enums\QuoteStatus;
use App\Domain\Customer\Exceptions\CustomerRuleViolation;
use App\Domain\Customer\Queries\CustomerRecords;
use App\Domain\Customer\Services\AppointmentPermissions;
use App\Domain\Customer\Services\BookingMailer;
use App\Models\Appointment;
use App\Models\Quote;
use Illuminate\Support\Facades\DB;

/** Cancel (immediate, both parties emailed). A rejected deposit is cleared; the quote becomes CancelledAppointment. */
final class CancelAppointment
{
    public function __construct(
        private readonly AppointmentPermissions $permissions,
        private readonly BookingMailer $mailer,
        private readonly CustomerRecords $records,
    ) {}

    public function handle(Appointment $a, ?string $reason): Appointment
    {
        if (! $this->permissions->for($a)['canCancel']) {
            throw CustomerRuleViolation::conflict(AppointmentStatus::isClosed($a->appointment_status)
                ? 'This appointment is already cancelled.'
                : "This appointment has already taken place and can't be cancelled.");
        }
        $wasRejected = $a->appointment_status === 'DEPOSIT_VERIFICATION_FAILED';
        $reason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;

        DB::transaction(function () use ($a, $wasRejected, $reason): void {
            $updated = Appointment::whereKey($a->id)->where('appointment_status', $a->appointment_status)->update(
                ['appointment_status' => 'CANCELLED', 'reason' => $reason ?? $a->reason] + ($wasRejected ? ['deposit_amount' => null] : []),
            );
            if ($updated === 0) {
                throw CustomerRuleViolation::conflict('This appointment changed in the meantime. Please refresh and try again.');
            }
            if ($a->quote_id) {
                Quote::whereKey($a->quote_id)->update(['status' => QuoteStatus::CancelledAppointment->column()]);
            }
        });

        $fresh = $this->records->reload($a);
        $this->mailer->safely(fn () => $this->mailer->sendCancelledToCustomer($fresh));
        $this->mailer->safely(fn () => $this->mailer->sendCancelledToArtist($fresh));

        return $fresh;
    }
}
