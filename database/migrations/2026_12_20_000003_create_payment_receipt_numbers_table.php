<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Receipt numbers for monthly bill payments (RCP00001, RCP00002, ...).
 * Existing payments get numbers now, oldest payment first.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_receipt_numbers')) {
            Schema::create('payment_receipt_numbers', function (Blueprint $table) {
                $table->id();
                $table->timestamp('created_at')->nullable();
            });
        }

        // Number the payments that are already saved (oldest first)
        $list = [];
        foreach (DB::table('patient_bills')->select('id', 'payments')->orderBy('id')->get() as $bill) {
            $payments = json_decode($bill->payments ?? '[]', true);
            if (! is_array($payments)) {
                continue;
            }
            foreach ($payments as $i => $p) {
                if (is_array($p) && empty($p['receipt_no']) && (float) ($p['amount'] ?? 0) > 0) {
                    $list[] = ['bill' => $bill->id, 'index' => $i, 'date' => (string) ($p['date'] ?? '')];
                }
            }
        }
        usort($list, fn ($a, $b) => [$a['date'], $a['bill'], $a['index']] <=> [$b['date'], $b['bill'], $b['index']]);

        DB::transaction(function () use ($list) {
            $cache = [];
            foreach ($list as $item) {
                if (! isset($cache[$item['bill']])) {
                    $cache[$item['bill']] = json_decode(DB::table('patient_bills')->where('id', $item['bill'])->value('payments') ?? '[]', true) ?: [];
                }
                $id = DB::table('payment_receipt_numbers')->insertGetId(['created_at' => now()]);
                $cache[$item['bill']][$item['index']]['receipt_no'] = 'RCP' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
            }
            foreach ($cache as $billId => $payments) {
                DB::table('patient_bills')->where('id', $billId)->update(['payments' => json_encode($payments)]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_receipt_numbers');
    }
};
