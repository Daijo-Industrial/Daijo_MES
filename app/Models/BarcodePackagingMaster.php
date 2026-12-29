<?php

namespace App\Models;

use App\Services\PackagingUsageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BarcodePackagingMaster extends Model
{
    protected $table = 'barcode_packaging_master';

    protected $fillable = [
        'noDokumen',
        'so_number',
        'customer',
        'dateScan',
        'tipeBarcode',
        'location',
    ];

    public function scopeWithVisibleDetails(Builder $query): Builder
    {
        return app(PackagingUsageService::class)->cutoffDate()
            ? $query->withWhereHas('detailBarcode', fn ($details) => $details->afterPackagingCutoff())
            : $query->with('detailBarcode');
    }

    public function detailBarcode()
    {
        return $this->hasMany(BarcodePackagingDetail::class, 'masterId', 'id');
    }
}
