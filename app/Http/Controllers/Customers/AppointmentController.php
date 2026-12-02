<?php

namespace App\Http\Controllers\Customers;

use App\core\appointment\AppointmentInterface;
use App\core\customers\TattoQuoteInterface;
use App\core\notification\NotificationInterface;
use App\Http\Controllers\Controller;
use App\Mail\AppointmentDepositMail;
use App\Models\Quote;
use App\Models\TravelDestination;
use App\Models\User;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use App\Helper\UserHelper;

class AppointmentController extends Controller
{
    private $appointmentInterface;
    private $tattoQuoteInterface;
    private $notificationInterface;

    public function __construct(AppointmentInterface $appointmentInterface,TattoQuoteInterface $tattoQuoteInterface,NotificationInterface $notificationInterface)
    {
        $this->appointmentInterface = $appointmentInterface;
        $this->tattoQuoteInterface = $tattoQuoteInterface;
        $this->notificationInterface = $notificationInterface;
    }

    public function index(Request $request, $booking_identifier)
    {
        $quote = $this->tattoQuoteInterface->getQuoteByBookingIdentifier($booking_identifier);

        if (!$quote) {
            abort(404);
        }

        $existingAppointment = $this->appointmentInterface->getAppointmentByQuoteUserArtist($quote->id, $quote->user_id, $quote->artist_id);

        $availableSlots = [];
        $date = $request->get('date', date('Y-m-d'));
        // Parse the date from MM/DD/YYYY to Y-m-d if it's in MM/DD/YYYY format
        if (strpos($date, '/') !== false) {
            $date = Carbon::createFromFormat('m/d/Y', $date)->format('Y-m-d');
        }

        if ($date) {
            $availableSlots = $this->appointmentInterface->getAvailableSlots($quote->artist_id, $date, $quote->estimate_time,$quote->id);
        }

        return view('artists.direct-access-page.appointment-booking.book-appointment', [
            'quote' => $quote,
            'availableSlots' => $availableSlots,
            'selectedDate' => $date,
            'existingAppointment' => $existingAppointment,
        ]);
    }


    // Helper method to generate time slots
    private function getTimeSlots($date, $artistId, $from, $to)
    {
        $startTime = Carbon::parse($date . ' ' . $from);
        $endTime = Carbon::parse($date . ' ' . $to);
        $slots = [];

        while ($startTime < $endTime) {
            $slotTime = $startTime->format('H:i');
            $slots[] = $slotTime;
            $startTime->addMinutes(30);
        }

        // Remove booked slots
        $bookedSlots = Appointment::where('artist_id', $artistId)
            ->where('availability', $date)
            ->whereIn('status', ['Confirmed', 'Requested'])
            ->pluck('start_datetime')
            ->map(function ($slot) {
                return Carbon::parse($slot)->format('H:i');
            })
            ->toArray();

        $availableSlots = array_diff($slots, $bookedSlots);

        return array_values($availableSlots);
    }

    /**
     * Find the travel destination covering the given date for an artist.
     * Accepts the date in Y-m-d or MM/DD/YYYY (flatpickr) format.
     */
    private function getTravelForDate($artistId, $date)
    {
        if (empty($date) || empty($artistId)) {
            return null;
        }

        try {
            $date = strpos($date, '/') !== false
                ? Carbon::createFromFormat('m/d/Y', $date)->format('Y-m-d')
                : Carbon::parse($date)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }

        return TravelDestination::where('artist_id', $artistId)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->first();
    }


    public function bookNowAppointment(Request $request)
    {
        //echo "<pre>";print_r($request->all());exit;
        $request->validate([
            'artist_id' => 'required|exists:users,id',
            'quote_id' => 'required|exists:quotes,id',
            'availability' => 'required|date',
            'start_time' => 'required|date_format:H:i',
        ]);

        $quote = Quote::findOrFail($request->quote_id);
        $artist = User::findOrFail($request->artist_id);

        // If the artist is travelling on the selected date, ask the customer to confirm
        // before the appointment is actually created.
        if (!$request->boolean('travel_confirmed')) {
            $travel = $this->getTravelForDate($request->artist_id, $request->availability);

            if ($travel) {
                return response()->json([
                    'success' => false,
                    'requires_travel_confirmation' => true,
                    'message' => $artist->name . ' is travelling during the selected date. Please confirm you want to book at the travel location.',
                    'travel' => [
                        'destination_name' => $travel->destination_name,
                        'address' => $travel->address,
                        'address_line_2' => $travel->address_line_2,
                        'city' => $travel->city,
                        'state' => $travel->state,
                        'country' => $travel->country,
                        'zip_code' => $travel->zip_code,
                        'start_date' => $travel->start_date ? $travel->start_date->format('m/d/Y') : null,
                        'end_date' => $travel->end_date ? $travel->end_date->format('m/d/Y') : null,
                    ],
                ]);
            }
        }

        // Calculate the quote price
        $quote_price = 0;
        if (empty($quote->discounted_price) || $quote->discounted_price == 0) {
            $quote_price = $quote->provide_price;
        } else {
            $quote_price = $quote->discounted_price;
        }

        // Update quote status
        $quote->status = "AppointmentBooked";
        $quote->save(); // Save the updated quote status

        // Generate a unique appointment_identifier
        $appointment_identifier = $this->generateUniqueAppointmentIdentifier();

        //$appointmentStatus = $quote->deposit_required === 'Yes' ? 'BOOKED_DEPOSIT_REQUIRED' : 'BOOKED_NO_DEPOSIT';
        //if BOOKED_NO_DEPOSIT directlly update appointmentStatus with CONFIRMED
        $appointmentStatus = $quote->deposit_required === 'Yes' ? 'BOOKED_DEPOSIT_REQUIRED' : 'CONFIRMED';


        $existingAppointment = $this->appointmentInterface->getAppointmentByQuoteUserArtist(
            $request->quote_id,
            $quote->user_id,
            $request->artist_id
        );

        if ($existingAppointment) {

            // Calculate start and end datetime

            $startDatetime = (!empty($request->availability) && !empty($request->start_time))
                ? Carbon::parse($request->availability . ' ' . $request->start_time)->timezone('America/Los_Angeles')
                : Carbon::now('America/Los_Angeles');

            $durationHours = !empty($quote->estimate_time)
                ? (int) explode('-', $quote->estimate_time)[0]
                : 1;

            $endDatetime = $startDatetime->copy()->addHours($durationHours);

            $startDatetime = $startDatetime->format('Y-m-d H:i:s');
            $endDatetime = $endDatetime->format('Y-m-d H:i:s');

            // Increment reschedule count
            $rescheduleCount = $existingAppointment->reschedule_count ?? 0;
            $rescheduleCount++;

            //Reschedule Appointment
            $appointment_status = 'RESCHEDULED';
            if($existingAppointment->appointment_status === 'DEPOSIT_VERIFICATION_FAILED'){
                $appointment_status = 'BOOKED_DEPOSIT_REQUIRED';
                // Update the existing appointment
                $appointmentData = [
                    'old_start_datetime' => $existingAppointment->start_datetime,
                    'old_end_datetime' => $existingAppointment->end_datetime,
                    'start_datetime' => $startDatetime,
                    'end_datetime' => $endDatetime,
                    'deposit_amount' => NULL,
                    'appointment_status' => $appointment_status,
                    'reschedule_count' => $rescheduleCount,
                    'updated_at' => now('America/Los_Angeles'),
                ];
                $appointment = $this->appointmentInterface->updateAppointment($existingAppointment->id, $appointmentData);

                // Send deposit email if required
                if ($quote->deposit_required === 'Yes' && $quote->deposit_amount > 0) {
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
                            ->subject('Deposit Required for Your Tattoo Appointment – Appointment ID: #'
                            . $appointment->appointment_identifier
                        );
                    });

                    $title = 'Deposit Required for Your Tattoo Appointment – Appointment ID: #' . $appointment->appointment_identifier;

                    // Store notification for deposit required
                    $notificationData = [
                        'receiver_id' => $appointment->user_id,
                        'sender_id'   => $appointment->artist_id,
                        'title'       => $title,
                        'message'     => $this->buildDepositNotificationDescription($appointment, $appointment->user, $artist, $quote),
                        'eRead'       => false,
                        'created_at'  => now('America/Los_Angeles'),
                    ];
                    $this->notificationInterface->createNotification($notificationData);
                }
            }else{
                // Update the existing appointment
                $appointmentData = [
                    'old_start_datetime' => $existingAppointment->start_datetime,
                    'old_end_datetime' => $existingAppointment->end_datetime,
                    'start_datetime' => $startDatetime,
                    'end_datetime' => $endDatetime,
                    'appointment_status' => $appointment_status,
                    'reschedule_count' => $rescheduleCount,
                    'updated_at' => now('America/Los_Angeles'),
                ];
                  $appointment = $this->appointmentInterface->updateAppointment($existingAppointment->id, $appointmentData);
            }




             // Send deposit email if required
            if (($quote->deposit_required === 'Yes' && $quote->deposit_amount > 0) && empty(($appointment->deposit_amount > 0))) {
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
                        ->subject('Deposit Required for Your Tattoo Appointment – Appointment ID: #'
                        . $appointment->appointment_identifier
                    );
                });
                $title = 'Deposit Required for Your Tattoo Appointment – Appointment ID: #' . $appointment->appointment_identifier;

                // Store notification for deposit required
                $notificationData = [
                    'receiver_id' => $appointment->user_id,
                    'sender_id'   => $appointment->artist_id,
                    'title'       => $title,
                    'message'     => $this->buildDepositNotificationDescription($appointment, $appointment->user, $artist, $quote),
                    'eRead'       => false,
                    'created_at'  => now('America/Los_Angeles'),
                ];
                $this->notificationInterface->createNotification($notificationData);
            }
            // if ($appointment->appointment_status=== 'RESCHEDULE_REQUESTED' ){
            //     $this->sendRescheduleRequestNotificationToArtist($appointment);
            // }
            //Now directly Reschedule status update when RESCHEDULE appointment
            if ($appointment->appointment_status=== 'RESCHEDULED' ){
                $this->sendRescheduledEmail($appointment);
                $this->sendRescheduledEmailToArtist($appointment);
            }



        } else {

            // Calculate start and end datetime
            $startDatetime = (!empty($request->availability) && !empty($request->start_time))
                ? Carbon::parse($request->availability . ' ' . $request->start_time)->timezone('America/Los_Angeles')
                : Carbon::now('America/Los_Angeles');

            $durationHours = !empty($quote->estimate_time)
                ? (int) explode('-', $quote->estimate_time)[0]
                : 1;

            $endDatetime = $startDatetime->copy()->addHours($durationHours);

            $startDatetime = $startDatetime->format('Y-m-d H:i:s');
            $endDatetime = $endDatetime->format('Y-m-d H:i:s');

            //Book New Your Appointment
            // Create appointment
            $appointmentData = [
                'artist_id' => $request->artist_id,
                'user_id' => $quote->user_id,
                'quote_id' => $request->quote_id,
                'design_name' => $quote->design_name,
                'start_datetime' => $startDatetime,
                'end_datetime' => $endDatetime,
                'total_quote' => $quote_price, // Use the calculated quote price
                // 'deposit_amount' => $quote->deposit_amount,
                'deposit_required' => $quote->deposit_required,
                'notes' => $quote->description,
                'appointment_status' => $appointmentStatus,
                'appointment_identifier' => $appointment_identifier,
                'created_at' => now('America/Los_Angeles'),
            ];

            $appointment = $this->appointmentInterface->createAppointment($appointmentData);

             // Send deposit email if required
            if ($quote->deposit_required === 'Yes' && $quote->deposit_amount > 0) {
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
                        ->subject('Deposit Required for Your Tattoo Appointment – Appointment ID: #'
                        . $appointment->appointment_identifier
                    );
                });

                $title = 'Deposit Required for Your Tattoo Appointment – Appointment ID: #' . $appointment->appointment_identifier;

                // Store notification for deposit required
                $notificationData = [
                    'receiver_id' => $appointment->user_id,
                    'sender_id'   => $appointment->artist_id,
                    'title'       => $title,
                    'message'     => $this->buildDepositNotificationDescription($appointment, $appointment->user, $artist, $quote),
                    'eRead'       => false,
                    'created_at'  => now('America/Los_Angeles'),
                ];
                $this->notificationInterface->createNotification($notificationData);
            }
            if ($appointment->appointment_status=== 'CONFIRMED' ){
                $this->sendReminderEmail($appointment);
                $this->sendConfirmedBookigByCustomerEmailToArtist($appointment);
                // Convert the customer using the helper
                UserHelper::convertToCustomer($appointment);
            }

            /*// Check if the user ID is 237 or 238 and the appointment status is CONFIRMED
            $allowedUserIds = [264,237,238];
            if (in_array($appointment->user->id, $allowedUserIds) && $appointment->appointment_status == 'CONFIRMED') {
                // Instantiate the SendAppointmentReminders command and call its handle method
                $reminderCommand = new \App\Console\Commands\SendAppointmentReminders();
                $reminderCommand->handle();
            }*/
        }



        // Return JSON response for AJAX requests
        return response()->json([
            'success' => true,
            //'redirect_url' => route('public.customer.appointment-booking-success', $appointment->id),
            'redirect_url' => route('public.customer.appointment-booking-success', $appointment->appointment_identifier),
        ]);
    }
    protected function buildDepositNotificationDescription($appointment, $user, $artist, $quote)
    {
        $message = "";
        // $message = "Your Appointment Deposit Requested – Appointment ID: #{$appointment->appointment_identifier}<br><br>";
        // $message .= "Hello {$user->name},<br><br>";
        $message .= "Your appointment with <strong>{$artist->name}</strong> for a <strong>{$appointment->design_name}</strong> has been requested.<br><br>";

        $startDT = $appointment->start_datetime
            ? \Carbon\Carbon::parse($appointment->start_datetime)->timezone('America/Los_Angeles')
            : \Carbon\Carbon::now('America/Los_Angeles');

        $message .= "<strong>Appointment Date:</strong> " . $startDT->format('m/d/Y') . "<br>";
        $message .= "<strong>Appointment Time:</strong> " . $startDT->format('h:i A') . "<br>";
        $message .= "<strong>Deposit Amount:</strong> \$" . number_format($quote->deposit_amount, 2) . "<br><br>";

        $submitTransactionUrl = route('public.customer.submit-transaction', $appointment->appointment_identifier);
        $message .= "<strong>Submit Transaction:</strong> <a href='{$submitTransactionUrl}' style='color: #28a745; text-decoration: none;'target='_blank'>Click here</a><br>";

        return $message;
    }




    private function sendReminderEmail($appointment)
    {
        $emailData = [
            'appointment' => $appointment,
            'user' => $appointment->user,
            'artist' => $appointment->artist,
            'quote' => $appointment->quote,
            'confirmUrl' => route('public.customer.confirm-appointment', $appointment->appointment_identifier),
            'rescheduleUrl' => route('public.customer.reschedule-appointment', $appointment->appointment_identifier),
            'cancelUrl' => route('public.customer.cancel-appointment', $appointment->appointment_identifier),
        ];

        Mail::send('artists.direct-access-page.appointment-booking.emails.appointment_reminder', $emailData, function ($message) use ($appointment) {
            $message->to($appointment->user->email);
            // Set subject based on deposit and status
            if ($appointment->deposit_required === 'Yes' && $appointment->deposit_amount > 0 && $appointment->appointment_status === 'CONFIRMED') {
                $message->subject('Deposit Verified: Your Appointment is Confirmed – Appointment ID: #'
                    . $appointment->appointment_identifier
                );
            } else {
                $message->subject('Your Appointment is Confirmed – Appointment ID: #'
                    . $appointment->appointment_identifier
                );
            }
        });
        // Set notification title based on deposit and status
        if ($appointment->deposit_required === 'Yes' && $appointment->deposit_amount > 0 && $appointment->appointment_status === 'CONFIRMED') {
            $title = 'Deposit Verified: Your Appointment is Confirmed – Appointment ID: #' . $appointment->appointment_identifier;
        } else {
            $title = 'Your Appointment is Confirmed – Appointment ID: #' . $appointment->appointment_identifier;
        }

        // Store notification for appointment reminder
        $notificationData = [
            'receiver_id' => $appointment->user_id,
            'sender_id'   => $appointment->artist_id,
            'title'       => $title,
            'message'     => $this->buildReminderNotificationDescription($appointment, $appointment->user, $appointment->artist),
            'eRead'       => false,
            'created_at'  => now('America/Los_Angeles'),
        ];

        $this->notificationInterface->createNotification($notificationData);
    }

    protected function buildReminderNotificationDescription($appointment, $user, $artist)
    {
        $message = "";

        if ($appointment->deposit_required === 'Yes' && $appointment->deposit_amount > 0 && $appointment->appointment_status === 'CONFIRMED') {
            $message .= "Your deposit cleared, and your appointment with <strong>{$artist->name}</strong> for a <strong>{$appointment->design_name}</strong> is confirmed.<br><br>";
        } else {
            $message .= "Your appointment with <strong>{$artist->name}</strong> for a <strong>{$appointment->design_name}</strong> is confirmed.<br><br>";
        }

        $startDT = $appointment->start_datetime
        ? \Carbon\Carbon::parse($appointment->start_datetime)->timezone('America/Los_Angeles')
        : \Carbon\Carbon::now('America/Los_Angeles');

        $message .= "<strong>Appointment Date:</strong> " . $startDT->format('m/d/Y') . "<br>";
        $message .= "<strong>Appointment Time:</strong> " . $startDT->format('h:i A') . "<br>";
        $message .= "<strong>Quoted Amount:</strong> \$" . number_format($appointment->total_quote, 2) . "<br>";

        // Conditionally display deposit and payment method
        if ($appointment->deposit_amount > 0) {
            $message .= "<strong>Deposited Amount:</strong> \$" . number_format($appointment->deposit_amount, 2) . "<br>";
            $message .= "<strong>Payment Method:</strong> " . ($appointment->payment_method ?? 'N/A') . "<br>";
        }

        $message .= "<br>";

        $confirmUrl = route('public.customer.confirm-appointment', $appointment->appointment_identifier);
        $rescheduleUrl = route('public.customer.reschedule-appointment', $appointment->appointment_identifier);
        $cancelUrl = route('public.customer.cancel-appointment', $appointment->appointment_identifier);

        $message .= "<strong>View Appointment:</strong> <a href='{$confirmUrl}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";
        $message .= "<strong>Reschedule:</strong> <a href='{$rescheduleUrl}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";
        $message .= "<strong>Cancel:</strong> <a href='{$cancelUrl}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";

        return $message;
    }


    /**
     * Send reminder email to the artist when an appointment is confirmed.
     */
    private function sendConfirmedBookigByCustomerEmailToArtist($appointment)
    {
        $artist = $appointment->artist;
        $user = $appointment->user;

        $emailData = [
            'appointment' => $appointment,
            'artist' => $artist,
            'user' => $user,
            'viewAppointmentUrl' => route('admin.getAppointment'),
        ];

        try {
            Mail::send('artists.direct-access-page.appointment-booking.emails.appointment_confirmed_artist', $emailData, function ($message) use ($artist, $appointment) {
                $message->to($artist->email)
                        ->subject('Appointment Confirmed – Appointment ID: #' . $appointment->appointment_identifier);
            });
            // Format the date and time
           $StartDateTime = $appointment->start_datetime
            ? Carbon::parse($appointment->start_datetime)->timezone('America/Los_Angeles')
            : Carbon::now('America/Los_Angeles');

            $EndDateTime = $appointment->end_datetime
                ? Carbon::parse($appointment->end_datetime)->timezone('America/Los_Angeles')
                : $StartDateTime->copy()->addHour();

            // Store notification
            $notificationData = [
                'receiver_id' => $artist->id,
                'sender_id' => $user->id,
                'title' =>'Appointment Confirmed – Appointment ID: #' . $appointment->appointment_identifier,
                'message' => 'The appointment for ' . $appointment->design_name .
                    ' is Confirmed by ' . $user->name .
                    '. Appointment Date: ' . $StartDateTime->format('m/d/Y') .
                    '. Appointment Time: ' . $StartDateTime->format('h:i A') .
                    ' to ' . $EndDateTime->format('h:i A'),
                'eRead' => false,
                'created_at' => now('America/Los_Angeles'),
            ];

            $this->notificationInterface->createNotification($notificationData);
            return true;
        } catch (\Exception $e) {
            \Log::error('Failed to send confirmation email to artist: ' . $e->getMessage());
            return false;
        }
    }
    /**
     * Send reschedule request notification to Customer
     */
    private function sendRescheduledEmail($appointment)
    {
        $emailData = [
            'appointment' => $appointment,
            'artist' => $appointment->artist,
            'user' => $appointment->user,
        ];

        Mail::send('artists.direct-access-page.appointment-booking.emails.appointment_rescheduled', $emailData, function ($message) use ($appointment) {
            $message->to($appointment->user->email)
                ->subject('Your Appointment Is Rescheduled – Appointment ID: #'
                    . $appointment->appointment_identifier
                );
        });
        $title = 'Your Appointment Is Rescheduled – Appointment ID: #' . $appointment->appointment_identifier;

        // Store notification for reschedule
        $notificationData = [
            'receiver_id' => $appointment->user_id,
            'sender_id'   => $appointment->artist_id,
            'title'       => $title,
            'message'     => $this->buildRescheduleNotificationDescription($appointment, $appointment->user, $appointment->artist),
            'eRead'       => false,
            'created_at'  => now('America/Los_Angeles'),
        ];
        $this->notificationInterface->createNotification($notificationData);
    }
    protected function buildRescheduleNotificationDescription($appointment, $user, $artist)
    {
        $message = "";
        $message .= "Your appointment with <strong>{$artist->name}</strong> for a <strong>{$appointment->design_name}</strong> has been rescheduled.<br><br>";

        // Conditionally display old appointment details if available
        if (!empty($appointment->old_start_datetime) && !empty($appointment->old_end_datetime)) {
            $message .= "<strong>Old Appointment Date:</strong> " . \Carbon\Carbon::parse($appointment->old_start_datetime)->format('m/d/Y') . "<br>";
            $message .= "<strong>Old Appointment Time:</strong> " . \Carbon\Carbon::parse($appointment->old_start_datetime)->format('h:i A') . " to " . \Carbon\Carbon::parse($appointment->old_end_datetime)->format('h:i A') . "<br><br>";
        }

        // Display new appointment details
        $newStart = $appointment->start_datetime
        ? \Carbon\Carbon::parse($appointment->start_datetime)->timezone('America/Los_Angeles')
        : \Carbon\Carbon::now('America/Los_Angeles');

        $newEnd = $appointment->end_datetime
            ? \Carbon\Carbon::parse($appointment->end_datetime)->timezone('America/Los_Angeles')
            : $newStart->copy()->addHour();

        $message .= "<strong>New Appointment Date:</strong> " . $newStart->format('m/d/Y') . "<br>";
        $message .= "<strong>New Appointment Time:</strong> " . $newStart->format('h:i A') . " to " . $newEnd->format('h:i A') . "<br>";

        $message .= "<strong>Quoted Amount:</strong> \$" . number_format($appointment->total_quote, 2) . "<br>";

        // Conditionally display deposit and payment method
        if ($appointment->deposit_amount > 0) {
            $message .= "<strong>Deposited Amount:</strong> \$" . number_format($appointment->deposit_amount, 2) . "<br>";
            $message .= "<strong>Payment Method:</strong> " . ($appointment->payment_method ?? 'N/A') . "<br>";
        }

        $message .= "<br>";

        $rescheduleUrl = route('public.customer.reschedule-appointment', $appointment->appointment_identifier);
        $cancelUrl = route('public.customer.cancel-appointment', $appointment->appointment_identifier);

        $message .= "<strong>View Appointment:</strong> <a href='{$rescheduleUrl}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";
        $message .= "<strong>Cancel:</strong> <a href='{$cancelUrl}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";

        return $message;
    }




    /**
     * Send reschedule request notification to artist
     */
    private function sendRescheduledEmailToArtist($appointment)
    {
        $artist = $appointment->artist;
        $user = $appointment->user;

        $emailData = [
            'appointment' => $appointment,
            'artist' => $artist,
            'user' => $user,
            'viewAppointmentUrl' => route('admin.getAppointment'),
        ];

        try {
            Mail::send('artists.direct-access-page.appointment-booking.emails.appointment_rescheduled_artist', $emailData, function ($message) use ($artist,$appointment) {
                $message->to($artist->email)
                        ->subject('Appointment Is Rescheduled – Appointment ID: #'
                    . $appointment->appointment_identifier
                );
            });
            // Format the date and time
            $newStartDateTime = $appointment->start_datetime
                ? Carbon::parse($appointment->start_datetime)->timezone('America/Los_Angeles')
                : Carbon::now('America/Los_Angeles');

            $newEndDateTime = $appointment->end_datetime
                ? Carbon::parse($appointment->end_datetime)->timezone('America/Los_Angeles')
                : $newStartDateTime->copy()->addHour();

            $oldStartDateTime = $appointment->old_start_datetime
                ? Carbon::parse($appointment->old_start_datetime)->timezone('America/Los_Angeles')
                : $newStartDateTime->copy();

            $oldEndDateTime = $appointment->old_end_datetime
                ? Carbon::parse($appointment->old_end_datetime)->timezone('America/Los_Angeles')
                : $oldStartDateTime->copy()->addHour();

            // Store notification
            $notificationData = [
                'receiver_id' => $artist->id,
                'sender_id' => $user->id,
                'title' => 'Appointment Is Rescheduled – Appointment ID: #' . $appointment->appointment_identifier,
                //'message' => 'The appointment for ' . $appointment->design_name . ' has been rescheduled by ' . $user->name,
                'message' =>'The appointment for ' . $appointment->design_name . ' has been rescheduled by ' . $user->name . '.' . "\n\n" .
                    'Old Appointment Date: ' . $oldStartDateTime->format('m/d/Y') . "\n" .
                    'Old Appointment Time: ' . $oldStartDateTime->format('h:i A') . ' to ' . $oldEndDateTime->format('h:i A') . "\n\n" .
                    'New Appointment Date: ' . $newStartDateTime->format('m/d/Y') . "\n" .
                    'New Appointment Time: ' . $newStartDateTime->format('h:i A') . ' to ' . $newEndDateTime->format('h:i A'),
                'eRead' => false,
                'created_at' => now('America/Los_Angeles'),
            ];
            $this->notificationInterface->createNotification($notificationData);

            return true;
        } catch (\Exception $e) {
            \Log::error('Failed to send reschedule request notification to artist: ' . $e->getMessage());
            return false;
        }
    }
    /**
     * Send reschedule request notification to artist
     */
    private function sendRescheduleRequestNotificationToArtist($appointment)
    {
        $artist = $appointment->artist;
        $user = $appointment->user;

        $emailData = [
            'appointment' => $appointment,
            'artist' => $artist,
            'user' => $user,
            'viewAppointmentUrl' => route('admin.getAppointment'),
        ];

        try {
            Mail::send('artists.direct-access-page.appointment-booking.emails.appointment_reschedule_request', $emailData, function ($message) use ($artist,$appointment) {
                $message->to($artist->email)
                        ->subject('Appointment Reschedule Request – Appointment ID: #'
                    . $appointment->appointment_identifier
                );
            });

            return true;
        } catch (\Exception $e) {
            \Log::error('Failed to send reschedule request notification to artist: ' . $e->getMessage());
            return false;
        }
    }



    // Helper function to generate a unique appointment_identifier
    private function generateUniqueAppointmentIdentifier()
    {
        $identifier = Str::random(12);

        // Use the appointmentInterface to check for uniqueness
        while ($this->appointmentInterface->appointmentIdentifierExists($identifier)) {
            $identifier = Str::random(12);
        }

        return $identifier;
    }

    public function bookNowAppointmentSuccess(Request $request, $appointment_identifier = NULL)
    {

        $appointment = $this->appointmentInterface->getAppointmentByIdentifier($appointment_identifier);
        if(empty($appointment)){
            return view('artists.direct-access-page.not-found');
        }
        $id = $appointment->id ?? null;

        $appointment = $this->appointmentInterface->getAppointmentById($id);
        return view('artists.direct-access-page.appointment-booking.book-appointment-success', compact('appointment'));
    }

    public function submitTransactionId(Request $request, $appointment_identifier)
    {
        $request->validate([
            'transaction_id' => 'required|string',
            'payment_method' => 'required|string',
        ]);
        $appointment = $this->appointmentInterface->getAppointmentByIdentifier($appointment_identifier);
        if(empty($appointment)){
            return view('artists.direct-access-page.not-found');
        }
        $id = $appointment->id ?? null;
        $appointment = $this->appointmentInterface->getAppointmentById($id);
        $appointment->transaction_id = $request->transaction_id;
        $appointment->payment_method = $request->payment_method;
        $appointment->deposit_amount = $request->deposit_amount ?? null;
        $appointment->appointment_status = 'DEPOSIT_SUBMITTED';
        $appointment->reason = null;
        $appointment->save();

        $this->sendDepositSubmittedEmailToArtist($appointment);


        return redirect()->route('public.customer.appointment-booking-success', $appointment->appointment_identifier);
    }
    public function submitTransactionIdAjax(Request $request, $appointment_identifier)
    {
        $request->validate([
            'transaction_id' => 'required|string',
            'payment_method' => 'required|string',
        ]);

        $appointment = $this->appointmentInterface->getAppointmentByIdentifier($appointment_identifier);
        if (empty($appointment)) {
            return response()->json([
                'success' => false,
                'message' => 'Appointment not found.',
            ], 404);
        }

        $id = $appointment->id ?? null;
        $appointment = $this->appointmentInterface->getAppointmentById($id);
        $appointment->transaction_id = $request->transaction_id;
        $appointment->payment_method = $request->payment_method;
        $appointment->deposit_amount = $request->deposit_amount ?? null;
        $appointment->appointment_status = 'DEPOSIT_SUBMITTED';
        $appointment->reason = null;
        $appointment->save();

        $this->sendDepositSubmittedEmailToArtist($appointment);

        // Return JSON for AJAX requests
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'redirect_url' => route('public.customer.appointment-booking-success', $appointment->appointment_identifier),
            ]);
        }

        // Fallback for non-AJAX requests
        return redirect()->route('public.customer.appointment-booking-success', $appointment->appointment_identifier);
    }

    /**
     * Send email to the artist when a customer submits a deposit.
     */
    private function sendDepositSubmittedEmailToArtist($appointment)
    {
        $artist = $appointment->artist;
        $user = $appointment->user;

        $emailData = [
            'appointment' => $appointment,
            'artist' => $artist,
            'user' => $user,
            'viewAppointmentUrl' => route('admin.getAppointment'),
        ];

        try {
            Mail::send('artists.direct-access-page.appointment-booking.emails.deposit_submitted_artist', $emailData, function ($message) use ($artist, $appointment) {
                $message->to($artist->email)
                        ->subject('Deposit Submitted by Customer – Appointment ID: #' . $appointment->appointment_identifier);
            });

            // Format the date and time
            $StartDateTime = $appointment->start_datetime
                ? Carbon::parse($appointment->start_datetime)->timezone('America/Los_Angeles')
                : Carbon::now('America/Los_Angeles');

            $EndDateTime = $appointment->end_datetime
                ? Carbon::parse($appointment->end_datetime)->timezone('America/Los_Angeles')
                : $StartDateTime->copy()->addHour();

            // Store notification
            $notificationData = [
                'receiver_id' => $artist->id,
                'sender_id' => $user->id,
                'title' => 'Deposit Submitted by Customer – Appointment ID: #' . $appointment->appointment_identifier,
                'message' => 'A deposit of $' . number_format($appointment->deposit_amount, 2) .
                            ' has been submitted by ' . $user->name .
                            ' for the appointment on ' . $StartDateTime->format('m/d/Y') .
                            ' from ' . $StartDateTime->format('h:i A') .
                            ' to ' . $EndDateTime->format('h:i A') .
                            '. Payment Method: ' . ($appointment->payment_method ?? 'N/A').
                            '. Transaction ID: ' . ($appointment->transaction_id ?? 'N/A' ?? 'N/A'),
                'eRead' => false,
                'created_at' => now('America/Los_Angeles'),
            ];
            $this->notificationInterface->createNotification($notificationData);
            return true;
        } catch (\Exception $e) {
            \Log::error('Failed to send deposit submitted email to artist: ' . $e->getMessage());
            return false;
        }
    }

    public function getAvailableSlots(Request $request)
    {
        $date = $request->get('date');
        $artistId = $request->get('artist_id');
        $durationHours = $request->get('duration_hours', 1); // Default to 1 hour if not provided
        $quoteId = $request->get('quote_id');
        // Parse the date from MM/DD/YYYY to Y-m-d
        $date = Carbon::createFromFormat('m/d/Y', $date)->format('Y-m-d');
        $availableSlots = $this->appointmentInterface->getAvailableSlots($artistId, $date, $durationHours,$quoteId);

        return response()->json([
            'success' => true,
            'slots' => $availableSlots,
        ]);
    }




    public function showTransactionForm($appointment_identifier)
    {
        $appointment = $this->appointmentInterface->getAppointmentByIdentifier($appointment_identifier);
        if(empty($appointment)){
            return view('artists.direct-access-page.not-found');
        }
        $id = $appointment->id ?? null;
        $appointment = $this->appointmentInterface->getAppointmentById($id);
        return view('artists.direct-access-page.appointment-booking.submit-transaction', compact('appointment'));
    }

    public function confirmAppointment($appointment_identifier)
    {
        $appointment = $this->appointmentInterface->getAppointmentByIdentifier($appointment_identifier);
        if (!$appointment) {
            abort(404);
        }

        $appointment->appointment_status = 'CONFIRMED';
        $appointment->save();

        return redirect()->route('public.customer.appointment-booking-success', $appointment->appointment_identifier);
    }

    public function rescheduleAppointment($appointment_identifier, Request $request)
    {
        $appointment = $this->appointmentInterface->getAppointmentByIdentifier($appointment_identifier);
        if (!$appointment) {
            abort(404);
        }

        $date = $request->get('date', date('Y-m-d'));
        // Parse the date from MM/DD/YYYY to Y-m-d if it's in MM/DD/YYYY format
        if (strpos($date, '/') !== false) {
            $date = Carbon::createFromFormat('m/d/Y', $date)->format('Y-m-d');
        }
        $availableSlots = $this->appointmentInterface->getAvailableSlots($appointment->artist_id, $date, $appointment->quote->estimate_time,$appointment->quote->id);

        // If appointment is in a restricted status, show as read-only
        if (in_array($appointment->appointment_status, ['RESCHEDULED', 'CANCELLATION_REQUESTED', 'CANCELLED', 'REFUND_INITIATED', 'REFUND_COMPLETED'])) {
            return view('artists.direct-access-page.appointment-booking.appointment-reschedule', [
                'appointment' => $appointment,
                'availableSlots' => $availableSlots,
                'readOnly' => true,
                'rescheduleCount' => $appointment->reschedule_count ?? 0,
            ]);
        }

        // Check reschedule count
        $rescheduleCount = $appointment->reschedule_count ?? 0;

        // If this is the 3rd reschedule attempt, prevent it
        if ($rescheduleCount >= 2) {
            return view('artists.direct-access-page.appointment-booking.appointment-reschedule', [
                'appointment' => $appointment,
                'availableSlots' => $availableSlots,
                'readOnly' => true,
                'rescheduleCount' => $rescheduleCount,
                'error' => 'You have already rescheduled this appointment twice. Further rescheduling is not allowed.',
            ]);
        }

        // If this is the 2nd reschedule attempt, show a warning
        $showWarning = ($rescheduleCount == 1);


        // If not restricted, allow rescheduling
        // $appointment->appointment_status = 'RESCHEDULE_REQUESTED';
        // $appointment->save();
        return view('artists.direct-access-page.appointment-booking.appointment-reschedule', [
            'appointment' => $appointment,
            'availableSlots' => $availableSlots,
            'readOnly' => false,
            'rescheduleCount' => $rescheduleCount,
            'showWarning' => $showWarning,
        ]);
    }


    public function cancelAppointment($appointment_identifier)
    {
        $appointment = $this->appointmentInterface->getAppointmentByIdentifier($appointment_identifier);
        if (!$appointment) {
            abort(404);
        }

        // If appointment is in a restricted status, show as read-only
        if (in_array($appointment->appointment_status, ['CANCELLATION_REQUESTED', 'CANCELLED', 'REFUND_INITIATED', 'REFUND_COMPLETED'])) {
            return view('artists.direct-access-page.appointment-booking.appointment-cancellation', [
                'appointment' => $appointment,
                'readOnly' => true
            ]);
        }

        // If not restricted, allow cancellation
        // $appointment->appointment_status = 'CANCELLATION_REQUESTED';
        // $appointment->save();
        return view('artists.direct-access-page.appointment-booking.appointment-cancellation', [
            'appointment' => $appointment,
            'readOnly' => false
        ]);
    }
    public function cancelAppointmentRequest($appointment_identifier)
    {

        $appointment = $this->appointmentInterface->getAppointmentByIdentifier($appointment_identifier);

        if (!$appointment) {
            return response()->json(['success' => false, 'message' => 'Appointment not found.'], 404);
        }

        // $appointment->appointment_status = 'CANCELLATION_REQUESTED';
        // $appointment->save();

        // if ($appointment->appointment_status=== 'CANCELLATION_REQUESTED' ){
        //     $this->sendCancelRequestNotificationToArtist($appointment);
        // }
        // echo "<pre>";print_r($appointment);exit;
        if($appointment->appointment_status === 'DEPOSIT_VERIFICATION_FAILED'){
            $appointment->deposit_amount = NULL;
            $appointment->updated_at = now('America/Los_Angeles');
        }

        $appointment->appointment_status = 'CANCELLED';
        $appointment->save();

        $quote = Quote::findOrFail($appointment->quote_id);        //Now directly CANCELLED status update when cancel appointment by customer
        // Update quote status
        $quote->status = "CancelledAppointment";
        $quote->save(); // Save the updated quote status
        if ($appointment->appointment_status=== 'CANCELLED' ){
            $this->sendCancelledEmail($appointment);
            $this->sendCancelledEmailToArtist($appointment);
        }

        return response()->json(['success' => true, 'message' => 'Cancellation request sent successfully.']);
    }
    /**
     * Send cancelled notification to customer
     */
    private function sendCancelledEmail($appointment)
    {
        $emailData = [
            'appointment' => $appointment,
            'artist' => $appointment->artist,
            'user' => $appointment->user,
        ];

        Mail::send('artists.direct-access-page.appointment-booking.emails.appointment_cancelled', $emailData, function ($message) use ($appointment) {
            $message->to($appointment->user->email)
                ->subject('Your Appointment Is Cancelled – Appointment ID: #'
                    . $appointment->appointment_identifier
                );
        });

        $title = 'Your Appointment Is Cancelled – Appointment ID: #' . $appointment->appointment_identifier;

        // Store notification for Cancelled
        $notificationData = [
            'receiver_id' => $appointment->user_id,
            'sender_id'   => $appointment->artist_id,
            'title'       => $title,
            'message'     => $this->buildCancelledNotificationDescription($appointment, $appointment->user, $appointment->artist),
            'eRead'       => false,
            'created_at'  => now('America/Los_Angeles'),
        ];
        $this->notificationInterface->createNotification($notificationData);
    }
    protected function buildCancelledNotificationDescription($appointment, $user, $artist)
    {
        $message = "";
        $message .= "Your appointment with <strong>{$artist->name}</strong> for a <strong>{$appointment->design_name}</strong> has been cancelled.<br><br>";

        // Display appointment details
        $startDT = $appointment->start_datetime
            ? \Carbon\Carbon::parse($appointment->start_datetime)->timezone('America/Los_Angeles')
            : \Carbon\Carbon::now('America/Los_Angeles');

        $endDT = $appointment->end_datetime
            ? \Carbon\Carbon::parse($appointment->end_datetime)->timezone('America/Los_Angeles')
            : $startDT->copy()->addHour();

        $message .= "<strong>Appointment Date:</strong> " . $startDT->format('m/d/Y') . "<br>";
        $message .= "<strong>Appointment Time:</strong> " . $startDT->format('h:i A') . " to " . $endDT->format('h:i A') . "<br>";
        $message .= "<strong>Quoted Amount:</strong> \$" . number_format($appointment->total_quote, 2) . "<br>";

        // Conditionally display deposit and payment method
        if ($appointment->deposit_amount > 0) {
            $message .= "<strong>Deposited Amount:</strong> \$" . number_format($appointment->deposit_amount, 2) . "<br>";
            $message .= "<strong>Payment Method:</strong> " . ($appointment->payment_method ?? 'N/A') . "<br>";
            $message .= "<br><p>The Artist has the discretion to refund your deposit, and if so a credit may show up within 5–7 business days.</p><br>";
        }

        $message .= "<br>";

        $appointmentDetailsUrl = route('public.customer.appointment-booking-success', $appointment->appointment_identifier);

        $message .= "<strong>View Appointment Details:</strong> <a href='{$appointmentDetailsUrl}' style='color: #28a745; text-decoration: none;' target='_blank'>Click here</a><br>";

        return $message;
    }
    /**
     * Send cancelled notification to artist
     */
    private function sendCancelledEmailToArtist($appointment)
    {
        $artist = $appointment->artist;
        $user = $appointment->user;

        $emailData = [
            'appointment' => $appointment,
            'artist' => $artist,
            'user' => $user,
            'viewAppointmentUrl' => route('admin.getAppointment'),
        ];

        try {
            Mail::send('artists.direct-access-page.appointment-booking.emails.appointment_cancelled_artist', $emailData, function ($message) use ($artist,$appointment) {
                $message->to($artist->email)
                        ->subject('Appointment Cancelled – Appointment ID: #'
                    . $appointment->appointment_identifier
                );
            });
            // Format the date and time
            $StartDateTime = $appointment->start_datetime
                ? Carbon::parse($appointment->start_datetime)->timezone('America/Los_Angeles')
                : Carbon::now('America/Los_Angeles');

            $EndDateTime = $appointment->end_datetime
                ? Carbon::parse($appointment->end_datetime)->timezone('America/Los_Angeles')
                : $StartDateTime->copy()->addHour();

            // Store notification
            $notificationData = [
                'receiver_id' => $artist->id,
                'sender_id' => $user->id,
                'title' => 'Appointment Cancelled – Appointment ID: #' . $appointment->appointment_identifier,
                //'message' => 'The appointment for ' . $appointment->design_name . ' has been cancelled by ' . $user->name,
                'message' => 'The appointment for ' . $appointment->design_name .
                 ' has been cancelled by ' . $user->name .
                 '. Appointment Date: ' . $StartDateTime->format('m/d/Y') .
                 '. Appointment Time: ' . $StartDateTime->format('h:i A') .
                 ' to ' . $EndDateTime->format('h:i A'),
                'eRead' => false,
                'created_at' => now('America/Los_Angeles'),
            ];
            $this->notificationInterface->createNotification($notificationData);
            return true;
        } catch (\Exception $e) {
            \Log::error('Failed to send Cancelled notification to artist: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send cancel request notification to artist
     */
    private function sendCancelRequestNotificationToArtist($appointment)
    {
        $artist = $appointment->artist;
        $user = $appointment->user;

        $emailData = [
            'appointment' => $appointment,
            'artist' => $artist,
            'user' => $user,
            'viewAppointmentUrl' => route('admin.getAppointment'),
        ];

        try {
            Mail::send('artists.direct-access-page.appointment-booking.emails.appointment_cancel_request', $emailData, function ($message) use ($artist,$appointment) {
                $message->to($artist->email)
                        ->subject('Appointment Cancellation Request – Appointment ID: #'
                    . $appointment->appointment_identifier
                );
            });

            return true;
        } catch (\Exception $e) {
            \Log::error('Failed to send cancel request notification to artist: ' . $e->getMessage());
            return false;
        }
    }

    public function getAppointment(Request $request)
    {
        // $startDate = $request->has('start_date') ? Carbon::createFromFormat('m/d/Y', $request->start_date)->startOfDay() : null;
        // $endDate = $request->has('end_date') ? Carbon::createFromFormat('m/d/Y', $request->end_date)->endOfDay() : null;

         // Initialize date variables
        $startDate = null;
        $endDate = null;
        // Only parse dates if they are provided and not empty
        if ($request->filled('start_date')) {
            try {
                $startDate = Carbon::createFromFormat('m/d/Y', $request->start_date)->format('Y-m-d');
            } catch (\Exception $e) {
                // Log or handle the error if needed
                $startDate = null;
            }
        }

        if ($request->filled('end_date')) {
            try {
                $endDate = Carbon::createFromFormat('m/d/Y', $request->end_date)->format('Y-m-d');
            } catch (\Exception $e) {
                // Log or handle the error if needed
                $endDate = null;
            }
        }


        $query = Appointment::with('user', 'artist', 'payment')->where('isarchive', 0);

        // Filter by start_datetime and end_datetime
        if ($startDate && $endDate) {
            $query->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('start_datetime', [$startDate, $endDate])
                ->orWhereBetween('end_datetime', [$startDate, $endDate])
                ->orWhere(function($q) use ($startDate, $endDate) {
                    $q->where('start_datetime', '<=', $startDate)
                        ->where('end_datetime', '>=', $endDate);
                });
            });
        } elseif ($startDate) {
            $query->whereDate('start_datetime', '>=', $startDate);
        } elseif ($endDate) {
            $query->whereDate('end_datetime', '<=', $endDate);
        }


        if ($request->filled('design_name')) {
            $query->where('design_name', 'LIKE', '%' . $request->design_name . '%');
        }

        if (Auth::guard('customers')->check()) {
            $query->where('user_id', auth()->guard('customers')->id());
        }
        $query->orderBy('id', 'desc');

        $data['appointments'] = $query->paginate(10);
        //echo"<pre>";print_r($data['appointments']);exit;
        //return view('admin.appointment', $data);
        return view('customers.appointment.index', $data);
    }
    public function exportIcs(Request $request)
    {
        $startDate = null;
        $endDate = null;

        if ($request->filled('start_date')) {
            try {
                $startDate = Carbon::createFromFormat('m/d/Y', $request->start_date)->format('Y-m-d');
            } catch (\Exception $e) {
                $startDate = null;
            }
        }

        if ($request->filled('end_date')) {
            try {
                $endDate = Carbon::createFromFormat('m/d/Y', $request->end_date)->format('Y-m-d');
            } catch (\Exception $e) {
                $endDate = null;
            }
        }

        $query = Appointment::with(['user', 'artist'])
            ->where('isarchive', 0);

        if ($startDate && $endDate) {
            $query->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('start_datetime', [$startDate, $endDate])
                ->orWhereBetween('end_datetime', [$startDate, $endDate])
                ->orWhere(function($q) use ($startDate, $endDate) {
                    $q->where('start_datetime', '<=', $startDate)
                        ->where('end_datetime', '>=', $endDate);
                });
            });
        } elseif ($startDate) {
            $query->whereDate('start_datetime', '>=', $startDate);
        } elseif ($endDate) {
            $query->whereDate('end_datetime', '<=', $endDate);
        }

        if ($request->filled('design_name')) {
            $query->where('design_name', 'LIKE', '%' . $request->design_name . '%');
        }

        if (Auth::guard('customers')->check()) {
            $query->where('user_id', auth()->guard('customers')->id());
        }

        $query->orderBy('start_datetime', 'DESC');

        $appointments = $query->get();

        if ($appointments->isEmpty()) {
            return back()->with('msg', 'No appointments found for export.');
        }

        $statusMap = [
            'BOOKED_DEPOSIT_REQUIRED' => 'New Booking (Deposit)',
            'DEPOSIT_SUBMITTED' => 'Deposit Submitted',
            'DEPOSIT_VERIFICATION_FAILED' => 'Deposit Verification Failed',
            'DEPOSIT_VERIFIED' => 'Deposit Verified',
            'BOOKED_NO_DEPOSIT' => 'New Booking (No Deposit)',
            'CONFIRMED' => 'Confirmed Booking',
            'RESCHEDULE_REQUESTED' => 'Reschedule Requested',
            'RESCHEDULED' => 'Rescheduled Booking',
            'CANCELLATION_REQUESTED' => 'Cancellation Requested',
            'CANCELLED' => 'Booking Cancelled',
            'REFUND_INITIATED' => 'Refund Initiated',
            'REFUND_COMPLETED' => 'Refund Completed',
        ];

        $icsContent = "BEGIN:VCALENDAR\r\n";
        $icsContent .= "VERSION:2.0\r\n";
        $icsContent .= "PRODID:-//YourApp//Appointments//EN\r\n";
        $icsContent .= "CALSCALE:GREGORIAN\r\n";
        $icsContent .= "METHOD:PUBLISH\r\n";

        $appTimezone = config('app.timezone', 'UTC');

        foreach ($appointments as $appointment) {
            $startDT = $appointment->start_datetime
                ? Carbon::parse($appointment->start_datetime)->timezone('America/Los_Angeles')
                : Carbon::now('America/Los_Angeles');

            $endDT = $appointment->end_datetime
                ? Carbon::parse($appointment->end_datetime)->timezone('America/Los_Angeles')
                : $startDT->copy()->addHour();

            $icsStart = $startDT->copy()->setTimezone($appTimezone)->format('Ymd\THis');
            $icsEnd = $endDT->copy()->setTimezone($appTimezone)->format('Ymd\THis');
            $descStart = $startDT->copy()->setTimezone($appTimezone)->format('m/d/Y h:i A');
            $descEnd = $endDT->copy()->setTimezone($appTimezone)->format('m/d/Y h:i A');

            $status = $statusMap[$appointment->appointment_status] ?? $appointment->appointment_status;

            $icsContent .= "BEGIN:VEVENT\r\n";
            $icsContent .= "UID:appointment-{$appointment->id}@yourapp.com\r\n";
            $icsContent .= "DTSTAMP:" . now()->setTimezone($appTimezone)->format('Ymd\THis\Z') . "\r\n";
            $icsContent .= "DTSTART;TZID={$appTimezone}:{$icsStart}\r\n";
            $icsContent .= "DTEND;TZID={$appTimezone}:{$icsEnd}\r\n";
            $icsContent .= "SUMMARY:Appointment - {$appointment->design_name}\r\n";
            $icsContent .= "DESCRIPTION:Customer: {$appointment->user->name}\\n"
                        . "Email: {$appointment->user->email}\\n"
                        . "Phone: {$appointment->user->phone}\\n"
                        . "Artist: {$appointment->artist->name}\\n"
                        . "Quote: {$appointment->total_quote}\\n"
                        . "Start: {$descStart}\\n"
                        . "End: {$descEnd}\\n"
                        . "Appointment Status: {$status}\r\n";
            $icsContent .= "LOCATION:Tattoo Studio\r\n";
            $icsContent .= "STATUS:CONFIRMED\r\n";
            $icsContent .= "END:VEVENT\r\n";
        }

        $icsContent .= "END:VCALENDAR";

        return response($icsContent)
            ->header('Content-Type', 'text/calendar; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename=appointments.ics');
    }
    public function cancelAppointmentPolicy(Request $request)
    {
        return view('artists.direct-access-page.appointment-booking.cancel-appointment-policy');
    }
    public function ViewAppointment(Request $request, $booking_identifier)
    {
        $quote = $this->tattoQuoteInterface->getQuoteByBookingIdentifier($booking_identifier);

        if (!$quote) {
            abort(404);
        }
        $appointment = $this->appointmentInterface->getAppointmentByQuoteId($quote->id);
        if (empty($appointment)) {
            return view('artists.direct-access-page.not-found');
        }
        return redirect()->route('public.customer.appointment-booking-success', $appointment->appointment_identifier);

    }

}
