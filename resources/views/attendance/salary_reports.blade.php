@extends('layout.admin')
@section('content')

<div class="main-wrapper">
@include('include.header')
@include('include.sidebar')

<div class="page-wrapper">
<div class="content pb-0">
<div class="container-fluid">

<!-- Header -->
<div class="d-flex justify-content-between mb-3">
    <h4>Staff Attendance Salary Report</h4>
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ url('dashboard') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Salary Report</li>
    </ol>
</div>

<!-- Filters -->
<form method="GET" class="g-3 mb-3">
<div class="card">
<div class="card-body row">

    <div class="col-md-2">
        <input type="date" name="from_date" class="form-control" value="{{ $from ?? '' }}">
    </div>

    <div class="col-md-2">
        <input type="date" name="to_date" class="form-control" value="{{ $to ?? '' }}">
    </div>

   

    <div class="col-md-2 d-flex gap-2">
        <button class="btn btn-primary flex-grow-1">Filter</button>
        <a href="{{ url('attendance_salary_report') }}" class="btn btn-secondary flex-grow-1">Reset</a>
    </div>

</div>
</div>
</form>

@if($staff->isEmpty())
<div class="alert alert-info">
    Please select a staff or date range to view salary report.
</div>
@else

<!-- Report Table -->
<div class="card shadow-lg">
<div class="card-body table-responsive">

<table id="salaryTable" class="table table-bordered table-striped text-center">

<thead class="table-light">
<tr>
    <th>Staff Name</th>
    <th>Monthly Salary</th>
    <th>Per Day</th>
    <th>Present</th>
    <th>Half Day</th>
    <th>Leave</th>
    <th>Worked Days</th>
    <th>Salary (Earned)</th>
    <th>Received</th>
    <th>Pending</th>
    <th>Action</th>
</tr>
</thead>

<tbody>
@php $totEarned = 0; $totPaid = 0; $totPending = 0; @endphp

@foreach($staff as $st)

@php
$present = 0;
$halfday = 0;
$leave = 0;

foreach($dates as $date){
    $status = $attendanceRecords[$st->id][$date]->status ?? '';

    if($status == 'Present') $present++;
    elseif($status == 'Half Day') $halfday++;
    elseif($status == 'Absent' || $status == 'Leave') $leave++;
}

$workedDays = $present + ($halfday * 0.5);
$perDaySalary = $st->salary / 30;
$salary = $workedDays * $perDaySalary;

$salary  = round($salary, 2);
$paid    = round((float) ($salaryPaid[$st->id] ?? 0), 2);
$pendingSalary = round($salary - $paid, 2);
$totEarned += $salary; $totPaid += $paid; $totPending += $pendingSalary;
@endphp

<tr>
    <td class="fw-bold">
        {{ $st->staff_name }}
        @if(!empty($st->role))<div class="small text-muted fw-normal">{{ $st->role }}</div>@endif
    </td>

    <td>₹ {{ number_format($st->salary, 2) }}</td>

    <td>₹ {{ number_format($perDaySalary, 2) }}</td>

    <td class="text-success fw-bold">{{ $present }}</td>

    <td class="text-primary fw-bold">{{ $halfday }}</td>

    <td class="text-danger fw-bold">{{ $leave }}</td>

    <td class="fw-bold">{{ $workedDays }}</td>

    <td class="fw-bold text-success">
        ₹ {{ number_format($salary,2) }}
    </td>

    <td class="fw-bold text-primary">₹ {{ number_format($paid, 2) }}</td>

    <td class="fw-bold {{ $pendingSalary > 0 ? 'text-danger' : 'text-success' }}">
        @if($pendingSalary < 0)
            Advance ₹ {{ number_format(-$pendingSalary, 2) }}
        @else
            ₹ {{ number_format($pendingSalary, 2) }}
        @endif
    </td>

    <td style="white-space:nowrap;">
        <button type="button" class="btn btn-sm btn-success salary-pay-btn"
            data-id="{{ $st->id }}" data-name="{{ $st->staff_name }}" data-pending="{{ max($pendingSalary, 0) }}">
            Pay
        </button>
        <button type="button" class="btn btn-sm btn-info salary-history-btn"
            data-id="{{ $st->id }}" data-name="{{ $st->staff_name }}">
            History
        </button>
    </td>
</tr>

@endforeach

</tbody>
<tfoot>
<tr class="fw-bold table-light">
    <td colspan="7" class="text-end">Total</td>
    <td class="text-success">₹ {{ number_format($totEarned, 2) }}</td>
    <td class="text-primary">₹ {{ number_format($totPaid, 2) }}</td>
    <td class="text-danger">₹ {{ number_format($totPending, 2) }}</td>
    <td></td>
</tr>
</tfoot>
</table>

@if(!$salaryPaymentsReady)
    <div class="alert alert-warning mt-2 mb-0">To record salary payments, run <code>php artisan migrate</code> once.</div>
@endif

</div>
</div>

@endif

</div>
</div>
</div>
</div>

<!-- Pay Salary Modal -->
<div class="modal fade" id="salaryPayModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form id="salaryPayForm" class="modal-content rounded-4">
      @csrf
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title">Pay Salary — <span id="payStaffName"></span></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="staff_id" id="payStaffId">
        <input type="hidden" name="period_from" value="{{ $from }}">
        <input type="hidden" name="period_to" value="{{ $to }}">
        <p class="small text-muted mb-3">For {{ \Carbon\Carbon::parse($from)->format('d-m-Y') }} to {{ \Carbon\Carbon::parse($to)->format('d-m-Y') }}</p>
        <div class="mb-3">
          <label class="form-label fw-bold">Amount (₹) <span class="text-danger">*</span></label>
          <input type="number" name="amount" id="payAmount" class="form-control" step="0.01" min="0.01" required>
          <small class="text-muted">Pending: ₹<span id="payPending">0.00</span></small>
        </div>
        <div class="mb-3">
          <label class="form-label fw-bold">Payment Date <span class="text-danger">*</span></label>
          <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
        </div>
        <div class="mb-3">
          <label class="form-label fw-bold">Payment Mode</label>
          <select name="payment_mode" class="form-select">
            <option value="Cash">Cash</option>
            <option value="UPI">UPI</option>
            <option value="IMPS">IMPS</option>
            <option value="NEFT">NEFT</option>
            <option value="Bank Transfer">Bank Transfer</option>
            <option value="Cheque">Cheque</option>
          </select>
        </div>
        <div class="mb-1">
          <label class="form-label fw-bold">Notes</label>
          <input type="text" name="notes" class="form-control" maxlength="500" placeholder="e.g. Advance / December salary">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-success" id="paySaveBtn">Save Payment</button>
      </div>
    </form>
  </div>
</div>

<!-- Salary History Modal -->
<div class="modal fade" id="salaryHistoryModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content rounded-4">
      <div class="modal-header bg-info text-white">
        <h5 class="modal-title">Salary Payments — <span id="histStaffName"></span></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <table class="table table-bordered table-sm text-center mb-0">
          <thead class="table-light">
            <tr><th>Paid On</th><th>For Period</th><th>Amount (₹)</th><th>Mode</th><th>Notes</th><th></th></tr>
          </thead>
          <tbody id="salaryHistoryBody"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- DataTables -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {
    $('#salaryTable').DataTable({
        pageLength: 10,
        lengthMenu: [5,10,25,50,100],
        order: []
    });

    const payUrl     = "{{ route('salary.pay') }}";
    const historyUrl = "{{ url('attendance_salary_report/payments') }}";
    const deleteUrl  = "{{ url('attendance_salary_report/payments') }}";
    const periodFrom = "{{ $from }}";
    const periodTo   = "{{ $to }}";
    const csrf       = "{{ csrf_token() }}";
    const fmt  = n => (parseFloat(n) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const dmy  = d => d ? String(d).substr(8,2) + '-' + String(d).substr(5,2) + '-' + String(d).substr(0,4) : '-';
    const esc  = s => $('<div>').text(s == null ? '' : s).html();
    const modal = id => bootstrap.Modal.getOrCreateInstance(document.getElementById(id));

    // Pay
    $(document).on('click', '.salary-pay-btn', function(){
        const pending = parseFloat($(this).data('pending')) || 0;
        $('#payStaffId').val($(this).data('id'));
        $('#payStaffName').text($(this).data('name'));
        $('#payPending').text(fmt(pending));
        $('#payAmount').val(pending > 0 ? pending.toFixed(2) : '');
        modal('salaryPayModal').show();
    });

    $('#salaryPayForm').on('submit', function(e){
        e.preventDefault();
        const $btn = $('#paySaveBtn').prop('disabled', true);
        $.post(payUrl, $(this).serialize())
            .done(res => {
                modal('salaryPayModal').hide();
                Swal.fire({ icon: 'success', title: 'Saved', text: res.message }).then(() => location.reload());
            })
            .fail(xhr => {
                let msg = (xhr.responseJSON && (xhr.responseJSON.message)) || 'Could not save the payment.';
                if (xhr.responseJSON && xhr.responseJSON.errors) msg = Object.values(xhr.responseJSON.errors).map(e => e[0]).join('\n');
                Swal.fire({ icon: 'error', title: 'Error', text: msg });
            })
            .always(() => $btn.prop('disabled', false));
    });

    // History
    function loadHistory(id){
        $('#salaryHistoryBody').html('<tr><td colspan="6" class="text-muted">Loading…</td></tr>');
        $.get(historyUrl + '/' + id, { from: periodFrom, to: periodTo }).done(rows => {
            if (!rows.length) {
                $('#salaryHistoryBody').html('<tr><td colspan="6" class="text-muted">No salary payments for this period</td></tr>');
                return;
            }
            let total = 0, html = '';
            rows.forEach(r => {
                total += parseFloat(r.amount) || 0;
                html += `<tr>
                    <td>${dmy(r.payment_date)}</td>
                    <td>${dmy(r.period_from)} to ${dmy(r.period_to)}</td>
                    <td class="fw-bold">₹${fmt(r.amount)}</td>
                    <td>${esc(r.payment_mode || '-')}</td>
                    <td>${esc(r.notes || '-')}</td>
                    <td><button type="button" class="btn btn-sm btn-outline-danger salary-del-btn" data-id="${r.id}" data-staff="${id}">Delete</button></td>
                </tr>`;
            });
            html += `<tr class="fw-bold table-light"><td colspan="2" class="text-end">Total</td><td>₹${fmt(total)}</td><td colspan="3"></td></tr>`;
            $('#salaryHistoryBody').html(html);
        });
    }

    $(document).on('click', '.salary-history-btn', function(){
        $('#histStaffName').text($(this).data('name'));
        loadHistory($(this).data('id'));
        modal('salaryHistoryModal').show();
    });

    $(document).on('click', '.salary-del-btn', function(){
        const id = $(this).data('id');
        Swal.fire({ icon: 'warning', title: 'Delete this payment?', showCancelButton: true, confirmButtonText: 'Delete', confirmButtonColor: '#dc3545' })
            .then(r => {
                if (!r.isConfirmed) return;
                $.post(deleteUrl + '/' + id + '/delete', { _token: csrf })
                    .done(() => location.reload())
                    .fail(() => Swal.fire({ icon: 'error', title: 'Error', text: 'Could not delete the payment.' }));
            });
    });
});
</script>

@endsection
