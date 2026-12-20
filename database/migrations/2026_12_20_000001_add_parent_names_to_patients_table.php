<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Patient registration: Father Name and Mother Name (shown before Guardian).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            if (! Schema::hasColumn('patients', 'father_name')) {
                $table->string('father_name', 255)->nullable()->after('occupation');
            }
            if (! Schema::hasColumn('patients', 'mother_name')) {
                $table->string('mother_name', 255)->nullable()->after('father_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            foreach (['mother_name', 'father_name'] as $col) {
                if (Schema::hasColumn('patients', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
