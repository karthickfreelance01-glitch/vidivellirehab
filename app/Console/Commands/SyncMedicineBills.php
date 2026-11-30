<?php

namespace App\Console\Commands;

use App\Support\PatientLedger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-time back-fill: adds medicine bills created BEFORE the FL-5 update to the
 * patient's bill (patient_billings). New medicine issues are added automatically.
 *
 *   php artisan vidivelli:sync-medicine-bills            (admitted patients only)
 *   php artisan vidivelli:sync-medicine-bills --all      (also discharged patients)
 */
class SyncMedicineBills extends Command
{
    protected $signature = 'vidivelli:sync-medicine-bills {--all : Include discharged patients}';

    protected $description = "Add existing medicine bills to each patient's bill";

    public function handle(): int
    {
        $query = DB::table('medicine_bill')
            ->join('patients', 'patients.id', '=', 'medicine_bill.patient_id')
            ->select('medicine_bill.bill_id')
            ->distinct();

        if (! $this->option('all')) {
            $query->where('patients.discharge_status', 'Pending');
        }

        $billIds = $query->pluck('bill_id');

        foreach ($billIds as $billId) {
            DB::transaction(fn () => PatientLedger::syncMedicineBill($billId));
        }

        $this->info($billIds->count() . ' medicine bill(s) synced to patient bills.');

        return self::SUCCESS;
    }
}
