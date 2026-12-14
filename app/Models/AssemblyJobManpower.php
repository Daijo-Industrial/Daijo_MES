<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssemblyJobManpower extends Model
{
    use HasFactory;

    protected $table = 'assembly_job_manpower';

    protected $fillable = [
        'job_id',
        'operator_id',
        'station',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(AssemblyReportJob::class, 'job_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(AssemblyLineOperator::class, 'operator_id');
    }
}
