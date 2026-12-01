<?php

namespace App\Models\Inspection;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InspectionReport extends Model
{
    use HasFactory;

    protected $table = 'inspection_reports';

    protected $fillable = [
        'document_number',
        'dic_id',
        'customer',
        'inspection_date',
        'part_number',
        'part_name',
        'weight',
        'weight_uom',
        'material',
        'color',
        'tool_number_or_cav_number',
        'production_cycle_time',
        'machine_number',
        'shift',
        'operator',
        'inspector',
        'status',
        'inspector_autograph',
        'leader_autograph',
        'head_autograph',
    ];

    protected $casts = [
        'dic_id' => 'integer',
        'inspection_date' => 'date',
        'weight' => 'double',
        'production_cycle_time' => 'double',
        'shift' => 'integer',
    ];

    /**
     * Normalize a production cycle time input (in seconds) to a positive float or null.
     */
    public static function normalizeCycleTime(mixed $value): ?float
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        $numeric = (float) $value;

        return $numeric > 0 ? $numeric : null;
    }

    /**
     * Format a positive cycle time value without trailing decimal zeros.
     */
    public static function formatCycleTime(mixed $value, int $decimals = 2): string
    {
        $normalized = self::normalizeCycleTime($value);
        if ($normalized === null) {
            return '-';
        }

        return rtrim(rtrim(number_format($normalized, $decimals), '0'), '.');
    }

    /**
     * Daily Item Code (DIC) production schedule reference.
     */
    public function dailyItemCode(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\DailyItemCode::class, 'dic_id');
    }

    /**
     * Detail inspection reports across periods (Period 1 to 4).
     */
    public function detailInspectionReports(): HasMany
    {
        return $this->hasMany(
            DetailInspectionReport::class,
            'inspection_report_document_number',
            'document_number'
        );
    }

    /**
     * Dimension measurements associated with this report.
     */
    public function dimensionData(): HasMany
    {
        return $this->hasMany(
            InspectionDimension::class,
            'inspection_report_document_number',
            'document_number'
        );
    }

    /**
     * Shift problems / downtime recorded for this report.
     */
    public function problemData(): HasMany
    {
        return $this->hasMany(
            InspectionProblem::class,
            'inspection_report_document_number',
            'document_number'
        );
    }

    /**
     * Production output and rejection quantity summary.
     */
    public function quantityData(): HasOne
    {
        return $this->hasOne(
            InspectionQuantity::class,
            'inspection_report_document_number',
            'document_number'
        );
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeSubmitted($query)
    {
        return $query->where('status', 'submitted');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isSubmitted(): bool
    {
        return $this->status === 'submitted';
    }
}
