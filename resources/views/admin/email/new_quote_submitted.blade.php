<!-- resources/views/artists/emails/new_quote_submitted.blade.php -->
<!DOCTYPE html>
<html>
<head>
    <!-- Include the timezone script component -->
    
    <title>New Tattoo Quote Request: {{ $quote->design_name }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: #f9f9f9;
        }
        h2 {
            color: #28a745;
        }
        .details {
            background-color: #e7f5fe;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #bce8f1;
            margin: 15px 0;
        }
        .action-button {
            display: inline-block;
            padding: 10px 20px;
            margin: 15px 0;
            background-color: #007bff;
            color: white !important;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .footer {
            margin-top: 20px;
            font-size: 0.9em;
            color: #777;
        }
        .quote-details {
            margin: 15px 0;
        }
        .quote-details table {
            width: 100%;
            border-collapse: collapse;
        }
        .quote-details th, .quote-details td {
            padding: 8px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .quote-details th {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>New Tattoo Quote Request: {{ $quote->design_name }}</h2>

        <p>Hello {{ $artist->name }},</p>

        <p>A new tattoo quote request has been submitted by <strong>{{ $user->name }}</strong> for a <strong>{{ $quote->design_name }}</strong>.</p>

        <div class="details">
            <h3>Customer Details</h3>
            <p><strong>Customer Name:</strong> {{ $user->name }}</p>
            <p><strong>Customer Email:</strong> {{ $user->email }}</p>
            {{-- @if($user->phone)
                <p><strong>Customer Phone:</strong> {{ $user->phone }}</p>
            @endif --}}

            <h3>Quote Details</h3>
            <div class="quote-details">
                <table>
                    <tr>
                        <th>Design Name</th>
                        <td>{{ $quote->design_name }}</td>
                    </tr>
                    <tr>
                        <th>Size</th>
                        <td>{{ $quote->size ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Placement</th>
                        <td>{{ $quote->front_back_view ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Color Style</th>
                        <td>{{ $quote->color ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>When to Get Tattooed</th>
                        <td>{{ $quote->when_get_tattooed ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Budget</th>
                        <td>{{ $quote->budget ?? 'N/A' }}</td>
                    </tr>
                    @if($quote->description)
                    <tr>
                        <th>Description</th>
                        <td>{{ $quote->description }}</td>
                    </tr>
                    @endif
                </table>
            </div>

            @if($quote->reference_image)
            <div style="margin-top: 15px;">
                <p><strong>Reference Image:</strong></p>
                @if(Storage::disk('public')->exists($quote->reference_image))
                    <img src="{{ asset('storage/' . $quote->reference_image) }}" alt="Reference Image" style="max-width: 100%; height: auto; border: 1px solid #ddd; border-radius: 4px;">
                @else
                    <p>Image not available</p>
                @endif
            </div>
            @endif
        </div>

        <p>To view and respond to this quote request, please click the button below:</p>

        <p>
            <a href="{{ $viewQuoteUrl }}" class="action-button">View Quote Details</a>
        </p>

        <p>
            If you have any questions or need further assistance, please feel free to
            <a href="{{ route('public.artist.contact-us') }}" target="_blank" style="color:#28a745; text-decoration:underline;">
                contact us
            </a>.
        </p>

        <p>Thank you!</p>

        <!-- <div class="footer">
            <p>Best regards,<br>{{ config('app.name') }}</p>
        </div> -->
    </div>
</body>
</html>
