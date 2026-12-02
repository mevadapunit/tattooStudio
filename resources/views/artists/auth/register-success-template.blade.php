<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to TattooMe</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background-color: #f9f9f9; }
        .container { max-width: 600px; margin: 20px auto; padding: 30px; background: #fff; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header { text-align: center; padding-bottom: 20px; border-bottom: 3px solid #000; margin-bottom: 25px; }
        .header h1 { font-size: 28px; color: #000; margin: 0; letter-spacing: 2px; }
        .header h1 span { color: #e60000; }
        .credentials { background: #f8f9fa; padding: 20px; border-radius: 6px; border: 1px solid #e9ecef; margin: 20px 0; }
        .credentials .label { font-weight: 600; color: #555; display: inline-block; width: 80px; }
        .credentials .value { color: #000; font-weight: 600; }
        .credentials .box { background: #fff; padding: 10px 15px; border-radius: 4px; margin: 8px 0; border: 1px solid #e9ecef; }
        .btn { display: inline-block; padding: 12px 30px; background: #000; color: #fff !important; text-decoration: none; border-radius: 4px; font-weight: 600; margin: 10px 0; }
        .btn:hover { background: #333; }
        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; text-align: center; font-size: 13px; color: #999; }
        ul { padding-left: 20px; }
        ul li { margin: 6px 0; font-size: 15px; color: #444; }
        @media only screen and (max-width: 480px) {
            .container { padding: 15px; margin: 10px; }
            .header h1 { font-size: 22px; }
            .credentials .label { display: block; width: 100%; }
        }
    </style>
</head>
<body>
    <div class="container">

        <div class="header">
            <h1>Tattoo<span>Me</span></h1>
        </div>

        <!-- ✅ Hello {Artist Name} -->
        <p>Hello {{ $artist_name ?? 'Artist' }},</p>

        <!-- ✅ YOUR EXACT CONTENT -->
        <p>Welcome to TattooMe. We're excited to have you join a platform built specifically to help independent tattoo artists manage their business, connect with new clients, and grow their professional presence.</p>

        <p>With TattooMe, you'll be able to:</p>

        <ul>
            <li>Create and manage your professional artist profile</li>
            <li>Receive quote requests and connect with potential clients</li>
            <li>Manage appointments, deposits, forms, and client information</li>
            <li>Showcase your artwork, specialties, promotions, and travel dates</li>
            <li>Keep your client history and business information organized wherever you tattoo</li>
        </ul>

        <p>Your privacy and trust are important to us. TattooMe will never sell your personal information or client information to third parties.</p>

        <!-- ✅ CREDENTIALS (ADDED) -->
        @if(isset($password))
        <div class="credentials">
            <p style="font-weight: 600; margin-bottom: 10px;">Your account credentials:</p>
            <div class="box">
                <span class="label">Email:</span>
                <span class="value">{{ $userdata_email ?? 'N/A' }}</span>
            </div>
            <div class="box">
                <span class="label">Password:</span>
                <span class="value">{{ $password }}</span>
            </div>
        </div>
        @endif

        <p>The next step is to complete your artist profile and account setup. The more complete your profile is, the easier it will be for potential clients to understand your work, specialties, and availability.</p>

        <p>If you need assistance setting up your account or using any TattooMe feature, our team is here to help.</p>

        <p>Welcome to TattooMe—we look forward to helping you get found, get booked, and manage your business more efficiently.</p>

        <p>
            The TattooMe Team<br>
            <a href="http://www.tattoome.net/" style="color: #000; text-decoration: none;">www.TattooMe.Net</a>
        </p>

        <!-- ✅ Log In Here -->
        <div style="text-align: center; margin: 20px 0;">
            <a href="https://artists.tattoome.net/artist/login" class="btn">Log In Here</a>
        </div>

        <div class="footer">
            <p style="margin: 0; font-size: 12px; color: #aaa;">
                &copy; {{ date('Y') }} TattooMe. All rights reserved.
            </p>
        </div>

    </div>
</body>
</html>