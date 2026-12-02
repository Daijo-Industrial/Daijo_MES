<?php

namespace App\Livewire;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ReceiptProductionDailySummary extends Component
{
    use WithFileUploads;

    #[Url]
    public string $date = '';

    #[Url]
    public string $search = '';

    #[Url]
    public string $warehouse = ''; // '', 'FFI', 'KRFFI'

    #[Url]
    public string $status = ''; // '', 'sent', 'pending'

    #[Url]
    public string $viewMode = 'spk'; // 'spk', 'item', 'id', or 'verify'

    public array $expandedSpks = [];

    // SAP Verification State
    public string $sapRawText = '';

    public $sapFile = null;

    public array $sapParsedRows = [];

    public string $verifyFilter = 'all'; // 'all', 'issues', 'match', 'mismatch', 'only_mes', 'only_sap'

    public string $verifyMatchBy = 'auto'; // 'auto', 'id', 'item'

    public string $verifyError = '';

    public bool $hasVerified = false;

    public function mount(): void
    {
        Carbon::setLocale('id');
        if (empty($this->date)) {
            $this->date = request()->query('date', now()->timezone('Asia/Jakarta')->format('Y-m-d'));
        }
    }

    public function toggleSpk(string $spk): void
    {
        if (isset($this->expandedSpks[$spk])) {
            unset($this->expandedSpks[$spk]);
        } else {
            $this->expandedSpks[$spk] = true;
        }
    }

    public function getSummaryDataProperty(): array
    {
        $targetDate = $this->date ?: now()->timezone('Asia/Jakarta')->format('Y-m-d');

        $query = DB::table('production_summary')
            ->where('production_summary.created_date', $targetDate)
            ->whereIn('production_summary.warehouse', ['FFI', 'KRFFI'])
            ->when($this->warehouse, fn ($q) => $q->where('production_summary.warehouse', $this->warehouse));

        $summaries = $query
            ->select(
                'production_summary.id',
                'production_summary.spk_code',
                'production_summary.total_quantity',
                'production_summary.warehouse',
                'production_summary.label',
                'production_summary.sap_sent',
                'production_summary.sap_sent_at',
                'production_summary.created_date',
                'production_summary.created_at'
            )
            ->orderBy('production_summary.spk_code', 'asc')
            ->orderBy('production_summary.id', 'asc')
            ->get();

        if ($summaries->isEmpty()) {
            return [
                'target_date' => $targetDate,
                'stats' => [
                    'total_spk' => 0,
                    'total_items' => 0,
                    'total_qty' => 0,
                    'sent_qty' => 0,
                    'pending_qty' => 0,
                    'total_batches' => 0,
                ],
                'by_spk' => [],
                'by_item' => [],
                'by_id' => [],
                'all_by_id' => [],
                'all_by_item' => [],
            ];
        }

        $summaryIds = $summaries->pluck('id')->toArray();
        $spkCodes = $summaries->pluck('spk_code')->unique()->values()->toArray();

        // Map item codes from production_scanned_data
        $itemCodesMap = DB::table('production_scanned_data')
            ->whereIn('summary_id', $summaryIds)
            ->groupBy('summary_id')
            ->select('summary_id', DB::raw('MIN(item_code) as item_code'))
            ->pluck('item_code', 'summary_id')
            ->toArray();

        // Fallback item codes from spk_masters
        $spkMasters = DB::table('spk_masters')
            ->whereIn('spk_number', $spkCodes)
            ->pluck('item_code', 'spk_number')
            ->toArray();

        // Enrich individual rows
        $enrichedRows = $summaries->map(function ($row) use ($itemCodesMap, $spkMasters) {
            $itemCode = $itemCodesMap[$row->id] ?? ($spkMasters[$row->spk_code] ?? '—');
            $sentTime = $row->sap_sent_at
                ? Carbon::parse($row->sap_sent_at)->timezone('Asia/Jakarta')->format('H:i') . ' WIB'
                : ($row->created_at ? Carbon::parse($row->created_at)->timezone('Asia/Jakarta')->format('H:i') . ' WIB' : '—');

            $statusLabel = match ((int) $row->sap_sent) {
                1 => 'Terkirim',
                2 => 'Proses',
                3 => 'Gagal',
                99 => 'Diabaikan',
                default => 'Belum Terkirim',
            };

            $statusClass = match ((int) $row->sap_sent) {
                1 => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                2 => 'bg-amber-50 text-amber-800 border-amber-200',
                3 => 'bg-rose-50 text-rose-800 border-rose-200',
                99 => 'bg-slate-50 text-slate-600 border-slate-200',
                default => 'bg-orange-50 text-orange-800 border-orange-200',
            };

            return (object) [
                'id' => $row->id,
                'spk_code' => $row->spk_code,
                'item_code' => $itemCode,
                'warehouse' => $row->warehouse,
                'total_quantity' => (int) $row->total_quantity,
                'sap_sent' => (int) $row->sap_sent,
                'status_label' => $statusLabel,
                'status_class' => $statusClass,
                'sap_sent_at' => $row->sap_sent_at,
                'time_formatted' => $sentTime,
                'created_date' => $row->created_date,
            ];
        });

        // Group by SPK
        $grouped = $enrichedRows->groupBy('spk_code')->map(function ($items, $spk) {
            $first = $items->first();
            $totalQty = (int) $items->sum('total_quantity');
            $sentItems = $items->where('sap_sent', 1);
            $sentQty = (int) $sentItems->sum('total_quantity');
            $failedCount = $items->where('sap_sent', 3)->count();
            $totalCount = $items->count();
            $sentCount = $sentItems->count();

            $status = 'pending';
            $statusLabel = 'Belum Terkirim';
            $statusClass = 'bg-orange-50 text-orange-800 border-orange-200';

            if ($sentCount === $totalCount) {
                $status = 'sent';
                $statusLabel = 'Terkirim';
                $statusClass = 'bg-emerald-50 text-emerald-800 border-emerald-200';
            } elseif ($sentCount > 0) {
                $status = 'partial';
                $statusLabel = "Sebagian Terkirim ({$sentCount}/{$totalCount})";
                $statusClass = 'bg-blue-50 text-blue-800 border-blue-200';
            } elseif ($failedCount > 0) {
                $status = 'failed';
                $statusLabel = 'Gagal';
                $statusClass = 'bg-rose-50 text-rose-800 border-rose-200';
            }

            $ids = $items->pluck('id')->toArray();
            $times = $items->pluck('time_formatted')->filter(fn ($t) => $t !== '—')->unique()->values()->toArray();

            return [
                'spk_code' => $spk,
                'item_code' => $first->item_code,
                'warehouse' => $first->warehouse,
                'total_quantity' => $totalQty,
                'sent_quantity' => $sentQty,
                'pending_quantity' => $totalQty - $sentQty,
                'ids' => $ids,
                'id_list_str' => '#' . implode(', #', $ids),
                'batch_count' => $totalCount,
                'sent_count' => $sentCount,
                'status' => $status,
                'status_label' => $statusLabel,
                'status_class' => $statusClass,
                'times' => $times,
                'times_str' => ! empty($times) ? implode(', ', $times) : '—',
                'batches' => $items,
            ];
        });

        // Group by Item Code + Warehouse (distinct item total)
        $groupedByItem = $enrichedRows->groupBy(fn ($r) => strtoupper(trim($r->item_code)) . '|' . strtoupper(trim($r->warehouse)))
            ->map(function ($items) {
                $first = $items->first();
                $totalQty = (int) $items->sum('total_quantity');
                $sentItems = $items->where('sap_sent', 1);
                $sentQty = (int) $sentItems->sum('total_quantity');
                $failedCount = $items->where('sap_sent', 3)->count();
                $totalCount = $items->count();
                $sentCount = $sentItems->count();

                $status = 'pending';
                $statusLabel = 'Belum Terkirim';
                $statusClass = 'bg-orange-50 text-orange-800 border-orange-200';

                if ($sentCount === $totalCount) {
                    $status = 'sent';
                    $statusLabel = 'Terkirim';
                    $statusClass = 'bg-emerald-50 text-emerald-800 border-emerald-200';
                } elseif ($sentCount > 0) {
                    $status = 'partial';
                    $statusLabel = "Sebagian Terkirim ({$sentCount}/{$totalCount})";
                    $statusClass = 'bg-blue-50 text-blue-800 border-blue-200';
                } elseif ($failedCount > 0) {
                    $status = 'failed';
                    $statusLabel = 'Gagal';
                    $statusClass = 'bg-rose-50 text-rose-800 border-rose-200';
                }

                $spks = $items->pluck('spk_code')->unique()->values()->toArray();
                $ids = $items->pluck('id')->toArray();

                return [
                    'item_code' => $first->item_code,
                    'warehouse' => $first->warehouse,
                    'total_quantity' => $totalQty,
                    'sent_quantity' => $sentQty,
                    'pending_quantity' => $totalQty - $sentQty,
                    'spk_codes' => $spks,
                    'spk_list_str' => implode(', ', $spks),
                    'spk_count' => count($spks),
                    'ids' => $ids,
                    'batch_count' => $totalCount,
                    'sent_count' => $sentCount,
                    'status' => $status,
                    'status_label' => $statusLabel,
                    'status_class' => $statusClass,
                ];
            })
            ->sortBy('item_code')
            ->values();

        // Calculate KPI stats before search/status filter
        $stats = [
            'total_spk' => $grouped->count(),
            'total_items' => $groupedByItem->count(),
            'total_qty' => (int) $enrichedRows->sum('total_quantity'),
            'sent_qty' => (int) $enrichedRows->where('sap_sent', 1)->sum('total_quantity'),
            'pending_qty' => (int) $enrichedRows->where('sap_sent', '!=', 1)->sum('total_quantity'),
            'total_batches' => $enrichedRows->count(),
        ];

        // Apply Search filter
        $search = strtolower(trim($this->search));
        $filteredGrouped = $grouped;
        $filteredByItem = $groupedByItem;
        $filteredRows = $enrichedRows;

        if ($search !== '') {
            $filteredGrouped = $filteredGrouped->filter(function ($spkItem) use ($search) {
                $matchSpk = str_contains(strtolower($spkItem['spk_code']), $search);
                $matchItem = str_contains(strtolower($spkItem['item_code']), $search);
                $matchId = collect($spkItem['ids'])->contains(fn ($id) => str_contains((string) $id, $search));

                return $matchSpk || $matchItem || $matchId;
            });

            $filteredByItem = $filteredByItem->filter(function ($it) use ($search) {
                $matchItem = str_contains(strtolower($it['item_code']), $search);
                $matchSpk = str_contains(strtolower($it['spk_list_str']), $search);
                $matchId = collect($it['ids'])->contains(fn ($id) => str_contains((string) $id, $search));

                return $matchItem || $matchSpk || $matchId;
            });

            $filteredRows = $filteredRows->filter(function ($row) use ($search) {
                return str_contains(strtolower($row->spk_code), $search)
                    || str_contains(strtolower($row->item_code), $search)
                    || str_contains((string) $row->id, $search);
            });
        }

        // Apply Status filter
        if ($this->status === 'sent') {
            $filteredGrouped = $filteredGrouped->filter(fn ($item) => $item['status'] === 'sent');
            $filteredByItem = $filteredByItem->filter(fn ($item) => $item['status'] === 'sent');
            $filteredRows = $filteredRows->filter(fn ($row) => $row->sap_sent === 1);
        } elseif ($this->status === 'pending') {
            $filteredGrouped = $filteredGrouped->filter(fn ($item) => in_array($item['status'], ['pending', 'partial', 'failed']));
            $filteredByItem = $filteredByItem->filter(fn ($item) => in_array($item['status'], ['pending', 'partial', 'failed']));
            $filteredRows = $filteredRows->filter(fn ($row) => $row->sap_sent !== 1);
        }

        return [
            'target_date' => $targetDate,
            'stats' => $stats,
            'by_spk' => $filteredGrouped->values()->all(),
            'by_item' => $filteredByItem->values()->all(),
            'by_id' => $filteredRows->values()->all(),
            'all_by_id' => $enrichedRows->values()->all(),
            'all_by_item' => $groupedByItem->values()->all(),
        ];
    }

    public function updatedSapFile(): void
    {
        $this->verifyError = '';
        if (! $this->sapFile) {
            return;
        }

        $this->validate([
            'sapFile' => 'file|mimes:xlsx,xls,csv,txt,tsv|max:10240',
        ]);

        try {
            $path = $this->sapFile->getRealPath();
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false);

            $parsed = $this->extractSapRowsFromMatrix($rows);
            if (empty($parsed)) {
                $this->verifyError = 'Tidak ditemukan baris data SAP yang valid di file tersebut. Pastikan kolom Quantity dan Remarks (MES ID) ada.';
                $this->sapParsedRows = [];
                $this->hasVerified = false;

                return;
            }

            $this->sapParsedRows = $parsed;
            $this->hasVerified = true;
            $this->viewMode = 'verify';
        } catch (\Throwable $e) {
            $this->verifyError = 'Gagal membaca file SAP: ' . $e->getMessage();
        }
    }

    public function runSapVerification(): void
    {
        $this->verifyError = '';
        $text = trim($this->sapRawText);

        if ($text === '') {
            if (! empty($this->sapParsedRows)) {
                $this->hasVerified = true;

                return;
            }
            $this->verifyError = 'Silakan paste data tabel dari SAP atau upload file Excel/CSV terlebih dahulu.';
            $this->hasVerified = false;

            return;
        }

        $lines = preg_split('/\r\n|\r|\n/', $text);
        $matrix = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            if (str_contains($line, "\t")) {
                $matrix[] = array_map('trim', explode("\t", $line));
            } elseif (substr_count($line, ';') >= 2) {
                $matrix[] = array_map('trim', str_getcsv($line, ';'));
            } else {
                $matrix[] = array_map('trim', str_getcsv($line, ','));
            }
        }

        $parsed = $this->extractSapRowsFromMatrix($matrix);
        if (empty($parsed)) {
            $this->verifyError = 'Data tidak dapat dikenali. Pastikan baris berisi kolom Quantity dan Remarks (contoh: "Created from SPK 26037184 - MES ID: 579758").';
            $this->sapParsedRows = [];
            $this->hasVerified = false;

            return;
        }

        $this->sapParsedRows = $parsed;
        $this->hasVerified = true;
    }

    public function clearSapVerification(): void
    {
        $this->sapRawText = '';
        $this->sapFile = null;
        $this->sapParsedRows = [];
        $this->verifyError = '';
        $this->hasVerified = false;
        $this->verifyFilter = 'all';
    }

    /**
     * Extract structured SAP rows from a 2D array (from paste or Excel/CSV).
     */
    protected function extractSapRowsFromMatrix(array $matrix): array
    {
        if (empty($matrix)) {
            return [];
        }

        $headerMap = null;
        $results = [];

        foreach ($matrix as $row) {
            if (! is_array($row) || count(array_filter($row, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }

            // Detect header row
            $joinedLower = strtolower(implode(' ', array_map(fn ($c) => (string) $c, $row)));
            if ($headerMap === null && (str_contains($joinedLower, 'remarks') || str_contains($joinedLower, 'quantity') || str_contains($joinedLower, 'total qty') || str_contains($joinedLower, 'item no') || str_contains($joinedLower, 'document number'))) {
                $headerMap = [];
                foreach ($row as $idx => $colName) {
                    $key = strtolower(trim((string) $colName));
                    if (str_contains($key, 'document') && str_contains($key, 'num')) {
                        $headerMap['doc_num'] = $idx;
                    } elseif (str_contains($key, 'item') && (str_contains($key, 'no') || str_contains($key, 'code'))) {
                        $headerMap['item_code'] = $idx;
                    } elseif (str_contains($key, 'qty') || str_contains($key, 'quantity')) {
                        $headerMap['qty'] = $idx;
                    } elseif (str_contains($key, 'warehouse')) {
                        $headerMap['warehouse'] = $idx;
                    } elseif (str_contains($key, 'remark')) {
                        $headerMap['remarks'] = $idx;
                    }
                }

                continue;
            }

            $parsed = $this->parseSapRow($row, $headerMap);
            if ($parsed !== null) {
                $results[] = $parsed;
            }
        }

        return $results;
    }

    protected function parseSapRow(array $row, ?array $headerMap): ?array
    {
        $cells = array_values(array_map(fn ($c) => trim((string) $c), $row));

        // 1. Extract MES ID & SPK from remarks (scan header-mapped column first, else any cell)
        $remarks = '';
        $mesId = null;
        $spkCode = '';

        if ($headerMap !== null && isset($headerMap['remarks'], $cells[$headerMap['remarks']])) {
            $remarks = $cells[$headerMap['remarks']];
        } else {
            foreach ($cells as $c) {
                if (preg_match('/MES\s*ID\s*[:#]?\s*\d+/i', $c) || preg_match('/SPK\s*[:#]?\s*[A-Za-z0-9\-_.]+/i', $c)) {
                    $remarks = $c;
                    break;
                }
            }
        }

        if ($remarks !== '' && preg_match('/MES\s*ID\s*[:#]?\s*(\d+)/i', $remarks, $m)) {
            $mesId = (int) $m[1];
        }
        if ($remarks !== '' && preg_match('/SPK\s*[:#]?\s*([A-Za-z0-9\-_.]+)/i', $remarks, $m)) {
            $spkCode = $m[1];
        }

        // 2. Extract Warehouse (FFI / KRFFI / etc.)
        $warehouse = '';
        if ($headerMap !== null && isset($headerMap['warehouse'], $cells[$headerMap['warehouse']])) {
            $warehouse = strtoupper($cells[$headerMap['warehouse']]);
        } else {
            foreach ($cells as $c) {
                $up = strtoupper($c);
                if (in_array($up, ['FFI', 'KRFFI', 'FG', 'KRFG', 'RJCT', 'KRRJCT'], true)) {
                    $warehouse = $up;
                    break;
                }
            }
        }

        // 3. Extract Quantity
        $qty = null;
        if ($headerMap !== null && isset($headerMap['qty'], $cells[$headerMap['qty']])) {
            $qty = $this->parseSapNumeric($cells[$headerMap['qty']]);
        } else {
            // Look right before warehouse cell if warehouse was found
            $whIdx = $warehouse !== '' ? array_search($warehouse, array_map('strtoupper', $cells), true) : false;
            if ($whIdx !== false && $whIdx > 0) {
                $qty = $this->parseSapNumeric($cells[$whIdx - 1]);
            }
            // Fallback: look for decimal formatted number like 7.00000 or 14.0000
            if ($qty === null) {
                foreach ($cells as $c) {
                    if (preg_match('/^\d[\d,]*\.\d{2,}$/', $c)) {
                        $qty = $this->parseSapNumeric($c);
                        break;
                    }
                }
            }
        }

        if ($mesId === null && $qty === null) {
            return null;
        }

        // 4. Document Number & Item Code
        $docNum = '';
        if ($headerMap !== null && isset($headerMap['doc_num'], $cells[$headerMap['doc_num']])) {
            $docNum = $cells[$headerMap['doc_num']];
        } elseif (count($cells) >= 2 && preg_match('/^\d{6,12}$/', $cells[1])) {
            $docNum = $cells[1];
        } elseif (count($cells) >= 1 && preg_match('/^\d{6,12}$/', $cells[0])) {
            $docNum = $cells[0];
        }

        $itemCode = '';
        if ($headerMap !== null && isset($headerMap['item_code'], $cells[$headerMap['item_code']])) {
            $itemCode = $cells[$headerMap['item_code']];
        } elseif (count($cells) >= 5 && preg_match('/^\d{2}\.\d{2}\.\d{2,4}$/', $cells[2] ?? '')) {
            // Standard SAP detail export: # | DocNum | PostingDate | ValueDate | ItemNo
            $itemCode = $cells[4] ?? '';
        } elseif (count($cells) >= 4 && preg_match('/^\d{2}\.\d{2}\.\d{2,4}$/', $cells[1] ?? '')) {
            // SAP summary export: # | PostingDate | ItemNo | Description | Total QTY | Warehouse
            $itemCode = $cells[2] ?? '';
        } elseif (count($cells) >= 3 && preg_match('/^\d{2}\.\d{2}\.\d{2,4}$/', $cells[0] ?? '')) {
            // SAP summary export without #: PostingDate | ItemNo | Description | Total QTY | Warehouse
            $itemCode = $cells[1] ?? '';
        }

        return [
            'mes_id' => $mesId,
            'spk_code' => $spkCode,
            'item_code' => $itemCode,
            'warehouse' => $warehouse,
            'quantity' => $qty ?? 0.0,
            'doc_num' => $docNum,
            'remarks' => $remarks,
        ];
    }

    private function parseSapNumeric(string $raw): ?float
    {
        $clean = trim($raw);
        if ($clean === '') {
            return null;
        }

        // Handle "1,250.00000" vs "1.250,00" vs "7.00000"
        if (preg_match('/^\d{1,3}(\.\d{3})+,\d+$/', $clean)) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        } else {
            $clean = str_replace(',', '', $clean);
        }

        return is_numeric($clean) ? (float) $clean : null;
    }

    public function getVerificationResultProperty(): array
    {
        if (! $this->hasVerified || empty($this->sapParsedRows)) {
            return [
                'match_mode' => 'id',
                'rows' => [],
                'no_id_rows' => [],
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

        $hasAnyMesId = collect($this->sapParsedRows)->contains(fn ($r) => $r['mes_id'] !== null);
        $effectiveMode = $this->verifyMatchBy === 'auto'
            ? ($hasAnyMesId ? 'id' : 'item')
            : $this->verifyMatchBy;

        if ($effectiveMode === 'item') {
            return $this->reconcileByItem();
        }

        $summaryData = $this->summaryData;
        $mesRows = collect($summaryData['all_by_id'] ?? [])->keyBy('id');

        // Group SAP rows by MES ID
        $sapGrouped = [];
        $noIdRows = [];
        foreach ($this->sapParsedRows as $sr) {
            if ($this->warehouse !== '' && $sr['warehouse'] !== '' && $sr['warehouse'] !== $this->warehouse) {
                continue;
            }
            if ($sr['mes_id'] === null) {
                $noIdRows[] = $sr;
                continue;
            }
            $id = (int) $sr['mes_id'];
            if (! isset($sapGrouped[$id])) {
                $sapGrouped[$id] = [
                    'mes_id' => $id,
                    'spk_code' => $sr['spk_code'],
                    'item_code' => $sr['item_code'],
                    'warehouse' => $sr['warehouse'],
                    'sap_qty' => 0.0,
                    'doc_nums' => [],
                ];
            }
            $sapGrouped[$id]['sap_qty'] += (float) $sr['quantity'];
            if ($sr['doc_num'] !== '') {
                $sapGrouped[$id]['doc_nums'][] = $sr['doc_num'];
            }
        }

        $allIds = collect($mesRows->keys())->merge(array_keys($sapGrouped))->unique()->sort()->values();

        // Lookup dates for MES IDs found in SAP but not in selected date
        $onlySapIds = array_values(array_diff(array_keys($sapGrouped), $mesRows->keys()->toArray()));
        $otherDatesMap = ! empty($onlySapIds)
            ? DB::table('production_summary')->whereIn('id', $onlySapIds)->pluck('created_date', 'id')->toArray()
            : [];

        $reconciled = [];
        $stats = [
            'mes_total_qty' => 0,
            'sap_total_qty' => 0.0,
            'diff_total_qty' => 0.0,
            'match_count' => 0,
            'mismatch_count' => 0,
            'only_mes_count' => 0,
            'only_sap_count' => 0,
        ];

        foreach ($allIds as $id) {
            $mes = $mesRows->get($id);
            $sap = $sapGrouped[$id] ?? null;

            $mesQty = $mes ? (int) $mes->total_quantity : null;
            $sapQty = $sap ? (float) $sap['sap_qty'] : null;

            if ($mes !== null) {
                $stats['mes_total_qty'] += $mesQty;
            }
            if ($sap !== null) {
                $stats['sap_total_qty'] += $sapQty;
            }

            if ($mes !== null && $sap !== null) {
                $diff = $sapQty - $mesQty;
                if (abs($diff) < 0.0001) {
                    $status = 'match';
                    $statusLabel = 'Cocok';
                    $stats['match_count']++;
                } else {
                    $status = 'mismatch';
                    $statusLabel = 'Selisih Qty';
                    $stats['mismatch_count']++;
                }
            } elseif ($mes !== null) {
                $diff = -$mesQty;
                $status = 'only_mes';
                $statusLabel = $mes->sap_sent === 1 ? 'Terkirim di MES, Tidak Ada di SAP' : 'Belum Terkirim di MES';
                $stats['only_mes_count']++;
            } else {
                $diff = $sapQty;
                $status = 'only_sap';
                $otherDate = $otherDatesMap[$id] ?? null;
                $statusLabel = $otherDate
                    ? 'Ada di SAP (MES Tgl ' . Carbon::parse($otherDate)->format('d/m/Y') . ')'
                    : 'Hanya di SAP (ID Tidak Ditemukan)';
                $stats['only_sap_count']++;
            }

            $reconciled[] = [
                'mes_id' => $id,
                'spk_code' => $mes ? $mes->spk_code : ($sap['spk_code'] ?: '—'),
                'item_code' => $mes ? $mes->item_code : ($sap['item_code'] ?: '—'),
                'warehouse' => $mes ? $mes->warehouse : ($sap['warehouse'] ?: '—'),
                'mes_qty' => $mesQty,
                'sap_qty' => $sapQty,
                'diff' => $diff,
                'mes_sap_sent' => $mes ? $mes->sap_sent : null,
                'doc_nums_str' => $sap && ! empty($sap['doc_nums']) ? implode(', ', array_unique($sap['doc_nums'])) : '—',
                'status' => $status,
                'status_label' => $statusLabel,
            ];
        }

        $stats['diff_total_qty'] = $stats['sap_total_qty'] - $stats['mes_total_qty'];

        // Apply verifyFilter & search
        $search = strtolower(trim($this->search));
        $filtered = collect($reconciled)->filter(function ($r) use ($search) {
            if ($this->verifyFilter === 'issues' && $r['status'] === 'match') {
                return false;
            }
            if (in_array($this->verifyFilter, ['match', 'mismatch', 'only_mes', 'only_sap'], true) && $r['status'] !== $this->verifyFilter) {
                return false;
            }
            if ($search !== '') {
                return str_contains(strtolower($r['spk_code']), $search)
                    || str_contains(strtolower($r['item_code']), $search)
                    || str_contains((string) $r['mes_id'], $search)
                    || str_contains(strtolower($r['doc_nums_str']), $search);
            }

            return true;
        })->values()->all();

        return [
            'match_mode' => 'id',
            'rows' => $filtered,
            'no_id_rows' => $noIdRows,
            'stats' => $stats,
        ];
    }

    protected function reconcileByItem(): array
    {
        $summaryData = $this->summaryData;
        $mesItems = collect($summaryData['all_by_item'] ?? [])
            ->keyBy(fn ($it) => strtoupper(trim($it['item_code'])) . '|' . strtoupper(trim($it['warehouse'])));

        $sapGrouped = [];
        foreach ($this->sapParsedRows as $sr) {
            if ($this->warehouse !== '' && $sr['warehouse'] !== '' && $sr['warehouse'] !== $this->warehouse) {
                continue;
            }
            $ic = strtoupper(trim((string) $sr['item_code']));
            if ($ic === '') {
                continue;
            }
            $wh = strtoupper(trim((string) $sr['warehouse']));
            $key = $ic . '|' . $wh;

            if (! isset($sapGrouped[$key])) {
                $sapGrouped[$key] = [
                    'item_code' => trim((string) $sr['item_code']),
                    'warehouse' => $wh ?: '—',
                    'sap_qty' => 0.0,
                    'doc_nums' => [],
                ];
            }
            $sapGrouped[$key]['sap_qty'] += (float) $sr['quantity'];
            if ($sr['doc_num'] !== '') {
                $sapGrouped[$key]['doc_nums'][] = $sr['doc_num'];
            }
        }

        $allKeys = collect($mesItems->keys())->merge(array_keys($sapGrouped))->unique()->sort()->values();

        $reconciled = [];
        $stats = [
            'mes_total_qty' => 0,
            'sap_total_qty' => 0.0,
            'diff_total_qty' => 0.0,
            'match_count' => 0,
            'mismatch_count' => 0,
            'only_mes_count' => 0,
            'only_sap_count' => 0,
        ];

        foreach ($allKeys as $key) {
            $mes = $mesItems->get($key);
            $sap = $sapGrouped[$key] ?? null;

            $mesQty = $mes ? (int) $mes['total_quantity'] : null;
            $sapQty = $sap ? (float) $sap['sap_qty'] : null;

            if ($mes !== null) {
                $stats['mes_total_qty'] += $mesQty;
            }
            if ($sap !== null) {
                $stats['sap_total_qty'] += $sapQty;
            }

            if ($mes !== null && $sap !== null) {
                $diff = $sapQty - $mesQty;
                if (abs($diff) < 0.0001) {
                    $status = 'match';
                    $statusLabel = 'Cocok';
                    $stats['match_count']++;
                } else {
                    $status = 'mismatch';
                    $statusLabel = 'Selisih Qty';
                    $stats['mismatch_count']++;
                }
            } elseif ($mes !== null) {
                $diff = -$mesQty;
                $status = 'only_mes';
                $statusLabel = $mes['status'] === 'sent' ? 'Terkirim di MES, Tidak Ada di SAP' : 'Belum Terkirim di MES';
                $stats['only_mes_count']++;
            } else {
                $diff = $sapQty;
                $status = 'only_sap';
                $statusLabel = 'Hanya di SAP (Tidak Ada di MES Tgl Ini)';
                $stats['only_sap_count']++;
            }

            $reconciled[] = [
                'mes_id' => null,
                'spk_code' => $mes ? $mes['spk_list_str'] : '—',
                'item_code' => $mes ? $mes['item_code'] : ($sap['item_code'] ?? '—'),
                'warehouse' => $mes ? $mes['warehouse'] : ($sap['warehouse'] ?? '—'),
                'mes_qty' => $mesQty,
                'sap_qty' => $sapQty,
                'diff' => $diff,
                'mes_sap_sent' => null,
                'doc_nums_str' => $sap && ! empty($sap['doc_nums']) ? implode(', ', array_unique($sap['doc_nums'])) : '—',
                'status' => $status,
                'status_label' => $statusLabel,
            ];
        }

        $stats['diff_total_qty'] = $stats['sap_total_qty'] - $stats['mes_total_qty'];

        $search = strtolower(trim($this->search));
        $filtered = collect($reconciled)->filter(function ($r) use ($search) {
            if ($this->verifyFilter === 'issues' && $r['status'] === 'match') {
                return false;
            }
            if (in_array($this->verifyFilter, ['match', 'mismatch', 'only_mes', 'only_sap'], true) && $r['status'] !== $this->verifyFilter) {
                return false;
            }
            if ($search !== '') {
                return str_contains(strtolower($r['spk_code']), $search)
                    || str_contains(strtolower($r['item_code']), $search);
            }

            return true;
        })->values()->all();

        return [
            'match_mode' => 'item',
            'rows' => $filtered,
            'no_id_rows' => [],
            'stats' => $stats,
        ];
    }

    public function render()
    {
        return view('livewire.receipt-production-daily-summary', [
            'summaryData' => $this->summaryData,
            'verificationResult' => $this->verificationResult,
        ]);
    }
}
