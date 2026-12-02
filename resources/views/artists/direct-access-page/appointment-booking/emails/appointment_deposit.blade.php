<!DOCTYPE html>
<html>
<head>
    <!-- Include the timezone script component -->

    <title>Deposit Required for Your Tattoo Appointment</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f5f5f5;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 25px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: #fff;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h2 {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 20px;
            font-size: 24px;
        }
        .details {
            background-color: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border: 1px solid #eee;
        }
        .action-button {
            display: inline-block;
            padding: 10px 20px;
            margin: 15px 0;
            background-color: #28a745;
            color: white !important;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            text-align: center;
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
        a {
            color: #28a745;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 0.9em;
            color: #777;
            border-top: 1px solid #eee;
            padding-top: 15px;
        }
        strong {
            color: #2c3e50;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Deposit Required for Your Tattoo Appointment</h2>

        <p>Hello {{ $user->name }},</p>

        <p>Your appointment with <strong>{{ $artist->name }}</strong> for a <strong>{{ $appointment->design_name }}</strong> has been requested.</p>

        <div class="details">
            <p><strong>Appointment Date:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}</p>
            <p><strong>Appointment Time:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('h:i A') }} to {{ \Carbon\Carbon::parse($appointment->end_datetime)->format('h:i A') }}</p>
            <p><strong>Quoted Amount:</strong> ${{ number_format($appointment->total_quote, 2) }}</p>
            <p><strong>Deposit Amount:</strong> ${{ number_format($quote->deposit_amount, 2) }}</p>
        </div>

        <p>Please submit your transaction ID after making the deposit payment.</p>

        <p style="text-align: center;">
            <a href="{{ route('public.customer.submit-transaction', $appointment->appointment_identifier) }}" class="action-button">
                Submit Transaction ID
            </a>
            {{-- <a href="{{ route('public.customer.appointment-booking-success', $appointment->appointment_identifier) }}" class="action-button view-appointment-button">
                View Appointment Details
            </a> --}}
            <a href="{{ $rescheduleUrl}}" class="action-button reschedule-button">
                Reschedule Appointment
            </a>

            {{-- Cancel mein bhi agar chaho toh --}}
            <a href="{{ $cancelUrl . '?from_email=1' }}" class="action-button cancel-button">
                Cancel Appointment
            </a>
        </p>

        <p>Once we receive your deposit, we'll confirm your appointment and send you the final details.</p>

        <p>If you have any questions or need further assistance, please feel free to
            <a href="{{ route('public.artist.contact-us') }}" target="_blank">
                contact us
            </a>.
        </p>

        <p>Thank you!</p>

        <div class="footer">
            <p>Best regards,<br>
                <a href="{{ route('public.artists.show', $artist->username) }}"  style="color:#28a745; text-decoration:underline;">
                    <strong>{{ $artist->name }}</strong>
                </a>
            </p>
        </div>
    </div>
</body>
</html>