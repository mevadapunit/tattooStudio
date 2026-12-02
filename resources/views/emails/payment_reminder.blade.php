<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Reminder - TattooMe</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 0;
            background-color: #f4f4f7;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .email-card {
            background-color: #ffffff;
            border: 1px solid #e5e5ea;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        }
        .header {
            background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);
            padding: 24px 20px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            color: #1a1a2e;
            font-size: 22px;
            font-weight: 700;
        }
        .header p {
            margin: 6px 0 0;
            color: rgba(26,26,46,0.75);
            font-size: 14px;
        }
        .content {
            padding: 32px 28px;
        }
        .content p {
            font-size: 15px;
            color: #444;
        }
        .divider {
            border: none;
            border-top: 1px solid #eee;
            margin: 24px 0;
        }
        .info-box {
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 10px;
            padding: 18px 20px;
            margin: 20px 0;
        }
        .info-box .row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            font-size: 14px;
        }
        .info-box .row .label {
            color: #888;
            font-weight: 500;
        }
        .info-box .row .value {
            color: #222;
            font-weight: 600;
        }
        .btn {
            display: inline-block;
            background: #28a745;
            color: #ffffff;
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 700;
            font-size: 15px;
            box-shadow: 0 2px 8px rgba(40,167,69,0.25);
        }
        .btn:hover {
            background: #1e7e34;
        }
        .footer {
            text-align: center;
            padding: 20px 20px 16px;
            border-top: 1px solid #eee;
        }
        .footer p {
            margin: 4px 0;
            font-size: 12px;
            color: #999;
        }
        .footer .brand {
            font-size: 14px;
            font-weight: 600;
            color: #ffc107;
            text-decoration: none;
        }
        .footer .brand:hover {
            text-decoration: underline;
        }
        .badge-warning {
            display: inline-block;
            background: #ffc107;
            color: #1a1a2e;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 30px;
            letter-spacing: 0.5px;
        }
        .expiry-note {
            text-align: center;
            font-size: 12px;
            color: #999;
            margin-top: 12px;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="email-card">

            <!-- HEADER -->
            <div class="header">
                <h1>Payment Reminder</h1>
                <p>Action Required: Payment Pending</p>
            </div>

            <!-- CONTENT -->
            <div class="content">

                <p>Hi <strong>{{ $user->name }}</strong>,</p>

                <p>
                    We noticed your payment for the <strong>{{ $failureLog->plan_name }}</strong> plan
                    is still pending.
                </p>

                <div class="info-box">
                    <div class="row">
                        <span class="label">Plan : </span>
                        <span class="value">{{ $failureLog->plan_name }}</span>
                    </div>
                    <div class="row">
                        <span class="label">Amount Due : </span>
                        <span class="value">${{ number_format($failureLog->payment_price, 2) }}</span>
                    </div>
                    <div class="row">
                        <span class="label">Failure Reason : </span>
                        <span class="value">{{ $failureLog->failure_reason }}</span>
                    </div>

                </div>

                <p style="text-align: center; margin: 28px 0;">
                    <a href="{{ $failureLog->retry_payment_link }}" class="btn">
                        Retry Payment
                    </a>
                </p>

                <hr class="divider">

                <p style="font-size: 14px; color: #666; text-align: center;">
                    Need help? <a href="mailto:info@tattoome.net" style="color: #28a745; text-decoration: none; font-weight: 600;">Contact Support</a>
                </p>

                <p style="font-size: 15px; margin-top: 20px;">
                    Best regards,<br>
                    <strong style="color: #ffc107;">The TattooMe Team</strong>
                </p>

            </div>

            <!-- FOOTER -->
            <div class="footer">
                <p>
                    <a href="https://tattoome.net" class="brand" target="_blank">TattooMe.net</a>
                </p>
                <p>&copy; {{ date('Y') }} TattooMe. All rights reserved.</p>
                <p style="font-size: 11px; color: #bbb;">
                    This is an automated message, please do not reply.
                </p>
            </div>

        </div>
    </div>

</body>
</html>