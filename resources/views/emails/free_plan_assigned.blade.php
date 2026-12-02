<!DOCTYPE html>
<html>
<head>
    <title>Free Plan Assigned</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .button { background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border: 1px solid #ddd; }
        strong { font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Free Plan Assigned Successfully!</h1>
        <p>Hello {{ $artist->name }},</p>

        <p>Your free plan has been successfully assigned by {{ $assignedBy->name }}.</p>

        <h2>Subscription Details</h2>
        <table border="1" cellpadding="10">
            <tr>
                <td><strong>Plan Name:</strong></td>
                <td>{{ $subscription->plan_name }}</td>
            </tr>
            <tr>
                <td><strong>Subscription Date(MM-DD-YYYY):</strong></td>
                <td>{{ \Carbon\Carbon::parse($subscription->subscription_date)->format('m-d-Y') }}</td>
            </tr>
            <tr>
                <td><strong>Expires At(MM-DD-YYYY):</strong></td>
                <td>{{ \Carbon\Carbon::parse($expiresAt)->format('m-d-Y') }}</td>
            </tr>
            <tr>
                <td><strong>Status:</strong></td>
                <td>{{ $subscription->status }}</td>
            </tr>
        </table>

        <p>Your bank account is currently being verified. You will receive a confirmation once the verification is complete.</p>

        <p>If you have any questions, please contact our support team.</p>

        <p>Thank you,<br>
        <strong>The TattooMe Team</strong></p>
    </div>
</body>
</html>