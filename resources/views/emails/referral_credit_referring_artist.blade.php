<!DOCTYPE html>
<html>
<head>
    <!-- Include the timezone script component -->
    
    <title>You Earned a $25 Credit for Your Referral!</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #f8f9fa; padding: 20px; text-align: center; }
        .content { padding: 20px; }
        .footer { margin-top: 20px; text-align: center; font-size: 12px; color: #666; }
        .credit-box { background-color: #e9f7ef; padding: 15px; border-radius: 5px; margin: 20px 0; text-align: center; }
        .credit-amount { font-size: 24px; font-weight: bold; color: #28a745; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Congratulations!</h1>
            <p>You've earned a $25 credit for your referral</p>
        </div>

        <div class="content">
            <p>Dear {{ $referringArtist->name }},</p>

            <p>We're excited to inform you that {{ $referredArtist->name }}, whom you referred to our platform, has just purchased a subscription plan!</p>

            <div class="credit-box">
                <p>As a thank you for your referral, we've credited</p>
                <p class="credit-amount">$25.00</p>
                <p>to your account.</p>
            </div>

            <p>This credit can be used towards your next subscription payment or other services on our platform.</p>

            <p>Thank you for being a valued member of our community and for helping us grow by referring new artists!</p>

            <p>Best regards,<br>
            The TattooMe Team</p>
        </div>

        <div class="footer">
            <p>© {{ date('Y') }} TattooMe. All rights reserved.</p>
        </div>
    </div>
</body>
</html>