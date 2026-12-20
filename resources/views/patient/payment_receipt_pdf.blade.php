@php
    $logoPath = public_path('assets/uploads/vidivelli/vidivelli-logo.png');
    $logoBase64 = file_exists($logoPath) ? base64_encode(file_get_contents($logoPath)) : '';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Receipt - {{ $name }}</title>
    <style>
        @page { size: A5 portrait; margin: 22px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #000; }
        .box { padding: 14px 16px; border: 1px solid #ccc; border-radius: 8px; }
        .head { text-align: center; }
        .head h2 { margin: 4px 0; color: #026b07; font-size: 15px; }
        .head p { margin: 0; font-size: 9.5px; line-height: 1.4; }
        .blue { border: 0; border-top: 1px solid #007bff; margin: 10px 0; }
        h4 { text-align: center; text-decoration: underline; font-size: 13px; margin: 4px 0 8px; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        td { padding: 4px 2px; vertical-align: top; }
        .amount { font-weight: bold; font-size: 13px; color: #28a745; }
        td strong { white-space: nowrap; }
    </style>
</head>
<body>
<div class="box">
    <div class="head">
        @if($logoBase64)
            <img src="data:image/png;base64,{{ $logoBase64 }}" alt="Logo" style="height:55px;">
        @endif
        <h2>De-Addiction &amp; Rehabilitation center</h2>
        <p>SF-436, Saamanaickenpalayam Road, Vellamadai, Coimbatore, Tamil Nadu 641110<br>
           Ph : +91 96777 14911 &nbsp;|&nbsp; Email : vidivellirebacentre@gmail.com</p>
    </div>
    <hr class="blue">
    <h4>Payment Receipt</h4>
    <table>
        <tr>
            <td width="22%"><strong>Receipt No:</strong></td>
            <td width="28%"><strong>{{ $payment['receipt_no'] ?? '-' }}</strong></td>
            <td width="22%"><strong>Payment Date:</strong></td>
            <td width="28%">{{ !empty($payment['date']) ? \Carbon\Carbon::parse($payment['date'])->format('d-m-Y') : '-' }}</td>
        </tr>
        <tr>
            <td><strong>Patient Name:</strong></td>
            <td>{{ $name }}</td>
            <td><strong>IP Number:</strong></td>
            <td>{{ $ip }}</td>
        </tr>
        <tr>
            <td><strong>Amount Paid (₹):</strong></td>
            <td class="amount">₹{{ number_format((float) ($payment['amount'] ?? 0), 2) }}</td>
            <td><strong>Payment Mode:</strong></td>
            <td>{{ $payment['mode'] ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>Remarks:</strong></td>
            <td colspan="3">{{ $payment['remarks'] ?? '' }}</td>
        </tr>
    </table>
</div>
</body>
</html>
