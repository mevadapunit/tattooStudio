<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Appointment;
use App\Models\Quote;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SendAppointmentInformedConsentAndMedicalHistory extends Command
{
    protected $signature = 'appointment:send-informed-consent';
    protected $description = 'Send informed consent and medical history links 2 hours before confirmed or rescheduled appointments';

    public function handle()
    {
        $now = Carbon::now('America/Los_Angeles');

        // Fetch all CONFIRMED or RESCHEDULED appointments
        $appointments = Appointment::with('user', 'quote')
            ->whereIn('appointment_status', ['CONFIRMED', 'RESCHEDULED'])
            ->where('isarchive', 0)
            ->get();

        foreach ($appointments as $appointment) {
            // Calculate the "2 hours before" time for this appointment
            $twoHoursBefore = Carbon::parse($appointment->start_datetime)->subHours(2);

            // Check if the current time is within a 1-minute window of the "2 hours before" time
            if ($now->between($twoHoursBefore->copy()->subMinute(), $twoHoursBefore->copy()->addMinute())) {
                if ($appointment->quote && $appointment->quote->link_send_status != '1') {
                    $this->sendEmail($appointment);
                    $appointment->quote->update(['pdf_path' =>null,'link_send_status' => '1']);
                }
            }

        }

        $this->info('Informed consent emails sent successfully!');
    }

    private function sendEmail($appointment)
    {
        try {
            // Signed, expiring /consent/<token> link (App\Domain\Bookings\Services\ConsentLinkMailer).
            app(\App\Domain\Bookings\Services\ConsentLinkMailer::class)
                ->send($appointment->quote, $appointment->appointment_identifier, $appointment->user->email);
        } catch (\Throwable $th) {
            Log::error("Email sending failed for appointment ID {$appointment->id}: " . $th->getMessage());
        }
    }
}
