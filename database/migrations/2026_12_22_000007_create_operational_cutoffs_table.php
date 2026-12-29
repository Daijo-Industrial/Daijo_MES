<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operational_cutoffs', function (Blueprint $table) {
            $table->string('feature', 64)->primary();
            $table->date('cutoff_date');
            $table->timestamps();
        });

        foreach ([
            'store_packaging' => 'packaging_summary_cutoff_date',
            'warehouse_finished_goods' => 'wms_pallet_history_cutoff_date',
        ] as $feature => $legacyKey) {
            $date = Cache::get($legacyKey);
            if (is_string($date) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
                && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                DB::table('operational_cutoffs')->insert([
                    'feature' => $feature,
                    'cutoff_date' => $date,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('operational_cutoffs');
    }
};
