<!DOCTYPE html>
<html>
<head>
    <!-- Include the timezone script component -->
    
    <title>Gentle Reminder: Your Tattoo Appointment</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: #f9f9f9;
        }
        h2 {
            color: #28a745;
        }
        .details {
            background-color: #d4edda;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #c3e9cc;
            margin: 15px 0;
        }
        .action-button {
            display: inline-block;
            padding: 10px 20px;
            margin: 15px 5px;
            color: white !important;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .view-appointment-button {
            background-color: #5bc0de;
        }
        .reschedule-button {
            background-color: #ffc107;
        }
        .cancel-button {
            background-color: #dc3545;
        }
        .footer {
            margin-top: 20px;
            font-size: 0.9em;
            color: #777;
        }
        .highlight {
            font-weight: bold;
            color: #28a745;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Gentle Reminder: Your Tattoo Appointment</h2>

        <p>Hello {{ $user->name }},</p>

        <p>This is a gentle reminder about your upcoming appointment with <strong>{{ $artist->name }}</strong> for a <span class="highlight">{{ $appointment->design_name }}</span>.</p>

        <div class="details">
            <p><strong>Appointment Date:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}</p>
            <p><strong>Appointment Time:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('h:i A') }} to {{ \Carbon\Carbon::parse($appointment->end_datetime)->format('h:i A') }}</p>
            <p><strong>Quoted Amount:</strong> ${{ number_format($appointment->total_quote, 2) }}</p>
            @if($appointment->deposit_amount > 0)
                <p><strong>Deposited Amount:</strong> ${{ number_format($appointment->deposit_amount, 2) }}</p>
                <p><strong>Payment Method:</strong> {{ $appointment->payment_method ?? 'N/A' }}</p>
            @endif
        </div>

        @if($appointment->appointment_status === 'CONFIRMED')
            <p>Your appointment is Confirmed. We're looking forward to seeing you!</p>
        @else
            <p>Your appointment is pending confirmation. Please complete any required steps to finalize your booking.</p>
        @endif

        @if(in_array($appointment->appointment_status, ['RESCHEDULE_REQUESTED', 'RESCHEDULED', 'CANCELLATION_REQUESTED', 'CANCELLED']))
            <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; border: 1px solid #f5c6cb; margin: 15px 0;">
                <p>You have already submitted a request to @if(in_array($appointment->appointment_status, ['RESCHEDULE_REQUESTED', 'RESCHEDULED'])) reschedule @else cancel @endif your appointment. @if(in_array($appointment->appointment_status, ['RESCHEDULED', 'CANCELLED'])) This request has been processed by the artist. @endif</p>
            </div>
        @else
            <p>If you need to make any changes to your appointment, please use the buttons below:</p>
            <p>
                <a href="{{ route('public.customer.appointment-booking-success', $appointment->appointment_identifier) }}" class="action-button view-appointment-button">
                    View Appointment Details
                </a>
                <a href="{{ $rescheduleUrl }}" class="action-button reschedule-button">Reschedule Appointment</a>
                <a href="{{ $cancelUrl }}" class="action-button cancel-button">Cancel Appointment</a>
            </p>
        @endif

        <p>
            If you have any questions or need further assistance, please feel free to
            <a href="{{ route('public.artist.contact-us') }}" target="_blank" style="color:#28a745; text-decoration:underline;">
                contact us
            </a>.
        </p>

        <p>Thank you!</p>

        <div class="footer">
            <p>Best regards,<br>
                <a href="{{ route('public.artists.show', $artist->username) }}" style="color:#28a745; text-decoration:underline;">
                    <strong>{{ $artist->name }}</strong>
                </a>
            </p>
        </div>
    </div>
</body>
</html>
