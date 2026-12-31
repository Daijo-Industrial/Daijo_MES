<?php

namespace App\Services;

use App\Models\OperationalCutoff;
use App\Models\StoreBoxDetail;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PackagingUsageService
{
    public function cutoffDate(): ?string
    {
        return OperationalCutoff::dateFor(OperationalCutoff::STORE_PACKAGING);
    }

    public function applyCutoff(Builder $query, string $movement, ?string $cutoff): Builder
    {
        return $query->when($cutoff, fn (Builder $query) => $query
            ->whereExists(fn (Builder $labels) => $labels->selectRaw('1')
                ->from('store_box_details as generated')
                ->whereColumn('generated.part_no', $movement.'.partNo')
                ->whereRaw("CAST(generated.label AS CHAR) = {$movement}.label")
                ->where('generated.created_at', '>=', $cutoff.' 00:00:00')));
    }

    public function allowsLabel(string $partNo, string $label): bool
    {
        $serial = StoreBoxDetail::where('part_no', $partNo)->whereRaw('CAST(label AS CHAR) = ?', [$label]);
        if ((clone $serial)->where('status', StoreBoxDetail::STATUS_REMOVED)->exists()) {
            return false;
        }

        return ! $this->cutoffDate() || $serial->afterPackagingCutoff()->exists();
    }

    public function latestMovementIsOut(string $partNo, string $label): bool
    {
        $last = DB::table('barcode_packaging_details as detail')
            ->leftJoin('barcode_packaging_master as document', 'document.id', '=', 'detail.masterId')
            ->where('detail.partNo', $partNo)->where('detail.label', $label)
            ->orderByDesc('detail.id')->lockForUpdate()->first(['detail.position', 'document.tipeBarcode']);

        if (! $last) {
            return false;
        }

        $direction = strtolower(trim($last->tipeBarcode ?? ''));
        if (in_array($direction, ['in', 'out'], true)) {
            return $direction === 'out';
        }

        return in_array(strtolower(trim($last->position ?? '')), ['customer', 'customerjakarta', 'customerkarawang'], true);
    }

    public function completedCycles(?string $cutoff = null): Builder
    {
        $events = $this->applyCutoff(DB::table('barcode_packaging_details as movement'), 'movement', $cutoff)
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
