<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $payment->reference }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #1b2a4a;
            font-size: 12px;
            margin: 28px;
        }
        .header {
            width: 100%;
            border-bottom: 2px solid #1b2a4a;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .header td {
            vertical-align: top;
        }
        .school-name {
            font-size: 22px;
            font-weight: bold;
            margin: 0;
        }
        .motto, .address, .tax {
            margin: 4px 0 0;
        }
        .receipt-title {
            font-size: 26px;
            font-weight: bold;
            text-align: right;
            margin: 0;
        }
        .logo {
            width: 78px;
            height: auto;
        }
        .meta {
            width: 100%;
            margin-bottom: 18px;
        }
        .meta td {
            padding: 3px 0;
        }
        .meta .label {
            width: 140px;
            font-weight: bold;
        }
        table.lines {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        table.lines th, table.lines td {
            border: 1px solid #1b2a4a;
            padding: 8px;
        }
        table.lines th {
            background: #1b2a4a;
            color: #ffffff;
            text-align: left;
        }
        table.lines td.amount, table.lines th.amount {
            text-align: right;
            width: 140px;
        }
        .total {
            width: 100%;
            margin-top: 12px;
        }
        .total td {
            padding: 6px 0;
            font-weight: bold;
            font-size: 14px;
        }
        .thanks {
            margin-top: 28px;
            text-align: center;
        }
        .footer {
            margin-top: 36px;
            text-align: center;
            font-size: 11px;
            border-top: 1px solid #1b2a4a;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td style="width: 90px;">
                @if (is_file($logoPath))
                    <img src="{{ $logoPath }}" alt="Talem Junior School" class="logo">
                @endif
            </td>
            <td>
                <p class="school-name">Talem Junior School</p>
                <p class="motto">Building talents through education</p>
                <p class="address">B1 Dragon City, Main Road, Oshikango, Ohangwena</p>
                <p class="tax">Tax Registration: 14652194</p>
            </td>
            <td style="width: 140px;">
                <p class="receipt-title">Receipt</p>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td class="label">Receipt Ref:</td>
            <td>{{ $payment->reference }}</td>
        </tr>
        <tr>
            <td class="label">Date &amp; Time:</td>
            <td>{{ $recordedAt }}</td>
        </tr>
        <tr>
            <td class="label">Learner’s Name:</td>
            <td>{{ $payment->learner?->full_name }}</td>
        </tr>
    </table>

    <table class="lines">
        <thead>
            <tr>
                <th>Fee Payment</th>
                <th class="amount">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($payment->allocations as $allocation)
                <tr>
                    <td>{{ $allocation->invoice?->description }}</td>
                    <td class="amount">{{ $receiptAmount((string) $allocation->amount) }}</td>
                </tr>
            @empty
                <tr>
                    <td>Payment</td>
                    <td class="amount">{{ $receiptAmount((string) $payment->amount) }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="total">
        <tr>
            <td>Total Amount Paid</td>
            <td style="text-align: right;">{{ $receiptAmount((string) $payment->amount) }}</td>
        </tr>
    </table>

    <p class="thanks">Thank you for your support. Please call again.</p>

    <div class="footer">
        P. O. Box 2418, Oshikango, Namibia | Cell: +264 81 398 0494 | Email: info@talemorg.co.za<br>
        School Reg. No: 008/MGOH/0.110SHIKA/TPDC/13/13 | NGO: WO448
    </div>
</body>
</html>
