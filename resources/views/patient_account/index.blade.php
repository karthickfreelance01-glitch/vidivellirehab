@extends('layout.admin')

@section('content')
@php
    $modes = ['Cash' => 'Cash', 'UPI' => 'UPI', 'Card' => 'Card', 'NetBanking' => 'Net Banking', 'Others' => 'Others'];
    $inr = fn ($v) => '₹' . number_format((float) $v, 2);
@endphp
<div class="main-wrapper">
    @include('include.header')
    @include('include.sidebar')

    <div class="page-wrapper">
        <div class="content pb-0">
            <div class="container-fluid">

                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 mb-3 gap-2">
                    <h4 class="fw-bold mb-0"><i class="fa-solid fa-file-invoice-dollar text-primary me-2"></i>Patient Charges &amp; Payments</h4>
                    <form method="GET" action="{{ url('patient-account') }}" class="d-flex gap-2" style="min-width:340px">
                        <select name="patient_id" class="form-select select2" onchange="this.form.submit()">
                            <option value="">-- Select Patient --</option>
                            @foreach($patients as $p)
                                <option value="{{ $p->id }}" {{ optional($patient)->id == $p->id ? 'selected' : '' }}>
                                    {{ $p->ip_number }} - {{ $p->name }}{{ $p->discharge_status === 'Discharged' ? ' (Discharged)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>

                @include('include.flash')

                @if(!$patient)
                    <div class="card shadow-sm border-0 rounded-4">
                        <div class="card-body text-center text-muted py-5">
                            Select a patient to enter blood test charges, hospital bills and payments received.
                        </div>
                    </div>
                @else
                    {{-- ===== Summary ===== --}}
                    <div class="card shadow-sm border-0 rounded-4 mb-3">
                        <div class="card-body">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <h5 class="mb-1">{{ $patient->name }} <small class="text-muted">({{ $patient->ip_number }})</small></h5>
                                    <small class="text-muted">Admitted {{ \Carbon\Carbon::parse($patient->date_of_admission)->format('d-m-Y') }}
                                        · Status: {{ $patient->discharge_status }}</small>
                                </div>
                                <div class="d-flex flex-wrap gap-3 text-end">
                                    <div><small class="text-muted d-block">Total billed</small><strong>{{ $inr($account['grand_total']) }}</strong></div>
                                    <div><small class="text-muted d-block">Received</small><strong class="text-success">{{ $inr($account['grand_received']) }}</strong></div>
                                    <div>
                                        <small class="text-muted d-block">Outstanding balance</small>
                                        @if($account['outstanding'] >= 0)
                                            <h4 class="mb-0 text-danger fw-bold">{{ $inr($account['outstanding']) }}</h4>
                                        @else
                                            <h4 class="mb-0 text-success fw-bold">{{ $inr(abs($account['outstanding'])) }} <small>advance</small></h4>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        {{-- ===== Add charge ===== --}}
                        <div class="col-lg-6">
                            <div class="card shadow-sm border-0 rounded-4 h-100">
                                <div class="card-header bg-white fw-bold"><i class="fa-solid fa-vial text-primary me-1"></i> Add Charge (Blood Test / Hospital Bill)</div>
                                <div class="card-body">
                                    <form method="POST" action="{{ url('patient-account/charge') }}">
                                        @csrf
                                        <input type="hidden" name="patient_id" value="{{ $patient->id }}">
                                        <div class="row g-2">
                                            <div class="col-md-6">
                                                <label class="form-label">Charge type *</label>
                                                <select name="category" class="form-select" required>
                                                    @foreach($chargeTypes as $key => $label)
                                                        <option value="{{ $key }}" {{ old('category') == $key ? 'selected' : '' }}>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Date *</label>
                                                <input type="date" name="charge_date" class="form-control" value="{{ old('charge_date', date('Y-m-d')) }}" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Amount (₹) *</label>
                                                <input type="number" name="amount" class="form-control" step="0.01" min="1" value="{{ old('amount') }}" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Lab / hospital / details</label>
                                                <input type="text" name="notes" class="form-control" maxlength="400" value="{{ old('notes') }}" placeholder="e.g. CBC, LFT – XYZ Lab">
                                            </div>
                                            <div class="col-12"><hr class="my-2"><small class="text-muted">Payment received now (optional)</small></div>
                                            <div class="col-md-4">
                                                <label class="form-label">Received (₹)</label>
                                                <input type="number" name="received_now" class="form-control" step="0.01" min="0" value="{{ old('received_now', 0) }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Mode</label>
                                                <select name="payment_mode" class="form-select">
                                                    <option value="">--</option>
                                                    @foreach($modes as $k => $v)
                                                        <option value="{{ $k }}" {{ old('payment_mode') == $k ? 'selected' : '' }}>{{ $v }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Account</label>
                                                <select name="account_type" class="form-select">
                                                    <option value="">--</option>
                                                    @foreach($accounts as $a)
                                                        <option value="{{ $a }}">{{ $a }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="text-end mt-3">
                                            <button class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i> Add to Patient Bill</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        {{-- ===== Record payment ===== --}}
                        <div class="col-lg-6">
                            @php $pendingRows = $account['charges']->filter(fn ($c) => (float) $c->amount - (float) $c->received_amount > 0.004); @endphp
                            <div class="card shadow-sm border-0 rounded-4 h-100">
                                <div class="card-header bg-white fw-bold"><i class="fa-solid fa-indian-rupee-sign text-success me-1"></i> Record Payment Received</div>
                                <div class="card-body">
                                    @if($pendingRows->isEmpty())
                                        <p class="text-muted mb-0">No pending charges for this patient.</p>
                                    @else
                                    <form method="POST" action="{{ url('patient-account/payment') }}" id="paymentForm">
                                        @csrf
                                        <div class="row g-2">
                                            <div class="col-12">
                                                <label class="form-label">Against charge *</label>
                                                <select name="billing_id" id="billing_id" class="form-select" required>
                                                    @foreach($pendingRows as $c)
                                                        @php $due = (float) $c->amount - (float) $c->received_amount; @endphp
                                                        <option value="{{ $c->id }}" data-due="{{ number_format($due, 2, '.', '') }}" {{ old('billing_id') == $c->id ? 'selected' : '' }}>
                                                            {{ \Carbon\Carbon::parse($c->bill_date)->format('d-m-Y') }} · {{ $c->label }} · {{ $c->bill_id }} — due {{ $inr($due) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Amount (₹) *</label>
                                                <input type="number" name="amount" id="pay_amount" class="form-control" step="0.01" min="1" value="{{ old('amount') }}" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Date *</label>
                                                <input type="date" name="payment_date" class="form-control" value="{{ old('payment_date', date('Y-m-d')) }}" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Mode *</label>
                                                <select name="payment_mode" class="form-select" required>
                                                    @foreach($modes as $k => $v)
                                                        <option value="{{ $k }}">{{ $v }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Account</label>
                                                <select name="account_type" class="form-select">
                                                    <option value="">--</option>
                                                    @foreach($accounts as $a)
                                                        <option value="{{ $a }}">{{ $a }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="text-end mt-3">
                                            <button class="btn btn-success"><i class="fa-solid fa-check me-1"></i> Save Payment</button>
                                        </div>
                                    </form>
                                    @endif
                                    <small class="text-muted d-block mt-2">Monthly stay payments are entered from <a href="{{ url('patient_bills_report') }}">Monthly Patient Bill</a>.</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ===== Charges list ===== --}}
                    <div class="card shadow-sm border-0 rounded-4 mb-3">
                        <div class="card-header bg-white fw-bold">Patient bill — charges</div>
                        <div class="card-body table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th><th>Bill No</th><th>Type</th><th>Details</th>
                                        <th class="text-end">Amount</th><th class="text-end">Received</th><th class="text-end">Pending</th>
                                        <th>Payments</th><th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                @forelse($account['charges'] as $c)
                                    @php $due = max((float) $c->amount - (float) $c->received_amount, 0); @endphp
                                    <tr>
                                        <td>{{ \Carbon\Carbon::parse($c->bill_date)->format('d-m-Y') }}</td>
                                        <td>{{ $c->bill_id }}</td>
                                        <td>
                                            {{ $c->label }}
                                            @if($c->source === 'medicine') <span class="badge bg-info">Medicine issue</span>
                                            @elseif($c->source === 'nurse') <span class="badge bg-secondary">Nurse</span>
                                            @endif
                                        </td>
                                        <td><small>{{ $c->notes }}</small></td>
                                        <td class="text-end">{{ $inr($c->amount) }}</td>
                                        <td class="text-end text-success">{{ $inr($c->received_amount) }}</td>
                                        <td class="text-end {{ $due > 0 ? 'text-danger fw-bold' : '' }}">{{ $inr($due) }}</td>
                                        <td>
                                            @foreach($c->payments as $pay)
                                                @if((float) ($pay['amount'] ?? 0) > 0)
                                                    <small class="d-block">{{ !empty($pay['date']) ? \Carbon\Carbon::parse($pay['date'])->format('d-m-Y') : '' }} · {{ $inr($pay['amount']) }} {{ $pay['payment_mode'] ?? '' }}</small>
                                                @endif
                                            @endforeach
                                        </td>
                                        <td class="text-nowrap">
                                            @if($due > 0)
                                                <button type="button" class="btn btn-sm btn-outline-success payBtn" data-id="{{ $c->id }}" data-due="{{ number_format($due, 2, '.', '') }}">Pay</button>
                                            @endif
                                            @if($c->source === 'nurse' && (float) $c->received_amount == 0)
                                                <form method="POST" action="{{ url('patient-account/charge/'.$c->id.'/delete') }}" class="d-inline" onsubmit="return confirm('Delete this charge?')">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="9" class="text-center text-muted">No charges yet.</td></tr>
                                @endforelse
                                </tbody>
                                <tfoot class="table-light fw-bold">
                                    <tr>
                                        <td colspan="4" class="text-end">Charges total</td>
                                        <td class="text-end">{{ $inr($account['charges_total']) }}</td>
                                        <td class="text-end">{{ $inr($account['charges_received']) }}</td>
                                        <td class="text-end text-danger">{{ $inr($account['charges_pending']) }}</td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    {{-- ===== Stay ===== --}}
                    @php $stay = $account['stay']; @endphp
                    <div class="card shadow-sm border-0 rounded-4 mb-4">
                        <div class="card-header bg-white fw-bold">Monthly stay charges (to date)</div>
                        <div class="card-body">
                            <div class="row text-center mb-2">
                                <div class="col"><small class="text-muted d-block">Monthly rate</small>{{ $inr($stay['monthly_rate']) }}</div>
                                <div class="col"><small class="text-muted d-block">Billed to date</small>{{ $inr($stay['billed']) }}</div>
                                <div class="col"><small class="text-muted d-block">Paid</small><span class="text-success">{{ $inr($stay['paid']) }}</span></div>
                                <div class="col"><small class="text-muted d-block">Balance</small>
                                    @if($stay['balance'] >= 0)
                                        <span class="text-danger fw-bold">{{ $inr($stay['balance']) }}</span>
                                    @else
                                        <span class="text-success fw-bold">{{ $inr(abs($stay['balance'])) }} advance</span>
                                    @endif
                                </div>
                            </div>
                            @if(count($stay['periods']))
                                <details>
                                    <summary class="small text-muted">Show periods</summary>
                                    <table class="table table-sm mt-2 mb-0">
                                        @foreach($stay['periods'] as $per)
                                            <tr><td>{{ $per['period'] }}</td><td class="text-end">{{ $inr($per['amount']) }}</td></tr>
                                        @endforeach
                                    </table>
                                </details>
                            @endif
                        </div>
                    </div>
                @endif

            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(function () {
    if ($.fn.select2) { $('.select2').select2({ width: '100%' }); }

    function fillDue() {
        var due = $('#billing_id option:selected').data('due');
        if (due !== undefined) { $('#pay_amount').attr('max', due); if (!$('#pay_amount').val()) $('#pay_amount').val(due); }
    }
    $('#billing_id').on('change', function () { $('#pay_amount').val(''); fillDue(); });
    fillDue();

    $('.payBtn').on('click', function () {
        $('#billing_id').val($(this).data('id')).trigger('change');
        $('#pay_amount').val($(this).data('due'));
        document.getElementById('paymentForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
        $('#pay_amount').focus();
    });
});
</script>
@endsection
