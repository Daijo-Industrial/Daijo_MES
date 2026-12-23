<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_box_data', function (Blueprint $table) {
            $table->unsignedInteger('usage_limit')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('store_box_data', function (Blueprint $table) {
            $table->dropColumn('usage_limit');
        });
    }
};
