{{--
    Read-only rendering of an intake form, shared by the View page, the
    Print page and the PDF download. Needs: $schema, $record.
    Short fields are laid out two per row, long ones full width.
--}}
@php
    $d = $record->data ?? [];

    $fmt = function ($field, $value) {
        if ($value === null || $value === '' || $value === []) {
            return '';
        }
        if (is_array($value)) {
            return implode(', ', $value);
        }
        if (($field['type'] ?? '') === 'date') {
            try { return \Carbon\Carbon::parse($value)->format('d-m-Y'); } catch (\Throwable $e) { return $value; }
        }
        if (($field['type'] ?? '') === 'time') {
            try { return \Carbon\Carbon::parse($value)->format('h:i A'); } catch (\Throwable $e) { return $value; }
        }
        return $value;
    };

    // Build blocks: section | pair (short fields) | long | grid | repeater
    $blocks = [];
    $pair   = [];
    $flush  = function () use (&$blocks, &$pair) {
        if ($pair) { $blocks[] = ['kind' => 'pairs', 'items' => $pair]; $pair = []; }
    };
    foreach ($schema['fields'] as $f) {
        $t = $f['type'];
        if ($t === 'section') { $flush(); $blocks[] = ['kind' => 'section', 'label' => $f['label']]; continue; }
        if (in_array($t, ['grid', 'repeater'])) { $flush(); $blocks[] = ['kind' => $t, 'field' => $f]; continue; }
        $isLong = $t === 'textarea' || ($t === 'checkbox' && count($f['options']) > 6) || ($f['col'] ?? 6) >= 12;
        if ($isLong) { $flush(); $blocks[] = ['kind' => 'long', 'field' => $f]; continue; }
        $pair[] = $f;
    }
    $flush();
@endphp

<table class="if-table if-head">
    <tr>
        <th>Patient</th><td>{{ $record->ip_number }} - {{ $record->patient_name }}</td>
        <th>Date</th><td>{{ \Carbon\Carbon::parse($record->form_date)->format('d-m-Y') }}</td>
    </tr>
    <tr>
        <th>{{ $schema['staff_label'] }}</th><td>{{ $record->staff_name }}</td>
        <th>Entered by</th><td>{{ $record->created_by_name }}</td>
    </tr>
</table>

@foreach($blocks as $b)
    @if($b['kind'] === 'section')
        <div class="if-section">{{ $b['label'] }}</div>

    @elseif($b['kind'] === 'pairs')
        <table class="if-table">
            @foreach(array_chunk($b['items'], 2) as $row)
                <tr>
                    @foreach($row as $f)
                        <th>{{ $f['label'] }}</th>
                        <td>{{ $fmt($f, $d[$f['name']] ?? null) }}@if(!empty($f['suffix']) && ($d[$f['name']] ?? '') !== '' && ($d[$f['name']] ?? null) !== null) {{ $f['suffix'] }}@endif</td>
                    @endforeach
                    @if(count($row) === 1)<th></th><td></td>@endif
                </tr>
            @endforeach
        </table>

    @elseif($b['kind'] === 'long')
        @php $f = $b['field']; @endphp
        <table class="if-table">
            <tr><th class="if-long-label">{{ $f['label'] }}</th></tr>
            <tr><td class="if-long">{!! nl2br(e($fmt($f, $d[$f['name']] ?? null))) !!}@if(!empty($f['suffix']) && !empty($d[$f['name']])) {{ $f['suffix'] }}@endif</td></tr>
        </table>

    @elseif($b['kind'] === 'grid')
        @php $f = $b['field']; $rows = $d[$f['name']] ?? []; @endphp
        <table class="if-table if-grid">
            <thead>
                <tr>
                    <th>{{ $f['label'] }}</th>
                    @foreach($f['columns'] as $col)<th>{{ $col['label'] }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($f['rows'] as $i => $label)
                    <tr>
                        <td class="if-rowlabel">{{ $label }}</td>
                        @foreach($f['columns'] as $key => $col)
                            <td>{{ $fmt($col, $rows[$i][$key] ?? null) }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

    @elseif($b['kind'] === 'repeater')
        @php $f = $b['field']; $rows = $d[$f['name']] ?? []; @endphp
        <table class="if-table if-grid">
            <thead>
                <tr>
                    <th style="width:30px">#</th>
                    @foreach($f['columns'] as $col)<th>{{ $col['label'] }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $i => $row)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        @foreach($f['columns'] as $key => $col)
                            <td>{{ $fmt($col, $row[$key] ?? null) }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($f['columns']) + 1 }}" class="if-empty">&nbsp;</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif
@endforeach
