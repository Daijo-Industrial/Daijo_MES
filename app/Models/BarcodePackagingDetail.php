<?php

namespace App\Models;

use App\Services\PackagingUsageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BarcodePackagingDetail extends Model
{
    protected $table = 'barcode_packaging_details';

    protected $fillable = [
        'masterId',
        'noDokumen',
        'partNo',
        'quantity',
        'label',
        'position',
        'scantime',
    ];

    public function scopeAfterPackagingCutoff(Builder $query): Builder
    {
        $usage = app(PackagingUsageService::class);
        $usage->applyCutoff($query->getQuery(), $this->getTable(), $usage->cutoffDate());

        return $query;
    }

    public function masterBarcode()
    {
        return $this->belongsTo(BarcodePackagingMaster::class, 'masterId', 'id');
    }
}
