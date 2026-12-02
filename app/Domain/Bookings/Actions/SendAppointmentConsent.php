<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Actions;

use App\Domain\Bookings\Exceptions\BookingConflict;
use App\Domain\Bookings\Services\ConsentLinkMailer;
use App\Domain\Bookings\Support\Mailbox;
use App\Models\Appointment;
use App\Models\Quote;
use Illuminate\Support\Str;

/**
 * Send / resend the consent link for an appointment. An appointment booked without a quote gets
 * one (walk-in type, already booked) so the form has something to attach to.
 */
final class SendAppointmentConsent
{
    public function __construct(private readonly ConsentLinkMailer $mailer) {}

    /** Returns the toast message. */
    public function handle(Appointment $appointment): string
    {
        $email = $appointment->user?->email;
        if (! Mailbox::deliverable($email)) {
            throw new BookingConflict('This customer has no email address.');
        }
        $quote = $appointment->quote_id ? Quote::find($appointment->quote_id) : null;
        if (! $quote) {
            $quote = Quote::create([
                'artist_id' => $appointment->artist_id,
                'user_id' => $appointment->user_id,
                'design_name' => $appointment->design_name,
                'quote_type' => 1,
                'booking_identifier' => Str::random(12),
                'status' => 'AppointmentBooked',
            ]);
            Appointment::whereKey($appointment->id)->update(['quote_id' => $quote->id]);
        }
        if ((string) $quote->link_send_status === '2') {
            throw new BookingConflict('The consent form was already submitted.');
        }
        if (! $this->mailer->send($quote, $appointment->appointment_identifier, $email)) {
            throw new BookingConflict('Failed to send consent email. Please try again.');
        }
        Quote::whereKey($quote->id)->update(['pdf_path' => null, 'link_send_status' => '1']);

        return "Consent form sent to {$email}.";
    }
}
