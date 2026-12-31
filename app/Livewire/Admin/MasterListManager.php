<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\ChecksSidebarWrites;
use App\Models\DailyItemCode;
use App\Models\MasterBusinessPartner;
use App\Models\MasterCustomerDelivery;
use App\Models\MasterItemImportBatch;
use App\Models\MasterItemLog;
use App\Models\MasterListItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use PhpOffice\PhpSpreadsheet\IOFactory;

class MasterListManager extends Component
{
    use ChecksSidebarWrites;

    use WithFileUploads, WithPagination;

    public const MANUAL_ITEM_FIELDS = [
        'item_code' => ['Item Code', 'required|string|max:255', 'text'],
        'item_name' => ['Nama Item', 'required|string|max:255', 'text'],
        'customer_code' => ['Customer Code', 'nullable|string|max:255', 'text'],
        'project_code' => ['Project Code', 'nullable|string|max:255', 'text'],
        'tipe_mesin' => ['Tipe Mesin', 'nullable|string|max:255', 'text'],
        'standart_packaging_list' => ['Standar Packaging (pcs)', 'nullable|integer|min:0|max:2147483647', '1'],
        'setup_time_minute' => ['Setup Time (menit)', 'nullable|integer|min:0|max:2147483647', '1'],
        'pair' => ['Pair', 'nullable|integer|min:0|max:2147483647', '1'],
        'cavity' => ['Cavity', 'nullable|integer|min:0|max:2147483647', '1'],
        'cycle_time' => ['Cycle Time (detik)', 'nullable|integer|min:0|max:2147483647', '1'],
        'family' => ['Family', 'nullable|string|max:255', 'text'],
        'part_weight' => ['Berat Part (kg)', 'nullable|numeric|min:0|max:9999999.999|decimal:0,3', '0.001'],
        'description_in_foreign_lang' => ['Deskripsi Bahasa Asing', 'nullable|string|max:255', 'text'],
        'color' => ['Warna', 'nullable|string|max:255', 'text'],
        'half_code_1' => ['Half Code 1', 'nullable|string|max:255', 'text'],
        'half_code_2' => ['Half Code 2', 'nullable|string|max:255', 'text'],
        'position' => ['Posisi', 'nullable|string|max:255', 'text'],
    ];

    public bool $showManualItemForm = false;

    public array $manualItem = [];

    public $search = '';

    public $hardSync = false;

    public string $filterConnection = 'ALL'; // 'ALL', 'CONNECTED', 'UNASSIGNED'

    public string $filterScope = 'ALL'; // 'ALL', 'DIC_ACTIVE'

    public string $dicDate = '';

    // Excel Import status
    public $tempFilePath = '';

    public string $originalFileName = '';

    public string $uploadBatchCode = '';

    public array $batchMetrics = [
        'created' => 0,
        'updated' => 0,
        'critical' => 0,
        'impact' => [],
    ];

    public $totalRows = 0;

    public $previewRows = [];

    public $importedRowsCount = 0;

    public $importing = false;

    // Inline edit state
    public $editingItemId = null;

    public $editingField = null;

    public $editingValue = '';

    // File Upload binding
    public $file;

    protected $paginationTheme = 'tailwind';

    protected $queryString = [
        'search' => ['except' => ''],
        'filterConnection' => ['except' => 'ALL'],
        'filterScope' => ['except' => 'ALL'],
        'dicDate' => ['except' => ''],
    ];

    public function mount(): void
    {
        if (empty($this->dicDate)) {
            $this->dicDate = Carbon::today()->toDateString();
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage('itemsPage');
    }

    public function setConnectionFilter(string $filter): void
    {
        $this->filterConnection = $filter;
        $this->resetPage('itemsPage');
    }

    public function setScopeFilter(string $scope): void
    {
        $this->filterScope = $scope;
        $this->resetPage('itemsPage');
    }

    public function setDicToday(): void
    {
        $this->dicDate = Carbon::today()->toDateString();
        $this->resetPage('itemsPage');
    }

    public function updatingDicDate(): void
    {
        $this->resetPage('itemsPage');
    }

    public function showOnlyUnassignedDic(): void
    {
        $this->filterScope = 'DIC_ACTIVE';
        $this->filterConnection = 'UNASSIGNED';
        $this->resetPage('itemsPage');
    }

    public function openManualItemForm(): void
    {
        abort_unless($this->canCreateManualItem(), 403);

        $this->showManualItemForm = true;
    }

    public function closeManualItemForm(): void
    {
        foreach (array_keys(self::MANUAL_ITEM_FIELDS) as $field) {
            $this->resetValidation("manualItem.{$field}");
        }

        $this->reset('showManualItemForm', 'manualItem');
    }

    public function createManualItem(): void
    {
        $this->authorizeSidebarWrite('admin.master-list-manager');

        abort_unless($this->canCreateManualItem(), 403);

        $rules = [];
        $labels = [];
        foreach (self::MANUAL_ITEM_FIELDS as $field => [$label, $rule]) {
            $key = "manualItem.{$field}";
            $rules[$key] = $rule;
            $labels[$key] = $label;
            if (is_string($this->manualItem[$field] ?? null)) {
                $value = trim($this->manualItem[$field]);
                $this->manualItem[$field] = $value === '' ? null : $value;
            }
        }
        $data = $this->validate($rules, [], $labels)['manualItem'];
        $data['customer_code'] = in_array($data['customer_code'] ?? null, [null, '-', 'null'], true)
            ? '0'
            : $data['customer_code'];
        $data['cavity'] ??= 0;

        $item = DB::transaction(function () use ($data) {
            if (MasterListItem::where('item_code', $data['item_code'])->lockForUpdate()->first(['id'])) {
                throw ValidationException::withMessages(['manualItem.item_code' => 'Item Code ini sudah terdaftar.']);
            }

            $item = MasterListItem::create($data);

            MasterItemLog::create([
                'user_id' => auth()->id(),
                'item_code' => $item->item_code,
                'action' => 'create',
                'new_values' => $item->only(array_keys(self::MANUAL_ITEM_FIELDS)),
            ]);

            return $item;
        }, 3);

        $this->closeManualItemForm();
        $this->search = $item->item_code;
        $this->filterScope = 'ALL';
        $this->filterConnection = 'ALL';
        $this->resetPage('itemsPage');

        session()->flash('message', "Item {$item->item_code} berhasil ditambahkan.");
    }

    private function canCreateManualItem(): bool
    {
        $user = auth()->user();

        return $user?->isSuperuser() || $user?->can('view-admin-links');
    }

    public function startEdit($itemId, $field)
    {
        $item = MasterListItem::findOrFail($itemId);
        $this->editingItemId = $itemId;
        $this->editingField = $field;
        $this->editingValue = $item->$field;
    }

    public function cancelEdit()
    {
        $this->editingItemId = null;
        $this->editingField = null;
        $this->editingValue = '';
    }

    public function saveEdit()
    {
        $this->authorizeSidebarWrite('admin.master-list-manager');

        $item = MasterListItem::findOrFail($this->editingItemId);
        $field = $this->editingField;
        if ($field === 'item_name') {
            $user = auth()->user();
            abort_unless($user?->isSuperuser() || $user?->can('view-admin-links'), 403);
        }

        $rules = [
            'item_name' => 'required|string|max:255',
            'tipe_mesin' => 'nullable|string',
            'standart_packaging_list' => 'nullable|integer|min:0',
            'setup_time_minute' => 'nullable|integer|min:0',
            'pair' => 'nullable|integer|min:0',
            'cavity' => 'nullable|integer|min:0',
            'cycle_time' => 'nullable|integer|min:0',
            'customer_code' => 'nullable|string|max:255',
            'project_code' => 'nullable|string|max:255',
            'family' => 'nullable|string|max:255',
            'part_weight' => 'nullable|numeric|min:0',
            'description_in_foreign_lang' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:255',
            'half_code_1' => 'nullable|string|max:255',
            'half_code_2' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
        ];

        $validated = $this->validate([
            'editingValue' => $rules[$field] ?? 'nullable',
        ]);

        $oldValue = $item->$field;
        $newValue = $this->editingValue;

        if ($field === 'customer_code') {
            $newValue = trim((string) $newValue);
            if ($newValue === '' || $newValue === '-' || $newValue === 'null') {
                $newValue = '0';
            }
        }

        if ($oldValue != $newValue) {
            $item->$field = $newValue;
            $item->save();

            // Log the change
            MasterItemLog::create([
                'user_id' => auth()->id(),
                'item_code' => $item->item_code,
                'action' => 'inline_edit',
                'old_values' => [$field => $oldValue],
                'new_values' => [$field => $newValue],
            ]);

            session()->flash('message', "Item {$item->item_code} updated successfully.");
        }

        $this->cancelEdit();
    }

    private function parseNumeric($val, $default = 0)
    {
        if ($val === null || $val === '') {
            return $default;
        }
        if (is_numeric($val)) {
            return (int) round((float) $val);
        }
        $str = trim((string) $val);
        if ($str === '' || $str === '-') {
            return $default;
        }
        // Handle thousands separators formatted like 6.000.000 or 1,600,000
        if (substr_count($str, '.') > 1) {
            $str = str_replace('.', '', $str);
            if (strlen($str) > 3 && substr($str, -3) === '000') {
                $str = substr($str, 0, -3);
            }
        } elseif (substr_count($str, ',') > 1) {
            $str = str_replace(',', '', $str);
            if (strlen($str) > 3 && substr($str, -3) === '000') {
                $str = substr($str, 0, -3);
            }
        } else {
            $clean = str_replace(',', '', $str);
            if (is_numeric($clean)) {
                return (int) round((float) $clean);
            }
        }

        return is_numeric($str) ? (int) round((float) $str) : $default;
    }

    private function parseDecimal($val, $default = 0.0)
    {
        if ($val === null || $val === '') {
            return $default;
        }
        if (is_numeric($val)) {
            return (float) $val;
        }
        $str = trim((string) $val);
        if ($str === '' || $str === '-') {
            return $default;
        }
        // Handle comma vs dot
        if (str_contains($str, ',') && ! str_contains($str, '.')) {
            $str = str_replace(',', '.', $str);
        } elseif (str_contains($str, ',') && str_contains($str, '.')) {
            $str = str_replace(',', '', $str);
        }

        return is_numeric($str) ? (float) $str : $default;
    }

    private function parseString($val, $default = '0')
    {
        if ($val === null) {
            return $default;
        }
        $str = trim((string) $val);

        return $str === '' ? $default : $str;
    }

    public function updatedFile()
    {
        $this->validate([
            'file' => 'required|file|mimes:xls,xlsx,csv,txt|max:20480', // 20MB limit
        ]);

        try {
            $this->originalFileName = $this->file ? $this->file->getClientOriginalName() : 'master_list_item.xls';
            $realPath = $this->file->getRealPath();

            // Load spreadsheet using PhpSpreadsheet
            $spreadsheet = IOFactory::load($realPath);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();

            $headerRow = null;
            // Skip header row if present
            if (! empty($rows) && (
                strpos(strtolower($rows[0][1] ?? ''), 'item') !== false ||
                strpos(strtolower($rows[0][0] ?? ''), '#') !== false
            )) {
                $headerRow = array_shift($rows);
            }

            // Default column index mapping based on standard SAP Excel layout:
            // A(0): # | B(1): Item No. | C(2): Item Description | D(3): Tipe Mesin | E(4): Packaging
            // F(5): Setup Time | G(6): Pair | H(7): KVT (Cavity) | I(8): Customer | J(9): Standard Time
            // K(10): Family | L(11): Gross | M(12): Description in Foreign Lang | N(13): Color
            // O(14): Half Code 1 | P(15): Half Code 2 | Q(16): Position
            $colMap = [
                'item_code' => 1,
                'item_name' => 2,
                'tipe_mesin' => 3,
                'standart_packaging_list' => 4,
                'setup_time_minute' => 5,
                'pair' => 6,
                'cavity' => 7,
                'customer_code' => 8,
                'cycle_time' => 9,
                'family' => 10,
                'part_weight' => 11,
                'description_in_foreign_lang' => 12,
                'color' => 13,
                'half_code_1' => 14,
                'half_code_2' => 15,
                'position' => 16,
            ];

            if ($headerRow) {
                $halfCodeIndices = [];
                $hasExplicitGrossOrWeight = false;

                foreach ($headerRow as $idx => $headerVal) {
                    $norm = strtolower(trim((string) $headerVal));
                    if ($norm === '') {
                        continue;
                    }

                    if (str_contains($norm, 'item no') || $norm === 'item_code' || $norm === 'item code') {
                        $colMap['item_code'] = $idx;
                    } elseif (str_contains($norm, 'item desc') || str_contains($norm, 'item name') || $norm === 'nama barang') {
                        $colMap['item_name'] = $idx;
                    } elseif (str_contains($norm, 'tipe mes') || str_contains($norm, 'mesin')) {
                        $colMap['tipe_mesin'] = $idx;
                    } elseif (str_contains($norm, 'pack')) {
                        $colMap['standart_packaging_list'] = $idx;
                    } elseif (str_contains($norm, 'setup')) {
                        $colMap['setup_time_minute'] = $idx;
                    } elseif ($norm === 'pair' || str_contains($norm, 'pair')) {
                        $colMap['pair'] = $idx;
                    } elseif (str_contains($norm, 'kvt') || str_contains($norm, 'cavity')) {
                        $colMap['cavity'] = $idx;
                    } elseif (str_contains($norm, 'customer') || str_contains($norm, 'cust')) {
                        $colMap['customer_code'] = $idx;
                    } elseif (str_contains($norm, 'standard') || str_contains($norm, 'cycle')) {
                        $colMap['cycle_time'] = $idx;
                    } elseif (str_contains($norm, 'family')) {
                        $colMap['family'] = $idx;
                    } elseif (str_contains($norm, 'gross') || str_contains($norm, 'weight') || str_contains($norm, 'berat')) {
                        $colMap['part_weight'] = $idx;
                        $hasExplicitGrossOrWeight = true;
                    } elseif (str_contains($norm, 'foreign') || (str_contains($norm, 'descripti') && ! str_contains($norm, 'item'))) {
                        $colMap['description_in_foreign_lang'] = $idx;
                    } elseif (str_contains($norm, 'color') || str_contains($norm, 'warna')) {
                        $colMap['color'] = $idx;
                    } elseif (str_contains($norm, 'half code') || str_contains($norm, 'half_code')) {
                        $halfCodeIndices[] = $idx;
                    } elseif (str_contains($norm, 'position') || str_contains($norm, 'posisi')) {
                        $colMap['position'] = $idx;
                    }
                }

                if (isset($halfCodeIndices[0])) {
                    $colMap['half_code_1'] = $halfCodeIndices[0];
                }
                if (isset($halfCodeIndices[1])) {
                    $colMap['half_code_2'] = $halfCodeIndices[1];
                }

                // If no gross/weight column found in header AND header has fewer than 17 columns,
                // fall back to legacy 16-column layout (index 11=foreign, 12=color, 13=hc1, 14=hc2, 15=position)
                if (! $hasExplicitGrossOrWeight && count($headerRow) <= 16) {
                    $colMap['part_weight'] = null;
                    if (! isset($colMap['description_in_foreign_lang']) || $colMap['description_in_foreign_lang'] === 12) {
                        $colMap['description_in_foreign_lang'] = 11;
                    }
                    if (! isset($colMap['color']) || $colMap['color'] === 13) {
                        $colMap['color'] = 12;
                    }
                    if (! isset($halfCodeIndices[0])) {
                        $colMap['half_code_1'] = 13;
                    }
                    if (! isset($halfCodeIndices[1])) {
                        $colMap['half_code_2'] = 14;
                    }
                    if (! isset($colMap['position']) || $colMap['position'] === 16) {
                        $colMap['position'] = 15;
                    }
                }
            }

            $mappedRows = [];
            foreach ($rows as $row) {
                // Ensure item_code is present
                $itemCodeCol = $colMap['item_code'] ?? 1;
                $itemCode = isset($row[$itemCodeCol]) ? trim((string) $row[$itemCodeCol]) : '';
                if (empty($itemCode)) {
                    continue;
                }

                // Cycle time calculation: Standard Time * 60, rounded down
                $cycleTimeCol = $colMap['cycle_time'] ?? 9;
                $cycleTimeRaw = $row[$cycleTimeCol] ?? 0;
                $cycleTime = (int) floor(floatval(str_replace(',', '.', (string) $cycleTimeRaw)) * 60);

                $partWeight = (isset($colMap['part_weight']) && $colMap['part_weight'] !== null)
                    ? $this->parseDecimal($row[$colMap['part_weight']] ?? 0, 0.0)
                    : 0.0;

                $mappedRows[] = [
                    'item_code' => $itemCode,
                    'item_name' => $this->parseString($row[$colMap['item_name'] ?? 2] ?? '', ''),
                    'tipe_mesin' => $this->parseString($row[$colMap['tipe_mesin'] ?? 3] ?? '', '0'),
                    'standart_packaging_list' => $this->parseNumeric($row[$colMap['standart_packaging_list'] ?? 4] ?? 0, 0),
                    'setup_time_minute' => $this->parseNumeric($row[$colMap['setup_time_minute'] ?? 5] ?? 0, 0),
                    'pair' => $this->parseNumeric($row[$colMap['pair'] ?? 6] ?? 0, 0),
                    'cavity' => $this->parseNumeric($row[$colMap['cavity'] ?? 7] ?? 0, 0),
                    'customer_code' => $this->parseString($row[$colMap['customer_code'] ?? 8] ?? '', '0'),
                    'cycle_time' => $cycleTime,
                    'family' => $this->parseString($row[$colMap['family'] ?? 10] ?? '', '0'),
                    'part_weight' => $partWeight,
                    'description_in_foreign_lang' => $this->parseString($row[$colMap['description_in_foreign_lang'] ?? 12] ?? '', '0'),
                    'color' => $this->parseString($row[$colMap['color'] ?? 13] ?? '', '0'),
                    'half_code_1' => $this->parseString($row[$colMap['half_code_1'] ?? 14] ?? '', '0'),
                    'half_code_2' => $this->parseString($row[$colMap['half_code_2'] ?? 15] ?? '', '0'),
                    'position' => $this->parseString($row[$colMap['position'] ?? 16] ?? '', '0'),
                ];
            }

            // Write mapped rows to a temporary JSON file to avoid keeping large arrays in session/state
            $jsonFileName = 'mapped_import_' . time() . '_' . uniqid() . '.json';
            $jsonDirectory = storage_path('app/temp');
            if (! file_exists($jsonDirectory)) {
                mkdir($jsonDirectory, 0755, true);
            }

            $jsonPath = $jsonDirectory . '/' . $jsonFileName;
            file_put_contents($jsonPath, json_encode($mappedRows));

            $this->tempFilePath = $jsonPath;
            $this->totalRows = count($mappedRows);
            $this->previewRows = array_slice($mappedRows, 0, 5);
            $this->importedRowsCount = 0;

        } catch (\Throwable $e) {
            Log::error('Upload error', ['error' => $e->getMessage()]);
            session()->flash('error', 'Error reading Excel/CSV file: ' . $e->getMessage());
        }
    }

    public function startImport()
    {
        $this->authorizeSidebarWrite('admin.master-list-manager');

        $this->importedRowsCount = 0;
        $this->uploadBatchCode = 'BATCH-' . now()->format('Ymd-His');
        $this->batchMetrics = [
            'created' => 0,
            'updated' => 0,
            'critical' => 0,
            'impact' => [],
        ];
        $this->importing = true;
    }

    public function importChunk()
    {
        $this->authorizeSidebarWrite('admin.master-list-manager');

        if (! $this->tempFilePath || ! file_exists($this->tempFilePath)) {
            $this->importing = false;

            return;
        }

        $allRows = json_decode(file_get_contents($this->tempFilePath), true);
        if (! $allRows) {
            $this->importing = false;

            return;
        }

        $offset = $this->importedRowsCount;
        $chunkSize = 500;
        $chunk = array_slice($allRows, $offset, $chunkSize);
        $processed = 0;

        $fieldsToTrack = [
            'item_name', 'tipe_mesin', 'standart_packaging_list', 'setup_time_minute',
            'pair', 'cavity', 'customer_code', 'cycle_time',
            'family', 'part_weight', 'description_in_foreign_lang', 'color', 'half_code_1', 'half_code_2', 'position',
        ];

        DB::transaction(function () use ($chunk, &$processed, $fieldsToTrack) {
            foreach ($chunk as $data) {
                if (empty($data['item_code'])) {
                    $processed++;
                    continue;
                }

                $item = MasterListItem::where('item_code', $data['item_code'])->first();

                if ($item) {
                    // Update item (Upsert)
                    $oldValues = $item->only($fieldsToTrack);

                    // SAP Owned fields are always updated
                    $item->item_name = $data['item_name'] ?? $item->item_name;
                    $item->customer_code = $data['customer_code'] ?? $item->customer_code;
                    $item->family = $data['family'] ?? $item->family;
                    if (isset($data['part_weight']) && $data['part_weight'] !== '') {
                        $item->part_weight = (float) $data['part_weight'];
                    }
                    $item->description_in_foreign_lang = $data['description_in_foreign_lang'] ?? $item->description_in_foreign_lang;
                    $item->color = $data['color'] ?? $item->color;
                    $item->half_code_1 = $data['half_code_1'] ?? $item->half_code_1;
                    $item->half_code_2 = $data['half_code_2'] ?? $item->half_code_2;
                    $item->position = $data['position'] ?? $item->position;

                    // MES Owned fields are only updated if hardSync is enabled
                    if ($this->hardSync) {
                        $item->tipe_mesin = isset($data['tipe_mesin']) ? $data['tipe_mesin'] : $item->tipe_mesin;
                        $item->standart_packaging_list = isset($data['standart_packaging_list']) ? (int) $data['standart_packaging_list'] : $item->standart_packaging_list;
                        $item->setup_time_minute = isset($data['setup_time_minute']) ? (int) $data['setup_time_minute'] : $item->setup_time_minute;
                        $item->pair = isset($data['pair']) ? (int) $data['pair'] : $item->pair;
                        $item->cavity = isset($data['cavity']) ? (int) $data['cavity'] : $item->cavity;
                        $item->cycle_time = isset($data['cycle_time']) ? (int) $data['cycle_time'] : $item->cycle_time;
                    }

                    if ($item->isDirty()) {
                        $newValues = $item->only($fieldsToTrack);
                        $item->save();

                        // Log differences
                        $diffOld = [];
                        $diffNew = [];
                        foreach ($newValues as $k => $v) {
                            if (($oldValues[$k] ?? null) != $v) {
                                $diffOld[$k] = $oldValues[$k] ?? null;
                                $diffNew[$k] = $v;
                            }
                        }

                        if (! empty($diffNew)) {
                            MasterItemLog::create([
                                'user_id' => auth()->id(),
                                'item_code' => $item->item_code,
                                'action' => 'excel_import_update',
                                'upload_batch_id' => $this->uploadBatchCode ?: ('BATCH-' . now()->format('Ymd-His')),
                                'file_name' => $this->originalFileName ?: 'master_list_item.xls',
                                'old_values' => $diffOld,
                                'new_values' => $diffNew,
                            ]);

                            $this->batchMetrics['updated'] = ($this->batchMetrics['updated'] ?? 0) + 1;
                            foreach (array_keys($diffNew) as $changedKey) {
                                $this->batchMetrics['impact'][$changedKey] = ($this->batchMetrics['impact'][$changedKey] ?? 0) + 1;
                                if (in_array($changedKey, ['customer_code', 'part_weight', 'cycle_time', 'tipe_mesin', 'cavity'], true)) {
                                    $this->batchMetrics['critical'] = ($this->batchMetrics['critical'] ?? 0) + 1;
                                }
                            }
                        }
                    }
                } else {
                    // Create new item
                    $item = new MasterListItem;
                    $item->item_code = $data['item_code'];
                    $item->item_name = $data['item_name'] ?? '';
                    $item->tipe_mesin = $data['tipe_mesin'] ?? '0';
                    $item->standart_packaging_list = (int) ($data['standart_packaging_list'] ?? 0);
                    $item->setup_time_minute = (int) ($data['setup_time_minute'] ?? 0);
                    $item->pair = (int) ($data['pair'] ?? 0);
                    $item->cavity = (int) ($data['cavity'] ?? 0);
                    $item->customer_code = $data['customer_code'] ?? '0';
                    $item->cycle_time = (int) ($data['cycle_time'] ?? 0);
                    $item->project_code = '0';
                    $item->family = $data['family'] ?? '0';
                    $item->part_weight = (float) ($data['part_weight'] ?? 0);
                    $item->description_in_foreign_lang = $data['description_in_foreign_lang'] ?? '0';
                    $item->color = $data['color'] ?? '0';
                    $item->half_code_1 = $data['half_code_1'] ?? '0';
                    $item->half_code_2 = $data['half_code_2'] ?? '0';
                    $item->position = $data['position'] ?? '0';
                    $item->save();

                    MasterItemLog::create([
                        'user_id' => auth()->id(),
                        'item_code' => $item->item_code,
                        'action' => 'excel_import_create',
                        'upload_batch_id' => $this->uploadBatchCode ?: ('BATCH-' . now()->format('Ymd-His')),
                        'file_name' => $this->originalFileName ?: 'master_list_item.xls',
                        'old_values' => null,
                        'new_values' => $item->only(array_merge(['item_code'], $fieldsToTrack)),
                    ]);

                    $this->batchMetrics['created'] = ($this->batchMetrics['created'] ?? 0) + 1;
                }

                $processed++;
            }
        });

        $this->importedRowsCount += $processed;

        if ($this->importedRowsCount >= $this->totalRows) {
            // Clean up file
            if (file_exists($this->tempFilePath)) {
                unlink($this->tempFilePath);
            }
            $this->tempFilePath = '';
            $this->importing = false;
            $this->file = null;

            // Persist the batch record
            if ($this->totalRows > 0) {
                MasterItemImportBatch::create([
                    'batch_code' => $this->uploadBatchCode ?: ('BATCH-' . now()->format('Ymd-His')),
                    'file_name' => $this->originalFileName ?: 'master_list_item.xls',
                    'user_id' => auth()->id(),
                    'total_rows' => $this->totalRows,
                    'created_count' => $this->batchMetrics['created'] ?? 0,
                    'updated_count' => $this->batchMetrics['updated'] ?? 0,
                    'critical_changes_count' => $this->batchMetrics['critical'] ?? 0,
                    'impact_summary' => $this->batchMetrics['impact'] ?? [],
                ]);
            }

            $fileNameDisplay = $this->originalFileName ?: 'master_list_item.xls';
            $this->totalRows = 0;
            $this->previewRows = [];
            $this->importedRowsCount = 0;
            session()->flash('message', "Successfully synced records from {$fileNameDisplay}.");
        }
    }

    public function cancelImport()
    {
        $this->authorizeSidebarWrite('admin.master-list-manager');

        if ($this->tempFilePath && file_exists($this->tempFilePath)) {
            unlink($this->tempFilePath);
        }
        $this->tempFilePath = '';
        $this->totalRows = 0;
        $this->previewRows = [];
        $this->importedRowsCount = 0;
        $this->importing = false;
        $this->file = null;
    }

    public function render()
    {
        if (empty($this->dicDate)) {
            $this->dicDate = Carbon::today()->toDateString();
        }

        // 1. Ambil data DailyItemCode pada schedule_date yang dipilih
        $activeDics = DailyItemCode::whereDate('schedule_date', $this->dicDate)
            ->with('user:id,name')
            ->get();

        $dicItemMap = [];
        foreach ($activeDics as $dic) {
            $code = trim((string) $dic->item_code);
            if ($code === '') {
                continue;
            }
            if (! isset($dicItemMap[$code])) {
                $dicItemMap[$code] = [
                    'count' => 0,
                    'machines' => [],
                    'shifts' => [],
                    'total_qty' => 0,
                ];
            }
            $dicItemMap[$code]['count']++;
            if ($dic->user && ! in_array($dic->user->name, $dicItemMap[$code]['machines'], true)) {
                $dicItemMap[$code]['machines'][] = $dic->user->name;
            }
            if ($dic->shift && ! in_array((string) $dic->shift, $dicItemMap[$code]['shifts'], true)) {
                $dicItemMap[$code]['shifts'][] = (string) $dic->shift;
            }
            $dicItemMap[$code]['total_qty'] += (int) $dic->quantity;
        }

        $activeItemCodes = array_keys($dicItemMap);

        // Cek status koneksi customer untuk active DIC items
        $dicMasterItems = MasterListItem::whereIn('item_code', $activeItemCodes)
            ->get(['id', 'item_code', 'customer_code']);

        $dicConnectedCodes = $dicMasterItems->filter(function ($item) {
            return ! empty($item->customer_code) && ! in_array($item->customer_code, ['', '0', '-'], true);
        })->pluck('item_code')->toArray();

        $dicUnassignedCodes = array_diff($activeItemCodes, $dicConnectedCodes);
        $unregisteredDicCodes = array_diff($activeItemCodes, $dicMasterItems->pluck('item_code')->toArray());

        $dicStats = [
            'date' => $this->dicDate,
            'total_dics' => $activeDics->count(),
            'total_items' => count($activeItemCodes),
            'connected_items' => count($dicConnectedCodes),
            'unassigned_items' => count($dicUnassignedCodes),
            'unregistered_items' => count($unregisteredDicCodes),
            'unregistered_codes' => array_values($unregisteredDicCodes),
        ];

        // 2. Query data MasterListItem
        $query = MasterListItem::with(['customer', 'businessPartner'])
            ->where(function ($q) {
                $q->where('item_code', 'like', '%' . $this->search . '%')
                    ->orWhere('item_name', 'like', '%' . $this->search . '%')
                    ->orWhere('customer_code', 'like', '%' . $this->search . '%');
            });

        if ($this->filterScope === 'DIC_ACTIVE') {
            $query->whereIn('item_code', $activeItemCodes);
        }

        if ($this->filterConnection === 'CONNECTED') {
            $query->whereNotNull('customer_code')
                ->whereNotIn('customer_code', ['', '0', '-']);
        } elseif ($this->filterConnection === 'UNASSIGNED') {
            $query->where(function ($q) {
                $q->whereNull('customer_code')
                    ->orWhereIn('customer_code', ['', '0', '-']);
            });
        }

        $items = $query->orderBy('id', 'desc')->paginate(15, ['*'], 'itemsPage');

        $logs = MasterItemLog::with('user')
            ->orderBy('created_at', 'desc')
            ->paginate(10, ['*'], 'logsPage');

        // Hitung counts sesuai dengan scope aktif
        if ($this->filterScope === 'DIC_ACTIVE') {
            $scopeBaseQuery = MasterListItem::whereIn('item_code', $activeItemCodes);
            if (! empty($this->search)) {
                $scopeBaseQuery->where(function ($q) {
                    $q->where('item_code', 'like', '%' . $this->search . '%')
                        ->orWhere('item_name', 'like', '%' . $this->search . '%')
                        ->orWhere('customer_code', 'like', '%' . $this->search . '%');
                });
            }
            $counts = [
                'ALL' => (clone $scopeBaseQuery)->count(),
                'CONNECTED' => (clone $scopeBaseQuery)->whereNotNull('customer_code')->whereNotIn('customer_code', ['', '0', '-'])->count(),
                'UNASSIGNED' => (clone $scopeBaseQuery)->where(function ($q) {
                    $q->whereNull('customer_code')->orWhereIn('customer_code', ['', '0', '-']);
                })->count(),
            ];
        } else {
            $baseCountQuery = MasterListItem::query();
            if (! empty($this->search)) {
                $baseCountQuery->where(function ($q) {
                    $q->where('item_code', 'like', '%' . $this->search . '%')
                        ->orWhere('item_name', 'like', '%' . $this->search . '%')
                        ->orWhere('customer_code', 'like', '%' . $this->search . '%');
                });
            }
            $counts = [
                'ALL' => (clone $baseCountQuery)->count(),
                'CONNECTED' => (clone $baseCountQuery)->whereNotNull('customer_code')->whereNotIn('customer_code', ['', '0', '-'])->count(),
                'UNASSIGNED' => (clone $baseCountQuery)->where(function ($q) {
                    $q->whereNull('customer_code')->orWhereIn('customer_code', ['', '0', '-']);
                })->count(),
            ];
        }

        // Customers list for dropdown selector
        $customers = MasterBusinessPartner::customers()
            ->orderBy('bp_name')
            ->get(['bp_code as customer_code', 'bp_name as customer_name', 'type']);
        if ($customers->isEmpty()) {
            $customers = MasterCustomerDelivery::orderBy('customer_name')->get();
        }

        return view('livewire.admin.master-list-manager', [
            'items' => $items,
            'logs' => $logs,
            'counts' => $counts,
            'customers' => $customers,
            'dicStats' => $dicStats,
            'dicItemMap' => $dicItemMap,
        ]);
    }
}
