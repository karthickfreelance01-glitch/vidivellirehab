{{-- Nurse progress sheet (FL-5). $note is optional (edit form). $staff = list of staff. --}}
@php $n = $note ?? null; $v = fn ($f) => old($f, $n->$f ?? ''); @endphp
<div class="section-title mb-3 mt-2">📈 Nurse Progress Sheet</div>
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label class="form-label">Nurse</label>
        <select name="staff_id" class="form-select select2">
            <option value="">Select Nurse</option>
            @foreach(($staff ?? []) as $s)
                <option value="{{ $s->id }}" {{ (string) $v('staff_id') === (string) $s->id ? 'selected' : '' }}>{{ $s->staff_name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label">Shift</label>
        <select name="shift" class="form-select">
            <option value="">--</option>
            @foreach(['Morning', 'Evening', 'Night'] as $o)
                <option {{ $v('shift') === $o ? 'selected' : '' }}>{{ $o }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">General Condition</label>
        <select name="general_condition" class="form-select">
            <option value="">--</option>
            @foreach(['Good', 'Fair', 'Poor', 'Critical'] as $o)
                <option {{ $v('general_condition') === $o ? 'selected' : '' }}>{{ $o }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Medication Compliance</label>
        <select name="medication_compliance" class="form-select">
            <option value="">--</option>
            @foreach(['Taken', 'Partially taken', 'Refused'] as $o)
                <option {{ $v('medication_compliance') === $o ? 'selected' : '' }}>{{ $o }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Sleep</label>
        <input type="text" name="sleep" class="form-control" maxlength="100" value="{{ $v('sleep') }}" placeholder="e.g. Adequate / Disturbed, 6 hrs">
    </div>
    <div class="col-md-4">
        <label class="form-label">Appetite / Diet</label>
        <input type="text" name="appetite" class="form-control" maxlength="100" value="{{ $v('appetite') }}" placeholder="e.g. Normal / Reduced">
    </div>
    <div class="col-md-4">
        <label class="form-label">Bowel / Bladder</label>
        <input type="text" name="bowel_bladder" class="form-control" maxlength="100" value="{{ $v('bowel_bladder') }}" placeholder="e.g. Normal">
    </div>
    <div class="col-md-6">
        <label class="form-label">Withdrawal Symptoms</label>
        <textarea name="withdrawal_symptoms" class="form-control" rows="2" placeholder="Tremors, sweating, restlessness, none...">{{ $v('withdrawal_symptoms') }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label">Behaviour</label>
        <textarea name="behaviour" class="form-control" rows="2" placeholder="Calm, co-operative, aggressive...">{{ $v('behaviour') }}</textarea>
    </div>
    <div class="col-md-4">
        <label class="form-label">Progress</label>
        <select name="progress_status" class="form-select">
            <option value="">--</option>
            @foreach(['Improved', 'Same', 'Deteriorated'] as $o)
                <option {{ $v('progress_status') === $o ? 'selected' : '' }}>{{ $o }}</option>
            @endforeach
        </select>
    </div>
</div>
