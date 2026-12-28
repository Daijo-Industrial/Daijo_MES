<?php

namespace App\Livewire\Wms;

use App\Models\WmsPalletForm;
use App\Services\WmsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class PrepareShipment extends Component
{
    use WithPagination;

    public string $item = '';

    public string $pallet = '';

    public string $stage = 'ready';

    public string $sort = 'fifo';

    #[Locked]
    public ?string $partialPalletId = null;

    public array $partialBoxCounts = [];

    public function updated(string $property): void
    {
        if (in_array($property, ['item', 'pallet', 'stage', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function openPartialPrepare(string $palletId): void
    {
        WmsPalletForm::findOrFail($palletId);
        $this->resetValidation();
        $this->partialPalletId = $palletId;
        $this->partialBoxCounts = [];
    }

    public function closePartialPrepare(): void
    {
        $this->reset(['partialPalletId', 'partialBoxCounts']);
        $this->resetValidation();
    }

    public function savePartialPrepare(WmsService $service): void
    {
        $this->validate(['partialBoxCounts.*' => 'nullable|integer|min:0']);
        if ($this->partialPalletId && $this->startPrepare($this->partialPalletId, 'PARTIAL', $service)) {
            $this->closePartialPrepare();
            $this->stage = 'preparing';
            $this->resetPage();
        }
    }

    public function preparePallet(string $palletId, string $mode, WmsService $service): void
    {
        abort_unless($mode === 'FULL', 422);

        $this->startPrepare($palletId, $mode, $service);
    }

    private function startPrepare(string $palletId, string $mode, WmsService $service): bool
    {
        $prepared = DB::transaction(function () use ($palletId, $mode, $service) {
            $pallet = WmsPalletForm::lockForUpdate()->findOrFail($palletId);
            if (! $pallet->position_id || $pallet->prepare_mode || $pallet->status === 'OUT' || $pallet->total_pallet_qty <= 0) {
                return false;
            }

            $pallet->prepared_box_ids = $mode === 'PARTIAL' ? $this->choosePreparedBoxes($pallet) : null;
            $origin = $pallet->position_id;
            $pallet->prepare_mode = $mode;
            if ($mode === 'FULL') {
                $pallet->position_id = null;
                $pallet->assigned_at = null;
            }
            $pallet->save();

            if ($mode === 'FULL') {
                $service->updatePositionStatus($origin);
            }
            $service->logTransaction($palletId, 'PREPARE', $origin, $mode === 'FULL' ? 'Prepare satu pallet' : 'Prepare sebagian pallet');

            return true;
        }, 3);

        session()->flash($prepared ? 'success' : 'error', $prepared
            ? 'Pallet masuk area Prepare.'
            : 'Pilih pallet aktif yang sudah punya slot dan belum masuk Prepare.');

        return $prepared;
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
        foreach ($this->partialBoxCounts as $groupId => $count) {
            $count = (int) $count;
            if ($count === 0) {
                continue;
            }

            $boxes = $groups->get($groupId);
            if (! $boxes || $count > $boxes->count()) {
                throw ValidationException::withMessages([
                    "partialBoxCounts.{$groupId}" => 'Jumlah melebihi box yang tersedia. Periksa kembali isi pallet.',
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
        DB::transaction(function () use ($palletId, $service) {
            $pallet = WmsPalletForm::lockForUpdate()->findOrFail($palletId);
            if ($pallet->prepare_mode) {
                $pallet->prepare_mode = null;
                $pallet->prepared_box_ids = null;
                $pallet->save();
                $service->logTransaction($palletId, 'FINISH_PREPARE', $pallet->position_id, 'Persiapan selesai');
            }
        }, 3);

        session()->flash('success', 'Prepare selesai. Pallet tanpa slot tersedia untuk di-assign kembali.');
    }

    public function render()
    {
        $item = trim($this->item);
        $pallet = trim($this->pallet);
        $pallets = WmsPalletForm::with(['position.rack.warehouse', 'details'])
            ->where('total_pallet_qty', '>', 0)
            ->where('status', '!=', 'OUT')
            ->when($this->stage === 'preparing',
                fn ($query) => $query->whereNotNull('prepare_mode'),
                fn ($query) => $query->whereNull('prepare_mode')->whereNotNull('position_id'))
            ->when($pallet !== '', fn ($query) => $query->where('pallet_id', 'like', "%{$pallet}%"))
            ->when($item !== '', fn ($query) => $query->whereHas('details', fn ($detail) => $detail
                ->where('qty', '>', 0)->where('part_no', 'like', "%{$item}%")))
            ->when($this->sort === 'item', fn ($query) => $query
                ->withMin(['details as fifo_item_code' => fn ($detail) => $detail
                    ->where('qty', '>', 0)
                    ->when($item !== '', fn ($match) => $match->where('part_no', 'like', "%{$item}%"))], 'part_no')
                ->orderBy('fifo_item_code'))
            ->orderByRaw("COALESCE(NULLIF(prod_date, ''), DATE(created_at)) ASC")
            ->orderBy('created_at')
            ->orderBy('pallet_id')
            ->paginate(20);

        $partialPallet = $this->partialPalletId ? WmsPalletForm::find($this->partialPalletId) : null;
        $partialGroups = $partialPallet ? $this->boxGroups($partialPallet) : collect();

        return view('livewire.wms.prepare-shipment', compact('pallets', 'partialPallet', 'partialGroups'));
    }
}
