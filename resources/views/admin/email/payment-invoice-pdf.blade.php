@php
    $fullAddress = trim($data['artist']->address ?? '');

    $partsToAppend = [];

    if (!empty($data['artist']->city) &&
        stripos($fullAddress, $data['artist']->city) === false) {
        $partsToAppend[] = $data['artist']->city;
    }

    if (!empty($data['artist']->state) &&
        stripos($fullAddress, $data['artist']->state) === false) {
        $partsToAppend[] = $data['artist']->state;
    }

    if (!empty($data['artist']->country) &&
        stripos($fullAddress, $data['artist']->country) === false) {
        $partsToAppend[] = $data['artist']->country;
    }

    if (!empty($data['artist']->zipcode) &&
        stripos($fullAddress, $data['artist']->zipcode) === false) {
        $partsToAppend[] = $data['artist']->zipcode;
    }

    if (!empty($partsToAppend)) {
        $fullAddress .= (!empty($fullAddress) ? ', ' : '') . implode(', ', $partsToAppend);
    }

    // Fallback if address is empty
    if (empty($fullAddress)) {
        $fullAddress = collect([
            $data['artist']->address2,
            $data['artist']->city,
            $data['artist']->state,
            $data['artist']->country,
            $data['artist']->zipcode
        ])->filter()->implode(', ');
    }
@endphp

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice</title>
    <style>
        @page {
            margin: 15mm 15mm 15mm 15mm;
            size: A4;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            background-color: #fff;
            font-size: 13px;
            color: #222;
            margin: 0;
            padding: 0;
        }

        .invoice-container {
            width: 100%;
            max-width: 100%;
            padding: 0;
            box-sizing: border-box;
        }

        .invoice-header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #333;
        }
        .invoice-header h2 {
            margin: 0 0 5px 0;
            font-size: 28px;
            color: #222;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .invoice-header p {
            margin: 0;
            font-size: 14px;
            color: #666;
        }

        .info-section {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            margin-bottom: 20px;
            gap: 15px;
        }
        .info-list {
            list-style: none;
            padding: 0;
            margin: 0;
            line-height: 1.6;
        }
        .info-list li {
            margin-bottom: 4px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0;
            font-size: 13px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px 12px;
            text-align: left;
            word-wrap: break-word;
            vertical-align: top;
        }
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #222;
        }

        .section-title {
            margin: 25px 0 10px;
            font-size: 16px;
            font-weight: bold;
            border-bottom: 2px solid #ccc;
            padding-bottom: 6px;
            color: #222;
        }

        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            font-size: 13px;
        }
        .signature-line {
            border-top: 1px solid #333;
            margin-top: 45px;
            padding-top: 5px;
            width: 180px;
            text-align: center;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }

        strong.amount {
            font-size: 16px;
            color: #d9534f;
            font-weight: 700;
        }

        strong.amount-green {
            font-size: 16px;
            color: #008d21;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <div class="invoice-header">
            <h2>Receipt</h2>
            <p>Thank you for choosing our tattoo services</p>
        </div>

        <div class="info-section">
            <ul class="info-list">
                <li><strong>Customer Name:</strong> {{ $data['customer']->name ?? 'N/A' }}</li>
                <li><strong>Invoice ID:</strong> #{{ $data['payment']->id ?? 'N/A' }}</li>
                <li><strong>Appointment Id / Walk-In:</strong> {{ !empty($data['appointment']->appointment_identifier) ? '#' . $data['appointment']->appointment_identifier : 'Walk-In'}}</li>
            </ul>
            <ul class="info-list">
                <li><strong>Artist Name:</strong> {{ $data['artist']->name ?? 'N/A' }}</li>
                <li><strong>Address:</strong>
                    {{ $fullAddress }}
                </li>
            </ul>
        </div>

        <h4 class="section-title">Payment Details</h4>
        <table>
            <tr><th>Design</th><td>{{ $data['payment']->design ?? 'N/A' }}</td></tr>
            <tr><th>Placement</th><td>{{ $data['placement'] ? $data['placement']->title : 'N/A' }}</td></tr>
            <tr><th>Price</th><td>${{ number_format($data['payment']->price, 2) }}</td></tr>
            <tr><th>Paid</th><td>${{ number_format($data['payment']->deposit_total, 2) }}</td></tr>
            <tr><th>Tips</th><td>${{ number_format($data['payment']->tips, 2) }}</td></tr>
            <tr><th>Total Due</th><td><strong class="amount">${{ number_format($data['payment']->total_due, 2) }}</strong></td></tr>
            <tr><th>Date</th><td>{{ \Carbon\Carbon::parse($data['payment']->date)->format('m-d-Y') }}</td></tr>
        </table>

        <h4 class="section-title">Payment History</h4>
        <table>
            <thead>
                <tr>
                    <th style="width: 10%;">#</th>
                    <th style="width: 30%;">Date</th>
                    <th style="width: 30%;">Method</th>
                    <th style="width: 30%;">Amount</th>
                </tr>
            </thead>
            <tbody>
                @php $logs = json_decode($data['payment']->deposit_log, true); @endphp
                @if ($logs && count($logs) > 0)
                    @foreach ($logs as $index => $log)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ \Carbon\Carbon::parse($log['date'])->format('m-d-Y') }}</td>
                            <td>{{ ucwords($log['method']) }}</td>
                            <td>${{ number_format($log['amount'], 2) }}</td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="4" class="text-center">No installments yet.</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <div class="signature-section">
            <div>
                <p><strong>Date:</strong> {{ \Carbon\Carbon::parse($data['payment']->date)->format('m-d-Y') }}</p>
                <div class="signature-line">Signature</div>
            </div>
          <div class="text-right">
            <p><strong>Total:</strong> <strong class="amount-green">${{ number_format($data['payment']->deposit_total, 2) }}</strong></p>
        </div>
        </div>
    </div>
</body>
</html>