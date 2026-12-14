<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssemblyJobNgDetail extends Model
{
    use HasFactory;

    protected $table = 'assembly_job_ng_details';

    protected $fillable = [
        'job_id',
        'part_no',
        'defect_catalog_id',
        'qty',
        'remark',
    ];

    protected $casts = [
        'qty' => 'integer',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(AssemblyReportJob::class, 'job_id');
    }

    public function defect(): BelongsTo
    {
        return $this->belongsTo(SecondProcessDefectCatalog::class, 'defect_catalog_id');
    }
}
