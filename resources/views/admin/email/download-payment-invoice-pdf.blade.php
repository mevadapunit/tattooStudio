@php
    $fullAddress = trim($artist->address ?? '');

    $partsToAppend = [];

    if (!empty($artist->city) &&
        stripos($fullAddress, $artist->city) === false) {
        $partsToAppend[] = $artist->city;
    }

    if (!empty($artist->state) &&
        stripos($fullAddress, $artist->state) === false) {
        $partsToAppend[] = $artist->state;
    }

    if (!empty($artist->country) &&
        stripos($fullAddress, $artist->country) === false) {
        $partsToAppend[] = $artist->country;
    }

    if (!empty($artist->zipcode) &&
        stripos($fullAddress, $artist->zipcode) === false) {
        $partsToAppend[] = $artist->zipcode;
    }

    if (!empty($partsToAppend)) {
        $fullAddress .= (!empty($fullAddress) ? ', ' : '') . implode(', ', $partsToAppend);
    }

    // Fallback if address is empty
    if (empty($fullAddress)) {
        $fullAddress = collect([
            $artist->address2 ?? '',
            $artist->city ?? '',
            $artist->state ?? '',
            $artist->country ?? '',
            $artist->zipcode ?? ''
        ])->filter()->implode(', ');
    }
@endphp

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Customer | Invoice</title>
    <style>
        /* ✅ PROPER A4 PAGE SETTINGS (Margins and Padding adjustment) */
        @page {
            margin: 20mm 20mm 20mm 20mm; /* Top, Right, Bottom, Left */
            size: A4;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            background-color: #fff;
            font-size: 13px; /* Slightly reduced for better fit in A4 */
            color: #333;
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
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eee;
        }
        .invoice-header h2 {
            margin: 0 0 5px 0;
            font-size: 26px;
            color: #222;
            letter-spacing: 1px;
        }
        .invoice-header p {
            margin: 0;
            font-size: 14px;
            color: #666;
        }

        /* ✅ Flex info boxes with proper alignment */
        .info-section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 25px;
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

        /* ✅ Tables ko A4 ke andar properly fit karna */
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0;
            font-size: 13px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px 10px; /* ✅ Sufficient inner padding */
            text-align: left;
            word-wrap: break-word;
            vertical-align: top;
        }
        th {
            background: #f4f4f4;
            font-weight: 600;
            color: #444;
        }

        .section-title {
            margin: 25px 0 10px;
            font-size: 16px;
            font-weight: bold;
            border-bottom: 2px solid #ccc;
            padding-bottom: 5px;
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
            width: 220px;
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }

        .no-wrap {
            white-space: nowrap;
        }

        strong.amount {
            font-size: 15px;
            color: #d9534f;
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
                <li><strong>Customer Name:</strong> {{ $customer->name ?? 'N/A' }}</li>
                <li><strong>Invoice ID:</strong> #{{ $payment->id ?? 'N/A' }}</li>
                <li><strong>Appointment Id / Walk-In:</strong> {{ !empty($appointment->appointment_identifier) ? '#' . $appointment->appointment_identifier : 'Walk-In' }}</li>
            </ul>
            <ul class="info-list">
                <li><strong>Artist Name:</strong> {{ $artist->name ?? 'N/A' }}</li>
                <li><strong>Address:</strong>
                    {{ $fullAddress }}
                </li>
            </ul>
        </div>

        <h4 class="section-title">Payment Details</h4>
        <table>
            <tr>
                <th style="width: 30%;">Design</th>
                <td style="width: 70%;">{{ $payment->design ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Placement</th>
                <td>{{ $placement->title ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Price</th>
                <td>${{ number_format($payment->price, 2) }}</td>
            </tr>
            <tr>
                <th>Paid</th>
                <td>${{ number_format($payment->deposit_total, 2) }}</td>
            </tr>
            <tr>
                <th>Tips</th>
                <td>${{ number_format($payment->tips, 2) }}</td>
            </tr>
            <tr>
                <th>Total Due</th>
                <td><strong class="amount">${{ number_format($payment->total_due, 2) }}</strong></td>
            </tr>
            <tr>
                <th>Date</th>
                <td>{{ \Carbon\Carbon::parse($payment->date)->format('m-d-Y') }}</td>
            </tr>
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
                @php $logs = json_decode($payment->deposit_log, true); @endphp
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
                <p><strong>Date:</strong> {{ \Carbon\Carbon::parse($payment->date)->format('m-d-Y') }}</p>
                <div class="signature-line">Signature</div>
            </div>
            <div class="text-right">
                <p><strong>Total Paid:</strong> <strong class="amount-green">${{ number_format($payment->deposit_total, 2) }}</strong></p>
            </div>
        </div>
    </div>
</body>
</html>