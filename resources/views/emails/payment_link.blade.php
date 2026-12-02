<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TattooMe | Retry Your Payment</title>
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
            background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);
            padding: 16px 20px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            color: #ffffff;
            font-size: 19px;
        }
        .header p {
            margin: 4px 0 0;
            color: rgba(255,255,255,0.75);
            font-size: 13px;
        }
        .content {
            padding: 28px 24px;
        }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 12px;
            color: #999;
            padding: 0 10px;
        }
        .button {
            display: inline-block;
            padding: 12px 30px;
            color: #fff !important;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            font-size: 13px;
            letter-spacing: 0.3px;
            background: #28a745;
            box-shadow: 0 2px 6px rgba(0,0,0,0.12);
        }
        .button:hover {
            background: #1e7e34;
        }
        .failure-box {
            background-color: #f8f9fa;
            border: 1px solid #eee;
            padding: 16px 18px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .failure-box p { margin: 4px 0; font-size: 14px; }
        .failure-box .label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #999;
            font-weight: bold;
        }
        .divider {
            border: none;
            border-top: 1px solid #eee;
            margin: 24px 0;
        }
        .brand-link {
            color: #28a745;
            font-weight: 600;
            text-decoration: none;
        }
        .brand-link:hover {
            text-decoration: underline;
        }
        .link-note {
            text-align: center;
            font-size: 12px;
            color: #999;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="email-card">

            <!-- Header -->
            <div class="header">
                <h1>Retry Your Payment</h1>
                <p>Payment link enclosed</p>
            </div>

            <!-- Content -->
            <div class="content">
                <p>Hi {{ $user->name }},</p>

                <p>
                    Your payment of <strong>${{ number_format($failureLog->payment_price, 2) }}</strong>
                    for the <strong>{{ $failureLog->plan_name }}</strong> plan has failed.
                </p>

                <!-- Failure Details -->
                <div class="failure-box">
                    <p><span class="label">Plan</span> <strong>{{ $failureLog->plan_name }}</strong></p>
                    <p><span class="label">Amount</span> ${{ number_format($failureLog->payment_price, 2) }}</p>
                    <p><span class="label">Failure Code</span> {{ $failureLog->failure_code ?? 'N/A' }}</p>
                    <p><span class="label">Reason</span> {{ $failureLog->failure_reason }}</p>
                </div>

                <p style="font-weight: 500; margin-top: 20px;">
                    Please click the button below to retry your payment:
                </p>

                <!-- Button with Link -->
                <div style="text-align: center; margin: 28px 0 10px;">
                    <a href="{{ $failureLog->retry_payment_link }}" class="button">
                        Retry Payment Now
                    </a>
                </div>

                <p class="link-note">
                    This link will expire in <strong>48 hours</strong>.
                </p>

                <hr class="divider">

                <p style="font-size: 14px; color: #666;">
                    If you have any questions, feel free to reach out to our support team.
                </p>

                <p style="font-size: 14px; margin-top: 16px;">
                    Best regards,<br>
                    <strong>The TattooMe Team</strong>
                </p>

                <p>
                    <a href="https://TattooMe.net" class="brand-link" target="_blank">
                        www.TattooMe.net
                    </a>
                </p>

            </div>
        </div>

        <div class="footer">
            <p>&copy; {{ date('Y') }} TattooMe. All rights reserved.</p>
            <p>If you didn't expect this email, you can safely ignore it.</p>
        </div>
    </div>
</body>
</html>