<!-- resources/views/emails/bbp_expiration_reminder.blade.php -->
<!DOCTYPE html>
<html>
<head>
    <!-- Include the timezone script component -->

    <title>BBP Certification Expiration Reminder</title>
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
            background-color: #fff3cd;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #ffeeba;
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
        .highlight {
            color: #dc3545;
            font-weight: bold;
        }
        .countdown {
            font-size: 1.1em;
            color: #856404;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>BBP Certification Expiration Reminder</h2>

        <p>Hello {{ $artistName }},</p>

        <p>This is a friendly reminder that your <span class="highlight">Bloodborne Pathogen (BBP) Certification</span> is approaching its expiration date.</p>

        <div class="details">
            <h3>Certification Details</h3>
            <p><strong>Expiration Date(MM-DD-YYYY):</strong> <span class="highlight">{{ $expirationDate }}</span></p>
            <p><strong>Days Remaining:</strong> <span class="countdown">{{ $daysLeft }} days</span></p>

            <p>To maintain your certification and continue working, please:</p>
            <ol>
                <li>Schedule your renewal test as soon as possible</li>
                <li>Upload your new certification to your profile once completed</li>
            </ol>
        </div>

        <p>Click the button below to update your certification information:</p>

        {{-- <p>
            <a href="{{ $renewalUrl }}" class="action-button">Renew My Certification</a>
        </p> --}}

        <a href="https://artists.tattoome.net/artist/login?redirect=/user/artist-profile" class="action-button">
            Renew My Certification
        </a>

        {{-- <a href="http://127.0.0.1:8000/artist/login?redirect=/user/artist-profile" class="action-button">
            Renew My Certification
        </a> --}}

        <p>
            If you have any questions about the renewal process or need assistance, please
            <a href="{{ route('public.artist.contact-us') }}" target="_blank" style="color:#dc3545; text-decoration:underline;">
                contact our support team
            </a>.
        </p>

        <p>Thank you for your attention to this important matter!</p>
        <p>Best regards,<br>
            The TattooMe Team</p>

        <div class="footer">
            <p>© {{ date('Y') }} TattooMe. All rights reserved.</p>
            <p><small>If you didn't expect this invitation, you can safely ignore this email.</small></p>
        </div>
    </div>
</body>
</html>