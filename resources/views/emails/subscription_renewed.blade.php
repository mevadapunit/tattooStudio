<!DOCTYPE html>
<html>
<head>
    <title>Subscription Renewed</title>
</head>
<body>
    <h2>Subscription Renewed Successfully </h2>
    <p>Hi {{ $user->name }},</p>
    <p>Your <strong>{{ $subscription->plan_name }}</strong> subscription has been renewed automatically.</p>

    <table>
        <tr><td><strong>Plan</strong></td><td>{{ $subscription->plan_name }}</td></tr>
        <tr><td><strong>Amount</strong></td><td>${{ number_format($subscription->subscription_plan, 2) }}</td></tr>
        <tr><td><strong>Expires At</strong></td><td>{{ \Carbon\Carbon::parse($subscription->expires_at)->format('M d, Y') }}</td></tr>
    </table>

    <p>Thank you for being a TattooMe member!</p>
</body>
</html>