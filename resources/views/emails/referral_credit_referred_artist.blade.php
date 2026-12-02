<!DOCTYPE html>
<html>
<head>
    <!-- Include the timezone script component -->
    
    <title>Thank You for Signing Up with a Referral!</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #f8f9fa; padding: 20px; text-align: center; }
        .content { padding: 20px; }
        .footer { margin-top: 20px; text-align: center; font-size: 12px; color: #666; }
        .benefit-box { background-color: #fff3cd; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .referrer-info { background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Welcome to TattooMe!</h1>
            <p>Thank you for signing up with a referral</p>
        </div>

        <div class="content">
            <p>Dear {{ $referredArtist->name }},</p>

            <p>Welcome to TattooMe! We're thrilled to have you join our community of talented artists.</p>

            <div class="benefit-box">
                <p>As a special thank you for being referred by {{ $referringArtist->name }}, we've granted you:</p>
                <p><strong>2 months of free subscription</strong> to our platform!</p>
            </div>

            <div class="referrer-info">
                <p><strong>Your referrer:</strong></p>
                <p>{{ $referringArtist->name }}</p>
                @if($referringArtist->shop_name)
                    <p>{{ $referringArtist->shop_name }}</p>
                @endif
                @if($referringArtist->insta_handle)
                    <p>Instagram: {{ $referringArtist->insta_handle }}</p>
                @endif
            </div>

            <p>Your free subscription period will give you full access to all our premium features, helping you grow your business and connect with more clients.</p>

            <p>If you have any questions or need assistance getting started, please don't hesitate to reach out to our support team.</p>

            <p>Welcome aboard!</p>

            <p>Best regards,<br>
            The TattooMe Team</p>
        </div>

        <div class="footer">
            <p>© {{ date('Y') }} TattooMe. All rights reserved.</p>
        </div>
    </div>
</body>
</html>