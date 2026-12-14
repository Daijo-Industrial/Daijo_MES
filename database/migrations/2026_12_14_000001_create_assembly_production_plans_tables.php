<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('assembly_production_plans')) {
            Schema::create('assembly_production_plans', function (Blueprint $table) {
                $table->id();
                $table->date('plan_date')->unique('uniq_assy_prod_plan_date');
                $table->string('status', 20)->default('DRAFT')->index(); // DRAFT, RELEASED
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('released_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('assembly_production_plan_items')) {
            Schema::create('assembly_production_plan_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('plan_id')->constrained('assembly_production_plans')->cascadeOnDelete();
                $table->string('line_code', 20)->index();
                $table->unsignedTinyInteger('shift')->default(1);
                $table->unsignedSmallInteger('seq_no')->default(1);
                $table->foreignId('pic_operator_id')->nullable()->constrained('assembly_line_operators')->nullOnDelete();
                $table->string('part_no', 80)->index();
                $table->string('part_name', 255)->nullable();
                $table->string('customer_name', 120)->nullable();
                $table->string('spk_no', 60)->nullable();
                $table->unsignedInteger('plan_qty')->default(0);
                $table->unsignedInteger('target_per_hour')->nullable();
                $table->unsignedSmallInteger('mp_plan')->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();

                $table->index(['plan_id', 'line_code', 'shift', 'seq_no'], 'idx_assy_plan_item_slot');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assembly_production_plan_items');
        Schema::dropIfExists('assembly_production_plans');
    }
};
