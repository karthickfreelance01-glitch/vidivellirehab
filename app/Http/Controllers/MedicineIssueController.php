<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Support\MedicineStock;
use App\Support\PatientLedger;

class MedicineIssueController extends Controller
{
    // Show all medicine issues
public function index()
{
    $issues = DB::table('medicine_bill')
        ->join('patients', 'medicine_bill.patient_id', '=', 'patients.id')
        ->leftJoin('medicine_issues', 'medicine_bill.bill_id', '=', 'medicine_issues.bill_id')
        ->leftJoin('medicines', 'medicine_issues.drug_id', '=', 'medicines.id')
        ->select(
            'medicine_bill.bill_id',
            'patients.name as patient_name',
            // Use COALESCE to provide a fallback date if it's empty in DB
            DB::raw('COALESCE(medicine_bill.from_date, medicine_bill.issue_date) as from_date'),
            DB::raw('COALESCE(medicine_bill.to_date, medicine_bill.issue_date) as to_date'),
            DB::raw('GROUP_CONCAT(medicines.drug_name SEPARATOR ", ") as drugs'),
            DB::raw('GROUP_CONCAT(medicine_issues.drug_count SEPARATOR ", ") as drug_counts'),
            DB::raw('GROUP_CONCAT(medicine_issues.price SEPARATOR ", ") as prices'),
            DB::raw('MAX(medicine_bill.final_amount) as final_amount'),
            DB::raw('MAX(medicine_bill.pending_payment) as pending_payment'),
            DB::raw('MAX(medicine_bill.issue_date) as issue_date'),
            DB::raw('MAX(medicine_bill.issue_time) as issue_time')
        )
        // Grouping must include all non-aggregated columns
        ->groupBy(
            'medicine_bill.bill_id', 
            'patients.name', 
            'medicine_bill.from_date', 
            'medicine_bill.to_date',
            'medicine_bill.issue_date'
        )
        ->orderBy('medicine_bill.issue_date', 'desc')
        ->get();

    return view('medicine_issues.index', compact('issues'));
}



   public function show($bill_id)
{
    // Fetch the main bill
    $bill = DB::table('medicine_bill')
        ->join('patients', 'medicine_bill.patient_id', '=', 'patients.id')
        ->select(
            'medicine_bill.*',
            'patients.name',
            'patients.ip_number'
        )
        ->where('medicine_bill.bill_id', $bill_id)
        ->first();

    if (!$bill) {
        return redirect()->back()->with('error', 'Bill not found');
    }

    // Fetch medicines for this bill
    $medicines = DB::table('medicine_issues')
        ->join('medicines', 'medicine_issues.drug_id', '=', 'medicines.id')
        ->select(
            'medicines.drug_name',
            'medicine_issues.drug_count',
            'medicine_issues.price'
        )
        ->where('medicine_issues.bill_id', $bill_id)
        ->get();

    // Calculate total
    $totalAmount = $medicines->sum(function($item) {
        return $item->price * $item->drug_count;
    });

    return view('medicine_issues.bill_view', compact('bill', 'medicines', 'totalAmount'));
}

    // Show form to create new issue
    public function create()
    {
        $patients = DB::table('patients')
            ->where('discharge_status', 'Pending')
            ->select('id', 'name', 'date_of_admission', 'ip_number')
            ->get();

        // medicines.stock is the live stock (purchases added, issues already deducted)
        $drugs = DB::table('medicines')
            ->select('id', 'drug_name', 'selling_price', 'stock')
            ->orderBy('drug_name')
            ->get()
            ->map(function ($item) {
                $item->current_stock = max((int) $item->stock, 0);
                return $item;
            });

        return view('medicine_issues.create', compact('patients', 'drugs'));
    }

    /**
     * Issue medicines to a patient.
     * In ONE transaction: stock goes down, the issue + medicine bill are saved and the
     * medicine cost is added to the patient's bill (patient_billings). If anything fails
     * (e.g. not enough stock) nothing is saved.
     */
    public function store(Request $request)
    {
        $request->validate([
            'patient_id'          => 'required|exists:patients,id',
            'drugs'               => 'required|array|min:1',
            'drugs.*.id'          => 'required|exists:medicines,id',
            'drugs.*.count'       => 'required|integer|min:1',
            'hospital_account_id' => 'required',
            'payment_mode'        => 'required',
            'initial_payment'     => 'nullable|numeric|min:0',
        ]);

        try {
            $billId = DB::transaction(function () use ($request) {
                $billId = 'BILL' . date('YmdHis');
                while (DB::table('medicine_bill')->where('bill_id', $billId)->exists()) {
                    $billId = 'BILL' . date('YmdHis') . random_int(10, 99);
                }

                $issueDate = $request->issue_date ?: ($request->from_date ?: now()->toDateString());
                $overallTotal = $this->issueLines($request, $billId, $issueDate);

                $finalAmount    = round($overallTotal);
                $roundOff       = $finalAmount - $overallTotal;
                $initialPayment = (float) ($request->initial_payment ?? 0);

                DB::table('medicine_bill')->insert([
                    'bill_id'          => $billId,
                    'hospital_account' => $request->hospital_account_id,
                    'patient_id'       => $request->patient_id,
                    'overall_total'    => $overallTotal,
                    'round_off'        => $roundOff,
                    'final_amount'     => $finalAmount,
                    'payment_mode'     => $request->payment_mode,
                    'initial_payment'  => $initialPayment,
                    'pending_payment'  => max($finalAmount - $initialPayment, 0),
                    'issue_date'       => $issueDate,
                    'from_date'        => $request->from_date,
                    'to_date'          => $request->to_date,
                    'issue_time'       => $request->issue_time,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);

                // Medicine cost -> patient's bill
                PatientLedger::syncMedicineBill($billId);

                return $billId;
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        } catch (\Throwable $e) {
            Log::error('Medicine Issue Error: ' . $e->getMessage());
            return back()->with('error', 'Something went wrong! ' . $e->getMessage())->withInput();
        }

        return redirect('medicine-issues')->with('success', "Bill ($billId) saved. Stock reduced and the medicine cost added to the patient's bill.");
    }

    /**
     * Insert medicine_issues rows for the request and take them out of stock.
     * Returns the overall total. Must run inside a transaction.
     */
    protected function issueLines(Request $request, string $billId, ?string $issueDate): float
    {
        $overallTotal = 0;
        $lines = 0;

        foreach ($request->drugs as $drug) {
            if (empty($drug['id']) || (int) ($drug['count'] ?? 0) < 1) {
                continue;
            }

            $medicine = DB::table('medicines')->where('id', $drug['id'])->first();
            $count = (int) $drug['count'];
            $price = isset($drug['price']) && $drug['price'] !== '' ? (float) $drug['price'] : (float) ($medicine->selling_price ?? 0);

            // Stock goes down (throws if not enough stock -> whole save is rolled back)
            MedicineStock::issue((int) $drug['id'], $count, [
                'patient_id' => $request->patient_id,
                'reference'  => $billId,
            ]);

            DB::table('medicine_issues')->insert([
                'bill_id'    => $billId,
                'patient_id' => $request->patient_id,
                'drug_id'    => $drug['id'],
                'drug_count' => $count,
                'complaints' => $drug['complaints'] ?? null,
                'price'      => $price,
                'line_total' => $price * $count,
                'issue_date' => $issueDate,
                'issue_time' => $request->issue_time,
                'from_date'  => $request->from_date,
                'to_date'    => $request->to_date,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $overallTotal += $price * $count;
            $lines++;
        }

        if ($lines === 0) {
            throw new \RuntimeException('Add at least one medicine with a quantity.');
        }

        return $overallTotal;
    }

     public function discharge($id)
    {
        $issues = DB::table('medicine_bill')
            ->join('patients', 'medicine_bill.patient_id', '=', 'patients.id')
            ->leftJoin('medicine_issues', 'medicine_bill.bill_id', '=', 'medicine_issues.bill_id')
            ->leftJoin('medicines', 'medicine_issues.drug_id', '=', 'medicines.id')
            ->select(
                'medicine_bill.id',
                'medicine_bill.bill_id',
                'patients.name as patient_name',
                'medicine_bill.overall_total',
                'medicine_bill.payment_mode',
                'medicine_bill.issue_date',
                'medicine_bill.issue_time',
                DB::raw('GROUP_CONCAT(medicines.drug_name SEPARATOR ", ") as drugs'),
                DB::raw('GROUP_CONCAT(medicine_issues.drug_count SEPARATOR ", ") as drug_counts'),
                DB::raw('GROUP_CONCAT(medicine_issues.price SEPARATOR ", ") as prices')
            )
            ->groupBy(
                'medicine_bill.id',
                'medicine_bill.bill_id',
                'patients.name',
                'medicine_bill.overall_total',
                'medicine_bill.payment_mode',
                'medicine_bill.issue_date',
                'medicine_bill.issue_time'
            )
            ->orderByDesc('medicine_bill.id')
            ->get();

        return view('medicine_issues.index', compact('issues'));
    }

    // Show edit form
    public function edit($bill_id)
    {
        $bill = DB::table('medicine_bill')->where('bill_id', $bill_id)->orderBy('id')->first();

        if (!$bill) {
            return redirect()->back()->with('error', 'Bill not found');
        }

        $patient  = DB::table('patients')->where('id', $bill->patient_id)->first();
        $patients = DB::table('patients')->select('id', 'name', 'date_of_admission', 'ip_number')->get();

        $issuedDrugs = DB::table('medicine_issues')->where('bill_id', $bill_id)->get();

        // Quantity already issued on THIS bill is available again while editing it
        $inThisBill = $issuedDrugs->groupBy('drug_id')->map(fn ($rows) => $rows->sum('drug_count'));

        $drugs = DB::table('medicines')
            ->select('id', 'drug_name', 'selling_price', 'stock')
            ->orderBy('drug_name')
            ->get()
            ->map(function ($item) use ($inThisBill) {
                $item->current_stock = max((int) $item->stock + (int) ($inThisBill[$item->id] ?? 0), 0);
                return $item;
            });

        return view('medicine_issues.edit', compact('bill', 'patient', 'patients', 'drugs', 'issuedDrugs'));
    }

    // Update medicine issue: old quantities go back to stock, new ones come out, patient bill re-synced
    public function update(Request $request, $bill_id)
    {
        $request->validate([
            'patient_id'      => 'required|exists:patients,id',
            'drugs'           => 'required|array|min:1',
            'drugs.*.id'      => 'required|exists:medicines,id',
            'drugs.*.count'   => 'required|integer|min:1',
            'initial_payment' => 'nullable|numeric|min:0',
        ]);

        try {
            DB::transaction(function () use ($request, $bill_id) {
                $header = DB::table('medicine_bill')->where('bill_id', $bill_id)->orderBy('id')->lockForUpdate()->first();
                if (!$header) {
                    throw new \RuntimeException('Bill not found.');
                }

                // 1. Put the old quantities back into stock
                foreach (DB::table('medicine_issues')->where('bill_id', $bill_id)->get() as $old) {
                    MedicineStock::add((int) $old->drug_id, (int) $old->drug_count, 'issue_reversal', [
                        'patient_id' => $old->patient_id,
                        'reference'  => $bill_id,
                        'note'       => 'Medicine issue edited',
                    ]);
                }
                DB::table('medicine_issues')->where('bill_id', $bill_id)->delete();

                // 2. Issue the new quantities
                $issueDate    = $request->issue_date ?: ($header->issue_date ?: ($request->from_date ?: now()->toDateString()));
                $overallTotal = $this->issueLines($request, $bill_id, $issueDate);

                $finalAmount    = round($overallTotal);
                $roundOff       = $finalAmount - $overallTotal;
                $initialPayment = (float) ($request->initial_payment ?? 0);

                // 3. Update the bill header only (later rows of the same bill_id are payments)
                DB::table('medicine_bill')->where('id', $header->id)->update([
                    'from_date'       => $request->from_date,
                    'to_date'         => $request->to_date,
                    'overall_total'   => $overallTotal,
                    'round_off'       => $roundOff,
                    'final_amount'    => $finalAmount,
                    'payment_mode'    => $request->payment_mode ?: $header->payment_mode,
                    'initial_payment' => $initialPayment,
                    'issue_date'      => $issueDate,
                    'issue_time'      => $request->issue_time,
                    'updated_at'      => now(),
                ]);
                DB::table('medicine_bill')->where('bill_id', $bill_id)->update(['patient_id' => $request->patient_id]);

                // 4. Patient's bill
                PatientLedger::syncMedicineBill($bill_id);
            });
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect('medicine-issues')->with('success', 'Updated successfully. Stock and patient bill adjusted.');
    }


    // Delete medicine issue: quantities back to stock, medicine removed from the patient's bill
    public function destroy($bill_id)
    {
        try {
            DB::transaction(function () use ($bill_id) {
                $items = DB::table('medicine_issues')->where('bill_id', $bill_id)->get();

                foreach ($items as $item) {
                    MedicineStock::add((int) $item->drug_id, (int) $item->drug_count, 'issue_reversal', [
                        'patient_id' => $item->patient_id,
                        'reference'  => $bill_id,
                        'note'       => 'Medicine issue deleted',
                    ]);
                }

                DB::table('medicine_issues')->where('bill_id', $bill_id)->delete();
                DB::table('medicine_bill')->where('bill_id', $bill_id)->delete();

                PatientLedger::syncMedicineBill($bill_id); // removes it from patient_billings
            });

            return redirect('medicine-issues')->with('success', 'Bill deleted, stock returned and patient bill updated.');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Delete failed: ' . $e->getMessage());
        }
    }


    // Fetch patient details by ID (for AJAX)
    public function getPatient($id)
    {
        $patient = DB::table('patients')->where('id', $id)->first();
        return response()->json($patient);
    }

    public function stock()
    {
        $medicines = DB::table('medicines')
            ->leftJoin('medicine_issues', 'medicines.id', '=', 'medicine_issues.drug_id')
            ->select(
                'medicines.id',
                'medicines.drug_name',
                'medicines.category_id',
                'medicines.manufactured_date',
                'medicines.expiry_date',
                'medicines.price',
                'medicines.selling_price',
                'medicines.stock',
                DB::raw('IFNULL(SUM(medicine_issues.drug_count), 0) as issued_count')
            )
            ->groupBy(
                'medicines.id',
                'medicines.drug_name',
                'medicines.category_id',
                'medicines.manufactured_date',
                'medicines.expiry_date',
                'medicines.price',
                'medicines.selling_price',
                'medicines.stock'
            )
            ->get();

        return view('medicine_issues.stock', compact('medicines'));
    }

    // Show report filter form
public function report(Request $request)
{
    $patients = DB::table('patients')->select('id', 'name')->get();

    $query = DB::table('medicine_bill')
        ->join('patients', 'medicine_bill.patient_id', '=', 'patients.id')
        ->leftJoin('medicine_issues', 'medicine_bill.bill_id', '=', 'medicine_issues.bill_id')
        ->leftJoin('medicines', 'medicine_issues.drug_id', '=', 'medicines.id')
        ->select(
            'patients.ip_number as patient_ip_number',
            'patients.name as patient_name',
            'patients.age',
            'patients.date_of_admission',
            'medicines.drug_name',
            'medicine_bill.from_date',
            'medicine_bill.to_date',
            'medicine_issues.drug_count',
            'medicine_issues.complaints',
            'medicine_bill.issue_time'
        );

    // Filter Logic
    if ($request->filled('start_date') && $request->filled('end_date')) {
        $query->whereBetween('medicine_bill.from_date', [$request->start_date, $request->end_date]);
    }
    if ($request->filled('patient_id')) {
        $query->where('patients.id', $request->patient_id);
    }

    $issues = $query->orderBy('medicine_bill.from_date', 'desc')->get();

    // NEW GROUPING: Group by Patient Name, then by Medicine Details
    $groupedByPatient = $issues->groupBy('patient_name')->map(function ($patientRows) {
        return $patientRows->groupBy(function ($item) {
            return $item->from_date . '|' . $item->drug_name;
        })->map(function ($rows) {
            $first = $rows->first();
            return (object)[
                'ip_number'     => $first->patient_ip_number,
                'age'        => $first->age,
                'doa'        => $first->date_of_admission,
                'start'      => $first->from_date ? \Carbon\Carbon::parse($first->from_date)->format('d-m-Y') : 'N/A',
                'end'        => $first->to_date ? \Carbon\Carbon::parse($first->to_date)->format('d-m-Y') : 'N/A',
                'drug_name'  => $first->drug_name,
                'complaints' => $first->complaints,
                'mor' => $rows->filter(fn($r) => stripos($r->issue_time, 'Morning') !== false)->sum('drug_count'),
                'at'  => $rows->filter(fn($r) => stripos($r->issue_time, 'Afternoon') !== false)->sum('drug_count'),
                'eve' => $rows->filter(fn($r) => (stripos($r->issue_time, 'Night') !== false || stripos($r->issue_time, 'Evening') !== false))->sum('drug_count'),
            ];
        });
    });

    return view('medicine_issues.report', compact('patients', 'issues', 'groupedByPatient'));
}

    public function addNextPayment(Request $request)
{
    $request->validate([
        'bill_id'             => 'required',
        'next_payment_amount' => 'required|numeric|min:1',
        'next_payment_date'   => 'required|date',
    ]);

    $bill = DB::table('medicine_bill')->where('bill_id', $request->bill_id)->orderBy('id')->first();

    if (!$bill) {
        return response()->json(['message' => 'Bill not found!'], 404);
    }

    if ($bill->pending_payment <= 0) {
        return response()->json(['message' => 'No pending amount to pay!'], 400);
    }

    if ((float) $request->next_payment_amount > (float) $bill->pending_payment) {
        return response()->json(['message' => 'Amount is more than the pending ₹' . number_format($bill->pending_payment, 2)], 422);
    }

    // Saves the payment on the medicine bill and updates the patient's bill together
    DB::transaction(function () use ($request) {
        PatientLedger::addMedicinePayment(
            $request->bill_id,
            (float) $request->next_payment_amount,
            $request->next_payment_date,
            $request->payment_mode,
            $request->hospital_account
        );
    });

    return response()->json(['message' => 'Next payment added successfully!']);
}


public function getPayments($bill_id)
{
    // Get all bill entries for this bill_id
    $bills = DB::table('medicine_bill')
        ->where('bill_id', $bill_id)
        ->orderBy('id', 'asc') // ensures payments are in chronological order
        ->get();

    if ($bills->isEmpty()) {
        return response()->json(['message' => 'Bill not found'], 404);
    }

    // Build payments array
    $payments = [];
    foreach ($bills as $bill) {
        $payments[] = [
            'payment_date' => \Carbon\Carbon::parse($bill->issue_date)->format('d-m-Y'),
            'amount' => $bill->initial_payment ?? 0, // or whichever column stores the payment
            'payment_mode' => ucfirst($bill->payment_mode),
            'hospital_account' => DB::table('payment_categories')->where('id', $bill->hospital_account)->value('payment_category') ?? 'N/A',
        ];
    }

    // Use the first row for main bill info
    $mainBill = $bills->first();

    return response()->json([
        'issue_date' => \Carbon\Carbon::parse($mainBill->issue_date)->format('d-m-Y'),
        'payment_mode' => ucfirst($mainBill->payment_mode),
        'hospital_account' => DB::table('payment_categories')->where('id', $mainBill->hospital_account)->value('payment_category') ?? 'N/A',
        'total_amount' => $mainBill->overall_total,
        'pending_amount' => $mainBill->pending_payment,
        'payments' => $payments
    ]);
}



}
