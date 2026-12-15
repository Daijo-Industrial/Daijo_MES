<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('assembly_report_jobs')) {
            return;
        }

        Schema::table('assembly_report_jobs', function (Blueprint $table) {
            if (! Schema::hasColumn('assembly_report_jobs', 'plan_item_id')) {
                $table->foreignId('plan_item_id')
                    ->nullable()
                    ->after('report_id')
                    ->constrained('assembly_production_plan_items')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('assembly_report_jobs', 'target_per_hour')) {
                $table->unsignedInteger('target_per_hour')->nullable()->after('plan_qty');
            }

            if (! Schema::hasColumn('assembly_report_jobs', 'source')) {
                $table->string('source', 20)->default('floor')->after('is_parallel')->index();
            }

            if (! Schema::hasColumn('assembly_report_jobs', 'is_unplanned')) {
                $table->boolean('is_unplanned')->default(false)->after('source');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('assembly_report_jobs')) {
            return;
        }

        Schema::table('assembly_report_jobs', function (Blueprint $table) {
            if (Schema::hasColumn('assembly_report_jobs', 'plan_item_id')) {
                $table->dropForeign(['plan_item_id']);
                $table->dropColumn('plan_item_id');
            }
            if (Schema::hasColumn('assembly_report_jobs', 'target_per_hour')) {
                $table->dropColumn('target_per_hour');
            }
            if (Schema::hasColumn('assembly_report_jobs', 'source')) {
                $table->dropColumn('source');
            }
            if (Schema::hasColumn('assembly_report_jobs', 'is_unplanned')) {
                $table->dropColumn('is_unplanned');
            }
        });
    }
};
