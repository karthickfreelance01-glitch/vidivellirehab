@extends('layout.admin')

@section('content')
<div class="main-wrapper">
    @include('include.header')
    @include('include.sidebar')

    <div class="page-wrapper">
        <div class="content pb-0">
            <div class="container-fluid">

                <div class="d-flex justify-content-between align-items-center mt-3 mb-3">
                    <h4 class="fw-bold mb-0"><i class="{{ $schema['icon'] }} me-1"></i> {{ $schema['title'] }}</h4>
                    <a href="{{ route('intake.create', $type) }}" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i> Add {{ $schema['menu'] }}</a>
                </div>

                @include('include.flash')

                <div class="card shadow-sm border-0 rounded-4 mb-3">
                    <div class="card-body">
                        <form method="GET" action="{{ route('intake.index', $type) }}" class="row g-2 align-items-end">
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
                                <a href="{{ route('intake.index', $type) }}" class="btn btn-light">Reset</a>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-body table-responsive">
                        <table class="table table-hover align-middle" id="intakeTable">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>IP No</th>
                                    <th>Patient</th>
                                    <th>{{ $schema['staff_label'] }}</th>
                                    <th>Entered By</th>
                                    <th>Last Updated</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach($records as $i => $r)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ \Carbon\Carbon::parse($r->form_date)->format('d-m-Y') }}</td>
                                    <td>{{ $r->ip_number }}</td>
                                    <td>{{ $r->patient_name }}</td>
                                    <td>{{ $r->staff_name }}</td>
                                    <td>{{ $r->created_by_name }}</td>
                                    <td>{{ $r->updated_at ? \Carbon\Carbon::parse($r->updated_at)->format('d-m-Y h:i A') : '' }}</td>
                                    <td class="text-nowrap">
                                        <a href="{{ route('intake.show', [$type, $r->id]) }}" class="btn btn-sm btn-primary" title="View"><i class="fa-solid fa-eye"></i></a>
                                        <a href="{{ route('intake.edit', [$type, $r->id]) }}" class="btn btn-sm btn-info" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                        <a href="{{ route('intake.print', [$type, $r->id]) }}" target="_blank" class="btn btn-sm btn-secondary" title="Print"><i class="fa-solid fa-print"></i></a>
                                        <a href="{{ route('intake.pdf', [$type, $r->id]) }}" class="btn btn-sm btn-success" title="Download PDF"><i class="fa-solid fa-file-arrow-down"></i></a>
                                        <form method="POST" action="{{ route('intake.destroy', [$type, $r->id]) }}" class="d-inline" onsubmit="return confirm('Delete this {{ $schema['menu'] }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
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
    if ($.fn.DataTable) { $('#intakeTable').DataTable({ order: [] }); }
});
</script>
@endsection
