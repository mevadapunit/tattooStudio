<?php

declare(strict_types=1);

namespace App\Domain\Customer\Services;

use App\core\notification\NotificationInterface;
use App\Models\Appointment;
use App\Models\Quote;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Emails and in-app notifications of the customer booking flow, copied from
 * App\Http\Controllers\Customers\AppointmentController so the SPA sends exactly the same messages
 * (same Blade mail views, subjects, recipients and notification texts).
 * Every send is wrapped by the caller-facing `safely()` so a mail error never undoes a saved booking.
 */
final class BookingMailer
{
    public function __construct(private readonly NotificationInterface $notifications) {}

    /** Run a send; log instead of failing the request. */
    public function safely(callable $send): void
    {
        try {
            $send();
        } catch (\Throwable $e) {
            Log::error('Customer booking email failed: '.$e->getMessage());
        }
    }

    private function notify(array $data): void
    {
        $this->notifications->createNotification($data + ['eRead' => false, 'created_at' => now('America/Los_Angeles')]);
    }

    private function la($value, ?Carbon $fallback = null): Carbon
    {
        return $value ? Carbon::parse($value)->timezone('America/Los_Angeles') : ($fallback ?? Carbon::now('America/Los_Angeles'));
    }

    public function sendDepositRequired(Appointment $appointment, User $artist, Quote $quote): void
    {
        $emailData = [
            'appointment' => $appointment,
            'artist' => $artist,
            'user' => $quote->user,
            'quote' => $quote,
            'rescheduleUrl' => route('public.customer.reschedule-appointment', $appointment->appointment_identifier),
            'cancelUrl' => route('public.customer.cancel-appointment', $appointment->appointment_identifier),
        ];
        Mail::send('artists.direct-access-page.appointment-booking.emails.appointment_deposit', $emailData, function ($message) use ($appointment) {
            $message->to($appointment->user->email)
                ->subject('Deposit Required for Your Tattoo Appointment – Appointment ID: #'.$appointment->appointment_identifier);
        });

        $startDT = $this->la($appointment->start_datetime);
        $text = "Your appointment with <strong>{$artist->name}</strong> for a <strong>{$appointment->design_name}</strong> has been requested.<br><br>";
        $text .= '<strong>Appointment Date:</strong> '.$startDT->format('m/d/Y').'<br>';
        $text .= '<strong>Appointment Time:</strong> '.$startDT->format('h:i A').'<br>';
        $text .= '<strong>Deposit Amount:</strong> $'.number_format($quote->deposit_amount, 2).'<br><br>';
        $submitTransactionUrl = route('public.customer.submit-transaction', $appointment->appointment_identifier);
        $text .= "<strong>Submit Transaction:</strong> <a href='{$submitTransactionUrl}' style='color: #28a745; text-decoration: none;'target='_blank'>Click here</a><br>";

        $this->notify([
            'receiver_id' => $appointment->user_id,
            'sender_id' => $appointment->artist_id,
            'title' => 'Deposit Required for Your Tattoo Appointment – Appointment ID: #'.$appointment->appointment_identifier,
            'message' => $text,
        ]);
    }

    public function sendConfirmedToCustomer(Appointment $appointment): void
    {
        $verified = $appointment->deposit_required === 'Yes' && $appointment->deposit_amount > 0 && $appointment->appointment_status === 'CONFIRMED';
        $title = ($verified ? 'Deposit Verified: Your Appointment is Confirmed – Appointment ID: #' : 'Your Appointment is Confirmed – Appointment ID: #').$appointment->appointment_identifier;

        $emailData = [
            'appointment' => $appointment,
            'user' => $appointment->user,
            'artist' => $appointment->artist,
            'quote' => $appointment->quote,
            'confirmUrl' => route('public.customer.confirm-appointment', $appointment->appointment_identifier),
            'rescheduleUrl' => route('public.customer.reschedule-appointment', $appointment->appointment_identifier),
            'cancelUrl' => route('public.customer.cancel-appointment', $appointment->appointment_identifier),
        ];
        Mail::send('artists.direct-access-page.appointment-booking.emails.appointment_reminder', $emailData, function ($message) use ($appointment, $title) {
            $message->to($appointment->user->email)->subject($title);
        });

        $artist = $appointment->artist;
        $text = $verified
            ? "Your deposit cleared, and your appointment with <strong>{$artist->name}</strong> for a <strong>{$appointment->design_name}</strong> is confirmed.<br><br>"
            : "Your appointment with <strong>{$artist->name}</strong> for a <strong>{$appointment->design_name}</strong> is confirmed.<br><br>";
        $startDT = $this->la($appointment->start_datetime);
        $text .= '<strong>Appointment Date:</strong> '.$startDT->format('m/d/Y').'<br>';
        $text .= '<strong>Appointment Time:</strong> '.$startDT->format('h:i A').'<br>';
        $text .= '<strong>Quoted Amount:</strong> $'.number_format($appointment->total_quote, 2).'<br>';
        if ($appointment->deposit_amount > 0) {
            $text .= '<strong>Deposited Amount:</strong> $'.number_format($appointment->deposit_amount, 2).'<br>';
            $text .= '<strong>Payment Method:</strong> '.($appointment->payment_method ?? 'N/A').'<br>';
        }
        $text .= '<br>';
        $text .= "<strong>View Appointment:</strong> <a href='{$emailData['confirmUrl']}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";
        $text .= "<strong>Reschedule:</strong> <a href='{$emailData['rescheduleUrl']}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";
        $text .= "<strong>Cancel:</strong> <a href='{$emailData['cancelUrl']}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";

        $this->notify([
            'receiver_id' => $appointment->user_id,
            'sender_id' => $appointment->artist_id,
            'title' => $title,
            'message' => $text,
        ]);
    }

    public function sendConfirmedToArtist(Appointment $appointment): bool
    {
        $artist = $appointment->artist;
        $user = $appointment->user;
        try {
            Mail::send('artists.direct-access-page.appointment-booking.emails.appointment_confirmed_artist', [
                'appointment' => $appointment,
                'artist' => $artist,
                'user' => $user,
                'viewAppointmentUrl' => route('admin.getAppointment'),
            ], function ($message) use ($artist, $appointment) {
                $message->to($artist->email)->subject('Appointment Confirmed – Appointment ID: #'.$appointment->appointment_identifier);
            });
            $start = $this->la($appointment->start_datetime);
            $end = $this->la($appointment->end_datetime, $start->copy()->addHour());
            $this->notify([
                'receiver_id' => $artist->id,
                'sender_id' => $user->id,
                'title' => 'Appointment Confirmed – Appointment ID: #'.$appointment->appointment_identifier,
                'message' => 'The appointment for '.$appointment->design_name.' is Confirmed by '.$user->name
                    .'. Appointment Date: '.$start->format('m/d/Y').'. Appointment Time: '.$start->format('h:i A').' to '.$end->format('h:i A'),
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send confirmation email to artist: '.$e->getMessage());

            return false;
        }
    }

    public function sendRescheduledToCustomer(Appointment $appointment): void
    {
        $artist = $appointment->artist;
        Mail::send('artists.direct-access-page.appointment-booking.emails.appointment_rescheduled', [
            'appointment' => $appointment,
            'artist' => $artist,
            'user' => $appointment->user,
        ], function ($message) use ($appointment) {
            $message->to($appointment->user->email)->subject('Your Appointment Is Rescheduled – Appointment ID: #'.$appointment->appointment_identifier);
        });

        $text = "Your appointment with <strong>{$artist->name}</strong> for a <strong>{$appointment->design_name}</strong> has been rescheduled.<br><br>";
        if (! empty($appointment->old_start_datetime) && ! empty($appointment->old_end_datetime)) {
            $text .= '<strong>Old Appointment Date:</strong> '.Carbon::parse($appointment->old_start_datetime)->format('m/d/Y').'<br>';
            $text .= '<strong>Old Appointment Time:</strong> '.Carbon::parse($appointment->old_start_datetime)->format('h:i A').' to '.Carbon::parse($appointment->old_end_datetime)->format('h:i A').'<br><br>';
        }
        $newStart = $this->la($appointment->start_datetime);
        $newEnd = $this->la($appointment->end_datetime, $newStart->copy()->addHour());
        $text .= '<strong>New Appointment Date:</strong> '.$newStart->format('m/d/Y').'<br>';
        $text .= '<strong>New Appointment Time:</strong> '.$newStart->format('h:i A').' to '.$newEnd->format('h:i A').'<br>';
        $text .= '<strong>Quoted Amount:</strong> $'.number_format($appointment->total_quote, 2).'<br>';
        if ($appointment->deposit_amount > 0) {
            $text .= '<strong>Deposited Amount:</strong> $'.number_format($appointment->deposit_amount, 2).'<br>';
            $text .= '<strong>Payment Method:</strong> '.($appointment->payment_method ?? 'N/A').'<br>';
        }
        $text .= '<br>';
        $rescheduleUrl = route('public.customer.reschedule-appointment', $appointment->appointment_identifier);
        $cancelUrl = route('public.customer.cancel-appointment', $appointment->appointment_identifier);
        $text .= "<strong>View Appointment:</strong> <a href='{$rescheduleUrl}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";
        $text .= "<strong>Cancel:</strong> <a href='{$cancelUrl}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";

        $this->notify([
            'receiver_id' => $appointment->user_id,
            'sender_id' => $appointment->artist_id,
            'title' => 'Your Appointment Is Rescheduled – Appointment ID: #'.$appointment->appointment_identifier,
            'message' => $text,
        ]);
    }

    public function sendRescheduledToArtist(Appointment $appointment): bool
    {
        $artist = $appointment->artist;
        $user = $appointment->user;
        try {
            Mail::send('artists.direct-access-page.appointment-booking.emails.appointment_rescheduled_artist', [
                'appointment' => $appointment,
                'artist' => $artist,
                'user' => $user,
                'viewAppointmentUrl' => route('admin.getAppointment'),
            ], function ($message) use ($artist, $appointment) {
                $message->to($artist->email)->subject('Appointment Is Rescheduled – Appointment ID: #'.$appointment->appointment_identifier);
            });
            $newStart = $this->la($appointment->start_datetime);
            $newEnd = $this->la($appointment->end_datetime, $newStart->copy()->addHour());
            $oldStart = $this->la($appointment->old_start_datetime, $newStart->copy());
            $oldEnd = $this->la($appointment->old_end_datetime, $oldStart->copy()->addHour());
            $this->notify([
                'receiver_id' => $artist->id,
                'sender_id' => $user->id,
                'title' => 'Appointment Is Rescheduled – Appointment ID: #'.$appointment->appointment_identifier,
                'message' => 'The appointment for '.$appointment->design_name.' has been rescheduled by '.$user->name.'.'."\n\n"
                    .'Old Appointment Date: '.$oldStart->format('m/d/Y')."\n"
                    .'Old Appointment Time: '.$oldStart->format('h:i A').' to '.$oldEnd->format('h:i A')."\n\n"
                    .'New Appointment Date: '.$newStart->format('m/d/Y')."\n"
                    .'New Appointment Time: '.$newStart->format('h:i A').' to '.$newEnd->format('h:i A'),
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send reschedule request notification to artist: '.$e->getMessage());

            return false;
        }
    }

    public function sendDepositSubmittedToArtist(Appointment $appointment): bool
    {
        $artist = $appointment->artist;
        $user = $appointment->user;
        try {
            Mail::send('artists.direct-access-page.appointment-booking.emails.deposit_submitted_artist', [
                'appointment' => $appointment,
                'artist' => $artist,
                'user' => $user,
                'viewAppointmentUrl' => route('admin.getAppointment'),
            ], function ($message) use ($artist, $appointment) {
                $message->to($artist->email)->subject('Deposit Submitted by Customer – Appointment ID: #'.$appointment->appointment_identifier);
            });
            $start = $this->la($appointment->start_datetime);
            $end = $this->la($appointment->end_datetime, $start->copy()->addHour());
            $this->notify([
                'receiver_id' => $artist->id,
                'sender_id' => $user->id,
                'title' => 'Deposit Submitted by Customer – Appointment ID: #'.$appointment->appointment_identifier,
                'message' => 'A deposit of $'.number_format($appointment->deposit_amount, 2)
                    .' has been submitted by '.$user->name
                    .' for the appointment on '.$start->format('m/d/Y')
                    .' from '.$start->format('h:i A').' to '.$end->format('h:i A')
                    .'. Payment Method: '.($appointment->payment_method ?? 'N/A')
                    .'. Transaction ID: '.($appointment->transaction_id ?? 'N/A'),
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send deposit submitted email to artist: '.$e->getMessage());

            return false;
        }
    }

    public function sendCancelledToCustomer(Appointment $appointment): void
    {
        $artist = $appointment->artist;
        Mail::send('artists.direct-access-page.appointment-booking.emails.appointment_cancelled', [
            'appointment' => $appointment,
            'artist' => $artist,
            'user' => $appointment->user,
        ], function ($message) use ($appointment) {
            $message->to($appointment->user->email)->subject('Your Appointment Is Cancelled – Appointment ID: #'.$appointment->appointment_identifier);
        });

        $start = $this->la($appointment->start_datetime);
        $end = $this->la($appointment->end_datetime, $start->copy()->addHour());
        $text = "Your appointment with <strong>{$artist->name}</strong> for a <strong>{$appointment->design_name}</strong> has been cancelled.<br><br>";
        $text .= '<strong>Appointment Date:</strong> '.$start->format('m/d/Y').'<br>';
        $text .= '<strong>Appointment Time:</strong> '.$start->format('h:i A').' to '.$end->format('h:i A').'<br>';
        $text .= '<strong>Quoted Amount:</strong> $'.number_format($appointment->total_quote, 2).'<br>';
        if ($appointment->deposit_amount > 0) {
            $text .= '<strong>Deposited Amount:</strong> $'.number_format($appointment->deposit_amount, 2).'<br>';
            $text .= '<strong>Payment Method:</strong> '.($appointment->payment_method ?? 'N/A').'<br>';
            $text .= '<br><p>The Artist has the discretion to refund your deposit, and if so a credit may show up within 5–7 business days.</p><br>';
        }
        $text .= '<br>';
        $detailsUrl = route('public.customer.appointment-booking-success', $appointment->appointment_identifier);
        $text .= "<strong>View Appointment Details:</strong> <a href='{$detailsUrl}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";

        $this->notify([
            'receiver_id' => $appointment->user_id,
            'sender_id' => $appointment->artist_id,
            'title' => 'Your Appointment Is Cancelled – Appointment ID: #'.$appointment->appointment_identifier,
            'message' => $text,
        ]);
    }

    public function sendCancelledToArtist(Appointment $appointment): bool
    {
        $artist = $appointment->artist;
        $user = $appointment->user;
        try {
            Mail::send('artists.direct-access-page.appointment-booking.emails.appointment_cancelled_artist', [
                'appointment' => $appointment,
                'artist' => $artist,
                'user' => $user,
                'viewAppointmentUrl' => route('admin.getAppointment'),
            ], function ($message) use ($artist, $appointment) {
                $message->to($artist->email)->subject('Appointment Cancelled – Appointment ID: #'.$appointment->appointment_identifier);
            });
            $start = $this->la($appointment->start_datetime);
            $end = $this->la($appointment->end_datetime, $start->copy()->addHour());
            $this->notify([
                'receiver_id' => $artist->id,
                'sender_id' => $user->id,
                'title' => 'Appointment Cancelled – Appointment ID: #'.$appointment->appointment_identifier,
                'message' => 'The appointment for '.$appointment->design_name.' has been cancelled by '.$user->name
                    .'. Appointment Date: '.$start->format('m/d/Y').'. Appointment Time: '.$start->format('h:i A').' to '.$end->format('h:i A'),
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send Cancelled notification to artist: '.$e->getMessage());

            return false;
        }
    }
}
