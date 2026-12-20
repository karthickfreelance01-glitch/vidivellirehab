@extends('layout.admin')

@section('content')
<div class="main-wrapper">
    @include('include.header')
    @include('include.sidebar')

    <div class="page-wrapper">
        <div class="content pb-0">
            <div class="container-fluid">

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 mb-3">
                    <h4 class="fw-bold mb-0"><i class="{{ $schema['icon'] }} me-1"></i> {{ $schema['title'] }}</h4>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('intake.index', $type) }}" class="btn btn-light"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
                        <a href="{{ route('intake.edit', [$type, $record->id]) }}" class="btn btn-info"><i class="fa-solid fa-pen me-1"></i> Edit</a>
                        <a href="{{ route('intake.print', [$type, $record->id]) }}" target="_blank" class="btn btn-secondary"><i class="fa-solid fa-print me-1"></i> Print</a>
                        <a href="{{ route('intake.pdf', [$type, $record->id]) }}" class="btn btn-success"><i class="fa-solid fa-file-arrow-down me-1"></i> Download PDF</a>
                        <form method="POST" action="{{ route('intake.destroy', [$type, $record->id]) }}" class="d-inline" onsubmit="return confirm('Delete this {{ $schema['menu'] }}?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-danger"><i class="fa-solid fa-trash me-1"></i> Delete</button>
                        </form>
                    </div>
                </div>

                @include('include.flash')

                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-body if-wrap">
                        @include('intake_forms.partials.display-css')
                        @include('intake_forms.partials.display')
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
