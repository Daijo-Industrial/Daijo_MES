<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PackagingUsageService
{
    public function completedCycles(): Builder
    {
        $events = DB::table('barcode_packaging_details as movement')
            ->leftJoin('barcode_packaging_master as document', 'movement.masterId', '=', 'document.id')
            ->where('movement.label', '!=', 'ADJUST')
            ->select('movement.id', 'movement.partNo', 'movement.label')
            ->selectRaw(<<<'SQL'
                CASE
                    WHEN LOWER(TRIM(movement.position)) IN ('jakarta', 'karawang') THEN 'plant'
                    WHEN LOWER(TRIM(movement.position)) IN ('customerjakarta', 'customerkarawang', 'customer')
                        OR (LOWER(TRIM(document.tipeBarcode)) = 'out'
                            AND LOWER(TRIM(document.location)) IN ('jakarta', 'karawang'))
                    THEN CASE
                        WHEN LOWER(TRIM(REPLACE(document.customer, '.', ''))) IN
                            ('jakarta', 'karawang', 'kbn', 'kiic', 'daijo', 'pt daijo industrial', 'daijo industrial')
                            OR (LOWER(document.customer) LIKE '%daijo%' AND (
                                LOWER(document.customer) LIKE '%jakarta%'
                                OR LOWER(document.customer) LIKE '%karawang%'
                                OR LOWER(document.customer) LIKE '%kbn%'
                                OR LOWER(document.customer) LIKE '%kiic%'
                            ))
                        THEN 'internal_transfer'
                        ELSE 'customer'
                    END
                END AS movement_kind
                SQL);

        $sequence = DB::query()->fromSub($events, 'events')
            ->whereNotNull('movement_kind')
            ->select('partNo', 'label', 'movement_kind')
            ->selectRaw('LAG(movement_kind) OVER (PARTITION BY partNo, label ORDER BY id) AS previous_kind');

        return DB::query()->fromSub($sequence, 'movement_sequence')
            ->where('movement_kind', 'plant')
            ->where('previous_kind', 'customer')
            ->select('partNo', 'label')
            ->selectRaw('COUNT(*) AS usage_count')
            ->groupBy('partNo', 'label');
    }
}
