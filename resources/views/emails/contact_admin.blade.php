<!DOCTYPE html>
<html>
<head>
    <!-- Include the timezone script component -->
    
    <title>New Contact Form Submission</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 20px auto;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header {
            background-color: #4a4a4a;
            color: #ffffff;
            padding: 20px;
            text-align: center;
        }
        .content {
            padding: 20px;
            background-color: #ffffff;
        }
        .footer {
            background-color: #f8f9fa;
            padding: 15px;
            text-align: center;
            font-size: 12px;
            color: #666;
        }
        .detail-box {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .highlight-box {
            background-color: #e3f2fd;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            border-left: 4px solid #2196F3;
        }
        .highlight-text {
            font-weight: bold;
            color: #1976D2;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>New Contact Form Submission</h1>
        </div>

        <div class="content">
            <div class="highlight-box">
                <p>
                    <strong>User wants to become a</strong>
                    <span class="highlight-text">
                        {{ $data['eUserType'] === 'artist' ? 'Tattoo Artist' : 'Customer' }}
                    </span>
                </p>
            </div>

            <div class="detail-box">
                <p><strong>Name:</strong> {{ $data['vFullName'] }}</p>
                <p><strong>Email:</strong> {{ $data['vEmail'] }}</p>
                <p><strong>Phone:</strong> {{ $data['vPhone'] }}</p>
            </div>
            {{-- <div class="detail-box">
                <p><strong>Email:</strong> {{ $data['vEmail'] }}</p>
            </div>
            <div class="detail-box">
                <p><strong>Phone:</strong> {{ $data['vPhone'] }}</p>
            </div> --}}
            <div class="detail-box">
                <p><strong>Message:</strong> {{ $data['tMessage'] }}</p>
            </div>
        </div>

        <div class="footer">
            <p>© {{ date('Y') }} TattooMe. All rights reserved.</p>
        </div>
    </div>
</body>
</html>