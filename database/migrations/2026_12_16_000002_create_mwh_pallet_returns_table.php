<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mwh_pallet_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incoming_header_id')->constrained('mwh_incoming_headers');
            $table->foreignId('outgoing_id')->constrained('mwh_outgoings');
            $table->foreignId('pallet_id')->constrained('mwh_pallets');
            $table->foreignId('position_id')->nullable()->constrained('mwh_positions');
            $table->decimal('quantity', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mwh_pallet_returns');
    }
};
