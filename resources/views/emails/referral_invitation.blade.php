<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        @if($isFollowUp)
            Reminder: Join TattooMe - Referral from {{ $referringArtist->name }}
        @else
            Join TattooMe - You've Been Referred by {{ $referringArtist->name }}
        @endif
    </title>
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
            background: linear-gradient(135deg, #343957 0%, #343957 100%);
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
            margin: 6px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.12);
        }
        .accept-btn { background-color: #2f9e6e; }
        .accept-btn:hover { background-color: #1e7a52; }
        .reject-btn {
            background-color: #ffffff !important;
            color: #343957 !important;
            border: 1px solid #d0d2db;
            box-shadow: none;
        }
        .reject-btn:hover {
            background-color: #dc3545 !important;
            color: #ffffff !important;
            border-color: #dc3545;
        }
        .countdown-box {
            background-color: #fff4f4;
            border-left: 4px solid #e74c3c;
            padding: 12px 16px;
            border-radius: 4px;
            margin: 18px 0;
            font-size: 13px;
        }
        .countdown-box strong { color: #e74c3c; }
        .artist-info {
            background-color: #f8f9fa;
            border: 1px solid #eee;
            padding: 16px 18px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .artist-info p { margin: 4px 0; font-size: 14px; }
        .artist-info .label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #999;
            font-weight: bold;
        }
        .section-title {
            font-size: 18px;
            font-weight: bold;
            color: #343957;
            margin: 28px 0 6px;
            text-align: center;
        }
        .section-sub {
            text-align: center;
            font-size: 13px;
            color: #777;
            margin-bottom: 18px;
        }
        .features-wrap {
            background-color: #343957;
            border-radius: 10px;
            padding: 20px;
            margin: 10px 0 24px;
        }
        .feature-table {
            width: 100%;
            border-collapse: collapse;
        }
        .feature-table td {
            padding: 6px 8px;
            vertical-align: middle;
            font-size: 13px;
            color: #ffffff;
            font-weight: 500;
        }
        .check-icon {
            width: 20px;
            height: 20px;
            background-color: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.35);
            border-radius: 4px;
            text-align: center;
            line-height: 20px;
            color: #7fd3c7;
            font-size: 13px;
            font-weight: bold;
            display: inline-block;
        }
        .divider {
            border: none;
            border-top: 1px solid #eee;
            margin: 24px 0;
        }
        .why-box {
            background-color: #f4f5f8;
            border: 1px solid #e2e4ea;
            border-left: 3px solid #343957;
            border-radius: 6px;
            padding: 18px 20px;
            margin: 18px 0 26px;
        }
        .why-heading {
            margin: 0 0 12px;
            font-size: 15px;
            font-weight: bold;
            color: #343957;
        }
        .why-table {
            width: 100%;
            border-collapse: collapse;
        }
        .why-table td {
            padding: 5px 0;
            font-size: 13px;
            color: #444;
            vertical-align: top;
        }
        .why-bullet {
            width: 18px;
            color: #343957;
            font-size: 16px;
            font-weight: bold;
            line-height: 1.5;
        }
        .why-text {
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="email-card">

            <!-- Header -->
            <div class="header">
                <h1>
                    @if($isFollowUp)
                        Reminder: You've Been Referred to TattooMe!
                    @else
                        You've Been Referred to TattooMe!
                    @endif
                </h1>
                <p>Software built specifically for tattoo artists</p>
            </div>

            <!-- Content -->
            <div class="content">
                <p>Dear {{ $referral->referred_firstname }},</p>

                <p>
                    @if($isFollowUp)
                        This is a friendly reminder that
                    @endif
                    {{ $referringArtist->name }} has referred you to join TattooMe.
                </p>

                <div class="artist-info">
                    <span class="label">Your Referrer’s Details:</span>
                    <p>
                        <span class="label">Name :</span>
                        <strong>{{ $referringArtist->name }}</strong>
                    </p>

                   @if($referringArtist->phone)
                        @php
                            $phone = preg_replace('/\D/', '', $referringArtist->phone);
                            $formattedPhone = strlen($phone) === 10
                                ? '(' . substr($phone, 0, 3) . ') ' . substr($phone, 3, 3) . '-' . substr($phone, 6, 4)
                                : $referringArtist->phone;
                        @endphp

                        <p>
                            <span class="label">Phone #:</span>
                            <strong>{{ $formattedPhone }}</strong>
                        </p>
                    @endif

                    @if($referringArtist->artistData && $referringArtist->artistData->insta_handle)
                        @php
                            $instagram = trim($referringArtist->artistData->insta_handle);
                            $instagramUrl = '';

                            if (str_starts_with($instagram, 'http://') || str_starts_with($instagram, 'https://')) {
                                $instagramUrl = $instagram;
                            } else {
                                $instagram = ltrim($instagram, '@');
                                $instagramUrl = 'https://www.instagram.com/' . $instagram;
                            }
                        @endphp

                        <p>
                            <span class="label">Instagram :</span>
                            <a href="{{ $instagramUrl }}" target="_blank">
                                {{ $instagramUrl }}
                            </a>
                        </p>
                    @endif
                </div>

                <div class="countdown-box">
                    @if($daysLeft > 0)
                        <strong>You have {{ $daysLeft }} days left</strong> to accept this referral. After this period, the referral will expire and become available for others.
                    @else
                        <strong>This referral expires today!</strong>
                    @endif
                </div>

                <p><strong>How to join:</strong> Use the buttons below to accept or reject this referral.</p>

                <div style="text-align: center;">
                    <a href="{{ route('public.referral.accept', Crypt::encrypt($referral->id)) }}" class="button accept-btn">Accept Referral</a>
                    {{-- <a href="{{ route('admin.referral.accept', Crypt::encrypt($referral->id)) }}" class="button accept-btn">Accept Referral</a> --}}
                    <a href="{{ route('public.artist.referral-reject-page', Crypt::encrypt($referral->id)) }}" class="button reject-btn">Reject Referral</a>
                </div>

                <hr class="divider">

                <!-- Why TattooMe -->
                <div class="why-box">
                    <p class="why-heading">Why TattooMe?</p>
                    <table class="why-table" cellpadding="0" cellspacing="0">
                        <tr>
                            <td class="why-bullet">&#8226;</td>
                            <td class="why-text">TattooMe offers tailored software built specifically for tattoo artists.</td>
                        </tr>
                        <tr>
                            <td class="why-bullet">&#8226;</td>
                            <td class="why-text">{{ $referringArtist->name }} likes our software so much they thought you'd enjoy saving time and money too.</td>
                        </tr>
                        <tr>
                            <td class="why-bullet">&#8226;</td>
                            <td class="why-text">TattooMe takes every aspect of your business and computerizes it, so you can spend more time creating beautiful art and less time on admin work.</td>
                        </tr>
                        <tr>
                            <td class="why-bullet">&#8226;</td>
                            <td class="why-text">Our software costs less than buying a candy bar every day — and we'd love to set up a time to walk you through all the features and benefits.</td>
                        </tr>
                        <tr>
                            <td class="why-bullet">&#8226;</td>
                            <td class="why-text">Our sales team will be following up with you shortly to schedule a time.</td>
                        </tr>
                        <tr>
                            <td class="why-bullet">&#8226;</td>
                            <td class="why-text">Below is a small snapshot of just some of the features we offer.</td>
                        </tr>
                    </table>
                </div>

                <div class="section-title">Key Reasons To Use TattooMe!</div>
                <div class="section-sub">Everything your business needs, in one place</div>

                <div class="features-wrap">
                    <table class="feature-table" cellpadding="0" cellspacing="0">
                        <tr>
                            <td width="20"><span class="check-icon">&#10003;</span></td>
                            <td>Appointment Booking</td>
                            <td width="20"><span class="check-icon">&#10003;</span></td>
                            <td>Client Management</td>
                        </tr>
                        <tr>
                            <td><span class="check-icon">&#10003;</span></td>
                            <td>SMS &amp; Email Messaging</td>
                            <td><span class="check-icon">&#10003;</span></td>
                            <td>Expense Tracking</td>
                        </tr>
                        <tr>
                            <td><span class="check-icon">&#10003;</span></td>
                            <td>Business Reporting</td>
                            <td><span class="check-icon">&#10003;</span></td>
                            <td>Reminder Notifications</td>
                        </tr>
                        <tr>
                            <td><span class="check-icon">&#10003;</span></td>
                            <td>Productivity Dashboard</td>
                            <td><span class="check-icon">&#10003;</span></td>
                            <td>Electronic Quote Request</td>
                        </tr>
                        <tr>
                            <td><span class="check-icon">&#10003;</span></td>
                            <td>Inventory Control</td>
                            <td><span class="check-icon">&#10003;</span></td>
                            <td>All Digital Forms</td>
                        </tr>
                        <tr>
                            <td><span class="check-icon">&#10003;</span></td>
                            <td>No Setup Fees</td>
                            <td><span class="check-icon">&#10003;</span></td>
                            <td>Advanced Deposit System</td>
                        </tr>
                        <tr>
                            <td><span class="check-icon">&#10003;</span></td>
                            <td>Free Updates</td>
                            <td><span class="check-icon">&#10003;</span></td>
                            <td>Artist Profile Page</td>
                        </tr>
                        <tr>
                            <td><span class="check-icon">&#10003;</span></td>
                            <td>24/7 US Support</td>
                            <td><span class="check-icon">&#10003;</span></td>
                            <td>Month-to-Month Contract</td>
                        </tr>
                    </table>
                </div>

                <p>If you have any questions, feel free to reach out to our support team.</p>

                <p>We look forward to having you as part of our community!</p>

                <p>Best regards,<br>
                The TattooMe Team</p>
                <p>
                    <a href="https://TattooMe.net" target="_blank" style="color: #343957; font-weight: 600; text-decoration: underline;">
                        www.TattooMe.net
                    </a>
                </p>

            </div>
        </div>

        <div class="footer">
            <p>&copy; {{ date('Y') }} TattooMe. All rights reserved.</p>
            <p>If you didn't expect this invitation, you can safely ignore this email.</p>
        </div>
    </div>
</body>
</html>