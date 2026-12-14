<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssemblyReportJob extends Model
{
    use HasFactory;

    public const SOURCE_PLAN = 'plan';

    public const SOURCE_FLOOR = 'floor';

    protected $table = 'assembly_report_jobs';

    protected $fillable = [
        'report_id',
        'plan_item_id',
        'seq_no',
        'spk_no',
        'customer_name',
        'part_no',
        'part_name',
        'plan_qty',
        'target_per_hour',
        'mp_plan',
        'mp_actual',
        'start_time',
        'end_time',
        'break_minutes',
        'output_qty',
        'ok_qty',
        'ng_qty',
        'is_parallel',
        'source',
        'is_unplanned',
        'remark',
        'paint_params_json',
    ];

    protected $casts = [
        'seq_no' => 'integer',
        'plan_qty' => 'integer',
        'target_per_hour' => 'integer',
        'mp_plan' => 'integer',
        'mp_actual' => 'integer',
        'break_minutes' => 'integer',
        'output_qty' => 'integer',
        'ok_qty' => 'integer',
        'ng_qty' => 'integer',
        'is_parallel' => 'boolean',
        'is_unplanned' => 'boolean',
        'paint_params_json' => 'array',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(AssemblyDailyReport::class, 'report_id');
    }

    public function planItem(): BelongsTo
    {
        return $this->belongsTo(AssemblyProductionPlanItem::class, 'plan_item_id');
    }

    public function masterItem(): BelongsTo
    {
        return $this->belongsTo(MasterListItem::class, 'part_no', 'item_code');
    }

    public function hourlyOutputs(): HasMany
    {
        return $this->hasMany(AssemblyJobHourlyOutput::class, 'job_id')->orderBy('hour_no');
    }

    public function manpower(): HasMany
    {
        return $this->hasMany(AssemblyJobManpower::class, 'job_id');
    }

    public function downtimes(): HasMany
    {
        return $this->hasMany(AssemblyJobDowntime::class, 'job_id');
    }

    public function ngDetails(): HasMany
    {
        return $this->hasMany(AssemblyJobNgDetail::class, 'job_id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(AssemblyJobMaterial::class, 'job_id');
    }

    public function setupChecks(): HasMany
    {
        return $this->hasMany(AssemblyJobSetupCheck::class, 'job_id');
    }
}
