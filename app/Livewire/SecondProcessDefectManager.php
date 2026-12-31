<?php

namespace App\Livewire;

use App\Livewire\Concerns\ChecksSidebarWrites;
use App\Models\SecondProcessDefectAlias;
use App\Models\SecondProcessDefectCatalog;
use App\Models\SecondProcessNgHourlyDetail;
use App\Models\SecondProcessNgRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecondProcessDefectManager extends Component
{
    use ChecksSidebarWrites;

    use WithPagination;

    public string $search = '';

    public string $unmappedSearch = '';

    // Create Catalog form
    public string $newCatalogName = '';

    public string $newCatalogDescription = '';

    // Create Alias modal/form
    public ?int $selectedCatalogId = null;

    public string $newAliasInput = '';

    // Combine Catalog modal/form
    public ?int $combineSourceId = null;

    public ?int $combineTargetId = null;

    /** @var array<string, mixed>|null */
    public ?array $combineCompletedSummary = null;

    // Flash message
    public ?string $statusMessage = null;

    public string $statusType = 'success'; // success, error, info

    public int $statusCounter = 0;

    protected $queryString = [
        'search' => ['except' => ''],
    ];

    public function mount(): void
    {
        $this->authorizeAccess();
    }

    protected function authorizeAccess(): void
    {
        Gate::authorize('second-process-defects');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function createCatalog(): void
    {
        $this->authorizeSidebarWrite('second-process.defect-manager');

        $this->authorizeAccess();

        $this->validate([
            'newCatalogName' => 'required|string|min:2|max:100',
            'newCatalogDescription' => 'nullable|string|max:255',
        ]);

        $name = strtoupper(trim($this->newCatalogName));

        if (SecondProcessDefectCatalog::where('name', $name)->exists()) {
            $this->addError('newCatalogName', "Defect '{$name}' sudah ada di katalog.");

            return;
        }

        // Also ensure it's not already registered as an alias
        if (SecondProcessDefectAlias::where('alias', $name)->exists()) {
            $this->addError('newCatalogName', "Nama '{$name}' sudah terdaftar sebagai alias.");

            return;
        }

        SecondProcessDefectCatalog::create([
            'name' => $name,
            'description' => $this->newCatalogDescription ? trim($this->newCatalogDescription) : null,
            'is_active' => true,
        ]);

        $this->newCatalogName = '';
        $this->newCatalogDescription = '';
        $this->notify("Defect standar '{$name}' berhasil ditambahkan ke katalog.", 'success');
    }

    public function toggleCatalogActive(int $catalogId): void
    {
        $this->authorizeSidebarWrite('second-process.defect-manager');

        $this->authorizeAccess();

        $catalog = SecondProcessDefectCatalog::find($catalogId);
        if ($catalog) {
            $catalog->is_active = ! $catalog->is_active;
            $catalog->save();
            $this->notify("Status defect '{$catalog->name}' diubah menjadi " . ($catalog->is_active ? 'AKTIF' : 'NONAKTIF') . '.', 'info');
        }
    }

    public function deleteCatalog(int $catalogId): void
    {
        $this->authorizeSidebarWrite('second-process.defect-manager');

        $this->authorizeAccess();

        $catalog = SecondProcessDefectCatalog::find($catalogId);
        if ($catalog) {
            $name = $catalog->name;
            $catalog->delete();

            if ($this->selectedCatalogId === $catalogId) {
                $this->closeAddAliasModal();
            }
            if ($this->combineSourceId === $catalogId || $this->combineTargetId === $catalogId) {
                $this->closeCombineModal();
            }

            $this->notify("Defect standar '{$name}' dan seluruh aliasnya berhasil dihapus.", 'info');
        }
    }

    public function openAddAliasModal(int $catalogId): void
    {
        $this->authorizeAccess();
        $this->resetValidation();

        $catalog = SecondProcessDefectCatalog::find($catalogId);
        if (! $catalog) {
            $this->notify('Katalog defect tidak ditemukan.', 'error');

            return;
        }

        $this->selectedCatalogId = $catalog->id;
        $this->newAliasInput = '';
    }

    public function closeAddAliasModal(): void
    {
        $this->selectedCatalogId = null;
        $this->newAliasInput = '';
        $this->resetValidation('newAliasInput');
    }

    public function addAlias(): void
    {
        $this->authorizeSidebarWrite('second-process.defect-manager');

        $this->authorizeAccess();

        $this->validate([
            'selectedCatalogId' => 'required|exists:second_process_defect_catalogs,id',
            'newAliasInput' => 'required|string|min:2|max:100',
        ]);

        $catalog = SecondProcessDefectCatalog::findOrFail($this->selectedCatalogId);
        $alias = strtoupper(trim($this->newAliasInput));

        if ($alias === $catalog->name) {
            $this->addError('newAliasInput', "Alias tidak boleh sama persis dengan nama standar '{$catalog->name}'.");

            return;
        }

        if (SecondProcessDefectCatalog::where('name', $alias)->exists()) {
            $this->addError('newAliasInput', "Nama '{$alias}' sudah digunakan sebagai nama defect standar lain.");

            return;
        }

        if (SecondProcessDefectAlias::where('alias', $alias)->exists()) {
            $this->addError('newAliasInput', "Alias '{$alias}' sudah terdaftar.");

            return;
        }

        SecondProcessDefectAlias::create([
            'defect_catalog_id' => $catalog->id,
            'alias' => $alias,
        ]);

        $this->newAliasInput = '';
        $this->closeAddAliasModal();
        $this->notify("Alias '{$alias}' berhasil ditautkan ke '{$catalog->name}'.", 'success');
    }

    public function removeAlias(int $aliasId): void
    {
        $this->authorizeSidebarWrite('second-process.defect-manager');

        $this->authorizeAccess();

        $alias = SecondProcessDefectAlias::find($aliasId);
        if ($alias) {
            $aliasName = $alias->alias;
            $alias->delete();
            $this->notify("Alias '{$aliasName}' berhasil dihapus.", 'info');
        }
    }

    public function openCombineModal(int $catalogId): void
    {
        $this->authorizeAccess();
        $this->resetValidation();
        $this->combineCompletedSummary = null;

        $catalog = SecondProcessDefectCatalog::find($catalogId);
        if (! $catalog) {
            $this->notify('Katalog defect asal tidak ditemukan.', 'error');

            return;
        }

        $this->combineSourceId = $catalog->id;
        $this->combineTargetId = null;
    }

    public function closeCombineModal(): void
    {
        $this->combineSourceId = null;
        $this->combineTargetId = null;
        $this->combineCompletedSummary = null;
        $this->resetValidation(['combineSourceId', 'combineTargetId']);
    }

    public function combineCatalogs(bool $keepModalOpen = false): bool
    {
        $this->authorizeSidebarWrite('second-process.defect-manager');

        $this->authorizeAccess();

        $this->validate([
            'combineSourceId' => 'required|integer|exists:second_process_defect_catalogs,id',
            'combineTargetId' => 'required|integer|exists:second_process_defect_catalogs,id|different:combineSourceId',
        ], [
            'combineTargetId.required' => 'Pilih katalog tujuan terlebih dahulu.',
            'combineTargetId.different' => 'Katalog tujuan harus berbeda dari katalog asal.',
        ]);

        try {
            $sourceId = $this->combineSourceId;
            $result = DB::transaction(function (): array {
                $locked = SecondProcessDefectCatalog::with('aliases')
                    ->whereIn('id', [$this->combineSourceId, $this->combineTargetId])
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $source = $locked->get($this->combineSourceId);
                $target = $locked->get($this->combineTargetId);

                if (! $source || ! $target) {
                    throw new \RuntimeException('Katalog asal atau tujuan tidak ditemukan.');
                }

                $sourceName = strtoupper(trim((string) $source->name));
                $targetName = strtoupper(trim((string) $target->name));
                $sourceIsActive = (bool) $source->is_active;
                $sourceAliasCount = $source->aliases->count();
                $sourceRecordCount = (int) SecondProcessNgRecord::where('ng_name', $source->name)->count();

                $targetAliasLookup = $target->aliases
                    ->mapWithKeys(fn (SecondProcessDefectAlias $a) => [strtoupper(trim($a->alias)) => true])
                    ->all();

                $namesToMigrate = [$sourceName];
                $movedAliases = 0;

                foreach ($source->aliases as $alias) {
                    $cleanAlias = strtoupper(trim((string) $alias->alias));
                    $namesToMigrate[] = $cleanAlias;

                    if ($cleanAlias === $targetName || isset($targetAliasLookup[$cleanAlias])) {
                        $alias->delete();
                        continue;
                    }

                    $alias->defect_catalog_id = $target->id;
                    $alias->save();
                    $targetAliasLookup[$cleanAlias] = true;
                    $movedAliases++;
                }

                if (
                    $sourceName !== ''
                    && $sourceName !== $targetName
                    && ! isset($targetAliasLookup[$sourceName])
                    && ! SecondProcessDefectAlias::where('alias', $sourceName)->exists()
                ) {
                    SecondProcessDefectAlias::create([
                        'defect_catalog_id' => $target->id,
                        'alias' => $sourceName,
                    ]);
                    $movedAliases++;
                }

                if (trim((string) $target->description) === '' && trim((string) $source->description) !== '') {
                    $target->description = trim((string) $source->description);
                    $target->save();
                }

                $updatedRecords = $this->migrateNgRecordsToCanonical($namesToMigrate, $target->name);

                $source->delete();

                return [
                    'sourceName' => $sourceName,
                    'sourceIsActive' => $sourceIsActive,
                    'sourceAliasCount' => $sourceAliasCount,
                    'sourceRecordCount' => $sourceRecordCount,
                    'targetName' => $target->name,
                    'movedAliases' => $movedAliases,
                    'updatedRecords' => $updatedRecords,
                ];
            });

            if ($keepModalOpen) {
                $this->combineCompletedSummary = array_merge($result, [
                    'sourceId' => $sourceId,
                ]);
                $this->combineSourceId = null;
                $this->combineTargetId = null;
            } else {
                $this->closeCombineModal();
            }

            $this->notify(
                "Katalog '{$result['sourceName']}' digabung ke '{$result['targetName']}' ({$result['movedAliases']} alias ditautkan, {$result['updatedRecords']} record NG diperbarui).",
                'success'
            );

            return true;
        } catch (\Throwable $e) {
            Log::error('Failed combining second process defect catalogs', [
                'source_id' => $this->combineSourceId,
                'target_id' => $this->combineTargetId,
                'error' => $e->getMessage(),
            ]);
            $this->notify('Gagal menggabungkan katalog defect. Silakan coba lagi.', 'error');

            return false;
        }
    }

    public function exportCsv(): StreamedResponse
    {
        $this->authorizeAccess();

        $catalogs = $this->buildCatalogQuery()->get();
        $recordCounts = $this->loadRecordCounts($catalogs->pluck('name')->all());
        $filename = 'second-process-defect-catalog-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($catalogs, $recordCounts): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ID',
                'Nama Standar',
                'Deskripsi',
                'Status',
                'Daftar Alias',
                'Jumlah Alias',
                'Jumlah Record DB',
                'Diperbarui Pada',
            ]);

            foreach ($catalogs as $catalog) {
                $aliasList = $catalog->aliases
                    ->pluck('alias')
                    ->map(fn ($alias) => trim((string) $alias))
                    ->filter()
                    ->values();

                fputcsv($out, [
                    $catalog->id,
                    $this->csvSafe($catalog->name),
                    $this->csvSafe($catalog->description ?? ''),
                    $catalog->is_active ? 'Aktif' : 'Nonaktif',
                    $this->csvSafe($aliasList->implode('; ')),
                    $aliasList->count(),
                    (int) ($recordCounts[$catalog->name] ?? 0),
                    $catalog->updated_at ? $catalog->updated_at->format('Y-m-d H:i:s') : '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function assignUnmappedToCatalog(string $rawName, int $catalogId): void
    {
        $this->authorizeSidebarWrite('second-process.defect-manager');

        $this->authorizeAccess();

        $clean = strtoupper(trim($rawName));
        $catalog = SecondProcessDefectCatalog::findOrFail($catalogId);

        try {
            $updated = DB::transaction(function () use ($clean, $rawName, $catalog): int {
                if (
                    $clean !== ''
                    && $clean !== $catalog->name
                    && ! SecondProcessDefectCatalog::where('name', $clean)->exists()
                    && ! SecondProcessDefectAlias::where('alias', $clean)->exists()
                ) {
                    SecondProcessDefectAlias::create([
                        'defect_catalog_id' => $catalog->id,
                        'alias' => $clean,
                    ]);
                }

                return $this->migrateNgRecordsToCanonical([$rawName], $catalog->name, exactOnly: true);
            });

            $this->notify("Variasi '{$rawName}' berhasil dipetakan ke '{$catalog->name}' ({$updated} record diperbarui).", 'success');
        } catch (\Throwable $e) {
            Log::error('Failed mapping unmapped second process defect', [
                'raw_name' => $rawName,
                'catalog_id' => $catalogId,
                'error' => $e->getMessage(),
            ]);
            $this->notify('Gagal memetakan variasi defect.', 'error');
        }
    }

    public function promoteUnmappedToCatalog(string $rawName): void
    {
        $this->authorizeSidebarWrite('second-process.defect-manager');

        $this->authorizeAccess();

        $clean = strtoupper(trim($rawName));
        if ($clean === '') {
            $this->notify('Nama variasi defect tidak valid.', 'error');

            return;
        }

        try {
            $updated = DB::transaction(function () use ($clean, $rawName): int {
                $catalog = SecondProcessDefectCatalog::firstOrCreate(
                    ['name' => $clean],
                    ['is_active' => true, 'description' => 'Dipromosikan dari variasi produksi']
                );

                return $this->migrateNgRecordsToCanonical([$rawName], $catalog->name, exactOnly: true);
            });

            $this->notify("'{$clean}' berhasil dipromosikan menjadi defect standar baru ({$updated} record diperbarui).", 'success');
        } catch (\Throwable $e) {
            Log::error('Failed promoting unmapped second process defect', [
                'raw_name' => $rawName,
                'error' => $e->getMessage(),
            ]);
            $this->notify('Gagal mempromosikan variasi defect.', 'error');
        }
    }

    public function standardizeBacklog(): void
    {
        $this->authorizeSidebarWrite('second-process.defect-manager');

        $this->authorizeAccess();

        $aliases = SecondProcessDefectAlias::with('catalog')->get();
        $aliasMap = [];
        foreach ($aliases as $item) {
            if ($item->catalog) {
                $aliasMap[strtoupper(trim($item->alias))] = $item->catalog->name;
            }
        }

        $canonicalNames = SecondProcessDefectCatalog::pluck('name')->map(fn ($n) => strtoupper(trim($n)))->toArray();
        $canonicalLookup = array_flip($canonicalNames);

        $distinctNames = SecondProcessNgRecord::selectRaw('ng_name, COUNT(*) as cnt')
            ->groupBy('ng_name')
            ->pluck('cnt', 'ng_name')
            ->toArray();

        $groupedByTarget = [];
        foreach ($distinctNames as $rawName => $count) {
            $upper = strtoupper(trim((string) $rawName));
            $target = null;

            if (isset($aliasMap[$upper])) {
                $target = $aliasMap[$upper];
            } elseif (isset($canonicalLookup[$upper]) && $rawName !== $upper) {
                $target = $upper;
            }

            if ($target !== null && $rawName !== $target) {
                $groupedByTarget[$target][] = (string) $rawName;
            }
        }

        if ($groupedByTarget === []) {
            SecondProcessDefectCatalog::markLastSynced();
            $this->notify('Semua record NG saat ini sudah standar sesuai katalog. Tidak ada perubahan yang diperlukan.', 'info');

            return;
        }

        try {
            $totalRecords = DB::transaction(function () use ($groupedByTarget): int {
                $updated = 0;
                foreach ($groupedByTarget as $targetName => $rawNames) {
                    $updated += $this->migrateNgRecordsToCanonical($rawNames, $targetName, exactOnly: true);
                }

                return $updated;
            });

            SecondProcessDefectCatalog::markLastSynced();
            $this->notify("Berhasil menstandarisasi {$totalRecords} record NG di seluruh database.", 'success');
        } catch (\Throwable $e) {
            Log::error('Failed standardizing second process NG backlog', ['error' => $e->getMessage()]);
            $this->notify('Gagal menjalankan standarisasi backlog.', 'error');
        }
    }

    protected function buildCatalogQuery(): Builder
    {
        $term = trim($this->search);

        return SecondProcessDefectCatalog::with(['aliases' => function ($q) {
            $q->orderBy('alias');
        }])
            ->when($term !== '', function ($q) use ($term) {
                $like = '%' . $term . '%';
                $q->where(function ($subQuery) use ($like) {
                    $subQuery->where('name', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhereHas('aliases', function ($aliasQuery) use ($like) {
                            $aliasQuery->where('alias', 'like', $like);
                        });
                });
            })
            ->orderBy('name');
    }

    /**
     * @param array<int, string> $catalogNames
     * @return array<string, int>
     */
    protected function loadRecordCounts(array $catalogNames): array
    {
        if ($catalogNames === []) {
            return [];
        }

        return SecondProcessNgRecord::whereIn('ng_name', $catalogNames)
            ->selectRaw('ng_name, COUNT(*) as cnt')
            ->groupBy('ng_name')
            ->pluck('cnt', 'ng_name')
            ->toArray();
    }

    /**
     * Migrate SecondProcessNgRecord rows matching any source name to the canonical target name.
     * Coalesces rows when the same report already has a record for the target name to avoid duplicates.
     *
     * @param array<int, string> $sourceNames
     */
    protected function migrateNgRecordsToCanonical(array $sourceNames, string $targetName, bool $exactOnly = false): int
    {
        $normalizedTargets = collect($sourceNames)
            ->map(fn ($name) => strtoupper(trim((string) $name)))
            ->filter()
            ->unique()
            ->values();

        if ($normalizedTargets->isEmpty()) {
            return 0;
        }

        if ($exactOnly) {
            $rawNamesToUpdate = collect($sourceNames)
                ->map(fn ($name) => (string) $name)
                ->filter(fn (string $name) => $name !== '' && $name !== $targetName)
                ->unique()
                ->values()
                ->all();
        } else {
            $lookup = array_flip($normalizedTargets->all());
            $rawNamesToUpdate = SecondProcessNgRecord::select('ng_name')
                ->distinct()
                ->pluck('ng_name')
                ->filter(function ($rawName) use ($lookup, $targetName): bool {
                    $str = (string) $rawName;
                    $upper = strtoupper(trim($str));

                    return isset($lookup[$upper]) && $str !== $targetName;
                })
                ->values()
                ->all();
        }

        if ($rawNamesToUpdate === []) {
            return 0;
        }

        $sourceRecords = SecondProcessNgRecord::with('hourlyDetails')
            ->whereIn('ng_name', $rawNamesToUpdate)
            ->orderBy('id')
            ->get();

        if ($sourceRecords->isEmpty()) {
            return 0;
        }

        $reportIds = $sourceRecords->pluck('report_id')->unique()->values()->all();
        $existingTargetsByReport = SecondProcessNgRecord::with('hourlyDetails')
            ->whereIn('report_id', $reportIds)
            ->where('ng_name', $targetName)
            ->get()
            ->keyBy('report_id');

        $migratedCount = 0;

        foreach ($sourceRecords as $record) {
            $targetRecord = $existingTargetsByReport->get($record->report_id);

            if (! $targetRecord) {
                $record->ng_name = $targetName;
                $record->save();
                $existingTargetsByReport->put($record->report_id, $record);
                $migratedCount++;

                continue;
            }

            $this->mergeNgRecordIntoTarget($record, $targetRecord);
            $migratedCount++;
        }

        return $migratedCount;
    }

    protected function mergeNgRecordIntoTarget(SecondProcessNgRecord $sourceRecord, SecondProcessNgRecord $targetRecord): void
    {
        $targetRecord->total_ng = (int) $targetRecord->total_ng + (int) $sourceRecord->total_ng;

        if ($targetRecord->ng_input_qty !== null || $sourceRecord->ng_input_qty !== null) {
            $targetRecord->ng_input_qty = (int) ($targetRecord->ng_input_qty ?? 0) + (int) ($sourceRecord->ng_input_qty ?? 0);
        }

        $targetInputItem = trim((string) ($targetRecord->ng_input_item ?? ''));
        $sourceInputItem = trim((string) ($sourceRecord->ng_input_item ?? ''));
        if ($sourceInputItem !== '') {
            $targetRecord->ng_input_item = $targetInputItem === ''
                ? $sourceInputItem
                : $targetInputItem . ' | ' . $sourceInputItem;
        }

        $targetRemark = trim((string) ($targetRecord->remark ?? ''));
        $sourceRemark = trim((string) ($sourceRecord->remark ?? ''));
        if ($sourceRemark !== '' && $sourceRemark !== $targetRemark) {
            $targetRecord->remark = $targetRemark === ''
                ? $sourceRemark
                : $targetRemark . ' | ' . $sourceRemark;
        }

        $targetRecord->save();

        foreach ($sourceRecord->hourlyDetails as $sourceDetail) {
            $existingDetail = $targetRecord->hourlyDetails->firstWhere('hour_ke', $sourceDetail->hour_ke);

            if ($existingDetail) {
                $existingDetail->qty = (int) $existingDetail->qty + (int) $sourceDetail->qty;
                $existingDetail->save();
            } else {
                $createdDetail = SecondProcessNgHourlyDetail::create([
                    'ng_record_id' => $targetRecord->id,
                    'hour_ke' => $sourceDetail->hour_ke,
                    'qty' => (int) $sourceDetail->qty,
                ]);
                $targetRecord->hourlyDetails->push($createdDetail);
            }
        }

        $sourceRecord->delete();
    }

    protected function csvSafe(mixed $value): string
    {
        $str = is_scalar($value) ? (string) $value : '';
        if ($str !== '' && preg_match('/^(?:[\t\r\n]|\s*[=+\-@])/', $str) === 1) {
            return "'" . $str;
        }

        return $str;
    }

    protected function notify(string $message, string $type = 'success'): void
    {
        $this->statusMessage = $message;
        $this->statusType = $type;
        $this->statusCounter++;
    }

    public function render()
    {
        // 1. Fetch unmapped defect variations from database
        $registeredCanonicals = SecondProcessDefectCatalog::pluck('name')->map(fn ($n) => strtoupper(trim($n)))->toArray();
        $registeredAliases = SecondProcessDefectAlias::pluck('alias')->map(fn ($a) => strtoupper(trim($a)))->toArray();
        $knownPool = array_flip(array_merge($registeredCanonicals, $registeredAliases));

        $allRawNames = SecondProcessNgRecord::selectRaw('ng_name, COUNT(*) as cnt')
            ->groupBy('ng_name')
            ->orderByDesc('cnt')
            ->get();

        $allUnmapped = [];
        $unmappedList = [];
        $unmappedTerm = strtoupper(trim($this->unmappedSearch));

        foreach ($allRawNames as $item) {
            $upper = strtoupper(trim((string) $item->ng_name));
            if (! isset($knownPool[$upper]) && $upper !== '') {
                $entry = [
                    'raw_name' => $item->ng_name,
                    'count' => $item->cnt,
                ];
                $allUnmapped[] = $entry;

                if ($unmappedTerm === '' || str_contains($upper, $unmappedTerm)) {
                    $unmappedList[] = $entry;
                }
            }
        }

        // 2. Fetch catalogs with alias relations and record counts
        $catalogs = $this->buildCatalogQuery()->paginate(15);
        $recordCounts = $this->loadRecordCounts($catalogs->pluck('name')->all());

        // All active catalogs for the unmapped assign dropdown
        $allCatalogs = SecondProcessDefectCatalog::where('is_active', true)->orderBy('name')->get();

        // Modal context data (resolved cleanly in PHP rather than inline Blade queries)
        $selectedCatalogForAlias = $this->selectedCatalogId
            ? SecondProcessDefectCatalog::find($this->selectedCatalogId)
            : null;

        $combineSourceCatalog = $this->combineSourceId
            ? SecondProcessDefectCatalog::with(['aliases' => fn ($q) => $q->orderBy('alias')])->find($this->combineSourceId)
            : null;

        $combineSourceRecordCount = $combineSourceCatalog
            ? (int) SecondProcessNgRecord::where('ng_name', $combineSourceCatalog->name)->count()
            : 0;

        $combineTargetOptions = $combineSourceCatalog
            ? SecondProcessDefectCatalog::where('id', '!=', $combineSourceCatalog->id)
                ->orderBy('name')
                ->get(['id', 'name', 'is_active'])
            : collect();

        return view('livewire.second-process-defect-manager', [
            'catalogs' => $catalogs,
            'unmappedList' => $unmappedList,
            'recordCounts' => $recordCounts,
            'allCatalogs' => $allCatalogs,
            'totalUnmappedCount' => count($allUnmapped),
            'selectedCatalogForAlias' => $selectedCatalogForAlias,
            'combineSourceCatalog' => $combineSourceCatalog,
            'combineSourceRecordCount' => $combineSourceRecordCount,
            'combineTargetOptions' => $combineTargetOptions,
            'lastSyncedAt' => SecondProcessDefectCatalog::lastSyncedAt(),
        ])->layout('layouts.app', ['title' => 'Master Defect Catalog & Alias Management - Second Process']);
    }
}
