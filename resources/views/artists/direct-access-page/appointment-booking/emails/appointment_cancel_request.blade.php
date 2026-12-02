<!DOCTYPE html>
<html>
<head>
    <!-- Include the timezone script component -->
    
    <title>Appointment Cancellation Request</title>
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
            color: #dc3545;
        }
        .details {
            background-color: #f8d7da;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #f5c6cb;
            margin: 15px 0;
        }
        .action-button {
            display: inline-block;
            padding: 10px 20px;
            margin: 15px 0;
            background-color: #dc3545;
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
        <h2>Appointment Cancellation Request</h2>
        <p>Hello {{ $artist->name }},</p>

        <p>A cancellation request has been received for an appointment with <strong>{{ $user->name }}</strong>.</p>

        <div class="details">
            <p><strong>Appointment ID:</strong> {{ $appointment->appointment_identifier }}</p>
            <p><strong>Design:</strong> {{ $appointment->design_name }}</p>
            <p><strong>Appointment Date:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}</p>
            <p><strong>Appointment Time:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('h:i A') }} to {{ \Carbon\Carbon::parse($appointment->end_datetime)->format('h:i A') }}</p>
            <p><strong>Quoted Amount:</strong> ${{ number_format($appointment->total_quote, 2) }}</p>
            @if($appointment->deposit_amount > 0)
                <p><strong>Deposited Amount:</strong> ${{ number_format($appointment->deposit_amount, 2) }}</p>
                <p><strong>Payment Method:</strong> {{ $appointment->payment_method ?? 'N/A' }}</p>
                <p>Note: A refund will need to be processed for the deposited amount.</p>
            @endif
        </div>

        <p>Please review this request and take appropriate action.</p>

        <p>
            <a href="{{ $viewAppointmentUrl }}" class="action-button">
                View Appointment Requests
            </a>
        </p>

        <p>
            If you have any questions or need further assistance, please feel free to
            <a href="{{ route('public.artist.contact-us') }}" target="_blank" style="color:#28a745; text-decoration:underline;">
                contact us
            </a>.
        </p>
        <p>Thank you!</p>
        <!-- <div class="footer">
            <p>Best regards,<br>
            Your Tattoo Booking System</p>
        </div> -->
    </div>
</body>
</html>
