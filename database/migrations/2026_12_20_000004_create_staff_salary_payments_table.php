<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Salary paid to staff (Attendance Salary Report > Pay).
 * period_from / period_to = the report dates the salary is for.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('staff_salary_payments')) {
            return;
        }
        Schema::create('staff_salary_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('staff_id')->index();
            $table->date('period_from');
            $table->date('period_to');
            $table->decimal('amount', 12, 2);
            $table->date('payment_date');
            $table->string('payment_mode', 50)->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_salary_payments');
    }
};
