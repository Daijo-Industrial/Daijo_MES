<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('assembly_line_operators')) {
            Schema::create('assembly_line_operators', function (Blueprint $table) {
                $table->id();
                $table->string('nickname', 60);
                $table->string('full_name', 120);
                $table->char('gender', 1)->nullable();
                $table->string('default_line', 20)->nullable()->index();
                $table->string('role_type', 20)->default('operator')->index(); // operator, editor, qc
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();

                $table->unique(['nickname', 'full_name'], 'uniq_assy_op_nick_full');
            });
        }

        if (! Schema::hasTable('assembly_daily_reports')) {
            Schema::create('assembly_daily_reports', function (Blueprint $table) {
                $table->id();
                $table->date('report_date')->index();
                $table->string('line_code', 20)->index();
                $table->unsignedTinyInteger('shift'); // 1, 2, 3
                $table->foreignId('editor_id')->nullable()->constrained('assembly_line_operators')->nullOnDelete();
                $table->foreignId('qc_id')->nullable()->constrained('assembly_line_operators')->nullOnDelete();
                $table->string('status', 20)->default('draft')->index(); // draft, submitted, approved
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('submitted_at')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->text('reopen_reason')->nullable();
                $table->timestamps();

                $table->unique(['report_date', 'line_code', 'shift'], 'uniq_assy_report_date_line_shift');
            });
        }

        if (! Schema::hasTable('assembly_report_jobs')) {
            Schema::create('assembly_report_jobs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('report_id')->constrained('assembly_daily_reports')->cascadeOnDelete();
                $table->unsignedSmallInteger('seq_no')->default(1);
                $table->string('spk_no', 60)->nullable()->index();
                $table->string('customer_name', 120)->nullable();
                $table->string('part_no', 80)->index();
                $table->string('part_name', 255)->nullable();
                $table->unsignedInteger('plan_qty')->nullable();
                $table->unsignedSmallInteger('mp_plan')->nullable();
                $table->unsignedSmallInteger('mp_actual')->nullable();
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->unsignedSmallInteger('break_minutes')->default(0);
                $table->unsignedInteger('output_qty')->default(0);
                $table->unsignedInteger('ok_qty')->default(0);
                $table->unsignedInteger('ng_qty')->default(0);
                $table->boolean('is_parallel')->default(false);
                $table->text('remark')->nullable();
                $table->json('paint_params_json')->nullable();
                $table->timestamps();

                $table->index(['report_id', 'seq_no'], 'idx_assy_job_report_seq');
            });
        }

        if (! Schema::hasTable('assembly_job_hourly_outputs')) {
            Schema::create('assembly_job_hourly_outputs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('job_id')->constrained('assembly_report_jobs')->cascadeOnDelete();
                $table->unsignedTinyInteger('hour_no'); // 1..14
                $table->unsignedInteger('prod_qty')->default(0);
                $table->timestamps();

                $table->unique(['job_id', 'hour_no'], 'uniq_assy_job_hour');
            });
        }

        if (! Schema::hasTable('assembly_job_manpower')) {
            Schema::create('assembly_job_manpower', function (Blueprint $table) {
                $table->id();
                $table->foreignId('job_id')->constrained('assembly_report_jobs')->cascadeOnDelete();
                $table->foreignId('operator_id')->constrained('assembly_line_operators')->restrictOnDelete();
                $table->string('station', 30); // input, melting_screw, packing, other
                $table->timestamps();

                $table->unique(['job_id', 'operator_id', 'station'], 'uniq_assy_job_op_station');
            });
        }

        if (! Schema::hasTable('assembly_job_downtimes')) {
            Schema::create('assembly_job_downtimes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('job_id')->constrained('assembly_report_jobs')->cascadeOnDelete();
                $table->string('category', 20); // man, method, machine, material, other
                $table->unsignedSmallInteger('minutes')->default(0);
                $table->string('reason', 255)->nullable();
                $table->timestamps();

                $table->index(['job_id', 'category'], 'idx_assy_dt_job_cat');
            });
        }

        if (! Schema::hasTable('assembly_job_ng_details')) {
            Schema::create('assembly_job_ng_details', function (Blueprint $table) {
                $table->id();
                $table->foreignId('job_id')->constrained('assembly_report_jobs')->cascadeOnDelete();
                $table->string('part_no', 80)->index(); // FG or sub-component part no
                $table->foreignId('defect_catalog_id')->constrained('second_process_defect_catalogs')->restrictOnDelete();
                $table->unsignedInteger('qty')->default(0);
                $table->string('remark', 255)->nullable();
                $table->timestamps();

                $table->index(['job_id', 'defect_catalog_id'], 'idx_assy_ng_job_defect');
            });
        }

        if (! Schema::hasTable('assembly_job_materials')) {
            Schema::create('assembly_job_materials', function (Blueprint $table) {
                $table->id();
                $table->foreignId('job_id')->constrained('assembly_report_jobs')->cascadeOnDelete();
                $table->string('component_part_no', 80)->index();
                $table->string('component_part_name', 255)->nullable();
                $table->string('lot_number', 120)->nullable()->index(); // STRICT VARCHAR to preserve leading zeros / long codes
                $table->decimal('plan_qty', 12, 3)->nullable();
                $table->decimal('usage_per_unit', 12, 4)->nullable();
                $table->decimal('issued_qty', 12, 3)->default(0);
                $table->decimal('actual_usage', 12, 3)->default(0);
                $table->string('remark', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('assembly_job_setup_checks')) {
            Schema::create('assembly_job_setup_checks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('report_id')->constrained('assembly_daily_reports')->cascadeOnDelete();
                $table->foreignId('job_id')->nullable()->constrained('assembly_report_jobs')->cascadeOnDelete();
                $table->string('item_key', 50);
                $table->string('item_label', 120);
                $table->string('base_value', 60)->nullable();
                $table->string('actual_value', 60)->nullable();
                $table->string('status', 10)->default('na'); // ok, ng, na
                $table->timestamps();

                $table->unique(['report_id', 'job_id', 'item_key'], 'uniq_assy_setup_report_job_item');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assembly_job_setup_checks');
        Schema::dropIfExists('assembly_job_materials');
        Schema::dropIfExists('assembly_job_ng_details');
        Schema::dropIfExists('assembly_job_downtimes');
        Schema::dropIfExists('assembly_job_manpower');
        Schema::dropIfExists('assembly_job_hourly_outputs');
        Schema::dropIfExists('assembly_report_jobs');
        Schema::dropIfExists('assembly_daily_reports');
        Schema::dropIfExists('assembly_line_operators');
    }
};
