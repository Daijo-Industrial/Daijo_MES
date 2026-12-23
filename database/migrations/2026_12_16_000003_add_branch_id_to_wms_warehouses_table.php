<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wms_warehouses', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
        });

        foreach (['JKT' => 'Jakarta Plant', 'KRW' => 'Karawang Plant'] as $code => $name) {
            if (! DB::table('branches')->where('code', $code)->exists()) {
                DB::table('branches')->insert([
                    'code' => $code,
                    'name' => $name,
                    'is_main' => $code === 'JKT',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $kbnId = DB::table('branches')->where('code', 'JKT')->value('id');
        DB::table('wms_warehouses')->whereNull('branch_id')->update(['branch_id' => $kbnId]);
    }

    public function down(): void
    {
        Schema::table('wms_warehouses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
        });
    }
};
