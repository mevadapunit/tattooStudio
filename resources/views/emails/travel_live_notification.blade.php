<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Travel Banner Going Live</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; }
        .header { background: #000000; padding: 20px; text-align: center; border-bottom: 1px solid #eaeaea; }
        .content { padding: 20px; }
        .footer { background: #f8f9fa; padding: 20px; text-align: center; font-size: 12px; color: #777; border-top: 1px solid #eaeaea; }
        .highlight { background: #f8f9fa; padding: 15px; border-left: 4px solid #000; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="header">
        <img src="{{ asset('assets/images/logo.png') }}" alt="TattooMe Logo" style="max-width: 150px; display: block; margin: 0 auto 15px;">
        <h2 style="color: #fff;">Travel Banner Notification</h2>
    </div>

    <div class="content">
        <p>Hi {{ $artistName }},</p>

        <div class="highlight">
            <p><strong>Your travel banner for "{{ $destinationName }}" is going live today!</strong></p>
            <p>It will be visible on your profile from <strong>{{ $showOnDate }}</strong> to <strong>{{ $endDate }}</strong>.</p>
        </div>

        <p>Your customers will now see this information on your profile page.</p>
        <p>If you did not intend this, you can edit or disable it from your travel management panel.</p>

        <p>Thank you,<br>
        TattooMe Team</p>
    </div>
</body>
</html>