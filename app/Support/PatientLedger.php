<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * One place that keeps the patient's bill (patient_billings) in step with
 * Medicine Issue and Nurse Charges, and works out the patient's outstanding balance.
 *
 * patient_billings.source:
 *   NULL       -> entered from Patient Billing > Create Bill
 *   'nurse'    -> Nurse Charges (blood test, hospital bill, ...)
 *   'medicine' -> mirror of a medicine bill (source_ref = medicine_bill.bill_id)
 */
class PatientLedger
{
    /** Charge types the nurse can enter (stored in patient_billings.category). */
    public const NURSE_CHARGES = [
        'blood_test'        => 'Blood Test',
        'hospital_bill'     => 'Hospital Bill',
        'scan'              => 'Scan',
        'injections_fluids' => 'Injections / Fluids',
        'other_expenses'    => 'Other Charges',
    ];

    public const ALL_CATEGORIES = [
        'pickup'            => 'Patient Pick Charges',
        'medicines'         => 'Medicines',
        'blood_test'        => 'Blood Test',
        'hospital_bill'     => 'Hospital Bill',
        'outside_hospital'  => 'Outside Hospital',
        'scan'              => 'Scan',
        'other_expenses'    => 'Other Expenses',
        'injections_fluids' => 'Injections / Fluids',
    ];

    public static function label(?string $category): string
    {
        return self::ALL_CATEGORIES[$category] ?? ucwords(str_replace('_', ' ', (string) $category));
    }

    /* =====================================================================
     |  Medicine bill  ->  patient bill
     * ===================================================================== */

    /**
     * Create / update / remove the patient_billings row that mirrors a medicine bill.
     * Call after every change to medicine_bill (issue, edit, payment, delete).
     */
    public static function syncMedicineBill(string $billId): void
    {
        $rows = DB::table('medicine_bill')->where('bill_id', $billId)->orderBy('id')->get();

        if ($rows->isEmpty()) {
            DB::table('patient_billings')
                ->where('source', 'medicine')->where('source_ref', $billId)->delete();
            return;
        }

        $header = $rows->first();

        $payments = [];
        foreach ($rows as $i => $row) {
            $amount = (float) ($row->initial_payment ?? 0);
            if ($amount <= 0) {
                continue;
            }
            $payments[] = [
                'amount'       => $amount,
                'date'         => $row->issue_date ?: ($i === 0 ? ($row->from_date ?: substr((string) $row->created_at, 0, 10)) : substr((string) $row->created_at, 0, 10)),
                'category'     => 'medicines',
                'payment_mode' => $row->payment_mode,
                'source'       => 'medicine_bill',
            ];
        }

        $amount   = (float) $header->final_amount;
        $received = array_sum(array_column($payments, 'amount'));
        $pending  = max(round($amount - $received, 2), 0);

        $drugs = DB::table('medicine_issues')
            ->join('medicines', 'medicines.id', '=', 'medicine_issues.drug_id')
            ->where('medicine_issues.bill_id', $billId)
            ->select('medicines.drug_name', 'medicine_issues.drug_count')
            ->get()
            ->map(fn ($d) => $d->drug_name . ' x' . (int) $d->drug_count)
            ->implode(', ');

        $account = DB::table('payment_categories')->where('id', $header->hospital_account)->value('payment_category');

        $data = [
            'patient_id'      => $header->patient_id,
            'bill_id'         => $billId,
            'bill_date'       => $header->issue_date ?: ($header->from_date ?: now()->toDateString()),
            'category'        => 'medicines',
            'amount'          => $amount,
            'notes'           => mb_substr('Medicine issue ' . $billId . ($drugs ? ': ' . $drugs : ''), 0, 500),
            'received_amount' => $received,
            'pending_amount'  => $pending,
            'payment_mode'    => $header->payment_mode,
            'account_type'    => $account ?: (string) $header->hospital_account,
            'payment_details' => json_encode($payments, JSON_UNESCAPED_UNICODE),
            'source'          => 'medicine',
            'source_ref'      => $billId,
            'updated_at'      => now(),
        ];

        $existing = DB::table('patient_billings')
            ->where('source', 'medicine')->where('source_ref', $billId)->first();

        if ($existing) {
            DB::table('patient_billings')->where('id', $existing->id)->update($data);
        } else {
            $data['created_at'] = now();
            DB::table('patient_billings')->insert($data);
        }

        // medicine_bill keeps the same pending figure on every row of the bill
        DB::table('medicine_bill')->where('bill_id', $billId)->update(['pending_payment' => $pending]);
    }

    /** Record a payment against a medicine bill (same storage as Medicine Issue > Add Payment). */
    public static function addMedicinePayment(string $billId, float $amount, string $date, ?string $mode, $hospitalAccount = null): void
    {
        $header = DB::table('medicine_bill')->where('bill_id', $billId)->orderBy('id')->first();
        if (! $header) {
            throw new \RuntimeException('Medicine bill not found.');
        }

        DB::table('medicine_bill')->insert([
            'bill_id'          => $billId,
            'patient_id'       => $header->patient_id,
            'initial_payment'  => $amount,
            'issue_date'       => $date,
            'payment_mode'     => $mode,
            'hospital_account' => $hospitalAccount ?? $header->hospital_account,
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        self::syncMedicineBill($billId);
    }

    /* =====================================================================
     |  Patient bill summary
     * ===================================================================== */

    /** Everything billed to a patient, what was paid, and what is still outstanding. */
    public static function summary(int $patientId): array
    {
        $charges = DB::table('patient_billings')
            ->where('patient_id', $patientId)
            ->orderBy('bill_date')->orderBy('id')
            ->get()
            ->map(function ($row) {
                $row->label    = self::label($row->category);
                $row->payments = json_decode($row->payment_details ?? '[]', true) ?: [];
                return $row;
            });

        $stay = self::stay($patientId);

        $chargesTotal    = (float) $charges->sum('amount');
        $chargesReceived = (float) $charges->sum('received_amount');
        $chargesPending  = (float) $charges->sum(fn ($c) => max((float) $c->amount - (float) $c->received_amount, 0));

        return [
            'charges'          => $charges,
            'stay'             => $stay,
            'charges_total'    => $chargesTotal,
            'charges_received' => $chargesReceived,
            'charges_pending'  => $chargesPending,
            'grand_total'      => $chargesTotal + $stay['billed'],
            'grand_received'   => $chargesReceived + $stay['paid'],
            'outstanding'      => $chargesPending + $stay['balance'],
        ];
    }

    /**
     * Stay (monthly) charges to date — same rule as "Monthly Patient Bill":
     * completed months at the active monthly rate + remaining days at rate / 30.
     */
    public static function stay(int $patientId): array
    {
        $patient = DB::table('patients')->where('id', $patientId)->first();
        $bill    = DB::table('patient_bills')->where('patient_id', $patientId)->orderByDesc('id')->first();

        $empty = ['monthly_rate' => 0, 'months' => 0, 'extra_days' => 0, 'billed' => 0, 'paid' => 0, 'balance' => 0, 'periods' => []];
        if (! $patient || ! $bill || ! $patient->date_of_admission) {
            return $empty;
        }

        $monthlyBills = json_decode($bill->monthly_bills ?? '[]', true) ?: [];
        usort($monthlyBills, fn ($a, $b) => strtotime($a['from_date'] ?? '') <=> strtotime($b['from_date'] ?? ''));
        $payments = json_decode($bill->payments ?? '[]', true) ?: [];

        $admission = Carbon::parse($patient->date_of_admission)->startOfDay();
        $end = ($patient->discharge_status === 'Discharged' && $patient->discharge_date)
            ? Carbon::parse($patient->discharge_date)->startOfDay()
            : now()->startOfDay();
        if ($end->lt($admission)) {
            $end = $admission->copy();
        }

        $rateFor = function (Carbon $date) use ($monthlyBills, $bill) {
            $rate = (float) ($bill->monthly_amount ?: $bill->total_amount);
            foreach ($monthlyBills as $mb) {
                if (! empty($mb['from_date']) && $date->gte(Carbon::parse($mb['from_date']))) {
                    $rate = (float) $mb['amount'];
                }
            }
            return $rate;
        };

        $months = (int) $admission->diffInMonths($end);
        $periods = [];
        $cursor = $admission->copy();
        for ($i = 0; $i < $months; $i++) {
            $periods[] = [
                'period' => $cursor->format('d-m-Y') . ' to ' . $cursor->copy()->addMonth()->format('d-m-Y'),
                'amount' => $rateFor($cursor),
            ];
            $cursor->addMonth();
        }

        $extraDays = (int) $cursor->diffInDays($end);
        if ($extraDays > 0) {
            $periods[] = [
                'period' => $cursor->format('d-m-Y') . ' to ' . $end->format('d-m-Y') . " ({$extraDays} days)",
                'amount' => round($rateFor($end) / 30 * $extraDays, 2),
            ];
        }

        $billed = round(array_sum(array_column($periods, 'amount')), 2);
        $paid   = round(array_sum(array_map(fn ($p) => (float) ($p['amount'] ?? 0), $payments)), 2);

        return [
            'monthly_rate' => $rateFor($end),
            'months'       => $months,
            'extra_days'   => $extraDays,
            'billed'       => $billed,
            'paid'         => $paid,
            'balance'      => round($billed - $paid, 2),
            'periods'      => $periods,
        ];
    }
}
