<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('master_list_materials', 'item_group')) {
            Schema::table('master_list_materials', fn (Blueprint $table) => $table->string('item_group', 20)->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('master_list_materials', 'item_group')) {
            Schema::table('master_list_materials', fn (Blueprint $table) => $table->dropColumn('item_group'));
        }
    }
};
