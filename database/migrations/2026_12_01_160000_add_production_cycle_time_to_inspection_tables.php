<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('inspection_reports') && ! Schema::hasColumn('inspection_reports', 'production_cycle_time')) {
            Schema::table('inspection_reports', function (Blueprint $table) {
                $table->double('production_cycle_time')
                    ->nullable()
                    ->after('tool_number_or_cav_number');
            });
        }

        if (Schema::hasTable('first_inspections') && ! Schema::hasColumn('first_inspections', 'production_cycle_time')) {
            Schema::table('first_inspections', function (Blueprint $table) {
                $table->double('production_cycle_time')
                    ->nullable()
                    ->after('weight_uom');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('first_inspections') && Schema::hasColumn('first_inspections', 'production_cycle_time')) {
            Schema::table('first_inspections', function (Blueprint $table) {
                $table->dropColumn('production_cycle_time');
            });
        }

        if (Schema::hasTable('inspection_reports') && Schema::hasColumn('inspection_reports', 'production_cycle_time')) {
            Schema::table('inspection_reports', function (Blueprint $table) {
                $table->dropColumn('production_cycle_time');
            });
        }
    }
};
