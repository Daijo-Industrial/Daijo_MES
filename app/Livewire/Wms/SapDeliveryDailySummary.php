<?php

namespace App\Livewire\Wms;

use App\Models\WmsPalletFormDetail;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SapDeliveryDailySummary extends Component
{
    use WithFileUploads;

    public string $date;

    public string $warehouse = '';

    public string $status = '';

    public string $search = '';

    public string $viewMode = 'pallet'; // 'pallet' | 'item' | 'detail' | 'verify'

    public ?string $expandedPallet = null;

    // SAP Verification state
    public string $sapRawText = '';

    public $sapFile = null;

    public array $sapParsedRows = [];

    public bool $hasVerified = false;

    public string $verifyFilter = 'all'; // 'all' | 'issues' | 'match' | 'mismatch' | 'only_mes' | 'only_sap'

    public string $verifyError = '';

    protected $queryString = [
        'date' => ['except' => ''],
        'warehouse' => ['except' => ''],
        'status' => ['except' => ''],
        'search' => ['except' => ''],
        'viewMode' => ['except' => 'pallet'],
    ];

    public function mount(): void
    {
        if (empty($this->date)) {
            $this->date = request()->query('date', now()->format('Y-m-d'));
        }
    }

    public function toggleExpand(string $palletId): void
    {
        $this->expandedPallet = $this->expandedPallet === $palletId ? null : $palletId;
    }

    public function updatedSapFile(): void
    {
        $this->verifyError = '';
        if (! $this->sapFile) {
            return;
        }

        $this->parseUploadedSapFile();
    }

    public function runSapVerification(): void
    {
        $this->verifyError = '';

        if ($this->sapFile && empty(trim($this->sapRawText))) {
            $this->parseUploadedSapFile();

            return;
        }

        if (empty(trim($this->sapRawText))) {
            $this->verifyError = 'Silakan paste data dari SAP atau upload file Excel/CSV terlebih dahulu.';
            $this->hasVerified = false;

            return;
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($this->sapRawText));
        $matrix = [];

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $cols = str_contains($line, "\t")
                ? explode("\t", $line)
                : (str_contains($line, ';') ? str_getcsv($line, ';') : str_getcsv($line, ','));
            $matrix[] = $cols;
        }

        $parsed = $this->extractSapRowsFromMatrix($matrix);
        if (empty($parsed)) {
            $this->verifyError = 'Data tidak dapat dikenali. Pastikan file/paste sesuai format Summary Item atau Detail Pallet (Inventory Transfer created from PLT-...).';
            $this->hasVerified = false;

            return;
        }

        $this->sapParsedRows = $parsed;
        $this->hasVerified = true;
        $this->verifyFilter = 'all';
    }

    public function clearSapVerification(): void
    {
        $this->sapRawText = '';
        $this->sapFile = null;
        $this->sapParsedRows = [];
        $this->hasVerified = false;
        $this->verifyError = '';
        $this->verifyFilter = 'all';
    }

    protected function parseUploadedSapFile(): void
    {
        try {
            $path = $this->sapFile->getRealPath();
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $matrix = $sheet->toArray(null, true, true, false);

            $parsed = $this->extractSapRowsFromMatrix($matrix);
            if (empty($parsed)) {
                $this->verifyError = 'File terbaca, tetapi tidak ditemukan baris data Inventory Transfer SAP yang valid.';
                $this->hasVerified = false;

                return;
            }

            $this->sapParsedRows = $parsed;
            $this->hasVerified = true;
            $this->verifyFilter = 'all';
        } catch (\Throwable $e) {
            $this->verifyError = 'Gagal membaca file Excel/CSV: ' . $e->getMessage();
            $this->hasVerified = false;
        }
    }

    /**
     * Supports both SAP Inventory Transfer Excel exports:
     * 1) Summary per Item: # | Posting Date | Item Code | Item/Service Description | Total QTY | Filter | Warehouse Code
     * 2) Detail per Pallet: # | Document Number | Posting Date | Remarks | Item Code | Item/Service Description | Quantity | Filter | Warehouse Code
     */
    protected function extractSapRowsFromMatrix(array $matrix): array
    {
        $parsed = [];
        $headerMap = null;

        foreach ($matrix as $row) {
            if (! is_array($row)) {
                continue;
            }
            $cells = array_map(fn ($v) => trim((string) ($v ?? '')), $row);
            $nonEmpty = array_filter($cells, fn ($v) => $v !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            $joinedLower = strtolower(implode(' ', $cells));
            if (
                str_contains($joinedLower, 'posting date')
                && (str_contains($joinedLower, 'quantity') || str_contains($joinedLower, 'total qty'))
                && str_contains($joinedLower, 'item code')
            ) {
                $headerMap = [];
                foreach ($cells as $idx => $name) {
                    $key = strtolower(trim($name));
                    if ($key !== '') {
                        $headerMap[$key] = $idx;
                    }
                }

                continue;
            }

            $item = $this->parseSapRow($cells, $headerMap);
            if ($item !== null) {
                $parsed[] = $item;
            }
        }

        return $parsed;
    }

    protected function parseSapRow(array $cells, ?array $headerMap): ?array
    {
        $docNum = '';
        $itemCode = '';
        $qty = null;
        $fromWh = '';
        $toWh = '';
        $remarks = '';

        if ($headerMap !== null) {
            $docIdx = $headerMap['document number'] ?? $headerMap['docnum'] ?? $headerMap['doc num'] ?? null;
            $itemIdx = $headerMap['item code'] ?? $headerMap['item no.'] ?? $headerMap['item no'] ?? null;
            $qtyIdx = $headerMap['quantity'] ?? $headerMap['total qty'] ?? $headerMap['qty'] ?? null;
            $filterIdx = $headerMap['filter'] ?? $headerMap['from warehouse'] ?? null;
            $whIdx = $headerMap['warehouse code'] ?? $headerMap['warehouse'] ?? $headerMap['whse'] ?? null;
            $remIdx = $headerMap['remarks'] ?? $headerMap['remark'] ?? $headerMap['comments'] ?? null;

            $docNum = $docIdx !== null ? ($cells[$docIdx] ?? '') : '';
            $itemCode = $itemIdx !== null ? ($cells[$itemIdx] ?? '') : '';
            $qty = $qtyIdx !== null ? $this->parseSapNumber($cells[$qtyIdx] ?? '') : null;
            $fromWh = $filterIdx !== null ? ($cells[$filterIdx] ?? '') : '';
            $toWh = $whIdx !== null ? ($cells[$whIdx] ?? '') : '';
            $remarks = $remIdx !== null ? ($cells[$remIdx] ?? '') : '';
        } else {
            // Fallback without headers: detect Detail (PLT- in remarks) vs Summary (no doc number)
            foreach ($cells as $cell) {
                if (preg_match('/PLT-\d{8}-\d+/i', $cell)) {
                    $remarks = $cell;
                    break;
                }
            }

            if ($remarks !== '' && count($cells) >= 7) {
                // Format 2: # | DocNum | PostingDate | Remarks | ItemCode | Desc | Quantity | Filter | WarehouseCode
                $docNum = $cells[1] ?? '';
                $itemCode = $cells[4] ?? '';
                $qty = $this->parseSapNumber($cells[6] ?? '');
                $fromWh = $cells[7] ?? '';
                $toWh = $cells[8] ?? '';
            } elseif (count($cells) >= 5) {
                // Format 1: # | PostingDate | ItemCode | Desc | Total QTY | Filter | WarehouseCode
                $itemCode = $cells[2] ?? '';
                $qty = $this->parseSapNumber($cells[4] ?? '');
                $fromWh = $cells[5] ?? '';
                $toWh = $cells[6] ?? '';
            }
        }

        if ($qty === null || trim($itemCode) === '') {
            return null;
        }

        $palletId = null;
        if (preg_match('/(PLT-\d{8}-\d+)/i', $remarks, $m)) {
            $palletId = strtoupper($m[1]);
        }

        return [
            'doc_num' => trim($docNum),
            'pallet_id' => $palletId,
            'item_code' => trim($itemCode),
            'qty' => $qty,
            'warehouse' => $this->normalizeWarehouse($toWh ?: $fromWh),
            'from_warehouse' => strtoupper(trim($fromWh)),
            'to_warehouse' => strtoupper(trim($toWh)),
            'remarks' => trim($remarks),
        ];
    }

    protected function parseSapNumber(string $raw): ?float
    {
        $clean = trim($raw);
        if ($clean === '') {
            return null;
        }

        if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $clean)) {
            $clean = str_replace(',', '', $clean);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $clean)) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        } elseif (str_contains($clean, ',') && ! str_contains($clean, '.')) {
            $clean = str_replace(',', '.', $clean);
        }

        if (! is_numeric($clean)) {
            return null;
        }

        return (float) $clean;
    }

    protected function normalizeWarehouse(?string $warehouse): string
    {
        $wh = strtoupper(trim((string) $warehouse));
        if (in_array($wh, ['KRFG', 'KRFFI', 'KARAWANG'], true)) {
            return 'KRFG';
        }

        return $wh !== '' ? 'FG' : 'FG';
    }

    protected function normalizeItemCode(?string $itemCode): string
    {
        return strtoupper(trim((string) $itemCode));
    }

    public function getVerificationResultProperty(): array
    {
        if (! $this->hasVerified) {
            return [
                'match_mode' => 'item',
                'rows' => [],
                'stats' => [
                    'mes_total_qty' => 0,
                    'sap_total_qty' => 0,
                    'diff_total_qty' => 0,
                    'match_count' => 0,
                    'mismatch_count' => 0,
                    'only_mes_count' => 0,
                    'only_sap_count' => 0,
                ],
            ];
        }

        $hasPalletIds = collect($this->sapParsedRows)->contains(fn ($r) => ! empty($r['pallet_id']));
        $matchMode = $hasPalletIds ? 'pallet' : 'item';

        if ($matchMode === 'item') {
            return $this->reconcileByItem();
        }

        return $this->reconcileByPalletItem();
    }

    protected function reconcileByPalletItem(): array
    {
        $summary = $this->summaryData;
        $mesRows = collect($summary['all_by_detail']);

        $mesGrouped = $mesRows->groupBy(function ($row) {
            return strtoupper($row->pallet_id) . '|' . $this->normalizeItemCode($row->item_code);
        });

        $sapGrouped = collect($this->sapParsedRows)
            ->filter(fn ($r) => ! empty($r['pallet_id']))
            ->groupBy(fn ($r) => strtoupper($r['pallet_id']) . '|' . $this->normalizeItemCode($r['item_code']));

        $allKeys = $mesGrouped->keys()->merge($sapGrouped->keys())->unique()->sort()->values();

        $rows = [];
        $matchCount = 0;
        $mismatchCount = 0;
        $onlyMesCount = 0;
        $onlySapCount = 0;
        $mesTotalQty = 0.0;
        $sapTotalQty = 0.0;

        foreach ($allKeys as $key) {
            $mesGroup = $mesGrouped->get($key, collect());
            $sapGroup = $sapGrouped->get($key, collect());

            $mesQty = $mesGroup->isNotEmpty() ? (float) $mesGroup->sum('qty') : null;
            $sapQty = $sapGroup->isNotEmpty() ? (float) $sapGroup->sum('qty') : null;

            if ($mesQty !== null) {
                $mesTotalQty += $mesQty;
            }
            if ($sapQty !== null) {
                $sapTotalQty += $sapQty;
            }

            $firstMes = $mesGroup->first();
            $firstSap = $sapGroup->first();

            $palletId = $firstMes?->pallet_id ?? $firstSap['pallet_id'] ?? '-';
            $itemCode = $firstMes?->item_code ?? $firstSap['item_code'] ?? '-';
            $warehouse = $firstMes?->warehouse_norm ?? $firstSap['warehouse'] ?? 'FG';
            $spkStr = $mesGroup->pluck('spk_no')->filter()->unique()->implode(', ') ?: '—';
            $docNums = $sapGroup->pluck('doc_num')->filter()->unique()->values()->all();

            [$status, $statusLabel, $diff] = $this->classifyDiff($mesQty, $sapQty, $matchCount, $mismatchCount, $onlyMesCount, $onlySapCount);

            $rows[] = [
                'pallet_id' => $palletId,
                'item_code' => $itemCode,
                'spk_code' => $spkStr,
                'warehouse' => $warehouse,
                'mes_qty' => $mesQty,
                'sap_qty' => $sapQty,
                'diff' => $diff,
                'doc_nums_str' => ! empty($docNums) ? implode(', ', $docNums) : '—',
                'status' => $status,
                'status_label' => $statusLabel,
            ];
        }

        return $this->finalizeVerificationResult('pallet', $rows, $mesTotalQty, $sapTotalQty, $matchCount, $mismatchCount, $onlyMesCount, $onlySapCount);
    }

    protected function reconcileByItem(): array
    {
        $summary = $this->summaryData;
        $mesByItem = collect($summary['all_by_item'])->keyBy(function ($row) {
            return $this->normalizeItemCode($row['item_code']) . '|' . $row['warehouse'];
        });

        $sapByItem = collect($this->sapParsedRows)->groupBy(function ($r) {
            return $this->normalizeItemCode($r['item_code']) . '|' . $r['warehouse'];
        });

        $allKeys = $mesByItem->keys()->merge($sapByItem->keys())->unique()->sort()->values();

        $rows = [];
        $matchCount = 0;
        $mismatchCount = 0;
        $onlyMesCount = 0;
        $onlySapCount = 0;
        $mesTotalQty = 0.0;
        $sapTotalQty = 0.0;

        foreach ($allKeys as $key) {
            $mesRow = $mesByItem->get($key);
            $sapGroup = $sapByItem->get($key, collect());

            $mesQty = $mesRow !== null ? (float) $mesRow['total_quantity'] : null;
            $sapQty = $sapGroup->isNotEmpty() ? (float) $sapGroup->sum('qty') : null;

            if ($mesQty !== null) {
                $mesTotalQty += $mesQty;
            }
            if ($sapQty !== null) {
                $sapTotalQty += $sapQty;
            }

            $firstSap = $sapGroup->first();
            $itemCode = $mesRow['item_code'] ?? ($firstSap['item_code'] ?? '-');
            $warehouse = $mesRow['warehouse'] ?? ($firstSap['warehouse'] ?? 'FG');
            $palletCountStr = $mesRow !== null ? ($mesRow['pallet_count'] . ' pallet') : '—';
            $spkStr = $mesRow['spk_list_str'] ?? '—';

            [$status, $statusLabel, $diff] = $this->classifyDiff($mesQty, $sapQty, $matchCount, $mismatchCount, $onlyMesCount, $onlySapCount);

            $rows[] = [
                'pallet_id' => $palletCountStr,
                'item_code' => $itemCode,
                'spk_code' => $spkStr,
                'warehouse' => $warehouse,
                'mes_qty' => $mesQty,
                'sap_qty' => $sapQty,
                'diff' => $diff,
                'doc_nums_str' => '—',
                'status' => $status,
                'status_label' => $statusLabel,
            ];
        }

        return $this->finalizeVerificationResult('item', $rows, $mesTotalQty, $sapTotalQty, $matchCount, $mismatchCount, $onlyMesCount, $onlySapCount);
    }

    protected function classifyDiff(?float $mesQty, ?float $sapQty, int &$matchCount, int &$mismatchCount, int &$onlyMesCount, int &$onlySapCount): array
    {
        if ($mesQty !== null && $sapQty !== null) {
            $diff = $sapQty - $mesQty;
            if (abs($diff) < 0.0001) {
                $matchCount++;

                return ['match', 'Cocok', 0.0];
            }
            $mismatchCount++;

            return ['mismatch', 'Selisih Qty', $diff];
        }

        if ($mesQty !== null) {
            $onlyMesCount++;

            return ['only_mes', 'Hanya di MES', -$mesQty];
        }

        $onlySapCount++;

        return ['only_sap', 'Hanya di SAP', (float) $sapQty];
    }

    protected function finalizeVerificationResult(
        string $matchMode,
        array $rows,
        float $mesTotalQty,
        float $sapTotalQty,
        int $matchCount,
        int $mismatchCount,
        int $onlyMesCount,
        int $onlySapCount
    ): array {
        $filteredRows = array_values(array_filter($rows, function ($r) {
            if ($this->verifyFilter === 'all') {
                return true;
            }
            if ($this->verifyFilter === 'issues') {
                return $r['status'] !== 'match';
            }

            return $r['status'] === $this->verifyFilter;
        }));

        return [
            'match_mode' => $matchMode,
            'rows' => $filteredRows,
            'stats' => [
                'mes_total_qty' => $mesTotalQty,
                'sap_total_qty' => $sapTotalQty,
                'diff_total_qty' => $sapTotalQty - $mesTotalQty,
                'match_count' => $matchCount,
                'mismatch_count' => $mismatchCount,
                'only_mes_count' => $onlyMesCount,
                'only_sap_count' => $onlySapCount,
            ],
        ];
    }

    public function getSummaryDataProperty(): array
    {
        $targetDate = Carbon::parse($this->date ?: now()->format('Y-m-d'))->format('Y-m-d');

        $rawDetails = WmsPalletFormDetail::withTrashed()
            ->join('wms_pallet_forms as p', 'wms_pallet_form_details.pallet_form_id', '=', 'p.pallet_id')
            ->whereNull('p.deleted_at')
            ->whereRaw('DATE(COALESCE(p.prod_date, p.created_at)) = ?', [$targetDate])
            ->select([
                'wms_pallet_form_details.id',
                'wms_pallet_form_details.pallet_form_id as pallet_id',
                'wms_pallet_form_details.part_no as item_code',
                'wms_pallet_form_details.spk_no',
                'wms_pallet_form_details.qty',
                'wms_pallet_form_details.warehouse',
                'wms_pallet_form_details.sap_sync_status',
                'wms_pallet_form_details.sap_sync_at',
                'p.prod_date',
                'p.sap_sync_status as header_sap_sync_status',
                'p.sap_sync_at as header_sap_sync_at',
                'p.created_at as pallet_created_at',
            ])
            ->orderBy('p.created_at', 'asc')
            ->orderBy('wms_pallet_form_details.id', 'asc')
            ->get();

        $allDetails = $rawDetails->map(function ($row) {
            $syncStatus = (int) ($row->sap_sync_status ?? $row->header_sap_sync_status ?? 0);
            $syncAt = $row->sap_sync_at ?? $row->header_sap_sync_at;
            $whNorm = $this->normalizeWarehouse($row->warehouse);

            $row->warehouse_norm = $whNorm;
            $row->effective_status = $syncStatus;
            $row->time_formatted = $syncAt
                ? Carbon::parse($syncAt)->timezone('Asia/Jakarta')->format('H:i') . ' WIB'
                : '—';

            [$row->status_key, $row->status_label, $row->status_class] = $this->mapStatusBadge($syncStatus);

            return $row;
        });

        if ($this->warehouse !== '') {
            $whFilter = $this->normalizeWarehouse($this->warehouse);
            $allDetails = $allDetails->filter(fn ($r) => $r->warehouse_norm === $whFilter)->values();
        }

        $byPalletAll = $this->groupByPallet($allDetails);
        $byItemAll = $this->groupByItem($allDetails);

        $applyFilters = function ($collection, string $mode) {
            return $collection->filter(function ($item) use ($mode) {
                $searchMatch = true;
                if ($this->search !== '') {
                    $q = strtolower(trim($this->search));
                    if ($mode === 'pallet') {
                        $searchMatch = str_contains(strtolower($item['pallet_id']), $q)
                            || str_contains(strtolower($item['items_str']), $q)
                            || str_contains(strtolower($item['spk_list_str']), $q);
                    } elseif ($mode === 'item') {
                        $searchMatch = str_contains(strtolower($item['item_code']), $q)
                            || str_contains(strtolower($item['pallet_list_str']), $q)
                            || str_contains(strtolower($item['spk_list_str']), $q);
                    } else {
                        $searchMatch = str_contains(strtolower($item->pallet_id), $q)
                            || str_contains(strtolower((string) $item->item_code), $q)
                            || str_contains(strtolower((string) $item->spk_no), $q);
                    }
                }

                $statusMatch = true;
                if ($this->status !== '') {
                    $itemStatus = is_array($item) ? $item['status'] : $item->status_key;
                    $statusMatch = $itemStatus === $this->status;
                }

                return $searchMatch && $statusMatch;
            })->values();
        };

        $byPallet = $applyFilters($byPalletAll, 'pallet');
        $byItem = $applyFilters($byItemAll, 'item');
        $byDetail = $applyFilters($allDetails, 'detail');

        $stats = [
            'total_pallets' => $byPallet->count(),
            'total_items' => $byItem->count(),
            'total_boxes' => $byDetail->count(),
            'total_qty' => (float) $byDetail->sum('qty'),
            'sent_qty' => (float) $byDetail->where('status_key', 'sent')->sum('qty'),
            'pending_qty' => (float) $byDetail->where('status_key', '!=', 'sent')->sum('qty'),
            'sent_pallets' => $byPallet->where('status', 'sent')->count(),
        ];

        return [
            'target_date' => $targetDate,
            'by_pallet' => $byPallet->all(),
            'by_item' => $byItem->all(),
            'by_detail' => $byDetail->all(),
            'all_by_item' => $byItemAll->all(),
            'all_by_detail' => $allDetails->all(),
            'stats' => $stats,
        ];
    }

    protected function groupByPallet(Collection $details): Collection
    {
        return $details->groupBy('pallet_id')->map(function (Collection $group, string $palletId) {
            $first = $group->first();
            $totalQty = (float) $group->sum('qty');
            $sentQty = (float) $group->where('status_key', 'sent')->sum('qty');
            $sentCount = $group->where('status_key', 'sent')->count();
            $failedCount = $group->where('status_key', 'failed')->count();
            $ignoredCount = $group->where('status_key', 'ignored')->count();
            $totalCount = $group->count();

            [$status, $statusLabel, $statusClass] = $this->aggregateGroupStatus($totalCount, $sentCount, $failedCount, $ignoredCount);

            $items = $group->pluck('item_code')->filter()->unique()->values()->all();
            $spks = $group->pluck('spk_no')->filter()->unique()->values()->all();
            $times = $group->pluck('time_formatted')->filter(fn ($t) => $t !== '—')->unique()->values()->all();

            return [
                'pallet_id' => $palletId,
                'items' => $items,
                'items_str' => ! empty($items) ? implode(', ', $items) : '-',
                'warehouse' => $first->warehouse_norm,
                'total_quantity' => $totalQty,
                'sent_quantity' => $sentQty,
                'spk_list_str' => ! empty($spks) ? implode(', ', $spks) : '-',
                'box_count' => $totalCount,
                'sent_count' => $sentCount,
                'status' => $status,
                'status_label' => $statusLabel,
                'status_class' => $statusClass,
                'times_str' => ! empty($times) ? implode(', ', $times) : '—',
                'batches' => $group->all(),
            ];
        })->values();
    }

    protected function groupByItem(Collection $details): Collection
    {
        return $details->groupBy(fn ($r) => $this->normalizeItemCode($r->item_code) . '|' . $r->warehouse_norm)
            ->map(function (Collection $group) {
                $first = $group->first();
                $totalQty = (float) $group->sum('qty');
                $sentQty = (float) $group->where('status_key', 'sent')->sum('qty');
                $sentCount = $group->where('status_key', 'sent')->count();
                $failedCount = $group->where('status_key', 'failed')->count();
                $ignoredCount = $group->where('status_key', 'ignored')->count();
                $totalCount = $group->count();

                [$status, $statusLabel, $statusClass] = $this->aggregateGroupStatus($totalCount, $sentCount, $failedCount, $ignoredCount);

                $pallets = $group->pluck('pallet_id')->filter()->unique()->values()->all();
                $spks = $group->pluck('spk_no')->filter()->unique()->values()->all();

                return [
                    'item_code' => $first->item_code ?? '-',
                    'warehouse' => $first->warehouse_norm,
                    'total_quantity' => $totalQty,
                    'sent_quantity' => $sentQty,
                    'pallet_ids' => $pallets,
                    'pallet_list_str' => implode(', ', $pallets),
                    'pallet_count' => count($pallets),
                    'spk_list_str' => ! empty($spks) ? implode(', ', $spks) : '-',
                    'box_count' => $totalCount,
                    'sent_count' => $sentCount,
                    'status' => $status,
                    'status_label' => $statusLabel,
                    'status_class' => $statusClass,
                ];
            })->sortBy('item_code')->values();
    }

    protected function mapStatusBadge(int $syncStatus): array
    {
        return match ($syncStatus) {
            1 => ['sent', 'Terkirim', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            2 => ['failed', 'Gagal', 'bg-rose-50 text-rose-700 border-rose-200'],
            4 => ['ignored', 'Diabaikan', 'bg-slate-100 text-slate-600 border-slate-300'],
            default => ['pending', 'Belum Terkirim', 'bg-amber-50 text-amber-700 border-amber-200'],
        };
    }

    protected function aggregateGroupStatus(int $totalCount, int $sentCount, int $failedCount, int $ignoredCount): array
    {
        if ($sentCount === $totalCount && $totalCount > 0) {
            return ['sent', 'Terkirim', 'bg-emerald-50 text-emerald-700 border-emerald-200'];
        }
        if ($sentCount > 0) {
            return ['partial', "Sebagian ({$sentCount}/{$totalCount})", 'bg-amber-50 text-amber-700 border-amber-200'];
        }
        if ($failedCount > 0) {
            return ['failed', 'Gagal', 'bg-rose-50 text-rose-700 border-rose-200'];
        }
        if ($ignoredCount === $totalCount && $totalCount > 0) {
            return ['ignored', 'Diabaikan', 'bg-slate-100 text-slate-600 border-slate-300'];
        }

        return ['pending', 'Belum Terkirim', 'bg-slate-50 text-slate-600 border-slate-200'];
    }

    public function render()
    {
        return view('livewire.wms.sap-delivery-daily-summary', [
            'summaryData' => $this->summaryData,
            'verificationResult' => $this->verificationResult,
        ])->layout('layouts.app');
    }
}
