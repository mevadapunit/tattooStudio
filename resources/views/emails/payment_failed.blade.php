{{-- resources/views/emails/payment_failed.blade.php --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TattooMe | Payment Failed</title>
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
            background: linear-gradient(135deg,
                @if($emailNumber == 3) #dc3545 0%, #b02a37 100%
                @elseif($emailNumber == 2) #ffc107 0%, #e0a800 100%
                @else #dc3545 0%, #b02a37 100%
                @endif);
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
            color: #dc3545;
            font-weight: 600;
            text-decoration: none;
        }
        .brand-link:hover {
            text-decoration: underline;
        }
        .warning-box {
            background: #f8d7da;
            border: 2px solid #dc3545;
            border-radius: 8px;
            padding: 16px 20px;
            margin: 20px 0;
            color: #721c24;
        }
        .warning-box strong {
            font-size: 16px;
        }
        .warning-box .highlight {
            color: #dc3545;
            font-weight: 700;
        }
        .warning-box-yellow {
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 8px;
            padding: 16px 20px;
            margin: 20px 0;
            color: #856404;
        }
        .final-notice-header {
            background: #dc3545;
            color: #fff;
            padding: 8px 16px;
            border-radius: 4px;
            display: inline-block;
            font-weight: 700;
            font-size: 14px;
            margin-bottom: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="email-card">

            <!-- Header -->
            <div class="header">
                <h1>
                    @if($emailNumber == 3)
                        Services Stopped
                    @elseif($emailNumber == 2)
                        Final Notice
                    @else
                        Payment Failed
                    @endif
                </h1>
                <p>
                    @if($emailNumber == 3)
                        Your subscription has been stopped
                    @elseif($emailNumber == 2)
                        Action required immediately
                    @else
                        Subscription payment could not be processed
                    @endif
                </p>
            </div>

            <!-- Content -->
            <div class="content">
                <p>Hi {{ $user->name }},</p>

                @if($emailNumber == 3)
                    <div class="warning-box">
                        <div class="final-notice-header">FINAL NOTICE - SERVICES STOPPED</div>
                        <p style="margin-top: 12px;">
                            Your subscription has been <span class="highlight">stopped</span> because payment failed
                            <strong>{{ $failureLog->attempt_number }}</strong> times.
                        </p>
                        <p>
                            You have reached the maximum number of retry attempts (2).
                            Your services have been <span class="highlight">deactivated</span>.
                        </p>
                        <p style="margin-top: 12px;">
                            <strong>Please contact our support team</strong> to reactivate your subscription.
                        </p>
                    </div>
                @elseif($emailNumber == 2)
                    <div class="warning-box-yellow">
                        <strong>This is your final notice!</strong>
                        <br><br>
                        If payment is not completed, your services will be <strong>permanently stopped</strong>.
                        <br><br>
                        This is your <strong>last opportunity</strong> to retry your payment.
                        <br><br>
                        <a href="{{ $failureLog->retry_payment_link }}" style="display: inline-block; background: #28a745; color: #ffffff; padding: 12px 30px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 15px;">
                        Retry Payment Now
                        </a>
                        <br><br>
                    </div>
                @endif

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

                @if($emailNumber == 3)
                    <p style="color: #666; font-size: 14px; text-align: center; margin: 20px 0;">
                        Your subscription has been locked. Please contact support.
                    </p>
                @elseif($emailNumber == 2)
                    <p style="color: #666; font-size: 14px; text-align: center; margin: 20px 0;">
                        Please resolve this issue as soon as possible.
                    </p>
                @else
                    <p style="color: #666; font-size: 14px; text-align: center; margin: 20px 0;">
                        Please contact our support team to resolve this issue.
                    </p>
                @endif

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