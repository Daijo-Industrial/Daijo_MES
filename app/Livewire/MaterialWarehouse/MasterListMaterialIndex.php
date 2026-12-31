<?php

namespace App\Livewire\MaterialWarehouse;

use App\Exports\MasterListMaterialExport;
use App\Imports\MasterListMaterialImport;
use App\Models\MasterListMaterial;
use App\Models\MwhPallet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MasterListMaterialIndex extends Component
{
    use WithFileUploads, WithPagination;

    public string $search = '';

    public int $perPage = 25;

    public string $stockFilter = 'all';

    public string $visibilityFilter = 'all';

    public array $selectedMaterialIds = [];

    // File Upload State
    public $file;

    public bool $showUploadModal = false;

    public ?string $currentBatchId = null;

    public array $importProgress = [];

    // Manual Form Add/Edit State
    public bool $showItemModal = false;

    public ?int $editingId = null;

    public string $item_code = '';

    public string $item_description = '';

    public string $item_group = '';

    public string $preferred_supplier = '';

    public string $purchasing_uom = '';

    protected $queryString = ['search', 'stockFilter' => ['except' => 'all'], 'visibilityFilter' => ['except' => 'all']];

    public function updatingSearch(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatingStockFilter(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatingVisibilityFilter(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public ?string $uploadError = null;

    public function openUploadModal(): void
    {
        $this->reset(['file', 'uploadError']);
        $this->showUploadModal = true;
    }

    public function startImport(): void
    {
        $this->authorizeMaterialWrite();

        $this->uploadError = null;

        $this->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:51200', // max 50MB
        ]);

        try {
            $batchId = 'batch_' . time() . '_' . uniqid();
            $path = $this->file->store('imports', 'local');
            $fullPath = storage_path('app/' . $path);

            // Auto-detect actual file format (handles HTML/CSV saved with .xls extension)
            $readerType = null;
            try {
                $detected = \PhpOffice\PhpSpreadsheet\IOFactory::identify($fullPath);
                $map = [
                    'Xlsx' => \Maatwebsite\Excel\Excel::XLSX,
                    'Xls' => \Maatwebsite\Excel\Excel::XLS,
                    'Csv' => \Maatwebsite\Excel\Excel::CSV,
                    'Html' => \Maatwebsite\Excel\Excel::HTML,
                    'Xml' => \Maatwebsite\Excel\Excel::XML,
                ];
                $readerType = $map[$detected] ?? null;
            } catch (\Throwable $t) {
                // fallback to default auto-detection
            }

            Excel::queueImport(new MasterListMaterialImport($batchId), $path, 'local', $readerType);

            // Trigger background queue worker automatically so job doesn't stay stuck at 0
            try {
                if (class_exists('\Symfony\Component\Process\Process')) {
                    $process = new \Symfony\Component\Process\Process([PHP_BINARY, base_path('artisan'), 'queue:work', '--stop-when-empty', '--tries=1']);
                    $process->start();
                }
            } catch (\Throwable $t) {
                // Ignore if process creation is restricted
            }

            $this->currentBatchId = $batchId;
            $this->showUploadModal = false;
            $this->reset(['file', 'uploadError']);

            session()->flash('success', 'File Excel berhasil di-upload dan sedang diproses di background queue.');
        } catch (\Exception $e) {
            $this->uploadError = 'Gagal memproses file import: ' . $e->getMessage();
            session()->flash('error', 'Gagal memproses file import: ' . $e->getMessage());
        }
    }

    public function pollImportProgress(): void
    {
        if ($this->currentBatchId) {
            $cacheKey = 'mwh_import_progress_' . $this->currentBatchId;
            $data = Cache::get($cacheKey);
            if ($data) {
                $this->importProgress = $data;
                if (in_array($data['status'] ?? '', ['completed', 'failed'])) {
                    // Refresh data table after completion
                    $this->resetPage();
                }
            }
        }
    }

    public function clearImportBanner(): void
    {
        $this->currentBatchId = null;
        $this->importProgress = [];
    }

    public function openCreateModal(): void
    {
        $this->reset(['editingId', 'item_code', 'item_description', 'item_group', 'preferred_supplier', 'purchasing_uom']);
        $this->showItemModal = true;
    }

    public function editItem(int $id): void
    {
        $item = MasterListMaterial::findOrFail($id);
        $this->editingId = $item->id;
        $this->item_code = $item->item_code;
        $this->item_description = $item->item_description ?? '';
        $this->item_group = $item->item_group ?? '';
        $this->preferred_supplier = $item->preferred_supplier ?? '';
        $this->purchasing_uom = $item->purchasing_uom ?? '';

        $this->showItemModal = true;
    }

    public function saveItem(): void
    {
        $this->authorizeMaterialWrite();

        $this->validate([
            'item_code' => 'required|string|max:100|unique:master_list_materials,item_code,' . ($this->editingId ?? 'NULL') . ',id,deleted_at,NULL',
            'item_description' => 'nullable|string',
            'item_group' => 'nullable|string|max:20',
            'preferred_supplier' => 'nullable|string|max:100',
            'purchasing_uom' => 'nullable|string|max:50',
        ]);

        MasterListMaterial::updateOrCreate(
            ['id' => $this->editingId],
            [
                'item_code' => strtoupper(trim($this->item_code)),
                'item_description' => trim($this->item_description) ?: null,
                'item_group' => $this->item_group !== '' ? trim($this->item_group) : null,
                'preferred_supplier' => trim($this->preferred_supplier) ?: null,
                'purchasing_uom' => trim($this->purchasing_uom) ?: null,
            ]
        );

        session()->flash('success', 'Data Master Material berhasil disimpan.');
        $this->showItemModal = false;
        $this->reset(['editingId', 'item_code', 'item_description', 'item_group', 'preferred_supplier', 'purchasing_uom']);
    }

    public function deleteItem(int $id): void
    {
        $this->authorizeMaterialWrite();

        $item = MasterListMaterial::find($id);
        if ($item) {
            $item->delete();
            session()->flash('success', 'Material ' . $item->item_code . ' berhasil dihapus.');
        }
    }

    private function authorizeMaterialWrite(): void
    {
        $user = auth()->user();
        abort_if($user && ($user->blocksSidebarRoute('mwh.master-list.index')
            || $user->sidebarFeatureIsReadOnly('mwh.master-list.index')), 403, 'Master List Material hanya untuk melihat data.');
    }

    private function materialsWithStock(): Builder
    {
        $stockByMaterial = MwhPallet::query()
            ->selectRaw('item_code AS stock_item_code, SUM(current_qty) AS stock_qty')
            ->where('current_qty', '>', 0)
            ->groupBy('item_code');

        return MasterListMaterial::query()
            ->leftJoinSub($stockByMaterial, 'stock', 'stock.stock_item_code', '=', 'master_list_materials.item_code')
            ->select('master_list_materials.*')
            ->selectRaw('COALESCE(stock.stock_qty, 0) AS current_stock')
            ->when(trim($this->search) !== '', function (Builder $query) {
                $term = '%'.trim($this->search).'%';
                $query->where(fn (Builder $match) => $match
                    ->where('item_code', 'like', $term)
                    ->orWhere('item_description', 'like', $term)
                    ->orWhere('item_group', 'like', $term)
                    ->orWhere('preferred_supplier', 'like', $term)
                    ->orWhere('purchasing_uom', 'like', $term));
            })
            ->when($this->stockFilter === 'in_stock', fn (Builder $query) => $query->where('stock.stock_qty', '>', 0))
            ->when($this->stockFilter === 'out_of_stock', fn (Builder $query) => $query->whereNull('stock.stock_qty'))
            ->when($this->visibilityFilter === 'visible', fn (Builder $query) => $query->selectable())
            ->when($this->visibilityFilter === 'hidden', fn (Builder $query) => $query->where('master_list_materials.is_hidden', true))
            ->orderBy('master_list_materials.item_code');
    }

    public function exportExcel(): BinaryFileResponse
    {
        ini_set('memory_limit', '512M');

        return Excel::download(
            new MasterListMaterialExport($this->materialsWithStock()),
            'Master_List_Material_'.now()->format('Ymd').'.xlsx',
        );
    }

    public function selectCurrentPage(): void
    {
        $ids = $this->materialsWithStock()->forPage($this->getPage(), $this->perPage)->get()
            ->map(fn (MasterListMaterial $material) => (string) $material->id)
            ->all();

        $this->selectedMaterialIds = array_values(array_unique([...$this->selectedMaterialIds, ...$ids]));
    }

    public function clearSelection(): void
    {
        $this->selectedMaterialIds = [];
    }

    public function setSelectedVisibility(bool $hidden): void
    {
        $this->authorizeMaterialWrite();

        $this->validate([
            'selectedMaterialIds' => 'required|array|min:1',
            'selectedMaterialIds.*' => 'required|integer|min:1|distinct',
        ]);

        $updated = MasterListMaterial::whereKey($this->selectedMaterialIds)
            ->where('is_hidden', ! $hidden)
            ->update(['is_hidden' => $hidden]);

        $this->clearSelection();
        $this->resetPage();
        $status = $hidden ? 'disembunyikan' : 'ditampilkan kembali';
        session()->flash('success', "{$updated} material {$status}.");
    }

    public function render()
    {
        return view('livewire.material-warehouse.master-list-material-index', [
            'materials' => $this->materialsWithStock()->paginate($this->perPage),
            'totalCount' => MasterListMaterial::count(),
        ]);
    }
}
