<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('other_downtime_logs')) {
            Schema::create('other_downtime_logs', function (Blueprint $table) {
                $table->id();
                $table->integer('user_id');
                $table->string('item_code')->nullable();
                $table->string('reason');
                $table->string('pic');
                $table->dateTime('end_time')->nullable();
                $table->text('remark')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'end_time']);
                $table->index('created_at');
                $table->index('item_code');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('other_downtime_logs');
    }
};
