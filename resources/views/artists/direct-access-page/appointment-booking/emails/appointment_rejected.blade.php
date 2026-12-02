<!DOCTYPE html>
<html>
<head>
    <!-- Include the timezone script component -->
    
    <title>Your Deposit Is Rejected – Resubmit Transaction ID</title>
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
            color: #d9534f;
        }
        .reason {
            background-color: #f2dede;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #ebccd1;
        }
        .action-button {
            display: inline-block;
            padding: 10px 20px;
            margin: 15px 0;
            background-color: #d9534f;
            color: white !important;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .confirm-button {
            background-color: #28a745;
        }
        .resubmit-button {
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
            margin-top: 30px;
            text-align: center;
            font-size: 0.9em;
            color: #777;
            border-top: 1px solid #eee;
            padding-top: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Your Deposit Is Rejected</h2>
        <p>Hello {{ $user->name }},</p>

        <p>We regret to inform you that your deposit for the appointment with <strong>{{ $artist->name }}</strong> has been rejected.</p>

        <p><strong>Appointment Date:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}</p>
        <p><strong>Appointment Time:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('h:i A') }} to {{ \Carbon\Carbon::parse($appointment->end_datetime)->format('h:i A') }}</p>
        <p><strong>Deposited Amount:</strong> ${{ number_format($appointment->deposit_amount, 2) }}</p>
        <p><strong>Payment Method:</strong> {{ $appointment->payment_method ?? 'N/A' }}</p>
        
        <p><strong>Reason for Rejection:</strong></p>
        <div class="reason">
            <p>{{ $reason }}</p>
        </div>
        <p>To proceed with your appointment, please resubmit your transaction ID after making the deposit payment.</p>

        <p>
            <a href="{{ route('public.customer.submit-transaction', $appointment->appointment_identifier) }}" class="action-button resubmit-button">
                Resubmit Transaction ID
            </a>
            {{-- <a href="{{ route('public.customer.appointment-booking-success', $appointment->appointment_identifier) }}" class="action-button view-appointment-button">
                View Appointment Details
            </a> --}}
            <a href="{{ $rescheduleUrl }}" class="action-button reschedule-button">Reschedule Appointment</a>
            <a href="{{ $cancelUrl }}" class="action-button cancel-button">Cancel Appointment</a>
        </p>

        <p>Once we receive your deposit, we'll confirm your appointment and send you the final details.</p>

        <p>
            If you have any questions or need further assistance, please feel free to
            <a href="{{ route('public.artist.contact-us') }}" target="_blank" style="color:#28a745; text-decoration:underline;">
                contact us
            </a>.
        </p>

        <p>Thank you for your understanding.</p>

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
