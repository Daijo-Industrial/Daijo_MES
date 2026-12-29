<?php

namespace App\Models;

use App\Services\PackagingUsageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StoreBoxDetail extends Model
{
    use HasFactory;

    protected $table = 'store_box_details';

    protected $fillable = [
        'part_no',
        'label',
        'status',
        'remark',
    ];

    public function scopeAfterPackagingCutoff(Builder $query): Builder
    {
        $cutoff = app(PackagingUsageService::class)->cutoffDate();

        return $query->when($cutoff, fn ($labels) => $labels->where('created_at', '>=', $cutoff.' 00:00:00'));
    }

    public function boxData()
    {
        return $this->belongsTo(StoreBoxData::class, 'part_no', 'part_no');
    }
}
