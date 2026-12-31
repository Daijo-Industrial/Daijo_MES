<?php

namespace App\Livewire\Wms;

use App\Livewire\Concerns\ChecksSidebarWrites;
use App\Jobs\SyncPalletToSapJob;
use App\Models\ScannedData;
use App\Models\WmsPalletForm;
use App\Models\WmsPalletFormDetail;
use App\Services\WmsSapSyncService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithPagination;

class SapSyncMonitor extends Component
{
    use ChecksSidebarWrites;

    use WithPagination;

    public $search = '';

    public $statusFilter = '';

    // Modal & Test properties
    public $showDetails = false;

    public $selectedPalletId = null;

    public $palletDetails = [];

    public array $shippedBoxMeta = [];

    public array $palletShippedSummary = [];

    public bool $showSplitInfoModal = false;

    public ?WmsPalletForm $selectedSplitPallet = null;

    public bool $showMergeInfoModal = false;

    public ?WmsPalletForm $selectedMergePallet = null;

    public array $selectedMergeRecords = [];

    public $connectionTestResult = null;

    protected $queryString = ['search', 'statusFilter'];

    public function testEndpoint(WmsSapSyncService $sapService)
    {
        $this->authorizeSidebarWrite('wms.sap-sync-monitor-delivery');

        $res = $sapService->testConnection();
        $this->connectionTestResult = $res;
        if ($res['status']) {
            session()->flash('message', $res['message']);
        } else {
            session()->flash('error', $res['message']);
        }
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedStatusFilter()
    {
        $this->resetPage();
    }

    /**
     * Show modal with pallet item details (including shipped/soft-deleted history)
     */
    public function viewDetails($palletId)
    {
        $this->selectedPalletId = $palletId;
        $this->loadPalletDetails($palletId);
        $this->showDetails = true;
    }

    public function closeDetails()
    {
        $this->showDetails = false;
        $this->selectedPalletId = null;
        $this->palletDetails = [];
        $this->shippedBoxMeta = [];
        $this->palletShippedSummary = [];
    }

    protected function loadPalletDetails(string $palletId): void
    {
        $details = WmsPalletFormDetail::withTrashed()
            ->where('pallet_form_id', $palletId)
            ->orderBy('id', 'asc')
            ->get();

        $this->palletDetails = $details;
        $this->shippedBoxMeta = [];
        $this->palletShippedSummary = [];

        $shippedDetails = $details->filter(fn ($d) => $d->trashed());
        if ($shippedDetails->isEmpty()) {
            return;
        }

        $scansByLabel = collect();
        if (Schema::hasTable('scanned_data')) {
            $labels = $shippedDetails->pluck('label')->filter()->unique()->values()->all();
            $partNos = $details->pluck('part_no')->filter()->unique()->values()->all();
            $spkNos = $shippedDetails->pluck('spk_no')->filter()->unique()->values()->all();

            if (! empty($labels)) {
                $scansByLabel = ScannedData::whereIn('label', $labels)
                    ->when(! empty($partNos), fn ($q) => $q->whereIn('item_code', $partNos))
                    ->when(! empty($spkNos), fn ($q) => $q->whereIn('spk_code', $spkNos))
                    ->orderBy('created_at', 'desc')
                    ->get()
                    ->groupBy('label');
            }
        }

        $doNumbers = [];
        foreach ($shippedDetails as $box) {
            $matchedScan = $box->label ? ($scansByLabel->get($box->label)?->first()) : null;
            $docNum = $matchedScan?->doc_num ?: null;
            $shippedAtRaw = $matchedScan?->created_at ?? $box->deleted_at;
            $shippedAtFormatted = $shippedAtRaw
                ? Carbon::parse($shippedAtRaw)->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB'
                : '-';

            if ($docNum) {
                $doNumbers[$docNum] = true;
            }

            $this->shippedBoxMeta[$box->id] = [
                'doc_num' => $docNum,
                'shipped_at' => $shippedAtFormatted,
            ];
        }

        $this->palletShippedSummary = [
            'shipped_boxes' => $shippedDetails->count(),
            'shipped_qty' => (float) $shippedDetails->sum('qty'),
            'doc_nums' => array_keys($doNumbers),
        ];
    }

    /**
     * Show modal with split history details
     */
    public function showSplitModal($palletId)
    {
        $this->selectedSplitPallet = WmsPalletForm::where('pallet_id', $palletId)->first();
        $this->showSplitInfoModal = true;
    }

    public function closeSplitModal()
    {
        $this->showSplitInfoModal = false;
        $this->selectedSplitPallet = null;
    }

    /**
     * Show modal with merge / consolidation details
     */
    public function showMergeModal($palletId)
    {
        $this->selectedMergePallet = WmsPalletForm::where('pallet_id', $palletId)->first();
        if ($this->selectedMergePallet) {
            $this->selectedMergeRecords = $this->selectedMergePallet->getMergedFromList();
            $this->showMergeInfoModal = true;
        }
    }

    public function closeMergeModal()
    {
        $this->showMergeInfoModal = false;
        $this->selectedMergePallet = null;
        $this->selectedMergeRecords = [];
    }

    /**
     * Retry syncing a pallet
     */
    public function retrySync($palletId, ?WmsSapSyncService $sapService = null)
    {
        $this->authorizeSidebarWrite('wms.sap-sync-monitor-delivery');

        $sapService = $sapService ?? app(WmsSapSyncService::class);

        // Reset status to pending (0)
        WmsPalletForm::where('pallet_id', $palletId)->update([
            'sap_sync_status' => 0,
            'updated_at' => now(),
        ]);

        // Reset details not already synced or ignored
        WmsPalletFormDetail::where('pallet_form_id', $palletId)
            ->whereNotIn('sap_sync_status', [1, 4])
            ->update([
                'sap_sync_status' => 0,
                'sap_error_msg' => null,
            ]);

        // Execute sync immediately so API call & API log are generated live
        $res = $sapService->syncPalletInventoryTransfer($palletId);

        $msg = $res['status'] ? "Pallet {$palletId} berhasil disinkronkan ke SAP." : "Pallet {$palletId} dicoba ulang (Status: " . ($res['message'] ?? 'Proses selesai') . ').';
        session()->flash($res['status'] ? 'message' : 'error', $msg);
    }

    /**
     * Retry syncing a specific SPK in a pallet
     */
    public function retrySpk($palletId, $spkNo, ?WmsSapSyncService $sapService = null)
    {
        $this->authorizeSidebarWrite('wms.sap-sync-monitor-delivery');

        $sapService = $sapService ?? app(WmsSapSyncService::class);

        WmsPalletForm::where('pallet_id', $palletId)->update([
            'sap_sync_status' => 0,
            'updated_at' => now(),
        ]);

        WmsPalletFormDetail::where('pallet_form_id', $palletId)
            ->where('spk_no', $spkNo)
            ->whereNotIn('sap_sync_status', [1, 4])
            ->update([
                'sap_sync_status' => 0,
                'sap_error_msg' => null,
            ]);

        // Execute sync immediately so API call & API log are generated live
        $res = $sapService->syncPalletInventoryTransfer($palletId);

        $this->loadPalletDetails($palletId);

        $msg = $res['status'] ? "SPK {$spkNo} di Pallet {$palletId} berhasil disinkronkan ke SAP." : "SPK {$spkNo} dicoba ulang (Status: " . ($res['message'] ?? 'Proses selesai') . ').';
        session()->flash($res['status'] ? 'message' : 'error', $msg);
    }

    /**
     * Mark a pallet as already synced / success manually (e.g. verified directly in SAP)
     */
    public function markAsSynced($palletId)
    {
        $this->authorizeSidebarWrite('wms.sap-sync-monitor-delivery');

        WmsPalletForm::where('pallet_id', $palletId)->update([
            'sap_sync_status' => 1, // 1 = SUCCESS
            'sap_error_msg' => null,
            'sap_sync_at' => now(),
            'updated_at' => now(),
        ]);

        WmsPalletFormDetail::where('pallet_form_id', $palletId)->update([
            'sap_sync_status' => 1,
            'sap_error_msg' => 'Diverifikasi manual: Data sudah ada di SAP',
            'sap_sync_at' => now(),
        ]);

        if ($this->selectedPalletId === $palletId) {
            $this->loadPalletDetails($palletId);
        }

        session()->flash('message', "Pallet {$palletId} berhasil ditandai SUKSES (Sudah Masuk di SAP).");
    }

    /**
     * Mark a specific detail as synced manually
     */
    public function markDetailAsSynced($detailId)
    {
        $this->authorizeSidebarWrite('wms.sap-sync-monitor-delivery');

        $detail = WmsPalletFormDetail::withTrashed()->find($detailId);
        if (! $detail) {
            return;
        }

        $detail->update([
            'sap_sync_status' => 1,
            'sap_error_msg' => 'Diverifikasi manual: Data sudah ada di SAP',
            'sap_sync_at' => now(),
        ]);

        $palletId = $detail->pallet_form_id;

        // Ground truth check: jika semua detail palet sudah sukses / ignored, update header jadi 1
        $hasPendingOrError = WmsPalletFormDetail::where('pallet_form_id', $palletId)
            ->whereNotIn('sap_sync_status', [1, 4])
            ->exists();

        if (! $hasPendingOrError) {
            WmsPalletForm::where('pallet_id', $palletId)->update([
                'sap_sync_status' => 1,
                'sap_error_msg' => null,
                'sap_sync_at' => now(),
            ]);
        }

        if ($this->selectedPalletId) {
            $this->loadPalletDetails($this->selectedPalletId);
        }

        session()->flash('message', "Item #{$detail->label} berhasil ditandai SUKSES.");
    }

    /**
     * Mark a pallet as ignored
     */
    public function ignorePallet($palletId)
    {
        $this->authorizeSidebarWrite('wms.sap-sync-monitor-delivery');

        WmsPalletForm::where('pallet_id', $palletId)->update([
            'sap_sync_status' => 4, // 4 = IGNORED
            'sap_error_msg' => 'Manually ignored by user',
        ]);

        WmsPalletFormDetail::where('pallet_form_id', $palletId)
            ->where('sap_sync_status', '!=', 1)
            ->update([
                'sap_sync_status' => 4,
                'sap_error_msg' => 'Manually ignored by user',
            ]);

        session()->flash('message', "Pallet {$palletId} marked as ignored.");
    }

    /**
     * Mark a specific detail as ignored
     */
    public function ignoreDetail($detailId)
    {
        $this->authorizeSidebarWrite('wms.sap-sync-monitor-delivery');

        WmsPalletFormDetail::where('id', $detailId)->update([
            'sap_sync_status' => 4,
            'sap_error_msg' => 'Manually ignored by user',
        ]);

        if ($this->selectedPalletId) {
            $this->loadPalletDetails($this->selectedPalletId);
        }

        session()->flash('message', 'Item marked as ignored.');
    }

    /**
     * Retry all failed pallets
     */
    public function retryAllFailed()
    {
        $this->authorizeSidebarWrite('wms.sap-sync-monitor-delivery');

        $failedPalletIds = WmsPalletForm::where('sap_sync_status', 2)->pluck('pallet_id');

        if ($failedPalletIds->isEmpty()) {
            return;
        }

        WmsPalletForm::whereIn('pallet_id', $failedPalletIds)->update(['sap_sync_status' => 0]);
        WmsPalletFormDetail::whereIn('pallet_form_id', $failedPalletIds)
            ->whereNotIn('sap_sync_status', [1, 4])
            ->update([
                'sap_sync_status' => 0,
                'sap_error_msg' => null,
            ]);

        foreach ($failedPalletIds as $id) {
            SyncPalletToSapJob::dispatch($id);
        }

        session()->flash('message', count($failedPalletIds) . ' failed pallets re-queued.');
    }

    public function render()
    {
        // Ground truth self-healing: Ensure any header status matches the status of its detail items
        $unresolvedPallets = WmsPalletForm::whereIn('sap_sync_status', [0, 2, 3])->has('details')->get();
        foreach ($unresolvedPallets as $p) {
            $allSynced = ! $p->details()->whereNotIn('sap_sync_status', [1, 4])->exists();
            if ($allSynced) {
                $p->update([
                    'sap_sync_status' => 1,
                    'sap_error_msg' => null,
                    'sap_sync_at' => $p->details()->max('sap_sync_at') ?? now(),
                ]);
            }
        }

        $query = WmsPalletForm::query()->withCount(['allDetails', 'details']);

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('pallet_id', 'like', '%' . $this->search . '%')
                    ->orWhere('part_no', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->statusFilter !== '') {
            $query->where('sap_sync_status', $this->statusFilter);
        }

        $pallets = $query->orderBy('created_at', 'desc')->paginate(10);

        $baseQuery = WmsPalletForm::query();

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'success' => (clone $baseQuery)->where('sap_sync_status', 1)->count(),
            'failed' => (clone $baseQuery)->where('sap_sync_status', 2)->count(),
            'pending' => (clone $baseQuery)->where('sap_sync_status', 0)->count(),
            'processing' => (clone $baseQuery)->where('sap_sync_status', 3)->count(),
        ];

        return view('livewire.wms.sap-sync-monitor', [
            'pallets' => $pallets,
            'stats' => $stats,
        ]);
    }
}
