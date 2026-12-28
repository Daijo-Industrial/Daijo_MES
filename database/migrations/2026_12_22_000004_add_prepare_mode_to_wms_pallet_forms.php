<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wms_pallet_forms', function (Blueprint $table) {
            $table->string('prepare_mode', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('wms_pallet_forms', function (Blueprint $table) {
            $table->dropColumn('prepare_mode');
        });
    }
};
