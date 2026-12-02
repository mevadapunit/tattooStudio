<!DOCTYPE html>
<html>
<head>
    <!-- Include the timezone script component -->
    
    <title>Thank You for Contacting Us!</title>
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
        .highlight {
            font-weight: bold;
            color: #4caf50;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Thank You, {{ $name }}!</h1>
        </div>

        <div class="content">
            <p>We have received your message and will get back to you as soon as possible.</p>
            <p>If you have any further questions, feel free to reach out.</p>
            <p>Best regards,<br><strong>The TattooMe Team</strong></p>
        </div>

        <div class="footer">
            <p>© {{ date('Y') }} TattooMe. All rights reserved.</p>
        </div>
    </div>
</body>
</html>