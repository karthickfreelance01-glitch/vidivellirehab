@extends('layout.admin')

@section('content')
@php
    $n = $note;
    $v = fn ($f) => old($f, $n->$f ?? '');
    $isEdit = (bool) $n;
@endphp
<div class="main-wrapper">
    @include('include.header')
    @include('include.sidebar')

    <div class="page-wrapper">
        <div class="content pb-0">
            <div class="container-fluid">
                <div class="card shadow-lg border-0 rounded-4 p-4 mt-4">
                    <div class="text-center mb-4">
                        <h2 class="fw-bold text-primary">🧩 Psychologist Note / Progress Sheet</h2>
                        <p class="text-muted mb-0">{{ $isEdit ? 'Update the session record' : 'Record the psychology session for the patient' }}</p>
                    </div>

                    @include('include.flash')

                    <form method="POST" enctype="multipart/form-data"
                          action="{{ $isEdit ? url('psychologist-notes/'.$n->id.'/update') : url('psychologist-notes/store') }}">
                        @csrf

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Patient <span class="text-danger">*</span></label>
                                <select name="patient_id" class="form-select select2" required>
                                    <option value="">Select Patient</option>
                                    @foreach($patients as $p)
                                        <option value="{{ $p->id }}" {{ (string) $v('patient_id') === (string) $p->id ? 'selected' : '' }}>{{ $p->ip_number }} - {{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Date <span class="text-danger">*</span></label>
                                <input type="date" name="note_date" class="form-control" value="{{ $v('note_date') ?: date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Psychologist</label>
                                <select name="staff_id" class="form-select select2">
                                    <option value="">Select</option>
                                    @foreach($staff as $s)
                                        <option value="{{ $s->id }}" {{ (string) $v('staff_id') === (string) $s->id ? 'selected' : '' }}>{{ $s->staff_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Session No</label>
                                <input type="number" name="session_no" min="1" class="form-control" value="{{ $v('session_no') }}">
                            </div>
                        </div>

                        <h6 class="fw-bold text-primary border-start border-4 ps-2 mb-3">Presenting complaints &amp; observation</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Presenting Complaints</label>
                                <textarea name="presenting_complaints" rows="3" class="form-control">{{ $v('presenting_complaints') }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Appearance &amp; Behaviour</label>
                                <textarea name="behaviour_observation" rows="3" class="form-control">{{ $v('behaviour_observation') }}</textarea>
                            </div>
                        </div>

                        <h6 class="fw-bold text-primary border-start border-4 ps-2 mb-3">Mental status</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Mood / Affect</label>
                                <input type="text" name="mood_affect" maxlength="255" class="form-control" value="{{ $v('mood_affect') }}" placeholder="e.g. Anxious / Restricted">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Insight / Judgement</label>
                                <input type="text" name="insight_judgement" maxlength="255" class="form-control" value="{{ $v('insight_judgement') }}" placeholder="e.g. Partial / Fair">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Craving (0-10)</label>
                                <input type="number" name="craving_level" min="0" max="10" class="form-control" value="{{ $v('craving_level') }}">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Thought Content</label>
                                <textarea name="thought_content" rows="2" class="form-control">{{ $v('thought_content') }}</textarea>
                            </div>
                        </div>

                        <h6 class="fw-bold text-primary border-start border-4 ps-2 mb-3">Assessment &amp; therapy</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Assessment / Test used</label>
                                <input type="text" name="assessment_tool" maxlength="255" class="form-control" value="{{ $v('assessment_tool') }}" placeholder="e.g. AUDIT, DAST, BDI, HAM-A">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Score / Result</label>
                                <input type="text" name="assessment_score" maxlength="100" class="form-control" value="{{ $v('assessment_score') }}">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Therapy / Intervention Given</label>
                                <textarea name="therapy_given" rows="3" class="form-control" placeholder="CBT, MET, relapse prevention, relaxation...">{{ $v('therapy_given') }}</textarea>
                            </div>
                        </div>

                        <h6 class="fw-bold text-primary border-start border-4 ps-2 mb-3">Progress &amp; plan</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-md-3">
                                <label class="form-label">Progress</label>
                                <select name="progress_status" class="form-select">
                                    <option value="">--</option>
                                    @foreach(['Improved', 'Same', 'Deteriorated'] as $o)
                                        <option {{ $v('progress_status') === $o ? 'selected' : '' }}>{{ $o }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Next Session Date</label>
                                <input type="date" name="next_session_date" class="form-control" value="{{ $v('next_session_date') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Plan</label>
                                <textarea name="plan" rows="2" class="form-control">{{ $v('plan') }}</textarea>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">Remarks</label>
                                <textarea name="remarks" rows="2" class="form-control">{{ $v('remarks') }}</textarea>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Document (optional)</label>
                                <input type="file" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                                @if($isEdit && $n->document)
                                    <a href="{{ asset($n->document) }}" target="_blank" class="small">Current document</a>
                                @endif
                            </div>
                        </div>

                        <div class="text-center">
                            <button type="submit" class="btn btn-primary btn-lg px-5">{{ $isEdit ? 'Update Note' : 'Save Note' }}</button>
                            <a href="{{ url('psychologist-notes') }}" class="btn btn-secondary btn-lg ms-2">Cancel</a>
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
$(function () { if ($.fn.select2) { $('.select2').select2({ width: '100%' }); } });
</script>
@endsection
