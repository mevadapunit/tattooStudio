<!DOCTYPE html>
<html>
<head>
    <!-- Include the timezone script component -->
    
    <title>
        @if($appointment->deposit_required === 'Yes' && $appointment->deposit_amount > 0 && $appointment->appointment_status === 'CONFIRMED')
            Deposit Verified: Your Appointment is Confirmed
        @else
            Your Appointment is Confirmed
        @endif
    </title>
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
        .confirm-button {
            background-color: #28a745;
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
    </style>
</head>
<body>
    <div class="container">
        <h2>
            @if($appointment->deposit_required === 'Yes' && $appointment->deposit_amount > 0 && $appointment->appointment_status === 'CONFIRMED')
                Your Tattoo Appointment  Confirmed with Deposit Verified
            @else
                Your Tattoo Appointment is Confirmed
            @endif
        </h2>

        <p>Hello {{ $user->name }},</p>

        @if($appointment->deposit_required === 'Yes' && $appointment->deposit_amount > 0 && $appointment->appointment_status === 'CONFIRMED')
            <p>Your deposit cleared, and your appointment with <strong>{{ $artist->name }}</strong> for a <strong>{{ $appointment->design_name }}</strong> is confirmed.</p>
        @else
            <p>Your appointment with <strong>{{ $artist->name }}</strong> for a <strong>{{ $appointment->design_name }}</strong> is confirmed.</p>
        @endif

        <div class="details">
            <p><strong>Appointment Date:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}</p>
            <p><strong>Appointment Time:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('h:i A') }} to {{ \Carbon\Carbon::parse($appointment->end_datetime)->format('h:i A') }}</p>
            <p><strong>Quoted Amount:</strong> ${{ number_format($appointment->total_quote, 2) }}</p>
            @if($appointment->deposit_amount > 0)
                <p><strong>Deposited Amount:</strong> ${{ number_format($appointment->deposit_amount, 2) }}</p>
                <p><strong>Payment Method:</strong> {{ $appointment->payment_method ?? 'N/A' }}</p>
            @endif
        </div>

        <p>We look forward to seeing you at your appointment. If you need to make any changes, please use the buttons below:</p>

        <p>
            <a href="{{ route('public.customer.appointment-booking-success', $appointment->appointment_identifier) }}" class="action-button view-appointment-button">
                View Appointment Details
            </a>
            <a href="{{ $rescheduleUrl }}" class="action-button reschedule-button">Reschedule Appointment</a>
            <a href="{{ $cancelUrl }}" class="action-button cancel-button">Cancel Appointment</a>
        </p>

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
