<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssemblyJobDowntime extends Model
{
    use HasFactory;

    protected $table = 'assembly_job_downtimes';

    protected $fillable = [
        'job_id',
        'category',
        'minutes',
        'reason',
    ];

    protected $casts = [
        'minutes' => 'integer',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(AssemblyReportJob::class, 'job_id');
    }
}
