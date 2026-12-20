<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Intake forms: Nurse Intake, Psychology Intake, Counsellor Note.
 * The fields of each paper form live in config/intake_forms.php and are
 * stored together in the JSON "data" column.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('intake_forms')) {
            return;
        }

        Schema::create('intake_forms', function (Blueprint $table) {
            $table->id();
            $table->string('form_type', 40)->index();            // nurse-intake | psychology-intake | counsellor-note
            $table->unsignedBigInteger('patient_id')->index();
            $table->unsignedBigInteger('staff_id')->nullable();   // nurse / psychologist / counsellor (staff table)
            $table->date('form_date');
            $table->longText('data')->nullable();                 // JSON of all form fields
            $table->unsignedBigInteger('created_by')->nullable(); // users.id
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intake_forms');
    }
};
