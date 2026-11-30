<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FL-5 changes (30-11-2026)
 *
 *  1. Patient registration: second contact number, date of birth (Aadhaar column already exists).
 *  2. Patient billing: patient_billings rows can now come from Medicine Issue / Nurse Charges
 *     (source + source_ref), and payment_mode is no longer a strict ENUM.
 *  3. Medicine stock: medicines.stock becomes the LIVE stock (purchase +, issue -) and every
 *     movement is written to medicine_stock_movements.
 *     Before this migration the app showed "stock - total issued" as current stock, so the
 *     existing numbers are converted once here: stock = stock - already issued.
 *  4. Progress sheets: extra columns on nurse_notes and counsellor_notes, new psychologist_notes.
 */
return new class extends Migration
{
    public function up(): void
    {
        /* ---------- 1. patients ---------- */
        Schema::table('patients', function (Blueprint $table) {
            if (! Schema::hasColumn('patients', 'contact_number_2')) {
                $table->string('contact_number_2', 15)->nullable()->after('contact_number');
            }
            if (! Schema::hasColumn('patients', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('age');
            }
            if (! Schema::hasColumn('patients', 'aadhar_number')) {
                $table->string('aadhar_number', 20)->nullable()->after('permanent_address');
            }
        });

        /* ---------- 2. patient_billings ---------- */
        Schema::table('patient_billings', function (Blueprint $table) {
            if (! Schema::hasColumn('patient_billings', 'source')) {
                // NULL = entered in "Create Bill", 'nurse' = Nurse Charges, 'medicine' = Medicine Issue
                $table->string('source', 20)->nullable()->after('notes');
            }
            if (! Schema::hasColumn('patient_billings', 'source_ref')) {
                // medicine_bill.bill_id for medicine rows
                $table->string('source_ref', 50)->nullable()->after('source');
            }
        });
        DB::statement("ALTER TABLE `patient_billings`
            MODIFY `payment_mode` varchar(50) COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
            MODIFY `account_type` varchar(255) COLLATE utf8mb4_general_ci NULL DEFAULT NULL");

        /* ---------- 3. medicine stock ---------- */
        if (! Schema::hasTable('medicine_stock_movements')) {
            Schema::create('medicine_stock_movements', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('medicine_id')->index();
                // opening | purchase | issue | issue_reversal
                $table->string('type', 20);
                $table->integer('quantity');            // + adds to stock, - removes from stock
                $table->integer('balance_after');
                $table->unsignedInteger('patient_id')->nullable();
                $table->string('reference', 50)->nullable(); // medicine bill id
                $table->string('note', 255)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });

            // One-time conversion: stock column held "total received"; make it the live stock.
            $issued = DB::table('medicine_issues')
                ->select('drug_id', DB::raw('SUM(drug_count) as qty'))
                ->groupBy('drug_id')
                ->pluck('qty', 'drug_id');

            foreach (DB::table('medicines')->get() as $m) {
                $live = (int) $m->stock - (int) ($issued[$m->id] ?? 0);
                DB::table('medicines')->where('id', $m->id)->update(['stock' => $live]);
                DB::table('medicine_stock_movements')->insert([
                    'medicine_id'   => $m->id,
                    'type'          => 'opening',
                    'quantity'      => $live,
                    'balance_after' => $live,
                    'note'          => 'Opening stock (received ' . (int) $m->stock . ' - issued ' . (int) ($issued[$m->id] ?? 0) . ')',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);
            }
        }

        /* ---------- 4. progress sheets ---------- */
        Schema::table('nurse_notes', function (Blueprint $table) {
            $cols = [
                'staff_id'              => fn () => $table->unsignedBigInteger('staff_id')->nullable()->after('patient_id'),
                'shift'                 => fn () => $table->string('shift', 20)->nullable()->after('note_date'),
                'general_condition'     => fn () => $table->string('general_condition', 100)->nullable(),
                'sleep'                 => fn () => $table->string('sleep', 100)->nullable(),
                'appetite'              => fn () => $table->string('appetite', 100)->nullable(),
                'bowel_bladder'         => fn () => $table->string('bowel_bladder', 100)->nullable(),
                'medication_compliance' => fn () => $table->string('medication_compliance', 50)->nullable(),
                'withdrawal_symptoms'   => fn () => $table->text('withdrawal_symptoms')->nullable(),
                'behaviour'             => fn () => $table->text('behaviour')->nullable(),
                'progress_status'       => fn () => $table->string('progress_status', 30)->nullable(),
            ];
            foreach ($cols as $name => $add) {
                if (! Schema::hasColumn('nurse_notes', $name)) {
                    $add();
                }
            }
        });

        Schema::table('counsellor_notes', function (Blueprint $table) {
            $cols = [
                'session_no'        => fn () => $table->unsignedInteger('session_no')->nullable()->after('note_date'),
                'session_type'      => fn () => $table->string('session_type', 30)->nullable()->after('session_no'),
                'motivation_level'  => fn () => $table->string('motivation_level', 30)->nullable(),
                'craving_level'     => fn () => $table->unsignedTinyInteger('craving_level')->nullable(),
                'progress_status'   => fn () => $table->string('progress_status', 30)->nullable(),
                'plan'              => fn () => $table->text('plan')->nullable(),
                'next_session_date' => fn () => $table->date('next_session_date')->nullable(),
            ];
            foreach ($cols as $name => $add) {
                if (! Schema::hasColumn('counsellor_notes', $name)) {
                    $add();
                }
            }
        });

        if (! Schema::hasTable('psychologist_notes')) {
            Schema::create('psychologist_notes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('patient_id')->index();
                $table->unsignedBigInteger('staff_id')->nullable();
                $table->date('note_date');
                $table->unsignedInteger('session_no')->nullable();
                $table->text('presenting_complaints')->nullable();
                $table->text('behaviour_observation')->nullable();   // appearance & behaviour
                $table->string('mood_affect', 255)->nullable();
                $table->text('thought_content')->nullable();
                $table->string('insight_judgement', 255)->nullable();
                $table->unsignedTinyInteger('craving_level')->nullable(); // 0 - 10
                $table->string('assessment_tool', 255)->nullable();
                $table->string('assessment_score', 100)->nullable();
                $table->text('therapy_given')->nullable();
                $table->string('progress_status', 30)->nullable();
                $table->text('plan')->nullable();
                $table->date('next_session_date')->nullable();
                $table->text('remarks')->nullable();
                $table->string('document', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Patient / billing / stock data is never dropped automatically.
    }
};
