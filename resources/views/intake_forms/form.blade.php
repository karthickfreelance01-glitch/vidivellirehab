@extends('layout.admin')

@section('content')
@php
    $isEdit = (bool) $record;
    $data   = $record->data ?? [];
    // value of a top-level field (old input wins after a validation error)
    $val = fn ($name) => old('f.' . $name, $data[$name] ?? null);
    $repeaterRows = function ($f) use ($val) {
        $rows = array_values((array) ($val($f['name']) ?? []));
        $min  = $f['min'] ?? 1;
        while (count($rows) < $min) { $rows[] = []; }
        return $rows;
    };
@endphp
<div class="main-wrapper">
    @include('include.header')
    @include('include.sidebar')

    <div class="page-wrapper">
        <div class="content pb-0">
            <div class="container-fluid">
                <div class="card shadow-lg border-0 rounded-4 p-4 mt-4">
                    <div class="text-center mb-4">
                        <h2 class="fw-bold text-primary"><i class="{{ $schema['icon'] }} me-1"></i> {{ $schema['title'] }}</h2>
                        <p class="text-muted mb-0">{{ $isEdit ? 'Update the form' : 'Fill the form for the patient' }}</p>
                    </div>

                    @include('include.flash')

                    <form method="POST" id="intakeForm"
                          action="{{ $isEdit ? route('intake.update', [$type, $record->id]) : route('intake.store', $type) }}">
                        @csrf
                        @if($isEdit) @method('PUT') @endif

                        <div class="row g-3 mb-3">
                            <div class="col-md-5">
                                <label class="form-label">Patient <span class="text-danger">*</span></label>
                                <select name="patient_id" id="patientSelect" class="form-select select2" required>
                                    <option value="">Select Patient</option>
                                    @foreach($patients as $p)
                                        <option value="{{ $p->id }}" {{ (string) old('patient_id', $selectedPatient) === (string) $p->id ? 'selected' : '' }}>{{ $p->ip_number }} - {{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Date <span class="text-danger">*</span></label>
                                <input type="date" name="form_date" class="form-control" value="{{ old('form_date', $record->form_date ?? date('Y-m-d')) }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ $schema['staff_label'] }}</label>
                                <select name="staff_id" class="form-select select2">
                                    <option value="">Select</option>
                                    @foreach($staff as $s)
                                        <option value="{{ $s->id }}" {{ (string) old('staff_id', $record->staff_id ?? '') === (string) $s->id ? 'selected' : '' }}>{{ $s->staff_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                        @foreach($schema['fields'] as $f)
                            @php $t = $f['type']; $col = $f['col'] ?? 6; @endphp

                            @if($t === 'section')
                                </div>
                                <h6 class="fw-bold text-primary border-start border-4 ps-2 mb-3 mt-2">{{ $f['label'] }}</h6>
                                <div class="row g-3 mb-3">

                            @elseif(in_array($t, ['text', 'number', 'date', 'time']))
                                <div class="col-md-{{ $col }}">
                                    <label class="form-label">{{ $f['label'] }}</label>
                                    @if(!empty($f['suffix']))<div class="input-group">@endif
                                    <input type="{{ $t }}" name="f[{{ $f['name'] }}]" class="form-control"
                                           value="{{ $val($f['name']) }}" @if($t==='number') step="any" @endif
                                           @if(!empty($f['prefill'])) data-prefill="{{ $f['prefill'] }}" @endif>
                                    @if(!empty($f['suffix']))<span class="input-group-text">{{ $f['suffix'] }}</span></div>@endif
                                </div>

                            @elseif($t === 'textarea')
                                <div class="col-md-{{ $col }}">
                                    <label class="form-label">{{ $f['label'] }}</label>
                                    @if(!empty($f['hint']))<div class="form-text mt-0 mb-1">{{ $f['hint'] }}</div>@endif
                                    <textarea name="f[{{ $f['name'] }}]" rows="{{ $f['rows'] ?? 3 }}" class="form-control"
                                              @if(!empty($f['prefill'])) data-prefill="{{ $f['prefill'] }}" @endif>{{ $val($f['name']) }}</textarea>
                                </div>

                            @elseif($t === 'radio')
                                <div class="col-md-{{ $col }}">
                                    <label class="form-label d-block">{{ $f['label'] }}</label>
                                    @foreach($f['options'] as $k => $opt)
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="f[{{ $f['name'] }}]" id="{{ $f['name'] }}_{{ $k }}" value="{{ $opt }}" {{ $val($f['name']) === $opt ? 'checked' : '' }}>
                                            <label class="form-check-label" for="{{ $f['name'] }}_{{ $k }}">{{ $opt }}</label>
                                        </div>
                                    @endforeach
                                    <a href="javascript:void(0)" class="small text-muted ms-1 clear-radio" data-name="f[{{ $f['name'] }}]">clear</a>
                                </div>

                            @elseif($t === 'checkbox')
                                @php $checked = (array) ($val($f['name']) ?? []); @endphp
                                <div class="col-md-{{ $col }}">
                                    <label class="form-label d-block">{{ $f['label'] }}</label>
                                    @foreach($f['options'] as $k => $opt)
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="checkbox" name="f[{{ $f['name'] }}][]" id="{{ $f['name'] }}_{{ $k }}" value="{{ $opt }}" {{ in_array($opt, $checked, true) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="{{ $f['name'] }}_{{ $k }}">{{ $opt }}</label>
                                        </div>
                                    @endforeach
                                </div>

                            @elseif($t === 'grid')
                                @php $gv = (array) ($val($f['name']) ?? []); @endphp
                                <div class="col-md-{{ $col }}">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th style="min-width:160px">{{ $f['label'] }}</th>
                                                    @foreach($f['columns'] as $c)<th>{{ $c['label'] }}</th>@endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($f['rows'] as $i => $rowLabel)
                                                <tr>
                                                    <td class="fw-semibold">{{ $rowLabel }}</td>
                                                    @foreach($f['columns'] as $key => $c)
                                                        @php $cv = $gv[$i][$key] ?? null; $nm = "f[{$f['name']}][{$i}][{$key}]"; @endphp
                                                        <td>
                                                            @if($c['type'] === 'yesno')
                                                                <div class="text-nowrap">
                                                                    @foreach(['Yes', 'No'] as $yn)
                                                                        <div class="form-check form-check-inline mb-0">
                                                                            <input class="form-check-input" type="radio" name="{{ $nm }}" id="{{ $f['name'] }}_{{ $i }}_{{ $key }}_{{ $yn }}" value="{{ $yn }}" {{ $cv === $yn ? 'checked' : '' }}>
                                                                            <label class="form-check-label" for="{{ $f['name'] }}_{{ $i }}_{{ $key }}_{{ $yn }}">{{ $yn }}</label>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            @elseif($c['type'] === 'select')
                                                                <select name="{{ $nm }}" class="form-select form-select-sm">
                                                                    <option value=""></option>
                                                                    @foreach($c['options'] as $o)<option {{ $cv === $o ? 'selected' : '' }}>{{ $o }}</option>@endforeach
                                                                </select>
                                                            @else
                                                                <input type="{{ $c['type'] }}" name="{{ $nm }}" class="form-control form-control-sm" value="{{ $cv }}">
                                                            @endif
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                            @elseif($t === 'repeater')
                                @php $rows = $repeaterRows($f); @endphp
                                <div class="col-md-{{ $col }}">
                                    <label class="form-label">{{ $f['label'] }}</label>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm align-middle mb-1 repeater" data-name="{{ $f['name'] }}" data-next="{{ count($rows) }}">
                                            <thead class="table-light">
                                                <tr>
                                                    @foreach($f['columns'] as $c)<th>{{ $c['label'] }}</th>@endforeach
                                                    <th style="width:44px"></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($rows as $i => $row)
                                                @include('intake_forms.partials.repeater-row', ['f' => $f, 'i' => $i, 'row' => $row])
                                            @endforeach
                                            </tbody>
                                        </table>
                                        <template>
                                            @include('intake_forms.partials.repeater-row', ['f' => $f, 'i' => '__i__', 'row' => []])
                                        </template>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary add-row"><i class="fa-solid fa-plus me-1"></i> Add Row</button>
                                </div>
                            @endif
                        @endforeach
                        </div>

                        <div class="text-center mt-4">
                            <button type="submit" class="btn btn-primary btn-lg px-5">{{ $isEdit ? 'Update' : 'Save' }}</button>
                            <a href="{{ route('intake.index', $type) }}" class="btn btn-secondary btn-lg ms-2">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(function () {
    if ($.fn.select2) { $('.select2').select2({ width: '100%' }); }

    // Repeater rows: add / remove
    $(document).on('click', '.add-row', function () {
        var wrap  = $(this).siblings('.table-responsive');
        var table = wrap.find('table.repeater');
        var next  = parseInt(table.attr('data-next'), 10) || 0;
        var html  = wrap.find('template').html().replace(/__i__/g, next);
        table.find('tbody').append(html);
        table.attr('data-next', next + 1);
    });
    $(document).on('click', '.remove-row', function () {
        var tbody = $(this).closest('tbody');
        if (tbody.find('tr').length > 1) {
            $(this).closest('tr').remove();
        } else {
            $(this).closest('tr').find('input, select').val('');
        }
    });

    // Clear a radio group
    $(document).on('click', '.clear-radio', function () {
        $('input[name="' + $(this).data('name') + '"]').prop('checked', false);
    });

    // Pre-fill patient details into empty fields when a patient is picked
    function prefill(id) {
        if (!id) return;
        $.getJSON('{{ url('intake-forms-patient') }}/' + id, function (p) {
            $('[data-prefill]').each(function () {
                var key = $(this).data('prefill');
                if ($(this).val() === '' && p[key] !== undefined && p[key] !== null) {
                    $(this).val(p[key]);
                }
            });
        });
    }
    $('#patientSelect').on('change', function () { prefill($(this).val()); });
    @if(!$isEdit)
        prefill($('#patientSelect').val());
    @endif
});
</script>
@endsection
