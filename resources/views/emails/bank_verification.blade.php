<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Bank Verification Required - TattooMe</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 20px auto; padding: 20px; border: 1px solid #eee; border-radius: 5px; }
        .header { text-align: center; margin-bottom: 20px; }
        .btn { display: inline-block; padding: 12px 24px; background: #007bff; color: white !important; text-decoration: none; border-radius: 5px; margin: 15px 0; }
        .footer { margin-top: 20px; padding-top: 10px; border-top: 1px solid #eee; text-align: center; color: #777; font-size: 12px; }
        .alert { padding: 15px; margin: 15px 0; border-radius: 5px; }
        .alert-warning { background: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2 style="color: #007bff;">TattooMe</h2>
        </div>

        <h3 style="color: #dc3545;">Bank Account Verification Required</h3>

        <div class="alert alert-warning">
            <strong>Action Required:</strong> Your bank account needs verification to complete your subscription.
        </div>

        <p>Hello {{ $user->name ?? 'Artist' }},</p>

        <p>To complete your subscription to <strong>{{ $subscription->plan_name }}</strong> (${{ $subscription->subscription_plan }}/mo), you need to verify your bank account with Stripe.</p>

        <p>This is a one-time verification process,You'll need to complete verification.</p>

        <div style="text-align: center;">
            <a href="{{ $verificationUrl }}" class="btn">Verify My Bank Account</a>
        </div>

        {{-- <p><strong>Important Notes:</strong></p>
        <ul>
            <li>Verification typically takes 1-2 business days</li>
            <li>Check your bank statement for small deposits from Stripe</li>
            <li>Return to this email and click the button to confirm the amounts</li>
            <li>Your subscription will not be active until verification is complete</li>
        </ul> --}}

        <p>If you didn't request this subscription, please contact support immediately.</p>

        <p>Thank you,<br>
        The TattooMe Team</p>

        <div class="footer">
            &copy; {{ date('Y') }} TattooMe. All rights reserved.
        </div>
    </div>
</body>
</html>