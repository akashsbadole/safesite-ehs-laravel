<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permits', function (Blueprint $table) {
            if (!Schema::hasColumn('permits', 'gas_readings_log')) {
                $table->json('gas_readings_log')->nullable()->after('gas_readings');
            }
            if (!Schema::hasColumn('permits', 'closeout_checklist')) {
                $table->json('closeout_checklist')->nullable()->after('closeout_notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('permits', function (Blueprint $table) {
            if (Schema::hasColumn('permits', 'gas_readings_log')) {
                $table->dropColumn('gas_readings_log');
            }
            if (Schema::hasColumn('permits', 'closeout_checklist')) {
                $table->dropColumn('closeout_checklist');
            }
        });
    }
};
