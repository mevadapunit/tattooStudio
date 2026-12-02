<!DOCTYPE html>
<html>
<head>
    <!-- Include the timezone script component -->
    
    <title>Refund Initiated for Your Appointment</title>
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
            color: #5cb85c;
        }
        .details {
            background-color: #dff0d8;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #d6e9c6;
            margin: 15px 0;
        }
        .action-button {
            display: inline-block;
            padding: 10px 20px;
            margin: 15px 0;
            background-color: #5cb85c;
            color: white !important;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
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
        <h2>Refund Initiated for Your Appointment</h2>
        <p>Hello {{ $user->name }},</p>

        <p>A refund has been initiated for your cancelled appointment with <strong>{{ $artist->name }}</strong> for a <strong>{{ $appointment->design_name }}</strong>.</p>

        <div class="details">
            <p><strong>Appointment Date:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}</p>
            <p><strong>Appointment Time:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('h:i A') }} to {{ \Carbon\Carbon::parse($appointment->end_datetime)->format('h:i A') }}</p>
            <p><strong>Quoted Amount:</strong> ${{ number_format($appointment->total_quote, 2) }}</p>
            <p><strong>Deposited Amount:</strong> ${{ number_format($appointment->deposit_amount, 2) }}</p>
            <p><strong>Payment Method:</strong> {{ $appointment->payment_method ?? 'N/A' }}</p>
            <p><strong>Refund Amount:</strong> ${{ number_format($appointment->deposit_amount, 2) }}</p>
            <p><strong>Refunded Transaction ID:</strong> {{ $appointment->refunded_transaction_id }}</p>
       
        </div>

        <p>Your deposit will be credited within 5–7 business days</p>

        <p>
            <a href="{{ route('public.customer.appointment-booking-success', $appointment->appointment_identifier) }}" class="action-button">
                View Appointment Details
            </a>
        </p>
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
