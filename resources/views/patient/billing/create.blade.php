@extends('layout.admin')

@section('content')
<div class="main-wrapper">
    @include('include.header')
    @include('include.sidebar')

    <div class="page-wrapper">
        <div class="content pb-0">
            <div class="container-fluid">
                <div class="card shadow-lg border-0 rounded-4 p-4 mt-4">
                    <h3 class="mb-4 text-success fw-bold text-center">🏥 Patient Billing Form</h3>
                    <div class="align-end">
                        <label class="form-label fw-bold">Bill ID</label>
                        <input type="text" class="form-control text-center" value="{{ $billCode }}"  readonly style="width:25%;">
                    </div>
                    <form id="billingForm" method="POST" action="{{ route('patient.billing.store') }}">
                        @csrf
                        <input type="hidden" class="form-control text-center" value="{{ $billCode }}" name="bill_id" readonly style="width:25%;">
                        <!-- Select Patient -->
                        <div class="mb-3 row">

                            <div class="col-lg-4">
                                <label class="form-label fw-bold">Bill Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="bill_date" id="bill_date" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-lg-4">
                                <label class="form-label fw-bold">Select Patient <span class="text-danger">*</span></label>
                                <select name="patient_id" id="patient_id" class="form-select select2" required>
                                    <option value="">-- Select Patient --</option>
                                    @foreach($patients as $patient)
                                        <option value="{{ $patient->id }}">{{ $patient->name }} ({{ $patient->ip_number ?? '' }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Pending of the selected patient -->
                        <div id="pendingBox" class="d-none mb-4">
                            <h5 class="fw-bold text-danger mb-3">⏳ Previous Pending</h5>
                            <div id="pendingLoading" class="text-muted d-none">Loading…</div>
                            <div id="pendingContent">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-4">
                                        <div class="border rounded-3 p-3 h-100 bg-light">
                                            <div class="small text-muted">Pending charges</div>
                                            <div class="fs-5 fw-bold" id="pendCharges">₹0.00</div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="border rounded-3 p-3 h-100 bg-light">
                                            <div class="small text-muted" id="pendStayLabel">Monthly stay balance</div>
                                            <div class="fs-5 fw-bold" id="pendStay">₹0.00</div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="border border-danger rounded-3 p-3 h-100">
                                            <div class="small text-muted">Total pending</div>
                                            <div class="fs-4 fw-bold text-danger" id="pendTotal">₹0.00</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered text-center align-middle mb-2">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Date</th>
                                                <th>Bill</th>
                                                <th>Charge</th>
                                                <th>Amount (₹)</th>
                                                <th>Received (₹)</th>
                                                <th>Pending (₹)</th>
                                            </tr>
                                        </thead>
                                        <tbody id="pendingItems"></tbody>
                                    </table>
                                </div>

                                <div class="row g-3 align-items-end">
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold">Pay against pending (₹)</label>
                                        <input type="number" name="pending_payment" id="pending_payment" class="form-control" step="0.01" min="0" value="0">
                                    </div>
                                    <div class="col-md-3">
                                        <button type="button" id="payFullBtn" class="btn btn-outline-success w-100">Pay full pending</button>
                                    </div>
                                    <div class="col-md-5 small text-muted">
                                        Clears the oldest charges first, then the monthly stay balance. Any extra is kept on the monthly stay as advance.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <h5 class="fw-bold mb-2">➕ New Charges</h5>
                        <!-- Billing Table -->
                        <div class="table-responsive">
                            <table class="table table-bordered text-center align-middle" id="billingTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>Category</th>
                                        <th>Amount (₹)</th>
                                        <th>Received (₹)</th>
                                        <th>Pending (₹)</th>
                                        <th>Note</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td>Total</td>
                                        <td id="total_amount">0</td>
                                        <td id="total_received">0</td>
                                        <td id="total_pending">0</td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <!-- Add Row -->
                        <div class="mb-3 mt-2 text-end">
                            <button type="button" id="addRowBtn" class="btn btn-primary">+ Add Category</button>
                        </div>

                        <!-- Medicines from stock -->
                        <h5 class="fw-bold mb-2">💊 Medicines</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered text-center align-middle" id="medicineTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="min-width:320px;">Drug Name · Category · Price</th>
                                        <th style="width:120px;">Qty</th>
                                        <th style="width:150px;">Price (₹)</th>
                                        <th style="width:150px;">Total (₹)</th>
                                        <th style="width:80px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td colspan="3" class="text-end">Medicines total (rounded)</td>
                                        <td id="medicine_total">0.00</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <div class="row g-3 align-items-end mb-4">
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Received for medicines (₹)</label>
                                <input type="number" name="medicine_received" id="medicine_received" class="form-control" step="0.01" min="0" value="0">
                            </div>
                            <div class="col-md-8 text-end">
                                <button type="button" id="addMedicineBtn" class="btn btn-primary">+ Add Medicine</button>
                            </div>
                        </div>

                        <!-- Bill summary -->
                        <div class="row justify-content-end mb-4">
                            <div class="col-lg-5">
                                <table class="table table-bordered mb-0">
                                    <tr><th>Previous pending</th><td class="text-end" id="sumPrevious">0.00</td></tr>
                                    <tr><th>New charges + medicines</th><td class="text-end" id="sumNew">0.00</td></tr>
                                    <tr class="table-light"><th>Total</th><td class="text-end fw-bold" id="sumTotal">0.00</td></tr>
                                    <tr><th>Paying now</th><td class="text-end text-success fw-bold" id="sumPaid">0.00</td></tr>
                                    <tr class="table-warning"><th id="sumBalanceLabel">Balance pending</th><td class="text-end fw-bold" id="sumBalance">0.00</td></tr>
                                </table>
                            </div>
                        </div>

                        <div class="row">
                             <div class="col-lg-6 mb-3">
                            <label class="form-label">Account type</label>
                            <select name="accounttype" id="" class="form-control" required>
                                    <option value="">-- Select Account type --</option>
                                    <option value="Cash">Cash</option>
                                    <option value="Savings-SBI">Savings SBI</option>
                                    <option value="Savings_TMB">Savings TMB</option>
                                    <option value="Current account">Current account</option>
                                    <option value="Others">Others</option>
                                </select>
                        </div>

                        <!-- Payment Mode -->
                            <div class="col-lg-6 mb-3">
                                <label class="form-label fw-bold">Payment Mode <span class="text-danger">*</span></label>
                                <select name="payment_mode" class="form-select" required>
                                    <option value="">-- Select Mode --</option>
                                    <option value="Cash">Cash</option>
                                    <option value="Card">Card</option>
                                    <option value="UPI">UPI</option>
                                    <option value="IMPS">IMPS</option>
                                    <option value="NEFT">NEFT</option>
                                    <option value="NetBanking">Net Banking</option>
                                    <option value="Others">Others</option>
                                </select>
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <button type="submit" id="saveBtn" class="btn btn-success px-5">Save Billing</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/css/select2.min.css" rel="stylesheet" />

<script>
$(document).ready(function(){
    $('.select2').select2({ width: '100%' });

    const categories = @json($categories);
    const medicines  = @json($medicines);
    const summaryUrl = "{{ route('patient.billing.summary', '__ID__') }}";
    const reportsUrl = "{{ route('patient.billing.reports') }}";

    let pending = { total: 0, charges: 0, stay_balance: 0, advance: 0 };
    let medicineCounter = 0;

    const money = n => (parseFloat(n) || 0).toFixed(2);
    const esc = s => $('<div>').text(s == null ? '' : s).html();

    /* ---------- Previous pending ---------- */
    function loadPending(id){
        pending = { total: 0, charges: 0, stay_balance: 0, advance: 0 };
        $('#pending_payment').val(0);
        if(!id){ $('#pendingBox').addClass('d-none'); updateSummary(); return; }

        $('#pendingBox').removeClass('d-none');
        $('#pendingLoading').removeClass('d-none');
        $('#pendingContent').addClass('d-none');

        $.get(summaryUrl.replace('__ID__', id)).done(function(res){
            pending = res;
            $('#pendCharges').text('₹' + money(res.charges));
            if(res.stay_balance < 0){
                $('#pendStayLabel').text('Monthly stay (advance paid)');
                $('#pendStay').html('<span class="text-success">₹' + money(res.advance) + ' advance</span>');
            } else {
                $('#pendStayLabel').text('Monthly stay balance');
                $('#pendStay').text('₹' + money(res.stay_balance));
            }
            $('#pendTotal').text('₹' + money(res.total));

            let rows = '';
            (res.items || []).forEach(function(i){
                rows += `<tr>
                    <td>${esc(i.bill_date)}</td>
                    <td>${esc(i.bill_id)}</td>
                    <td>${esc(i.label)}</td>
                    <td>${money(i.amount)}</td>
                    <td>${money(i.received)}</td>
                    <td class="text-danger fw-bold">${money(i.pending)}</td>
                </tr>`;
            });
            if(res.stay_balance > 0){
                rows += `<tr>
                    <td colspan="2">Till today</td>
                    <td>Monthly Stay Charges</td>
                    <td>${money(res.stay_billed)}</td>
                    <td>${money(res.stay_paid)}</td>
                    <td class="text-danger fw-bold">${money(res.stay_balance)}</td>
                </tr>`;
            }
            if(!rows){ rows = '<tr><td colspan="6" class="text-success">No pending amount for this patient 🎉</td></tr>'; }
            $('#pendingItems').html(rows);

            $('#pendingLoading').addClass('d-none');
            $('#pendingContent').removeClass('d-none');
            updateSummary();
        }).fail(function(){
            $('#pendingLoading').text('Could not load the pending amount.');
        });
    }

    $('#patient_id').on('change', function(){ loadPending($(this).val()); });
    $('#payFullBtn').on('click', function(){ $('#pending_payment').val(money(pending.total)); updateSummary(); });

    /* ---------- New charges (existing rows) ---------- */
    function updateBilling(){
        let totalAmount = 0, totalReceived = 0;

        $('#billingTable tbody tr').each(function(){
            let amount = parseFloat($(this).find('.amount').val()) || 0;
            let received = parseFloat($(this).find('.received').val()) || 0;
            let pendingRow = amount - received;
            $(this).find('.pending').val(pendingRow.toFixed(2));

            totalAmount += amount;
            totalReceived += received;
        });

        $('#total_amount').text(totalAmount.toFixed(2));
        $('#total_received').text(totalReceived.toFixed(2));
        $('#total_pending').text((totalAmount - totalReceived).toFixed(2));
        updateSummary();
    }

    function addRow(){
        let options = '';
        $.each(categories, function(key, label){
            options += `<option value="${key}">${label}</option>`;
        });

        let row = `<tr>
            <td style="width: 250px;">
                <select name="category[]" class="form-select category select2">
                    <option value="">-- Select Category --</option>
                    ${options}
                </select>
            </td>
            <td><input type="number" name="amount[]" class="form-control amount" step="0.01" min="0" value="0"></td>
            <td><input type="number" name="received[]" class="form-control received" step="0.01" min="0" value="0"></td>
            <td><input type="number" class="form-control pending" readonly></td>
           <td>
    <textarea name="note[]" class="form-control" rows="2" placeholder="Add note..."></textarea>
</td>

            <td><button type="button" class="btn btn-danger btn-sm removeRow">X</button></td>
        </tr>`;

        $('#billingTable tbody').append(row);
        $('.select2').select2({ width: '100%' });
        updateBilling();
    }

    $('#addRowBtn').click(addRow);

    $(document).on('click', '.removeRow', function(){
        $(this).closest('tr').remove();
        updateBilling();
    });

    $(document).on('input', '.amount, .received', updateBilling);

    /* ---------- Medicines from stock ---------- */
    function medicineOptions(){
        let html = '<option value="">-- Select Medicine --</option>';
        medicines.forEach(function(m){
            const label = `${m.drug_name} · ${m.category || '-'} · ₹${money(m.selling_price)} (stock ${m.stock})`;
            html += `<option value="${m.id}" data-price="${m.selling_price}" data-stock="${m.stock}" ${m.stock <= 0 ? 'disabled' : ''}>${esc(label)}</option>`;
        });
        return html;
    }

    function addMedicineRow(){
        const i = medicineCounter++;
        const row = `<tr>
            <td class="text-start">
                <select name="medicines[${i}][id]" class="form-select med-select">${medicineOptions()}</select>
                <small class="text-muted med-stock"></small>
            </td>
            <td><input type="number" name="medicines[${i}][qty]" class="form-control med-qty" min="1" step="1" value="1"></td>
            <td><input type="number" name="medicines[${i}][price]" class="form-control med-price" min="0" step="0.01" value="0"></td>
            <td><input type="text" class="form-control med-total" readonly value="0.00"></td>
            <td><button type="button" class="btn btn-danger btn-sm removeMedicine">X</button></td>
        </tr>`;
        const $row = $(row);
        $('#medicineTable tbody').append($row);
        $row.find('.med-select').select2({ width: '100%' });
        updateMedicines();
    }

    function updateMedicines(){
        let total = 0;
        $('#medicineTable tbody tr').each(function(){
            const selected = $(this).find('.med-select').val();
            const qty = parseInt($(this).find('.med-qty').val()) || 0;
            const price = parseFloat($(this).find('.med-price').val()) || 0;
            const line = selected ? qty * price : 0;
            $(this).find('.med-total').val(line.toFixed(2));
            total += line;
        });
        $('#medicine_total').text(Math.round(total).toFixed(2));
        updateSummary();
    }

    $('#addMedicineBtn').on('click', addMedicineRow);

    $(document).on('change', '.med-select', function(){
        const $opt = $(this).find('option:selected');
        const $row = $(this).closest('tr');
        const stock = parseInt($opt.data('stock')) || 0;
        $row.find('.med-price').val(money($opt.data('price')));
        $row.find('.med-qty').attr('max', stock || null);
        $row.find('.med-stock').text($(this).val() ? `In stock: ${stock}` : '');
        updateMedicines();
    });

    $(document).on('input', '.med-qty, .med-price', function(){
        const $row = $(this).closest('tr');
        const max = parseInt($row.find('.med-qty').attr('max')) || 0;
        const qty = parseInt($row.find('.med-qty').val()) || 0;
        $row.find('.med-qty').toggleClass('is-invalid', max > 0 && qty > max);
        updateMedicines();
    });

    $(document).on('click', '.removeMedicine', function(){
        $(this).closest('tr').remove();
        updateMedicines();
    });

    $('#medicine_received, #pending_payment').on('input', updateSummary);

    /* ---------- Bill summary ---------- */
    function updateSummary(){
        const newCharges = (parseFloat($('#total_amount').text()) || 0) + (parseFloat($('#medicine_total').text()) || 0);
        const paid = (parseFloat($('#pending_payment').val()) || 0)
                   + (parseFloat($('#total_received').text()) || 0)
                   + (parseFloat($('#medicine_received').val()) || 0);
        const previous = parseFloat(pending.total) || 0;
        const total = previous + newCharges;
        const balance = total - paid;

        $('#sumPrevious').text(money(previous));
        $('#sumNew').text(money(newCharges));
        $('#sumTotal').text(money(total));
        $('#sumPaid').text(money(paid));
        if(balance < 0){
            $('#sumBalanceLabel').text('Advance');
            $('#sumBalance').text(money(-balance));
        } else {
            $('#sumBalanceLabel').text('Balance pending');
            $('#sumBalance').text(money(balance));
        }
    }

    addRow();

    // Submit form with SweetAlert
    $('#billingForm').submit(function(e){
        e.preventDefault();

        let stockProblem = false;
        $('#medicineTable tbody tr').each(function(){
            const max = parseInt($(this).find('.med-qty').attr('max')) || 0;
            const qty = parseInt($(this).find('.med-qty').val()) || 0;
            if($(this).find('.med-select').val() && max > 0 && qty > max){ stockProblem = true; }
        });
        if(stockProblem){
            Swal.fire({ icon: 'warning', title: 'Not enough stock', text: 'A medicine quantity is more than the stock available.' });
            return;
        }

        const $btn = $('#saveBtn').prop('disabled', true).text('Saving…');
        $.ajax({
            url: $(this).attr('action'),
            type: "POST",
            data: $(this).serialize(),
            success: function(res){
                if(res.pdf_url){
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: res.message || 'Billing saved successfully!',
                        showCancelButton: true,
                        showDenyButton: !!res.bill_url,
                        confirmButtonText: '⬇ Download Bill PDF',
                        denyButtonText: '🧾 View Bill',
                        denyButtonColor: '#0d6efd',
                        cancelButtonText: 'Go to reports'
                    }).then((r) => {
                        if(r.isConfirmed){
                            window.location.href = res.pdf_url;
                            setTimeout(() => window.location.href = res.bill_url || reportsUrl, 2000);
                        } else if(r.isDenied){
                            window.location.href = res.bill_url;
                        } else {
                            window.location.href = reportsUrl;
                        }
                    });
                } else {
                    Swal.fire({ icon: 'success', title: 'Success', text: res.message || 'Billing saved successfully!' })
                        .then(() => { window.location.href = reportsUrl; });
                }
            },
            error: function(xhr){
                let msg = 'Something went wrong.';
                if(xhr.responseJSON){
                    if(xhr.responseJSON.errors){
                        msg = Object.values(xhr.responseJSON.errors).map(e => e[0]).join('\n');
                    } else if(xhr.responseJSON.message){
                        msg = xhr.responseJSON.message;
                    }
                }
                Swal.fire({ icon: 'error', title: 'Error', text: msg });
                $btn.prop('disabled', false).text('Save Billing');
            }
        });
    });
});
</script>
@endsection
