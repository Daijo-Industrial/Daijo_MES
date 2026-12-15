<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssemblyJobSetupCheck extends Model
{
    use HasFactory;

    public const STATUS_OK = 'ok';

    public const STATUS_NG = 'ng';

    public const STATUS_NA = 'na';

    protected $table = 'assembly_job_setup_checks';

    protected $fillable = [
        'report_id',
        'job_id',
        'item_key',
        'item_label',
        'base_value',
        'actual_value',
        'status',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(AssemblyDailyReport::class, 'report_id');
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(AssemblyReportJob::class, 'job_id');
    }
}
