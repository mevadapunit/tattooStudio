<!DOCTYPE html>
<html lang="en">
<head>
    <title>Artist License Agreement Signed</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 20px;
        }
        h2 {
            color: #0080e0;
            border-bottom: 2px solid #0080e0;
            padding-bottom: 5px;
            margin-bottom: 15px;
        }
        p {
            margin: 10px 0;
        }
        strong {
            color: #555;
        }
        .section {
            margin-bottom: 20px;
        }
        .badge {
            display: inline-block;
            padding: 3px 10px;
            background: #28a745;
            color: #fff;
            border-radius: 4px;
            font-size: 12px;
        }
        .attachment-info {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            margin: 20px 0;
            text-align: center;
        }
        .attachment-info .icon {
            font-size: 30px;
            display: block;
            margin-bottom: 5px;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #0080e0;
            color: #fff;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
        }
        .btn:hover {
            background: #0056b3;
        }
        .footer {
            margin-top: 20px;
            font-size: 12px;
            color: #999;
            border-top: 1px solid #eee;
            padding-top: 15px;
        }
    </style>
</head>
<body>
    <div class="section">
        <h2>Artist License Agreement Signed</h2>
    </div>

     <div class="section">
      @if(strtolower($type) === 'artist')
          <p>Hi,</p>
          <p>You have successfully signed the Artist License Agreement.</p>
     @else
          <p>Hi {{ ucfirst($type) }},</p>
          <p><strong>{{ $artist_name }}</strong> has signed the Artist License Agreement.</p>
     @endif

     <p><strong>Agreement Details:</strong></p>
     <ul>
        <li><strong>Artist:</strong> {{ $artist_name }}</li>

        @php
            $originalArtist = \App\Models\User::find($agreement->artist_id);
            $nameChanged = ($originalArtist && $originalArtist->name != $agreement->artist_name);
            $emailChanged = ($originalArtist && $originalArtist->email != $agreement->artist_email);
        @endphp

        @if($nameChanged)
            <li><strong>Artist :</strong> {{ $agreement->artist_name }}</li>
            <li><strong>Registered Artist :</strong> {{ $originalArtist->name ?? 'N/A' }}</li>
        @endif

        <li><strong>Email:</strong> {{ $agreement->artist_email ?? 'N/A' }}</li>

        @if($emailChanged)
            <li><strong>Registered Email:</strong> {{ $originalArtist->email ?? 'N/A' }}</li>
        @endif

        <li><strong>Signed Date:</strong> {{ $agreement->signed_at ? \Carbon\Carbon::parse($agreement->signed_at)->timezone('America/Los_Angeles')->format('F d, Y h:i A') : now('America/Los_Angeles')->format('F d, Y h:i A') }}</li>
    </ul>

     <p>This is a legally binding document. Please retain a copy for your records.</p>

     <p>Thanks,<br>The TattooMe Team</p>
     <p><a href="http://www.tattoome.net/" target="_blank"><strong>www.TattooMe.Net</strong></a></p>
     </div>
    <div class="footer">
        <p>This is an automated email from TattooMe. Please do not reply to this email.</p>
        <p>&copy; {{ date('Y') }} TattooMe. All rights reserved.</p>
    </div>
</body>
</html>