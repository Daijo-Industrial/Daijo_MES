<?php

namespace App\Services;

use App\Models\MwhIncomingHeader;
use App\Models\MwhOutgoing;
use App\Models\MwhPallet;
use App\Models\MwhPalletReturn;
use App\Models\MwhPosition;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaterialProductionReturnService
{
    public function __construct(private MaterialWarehouseService $warehouseService) {}

    public function receive(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $row = $data['items'][0];
            $outgoing = MwhOutgoing::where('outgoing_code', $data['original_outgoing_code'])
                ->where('whse_id', $data['whse_id'])
                ->where('item_code', $row['item_code'])
                ->lockForUpdate()
                ->first();

            $pallet = $outgoing?->pallet()->lockForUpdate()->first();
            if (! $pallet || trim($row['lot_no'] ?? '') !== (string) $pallet->lot_no
                || (int) ($pallet->whse_id ?? $outgoing->whse_id) !== (int) $data['whse_id']) {
                throw ValidationException::withMessages([
                    'original_outgoing_code' => 'Pilih Outgoing yang sesuai dengan gudang, material, dan lot.',
                ]);
            }

            $quantity = (float) $row['qty'];
            $remaining = max(0, round((float) $outgoing->qty_taken - $this->warehouseService->returnedQuantity($outgoing), 2));
            if ($quantity > $remaining) {
                throw ValidationException::withMessages(['items.0.qty' => "Sisa yang bisa diretur: {$remaining} kg."]);
            }

            $header = MwhIncomingHeader::create([
                'whse_id' => $data['whse_id'],
                'document_no' => $this->warehouseService->generateDocumentNo(),
                'incoming_type' => 'RETURN_PRODUCTION',
                'original_outgoing_code' => $outgoing->outgoing_code,
                'returned_from' => trim($data['returned_from'] ?? '') ?: ($outgoing->issued_to ?: 'Produksi'),
                'arrival_date' => $data['arrival_date'],
                'remarks' => $data['remarks'] ?? null,
            ]);

            $newQuantity = round((float) $pallet->current_qty + $quantity, 2);
            $sourcePosition = $pallet->position_id ? $this->findPosition($pallet->position_id, $header->whse_id) : null;
            $canReuse = $newQuantity <= 1000 && ! $pallet->is_qc_hold
                && (! $pallet->position_id || ($sourcePosition && $this->hasCapacity($sourcePosition, $quantity)));

            if ($canReuse) {
                $pallet->update([
                    'current_qty' => $newQuantity,
                    'status' => $newQuantity < (float) $pallet->initial_qty ? 'PARTIAL' : 'STORED',
                ]);

                MwhPalletReturn::create([
                    'incoming_header_id' => $header->id,
                    'outgoing_id' => $outgoing->id,
                    'pallet_id' => $pallet->id,
                    'position_id' => $sourcePosition?->id,
                    'quantity' => $quantity,
                ]);
                $results = [$this->result($pallet, $quantity, $sourcePosition, true)];
            } else {
                $results = $this->createPallets($header, $pallet, $quantity, $row['position_id'] ?? null);
            }

            return [$header, $results];
        }, 3);
    }

    private function createPallets(MwhIncomingHeader $header, MwhPallet $source, float $quantity, ?string $positionId): array
    {
        $position = null;
        if ($positionId && $positionId !== 'TEMPORARY') {
            $position = $this->findPosition((int) $positionId, $header->whse_id);
            if (! $position || ! $this->hasCapacity($position, $quantity)) {
                throw ValidationException::withMessages(['items.0.position_id' => 'Kapasitas slot tidak cukup. Pilih slot lain atau Temporary.']);
            }
        }

        $results = [];
        while ($quantity > 0) {
            $palletQty = min(1000.0, $quantity);
            $pallet = MwhPallet::create([
                'whse_id' => $header->whse_id,
                'pallet_id' => $this->warehouseService->generatePalletId(),
                'incoming_header_id' => $header->id,
                'item_code' => $source->item_code,
                'lot_no' => $source->lot_no,
                'initial_qty' => $palletQty,
                'current_qty' => $palletQty,
                'uom' => 'KG',
                'position_id' => $position?->id,
                'initial_position_id' => $position?->id,
                'status' => 'STORED',
                'is_qc_hold' => (bool) $source->is_qc_hold,
                'qc_hold_reason' => $source->qc_hold_reason,
            ]);
            $results[] = $this->result($pallet, $palletQty, $position, false);
            $quantity = round($quantity - $palletQty, 2);
        }

        return $results;
    }

    private function findPosition(int $positionId, int $warehouseId): ?MwhPosition
    {
        return MwhPosition::whereHas('rack', fn ($query) => $query->where('whse_id', $warehouseId))
            ->lockForUpdate()->find($positionId);
    }

    private function hasCapacity(MwhPosition $position, float $quantity): bool
    {
        $stored = MwhPallet::where('position_id', $position->id)->where('current_qty', '>', 0)->sum('current_qty');

        return round((float) $stored + $quantity, 2) <= (float) $position->max_capacity;
    }

    private function result(MwhPallet $pallet, float $quantity, ?MwhPosition $position, bool $reused): array
    {
        if ($position) {
            $this->warehouseService->updatePositionStatus($position->id);
        }

        return [
            'pallet_id' => $pallet->pallet_id,
            'item_code' => $pallet->item_code,
            'qty' => $quantity,
            'position' => $position?->position_code ?? 'TEMPORARY',
            'is_temporary' => ! $position,
            'reused' => $reused,
        ];
    }
}
