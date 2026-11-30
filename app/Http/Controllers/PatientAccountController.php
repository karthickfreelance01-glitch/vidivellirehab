<?php

namespace App\Http\Controllers;

use App\Support\PatientLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Nurse Charges & Payments (FL-5)
 *
 * The nurse enters blood test charges / hospital bills for a patient and the payment
 * received. Everything is stored in patient_billings (the patient's bill), so it shows
 * up in Patient Billing, Discharge and Income reports, and the outstanding balance is
 * recalculated automatically.
 */
class PatientAccountController extends Controller
{
    public function index(Request $request)
    {
        $patients = DB::table('patients')
            ->select('id', 'ip_number', 'name', 'discharge_status')
            ->orderByRaw("discharge_status = 'Pending' DESC")
            ->orderBy('name')
            ->get();

        $patient = null;
        $account = null;

        if ($request->filled('patient_id')) {
            $patient = DB::table('patients')->where('id', $request->patient_id)->first();
            if ($patient) {
                $account = PatientLedger::summary((int) $patient->id);
            }
        }

        $chargeTypes = PatientLedger::NURSE_CHARGES;
        $accounts    = DB::table('payment_categories')->orderBy('payment_category')->pluck('payment_category');

        return view('patient_account.index', compact('patients', 'patient', 'account', 'chargeTypes', 'accounts'));
    }

    /** Nurse adds a charge (blood test, hospital bill, ...) — optionally with the amount received now. */
    public function storeCharge(Request $request)
    {
        $data = $request->validate([
            'patient_id'   => 'required|exists:patients,id',
            'charge_date'  => 'required|date',
            'category'     => 'required|in:' . implode(',', array_keys(PatientLedger::NURSE_CHARGES)),
            'amount'       => 'required|numeric|min:1',
            'notes'        => 'nullable|string|max:400',
            'received_now' => 'nullable|numeric|min:0|lte:amount',
            'payment_mode' => 'nullable|string|max:50',
            'account_type' => 'nullable|string|max:255',
        ], [
            'received_now.lte' => 'Amount received cannot be more than the charge.',
        ]);

        if ((float) ($data['received_now'] ?? 0) > 0 && empty($data['payment_mode'])) {
            return back()->withErrors(['payment_mode' => 'Select the payment mode for the amount received.'])->withInput();
        }

        DB::transaction(function () use ($data) {
            $received = (float) ($data['received_now'] ?? 0);
            $amount   = (float) $data['amount'];

            $nextId = (int) DB::table('patient_billings')->lockForUpdate()->max('id') + 1;
            $billNo = 'B' . str_pad($nextId, 5, '0', STR_PAD_LEFT);

            $payments = [];
            if ($received > 0) {
                $payments[] = $this->paymentEntry($received, $data['charge_date'], $data['category'], $data['payment_mode'] ?? null, $data['account_type'] ?? null);
            }

            DB::table('patient_billings')->insert([
                'patient_id'      => $data['patient_id'],
                'bill_id'         => $billNo,
                'bill_date'       => $data['charge_date'],
                'category'        => $data['category'],
                'amount'          => $amount,
                'notes'           => $data['notes'] ?? null,
                'received_amount' => $received,
                'pending_amount'  => max($amount - $received, 0),
                'payment_mode'    => $data['payment_mode'] ?? null,
                'account_type'    => $data['account_type'] ?? null,
                'payment_details' => json_encode($payments, JSON_UNESCAPED_UNICODE),
                'source'          => 'nurse',
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        });

        return redirect('patient-account?patient_id=' . $data['patient_id'])
            ->with('success', PatientLedger::label($data['category']) . ' charge of ₹' . number_format($data['amount'], 2) . ' added to the patient bill.');
    }

    /** Payment received against one charge (nurse charge, medicine bill or any other bill item). */
    public function storePayment(Request $request)
    {
        $data = $request->validate([
            'billing_id'   => 'required|exists:patient_billings,id',
            'amount'       => 'required|numeric|min:1',
            'payment_date' => 'required|date',
            'payment_mode' => 'required|string|max:50',
            'account_type' => 'nullable|string|max:255',
        ]);

        $patientId = DB::table('patient_billings')->where('id', $data['billing_id'])->value('patient_id');

        try {
            DB::transaction(function () use ($data) {
                $row = DB::table('patient_billings')->where('id', $data['billing_id'])->lockForUpdate()->first();
                $pending = round((float) $row->amount - (float) $row->received_amount, 2);

                if ((float) $data['amount'] > $pending) {
                    throw new \RuntimeException('Amount is more than the pending ₹' . number_format($pending, 2) . ' for this charge.');
                }

                // Medicine: payment is kept on the medicine bill and mirrored to the patient bill
                if ($row->source === 'medicine') {
                    $accountId = $data['account_type']
                        ? DB::table('payment_categories')->where('payment_category', $data['account_type'])->value('id')
                        : null;
                    PatientLedger::addMedicinePayment($row->source_ref, (float) $data['amount'], $data['payment_date'], $data['payment_mode'], $accountId);
                    return;
                }

                $payments   = json_decode($row->payment_details ?? '[]', true) ?: [];
                $payments[] = $this->paymentEntry((float) $data['amount'], $data['payment_date'], $row->category, $data['payment_mode'], $data['account_type'] ?? null);
                $received   = (float) $row->received_amount + (float) $data['amount'];

                DB::table('patient_billings')->where('id', $row->id)->update([
                    'received_amount' => $received,
                    'pending_amount'  => max((float) $row->amount - $received, 0),
                    'payment_mode'    => $data['payment_mode'],
                    'payment_details' => json_encode($payments, JSON_UNESCAPED_UNICODE),
                    'updated_at'      => now(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect('patient-account?patient_id=' . $patientId)
            ->with('success', 'Payment of ₹' . number_format($data['amount'], 2) . ' recorded. Outstanding balance updated.');
    }

    /** Remove a nurse charge entered by mistake (only when no payment has been taken). */
    public function destroyCharge($id)
    {
        $row = DB::table('patient_billings')->where('id', $id)->first();
        if (! $row) {
            return back()->with('error', 'Charge not found.');
        }
        if ($row->source !== 'nurse') {
            return back()->with('error', 'Only charges entered here can be deleted here.');
        }
        if ((float) $row->received_amount > 0) {
            return back()->with('error', 'A payment has already been recorded for this charge, so it cannot be deleted.');
        }

        DB::table('patient_billings')->where('id', $id)->delete();

        return redirect('patient-account?patient_id=' . $row->patient_id)->with('success', 'Charge deleted.');
    }

    protected function paymentEntry(float $amount, string $date, string $category, ?string $mode, ?string $account): array
    {
        return [
            'bill_item_id' => uniqid('p', true),
            'amount'       => $amount,
            'date'         => $date,
            'category'     => $category,
            'payment_mode' => $mode,
            'account_type' => $account,
            'entered_by'   => optional(auth()->user())->name,
        ];
    }
}
