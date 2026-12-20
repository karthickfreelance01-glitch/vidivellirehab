<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $schema['title'] }} - {{ $record->ip_number }} {{ $record->patient_name }}</title>
    @include('intake_forms.partials.display-css')
    <style>
        @page { margin: 14mm 12mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; margin: 0; }
        .if-letterhead { width: 100%; border-collapse: collapse; border-bottom: 2px solid #5b2a86; margin-bottom: 8px; }
        .if-letterhead td { vertical-align: middle; padding: 0 0 6px; }
        .if-brand { font-size: 20px; font-weight: bold; color: #5b2a86; }
        .if-sub { font-size: 12px; color: #555; }
        .if-title { text-align: center; font-size: 15px; font-weight: bold; margin: 6px 0 8px; text-decoration: underline; }
        .if-sign { width: 100%; margin-top: 40px; border-collapse: collapse; }
        .if-sign td { width: 50%; font-size: 12px; padding-top: 4px; }
        .if-sign .line { border-top: 1px solid #333; display: inline-block; width: 180px; padding-top: 3px; }
        .if-section, .if-table { page-break-inside: auto; }
        .if-table tr { page-break-inside: avoid; }
        .no-print { text-align: right; padding: 10px; background: #f4f0f8; }
        .no-print button, .no-print a { font-size: 14px; padding: 6px 14px; margin-left: 6px; cursor: pointer; border: 0; border-radius: 4px; text-decoration: none; }
        .btn-p { background: #5b2a86; color: #fff; }
        .btn-g { background: #198754; color: #fff; }
        .page { padding: 0 {{ $pdf ? '0' : '24px' }}; }
        @media print { .no-print { display: none; } .page { padding: 0; } }
    </style>
</head>
<body>
@unless($pdf)
    <div class="no-print">
        <button class="btn-p" onclick="window.print()">Print</button>
        <a class="btn-g" href="{{ route('intake.pdf', [$type, $record->id]) }}">Download PDF</a>
    </div>
@endunless

<div class="page if-wrap">
    @php
        $logoPath = public_path('assets/uploads/vidivelli/favicon-256.png');
        $logo = $pdf
            ? (file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null)
            : asset('assets/uploads/vidivelli/favicon-256.png');
    @endphp
    <table class="if-letterhead">
        <tr>
            @if($logo)<td style="width:70px"><img src="{{ $logo }}" alt="Logo" style="height:60px"></td>@endif
            <td>
                <div class="if-brand">Vidivelli</div>
                <div class="if-sub">Rehabilitation Centre, Vellamadai</div>
            </td>
        </tr>
    </table>

    <div class="if-title">{{ strtoupper($schema['title']) }}</div>

    @include('intake_forms.partials.display')

    <table class="if-sign">
        <tr>
            <td><span class="line">{{ $schema['staff_label'] }} Signature</span><br>{{ $record->staff_name }}</td>
            <td style="text-align:right"><span class="line">Date</span><br>{{ \Carbon\Carbon::parse($record->form_date)->format('d-m-Y') }}</td>
        </tr>
    </table>
</div>
</body>
</html>
