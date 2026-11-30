{{-- Counsellor progress sheet (FL-5). $note is optional (edit form). --}}
@php $n = $note ?? null; $v = fn ($f) => old($f, $n->$f ?? ''); @endphp
<div class="section-title mb-3">📈 Counsellor Progress Sheet</div>
<div class="row g-3 mb-3">
    <div class="col-md-2">
        <label class="form-label">Session No</label>
        <input type="number" name="session_no" class="form-control" min="1" value="{{ $v('session_no') }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">Session Type</label>
        <select name="session_type" class="form-select">
            <option value="">--</option>
            @foreach(['Individual', 'Group', 'Family'] as $o)
                <option {{ $v('session_type') === $o ? 'selected' : '' }}>{{ $o }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Motivation Level</label>
        <select name="motivation_level" class="form-select">
            <option value="">--</option>
            @foreach(['Pre-contemplation', 'Contemplation', 'Preparation', 'Action', 'Maintenance'] as $o)
                <option {{ $v('motivation_level') === $o ? 'selected' : '' }}>{{ $o }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label">Craving (0-10)</label>
        <input type="number" name="craving_level" class="form-control" min="0" max="10" value="{{ $v('craving_level') }}">
    </div>
    <div class="col-md-2">
        <label class="form-label">Progress</label>
        <select name="progress_status" class="form-select">
            <option value="">--</option>
            @foreach(['Improved', 'Same', 'Deteriorated'] as $o)
                <option {{ $v('progress_status') === $o ? 'selected' : '' }}>{{ $o }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-9">
        <label class="form-label">Plan / Goals for next session</label>
        <textarea name="plan" class="form-control" rows="2">{{ $v('plan') }}</textarea>
    </div>
    <div class="col-md-3">
        <label class="form-label">Next Session Date</label>
        <input type="date" name="next_session_date" class="form-control" value="{{ $v('next_session_date') }}">
    </div>
</div>
