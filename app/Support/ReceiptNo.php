<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Automatic receipt numbers for monthly bill payments (patient_bills.payments):
 * RCP00001, RCP00002, ...  Each number comes from an auto-increment row, so two
 * payments saved at the same time can never get the same number.
 */
class ReceiptNo
{
    public const PREFIX = 'RCP';

    /** Next receipt number, or null if the migration has not been run yet. */
    public static function next(): ?string
    {
        if (! Schema::hasTable('payment_receipt_numbers')) {
            return null;
        }
        $id = DB::table('payment_receipt_numbers')->insertGetId(['created_at' => now()]);

        return self::format((int) $id);
    }

    public static function format(int $number): string
    {
        return self::PREFIX . str_pad((string) $number, 5, '0', STR_PAD_LEFT);
    }

    /** Give a receipt number to a payment that has an amount but no number yet. */
    public static function ensure(array $payment): array
    {
        if (empty($payment['receipt_no']) && (float) ($payment['amount'] ?? 0) > 0) {
            $no = self::next();
            if ($no) {
                $payment['receipt_no'] = $no;
            }
        }
        return $payment;
    }
}
