<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssemblyProductionPlanItem extends Model
{
    use HasFactory;

    protected $table = 'assembly_production_plan_items';

    protected $fillable = [
        'plan_id',
        'line_code',
        'shift',
        'seq_no',
        'pic_operator_id',
        'part_no',
        'part_name',
        'customer_name',
        'spk_no',
        'plan_qty',
        'target_per_hour',
        'mp_plan',
        'notes',
    ];

    protected $casts = [
        'shift' => 'integer',
        'seq_no' => 'integer',
        'plan_qty' => 'integer',
        'target_per_hour' => 'integer',
        'mp_plan' => 'integer',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(AssemblyProductionPlan::class, 'plan_id');
    }

    public function picOperator(): BelongsTo
    {
        return $this->belongsTo(AssemblyLineOperator::class, 'pic_operator_id');
    }

    public function masterItem(): BelongsTo
    {
        return $this->belongsTo(MasterListItem::class, 'part_no', 'item_code');
    }

    public function reportJobs(): HasMany
    {
        return $this->hasMany(AssemblyReportJob::class, 'plan_item_id');
    }

    public function getEstimatedHoursAttribute(): ?float
    {
        if (! $this->target_per_hour || $this->target_per_hour <= 0 || $this->plan_qty <= 0) {
            return null;
        }

        return round($this->plan_qty / $this->target_per_hour, 2);
    }
}
