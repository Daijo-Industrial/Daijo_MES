<?php

namespace App\Livewire\Wms;

use App\Models\WmsPalletForm;
use App\Models\WmsPrepareDocument;
use App\Models\WmsPosition;
use App\Models\WmsWarehouse;
use App\Services\WmsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class PrepareShipment extends Component
{
    use WithPagination;

    public int $warehouseId = 0;

    public string $item = '';

    public string $pallet = '';

    public string $stage = 'ready';

    public string $sort = 'fifo';

    #[Locked]
    public ?string $partialPalletId = null;

    public array $partialBoxCounts = [];

    public array $checkedGroups = [];

    public string $doReference = '';

    #[Locked]
    public array $draft = [];

    public function mount(): void
    {
        $this->warehouseId = (int) WmsWarehouse::orderBy('id')->value('id');
    }

    public function updatingWarehouseId(): void
    {
        $this->closePartialPrepare();
        $this->resetPage();
        $this->resetPage('historyPage');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['item', 'pallet', 'stage', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function openPartialPrepare(string $palletId): void
    {
        $this->ensureReady(WmsPalletForm::findOrFail($palletId));
        $this->resetValidation();
        $this->partialPalletId = $palletId;
        $this->reset(['partialBoxCounts', 'checkedGroups']);
    }

    public function closePartialPrepare(): void
    {
        $this->reset(['partialPalletId', 'partialBoxCounts', 'checkedGroups']);
        $this->resetValidation();
    }

    public function savePartialPrepare(): void
    {
        $this->validate([
            'checkedGroups' => 'required|array|min:1',
            'checkedGroups.*' => 'integer|distinct',
            'partialBoxCounts.*' => 'nullable|integer|min:0',
        ]);
        $pallet = WmsPalletForm::findOrFail($this->partialPalletId);
        $this->queuePallet($pallet, 'PARTIAL', $this->choosePreparedBoxes($pallet));
        $this->closePartialPrepare();
    }

    public function queueFullPrepare(string $palletId): void
    {
        $pallet = WmsPalletForm::findOrFail($palletId);
        $this->queuePallet($pallet, 'FULL', $pallet->details()->where('qty', '>', 0)->pluck('id')->all());
    }

    private function queuePallet(WmsPalletForm $pallet, string $mode, array $boxIds): void
    {
        $this->ensureReady($pallet);
        $this->draft[$pallet->pallet_id] = [
            'warehouse_id' => $this->warehouseId,
            'mode' => $mode,
            'box_ids' => $boxIds,
            'items' => $this->describeBoxes($pallet->details()->whereKey($boxIds)->get()),
        ];
    }

    public function removeDraftPallet(string $palletId): void
    {
        unset($this->draft[$palletId]);
    }

    private function describeBoxes($selected): array
    {
        return $selected->groupBy('part_no')->map(fn ($boxes, $code) => [
            'item' => $code,
            'boxes' => $boxes->count(),
            'qty' => $boxes->sum('qty'),
            'labels' => $boxes->pluck('label')->filter()->values()->all(),
        ])->values()->all();
    }

    private function ensureReady(WmsPalletForm $pallet): void
    {
        if ($pallet->position?->rack?->warehouse?->id !== $this->warehouseId
            || ($this->draft && reset($this->draft)['warehouse_id'] !== $this->warehouseId)) {
            throw ValidationException::withMessages(['draft' => 'Pallet dan checklist harus dari gudang yang sama. Kembali ke gudang checklist atau hapus isinya.']);
        }

        if (! $pallet->position_id || $pallet->prepare_mode || $pallet->status === 'OUT' || $pallet->total_pallet_qty <= 0) {
            throw ValidationException::withMessages(['draft' => "Pallet {$pallet->pallet_id} sudah tidak siap dipicking."]);
        }
    }

    public function savePrepareDocument(WmsService $service): void
    {
        $this->authorizePrepareWrite();

        $this->validate(['draft' => 'required|array|min:1', 'doReference' => 'nullable|string|max:100']);
        $document = DB::transaction(function () use ($service) {
            $pallets = WmsPalletForm::whereKey(array_keys($this->draft))->orderBy('pallet_id')->lockForUpdate()->get()->keyBy('pallet_id');
            $lines = [];
            foreach ($this->draft as $id => $selection) {
                $pallet = $pallets->get($id);
                if (! $pallet) {
                    throw ValidationException::withMessages(['draft' => "Pallet {$id} sudah tidak tersedia."]);
                }

                $this->ensureReady($pallet);
                $available = $pallet->details()->where('qty', '>', 0)->lockForUpdate()->get();
                $selected = $available->whereIn('id', $selection['box_ids']);
                $isFull = $selection['mode'] === 'FULL';
                if ($selected->isEmpty() || $selected->count() !== count($selection['box_ids'])
                    || $isFull !== ($selected->count() === $available->count())) {
                    throw ValidationException::withMessages(['draft' => "Isi pallet {$id} berubah. Hapus dari checklist lalu pilih ulang."]);
                }

                $lines[$id] = [
                    'pallet' => $id,
                    'warehouse_id' => $this->warehouseId,
                    'warehouse_code' => $pallet->position->rack->warehouse->whse_code,
                    'mode' => $selection['mode'],
                    'slot' => $pallet->position?->position_code,
                    'slot_id' => $pallet->position_id,
                    'items' => $this->describeBoxes($selected),
                ];
            }

            $reference = trim($this->doReference);
            $document = WmsPrepareDocument::create([
                'do_reference' => $reference === '' ? null : $reference,
                'picking_lines' => array_values($lines),
            ]);

            foreach ($pallets as $id => $pallet) {
                $mode = $this->draft[$id]['mode'];
                $origin = $pallet->position_id;
                $pallet->prepare_mode = $mode;
                $pallet->prepare_document_id = $document->id;
                $pallet->prepared_box_ids = $mode === 'PARTIAL' ? $this->draft[$id]['box_ids'] : null;
                if ($mode === 'FULL') {
                    $pallet->position_id = null;
                    $pallet->assigned_at = null;
                }
                $pallet->save();

                if ($mode === 'FULL') {
                    $service->updatePositionStatus($origin);
                }
                $service->logTransaction($id, 'PREPARE', $origin, 'Dokumen PREP-'.$document->id);
            }

            return $document;
        }, 3);

        $this->reset(['draft', 'doReference']);
        $this->stage = 'preparing';
        $this->resetPage();
        session()->flash('success', "Dokumen PREP-{$document->id} berhasil disimpan.");
    }

    private function boxGroups(WmsPalletForm $pallet)
    {
        return $pallet->details()->where('qty', '>', 0)->orderBy('id')->get()
            ->groupBy('part_no')->keyBy(fn ($boxes) => $boxes->first()->id);
    }

    private function choosePreparedBoxes(WmsPalletForm $pallet): array
    {
        $groups = $this->boxGroups($pallet);
        $selected = [];
        foreach ($this->checkedGroups as $groupId) {
            $count = (int) ($this->partialBoxCounts[$groupId] ?? 0);
            $boxes = $groups->get($groupId);
            if (! $boxes || $count < 1 || $count > $boxes->count()) {
                throw ValidationException::withMessages([
                    "partialBoxCounts.{$groupId}" => 'Isi jumlah box antara 1 dan stok yang tersedia.',
                ]);
            }

            array_push($selected, ...$boxes->take($count)->pluck('id')->all());
        }

        if (! $selected || count($selected) >= $groups->sum(fn ($boxes) => $boxes->count())) {
            throw ValidationException::withMessages([
                'partialBoxCounts' => 'Pilih minimal satu box dan sisakan minimal satu box. Gunakan Prepare Penuh untuk mengambil semuanya.',
            ]);
        }

        return $selected;
    }

    public function finishPrepare(string $palletId, WmsService $service): void
    {
        $this->authorizePrepareWrite();

        DB::transaction(function () use ($palletId, $service) {
            $pallet = WmsPalletForm::lockForUpdate()->findOrFail($palletId);
            if ($pallet->prepare_mode) {
                $pallet->prepare_mode = null;
                $pallet->prepared_box_ids = null;
                $pallet->prepare_document_id = null;
                $pallet->save();
                $service->logTransaction($palletId, 'FINISH_PREPARE', $pallet->position_id, 'Persiapan selesai');
            }
        }, 3);

        session()->flash('success', 'Prepare selesai. Pallet tanpa slot tersedia untuk di-assign kembali.');
    }

    public function cancelPrepare(string $palletId, WmsService $service): void
    {
        $this->authorizePrepareWrite();

        $this->cancelSelection($service, $palletId, null);
    }

    public function cancelPrepareDocument(int $documentId, WmsService $service): void
    {
        $this->authorizePrepareWrite();

        $this->cancelSelection($service, null, $documentId);
    }

    private function authorizePrepareWrite(): void
    {
        $user = auth()->user();
        abort_if($user && (
            $user->blocksSidebarRoute('wms.prepare-shipment')
            || $user->sidebarFeatureIsReadOnly('wms.prepare-shipment')
        ), 403, 'Prepare Pengiriman hanya untuk melihat data.');
    }

    private function cancelSelection(WmsService $service, ?string $palletId, ?int $documentId): void
    {
        $result = DB::transaction(function () use ($service, $palletId, $documentId) {
            $pallets = WmsPalletForm::whereNotNull('prepare_mode')
                ->where('total_pallet_qty', '>', 0)->where('status', '!=', 'OUT')
                ->when($palletId !== null, fn ($query) => $query->whereKey($palletId),
                    fn ($query) => $query->where('prepare_document_id', $documentId))
                ->orderBy('pallet_id')->lockForUpdate()->get();

            if ($pallets->isEmpty()) {
                return null;
            }

            $document = WmsPrepareDocument::lockForUpdate()->find($pallets->first()->prepare_document_id);
            $lines = collect($document?->picking_lines ?? [])->keyBy('pallet');
            $temporary = [];
            foreach ($pallets as $pallet) {
                $line = $lines->get($pallet->pallet_id);
                if ($pallet->prepare_mode === 'FULL' && ! $pallet->position_id) {
                    $position = $this->availableOrigin($line);
                    if ($position) {
                        $pallet->position_id = $position->id;
                        $pallet->assigned_at = now();
                    } else {
                        $temporary[] = $pallet->pallet_id;
                    }
                }

                $pallet->prepare_mode = null;
                $pallet->prepared_box_ids = null;
                $pallet->prepare_document_id = null;
                $pallet->save();
                if ($pallet->position_id) {
                    $service->updatePositionStatus($pallet->position_id);
                }
                $service->logTransaction($pallet->pallet_id, 'CANCEL_PREPARE', $pallet->position_id, 'Prepare dibatalkan');

                if ($line) {
                    $line['cancelled_at'] = now()->toDateTimeString();
                    $lines->put($pallet->pallet_id, $line);
                }
            }

            if ($document) {
                $document->update(['picking_lines' => $lines->values()->all()]);
            }

            return $temporary;
        }, 3);

        if ($result === null) {
            session()->flash('error', 'Tidak ada pallet aktif untuk dibatalkan.');
            return;
        }

        $this->resetPage();
        session()->flash('success', $result
            ? 'Prepare dibatalkan. Assign ulang pallet di Temporary: '.implode(', ', $result).'.'
            : 'Prepare dibatalkan. Pallet tersedia kembali di slot.');
    }

    private function availableOrigin(?array $line): ?WmsPosition
    {
        if (empty($line['slot_id']) && empty($line['slot'])) {
            return null;
        }

        $positions = WmsPosition::when(isset($line['slot_id']),
            fn ($query) => $query->whereKey($line['slot_id']),
            fn ($query) => $query->where('position_code', $line['slot']))
            ->limit(2)->lockForUpdate()->get();

        if ($positions->count() !== 1 || $positions->first()->status !== 'EMPTY') {
            return null;
        }

        $position = $positions->first();
        return WmsPalletForm::where('position_id', $position->id)
            ->where('total_pallet_qty', '>', 0)->where('status', '!=', 'OUT')->exists()
            ? null
            : $position;
    }

    public function render()
    {
        $item = trim($this->item);
        $pallet = trim($this->pallet);
        $warehouses = WmsWarehouse::orderBy('whse_code')->get();
        $documents = WmsPrepareDocument::query()
            ->when($this->warehouseId,
                fn ($query) => $query->where('picking_lines->[0]->warehouse_id', $this->warehouseId),
                fn ($query) => $query->whereNull('picking_lines->[0]->warehouse_id'));
        $pallets = WmsPalletForm::with(['position.rack.warehouse', 'details', 'prepareDocument'])
            ->where('total_pallet_qty', '>', 0)
            ->where('status', '!=', 'OUT')
            ->when($this->stage === 'preparing',
                fn ($query) => $query->whereNotNull('prepare_mode')->where(fn ($scope) => $scope
                    ->whereIn('prepare_document_id', (clone $documents)->select('id'))
                    ->when(! $this->warehouseId, fn ($legacy) => $legacy->orWhereNull('prepare_document_id'))),
                fn ($query) => $query->whereNull('prepare_mode')->whereHas('position.rack.warehouse',
                    fn ($warehouse) => $warehouse->whereKey($this->warehouseId)))
            ->when($pallet !== '', fn ($query) => $query->where('pallet_id', 'like', "%{$pallet}%"))
            ->when($item !== '', fn ($query) => $query->whereHas('details', fn ($detail) => $detail
                ->where('qty', '>', 0)->where('part_no', 'like', "%{$item}%")))
            ->when($this->sort === 'item', fn ($query) => $query
                ->withMin(['details as fifo_item_code' => fn ($detail) => $detail
                    ->where('qty', '>', 0)
                    ->when($item !== '', fn ($match) => $match->where('part_no', 'like', "%{$item}%"))], 'part_no')
                ->orderBy('fifo_item_code'))
            ->when($this->stage === 'preparing', fn ($query) => $query->orderByDesc('prepare_document_id'))
            ->orderByRaw("COALESCE(NULLIF(prod_date, ''), DATE(created_at)) ASC")
            ->orderBy('created_at')
            ->orderBy('pallet_id')
            ->paginate(20);

        $partialPallet = $this->partialPalletId ? WmsPalletForm::find($this->partialPalletId) : null;
        $partialGroups = $partialPallet ? $this->boxGroups($partialPallet) : collect();

        $history = $this->stage === 'history' ? $documents->withCount([
            'pallets as active_pallets_count' => fn ($query) => $query->whereNotNull('prepare_mode')->where('total_pallet_qty', '>', 0)->where('status', '!=', 'OUT'),
        ])->latest('id')->paginate(15, ['*'], 'historyPage') : null;

        return view('livewire.wms.prepare-shipment', compact('pallets', 'partialPallet', 'partialGroups', 'history', 'warehouses'));
    }
}
