<!DOCTYPE html>
<html>
<head>
    <title>Thank You - Advertise Request</title>
    <style>
        body {
            font-family: 'Segoe UI', 'Nunito', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f0f2f5;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 620px;
            margin: auto;
            padding: 35px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 8px 40px rgba(0,0,0,0.06);
            border: 1px solid #e8eaed;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #1a1a2e;
            padding-bottom: 22px;
            margin-bottom: 28px;
        }
        .header h1 {
            font-size: 34px;
            color: #1a1a2e;
            margin: 0;
            letter-spacing: 1px;
            font-weight: 800;
        }
        .header h1 span {
            color: #e60000;
        }
        .header .sub-title {
            color: #888;
            font-size: 14px;
            margin-top: 4px;
        }
        .content {
            padding: 5px 0;
        }
        .content h2 {
            color: #1a1a2e;
            font-size: 22px;
            margin-bottom: 12px;
            font-weight: 700;
        }
        .content p {
            color: #555;
            font-size: 15px;
            margin: 8px 0;
        }
        .divider {
            height: 1px;
            background: #e8eaed;
            margin: 22px 0;
        }
        .table-wrap {
            background: #f8f9fc;
            border-radius: 12px;
            padding: 10px 0;
            margin: 12px 0;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td {
            padding: 10px 16px;
            border-bottom: 1px solid #e8eaed;
            font-size: 14px;
            color: #444;
        }
        tr:last-child td {
            border-bottom: none;
        }
        .label {
            font-weight: 600;
            color: #1a1a2e;
            width: 130px;
            background: #f0f2f5;
            border-radius: 6px;
        }
        .badge {
            display: inline-block;
            background: #28a745;
            color: #fff;
            padding: 2px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-pending {
            background: #fff3cd;
            color: #856404;
            border-color: #ffc107;
        }
        .btn {
            display: inline-block;
            padding: 12px 32px;
            background: #1a1a2e;
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 15px;
            transition: all 0.3s;
            margin-top: 6px;
        }
        .btn:hover {
            background: #2d2d4a;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(26,26,46,0.2);
        }
        .footer {
            text-align: center;
            padding-top: 22px;
            border-top: 1px solid #e8eaed;
            font-size: 13px;
            color: #aaa;
            margin-top: 25px;
        }
        .footer a {
            color: #1a1a2e;
            text-decoration: none;
        }
        .footer a:hover {
            text-decoration: underline;
        }
        .image-link {
            color: #1a1a2e;
            font-weight: 500;
            text-decoration: none;
            border-bottom: 1px dashed #ccc;
        }
        .image-link:hover {
            border-bottom-color: #1a1a2e;
        }

        @media (max-width: 480px) {
            .container { padding: 18px; }
            .header h1 { font-size: 26px; }
            .content h2 { font-size: 20px; }
            .label { width: 100%; display: block; background: transparent; padding-left: 0; }
            td { display: block; padding: 6px 0; border: none; }
            tr { display: block; border-bottom: 1px solid #e8eaed; padding: 8px 0; }
            .table-wrap { padding: 6px 0; }
        }
    </style>
</head>
<body>
    <div class="container">

        <!-- HEADER -->
        <div class="header">
            <h1>Tattoo<span>Me</span></h1>
        </div>

        <!-- CONTENT -->
        <div class="content">

            <p>Dear <strong>{{ $data['contact_person'] ?? 'User' }}</strong>,</p>

            <p>Thank you for submitting your advertise request to <strong>TattooMe</strong>. We have received your details and our team will review it shortly.</p>

            <div class="divider"></div>

            <p style="font-weight: 600; color: #1a1a2e; font-size: 15px; margin-bottom: 10px;"> Submitted Details:</p>

            <div class="table-wrap">
                <table>
                    @if(!empty($data['company_name']))
                        <tr>
                            <td class="label"> Company Name</td>
                            <td><strong>{{ $data['company_name'] }}</strong></td>
                        </tr>
                    @endif
                    <tr>
                        <td class="label">Contact Person</td>
                        <td>{{ $data['contact_person'] ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td class="label"> Email</td>
                        <td>{{ $data['email'] ?? 'N/A' }}</td>
                    </tr>
                    @if(!empty($data['phone']))
                        <tr>
                            <td class="label"> Phone</td>
                            <td>{{ $data['phone'] }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="label">Description</td>
                        <td>{{ $data['description'] ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Link</td>
                        <td><a href="{{ $data['link'] ?? '#' }}" target="_blank" style="color: #1a1a2e; text-decoration: none; border-bottom: 1px dashed #ccc;">{{ $data['link'] ?? 'N/A' }}</a></td>
                    </tr>
                    <tr>
                        <td class="label">Submitted On</td>
                        <td>{{ isset($data['created_at']) ? \Carbon\Carbon::parse($data['created_at'])->format('m/d/Y') : now()->format('m/d/Y') }}</td>
                    </tr>

                </table>
            </div>

            <p>We will review your request and get back to you shortly.</p>

            <p>If you have any questions, feel free to reply to this email or contact us at <a href="mailto:info@tattoome.net" style="color: #1a1a2e; text-decoration: none; border-bottom: 1px dashed #ccc;">info@tattoome.net</a>.</p>

            <div class="divider"></div>

            <p style="margin-top: 10px;">
                Best regards,<br>
                <strong>The TattooMe Team</strong>
            </p>
            <p style="margin-top: 4px; color: #777; font-size: 14px;">
                <a href="https://www.tattoome.net" style="color: #1a1a2e; text-decoration: none; border-bottom: 1px dashed #ccc;">
                    www.TattooMe.Net
                </a>
            </p>
        </div>

        <!-- FOOTER -->
        <div class="footer">
            <p>&copy; {{ date('Y') }} TattooMe. All rights reserved.</p>
            <p style="font-size: 12px; color: #bbb;">
                You received this email because you submitted an advertise request on TattooMe.
            </p>
        </div>
    </div>
</body>
</html>