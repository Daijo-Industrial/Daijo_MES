<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssemblyDailyReport extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_APPROVED = 'approved';

    protected $table = 'assembly_daily_reports';

    protected $fillable = [
        'report_date',
        'line_code',
        'shift',
        'editor_id',
        'qc_id',
        'status',
        'notes',
        'created_by',
        'submitted_at',
        'approved_by',
        'approved_at',
        'reopen_reason',
    ];

    protected $casts = [
        'report_date' => 'date',
        'shift' => 'integer',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function editor(): BelongsTo
    {
        return $this->belongsTo(AssemblyLineOperator::class, 'editor_id');
    }

    public function qc(): BelongsTo
    {
        return $this->belongsTo(AssemblyLineOperator::class, 'qc_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(AssemblyReportJob::class, 'report_id')->orderBy('seq_no')->orderBy('id');
    }

    public function setupChecks(): HasMany
    {
        return $this->hasMany(AssemblyJobSetupCheck::class, 'report_id');
    }

    public function isLocked(): bool
    {
        return in_array($this->status, [self::STATUS_SUBMITTED, self::STATUS_APPROVED], true);
    }

    public function getLineLabelAttribute(): string
    {
        return config("assembly.lines.{$this->line_code}.label", "Line {$this->line_code}");
    }

    public function getShiftLabelAttribute(): string
    {
        return config("assembly.shifts.{$this->shift}.label", "Shift {$this->shift}");
    }
}
