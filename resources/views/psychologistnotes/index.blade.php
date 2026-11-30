@extends('layout.admin')

@section('content')
<div class="main-wrapper">
    @include('include.header')
    @include('include.sidebar')

    <div class="page-wrapper">
        <div class="content pb-0">
            <div class="container-fluid">

                <div class="d-flex justify-content-between align-items-center mt-3 mb-3">
                    <h4 class="fw-bold mb-0">🧩 Psychologist Notes</h4>
                    <a href="{{ url('psychologist-notes/create') }}" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i> Add Note</a>
                </div>

                @include('include.flash')

                <div class="card shadow-sm border-0 rounded-4 mb-3">
                    <div class="card-body">
                        <form method="GET" action="{{ url('psychologist-notes') }}" class="row g-2 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label">Patient</label>
                                <select name="patient_id" class="form-select select2">
                                    <option value="">All patients</option>
                                    @foreach($patients as $p)
                                        <option value="{{ $p->id }}" {{ request('patient_id') == $p->id ? 'selected' : '' }}>{{ $p->ip_number }} - {{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">From</label>
                                <input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">To</label>
                                <input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}">
                            </div>
                            <div class="col-md-2 d-flex gap-2">
                                <button class="btn btn-primary w-100">Filter</button>
                                <a href="{{ url('psychologist-notes') }}" class="btn btn-light">Reset</a>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-body table-responsive">
                        <table class="table table-hover align-middle" id="psyTable">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th><th>Date</th><th>Patient</th><th>Psychologist</th><th>Session</th>
                                    <th>Mood / Affect</th><th>Craving</th><th>Therapy Given</th><th>Progress</th><th>Next</th><th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach($notes as $i => $note)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ \Carbon\Carbon::parse($note->note_date)->format('d-m-Y') }}</td>
                                    <td>{{ $note->ip_number }} - {{ $note->patient_name }}</td>
                                    <td>{{ $note->staff_name }}</td>
                                    <td>{{ $note->session_no }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($note->mood_affect, 25) }}</td>
                                    <td>{{ $note->craving_level }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($note->therapy_given, 40) }}</td>
                                    <td>
                                        @if($note->progress_status)
                                            <span class="badge {{ $note->progress_status === 'Improved' ? 'bg-success' : ($note->progress_status === 'Deteriorated' ? 'bg-danger' : 'bg-secondary') }}">{{ $note->progress_status }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $note->next_session_date ? \Carbon\Carbon::parse($note->next_session_date)->format('d-m-Y') : '' }}</td>
                                    <td class="text-nowrap">
                                        @if($note->document)
                                            <a href="{{ asset($note->document) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Document"><i class="fa-solid fa-paperclip"></i></a>
                                        @endif
                                        <a href="{{ url('psychologist-notes/'.$note->id.'/edit') }}" class="btn btn-sm btn-info"><i class="fa-solid fa-pen"></i></a>
                                        <form method="POST" action="{{ url('psychologist-notes/'.$note->id) }}" class="d-inline" onsubmit="return confirm('Delete this note?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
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
    if ($.fn.DataTable) { $('#psyTable').DataTable({ order: [] }); }
});
</script>
@endsection
