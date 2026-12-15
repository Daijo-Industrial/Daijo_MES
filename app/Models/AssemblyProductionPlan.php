<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssemblyProductionPlan extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'DRAFT';

    public const STATUS_RELEASED = 'RELEASED';

    protected $table = 'assembly_production_plans';

    protected $fillable = [
        'plan_date',
        'status',
        'notes',
        'created_by',
        'released_at',
    ];

    protected $casts = [
        'plan_date' => 'date',
        'released_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(AssemblyProductionPlanItem::class, 'plan_id')
            ->orderBy('line_code')
            ->orderBy('shift')
            ->orderBy('seq_no')
            ->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isReleased(): bool
    {
        return $this->status === self::STATUS_RELEASED;
    }
}
