<!DOCTYPE html>
<html>
<head>
    <!-- Include the timezone script component -->
    
    <title>Deposit Submitted by Customer</title>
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
            margin: 15px 0;
            background-color: #28a745;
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
        <h2>Deposit Submitted by Customer</h2>
        <p>Hello {{ $artist->name }},</p>

        <p>The Deposit Paid is deducted from Amount Due at time of Payment.
            <!-- {{-- A deposit of <strong>${{ number_format($appointment->deposit_amount, 2) }}</strong> has been submitted by <strong>{{ $user->name }}</strong> for the appointment on <strong>{{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}</strong>. --}}-->
        </p>

        <div class="details">
            <p><strong>Appointment ID:</strong> {{ $appointment->appointment_identifier }}</p>
            <p><strong>Design:</strong> {{ $appointment->design_name }}</p>
            <p><strong>Appointment Date:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}</p>
            <p><strong>Appointment Time:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('h:i A') }} to {{ \Carbon\Carbon::parse($appointment->end_datetime)->format('h:i A') }}</p>
            <p><strong>Quoted Amount:</strong> ${{ number_format($appointment->total_quote, 2) }}</p>
            <p><strong>Deposited Amount:</strong> ${{ number_format($appointment->deposit_amount, 2) }}</p>
            <p><strong>Payment Method:</strong> {{ $appointment->payment_method ?? 'N/A' }}</p>
            <p><strong>Transaction ID:</strong> {{ $appointment->transaction_id ?? 'N/A' }}</p>
        </div>

        <p>
            <a href="{{ $viewAppointmentUrl }}" class="action-button">
                View Appointment Details
            </a>
        </p>

        <p>
            If you have any questions or need further assistance, please feel free to
            <a href="{{ route('public.artist.contact-us') }}" target="_blank" style="color:#28a745; text-decoration:underline;">
                contact us
            </a>.
        </p>
        <p>Thank you!</p>
    </div>
</body>
</html>
