<!-- resources/views/emails/referral_signup_referring_artist.blade.php -->
<!DOCTYPE html>
<html>
<head>
    <!-- Include the timezone script component -->
    
    <title>Your Referred Artist Has Joined TattooMe!</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #f8f9fa; padding: 20px; text-align: center; }
        .content { padding: 20px; }
        .footer { margin-top: 20px; text-align: center; font-size: 12px; color: #666; }
        .success-box { background-color: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0; text-align: center; }
        .artist-info { background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .next-steps { background-color: #e9ecef; padding: 15px; border-radius: 5px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Great News!</h1>
            <p>Your referred artist has joined TattooMe</p>
        </div>

        <div class="content">
            <p>Dear {{ $referringArtist->name }},</p>

            <div class="success-box">
                <p><strong>Congratulations!</strong></p>
                <p>{{ $referredArtist->name }} has successfully signed up with TattooMe using your referral.</p>
            </div>

            {{-- <div class="artist-info">
                <p><strong>New Artist Details:</strong></p>
                <p><strong>Name:</strong> {{ $referredArtist->name }}</p>
                <p><strong>Email:</strong> {{ $referredArtist->email }}</p>
                <p><strong>Phone:</strong> {{ $referredArtist->phone }}</p>
                @if($referredArtist->insta_handle)
                    <p><strong>Instagram:</strong> {{ $referredArtist->insta_handle }}</p>
                @endif
            </div> 

            <p>We've granted {{ $referredArtist->name }} a 2-month free subscription as a thank you for being referred by you.</p> --}}

            <div class="next-steps">
                <p><strong>What happens next?</strong></p>
                <p>When {{ $referredArtist->name }} purchases their first subscription plan, you'll receive a <strong>$25 credit</strong> that can be used toward your own subscription or other services.</p>
            </div>

            <p>Thank you for helping us grow our community of talented artists!</p>

            <p>Best regards,<br>
            The TattooMe Team</p>
        </div>

        <div class="footer">
            <p>© {{ date('Y') }} TattooMe. All rights reserved.</p>
        </div>
    </div>
</body>
</html>