<!-- resources/views/artists/direct-access-page/quote/quote_reminder.blade.php -->
<!DOCTYPE html>
<html>
<head>
    <!-- Include the timezone script component -->
    
    <title>Reminder: Complete Your Tattoo Booking</title>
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
            background-color: #e7f5fe;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #bce8f1;
            margin: 15px 0;
        }
        .action-button {
            display: inline-block;
            padding: 10px 20px;
            margin: 15px 0;
            background-color: #007bff;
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
        <h2>Quote Reminder: Complete Your Tattoo Booking</h2>

        <p>Hello {{ $user->name }},</p>

        <p>This is a friendly reminder about your tattoo quote from <strong>{{ $artist->name }}</strong> for a <strong>{{ $quote->design_name }}</strong>.</p>

        <div class="details">
            <p><strong>Design Name:</strong> {{ $quote->design_name }}</p>
            <p><strong>Size:</strong> {{ $quote->size ?? 'N/A' }}</p>
            <p><strong>Placement:</strong> {{ $quote->front_back_view ?? 'N/A' }}</p>
            <p><strong>Color Style:</strong> {{ $quote->color ?? 'N/A' }}</p>

            @if(empty($quote->discounted_price) || $quote->discounted_price == 0)
                <p><strong>Price:</strong> ${{ number_format($quote->provide_price, 2) }}</p>
            @else
                <p><strong>Original Price:</strong> <strike>${{ number_format($quote->provide_price, 2) }}</strike></p>
                <p><strong>Discounted Price:</strong> ${{ number_format($quote->discounted_price, 2) }}</p>
            @endif

            <p><strong>Estimated Time:</strong> {{ $quote->estimate_time ?? 'N/A' }} hours</p>
        </div>

        <p>Your quote is ready! To complete your booking, please click the button below:</p>

        
        <p style="text-align:center; margin:30px 0;">
            <a href="{{ $bookingUrl }}" style="background:#28a745; color:#fff; text-decoration:none; padding:12px 20px; border-radius:5px; font-size:16px;">
                Book Your Appointment Now
            </a>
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
