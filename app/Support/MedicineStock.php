<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Live medicine stock.
 *
 * medicines.stock is the quantity on the shelf right now:
 *   purchase / stock re-entry  -> +qty
 *   issued to a patient        -> -qty
 *   issue edited / deleted     -> +qty back
 * Every change is written to medicine_stock_movements.
 *
 * Call these inside DB::transaction() so stock, issue rows and the patient bill
 * are saved together or not at all.
 */
class MedicineStock
{
    /** Add stock (purchase / re-entry / issue reversal). Returns the new balance. */
    public static function add(int $medicineId, int $qty, string $type = 'purchase', array $meta = []): int
    {
        return self::move($medicineId, abs($qty), $type, $meta);
    }

    /**
     * Remove stock for an issue. Throws when there is not enough stock,
     * so the surrounding transaction is rolled back.
     */
    public static function issue(int $medicineId, int $qty, array $meta = []): int
    {
        return self::move($medicineId, -abs($qty), 'issue', $meta);
    }

    /** Current stock for one medicine. */
    public static function current(int $medicineId): int
    {
        return (int) DB::table('medicines')->where('id', $medicineId)->value('stock');
    }

    protected static function move(int $medicineId, int $qty, string $type, array $meta): int
    {
        $medicine = DB::table('medicines')->where('id', $medicineId)->lockForUpdate()->first();

        if (! $medicine) {
            throw new RuntimeException("Medicine #{$medicineId} not found.");
        }

        $balance = (int) $medicine->stock + $qty;

        if ($balance < 0) {
            throw new RuntimeException(
                "Not enough stock for {$medicine->drug_name}: available " . (int) $medicine->stock . ', requested ' . abs($qty) . '.'
            );
        }

        DB::table('medicines')->where('id', $medicineId)->update([
            'stock'      => $balance,
            'updated_at' => now(),
        ]);

        DB::table('medicine_stock_movements')->insert([
            'medicine_id'   => $medicineId,
            'type'          => $type,
            'quantity'      => $qty,
            'balance_after' => $balance,
            'patient_id'    => $meta['patient_id'] ?? null,
            'reference'     => $meta['reference'] ?? null,
            'note'          => $meta['note'] ?? null,
            'created_by'    => auth()->id(),
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        return $balance;
    }
}
