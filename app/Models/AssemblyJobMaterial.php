<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssemblyJobMaterial extends Model
{
    use HasFactory;

    protected $table = 'assembly_job_materials';

    protected $fillable = [
        'job_id',
        'component_part_no',
        'component_part_name',
        'lot_number',
        'plan_qty',
        'usage_per_unit',
        'issued_qty',
        'actual_usage',
        'remark',
    ];

    protected $casts = [
        'lot_number' => 'string',
        'plan_qty' => 'float',
        'usage_per_unit' => 'float',
        'issued_qty' => 'float',
        'actual_usage' => 'float',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(AssemblyReportJob::class, 'job_id');
    }

    public function getBalanceAttribute(): float
    {
        return round((float) $this->issued_qty - (float) $this->actual_usage, 3);
    }
}
