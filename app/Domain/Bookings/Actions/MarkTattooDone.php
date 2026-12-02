<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Actions;

use App\Domain\Bookings\Exceptions\BookingConflict;
use App\Domain\Bookings\Services\ReviewRequests;
use App\Models\Appointment;
use Illuminate\Support\Carbon;

/**
 * "Tattoo done" (front desk can mark it too): the customer is emailed a link to review the tattoo,
 * once per appointment. Undo doesn't send anything; done again reuses the first request.
 */
final class MarkTattooDone
{
    private const CLOSED = ['CANCELLED', 'CANCELLATION_REQUESTED', 'REFUND_INITIATED', 'REFUND_COMPLETED'];

    private const DEPOSIT_OPEN = ['BOOKED_DEPOSIT_REQUIRED', 'DEPOSIT_SUBMITTED', 'DEPOSIT_VERIFICATION_FAILED'];

    public function __construct(private readonly ReviewRequests $reviews) {}

    /** Returns the toast message. */
    public function handle(Appointment $appointment, bool $done): string
    {
        $status = (string) $appointment->appointment_status;
        if ($done) {
            if (in_array($status, self::CLOSED, true)) {
                throw new BookingConflict("A cancelled appointment can't be marked as done.");
            }
            if (in_array($status, self::DEPOSIT_OPEN, true)) {
                throw new BookingConflict("The deposit hasn't been verified yet, so the tattoo can't be marked as done.");
            }
            $start = $appointment->start_datetime ? Carbon::parse($appointment->start_datetime->format('Y-m-d H:i:s'), 'America/Los_Angeles') : null;
            if ($start && $start->isFuture()) {
                throw new BookingConflict("This session hasn't started yet.");
            }
        }

        $completedAt = $done ? ($appointment->getAttribute('completed_at') ?: now()->format('Y-m-d H:i:s')) : null;
        Appointment::whereKey($appointment->id)->update(['completed_at' => $completedAt]);
        $appointment->setAttribute('completed_at', $completedAt);
        if (! $done) {
            return 'Marked as not done.';
        }
        $note = $this->reviews->forAppointment($appointment)->message($appointment->user?->name);

        return 'Marked as done.'.($note ? " {$note}" : '');
    }
}
