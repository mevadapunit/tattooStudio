<?php

// app/Console/Commands/SendAppointmentReminders.php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Appointment;
use App\Mail\AppointmentReminderMail;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';
    protected $description = 'Send one-time reminder emails for appointments scheduled for tomorrow';

    public function handle()
    {
        $now = Carbon::now('America/Los_Angeles');
        $oneDayFromNow = $now->copy()->timezone('America/Los_Angeles')->addDay();
        $twoDaysFromNow = $now->copy()->timezone('America/Los_Angeles')->addDays(2);

        // Get appointments that start in exactly 1 day and haven't been reminded yet
        $appointments = Appointment::whereIn('appointment_status', ['BOOKED_NO_DEPOSIT', 'DEPOSIT_VERIFIED', 'CONFIRMED'])
            ->where('start_datetime', '>=', $oneDayFromNow)
            ->where('start_datetime', '<=', $twoDaysFromNow)
            ->whereNull('reminder_sent_at')
            ->get();

        foreach ($appointments as $appointment) {
            $this->sendGentleReminderEmail($appointment);
            $appointment->update(['reminder_sent_at' => $now]);
        }

        Log::info('Appointment reminder emails sent successfully!');
    }

    private function sendGentleReminderEmail($appointment)
    {
        $emailData = [
            'appointment' => $appointment,
            'user' => $appointment->user,
            'artist' => $appointment->artist,
            'quote' => $appointment->quote,
            //'confirmUrl' => route('public.customer.confirm-appointment', $appointment->appointment_identifier),
            'rescheduleUrl' => route('public.customer.reschedule-appointment', $appointment->appointment_identifier),
            'cancelUrl' => route('public.customer.cancel-appointment', $appointment->appointment_identifier),
        ];

        Mail::send('artists.direct-access-page.appointment-booking.emails.appointment_gentle_reminder', $emailData, function ($message) use ($appointment) {
            $message->to($appointment->user->email)
                ->subject('Gentle Reminder: Confirm Your Tattoo Appointment – Appointment ID: #'
                    . $appointment->appointment_identifier
                );
        });
    }
}
