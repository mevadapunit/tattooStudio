<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Guest Spot Announcement</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; }
        .header { background: #000000; padding: 20px; text-align: center; border-bottom: 1px solid #eaeaea; }
        .content { padding: 20px; }
        .footer { background: #f8f9fa; padding: 20px; text-align: center; font-size: 12px; color: #777; border-top: 1px solid #eaeaea; }
        .cta-button {
            display: inline-block;
            background: #ffffff;
            color: #000000 !important; /*  Added: Force black text */
            border: 1px solid #000000;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 4px;
            margin: 20px 0;
            min-width: 200px;
            font-weight: bold;
        }
        .info-card { background: #f8f9fa; padding: 15px; border-radius: 4px; margin: 20px 0; }
        /*  Added: Force all links in buttons to be black */
        a.cta-button, a.cta-button:visited, a.cta-button:hover {
            color: #000000 !important;
        }
    </style>
</head>
<body>
    <div class="header">
        <!--  FIXED: Use absolute URL for logo -->
        <img src="{{ asset('assets/images/logo.png') }}"  alt="TattooMe Logo" style="max-width: 150px; display: block; margin: 0 auto 15px;">
        <h2 style="color: #fff">Guest Spot Announcement</h2>
    </div>

    <div class="content">
        <p>Hi {{ $customerName }},</p>
        <p>Great news — <strong>{{ $artistName }}</strong> will be tattooing at an upcoming guest spot/event in <strong>{{ $destinationName }}</strong>.</p>


        <div class="info-card">
            <h2>{{ $artistName }} is coming to {{ $destinationName }}</h2>
            <h3>Event / Destination:</h3>
            <p><strong>{{ $destinationName }}</strong></p>

            <h3>Location:</h3>
            <p>{{ $address }}</p>

            <h3>Dates:</h3>
            <p>{{ $startDate }} – {{ $endDate }}</p>

            @if($description)
            <h3>About this visit:</h3>
            <p>{{ $description }}</p>
            @endif
        </div>

        <p>If you are near the area or have been waiting for a chance to book with {{ $artistName }}, this is a great opportunity to schedule an appointment while they are in town.</p>

        <p style="text-align: center;">
            <a href="{{ $bookingLink }}" class="cta-button">Book a Session During This Guest Spot</a>
        </p>

        <p>Spots may be limited, so early booking is recommended.</p>

        <p>Thank you,<br>
        <a href="{{ $artistProfileLink }}" style="color:#28a745; text-decoration:underline;">{{ $artistName }}</a></p>
    </div>
</body>
</html>