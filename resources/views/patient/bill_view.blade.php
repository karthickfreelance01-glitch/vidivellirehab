<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Hospital Bill - {{ $bill->patient_name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Compact bill: fits one A5 sheet (half of A4) */
        body { font-family: 'DejaVu Sans', sans-serif; background: #fff; color: #000; font-size: 10.5px; line-height: 1.3; }
        .bill-container { max-width: 148mm; margin: 10px auto; border: 1px solid #ccc; padding: 10px 12px; border-radius: 8px; }
        .bill-header { display: flex; align-items: center; gap: 10px; border-bottom: 2px solid #198754; padding-bottom: 4px; margin-bottom: 5px; }
        .bill-header img { height: 38px; width: auto; }
        .bill-header .hdr-text { flex: 1; text-align: right; }
        .bill-header h4 { margin: 0; color: #0857a6; font-weight: bold; font-size: 12px; }
        .bill-header p { margin: 0; font-size: 8.5px; line-height: 1.25; }
        .bill-title { text-align: center; font-weight: bold; font-size: 11px; letter-spacing: 1px; text-transform: uppercase; margin: 0 0 4px; }
        .info { width: 100%; margin-bottom: 4px; font-size: 10.5px; }
        .info td { padding: 1px 0; }
        .info td.r { text-align: right; }
        .bill-container .table { margin-bottom: 4px; font-size: 10px; }
        .bill-container .table > :not(caption) > * > * { padding: 2px 5px; }
        .table th, .table td { vertical-align: middle; }
        .amount-summary td { font-weight: bold; }
        .kv3 td { width: 33.33%; }
        .kv3 td b { float: right; }
        .kv2 td { white-space: nowrap; }
        .bill-container h6 { font-size: 11px; margin: 5px 0 2px !important; }
        .footer-note { margin-top: 6px; text-align: center; font-size: 10px; color: #666; }
        .footer-note p { margin: 0 0 6px; }
        .footer-note .btn { font-size: 12px; padding: 4px 12px; }
        @media print {
            @page { size: A5 portrait; margin: 6mm; }
            .no-print { display: none !important; }
            body { background: white; }
            .bill-container { max-width: none; margin: 0; border: none; padding: 0; border-radius: 0; }
            .bill-container .table { page-break-inside: avoid; }
            .table-success, .table-light, .table-danger { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
<div class="bill-container">
    <div class="bill-header">
        <img src="{{ asset('assets/uploads/vidivelli/vidivelli-logo.png') }}" alt="Vidivelli">
        <div class="hdr-text">
            <h4>De-Addiction & Rehabilitation center</h4>
            <p>SF-436, Saamanaickenpalayam Road, Vellamadai, Coimbatore, Tamil Nadu 641110<br>
               Ph : +91 96777 14911 &nbsp;|&nbsp; Email : vidivellirebacentre@gmail.com</p>
        </div>
    </div>
    <div class="bill-title">Patient Bill</div>

    <table class="info">
        <tr>
            <td><strong>Patient Name:</strong> {{ $bill->patient_name }}</td>
            <td class="r"><strong>Bill Date:</strong> {{ \Carbon\Carbon::parse($bill->bill_date)->format('d-m-Y') }}</td>
        </tr>
        <tr>
            <td><strong>IP Number:</strong> {{ $bill->ip_number }}</td>
            <td class="r"><strong>Bill No:</strong> {{ $bill->bill_id }}</td>
        </tr>
    </table>

    @if(count($billingRecords))
    <table class="table table-bordered">
        <thead class="table-success">
            <tr>
                <th>#</th>
                <th>Category</th>
                <th>Amount (₹)</th>
                <th>Received (₹)</th>
                <th>Pending (₹)</th>
                <th>Payment Mode</th>
            </tr>
        </thead>
        <tbody>
            @foreach($billingRecords as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $item->category)) }}</td>
                    <td>₹{{ number_format($item->amount, 2) }}</td>
                    <td>₹{{ number_format($item->received_amount, 2) }}</td>
                    <td>₹{{ number_format($item->amount - $item->received_amount, 2) }}</td>
                    <td>{{ $item->payment_mode ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="table table-bordered kv3">
        <tr>
            <td>Total <b>₹{{ number_format($bill->total_amount, 2) }}</b></td>
            <td>Received <b class="text-success">₹{{ number_format($bill->total_received, 2) }}</b></td>
            <td>Pending <b class="text-danger">₹{{ number_format($bill->total_pending, 2) }}</b></td>
        </tr>
    </table>
    @endif

    @if(isset($medicineItems) && count($medicineItems))
        <h6 class="fw-bold">💊 Medicines</h6>
        <table class="table table-bordered table-sm">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Drug Name</th>
                    <th>Category</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Price (₹)</th>
                    <th class="text-end">Total (₹)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($medicineItems as $i => $m)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $m->drug_name ?? '-' }}</td>
                        <td>{{ $m->category ?? '-' }}</td>
                        <td class="text-center">{{ (int) $m->drug_count }}</td>
                        <td class="text-end">₹{{ number_format($m->price, 2) }}</td>
                        <td class="text-end">₹{{ number_format($m->line_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if(!empty($receipt))
        @php
            $rLines    = $receiptData['lines'] ?? [];
            $rMedicine = $receiptData['medicine'] ?? null;
            $rAlloc    = $receiptData['allocations'] ?? [];
            $chargesReceived  = array_sum(array_column($rLines, 'received'));
            $medicineReceived = (float) ($rMedicine['received'] ?? 0);
            $medicineAmount   = (float) ($rMedicine['final_amount'] ?? 0);
        @endphp
        <h6 class="fw-bold">🧾 This Billing ({{ $receipt->receipt_no }} · {{ \Carbon\Carbon::parse($receipt->bill_date)->format('d-m-Y') }} · {{ $receipt->payment_mode }})</h6>

        @if(count($rAlloc))
            <table class="table table-bordered table-sm">
                <thead class="table-light">
                    <tr><th>Paid against previous pending</th><th>Bill</th><th class="text-end">Pending (₹)</th><th class="text-end">Paid now (₹)</th></tr>
                </thead>
                <tbody>
                    @foreach($rAlloc as $a)
                        <tr>
                            <td>{{ $a['label'] }}</td>
                            <td>{{ $a['bill_id'] ?: '-' }}</td>
                            <td class="text-end">₹{{ number_format($a['due'], 2) }}</td>
                            <td class="text-end">₹{{ number_format($a['paid'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @php
            $kv = [];
            if ($receipt->pending_paid > 0) $kv[] = ['Paid against pending', number_format($receipt->pending_paid, 2), ''];
            if (count($rLines))             $kv[] = ['Received for new charges', number_format($chargesReceived, 2), ''];
            if ($rMedicine) {
                $kv[] = ['Medicines amount', number_format($medicineAmount, 2), ''];
                $kv[] = ['Received for medicines', number_format($medicineReceived, 2), ''];
                $kv[] = ['Medicine pending', number_format(max($medicineAmount - $medicineReceived, 0), 2), 'text-danger'];
            }
            if ($receipt->advance_after > 0) $kv[] = ['Advance (monthly stay)', number_format($receipt->advance_after, 2), 'text-success'];
            $kvRows = array_chunk($kv, 2);
        @endphp
        <table class="table table-bordered kv2">
            @foreach($kvRows as $pair)
                <tr>
                    @foreach($pair as $c)
                        <td>{{ $c[0] }}</td><td class="text-end {{ $c[2] }}"><b>₹{{ $c[1] }}</b></td>
                    @endforeach
                    @if(count($pair) == 1)<td></td><td></td>@endif
                </tr>
            @endforeach
            <tr class="table-success">
                <td><b>Paid Now</b></td><td class="text-end text-success"><b>₹{{ number_format($receipt->paid_now, 2) }}</b></td>
                <td><b>Balance after</b></td><td class="text-end text-danger"><b>₹{{ number_format($receipt->balance_after, 2) }}</b></td>
            </tr>
        </table>
    @endif

    @if(empty($receipt) && isset($billPayments) && count($billPayments))
        <h6 class="fw-bold">💵 Payments</h6>
        <table class="table table-bordered table-sm">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Charge</th>
                    <th>Mode</th>
                    <th class="text-end">Paid (₹)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($billPayments as $p)
                    <tr>
                        <td>{{ !empty($p['date']) ? \Carbon\Carbon::parse($p['date'])->format('d-m-Y') : '-' }}</td>
                        <td>{{ $p['label'] }}</td>
                        <td>{{ $p['mode'] ?: '-' }}</td>
                        <td class="text-end">₹{{ number_format($p['amount'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if(!empty($patientDues))
        <h6 class="fw-bold">⏳ Pending Amount Balance <span class="fw-normal text-muted" style="font-size:9.5px;">(as on {{ now()->timezone('Asia/Kolkata')->format('d-m-Y') }})</span></h6>
        <table class="table table-bordered kv3">
            <tr>
                <td>Pending charges <b>₹{{ number_format($patientDues['charges'], 2) }}</b></td>
                @if($patientDues['stay_balance'] < 0)
                    <td>Monthly stay advance <b class="text-success">₹{{ number_format($patientDues['advance'], 2) }}</b></td>
                @else
                    <td>Monthly stay <b>₹{{ number_format($patientDues['stay_balance'], 2) }}</b></td>
                @endif
                <td class="table-danger">Total pending <b class="text-danger">₹{{ number_format($patientDues['total'], 2) }}</b></td>
            </tr>
        </table>
    @endif

    <div class="footer-note">
        <button class="btn btn-success no-print" onclick="window.print()">🖨 Print Bill</button>
        @if(!empty($receipt))
            <a href="{{ route('patient.billing.receipt.pdf', $receipt->id) }}" class="btn btn-primary no-print">⬇ Download PDF</a>
        @endif
        <a href="{{ url('patient/billing/reports') }}" class="btn btn-secondary no-print">⬅ Back</a>
    </div>
</div>
</body>
</html>
