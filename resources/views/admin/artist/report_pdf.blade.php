<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Artist Report</title>
    <style>
        body {
     font-family: Arial, sans-serif;
     margin: 10px;
     padding: 5px;
     }
     h2 {
     text-align: center;
     margin-bottom: 10px;
     font-size: 16px;
     }
     table {
     width: 100%;
     border-collapse: collapse;
     table-layout: fixed;
     }
     th, td {
     border: 1px solid #ddd;
     padding: 4px 6px;
     text-align: left;
     font-size: 9px;
     word-wrap: break-word;
     }
     th {
     background-color: #f2f2f2;
     font-weight: bold;
     }
     .footer {
     margin-top: 20px;
     text-align: center;
     font-size: 10px;
     color: #666;
     }
     /* ✅ Column Widths */
     .col-name { width: 12%; }
     .col-email { width: 15%; }
     .col-phone { width: 10%; }
     .col-date { width: 10%; }
     .col-rep { width: 12%; }
     .col-tier { width: 8%; }
     .col-city { width: 10%; }
     .col-state { width: 8%; }
     .col-cc { width: 8%; }

     .text-center {
        text-align: center !important;
    }
    </style>
</head>
<body>
    <h2>TattooMe - Artist Report</h2>
    <hr>

    <table>
        <thead>
            <tr>
                <th>Artist Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Sign Up Date</th>
                <th>Sales Rep</th>
                <th>Tier Level</th>
                <th>City</th>
                <th>State</th>
                <th>CC Charge</th>
            </tr>
        </thead>
        <tbody>
            @forelse($artists as $artist)
            <tr>
                <td>{{ $artist->name }}</td>
                <td>{{ $artist->email }}</td>
                <td>
                    @php
                         $phone = $artist->phone;
                         $formattedPhone = !empty($phone) ? sprintf("(%s) %s-%s", substr($phone, 0, 3), substr($phone, 3, 3), substr($phone, 6, 4)) : 'N/A';
                    @endphp
                    {{ $formattedPhone }}
               </td>
                <td>{{ $artist->created_at ? $artist->created_at->format('m/d/Y') : 'N/A' }}</td>
                <td>{{ $artist->createdBy ? ($artist->createdBy->name ?? $artist->createdBy->email) : 'Admin' }}</td>
                <td>
                    @php
                         $tier = '0';
                         if ($artist->subscription && $artist->subscription->is_plan_active == 1) {
                              $tier = $artist->subscription->plan_name ?? $artist->subscription->subscription_plan;
                         }
                    @endphp
                    {{ $tier }}
                </td>
                <td>{{ $artist->city ?? 'N/A' }}</td>
                <td>{{ $artist->state ?? 'N/A' }}</td>
                <td>
                {{ number_format($artist->artistData->cc_fees_percentage ?? 0, 2) }}
               </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="text-center">No artists found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
     <p style="font-size: 9px; color: #888;">
          This report is confidential and intended solely for the use of TattooMe Admin Panel.
     </p>
     <p style="font-size: 8px; color: #aaa; margin-top: 3px;">
          Generated on: {{ now('America/Los_Angeles')->format('m/d/Y h:i A') }}
     </p>
     <p style="font-size: 8px; color: #aaa; margin-top: 3px;">
          &copy; {{ date('Y') }} TattooMe. All rights reserved.
     </p>
     </div>
</body>
</html>