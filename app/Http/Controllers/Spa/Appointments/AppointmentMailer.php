<?php

namespace App\Http\Controllers\Spa\Appointments;

use App\core\notification\NotificationInterface;
use App\Mail\FirstPaymentInvoiceMail;
use App\Models\Appointment;
use App\Models\ArtistData;
use App\Models\BodyPlacementMapping;
use App\Models\PaymentModel;
use App\Models\Placement;
use App\Models\Quote;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * The emails, in-app notifications and side effects the Blade appointment screens send, copied
 * from Admin\Dashboard\DashboardController (status / refund) and Admin\Artist\ArtistAppointmentController
 * (create / edit / reschedule / copy / cancel). Same templates, subjects, recipients and notification
 * texts. Differences: every send is wrapped so a mail failure never turns a saved change into an
 * error, and callers pass the appointment as saved (the Blade update/reschedule passed the stale copy).
 */
class AppointmentMailer
{
    private const TZ = 'America/Los_Angeles';

    public function __construct(private NotificationInterface $notifications)
    {
    }

    private function la($value, ?Carbon $fallback = null): Carbon
    {
        return $value ? Carbon::parse($value)->timezone(self::TZ) : ($fallback ?? Carbon::now(self::TZ));
    }

    private function notify(array $data): void
    {
        try {
            $this->notifications->createNotification($data + ['eRead' => false, 'created_at' => now(self::TZ)]);
        } catch (\Throwable $e) {
            Log::error('SPA appointments: notification not stored - ' . $e->getMessage());
        }
    }

    private function send(string $view, array $data, string $to, string $subject): void
    {
        try {
            Mail::send($view, $data, function ($message) use ($to, $subject) {
                $message->to($to)->subject($subject);
            });
        } catch (\Throwable $e) {
            Log::error("SPA appointments: mail {$view} to {$to} failed - " . $e->getMessage());
        }
    }

    private function links(Appointment $a): array
    {
        return [
            'confirmUrl' => route('public.customer.confirm-appointment', $a->appointment_identifier),
            'rescheduleUrl' => route('public.customer.reschedule-appointment', $a->appointment_identifier),
            'cancelUrl' => route('public.customer.cancel-appointment', $a->appointment_identifier),
        ];
    }

    // ───────────── New booking (store / copy) ─────────────

    /** ArtistAppointmentController::sendQuoteNotificationToArtist */
    public function quoteToArtist(Quote $quote): void
    {
        $artist = $quote->artist;
        $user = $quote->user;
        if (!$artist || !$user) {
            return;
        }
        $this->send('admin.email.new_quote_submitted', [
            'quote' => $quote,
            'user' => $user,
            'artist' => $artist,
            'viewQuoteUrl' => route('admin.getQuote'),
        ], $artist->email, 'New Tattoo Quote Request: ' . $quote->design_name);

        $this->notify([
            'receiver_id' => $artist->id,
            'sender_id' => $user->id,
            'title' => 'New Tattoo Quote Request: ' . $quote->design_name,
            'message' => 'A new quote request has been submitted by ' . $user->name . ' for ' . $quote->design_name,
        ]);
    }

    /** ArtistAppointmentController::sendConfirmedBookigByCustomerEmail */
    public function confirmedToCustomer(Appointment $a): void
    {
        $title = 'Your Appointment is Confirmed – Appointment ID: #' . $a->appointment_identifier;
        $this->send('artists.direct-access-page.appointment-booking.emails.appointment_confirmed_by_customer', [
            'appointment' => $a,
            'user' => $a->user,
            'artist' => $a->artist,
            'quote' => $a->quote,
        ] + $this->links($a), $a->user->email, $title);

        $start = $this->la($a->start_datetime);
        $l = $this->links($a);
        $message = "Your appointment with <strong>{$a->artist?->name}</strong> for a <strong>{$a->design_name}</strong> is Confirmed.<br><br>";
        $message .= '<strong>Appointment Date:</strong> ' . $start->format('m/d/Y') . '<br>';
        $message .= '<strong>Appointment Time:</strong> ' . $start->format('h:i A') . '<br>';
        $message .= "<strong>Quoted Amount:</strong> \$" . number_format((float) $a->total_quote, 2) . '<br><br>';
        $message .= "<strong>View Appointment:</strong> <a href='{$l['confirmUrl']}' style='color: #28a745; text-decoration: none;'target='_blank'>Click here</a><br>";
        $message .= "<strong>Reschedule:</strong> <a href='{$l['rescheduleUrl']}' style='color: #28a745; text-decoration: none;'target='_blank'>Click here</a><br>";
        $message .= "<strong>Cancel:</strong> <a href='{$l['cancelUrl']}' style='color: #28a745; text-decoration: none;'target='_blank'>Click here</a><br>";

        $this->notify(['receiver_id' => $a->user_id, 'sender_id' => $a->artist_id, 'title' => $title, 'message' => $message]);
    }

    /** sendConfirmedBookigByCustomerEmailToArtist (same in both Blade controllers) */
    public function confirmedToArtist(Appointment $a): void
    {
        $artist = $a->artist;
        $user = $a->user;
        if (!$artist || !$user) {
            return;
        }
        $title = 'Appointment Confirmed – Appointment ID: #' . $a->appointment_identifier;
        $this->send('artists.direct-access-page.appointment-booking.emails.appointment_confirmed_artist', [
            'appointment' => $a,
            'artist' => $artist,
            'user' => $user,
            'viewAppointmentUrl' => route('admin.getAppointment'),
        ], $artist->email, $title);

        $start = $this->la($a->start_datetime);
        $end = $this->la($a->end_datetime, $start->copy()->addHour());
        $this->notify([
            'receiver_id' => $artist->id,
            'sender_id' => $user->id,
            'title' => $title,
            'message' => 'The appointment for ' . $a->design_name . ' is Confirmed by ' . $user->name
                . '. Appointment Date: ' . $start->format('m/d/Y')
                . '. Appointment Time: ' . $start->format('h:i A') . ' to ' . $end->format('h:i A'),
        ]);
    }

    // ───────────── Edit / reschedule ─────────────

    /** sendRescheduledEmail (customer; same template + notification in both Blade controllers) */
    public function rescheduledToCustomer(Appointment $a): void
    {
        $title = 'Your Appointment Is Rescheduled – Appointment ID: #' . $a->appointment_identifier;
        $this->send('artists.direct-access-page.appointment-booking.emails.appointment_rescheduled', [
            'appointment' => $a,
            'artist' => $a->artist,
            'user' => $a->user,
        ], $a->user->email, $title);

        $message = "Your appointment with <strong>{$a->artist?->name}</strong> for a <strong>{$a->design_name}</strong> has been rescheduled.<br><br>";
        if (!empty($a->old_start_datetime) && !empty($a->old_end_datetime)) {
            $message .= '<strong>Old Appointment Date:</strong> ' . Carbon::parse($a->old_start_datetime)->format('m/d/Y') . '<br>';
            $message .= '<strong>Old Appointment Time:</strong> ' . Carbon::parse($a->old_start_datetime)->format('h:i A') . ' to ' . Carbon::parse($a->old_end_datetime)->format('h:i A') . '<br><br>';
        }
        $start = $this->la($a->start_datetime);
        $end = $this->la($a->end_datetime, $start->copy()->addHour());
        $message .= '<strong>New Appointment Date:</strong> ' . $start->format('m/d/Y') . '<br>';
        $message .= '<strong>New Appointment Time:</strong> ' . $start->format('h:i A') . ' to ' . $end->format('h:i A') . '<br>';
        $message .= "<strong>Quoted Amount:</strong> \$" . number_format((float) $a->total_quote, 2) . '<br>';
        if ($a->deposit_amount > 0) {
            $message .= "<strong>Deposited Amount:</strong> \$" . number_format((float) $a->deposit_amount, 2) . '<br>';
            $message .= '<strong>Payment Method:</strong> ' . ($a->payment_method ?? 'N/A') . '<br>';
        }
        $message .= '<br>';
        $l = $this->links($a);
        $message .= "<strong>View Appointment:</strong> <a href='{$l['rescheduleUrl']}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";
        $message .= "<strong>Cancel:</strong> <a href='{$l['cancelUrl']}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";

        $this->notify(['receiver_id' => $a->user_id, 'sender_id' => $a->artist_id, 'title' => $title, 'message' => $message]);
    }

    /** ArtistAppointmentController::sendRescheduledEmailToArtist */
    public function rescheduledToArtist(Appointment $a): void
    {
        $artist = $a->artist;
        $user = $a->user;
        if (!$artist || !$user) {
            return;
        }
        $title = 'Appointment Is Rescheduled – Appointment ID: #' . $a->appointment_identifier;
        $this->send('artists.direct-access-page.appointment-booking.emails.appointment_rescheduled_artist', [
            'appointment' => $a,
            'artist' => $artist,
            'user' => $user,
            'viewAppointmentUrl' => route('admin.getAppointment'),
        ], $artist->email, $title);

        $newStart = $this->la($a->start_datetime);
        $newEnd = $this->la($a->end_datetime, $newStart->copy()->addHour());
        $oldStart = $this->la($a->old_start_datetime, $newStart->copy());
        $oldEnd = $this->la($a->old_end_datetime, $oldStart->copy()->addHour());
        $this->notify([
            'receiver_id' => $artist->id,
            'sender_id' => $user->id,
            'title' => $title,
            'message' => 'The appointment for ' . $a->design_name . ' has been rescheduled by ' . $user->name . '.' . "\n\n"
                . 'Old Appointment Date: ' . $oldStart->format('m/d/Y') . "\n"
                . 'Old Appointment Time: ' . $oldStart->format('h:i A') . ' to ' . $oldEnd->format('h:i A') . "\n\n"
                . 'New Appointment Date: ' . $newStart->format('m/d/Y') . "\n"
                . 'New Appointment Time: ' . $newStart->format('h:i A') . ' to ' . $newEnd->format('h:i A'),
        ]);
    }

    /** ArtistAppointmentController::sendRescheduleNotificationEmail (quick reschedule; email only) */
    public function rescheduleNotice(Appointment $a): void
    {
        $this->send('emails.appointment_rescheduled', [
            'appointment' => $a,
            'user' => $a->user,
            'artist' => $a->artist,
            'quote' => $a->quote,
        ], $a->user->email, 'Your Tattoo Appointment Is Rescheduled – Appointment ID: #' . $a->appointment_identifier);
    }

    // ───────────── Cancel ─────────────

    /** sendCancelledEmail (customer; same in both Blade controllers) */
    public function cancelledToCustomer(Appointment $a): void
    {
        $title = 'Your Appointment Is Cancelled – Appointment ID: #' . $a->appointment_identifier;
        $this->send('artists.direct-access-page.appointment-booking.emails.appointment_cancelled', [
            'appointment' => $a,
            'artist' => $a->artist,
            'user' => $a->user,
        ], $a->user->email, $title);

        $start = $this->la($a->start_datetime);
        $end = $this->la($a->end_datetime, $start->copy()->addHour());
        $message = "Your appointment with <strong>{$a->artist?->name}</strong> for a <strong>{$a->design_name}</strong> has been cancelled.<br><br>";
        $message .= '<strong>Appointment Date:</strong> ' . $start->format('m/d/Y') . '<br>';
        $message .= '<strong>Appointment Time:</strong> ' . $start->format('h:i A') . ' to ' . $end->format('h:i A') . '<br>';
        $message .= "<strong>Quoted Amount:</strong> \$" . number_format((float) $a->total_quote, 2) . '<br>';
        if ($a->deposit_amount > 0) {
            $message .= "<strong>Deposited Amount:</strong> \$" . number_format((float) $a->deposit_amount, 2) . '<br>';
            $message .= '<strong>Payment Method:</strong> ' . ($a->payment_method ?? 'N/A') . '<br>';
            $message .= '<br><p>The Artist has the discretion to refund your deposit, and if so a credit may show up within 5–7 business days.</p><br>';
        }
        $message .= '<br>';
        $detailsUrl = route('public.customer.appointment-booking-success', $a->appointment_identifier);
        $message .= "<strong>View Appointment Details:</strong> <a href='{$detailsUrl}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";

        $this->notify(['receiver_id' => $a->user_id, 'sender_id' => $a->artist_id, 'title' => $title, 'message' => $message]);
    }

    /** ArtistAppointmentController::sendCancelledEmailToArtist */
    public function cancelledToArtist(Appointment $a): void
    {
        $artist = $a->artist;
        $user = $a->user;
        if (!$artist || !$user) {
            return;
        }
        $title = 'Appointment Cancelled – Appointment ID: #' . $a->appointment_identifier;
        $this->send('artists.direct-access-page.appointment-booking.emails.appointment_cancelled_artist', [
            'appointment' => $a,
            'artist' => $artist,
            'user' => $user,
            'viewAppointmentUrl' => route('admin.getAppointment'),
        ], $artist->email, $title);

        $start = $this->la($a->start_datetime);
        $end = $this->la($a->end_datetime, $start->copy()->addHour());
        $this->notify([
            'receiver_id' => $artist->id,
            'sender_id' => $user->id,
            'title' => $title,
            'message' => 'The appointment for ' . $a->design_name . ' has been cancelled by ' . $user->name
                . '. Appointment Date: ' . $start->format('m/d/Y')
                . '. Appointment Time: ' . $start->format('h:i A') . ' to ' . $end->format('h:i A'),
        ]);
    }

    // ───────────── Deposit decisions (DashboardController::updateAppointmentStatus) ─────────────

    /** DashboardController::sendReminderEmail (deposit verified → confirmed) */
    public function depositVerified(Appointment $a): void
    {
        $paid = $a->deposit_required === 'Yes' && $a->deposit_amount > 0 && $a->appointment_status === 'CONFIRMED';
        $title = ($paid ? 'Deposit Verified: Your Appointment is Confirmed – Appointment ID: #' : 'Your Appointment is Confirmed – Appointment ID: #') . $a->appointment_identifier;
        $this->send('artists.direct-access-page.appointment-booking.emails.appointment_reminder', [
            'appointment' => $a,
            'user' => $a->user,
            'artist' => $a->artist,
            'quote' => $a->quote,
        ] + $this->links($a), $a->user->email, $title);

        $artistName = $a->artist?->name;
        $message = $paid
            ? "Your deposit cleared, and your appointment with <strong>{$artistName}</strong> for a <strong>{$a->design_name}</strong> is confirmed.<br><br>"
            : "Your appointment with <strong>{$artistName}</strong> for a <strong>{$a->design_name}</strong> is confirmed.<br><br>";
        $start = $this->la($a->start_datetime);
        $message .= '<strong>Appointment Date:</strong> ' . $start->format('m/d/Y') . '<br>';
        $message .= '<strong>Appointment Time:</strong> ' . $start->format('h:i A') . '<br>';
        $message .= "<strong>Quoted Amount:</strong> \$" . number_format((float) $a->total_quote, 2) . '<br>';
        if ($a->deposit_amount > 0) {
            $message .= "<strong>Deposited Amount:</strong> \$" . number_format((float) $a->deposit_amount, 2) . '<br>';
            $message .= '<strong>Payment Method:</strong> ' . ($a->payment_method ?? 'N/A') . '<br>';
        }
        $message .= '<br>';
        $l = $this->links($a);
        $message .= "<strong>View Appointment:</strong> <a href='{$l['confirmUrl']}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";
        $message .= "<strong>Reschedule:</strong> <a href='{$l['rescheduleUrl']}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";
        $message .= "<strong>Cancel:</strong> <a href='{$l['cancelUrl']}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";

        $this->notify(['receiver_id' => $a->user_id, 'sender_id' => $a->artist_id, 'title' => $title, 'message' => $message]);
    }

    /** DashboardController::sendRejectionEmail */
    public function depositRejected(Appointment $a, string $reason): void
    {
        $title = 'Your Deposit Is Rejected – Appointment ID: #' . $a->appointment_identifier;
        $l = $this->links($a);
        $this->send('artists.direct-access-page.appointment-booking.emails.appointment_rejected', [
            'appointment' => $a,
            'artist' => $a->artist,
            'user' => $a->user,
            'reason' => $reason,
            'rescheduleUrl' => $l['rescheduleUrl'],
            'cancelUrl' => $l['cancelUrl'],
        ], $a->user->email, $title);

        $start = $this->la($a->start_datetime);
        $end = $this->la($a->end_datetime, $start->copy()->addHour());
        $message = "We regret to inform you that your deposit for the appointment with <strong>{$a->artist?->name}</strong> has been rejected.<br><br>";
        $message .= '<strong>Appointment Date:</strong> ' . $start->format('m/d/Y') . '<br>';
        $message .= '<strong>Appointment Time:</strong> ' . $start->format('h:i A') . ' to ' . $end->format('h:i A') . '<br>';
        $message .= "<strong>Reason for Rejection:</strong> {$reason}<br><br>";
        $message .= 'To proceed with your appointment, please resubmit your transaction ID after making the deposit payment.<br><br>';
        $message .= "<strong>Deposited Amount:</strong> \$" . number_format((float) $a->deposit_amount, 2) . '<br>';
        $message .= '<strong>Payment Method:</strong> ' . ($a->payment_method ?? 'N/A') . '<br><br>';
        $submitUrl = route('public.customer.submit-transaction', $a->appointment_identifier);
        $message .= "<strong>Resubmit Transaction ID:</strong> <a href='{$submitUrl}' style='color: #28a745; text-decoration: none;'target='_blank'>Click here</a><br>";

        $this->notify(['receiver_id' => $a->user_id, 'sender_id' => $a->artist_id, 'title' => $title, 'message' => $message]);
    }

    /** DashboardController::sendRefundInitiatedEmail */
    public function refundInitiated(Appointment $a): void
    {
        $this->send('artists.direct-access-page.appointment-booking.emails.refund_initiated', [
            'appointment' => $a,
            'artist' => $a->artist,
            'user' => $a->user,
        ], $a->user->email, 'Refund Initiated for Your Appointment – Appointment ID: #' . $a->appointment_identifier);
    }

    /**
     * DashboardController::createDepositSlip: the payment row + first invoice email when a deposit
     * is verified. $byUserId = whoever verified (the Blade code used the signed-in guard id).
     */
    public function createDepositSlip(Appointment $appointment, ?int $byUserId): void
    {
        if (PaymentModel::where('appointment_id', $appointment->id)->exists()) {
            return;
        }
        $artistData = ArtistData::where('artist_id', $appointment->artist_id)->first();
        $shopPercentageValue = $artistData ? (float) $artistData->shop_percentage : 0;
        $artistPercentageValue = 100 - $shopPercentageValue;
        $shopPercentage = round($appointment->deposit_amount * $shopPercentageValue / 100, 2);
        $artistPercentage = round($appointment->deposit_amount * $artistPercentageValue / 100, 2);

        $paymentMethod = strtolower((string) $appointment->payment_method);
        $reimbursed = $paymentMethod === 'cc' ? ($shopPercentageValue == 100 ? 1 : 0) : 1;

        $fees = 0;
        if ($artistData) {
            switch ((int) $artistData->cc_fees) {
                case 2:
                    $fees = round($appointment->deposit_amount * ($artistData->cc_fees_percentage / 100) * ($artistData->shop_percentage / 100), 2);
                    break;
                case 3:
                    $fees = round($appointment->deposit_amount * ($artistData->cc_fees_percentage / 100), 2);
                    break;
                default:
                    $fees = 0;
            }
        }
        if ($reimbursed == 1) {
            $fees = 0;
        }

        $quote = Quote::find($appointment->quote_id);
        $placementId = null;
        if ($quote && $quote->front_back_view) {
            $mapping = BodyPlacementMapping::whereIn('body_placement_value', explode(',', $quote->front_back_view))->first();
            $placementId = $mapping->placement_id ?? null;
        }

        $method = strtolower(str_replace(' ', '_', (string) $appointment->payment_method));
        $payment = new PaymentModel();
        $payment->user_id = $byUserId;
        $payment->artist_id = $appointment->artist_id;
        $payment->customer_id = $appointment->user_id;
        $payment->customers_name = $appointment->user->name;
        $payment->design = $appointment->design_name;
        $payment->placement = $placementId;
        $payment->price = $appointment->total_quote;
        $payment->deposit_total = $appointment->deposit_amount;
        $payment->tips = 0;
        $payment->fees = $fees;
        $payment->total_due = $appointment->total_quote - $appointment->deposit_amount;
        $payment->shop_percentage = $shopPercentage;
        $payment->artist_percentage = $artistPercentage;
        $payment->payment_method = $method;
        $payment->appointment_id = $appointment->id;
        $payment->isarchive = 0;
        $payment->date = now(self::TZ)->format('Y-m-d');
        $payment->deposit_log = json_encode([[
            'date' => now(self::TZ)->toDateTimeString(),
            'amount' => $appointment->deposit_amount,
            'method' => $method,
            'reimbursed' => $reimbursed,
        ]]);
        $payment->save();

        $customer = User::find($appointment->user_id);
        if (!$customer) {
            return;
        }
        try {
            Mail::to($customer->email)->send(new FirstPaymentInvoiceMail([
                'customer' => $customer,
                'artist' => User::find($appointment->artist_id),
                'payment' => $payment,
                'placement' => $payment->placement ? Placement::find($payment->placement) : null,
                'appointment' => $appointment,
            ]));
        } catch (\Throwable $e) {
            Log::error('SPA appointments: first invoice mail failed - ' . $e->getMessage());
        }
    }

    /** PaymentController::sendConsentEmail for one appointment (signed /consent/<token> link). */
    public function consent(Appointment $a): void
    {
        $quote = $a->quote_id ? Quote::find($a->quote_id) : null;
        if (! $quote) {
            return;
        }
        app(\App\Domain\Bookings\Services\ConsentLinkMailer::class)->send($quote, $a->appointment_identifier, $a->user?->email);
        Quote::where('id', $quote->id)->update(['pdf_path' => null, 'link_send_status' => '1']);
    }
}
