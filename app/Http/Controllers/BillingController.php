<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Support\PatientLedger;
use App\Support\MedicineStock;
use App\Support\ReceiptNo;
use Illuminate\Support\Facades\Schema;
use Barryvdh\DomPDF\Facade\Pdf;

class BillingController extends Controller
{
    /** ================= CREATE BILL FORM ================= */
    public function create()
    {
        $patients = DB::table('patients')
            ->where('discharge_status', 'Pending')
            ->orderBy('name')
            ->get();

        $categories = PatientLedger::ALL_CATEGORIES;
        // Medicines issued from stock are added to the bill automatically (Medicine Issue).
        $categories['medicines'] = 'Medicines (outside purchase only)';

        $billCode = $this->nextBillCode();

        // Medicines from stock (picked in "Medicines" on the billing form; stock goes down like Medicine Issue)
        $medicines = DB::table('medicines')
            ->leftJoin('medicine_categories', 'medicine_categories.id', '=', 'medicines.category_id')
            ->select('medicines.id', 'medicines.drug_name', 'medicines.selling_price', 'medicines.stock',
                     'medicine_categories.medicine_category as category')
            ->orderBy('medicines.drug_name')
            ->get()
            ->map(function ($m) {
                $m->selling_price = (float) $m->selling_price;
                $m->stock = max((int) $m->stock, 0);
                return $m;
            });

        return view('patient.billing.create', compact('patients', 'categories', 'billCode', 'medicines'));
    }

    /** ================= STORE BILL ================= */
    // public function store(Request $request)
    // {
    //     $billId = $request->bill_id;

    //     foreach ($request->category as $index => $category) {
    //         $amount = $request->amount[$index];
    //         $received = $request->received[$index] ?? 0;
    //         $pending = $amount - $received;

    //         DB::table('patient_billings')->insert([
    //             'patient_id' => $request->patient_id,
    //             'bill_id' => $billId,
    //             'bill_date' => $request->bill_date,
    //             'category' => $category,
    //             'amount' => $amount,
    //             'received_amount' => $received,
    //             'pending_amount' => $pending,
    //             'payment_mode' => $request->payment_mode,
    //             'account_type' => $request->accounttype,
    //             'notes' => $request->note[$index] ?? null,
    //             'created_at' => now(),
    //             'updated_at' => now(),
    //         ]);
    //     }

    //     return response()->json(['success' => true, 'message' => 'Billing saved successfully!']);
    // }
    
    /**
     * Save a patient bill in ONE transaction:
     *   1. payment against the patient's existing pending (oldest charges first, then monthly stay)
     *   2. new charges (same patient_billings rows as before)
     *   3. medicines from stock (same storage as Medicine Issue: stock goes down)
     * and keep a receipt so the bill PDF can be downloaded.
     */
    public function store(Request $request)
    {
        $request->validate([
            'patient_id'        => 'required|integer|exists:patients,id',
            'bill_date'         => 'required|date',
            'payment_mode'      => 'required|string|max:20',
            'accounttype'       => 'nullable|string|max:255',
            'pending_payment'   => 'nullable|numeric|min:0',
            'category'          => 'nullable|array',
            'amount'            => 'nullable|array',
            'amount.*'          => 'nullable|numeric|min:0',
            'received'          => 'nullable|array',
            'received.*'        => 'nullable|numeric|min:0',
            'medicines'         => 'nullable|array',
            'medicines.*.id'    => 'nullable|exists:medicines,id',
            'medicines.*.qty'   => 'nullable|integer|min:1',
            'medicines.*.price' => 'nullable|numeric|min:0',
            'medicine_received' => 'nullable|numeric|min:0',
        ]);

        $patientId = (int) $request->patient_id;
        $date      = $request->bill_date;
        $mode      = $request->payment_mode;
        $account   = (string) ($request->accounttype ?? '');

        // New charge rows (empty rows are skipped)
        $lines = [];
        foreach ((array) $request->category as $i => $category) {
            $amount   = round((float) ($request->amount[$i] ?? 0), 2);
            $received = round((float) ($request->received[$i] ?? 0), 2);
            if (!$category || ($amount <= 0 && $received <= 0)) {
                continue;
            }
            $lines[] = [
                'category' => $category,
                'label'    => PatientLedger::label($category),
                'amount'   => $amount,
                'received' => $received,
                'note'     => $request->note[$i] ?? null,
            ];
        }

        $medLines = [];
        foreach ((array) $request->medicines as $m) {
            if (!empty($m['id']) && (int) ($m['qty'] ?? 0) >= 1) {
                $medLines[] = $m;
            }
        }

        $pendingPay  = round((float) ($request->pending_payment ?? 0), 2);
        $medReceived = round((float) ($request->medicine_received ?? 0), 2);

        if (!$lines && !$medLines && $pendingPay <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Add a charge, a medicine, or an amount against the pending balance.',
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($request, $patientId, $date, $mode, $account, $lines, $medLines, $pendingPay, $medReceived) {
                $billId = $this->freshBillCode($request->bill_id);
                $before = $this->dues($patientId);

                // 1. Payment against existing pending
                $allocations = $pendingPay > 0
                    ? $this->payPending($patientId, $pendingPay, $date, $mode, $billId)
                    : [];

                // 2. New charges
                foreach ($lines as $l) {
                    DB::table('patient_billings')->insert([
                        'patient_id'      => $patientId,
                        'bill_id'         => $billId,
                        'bill_date'       => $date,
                        'category'        => $l['category'],
                        'amount'          => $l['amount'],
                        'received_amount' => $l['received'],
                        'pending_amount'  => $l['amount'] - $l['received'],
                        'payment_mode'    => $mode,
                        'account_type'    => $account,
                        'notes'           => $l['note'],
                        'payment_details' => json_encode([[
                            'amount'       => $l['received'],
                            'date'         => $date,
                            'category'     => $l['category'],
                            'payment_mode' => $mode,
                        ]], JSON_UNESCAPED_UNICODE),
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ]);
                }

                // 3. Medicines from stock
                $medicine = $medLines
                    ? $this->issueMedicines($patientId, $medLines, $date, $mode, $account, $medReceived)
                    : null;

                $after = $this->dues($patientId);

                $newCharges = array_sum(array_column($lines, 'amount')) + ($medicine['final_amount'] ?? 0);
                $paidNow    = $pendingPay + array_sum(array_column($lines, 'received')) + ($medicine['received'] ?? 0);

                $receiptId = null;
                if (Schema::hasTable('billing_receipts')) {
                    $receiptId = DB::table('billing_receipts')->insertGetId([
                        'receipt_no'       => $billId,
                        'patient_id'       => $patientId,
                        'bill_date'        => $date,
                        'payment_mode'     => $mode,
                        'account_type'     => $account,
                        'previous_pending' => $before['total'],
                        'pending_paid'     => $pendingPay,
                        'new_charges'      => round($newCharges, 2),
                        'paid_now'         => round($paidNow, 2),
                        'balance_after'    => $after['total'],
                        'advance_after'    => $after['advance'],
                        'details'          => json_encode([
                            // pending as shown on the form when this bill was saved
                            'before'      => [
                                'charges'      => $before['charges'],
                                'stay_balance' => $before['stay_balance'],
                                'stay_billed'  => $before['stay_billed'],
                                'stay_paid'    => $before['stay_paid'],
                                'advance'      => $before['advance'],
                                'total'        => $before['total'],
                                'items'        => collect($before['items'])->values()->all(),
                            ],
                            'allocations' => $allocations,
                            'lines'       => $lines,
                            'medicine'    => $medicine,
                        ], JSON_UNESCAPED_UNICODE),
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);
                }

                return ['bill_id' => $billId, 'receipt_id' => $receiptId, 'has_rows' => count($lines) > 0];
            });
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Billing saved successfully! (Bill ' . $result['bill_id'] . ')',
            'pdf_url' => $result['receipt_id'] ? route('patient.billing.receipt.pdf', $result['receipt_id']) : null,
            'bill_url' => $result['receipt_id'] || $result['has_rows'] ? url('patient/bill/' . $result['bill_id']) : null,
        ]);
    }

    /** Selected patient: pending charges + monthly stay balance (for the billing form). */
    public function patientSummary($id)
    {
        $patient = DB::table('patients')->where('id', $id)->first();
        if (!$patient) {
            return response()->json(['message' => 'Patient not found'], 404);
        }

        return response()->json(['patient' => [
            'name'      => $patient->name,
            'ip_number' => $patient->ip_number,
        ]] + $this->dues((int) $id));
    }

    /** Download the bill PDF, named like "ANTONYSAMY (VRC_26_547) - 08.12.26-IMPS.pdf". */
    public function receiptPdf($id)
    {
        $receipt = DB::table('billing_receipts')->where('id', $id)->first();
        abort_unless($receipt, 404, 'Bill not found');

        $patient = DB::table('patients')->where('id', $receipt->patient_id)->first();
        $d = json_decode($receipt->details ?? '[]', true) ?: [];

        $pdf = Pdf::loadView('patient.billing.receipt_pdf', compact('receipt', 'patient', 'd'))->setPaper('a4');

        return $pdf->download($this->receiptFileName($patient, $receipt));
    }

    /* ---------------------------------------------------------------- helpers */

    /** Pending charges (oldest first) + monthly stay balance. total = what is still to be paid. */
    protected function dues(int $patientId): array
    {
        $summary = PatientLedger::summary($patientId);

        $items = $summary['charges']
            ->filter(fn ($c) => round((float) $c->amount - (float) $c->received_amount, 2) > 0)
            ->map(fn ($c) => [
                'label'     => $c->label,
                'bill_id'   => $c->bill_id,
                'bill_date' => $c->bill_date,
                'amount'    => (float) $c->amount,
                'received'  => (float) $c->received_amount,
                'pending'   => round((float) $c->amount - (float) $c->received_amount, 2),
            ])
            ->values();

        $stayBalance = (float) $summary['stay']['balance'];
        $charges     = round((float) $summary['charges_pending'], 2);

        return [
            'items'          => $items,
            'charges'        => $charges,
            'stay_balance'   => round($stayBalance, 2),
            'stay_billed'    => (float) $summary['stay']['billed'],
            'stay_paid'      => (float) $summary['stay']['paid'],
            'monthly_rate'   => (float) $summary['stay']['monthly_rate'],
            'total'          => round($charges + max($stayBalance, 0), 2),
            'advance'        => round(max(-$stayBalance, 0), 2),
        ];
    }

    /**
     * Spread a payment over the patient's dues: oldest pending charges first,
     * then the monthly stay (anything left over is kept there as advance).
     */
    protected function payPending(int $patientId, float $amount, string $date, string $mode, string $ref): array
    {
        $left = round($amount, 2);
        $allocations = [];

        $rows = DB::table('patient_billings')
            ->where('patient_id', $patientId)
            ->whereRaw('amount - received_amount > 0')
            ->orderBy('bill_date')->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($rows as $row) {
            if ($left <= 0) {
                break;
            }
            $due = round((float) $row->amount - (float) $row->received_amount, 2);
            $pay = round(min($due, $left), 2);
            if ($pay <= 0) {
                continue;
            }

            if (($row->source ?? null) === 'medicine') {
                // stored on the medicine bill and mirrored back here
                PatientLedger::addMedicinePayment($row->source_ref, $pay, $date, $mode);
            } else {
                $details = json_decode($row->payment_details ?? '[]', true);
                if (!is_array($details)) {
                    $details = [];
                }
                $details[] = [
                    'amount'       => $pay,
                    'date'         => $date,
                    'category'     => $row->category,
                    'payment_mode' => $mode,
                    'receipt'      => $ref,
                ];
                $newReceived = (float) $row->received_amount + $pay;

                DB::table('patient_billings')->where('id', $row->id)->update([
                    'received_amount' => $newReceived,
                    'pending_amount'  => max((float) $row->amount - $newReceived, 0),
                    'payment_details' => json_encode($details, JSON_UNESCAPED_UNICODE),
                    'updated_at'      => now(),
                ]);
            }

            $allocations[] = [
                'label'     => PatientLedger::label($row->category),
                'bill_id'   => $row->bill_id,
                'bill_date' => $row->bill_date,
                'due'       => $due,
                'paid'      => $pay,
            ];
            $left = round($left - $pay, 2);
        }

        if ($left > 0) {
            $bill = DB::table('patient_bills')->where('patient_id', $patientId)->orderByDesc('id')->lockForUpdate()->first();
            if (!$bill) {
                throw new \RuntimeException('The amount is more than the pending charges, and this patient has no monthly bill to take the rest.');
            }

            $stayDue  = max((float) PatientLedger::stay($patientId)['balance'], 0);
            $payments = json_decode($bill->payments ?? '[]', true) ?: [];
            $payments[] = ReceiptNo::ensure([
                'amount'  => $left,
                'date'    => $date,
                'mode'    => $mode,
                'remarks' => 'Patient Billing ' . $ref,
            ]);

            DB::table('patient_bills')->where('id', $bill->id)->update([
                'received_amount' => (float) $bill->received_amount + $left,
                'pending_amount'  => (float) $bill->pending_amount - $left,
                'payments'        => json_encode($payments),
                'updated_at'      => now(),
            ]);

            $allocations[] = [
                'label'     => $left > $stayDue ? 'Monthly Stay Charges (incl. advance)' : 'Monthly Stay Charges',
                'bill_id'   => null,
                'bill_date' => null,
                'due'       => round($stayDue, 2),
                'paid'      => $left,
            ];
        }

        return $allocations;
    }

    /** Medicines picked on the billing form: same storage as Medicine Issue (stock goes down). */
    protected function issueMedicines(int $patientId, array $medLines, string $date, string $mode, string $account, float $received): array
    {
        $medBillId = 'BILL' . date('YmdHis');
        while (DB::table('medicine_bill')->where('bill_id', $medBillId)->exists()) {
            $medBillId = 'BILL' . date('YmdHis') . random_int(10, 99);
        }
        $time = now()->format('h:i A');

        $overall = 0;
        $items = [];
        foreach ($medLines as $m) {
            $medicine = DB::table('medicines')
                ->leftJoin('medicine_categories', 'medicine_categories.id', '=', 'medicines.category_id')
                ->where('medicines.id', $m['id'])
                ->select('medicines.*', 'medicine_categories.medicine_category')
                ->first();

            $qty   = (int) $m['qty'];
            $price = isset($m['price']) && $m['price'] !== '' ? (float) $m['price'] : (float) $medicine->selling_price;

            // throws when there is not enough stock -> whole bill is rolled back
            MedicineStock::issue((int) $m['id'], $qty, [
                'patient_id' => $patientId,
                'reference'  => $medBillId,
            ]);

            DB::table('medicine_issues')->insert([
                'bill_id'    => $medBillId,
                'patient_id' => $patientId,
                'drug_id'    => $m['id'],
                'drug_count' => $qty,
                'complaints' => null,
                'price'      => $price,
                'line_total' => $price * $qty,
                'issue_date' => $date,
                'issue_time' => $time,
                'from_date'  => $date,
                'to_date'    => $date,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $items[] = [
                'name'     => $medicine->drug_name,
                'category' => $medicine->medicine_category,
                'qty'      => $qty,
                'price'    => $price,
                'total'    => round($price * $qty, 2),
            ];
            $overall += $price * $qty;
        }

        $final    = round($overall);
        $received = min($received, $final);

        // Medicine Issue keeps the hospital account as payment_categories.id where it can
        $accountRef = DB::table('payment_categories')->where('payment_category', $account)->value('id') ?? ($account !== '' ? $account : '-');

        DB::table('medicine_bill')->insert([
            'bill_id'          => $medBillId,
            'hospital_account' => $accountRef,
            'patient_id'       => $patientId,
            'overall_total'    => $overall,
            'round_off'        => $final - $overall,
            'final_amount'     => $final,
            'payment_mode'     => $mode,
            'initial_payment'  => $received,
            'pending_payment'  => max($final - $received, 0),
            'issue_date'       => $date,
            'from_date'        => $date,
            'to_date'          => $date,
            'issue_time'       => $time,
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        PatientLedger::syncMedicineBill($medBillId);

        return [
            'bill_id'      => $medBillId,
            'items'        => $items,
            'final_amount' => $final,
            'received'     => $received,
        ];
    }

    /** The Patient Billing save that made this bill: by bill no (B00012) or by its medicine bill (BILL...). */
    protected function receiptForBill(string $billId, $patientId = null)
    {
        if (!Schema::hasTable('billing_receipts')) {
            return null;
        }

        $receipt = DB::table('billing_receipts')->where('receipt_no', $billId)->orderByDesc('id')->first();
        if ($receipt) {
            return $receipt;
        }

        return DB::table('billing_receipts')
            ->when($patientId, fn ($q) => $q->where('patient_id', $patientId))
            ->where('details', 'like', '%' . $billId . '%')
            ->orderByDesc('id')
            ->get()
            ->first(function ($r) use ($billId) {
                $d = json_decode($r->details ?? '[]', true) ?: [];
                return ($d['medicine']['bill_id'] ?? null) === $billId;
            });
    }

    /** Next bill code shown on the form (B00001, B00002, ...). */
    protected function nextBillCode(): string
    {
        $next = (int) DB::table('patient_billings')->max('id') + 1;
        if (Schema::hasTable('billing_receipts')) {
            $next = max($next, (int) DB::table('billing_receipts')->max('id') + 1);
        }
        return 'B' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }

    /** Use the form's bill code unless another bill already took it. */
    protected function freshBillCode(?string $code): string
    {
        $code = trim((string) $code) ?: $this->nextBillCode();
        $taken = fn ($c) => DB::table('patient_billings')->where('bill_id', $c)->exists()
            || (Schema::hasTable('billing_receipts') && DB::table('billing_receipts')->where('receipt_no', $c)->exists());

        if ($taken($code)) {
            $code = $this->nextBillCode();
            $n = (int) substr($code, 1);
            while ($taken($code)) {
                $code = 'B' . str_pad(++$n, 5, '0', STR_PAD_LEFT);
            }
        }
        return $code;
    }

    /** "ANTONYSAMY (VRC_26_547) - 08.12.26-IMPS.pdf" */
    protected function receiptFileName($patient, $receipt): string
    {
        $name = mb_strtoupper(trim($patient->name ?? 'PATIENT'));
        // "Vrc/26/63" -> "VRC_26_63"
        $ip   = mb_strtoupper(preg_replace('#[\\\\/\s]+#', '_', trim((string) ($patient->ip_number ?? ''))));
        $file = $name . ($ip !== '' ? ' (' . $ip . ')' : '')
            . ' - ' . \Carbon\Carbon::parse($receipt->bill_date)->format('d.m.y')
            . ($receipt->payment_mode ? '-' . mb_strtoupper($receipt->payment_mode) : '');

        $file = preg_replace('/[\\\\\/:*?"<>|]+/', '-', $file);
        return trim(preg_replace('/\s+/', ' ', $file)) . '.pdf';
    }

    /** ================= BILL REPORT ================= */
    // public function patientbillreports()
    // {
    //     $patients = DB::table('patient_billings')
    //         ->leftJoin('patients', 'patient_billings.patient_id', '=', 'patients.id')
    //         ->select(
    //             'patient_billings.bill_id',
    //             'patients.id as patient_id',
    //             'patients.ip_number',
    //             'patients.name as patient_name',
    //             DB::raw('GROUP_CONCAT(DISTINCT patient_billings.category SEPARATOR ", ") as categories'),
    //             DB::raw('SUM(patient_billings.amount) as total_amount'),
    //             DB::raw('SUM(patient_billings.received_amount) as total_received'),
    //             DB::raw('(SUM(patient_billings.amount) - SUM(patient_billings.received_amount)) as total_pending'),
    //             DB::raw('MAX(patient_billings.payment_mode) as payment_mode'),
    //             DB::raw('MAX(patient_billings.account_type) as account_type'),
    //             DB::raw('MAX(patient_billings.bill_date) as bill_date')
    //         )
    //         ->groupBy('patient_billings.bill_id', 'patients.id', 'patients.ip_number', 'patients.name')
    //         ->where('patients.discharge_status', 'Pending')
    //         ->get();

    //     return view('patient.billing.report', compact('patients'));
    // }

    // /** ================= BILL DETAILS ================= */
    // public function getPatientBillingDetails($bill_id)
    // {
    //     $details = DB::table('patient_billings')
    //         ->leftJoin('patients', 'patient_billings.patient_id', '=', 'patients.id')
    //         ->where('patient_billings.bill_id', $bill_id)
    //         ->select(
    //             'patient_billings.id',
    //             'patients.name as patient_name',
    //             'patients.ip_number',
    //             'patient_billings.bill_id',
    //             'patient_billings.category',
    //             'patient_billings.amount',
    //             'patient_billings.received_amount',
    //             DB::raw('(patient_billings.amount - patient_billings.received_amount) as pending_amount'),
    //             'patient_billings.payment_mode',
    //             'patient_billings.created_at'
    //         )
    //         ->orderBy('patient_billings.id', 'asc')
    //         ->get();

    //     return response()->json($details);
    // }
    
     /** =========================================
     *  BILL REPORT (MAIN TABLE LIST)
     * ========================================= */
 public function patientbillreports()
{
    $patients = DB::table('patient_billings')
        ->leftJoin('patients', 'patient_billings.patient_id', '=', 'patients.id')
        ->select(
            'patient_billings.bill_id',
            'patients.id as patient_id',
            'patients.ip_number',
            'patients.name as patient_name',

            DB::raw('GROUP_CONCAT(DISTINCT patient_billings.id SEPARATOR ",") as billing_ids'),
            DB::raw('GROUP_CONCAT(DISTINCT patient_billings.category SEPARATOR ", ") as categories'),
            DB::raw('SUM(patient_billings.amount) as total_amount'),
            DB::raw('SUM(patient_billings.received_amount) as total_received'),
            DB::raw('(SUM(patient_billings.amount) - SUM(patient_billings.received_amount)) as total_pending'),

            DB::raw('MAX(patient_billings.payment_mode) as payment_mode'),
            DB::raw('MAX(patient_billings.account_type) as account_type'),
            DB::raw('MAX(patient_billings.payment_details) as payment_details')
        )
        ->where('patients.discharge_status', 'Pending')
        ->groupBy(
            'patient_billings.bill_id',
            'patients.id',
            'patients.ip_number',
            'patients.name'
        )
        ->get();

    foreach ($patients as $p) {
        $details = json_decode($p->payment_details, true);
        $p->bill_date = $details[0]['date'] ?? null;
    }

    // Every save from Patient Billing > Create Bill (pending payments, new charges, medicines)
    $entries = collect();
    if (Schema::hasTable('billing_receipts')) {
        $entries = DB::table('billing_receipts')
            ->leftJoin('patients', 'patients.id', '=', 'billing_receipts.patient_id')
            ->select('billing_receipts.*', 'patients.name as patient_name', 'patients.ip_number')
            ->orderByDesc('billing_receipts.id')
            ->get()
            ->map(function ($r) {
                $d = json_decode($r->details ?? '[]', true) ?: [];
                $parts = [];
                foreach ($d['allocations'] ?? [] as $a) {
                    $parts[] = 'Pending ' . $a['label'] . ' ₹' . number_format($a['paid'], 2);
                }
                foreach ($d['lines'] ?? [] as $l) {
                    $parts[] = $l['label'] . ' ₹' . number_format($l['amount'], 2)
                        . ' (paid ₹' . number_format($l['received'], 2) . ')';
                }
                if (!empty($d['medicine'])) {
                    $names = collect($d['medicine']['items'] ?? [])->map(fn ($m) => $m['name'] . ' x' . $m['qty'])->implode(', ');
                    $parts[] = 'Medicines ₹' . number_format($d['medicine']['final_amount'], 2)
                        . ' (paid ₹' . number_format($d['medicine']['received'], 2) . ')' . ($names ? ': ' . $names : '');
                }
                $r->summary  = $parts;
                $r->bill_url = url('patient/bill/' . $r->receipt_no);
                $r->pdf_url  = route('patient.billing.receipt.pdf', $r->id);
                return $r;
            });
    }

    return view('patient.billing.report', compact('patients', 'entries'));
}



public function getPatientBillingDetails($bill_id)
{
    $items = DB::table('patient_billings')
        ->where('bill_id', $bill_id)
        ->select('id','category','amount','received_amount','pending_amount','payment_details')
        ->get();

    foreach ($items as $i) {
        $i->payment_history = json_decode($i->payment_details, true) ?? [];
    }

    return response()->json($items);
}




    /** ================= GET SINGLE BILL ITEM ================= */
    public function getBillingItem($id)
    {
        $item = DB::table('patient_billings')->where('id', $id)->first();
        return $item ? response()->json($item) : response()->json(['message' => 'Item not found'], 404);
    }

    /** ================= UPDATE BILL ITEM ================= */
//   public function updateBillingItem(Request $request, $id)
// {
//     // ✅ 1. Validate all input fields
//     $validated = $request->validate([
//         'category'          => 'nullable|string|max:255',
//         'description'       => 'nullable|string|max:500',
//         'quantity'          => 'nullable|numeric|min:0',
//         'rate'              => 'nullable|numeric|min:0',
//         'amount'            => 'required|numeric|min:0',
//         'received_amount'   => 'required|numeric|min:0',
//         'payment_mode'      => 'required|string|max:50',
//         'payment_reference' => 'nullable|string|max:255',
//         'remarks'           => 'nullable|string|max:500',
//         'bill_date'         => 'required|date', // ✅ Added validation
//     ]);

//     // ✅ 2. Check if the billing record exists
//     $item = DB::table('patient_billings')->where('id', $id)->first();
//     if (!$item) {
//         return response()->json(['message' => 'Billing record not found.'], 404);
//     }

//     // ✅ 3. Calculate derived values
//     $validated['pending_amount'] = max($validated['amount'] - $validated['received_amount'], 0);
//     $validated['updated_at'] = now();

//     // ✅ 4. Update record
//     DB::table('patient_billings')->where('id', $id)->update($validated);

//     // ✅ 5. Return success response
//     return response()->json([
//         'success' => true,
//         'message' => 'Billing item updated successfully.',
//     ]);
// }
public function updateBillingItem(Request $r, $id)
{
    $r->validate([
        "bill_date"        => "required|date",
        "category"         => "required",
        "amount"           => "required|numeric",
        "received_amount"  => "required|numeric",
        "payment_mode"     => "required",
        "json_index"       => "required|numeric"
    ]);

    $item = DB::table("patient_billings")->where("id", $id)->first();

    if (!$item) {
        return response()->json(["message" => "Not found"], 404);
    }

    if (($item->source ?? null) === 'medicine') {
        return response()->json(['message' => 'This medicine charge comes from Medicine Issue (' . $item->source_ref . '). Edit or delete it from Medicine > View Medicine Issue.'], 422);
    }


    // Decode JSON
    $details = json_decode($item->payment_details, true);
    if (!is_array($details)) $details = [];

    $i = $r->json_index;

    // Update only the selected JSON row
    if (isset($details[$i])) {
        $details[$i]['amount']       = $r->received_amount;
        $details[$i]['date']         = $r->bill_date;
        $details[$i]['category']     = $r->category;
        $details[$i]['payment_mode'] = $r->payment_mode;
    }

    // Recalculate received
    $total_received = array_sum(array_column($details, 'amount'));

    $pending = floatval($r->amount) - $total_received;

    DB::table("patient_billings")->where("id", $id)->update([
        "bill_date"        => $r->bill_date,
        "category"         => $r->category,
        "amount"           => $r->amount,
        "received_amount"  => $total_received,
        "pending_amount"   => $pending,
        "payment_mode"     => $r->payment_mode,
        "payment_details"  => json_encode($details),
        "updated_at"       => now(),
    ]);

    return response()->json(["message" => "Updated Successfully"]);
}






    /** ================= DELETE BILL ITEM ================= */
    public function deleteBillingItem($id)
    {
        $item = DB::table('patient_billings')->where('id', $id)->first();
        if (!$item) return response()->json(['message' => 'Item not found'], 404);
        if (($item->source ?? null) === 'medicine') {
            return response()->json(['message' => 'This medicine charge comes from Medicine Issue (' . $item->source_ref . '). Delete it from Medicine > View Medicine Issue.'], 422);
        }

        DB::table('patient_billings')->where('id', $id)->delete();
        return response()->json(['message' => 'Billing item deleted successfully.']);
    }
    
    public function deleteBillingPayment(Request $r, $id)
{
    // Bill ID
    $billing = DB::table('patient_billings')->where('id', $id)->first();
    if (!$billing) {
        return response()->json(['message' => 'Billing record not found'], 404);
    }
    if (($billing->source ?? null) === 'medicine') {
        return response()->json(['message' => 'Medicine payments are managed from Medicine > View Medicine Issue.'], 422);
    }

    // Required key - JSON item ID
    $delete_item_id = $r->bill_item_id;  // <-- coming from AJAX

    // Decode JSON
    $details = json_decode($billing->payment_details, true);
    if (!is_array($details)) $details = [];

    // --------------------------------------
    // REMOVE ITEM FROM JSON
    // --------------------------------------
    $details = array_filter($details, function ($item) use ($delete_item_id) {
        return $item['bill_item_id'] != $delete_item_id;
    });

    // Re-index array (important)
    $details = array_values($details);

    // --------------------------------------
    // RECALCULATE TOTAL RECEIVED
    // --------------------------------------
    $total_received = 0;
    foreach ($details as $d) {
        $total_received += floatval($d['amount']);
    }

    // --------------------------------------
    // CALCULATE NEW PENDING
    // --------------------------------------
    $pending = floatval($billing->amount) - $total_received;

    // --------------------------------------
    // UPDATE DATABASE
    // --------------------------------------
    DB::table('patient_billings')->where('id', $id)->update([
        'received_amount'  => $total_received,
        'pending_amount'   => $pending,
        'payment_details'  => json_encode($details),
        'updated_at'       => now()
    ]);

    return response()->json([
        'message' => "Payment entry removed successfully.",
        'received_amount' => $total_received,
        'pending_amount'  => $pending,
        'payment_details' => $details
    ]);
}


    /** ================= PENDING CATEGORY ================= */
    public function getPendingCategories($patientId)
    {
        $pending = DB::table('patient_billings')
            ->select('category', DB::raw('SUM(pending_amount) as pending_amount'), DB::raw('MAX(bill_id) as bill_id'))
            ->where('patient_id', $patientId)
            ->where('pending_amount', '>', 0)
            ->groupBy('category')
            ->get();

        return response()->json($pending);
    }

    /** ================= ADD PAYMENT ================= */
    // public function addPayment(Request $request)
    // {
    //     $request->validate([
    //         'patient_id' => 'required',
    //         'category' => 'required',
    //         'received_amount' => 'required|numeric|min:0.01',
    //         'payment_mode' => 'required',
    //         'payment_date' => 'required|date',
    //     ]);

    //     $billing = DB::table('patient_billings')
    //         ->where('patient_id', $request->patient_id)
    //         ->where('category', $request->category)
    //         ->where('pending_amount', '>', 0)
    //         ->first();

    //     if (!$billing) {
    //         return response()->json(['error' => 'No pending amount found for this category'], 404);
    //     }

    //     $newReceived = $billing->received_amount + $request->received_amount;
    //     $newPending = max($billing->amount - $newReceived, 0);

    //     DB::table('patient_billings')
    //         ->where('id', $billing->id)
    //         ->update([
    //             'received_amount' => $newReceived,
    //             'pending_amount' => $newPending,
    //             'payment_mode' => $request->payment_mode,
    //             'updated_at' => now(),
    //         ]);

    //     return response()->json(['success' => true, 'message' => 'Payment added successfully.']);
    // }
    
   public function addPayment(Request $request)
{
    $request->validate([
        'billing_id'     => 'required',
        'category'       => 'required',
        'received_amount'=> 'required|numeric|min:1',
        'payment_date'   => 'required|date',
        'payment_mode'   => 'required'
    ]);

    // Get relevant billing row
    $billing = DB::table('patient_billings')
        ->where('bill_id', $request->billing_id)
        ->where('category', $request->category)
        ->first();

    if (!$billing) {
        return response()->json(['message' => 'Billing category not found'], 404);
    }

    // Medicine charges: the payment is stored on the medicine bill and mirrored here
    if (($billing->source ?? null) === 'medicine') {
        if ((float) $request->received_amount > (float) $billing->pending_amount) {
            return response()->json(['message' => 'Amount is more than the pending amount.'], 422);
        }
        DB::transaction(function () use ($billing, $request) {
            PatientLedger::addMedicinePayment($billing->source_ref, (float) $request->received_amount, $request->payment_date, $request->payment_mode);
        });
        return response()->json(['success' => true, 'message' => 'Payment added successfully.']);
    }

    // Update received & pending
    $newReceived = $billing->received_amount + $request->received_amount;
    $newPending  = max($billing->amount - $newReceived, 0);

    // Prepare payment details history JSON
    $paymentHistory = [];

    if (!empty($billing->payment_details)) {
        $paymentHistory = json_decode($billing->payment_details, true);
        if (!is_array($paymentHistory)) {
            $paymentHistory = [];
        }
    }

    // Add new record
    $paymentHistory[] = [
        'amount'       => $request->received_amount,
        'date'         => $request->payment_date,
        'category'     => $request->category,
        'payment_mode' => $request->payment_mode,
    ];

    // Update DB
    DB::table('patient_billings')
        ->where('id', $billing->id)
        ->update([
            'received_amount' => $newReceived,
            'pending_amount'  => $newPending,
            'payment_details' => json_encode($paymentHistory, JSON_UNESCAPED_UNICODE),
            'payment_mode'    => $request->payment_mode,
            'updated_at'      => now(),
        ]);

    return response()->json([
        'success' => true,
        'message' => 'Payment added successfully.'
    ]);
}



    public function getPendingByBillingId($billId)
    {
        $billings = DB::table('patient_billings')
            ->where('bill_id', $billId)
            ->where('pending_amount', '>', 0)
            ->select('id', 'category', 'pending_amount', 'bill_id')
            ->get();
    
        return response()->json($billings);
    }


    /** ================= VIEW BILL ================= */
    public function viewBill($bill_id)
    {
        $bill = DB::table('patient_billings')
            ->leftJoin('patients', 'patient_billings.patient_id', '=', 'patients.id')
            ->select(
                'patients.id as patient_id',
                'patients.ip_number',
                'patients.name as patient_name',
                'patient_billings.bill_id',
                DB::raw('SUM(patient_billings.amount) as total_amount'),
                DB::raw('SUM(patient_billings.received_amount) as total_received'),
                DB::raw('(SUM(patient_billings.amount) - SUM(patient_billings.received_amount)) as total_pending'),
                DB::raw('MAX(patient_billings.created_at) as bill_date')
            )
            ->where('patient_billings.bill_id', $bill_id)
            ->groupBy('patients.id', 'patients.ip_number', 'patients.name', 'patient_billings.bill_id')
            ->first();

        $receipt = $this->receiptForBill($bill_id, $bill->patient_id ?? null);

        // A bill saved only as a payment against pending has no patient_billings rows
        if (!$bill && $receipt) {
            $patient = DB::table('patients')->where('id', $receipt->patient_id)->first();
            $bill = (object) [
                'patient_id'     => $receipt->patient_id,
                'ip_number'      => $patient->ip_number ?? '',
                'patient_name'   => $patient->name ?? '',
                'bill_id'        => $bill_id,
                'total_amount'   => 0,
                'total_received' => 0,
                'total_pending'  => 0,
                'bill_date'      => $receipt->bill_date,
            ];
        }

        if (!$bill) abort(404, 'Bill not found');

        $billingRecords = DB::table('patient_billings')
            ->where('bill_id', $bill_id)
            ->orderBy('id', 'asc')
            ->get();

        $receiptData = $receipt ? (json_decode($receipt->details ?? '[]', true) ?: []) : [];
        $medicineBillIds = array_filter([$bill_id, $receiptData['medicine']['bill_id'] ?? null]);

        // Medicines of a medicine bill (Medicine Issue or Patient Billing > Medicines)
        $medicineItems = DB::table('medicine_issues')
            ->leftJoin('medicines', 'medicines.id', '=', 'medicine_issues.drug_id')
            ->leftJoin('medicine_categories', 'medicine_categories.id', '=', 'medicines.category_id')
            ->whereIn('medicine_issues.bill_id', $medicineBillIds)
            ->select('medicines.drug_name', 'medicine_categories.medicine_category as category',
                     'medicine_issues.drug_count', 'medicine_issues.price', 'medicine_issues.line_total')
            ->orderBy('medicine_issues.id')
            ->get();

        // Payments made on this bill (date, charge, mode, amount)
        $billPayments = collect($billingRecords)->flatMap(function ($row) {
            $label = PatientLedger::label($row->category);
            return collect(json_decode($row->payment_details ?? '[]', true) ?: [])
                ->filter(fn ($p) => (float) ($p['amount'] ?? 0) > 0)
                ->map(fn ($p) => [
                    'date'   => $p['date'] ?? null,
                    'label'  => $label,
                    'mode'   => $p['payment_mode'] ?? $row->payment_mode,
                    'amount' => (float) $p['amount'],
                ]);
        })->sortBy('date')->values();

        // Patient's pending balance as on today
        $patientDues = !empty($bill->patient_id) ? $this->dues((int) $bill->patient_id) : null;

        return view('patient.bill_view', compact('bill', 'billingRecords', 'medicineItems', 'receipt', 'receiptData', 'billPayments', 'patientDues'));
    }
    
 
 
// public function reports(Request $request)
// {
//     $query = DB::table('patient_bills')
//         ->leftJoin('patients', 'patient_bills.patient_id', '=', 'patients.id')
//         ->leftJoin('patient_billings', 'patient_billings.patient_id', '=', 'patients.id')
//         ->select(
//             'patient_bills.id',
//             'patient_bills.patient_id',
//             'patient_bills.monthly_amount as default_monthly_amount',
//             'patient_bills.monthly_bills',
//             'patient_bills.received_amount',
//             'patient_bills.payments',
//             'patients.ip_number',
//             'patients.name',
//             'patients.contact_number',
//             'patients.date_of_admission',
//             'patients.discharge_date',
//             'patients.discharge_status',
//             DB::raw('COALESCE(SUM(patient_billings.amount),0) as billing_amount'),
//             DB::raw('COALESCE(SUM(patient_billings.received_amount),0) as billing_received')
//         )
//         ->where('patients.discharge_status', 'Pending')
//         ->groupBy(
//             'patient_bills.id',
//             'patient_bills.patient_id',
//             'patient_bills.monthly_amount',
//             'patient_bills.monthly_bills',
//             'patient_bills.received_amount',
//             'patient_bills.payments',
//             'patients.ip_number',
//             'patients.name',
//             'patients.contact_number',
//             'patients.date_of_admission',
//             'patients.discharge_date',
//             'patients.discharge_status'
//         );

//     // Apply filter
//     if ($request->filled('from_date') && $request->filled('to_date')) {
//         $query->whereBetween('patients.date_of_admission', [
//             $request->from_date,
//             $request->to_date
//         ]);
//     }

//     $reports = $query->orderBy('patients.date_of_admission', 'desc')->get()
//         ->map(function ($bill) {

//             $monthlyBills = json_decode($bill->monthly_bills ?? '[]', true) ?: [];
//             $payments = json_decode($bill->payments ?? '[]', true) ?: [];

//             $admission = Carbon::parse($bill->date_of_admission);
//             $discharge = Carbon::parse($bill->discharge_date ?? now());

//             // Full months count
//             $monthsStayed = $admission->diffInMonths($discharge);

//             // Extra days
//             $extraDays = $admission->copy()->addMonths($monthsStayed)->diffInDays($discharge);

//             // Sort monthly_bills
//             usort($monthlyBills, fn($a, $b) => strtotime($a['from_date']) <=> strtotime($b['from_date']));

//             $filledBills = [];
//             $currentStart = $admission->copy();

//             // ================================
//             // FULL MONTH CALCULATION
//             // ================================
//             for ($i = 0; $i < $monthsStayed; $i++) {

//                 $monthStart = $currentStart->copy();
//                 $monthEnd   = $monthStart->copy()->addMonth();

//                 // Check active monthly rate
//                 $activeRate = (float)$bill->default_monthly_amount;
//                 foreach ($monthlyBills as $mb) {
//                     if ($monthStart->gte(Carbon::parse($mb['from_date']))) {
//                         $activeRate = (float)$mb['amount'];
//                     }
//                 }

//                 $filledBills[] = [
//                     'month_label' => ($i+1) . match($i+1) {
//                         1 => "st Month",
//                         2 => "nd Month",
//                         3 => "rd Month",
//                         default => "th Month"
//                     },
//                     'amount' => $activeRate,
//                     'period' => $monthStart->format('d-m-Y') . " to " . $monthEnd->format('d-m-Y'),
//                 ];

//                 $currentStart->addMonth();
//             }

//             // ================================
//             // EXTRA DAYS CALCULATION
//             // ================================
//             if ($extraDays > 0) {

//                 $lastRate = (float)$bill->default_monthly_amount;

//                 foreach ($monthlyBills as $mb) {
//                     if ($discharge->gte(Carbon::parse($mb['from_date']))) {
//                         $lastRate = (float)$mb['amount'];
//                     }
//                 }

//                 $dailyRate = $lastRate / 30;
//                 $partialAmount = round($dailyRate * $extraDays, 2);

//                 $extraStart = $discharge->copy()->subDays($extraDays);

//                 $filledBills[] = [
//                     'month_label' => "Extra Days",
//                     'amount' => $partialAmount,
//                     'period' => $extraStart->format('d-m-Y') . " to " . $discharge->format('d-m-Y'),
//                 ];
//             }

//             // ================================
//             // TOTAL CALCULATIONS
//             // ================================

//             // Monthly & extra days sum
//             $monthlyTotal = collect($filledBills)->sum('amount');

//             // Add patient_billings amounts
//             $billingAmount = (float)$bill->billing_amount;
//             $billingReceived = (float)$bill->billing_received;

//             $bill->filled_months = $filledBills;
//             $bill->months_stayed = $monthsStayed;
//             $bill->extra_days = $extraDays;

//             // FINAL TOTAL BILLED
//             $bill->total_billed = $monthlyTotal + $billingAmount;

//             // FINAL TOTAL PAID
//             $bill->total_paid = (float)$bill->received_amount + $billingReceived;

//             // PENDING
//             $bill->pending = $bill->total_billed - $bill->total_paid;

//             return $bill;
//         });

//     // Summary totals
//     $totalMonthly = $reports->sum('total_billed');
//     $totalReceived = $reports->sum('total_paid');
//     $totalPending = $reports->sum('pending');

//     return view('patient.income_reports', compact('reports', 'totalMonthly', 'totalReceived', 'totalPending'));
// }
public function reports(Request $request)
{
    $from = $request->from_date;
    $to   = $request->to_date;

    $query = DB::table('patient_bills')
        ->leftJoin('patients', 'patient_bills.patient_id', '=', 'patients.id')
        ->leftJoin('patient_billings', 'patient_billings.patient_id', '=', 'patients.id')
        ->select(
            'patient_bills.id',
            'patient_bills.patient_id',
            'patient_bills.monthly_amount as default_monthly_amount',
            'patient_bills.monthly_bills',
            'patient_bills.payments',
            'patients.ip_number',
            'patients.name',
            'patients.contact_number',
            'patients.date_of_admission',
            'patients.discharge_date',
            'patients.discharge_status',

            DB::raw('COALESCE(SUM(patient_billings.amount),0) AS billing_amount'),

            // IMPORTANT FIX
            DB::raw("GROUP_CONCAT(patient_billings.payment_details SEPARATOR '||') AS all_payment_details")
        )
        ->where('patients.discharge_status', 'Pending')
        ->groupBy(
            'patient_bills.id',
            'patient_bills.patient_id',
            'patient_bills.monthly_amount',
            'patient_bills.monthly_bills',
            'patient_bills.payments',
            'patients.ip_number',
            'patients.name',
            'patients.contact_number',
            'patients.date_of_admission',
            'patients.discharge_date',
            'patients.discharge_status'
        );

    $rows = $query->orderBy('patients.date_of_admission', 'desc')->get();

    $reports = $rows->map(function ($bill) use ($from, $to) {

        // -----------------------------
        // Decode monthly bill rates
        // -----------------------------
        $monthlyBills = json_decode($bill->monthly_bills ?? '[]', true) ?: [];

        // -----------------------------
        // Decode patient_bills.payments JSON
        // -----------------------------
        $mainPayments = json_decode($bill->payments ?? '[]', true) ?: [];

        // -----------------------------
        // Decode patient_billings.payment_details (MULTIPLE ROWS)
        // -----------------------------
        $billingPayments = [];

        if (!empty($bill->all_payment_details)) {

            $rows = explode('||', $bill->all_payment_details);

            foreach ($rows as $jsonRow) {
                $decoded = json_decode($jsonRow, true);

                if (is_array($decoded)) {
                    foreach ($decoded as $entry) {
                        $billingPayments[] = $entry;
                    }
                }
            }
        }

        // ---------------------------------------------------------------------
        // DATE FILTERING OF PAYMENTS
        // ---------------------------------------------------------------------
        $mainFiltered = collect($mainPayments)->filter(function ($p) use ($from, $to) {
            if (empty($p['amount']) || empty($p['date'])) return false;
            if (!$from || !$to) return true;
            return $p['date'] >= $from && $p['date'] <= $to;
        });

        $billingFiltered = collect($billingPayments)->filter(function ($p) use ($from, $to) {
            if (empty($p['amount']) || empty($p['date'])) return false;
            if (!$from || !$to) return true;
            return $p['date'] >= $from && $p['date'] <= $to;
        });

        $mainSum = $mainFiltered->sum(fn($p) => (float)$p['amount']);
        $billingSum = $billingFiltered->sum(fn($p) => (float)$p['amount']);

        // ---------------------------------------------------------------------
        // TOTAL PAID = ONLY DATE FILTERED VALUES (AS YOU REQUESTED)
        // ---------------------------------------------------------------------
        $bill->total_paid = $mainSum + $billingSum;

        // ---------------------------------------------------------------------
        // BILLING TOTAL (monthly + extra days + patient_billings.amount)
        // ---------------------------------------------------------------------
        $admission = Carbon::parse($bill->date_of_admission);
        $discharge = Carbon::parse($bill->discharge_date ?? now());

        $monthsStayed = $admission->diffInMonths($discharge);
        $extraDays = $admission->copy()->addMonths($monthsStayed)->diffInDays($discharge);

        $currentStart = $admission->copy();
        $filledBills = [];

        for ($i = 0; $i < $monthsStayed; $i++) {
            $rate = (float)$bill->default_monthly_amount;

            foreach ($monthlyBills as $m) {
                if ($currentStart->gte(Carbon::parse($m['from_date']))) {
                    $rate = (float)$m['amount'];
                }
            }

            $filledBills[] = [
                'amount' => $rate,
            ];

            $currentStart->addMonth();
        }

        if ($extraDays > 0) {
            $rate = (float)$bill->default_monthly_amount;

            foreach ($monthlyBills as $m) {
                if ($discharge->gte(Carbon::parse($m['from_date']))) {
                    $rate = (float)$m['amount'];
                }
            }

            $extraAmount = round(($rate / 30) * $extraDays, 2);

            $filledBills[] = [
                'amount' => $extraAmount
            ];
        }

        $monthlyTotal = collect($filledBills)->sum('amount');

        $bill->total_billed = $monthlyTotal + (float)$bill->billing_amount;

        $bill->pending = $bill->total_billed - $bill->total_paid;

        return $bill;
    });

    return view('patient.income_reports', [
        'reports' => $reports,
        'totalMonthly' => $reports->sum('total_billed'),
        'totalReceived' => $reports->sum('total_paid'),
        'totalPending' => $reports->sum('pending'),
    ]);
}
 
}
