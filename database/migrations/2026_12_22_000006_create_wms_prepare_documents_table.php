<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wms_prepare_documents', function (Blueprint $table) {
            $table->id();
            $table->string('do_reference', 100)->nullable();
            $table->json('picking_lines');
            $table->timestamps();
        });

        Schema::table('wms_pallet_forms', function (Blueprint $table) {
            $table->foreignId('prepare_document_id')->nullable()->constrained('wms_prepare_documents');
        });
    }

    public function down(): void
    {
        Schema::table('wms_pallet_forms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('prepare_document_id');
        });
        Schema::dropIfExists('wms_prepare_documents');
    }
};
