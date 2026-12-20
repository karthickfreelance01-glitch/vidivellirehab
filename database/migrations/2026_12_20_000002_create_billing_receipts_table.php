<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Patient Billing: one row per saved bill, so its PDF can be downloaded again later.
 * details (JSON) = pending payments made, new charges, medicines issued.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('billing_receipts')) {
            return;
        }
        Schema::create('billing_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no', 50)->index();
            $table->unsignedInteger('patient_id')->index();
            $table->date('bill_date');
            $table->string('payment_mode', 50)->nullable();
            $table->string('account_type', 255)->nullable();
            $table->decimal('previous_pending', 12, 2)->default(0);
            $table->decimal('pending_paid', 12, 2)->default(0);
            $table->decimal('new_charges', 12, 2)->default(0);
            $table->decimal('paid_now', 12, 2)->default(0);
            $table->decimal('balance_after', 12, 2)->default(0);
            $table->decimal('advance_after', 12, 2)->default(0);
            $table->longText('details')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_receipts');
    }
};
