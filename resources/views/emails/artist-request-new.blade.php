<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Artist Account Request - TattooMe</title>
    <style>
        /* ── Reset & base ── */
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            line-height: 1.6;
            color: #1e1e1e;
            margin: 0;
            padding: 32px 16px;
            background-color: #f3f0ea;
            -webkit-font-smoothing: antialiased;
        }

        .container {
            max-width: 640px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
        }

        /* ── Header ── */
        .header {
            background: #1a1a1a;
            padding: 32px 36px 26px;
            border-bottom: 2px solid #000000;
            text-align: center;
        }

        .header .eyebrow {
            margin: 0 0 4px;
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: #a89f91;
        }

        .header h1 {
            margin: 0;
            font-family: Georgia, 'Times New Roman', Times, serif;
            font-weight: 700;
            font-size: 26px;
            color: #ffffff;
            letter-spacing: 0.3px;
        }

        /* ── Content ── */
        .content {
            padding: 20px 36px 8px;
        }

        .section {
            padding: 22px 0;
            border-bottom: 1px solid #ece6dc;
        }
        .section:last-child {
            border-bottom: none;
            padding-bottom: 10px;
        }

        .section h2 {
            margin: 0 0 14px;
            font-family: Georgia, 'Times New Roman', Times, serif;
            font-size: 16px;
            font-weight: 700;
            color: #b22222;
            letter-spacing: 0.2px;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.8px;
        }

        .section p {
            margin: 0 0 6px;
            font-size: 14.5px;
            color: #2c2c2c;
        }
        .section p:last-child {
            margin-bottom: 0;
        }

        .section p strong {
            color: #1a1a1a;
            font-weight: 600;
            display: inline-block;
            min-width: 130px;
        }

        .section a {
            color: #b22222;
            text-decoration: none;
            border-bottom: 1px solid #e8d0d0;
            transition: border-color 0.2s;
            word-break: break-all;
        }
        .section a:hover {
            border-bottom-color: #b22222;
        }

        /* ── Footer ── */
        .footer {
            padding: 18px 36px;
            border-top: 1px solid #ece6dc;
            background: #faf8f5;
            text-align: center;
        }
        .footer p {
            margin: 0;
            font-size: 12px;
            color: #9a9387;
        }
        .footer .brand {
            font-weight: 600;
            color: #b22222;
        }

        /* ── Responsive ── */
        @media (max-width: 480px) {
            body { padding: 16px 8px; }
            .header { padding: 24px 20px 20px; }
            .header h1 { font-size: 20px; }
            .content { padding: 12px 20px 4px; }
            .section { padding: 16px 0; }
            .section p strong { min-width: 100px; }
            .footer { padding: 14px 20px; }
        }
    </style>
</head>
<body>

    <div class="container">

        <!-- HEADER -->
        <div class="header">
            <p class="eyebrow">TattooMe · Artist Intake</p>
            <h1>New Artist Account Request</h1>
        </div>

        <!-- CONTENT -->
        <div class="content">

            <!-- Personal Information -->
            <div class="section">
                <h2>Personal Information</h2>
                <p><strong>Full Name :</strong> {{ $request->first_name }} {{ $request->last_name }}</p>
                <p><strong>Username :</strong> {{ $request->username }}</p>
                <p><strong>Email :</strong> <a href="mailto:{{ $request->email }}">{{ $request->email }}</a></p>
                <p><strong>Phone :</strong> {{ $request->phone }}</p>
                @if(!empty($request->instagram))
                    <p><strong>Instagram :</strong> <a href="https://instagram.com/{{ str_replace('@', '', $request->instagram) }}" target="_blank">{{ $request->instagram }}</a></p>
                @endif
                @if(!empty($request->shop_address))
                    <p><strong>Shop Address :</strong> {{ $request->shop_address }}</p>
                @endif
            </div>

            <!-- Referral Information -->
            @if(!empty($request->referred_by) || !empty($request->referred_email))
                <div class="section">
                    <h2>Referral Information</h2>
                    @if(!empty($request->referred_by))
                        <p><strong>Referred By :</strong> {{ $request->referred_by }}</p>
                    @endif
                    @if(!empty($request->referred_email))
                        <p><strong>Referrer Email :</strong> <a href="mailto:{{ $request->referred_email }}">{{ $request->referred_email }}</a></p>
                    @endif
                </div>
            @endif

        </div>

        <!-- FOOTER -->
        <div class="footer">
            <p>
                <span class="brand">TattooMe</span> &middot;
                &copy; {{ date('Y') }} All rights reserved.
            </p>
            <p style="margin-top: 4px; font-size: 11px; color: #b5ae9f;">
                This is an automated notification. Please do not reply to this email.
            </p>
        </div>

    </div>

</body>
</html>