<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssemblyJobHourlyOutput extends Model
{
    use HasFactory;

    protected $table = 'assembly_job_hourly_outputs';

    protected $fillable = [
        'job_id',
        'hour_no',
        'prod_qty',
    ];

    protected $casts = [
        'hour_no' => 'integer',
        'prod_qty' => 'integer',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(AssemblyReportJob::class, 'job_id');
    }
}
