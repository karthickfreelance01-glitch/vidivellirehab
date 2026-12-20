@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $allocations = $d['allocations'] ?? [];
    $lines       = $d['lines'] ?? [];
    $medicine    = $d['medicine'] ?? null;
    $before      = $d['before'] ?? null;
    $billDateFmt = \Carbon\Carbon::parse($receipt->bill_date)->format('d-m-Y');
    $modeLabels  = ['NetBanking' => 'Net Banking'];
    $logoPath = public_path('assets/uploads/vidivelli/vidivelli-logo.png');
    $logoBase64 = file_exists($logoPath) ? base64_encode(file_get_contents($logoPath)) : '';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Patient Bill - {{ $patient->name ?? '' }}</title>
  <style>
    @page { margin: 28px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #000; }
    .bill-container { border: 1px solid #ddd; border-top: 6px solid #fcc008; border-radius: 8px; padding: 18px 22px; }
    .header-table { width: 100%; border-bottom: 2px solid #fcc008; margin-bottom: 14px; }
    .bill-title { text-align: center; font-weight: bold; font-size: 15px; margin: 6px 0 14px; text-transform: uppercase; letter-spacing: 1px; }
    .info-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    .info-table td { padding: 4px 6px; vertical-align: top; }
    .info-table .k { color: #555; width: 18%; }
    .info-table .v { font-weight: bold; width: 32%; }
    .section-title { font-weight: bold; font-size: 13px; color: #6b50a1; border-bottom: 2px solid #fcc008; display: inline-block; margin: 12px 0 6px; }
    .table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    .table th, .table td { border: 1px solid #999; padding: 5px 6px; text-align: left; }
    .table th { background-color: #eaf2ff; }
    .r { text-align: right !important; }
    .c { text-align: center !important; }
    .summary-table { width: 55%; margin-left: 45%; border-collapse: collapse; margin-top: 10px; }
    .summary-table th, .summary-table td { border: 1px solid #999; padding: 6px; }
    .summary-table th { text-align: left; background: #f7f7f7; }
    .paid { background-color: #e6f4ea; font-weight: bold; color: #155724; }
    .due  { background-color: #fdecea; font-weight: bold; color: #a71d2a; }
    .footer-text { text-align: center; font-size: 10px; color: #555; margin-top: 30px; border-top: 1px dashed #ccc; padding-top: 8px; }
    .sign { width: 100%; margin-top: 40px; }
    .sign td { width: 50%; font-size: 11px; }
    .stats { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 8px; }
    .stats td { width: 33.33%; border: 1px solid #ccc; border-radius: 6px; padding: 7px 9px; background: #f8f9fa; }
    .stats td.total { border-color: #dc3545; background: #fff; }
    .stats .lbl { font-size: 10px; color: #666; }
    .stats .val { font-size: 15px; font-weight: bold; margin-top: 2px; }
    .stats td.total .val { color: #dc3545; font-size: 16px; }
    .paybox { border: 1px solid #28a745; background: #e6f4ea; padding: 6px 9px; margin: 6px 0 4px; font-weight: bold; }
    .muted { color: #666; font-size: 10px; font-weight: normal; }
  </style>
</head>
<body>
<div class="bill-container">

  <table class="header-table">
    <tr>
      <td width="35%" style="text-align:left;">
        @if($logoBase64)
          <img src="data:image/png;base64,{{ $logoBase64 }}" style="width:100%;">
        @endif
      </td>
      <td width="65%" style="text-align:center;">
        <div style="font-weight:800; font-size:19px; color:#ed1e26; text-transform:uppercase;">Vidivelli Rehabilitation Centre</div>
        <div style="font-weight:600; color:#fcc008; font-size:14px;">&amp; DE ADDICTION FOR DRUGS</div>
        <div style="font-size:12px; line-height:1.5; font-weight:700;">
          SF-436, Saamanaickenpalayam Road, Vellamadai, Coimbatore, Tamil Nadu 641110<br>
          Ph : +91 96777 14911 <br> Email : vidivellirebacentre@gmail.com
        </div>
      </td>
    </tr>
  </table>

  <div class="bill-title">Patient Bill / Payment Receipt</div>

  <table class="info-table">
    <tr>
      <td class="k">Patient Name</td><td class="v">{{ strtoupper($patient->name ?? '') }}</td>
      <td class="k">Bill No</td><td class="v">{{ $receipt->receipt_no }}</td>
    </tr>
    <tr>
      <td class="k">IP No</td><td class="v">{{ $patient->ip_number ?? '-' }}</td>
      <td class="k">Bill Date</td><td class="v">{{ \Carbon\Carbon::parse($receipt->bill_date)->format('d-m-Y') }}</td>
    </tr>
    <tr>
      <td class="k">Admission Date</td><td class="v">{{ !empty($patient->date_of_admission) ? \Carbon\Carbon::parse($patient->date_of_admission)->format('d-m-Y') : '-' }}</td>
      <td class="k">Payment Mode</td><td class="v">{{ $modeLabels[$receipt->payment_mode] ?? ($receipt->payment_mode ?: '-') }}</td>
    </tr>
    <tr>
      <td class="k">Contact</td><td class="v">{{ $patient->contact_number ?? '-' }}</td>
      <td class="k">Account</td><td class="v">{{ $receipt->account_type ?: '-' }}</td>
    </tr>
  </table>

  {{-- ===== Previous Pending (as on the billing form) ===== --}}
  <div class="section-title">Previous Pending</div>
  @if($before)
    <table class="stats">
      <tr>
        <td>
          <div class="lbl">Pending charges</div>
          <div class="val">₹{{ $fmt($before['charges']) }}</div>
        </td>
        <td>
          @if(($before['stay_balance'] ?? 0) < 0)
            <div class="lbl">Monthly stay (advance paid)</div>
            <div class="val" style="color:#155724;">₹{{ $fmt($before['advance']) }} advance</div>
          @else
            <div class="lbl">Monthly stay balance</div>
            <div class="val">₹{{ $fmt($before['stay_balance']) }}</div>
          @endif
        </td>
        <td class="total">
          <div class="lbl">Total pending</div>
          <div class="val">₹{{ $fmt($before['total']) }}</div>
        </td>
      </tr>
    </table>

    <table class="table">
      <thead>
        <tr><th>Date</th><th>Bill</th><th>Charge</th><th class="r">Amount (₹)</th><th class="r">Received (₹)</th><th class="r">Pending (₹)</th></tr>
      </thead>
      <tbody>
        @foreach(($before['items'] ?? []) as $it)
          <tr>
            <td>{{ !empty($it['bill_date']) ? \Carbon\Carbon::parse($it['bill_date'])->format('d-m-Y') : '-' }}</td>
            <td>{{ $it['bill_id'] ?? '-' }}</td>
            <td>{{ $it['label'] }}</td>
            <td class="r">{{ $fmt($it['amount']) }}</td>
            <td class="r">{{ $fmt($it['received']) }}</td>
            <td class="r"><b>{{ $fmt($it['pending']) }}</b></td>
          </tr>
        @endforeach
        @if(($before['stay_balance'] ?? 0) > 0)
          <tr>
            <td colspan="2">Till {{ $billDateFmt }}</td>
            <td>Monthly Stay Charges</td>
            <td class="r">{{ $fmt($before['stay_billed']) }}</td>
            <td class="r">{{ $fmt($before['stay_paid']) }}</td>
            <td class="r"><b>{{ $fmt($before['stay_balance']) }}</b></td>
          </tr>
        @endif
        @if(empty($before['items']) && ($before['stay_balance'] ?? 0) <= 0)
          <tr><td colspan="6" class="c">No pending amount for this patient</td></tr>
        @endif
      </tbody>
    </table>
  @else
    <table class="table"><tr><th>Total pending</th><td class="r">₹{{ $fmt($receipt->previous_pending) }}</td></tr></table>
  @endif

  <div class="paybox">
    Pay against pending: ₹{{ $fmt($receipt->pending_paid) }}
    <span class="muted">&nbsp;(clears the oldest charges first, then the monthly stay balance; any extra is kept on the monthly stay as advance)</span>
  </div>

  @if(count($allocations))
    <div class="section-title" style="font-size:12px;">How the pending payment was applied</div>
    <table class="table">
      <thead>
        <tr><th>#</th><th>Charge</th><th>Bill</th><th>Bill Date</th><th class="r">Pending (₹)</th><th class="r">Paid (₹)</th></tr>
      </thead>
      <tbody>
        @foreach($allocations as $i => $a)
          <tr>
            <td class="c">{{ $i + 1 }}</td>
            <td>{{ $a['label'] }}</td>
            <td>{{ $a['bill_id'] ?: '-' }}</td>
            <td>{{ !empty($a['bill_date']) ? \Carbon\Carbon::parse($a['bill_date'])->format('d-m-Y') : '-' }}</td>
            <td class="r">{{ $fmt($a['due']) }}</td>
            <td class="r">{{ $fmt($a['paid']) }}</td>
          </tr>
        @endforeach
        <tr><th colspan="5" class="r">Total paid against pending</th><th class="r">{{ $fmt($receipt->pending_paid) }}</th></tr>
      </tbody>
    </table>
  @endif

  <div class="section-title">New Charges</div>
  @if(!count($lines))
    <table class="table"><tr><td class="c">No new charges</td></tr></table>
  @else
    <table class="table">
      <thead>
        <tr><th>#</th><th>Charge</th><th>Note</th><th class="r">Amount (₹)</th><th class="r">Received (₹)</th><th class="r">Pending (₹)</th></tr>
      </thead>
      <tbody>
        @foreach($lines as $i => $l)
          <tr>
            <td class="c">{{ $i + 1 }}</td>
            <td>{{ $l['label'] }}</td>
            <td>{{ $l['note'] ?: '-' }}</td>
            <td class="r">{{ $fmt($l['amount']) }}</td>
            <td class="r">{{ $fmt($l['received']) }}</td>
            <td class="r">{{ $fmt($l['amount'] - $l['received']) }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif

  <div class="section-title">Medicines{{ $medicine && !empty($medicine['bill_id']) ? ' (' . $medicine['bill_id'] . ')' : '' }}</div>
  @if(!$medicine || empty($medicine['items']))
    <table class="table"><tr><td class="c">No medicines</td></tr></table>
  @else
    <table class="table">
      <thead>
        <tr><th>#</th><th>Drug Name</th><th>Category</th><th class="c">Qty</th><th class="r">Price (₹)</th><th class="r">Total (₹)</th></tr>
      </thead>
      <tbody>
        @foreach($medicine['items'] as $i => $m)
          <tr>
            <td class="c">{{ $i + 1 }}</td>
            <td>{{ $m['name'] }}</td>
            <td>{{ $m['category'] ?: '-' }}</td>
            <td class="c">{{ $m['qty'] }}</td>
            <td class="r">{{ $fmt($m['price']) }}</td>
            <td class="r">{{ $fmt($m['total']) }}</td>
          </tr>
        @endforeach
        <tr><th colspan="5" class="r">Medicines total (rounded)</th><th class="r">{{ $fmt($medicine['final_amount']) }}</th></tr>
        <tr><th colspan="5" class="r">Received for medicines</th><th class="r">{{ $fmt($medicine['received']) }}</th></tr>
      </tbody>
    </table>
  @endif

  <table class="summary-table">
    <tr><th>Previous pending</th><td class="r">₹{{ $fmt($receipt->previous_pending) }}</td></tr>
    <tr><th>New charges + medicines</th><td class="r">₹{{ $fmt($receipt->new_charges) }}</td></tr>
    <tr><th>Total</th><td class="r"><b>₹{{ $fmt($receipt->previous_pending + $receipt->new_charges) }}</b></td></tr>
    <tr class="paid"><th>Paying now</th><td class="r">₹{{ $fmt($receipt->paid_now) }}</td></tr>
    <tr class="due"><th>Balance pending</th><td class="r">₹{{ $fmt($receipt->balance_after) }}</td></tr>
    @if($receipt->advance_after > 0)
      <tr class="paid"><th>Advance (monthly stay)</th><td class="r">₹{{ $fmt($receipt->advance_after) }}</td></tr>
    @endif
  </table>

  <table class="sign">
    <tr>
      <td>Patient / Guardian Signature</td>
      <td style="text-align:right;">Authorised Signature</td>
    </tr>
  </table>

  <div class="footer-text">
    This is a computer generated bill. Generated on {{ now()->format('d-m-Y h:i A') }}.
  </div>
</div>
</body>
</html>
