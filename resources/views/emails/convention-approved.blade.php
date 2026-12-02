<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Convention Approved - TattooMe</title>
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
            padding: 24px 20px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            color: #ffffff;
            font-size: 22px;
            font-weight: 700;
        }
        .header p {
            margin: 6px 0 0;
            color: rgba(255,255,255,0.85);
            font-size: 14px;
        }
        .content {
            padding: 32px 28px;
        }
        .content p {
            font-size: 15px;
            color: #444;
        }
        .success-icon {
            text-align: center;
            font-size: 52px;
            margin-bottom: 10px;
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
            color: #28a745;
            text-decoration: none;
        }
        .footer .brand:hover {
            text-decoration: underline;
        }
        .footer .social {
            margin-top: 12px;
        }
        .footer .social a {
            color: #888;
            text-decoration: none;
            font-size: 12px;
            margin: 0 10px;
        }
        .footer .social a:hover {
            color: #28a745;
        }
        .badge {
            display: inline-block;
            background: #28a745;
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 30px;
            letter-spacing: 0.5px;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="email-card">

            <!-- HEADER -->
            <div class="header">
                <h1>Your Convention is Live!</h1>
                <p>TattooMe | Your event has been approved</p>
            </div>

            <!-- CONTENT -->
            <div class="content">

                <p>Hi <strong>{{ $convention->vContactPerson }}</strong>,</p>

                <p>
                    Your convention <strong>"{{ $convention->vEventName }}"</strong> has been
                    <span style="color: #28a745; font-weight: 700;">approved</span> and is now live on our website!
                </p>

                <div class="info-box">
                    <div class="row">
                        <span class="label">Event Name : </span>
                        <span class="value"> {{ $convention->vEventName }}</span>
                    </div>
                    <div class="row">
                        <span class="label">Dates : </span>
                        <span class="value"> {{ \Carbon\Carbon::parse($convention->dEventStartDate)->format('m/d/Y') }} - {{ \Carbon\Carbon::parse($convention->dEventEndDate)->format('m/d/Y') }}</span>
                    </div>
                    <div class="row">
                        <span class="label">Location : </span>
                        <span class="value"> {{ $convention->vEventLocationName ?? $convention->vCity }}, {{ $convention->vState }}</span>
                    </div>
                    @if($convention->vStreetAddress)
                    <div class="row">
                        <span class="label">Address : </span>
                        <span class="value"> {{ $convention->vStreetAddress }}, {{ $convention->vCity }}, {{ $convention->vState }} {{ $convention->vZip }}</span>
                    </div>
                    @endif
                </div>

                <p style="font-size: 14px; color: #666;">
                    Your event is now visible to thousands of tattoo enthusiasts.
                    Share it with your community and start promoting!
                </p>

                <hr class="divider">

                <p style="font-size: 15px; margin-top: 20px;">
                    Best regards,<br>
                    <strong style="color: #28a745;">The TattooMe Team</strong>
                </p>

            </div>

            <!-- FOOTER -->
            <div class="footer">
                <p>
                    <a href="https://tattoome.net" class="brand" target="_blank">TattooMe.net</a>
                </p>
                <p>&copy; {{ date('Y') }} TattooMe. All rights reserved.</p>

            </div>

        </div>
    </div>

</body>
</html>