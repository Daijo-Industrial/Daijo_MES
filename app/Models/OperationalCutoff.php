<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperationalCutoff extends Model
{
    public const STORE_PACKAGING = 'store_packaging';

    public const WAREHOUSE_FINISHED_GOODS = 'warehouse_finished_goods';

    protected $primaryKey = 'feature';

    protected $keyType = 'string';

    public $incrementing = false;

    public static function dateFor(string $feature): ?string
    {
        return static::query()->whereKey($feature)->value('cutoff_date');
    }

    public static function setDate(string $feature, ?string $date): void
    {
        if ($date === null) {
            static::query()->whereKey($feature)->delete();

            return;
        }

        static::query()->upsert([
            ['feature' => $feature, 'cutoff_date' => $date],
        ], ['feature'], ['cutoff_date']);
    }
}
