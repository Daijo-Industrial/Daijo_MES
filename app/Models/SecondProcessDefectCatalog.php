<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SecondProcessDefectCatalog extends Model
{
    use HasFactory;

    public const LAST_SYNCED_CACHE_KEY = 'second_process_defect_catalog_last_synced_at';

    protected $table = 'second_process_defect_catalogs';

    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($catalog) {
            $catalog->name = strtoupper(trim((string) $catalog->name));
        });
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(SecondProcessDefectAlias::class, 'defect_catalog_id');
    }

    public function ngRecords(): HasMany
    {
        return $this->hasMany(SecondProcessNgRecord::class, 'ng_name', 'name');
    }

    public static function activeNames(): array
    {
        return static::where('is_active', true)
            ->orderBy('name')
            ->pluck('name')
            ->toArray();
    }

    public static function markLastSynced(?Carbon $timestamp = null): Carbon
    {
        $ts = ($timestamp ?? now())->copy();
        Cache::forever(self::LAST_SYNCED_CACHE_KEY, $ts->toIso8601String());

        return $ts;
    }

    public static function lastSyncedAt(): ?Carbon
    {
        $raw = Cache::get(self::LAST_SYNCED_CACHE_KEY);
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        try {
            return Carbon::parse($raw);
        } catch (Throwable) {
            return null;
        }
    }
}
