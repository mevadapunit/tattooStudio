<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Include the timezone script component -->

    <title>Artist | Reset Password</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 20px;
        }
        h2 {
            color: #0080e0;
            border-bottom: 2px solid #0080e0;
            padding-bottom: 5px;
            margin-bottom: 15px;
        }
        p {
            margin: 10px 0;
        }
        strong {
            color: #555;
        }
        .section {
            margin-bottom: 20px;
        }
        .button {
            display: inline-block;
            padding: 10px 20px;
            background-color: #0080e0;
            color: white !important;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            margin: 15px 0;
        }
        .button:hover {
            background-color: #0066cc;
        }
        .footer {
            margin-top: 30px;
            font-size: 0.9em;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="section">
        <h2>Password Reset Request</h2>
    </div>
    <div class="section">
        <p>Hi {{ $userdata }},</p>
        <p>You are receiving this email because we received a password reset request for your account.</p>

        <p>Click the button below to reset your password:</p>

        <a href="{{ $resetUrl }}" class="button">Reset Password</a>

        <p>This password reset link will expire in 10 Minutes.</p>
        <p>If you did not request a password reset, no further action is required.</p>
    </div>

    <div class="footer">
        <p>Regards,<br>{{ config('app.name') }}</p>
        <p>If you're having trouble clicking the "Reset Password" button, copy and paste the URL below into your web browser:</p>
        <p>{{ $resetUrl }}</p>
    </div>
</body>
</html>
