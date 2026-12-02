<!DOCTYPE html>
<html>
<head>
    <title>Subscription Expiration Notice</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 5px; }
        .highlight { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .btn { display: inline-block; padding: 12px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; font-size: 16px; }
        .btn-container { text-align: center; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h2 style="color: #2c3e50;">Your Subscription is About to Expire</h2>

        <p>Hello {{ $user->name }},</p>

        <p>Your <strong>{{ $planName }}</strong> subscription ({{ $amount }}/mo) will expire on <strong>{{ $expirationDate }}</strong>.</p>

        <div class="highlight">
            <h3 style="color: #2c3e50; margin-top: 0;">💳 Payment Breakdown</h3>
            @if($hasReferralCredit)
                <p>
                    <strong>Referral Credit Applied:</strong> {{ $referralCreditApplied }}<br>
                    <strong>Final Amount to Pay:</strong> {{ $remainingAmount }}
                </p>
                <p style="font-size: 14px; color: #666;">Your available referral credit will cover part of this payment.</p>
            @else
                <p><strong>Amount to Pay:</strong> {{ $amount }}</p>
            @endif
        </div>

        <div class="highlight">
            <h3 style="color: #2c3e50; margin-top: 0;">✅ Automatic Renewal</h3>
            <p>Your subscription will <strong>automatically renew</strong> using your saved ACH payment method. The next payment of <strong>{{ $hasReferralCredit ? $remainingAmount : $amount }}</strong> will be deducted from your account on the renewal date.</p>
        </div>

        <p>If you do <strong>NOT</strong> wish to renew, please click on the button below before the expiration date to stop future payments.</p>

        <div class="btn-container">
            <a href="{{ route('artistLogin', ['redirect' => route('artist.ach.details')]) }}" class="btn">
                Manage Payment Methods
            </a>
        </div>

        <p style="margin-top: 30px; color: #7f8c8d; font-size: 14px;">
            Best regards,<br>
            The TattooMe Team
        </p>
    </div>
</body>
</html>