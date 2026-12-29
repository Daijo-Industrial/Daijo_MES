<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_moulding_receipts', function (Blueprint $table) {
            $table->id();
            $table->uuid('request_key')->unique();
            $table->string('delivery_note', 80);
            $table->string('supplier', 120);
            $table->date('arrival_date');
            $table->string('grpo_number', 80)->nullable();
            $table->string('grpo_recorded_by')->nullable();
            $table->timestamp('grpo_recorded_at')->nullable();
            $table->string('received_by');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->unique(['supplier', 'delivery_note']);
        });

        Schema::create('store_moulding_packages', function (Blueprint $table) {
            $table->id();
            $table->uuid('label_id')->unique();
            $table->foreignId('receipt_id')->constrained('store_moulding_receipts');
            $table->string('item_code', 100)->index();
            $table->text('item_name')->nullable();
            $table->string('uom', 50);
            $table->string('po_number', 80);
            $table->string('lot_number', 80)->nullable();
            $table->string('location', 80);
            $table->string('label_mode', 10);
            $table->unsignedBigInteger('document_qty');
            $table->unsignedBigInteger('received_qty');
            $table->unsignedBigInteger('balance_qty');
            $table->string('discrepancy', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('store_moulding_documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('request_key')->unique();
            $table->string('type', 10);
            $table->string('destination', 120);
            $table->string('recipient', 120);
            $table->string('recorded_by');
            $table->string('remark')->nullable();
            $table->timestamps();
        });

        Schema::create('store_moulding_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('store_moulding_documents');
            $table->foreignId('package_id')->constrained('store_moulding_packages');
            $table->unsignedBigInteger('quantity');
            $table->unsignedBigInteger('balance_after');
            $table->foreignId('outgoing_id')->nullable()->constrained('store_moulding_movements');
            $table->timestamps();
            $table->unique(['document_id', 'package_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_moulding_movements');
        Schema::dropIfExists('store_moulding_documents');
        Schema::dropIfExists('store_moulding_packages');
        Schema::dropIfExists('store_moulding_receipts');
    }
};
