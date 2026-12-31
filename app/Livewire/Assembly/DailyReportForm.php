<?php

namespace App\Livewire\Assembly;

use App\Livewire\Concerns\ChecksSidebarWrites;
use App\Models\AssemblyDailyReport;
use App\Models\AssemblyJobDowntime;
use App\Models\AssemblyJobHourlyOutput;
use App\Models\AssemblyJobManpower;
use App\Models\AssemblyJobMaterial;
use App\Models\AssemblyJobNgDetail;
use App\Models\AssemblyJobSetupCheck;
use App\Models\AssemblyLineOperator;
use App\Models\AssemblyReportJob;
use App\Models\MasterListItem;
use App\Models\SecondProcessDefectCatalog;
use App\Services\AssemblyReportCalculator;
use App\Services\AssemblyReportValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class DailyReportForm extends Component
{
    use ChecksSidebarWrites;

    public AssemblyDailyReport $report;

    public ?int $activeJobId = null;

    public string $activeTab = 'produksi'; // produksi, hourly, manpower, downtime, ng, materials, setup

    // Report header fields
    public ?int $editorId = null;

    public ?int $qcId = null;

    public string $reportNotes = '';

    // Add Job modal / drawer
    public bool $showAddJob = false;

    public string $partSearch = '';

    public array $partResults = [];

    public bool $partSelected = false;

    public bool $manualPartMode = false;

    public string $newPartNo = '';

    public string $newPartName = '';

    public string $newCustomerName = '';

    public string $newSpkNo = '';

    public ?int $newPlanQty = null;

    public ?int $newMpPlan = null;

    public bool $newIsParallel = false;

    // Active Job editable fields
    public string $jobSpkNo = '';

    public ?int $jobPlanQty = null;

    public ?int $jobMpPlan = null;

    public ?int $jobMpActual = null;

    public string $jobStartTime = '';

    public string $jobEndTime = '';

    public int $jobBreakMinutes = 0;

    public bool $jobIsParallel = false;

    public string $jobRemark = '';

    // Paint params (only for paint-enabled lines or toggle)
    public string $paintName = '';

    public string $paintThinner = '';

    public string $paintBatchNo = '';

    public string $paintExpDate = '';

    public string $paintViscosity = '';

    public string $paintQtyGr = '';

    public string $ovenTemp = '';

    // Hourly inputs: [hour_no => prod_qty]
    public array $hourlyInputs = [];

    public int $hourlyRowCount = 8;

    // Manpower picker
    public string $selectedStation = 'input';

    public ?int $selectedOperatorId = null;

    // Downtime form
    public string $dtCategory = 'machine';

    public ?int $dtMinutes = null;

    public string $dtReason = '';

    // NG Defect Logger (Laporan 3)
    public string $ngPartNo = '';

    public ?int $ngDefectId = null;

    public ?int $ngQty = null;

    public string $ngRemark = '';

    // Ten-by-Ten Material Check (Laporan 4)
    public string $matPartNo = '';

    public string $matPartName = '';

    public string $matLotNumber = '';

    public ?float $matIssuedQty = null;

    public ?float $matActualUsage = null;

    public string $matRemark = '';

    /** @var array<int, array<string, mixed>> */
    public array $materialEdits = [];

    // Job Setup Check Sheet (Laporan 5)
    /** @var array<string, array{base_value: string, actual_value: string, status: string}> */
    public array $setupInputs = [];

    // Review / lifecycle
    public string $reopenReason = '';

    /** @var array<int, string> */
    public array $reviewWarnings = [];

    // Save indicator
    public string $saveStatus = '';

    public function boot(): void
    {
        $this->authorizeSidebarWrite('assembly.reports.index');
        $this->authorizeSidebarWrite('assembly.reports.launcher');
    }

    public function mount(AssemblyDailyReport $report): void
    {
        $this->report = $report->load([
            'jobs.hourlyOutputs',
            'jobs.manpower.operator',
            'jobs.downtimes',
            'jobs.ngDetails.defect',
            'jobs.materials',
            'setupChecks',
        ]);

        $this->editorId = $report->editor_id;
        $this->qcId = $report->qc_id;
        $this->reportNotes = (string) ($report->notes ?? '');

        $firstJob = $this->report->jobs->first();
        if ($firstJob) {
            $this->selectJob($firstJob->id);
        } else {
            $this->showAddJob = true;
        }
    }

    public function updatedEditorId(): void
    {
        $this->saveHeader();
    }

    public function updatedQcId(): void
    {
        $this->saveHeader();
    }

    public function saveHeader(): void
    {
        if ($this->report->isLocked()) {
            return;
        }

        $this->validate([
            'editorId' => ['nullable', 'exists:assembly_line_operators,id'],
            'qcId' => ['nullable', 'exists:assembly_line_operators,id'],
            'reportNotes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->report->update([
            'editor_id' => $this->editorId ?: null,
            'qc_id' => $this->qcId ?: null,
            'notes' => trim($this->reportNotes) !== '' ? trim($this->reportNotes) : null,
        ]);

        $this->saveStatus = 'Draft tersimpan ' . now(config('mes.timezone', 'Asia/Jakarta'))->format('H:i');
    }

    public function updatedPartSearch(): void
    {
        $q = trim($this->partSearch);
        if (mb_strlen($q) < 2) {
            $this->partResults = [];

            return;
        }

        $this->partResults = MasterListItem::query()
            ->where(function ($query) use ($q) {
                $query->where('item_code', 'like', "%{$q}%")
                    ->orWhere('item_name', 'like', "%{$q}%");
            })
            ->orderBy('item_code')
            ->limit(12)
            ->get(['item_code', 'item_name', 'customer_code'])
            ->toArray();
    }

    public function pickMasterItem(string $itemCode): void
    {
        $item = MasterListItem::where('item_code', $itemCode)->first();
        if (! $item) {
            return;
        }

        $this->newPartNo = $item->item_code;
        $this->newPartName = (string) ($item->item_name ?? '');
        $this->newCustomerName = (string) ($item->customer_code ?? '');
        $this->partSelected = true;
        $this->manualPartMode = false;
        $this->partResults = [];
        $this->partSearch = '';
    }

    public function clearPickedPart(): void
    {
        $this->partSelected = false;
        $this->manualPartMode = false;
        $this->newPartNo = '';
        $this->newPartName = '';
        $this->newCustomerName = '';
    }

    public function enableManualPart(): void
    {
        $this->manualPartMode = true;
        $this->partSelected = false;
        $this->partResults = [];
    }

    public function addJob(): void
    {
        if ($this->report->isLocked()) {
            $this->addError('report', 'Laporan sudah terkunci dan tidak dapat diubah.');

            return;
        }

        $validated = $this->validate([
            'newPartNo' => ['required', 'string', 'max:80'],
            'newPartName' => ['nullable', 'string', 'max:255'],
            'newCustomerName' => ['nullable', 'string', 'max:120'],
            'newSpkNo' => ['nullable', 'string', 'max:60'],
            'newPlanQty' => ['nullable', 'integer', 'min:0'],
            'newMpPlan' => ['nullable', 'integer', 'min:0', 'max:100'],
            'newIsParallel' => ['boolean'],
        ], [
            'newPartNo.required' => 'Part No wajib diisi atau dipilih dari katalog.',
        ]);

        $nextSeq = (int) ($this->report->jobs()->max('seq_no') ?? 0) + 1;
        $shiftConfig = config("assembly.shifts.{$this->report->shift}");

        $job = AssemblyReportJob::create([
            'report_id' => $this->report->id,
            'seq_no' => $nextSeq,
            'spk_no' => trim($validated['newSpkNo'] ?? '') ?: null,
            'customer_name' => trim($validated['newCustomerName'] ?? '') ?: null,
            'part_no' => strtoupper(trim($validated['newPartNo'])),
            'part_name' => trim($validated['newPartName'] ?? '') ?: null,
            'plan_qty' => $validated['newPlanQty'],
            'mp_plan' => $validated['newMpPlan'],
            'start_time' => $shiftConfig['start'] ?? null,
            'end_time' => null,
            'break_minutes' => 0,
            'is_parallel' => (bool) ($validated['newIsParallel'] ?? false),
            'source' => AssemblyReportJob::SOURCE_FLOOR,
            'is_unplanned' => true,
        ]);

        $this->reset([
            'partSearch',
            'partResults',
            'partSelected',
            'manualPartMode',
            'newPartNo',
            'newPartName',
            'newCustomerName',
            'newSpkNo',
            'newPlanQty',
            'newMpPlan',
            'newIsParallel',
        ]);
        $this->showAddJob = false;

        $this->refreshReport();
        $this->selectJob($job->id);
        $this->saveStatus = 'Job baru ditambahkan';
    }

    public function selectJob(int $jobId): void
    {
        $job = $this->report->jobs->firstWhere('id', $jobId)
            ?? AssemblyReportJob::where('report_id', $this->report->id)->find($jobId);

        if (! $job) {
            return;
        }

        $this->activeJobId = $job->id;
        $this->jobSpkNo = (string) ($job->spk_no ?? '');
        $this->jobPlanQty = $job->plan_qty;
        $this->jobMpPlan = $job->mp_plan;
        $this->jobMpActual = $job->mp_actual;
        $this->jobStartTime = $job->start_time ? substr($job->start_time, 0, 5) : '';
        $this->jobEndTime = $job->end_time ? substr($job->end_time, 0, 5) : '';
        $this->jobBreakMinutes = (int) $job->break_minutes;
        $this->jobIsParallel = (bool) $job->is_parallel;
        $this->jobRemark = (string) ($job->remark ?? '');

        $paint = $job->paint_params_json ?? [];
        $this->paintName = (string) ($paint['paint_name'] ?? '');
        $this->paintThinner = (string) ($paint['thinner'] ?? '');
        $this->paintBatchNo = (string) ($paint['batch_no'] ?? '');
        $this->paintExpDate = (string) ($paint['exp_date'] ?? '');
        $this->paintViscosity = (string) ($paint['viscosity'] ?? '');
        $this->paintQtyGr = (string) ($paint['qty_gr'] ?? '');
        $this->ovenTemp = (string) ($paint['oven_temp'] ?? '');

        $this->hourlyInputs = [];
        $maxHour = (int) ($job->hourlyOutputs->max('hour_no') ?? 0);
        $this->hourlyRowCount = max(8, $maxHour);
        for ($h = 1; $h <= $this->hourlyRowCount; $h++) {
            $this->hourlyInputs[$h] = 0;
        }
        foreach ($job->hourlyOutputs as $row) {
            $this->hourlyInputs[$row->hour_no] = (int) $row->prod_qty;
        }

        $this->ngPartNo = $job->part_no;
        $this->loadMaterialEdits($job);
        $this->loadSetupInputs($job);

        if ($job->source === AssemblyReportJob::SOURCE_PLAN && $this->activeTab === 'produksi') {
            $this->activeTab = 'hourly';
        }
    }

    public function saveActiveJob(): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked()) {
            return;
        }

        $validated = $this->validate([
            'jobSpkNo' => ['nullable', 'string', 'max:60'],
            'jobPlanQty' => ['nullable', 'integer', 'min:0'],
            'jobMpPlan' => ['nullable', 'integer', 'min:0', 'max:100'],
            'jobMpActual' => ['nullable', 'integer', 'min:0', 'max:100'],
            'jobStartTime' => ['nullable', 'date_format:H:i'],
            'jobEndTime' => ['nullable', 'date_format:H:i'],
            'jobBreakMinutes' => ['required', 'integer', 'min:0', 'max:480'],
            'jobIsParallel' => ['boolean'],
            'jobRemark' => ['nullable', 'string', 'max:1000'],
        ]);

        $paintData = array_filter([
            'paint_name' => trim($this->paintName),
            'thinner' => trim($this->paintThinner),
            'batch_no' => trim($this->paintBatchNo),
            'exp_date' => trim($this->paintExpDate),
            'viscosity' => trim($this->paintViscosity),
            'qty_gr' => trim($this->paintQtyGr),
            'oven_temp' => trim($this->ovenTemp),
        ], fn ($v) => $v !== '');

        $payload = [
            'mp_actual' => $validated['jobMpActual'],
            'start_time' => $validated['jobStartTime'] ?: null,
            'end_time' => $validated['jobEndTime'] ?: null,
            'break_minutes' => (int) $validated['jobBreakMinutes'],
            'is_parallel' => (bool) $validated['jobIsParallel'],
            'remark' => trim($validated['jobRemark'] ?? '') ?: null,
            'paint_params_json' => ! empty($paintData) ? $paintData : null,
        ];

        if ($job->source !== AssemblyReportJob::SOURCE_PLAN) {
            $payload['spk_no'] = trim($validated['jobSpkNo'] ?? '') ?: null;
            $payload['plan_qty'] = $validated['jobPlanQty'];
            $payload['mp_plan'] = $validated['jobMpPlan'];
        }

        $job->update($payload);

        $this->refreshReport();
        $this->saveStatus = 'Perubahan job tersimpan ' . now(config('mes.timezone', 'Asia/Jakarta'))->format('H:i');
    }

    public function deleteJob(int $jobId): void
    {
        if ($this->report->isLocked()) {
            return;
        }

        AssemblyReportJob::where('report_id', $this->report->id)->where('id', $jobId)->delete();
        $this->refreshReport();

        $next = $this->report->jobs->first();
        $this->activeJobId = null;
        if ($next) {
            $this->selectJob($next->id);
        }
        $this->saveStatus = 'Job dihapus';
    }

    public function addHourlyRow(): void
    {
        if ($this->report->isLocked() || $this->hourlyRowCount >= 24) {
            return;
        }

        $this->hourlyRowCount++;
        $this->hourlyInputs[$this->hourlyRowCount] = 0;
    }

    public function removeHourlyRow(int $hourNo): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked() || $hourNo <= 8) {
            return;
        }

        AssemblyJobHourlyOutput::where('job_id', $job->id)
            ->where('hour_no', $hourNo)
            ->delete();

        unset($this->hourlyInputs[$hourNo]);

        if ($hourNo === $this->hourlyRowCount) {
            $this->hourlyRowCount = max(8, $this->hourlyRowCount - 1);
        }

        $this->recalculateJobTotals($job);
        $this->refreshReport();
        $this->saveStatus = "Jam {$hourNo} dihapus";
    }

    public function bumpHour(int $hourNo, int $delta): void
    {
        if ($this->report->isLocked()) {
            return;
        }

        $current = (int) ($this->hourlyInputs[$hourNo] ?? 0);
        $this->hourlyInputs[$hourNo] = max(0, $current + $delta);
        $this->saveHourlyOutputs();
    }

    public function saveHourlyOutputs(): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked()) {
            return;
        }

        $this->validate([
            'hourlyInputs.*' => ['nullable', 'integer', 'min:0'],
        ], [
            'hourlyInputs.*.integer' => 'Output per jam harus berupa angka bulat (tanpa teks seperti pcs).',
        ]);

        DB::transaction(function () use ($job) {
            foreach ($this->hourlyInputs as $hourNo => $qty) {
                $hour = (int) $hourNo;
                $prod = (int) ($qty ?? 0);

                if ($prod > 0) {
                    AssemblyJobHourlyOutput::updateOrCreate(
                        ['job_id' => $job->id, 'hour_no' => $hour],
                        ['prod_qty' => $prod]
                    );
                } else {
                    AssemblyJobHourlyOutput::where('job_id', $job->id)
                        ->where('hour_no', $hour)
                        ->delete();
                }
            }
        });

        $this->recalculateJobTotals($job);
        $this->refreshReport();
        $this->saveStatus = 'Output jam tersimpan ' . now(config('mes.timezone', 'Asia/Jakarta'))->format('H:i');
    }

    public function addManpower(): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked()) {
            return;
        }

        $stations = array_keys(config('assembly.manpower_stations', []));
        $this->validate([
            'selectedStation' => ['required', 'in:' . implode(',', $stations)],
            'selectedOperatorId' => ['required', 'exists:assembly_line_operators,id'],
        ], [
            'selectedOperatorId.required' => 'Pilih operator terlebih dahulu.',
        ]);

        AssemblyJobManpower::firstOrCreate([
            'job_id' => $job->id,
            'operator_id' => $this->selectedOperatorId,
            'station' => $this->selectedStation,
        ]);

        $this->selectedOperatorId = null;
        $this->refreshReport();
        $this->saveStatus = 'Manpower ditambahkan';
    }

    public function removeManpower(int $manpowerId): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked()) {
            return;
        }

        AssemblyJobManpower::where('job_id', $job->id)->where('id', $manpowerId)->delete();
        $this->refreshReport();
    }

    public function copyTeamFromPreviousJob(): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked()) {
            return;
        }

        $prev = AssemblyReportJob::where('report_id', $this->report->id)
            ->where('id', '!=', $job->id)
            ->where('seq_no', '<', $job->seq_no)
            ->orderByDesc('seq_no')
            ->with('manpower')
            ->first();

        if (! $prev || $prev->manpower->isEmpty()) {
            $this->addError('manpower', 'Tidak ada tim operator pada job sebelumnya.');

            return;
        }

        foreach ($prev->manpower as $mp) {
            AssemblyJobManpower::firstOrCreate([
                'job_id' => $job->id,
                'operator_id' => $mp->operator_id,
                'station' => $mp->station,
            ]);
        }

        $this->refreshReport();
        $this->saveStatus = 'Tim berhasil disalin dari job sebelumnya';
    }

    public function setQuickDowntime(int $minutes): void
    {
        $this->dtMinutes = $minutes;
    }

    public function addDowntime(): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked()) {
            return;
        }

        $categories = array_keys(config('assembly.downtime_categories', []));
        $validated = $this->validate([
            'dtCategory' => ['required', 'in:' . implode(',', $categories)],
            'dtMinutes' => ['required', 'integer', 'min:1', 'max:480'],
            'dtReason' => ['nullable', 'string', 'max:255'],
        ], [
            'dtMinutes.required' => 'Durasi downtime (menit) wajib diisi.',
        ]);

        AssemblyJobDowntime::create([
            'job_id' => $job->id,
            'category' => $validated['dtCategory'],
            'minutes' => (int) $validated['dtMinutes'],
            'reason' => trim($validated['dtReason'] ?? '') ?: null,
        ]);

        $this->dtMinutes = null;
        $this->dtReason = '';
        $this->refreshReport();
        $this->saveStatus = 'Downtime dicatat';
    }

    public function removeDowntime(int $downtimeId): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked()) {
            return;
        }

        AssemblyJobDowntime::where('job_id', $job->id)->where('id', $downtimeId)->delete();
        $this->refreshReport();
    }

    // -------------------------------------------------------------------------
    // Phase 3: NG Defect Logger (Laporan 3)
    // -------------------------------------------------------------------------

    public function addNgDetail(): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked()) {
            return;
        }

        $validated = $this->validate([
            'ngPartNo' => ['required', 'string', 'max:80'],
            'ngDefectId' => ['required', 'exists:second_process_defect_catalogs,id'],
            'ngQty' => ['required', 'integer', 'min:1'],
            'ngRemark' => ['nullable', 'string', 'max:255'],
        ], [
            'ngDefectId.required' => 'Pilih jenis defect terlebih dahulu.',
            'ngQty.required' => 'Jumlah NG wajib diisi.',
        ]);

        AssemblyJobNgDetail::create([
            'job_id' => $job->id,
            'part_no' => strtoupper(trim($validated['ngPartNo'])),
            'defect_catalog_id' => (int) $validated['ngDefectId'],
            'qty' => (int) $validated['ngQty'],
            'remark' => trim($validated['ngRemark'] ?? '') ?: null,
        ]);

        $this->ngDefectId = null;
        $this->ngQty = null;
        $this->ngRemark = '';

        $this->recalculateJobTotals($job);
        $this->refreshReport();
        $this->saveStatus = 'NG dicatat';
    }

    public function removeNgDetail(int $ngId): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked()) {
            return;
        }

        AssemblyJobNgDetail::where('job_id', $job->id)->where('id', $ngId)->delete();
        $this->recalculateJobTotals($job);
        $this->refreshReport();
    }

    // -------------------------------------------------------------------------
    // Phase 3: Ten-by-Ten Material Check (Laporan 4)
    // -------------------------------------------------------------------------

    public function loadMaterialsFromBom(): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked()) {
            return;
        }

        $calculator = app(AssemblyReportCalculator::class);
        $bomRows = $calculator->mapBomToMaterials($job->part_no, $job->plan_qty);

        if (empty($bomRows)) {
            $this->addError('materials', 'BOM tidak ditemukan untuk part ' . $job->part_no . '. Silakan tambah material secara manual.');

            return;
        }

        $created = 0;
        foreach ($bomRows as $row) {
            $exists = AssemblyJobMaterial::where('job_id', $job->id)
                ->where('component_part_no', $row['component_part_no'])
                ->exists();

            if (! $exists) {
                AssemblyJobMaterial::create([
                    'job_id' => $job->id,
                    'component_part_no' => $row['component_part_no'],
                    'component_part_name' => $row['component_part_name'],
                    'usage_per_unit' => $row['usage_per_unit'],
                    'plan_qty' => $row['plan_qty'],
                    'issued_qty' => 0,
                    'actual_usage' => 0,
                ]);
                $created++;
            }
        }

        $this->refreshReport();
        $this->loadMaterialEdits($this->getActiveJob());
        $this->saveStatus = $created > 0 ? "{$created} komponen dimuat dari BOM" : 'Semua komponen BOM sudah ada';
    }

    public function addManualMaterial(): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked()) {
            return;
        }

        $validated = $this->validate([
            'matPartNo' => ['required', 'string', 'max:80'],
            'matPartName' => ['nullable', 'string', 'max:255'],
            'matLotNumber' => ['nullable', 'string', 'max:120'],
            'matIssuedQty' => ['nullable', 'numeric', 'min:0'],
            'matActualUsage' => ['nullable', 'numeric', 'min:0'],
            'matRemark' => ['nullable', 'string', 'max:255'],
        ], [
            'matPartNo.required' => 'Part No komponen wajib diisi.',
        ]);

        AssemblyJobMaterial::create([
            'job_id' => $job->id,
            'component_part_no' => strtoupper(trim($validated['matPartNo'])),
            'component_part_name' => trim($validated['matPartName'] ?? '') ?: null,
            'lot_number' => trim((string) ($validated['matLotNumber'] ?? '')) !== '' ? trim((string) $validated['matLotNumber']) : null,
            'issued_qty' => (float) ($validated['matIssuedQty'] ?? 0),
            'actual_usage' => (float) ($validated['matActualUsage'] ?? 0),
            'remark' => trim($validated['matRemark'] ?? '') ?: null,
        ]);

        $this->reset(['matPartNo', 'matPartName', 'matLotNumber', 'matIssuedQty', 'matActualUsage', 'matRemark']);
        $this->refreshReport();
        $this->loadMaterialEdits($this->getActiveJob());
        $this->saveStatus = 'Komponen ditambahkan';
    }

    public function saveMaterialRow(int $materialId): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked()) {
            return;
        }

        $data = $this->materialEdits[$materialId] ?? null;
        if (! $data) {
            return;
        }

        $material = AssemblyJobMaterial::where('job_id', $job->id)->find($materialId);
        if (! $material) {
            return;
        }

        $this->validate([
            "materialEdits.{$materialId}.lot_number" => ['nullable', 'string', 'max:120'],
            "materialEdits.{$materialId}.issued_qty" => ['nullable', 'numeric', 'min:0'],
            "materialEdits.{$materialId}.actual_usage" => ['nullable', 'numeric', 'min:0'],
            "materialEdits.{$materialId}.remark" => ['nullable', 'string', 'max:255'],
        ]);

        $lot = trim((string) ($data['lot_number'] ?? ''));

        $material->update([
            'lot_number' => $lot !== '' ? $lot : null,
            'issued_qty' => (float) ($data['issued_qty'] ?? 0),
            'actual_usage' => (float) ($data['actual_usage'] ?? 0),
            'remark' => trim((string) ($data['remark'] ?? '')) ?: null,
        ]);

        $this->refreshReport();
        $this->loadMaterialEdits($this->getActiveJob());
        $this->saveStatus = 'Ten-by-Ten tersimpan ' . now(config('mes.timezone', 'Asia/Jakarta'))->format('H:i');
    }

    public function removeMaterial(int $materialId): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked()) {
            return;
        }

        AssemblyJobMaterial::where('job_id', $job->id)->where('id', $materialId)->delete();
        $this->refreshReport();
        $this->loadMaterialEdits($this->getActiveJob());
    }

    protected function loadMaterialEdits(?AssemblyReportJob $job): void
    {
        $this->materialEdits = [];
        if (! $job) {
            return;
        }

        foreach ($job->materials as $mat) {
            $this->materialEdits[$mat->id] = [
                'lot_number' => (string) ($mat->lot_number ?? ''),
                'issued_qty' => (string) (float) $mat->issued_qty,
                'actual_usage' => (string) (float) $mat->actual_usage,
                'remark' => (string) ($mat->remark ?? ''),
            ];
        }
    }

    // -------------------------------------------------------------------------
    // Phase 3: Job Setup Check Sheet (Laporan 5)
    // -------------------------------------------------------------------------

    public function setSetupItemStatus(string $itemKey, string $status): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked()) {
            return;
        }

        $items = config('assembly.setup_check_items', []);
        if (! array_key_exists($itemKey, $items)) {
            return;
        }

        if (! in_array($status, [AssemblyJobSetupCheck::STATUS_OK, AssemblyJobSetupCheck::STATUS_NG, AssemblyJobSetupCheck::STATUS_NA], true)) {
            $this->addError('setup', "Status '{$status}' tidak valid. Gunakan OK, NG, atau N/A.");

            return;
        }

        $this->setupInputs[$itemKey]['status'] = $status;

        AssemblyJobSetupCheck::updateOrCreate(
            [
                'report_id' => $this->report->id,
                'job_id' => $job->id,
                'item_key' => $itemKey,
            ],
            [
                'item_label' => $items[$itemKey],
                'base_value' => trim((string) ($this->setupInputs[$itemKey]['base_value'] ?? '')) ?: null,
                'actual_value' => trim((string) ($this->setupInputs[$itemKey]['actual_value'] ?? '')) ?: null,
                'status' => $status,
            ]
        );

        $this->refreshReport();
        $this->saveStatus = 'Job Setup tersimpan ' . now(config('mes.timezone', 'Asia/Jakarta'))->format('H:i');
    }

    public function setAllSetupOk(): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked()) {
            return;
        }

        $items = config('assembly.setup_check_items', []);
        DB::transaction(function () use ($job, $items) {
            foreach ($items as $key => $label) {
                $this->setupInputs[$key]['status'] = AssemblyJobSetupCheck::STATUS_OK;
                AssemblyJobSetupCheck::updateOrCreate(
                    [
                        'report_id' => $this->report->id,
                        'job_id' => $job->id,
                        'item_key' => $key,
                    ],
                    [
                        'item_label' => $label,
                        'base_value' => trim((string) ($this->setupInputs[$key]['base_value'] ?? '')) ?: null,
                        'actual_value' => trim((string) ($this->setupInputs[$key]['actual_value'] ?? '')) ?: null,
                        'status' => AssemblyJobSetupCheck::STATUS_OK,
                    ]
                );
            }
        });

        $this->refreshReport();
        $this->saveStatus = 'Semua item Job Setup diset OK';
    }

    public function saveSetupChecks(): void
    {
        $job = $this->getActiveJob();
        if (! $job || $this->report->isLocked()) {
            return;
        }

        $items = config('assembly.setup_check_items', []);
        $allowed = [AssemblyJobSetupCheck::STATUS_OK, AssemblyJobSetupCheck::STATUS_NG, AssemblyJobSetupCheck::STATUS_NA];

        foreach ($this->setupInputs as $key => $row) {
            if (! array_key_exists($key, $items)) {
                continue;
            }
            $status = $row['status'] ?? AssemblyJobSetupCheck::STATUS_NA;
            if (! in_array($status, $allowed, true)) {
                $this->addError('setup', "Status '{$status}' tidak valid pada item {$items[$key]}.");

                return;
            }
        }

        DB::transaction(function () use ($job, $items) {
            foreach ($items as $key => $label) {
                $row = $this->setupInputs[$key] ?? ['base_value' => '', 'actual_value' => '', 'status' => AssemblyJobSetupCheck::STATUS_NA];
                AssemblyJobSetupCheck::updateOrCreate(
                    [
                        'report_id' => $this->report->id,
                        'job_id' => $job->id,
                        'item_key' => $key,
                    ],
                    [
                        'item_label' => $label,
                        'base_value' => trim((string) ($row['base_value'] ?? '')) ?: null,
                        'actual_value' => trim((string) ($row['actual_value'] ?? '')) ?: null,
                        'status' => $row['status'] ?? AssemblyJobSetupCheck::STATUS_NA,
                    ]
                );
            }
        });

        $this->refreshReport();
        $this->saveStatus = 'Job Setup tersimpan ' . now(config('mes.timezone', 'Asia/Jakarta'))->format('H:i');
    }

    protected function loadSetupInputs(?AssemblyReportJob $job): void
    {
        $this->setupInputs = [];
        $items = config('assembly.setup_check_items', []);
        $existing = $job ? $job->setupChecks->keyBy('item_key') : collect();

        foreach ($items as $key => $label) {
            $rec = $existing->get($key);
            $this->setupInputs[$key] = [
                'base_value' => (string) ($rec?->base_value ?? ''),
                'actual_value' => (string) ($rec?->actual_value ?? ''),
                'status' => (string) ($rec?->status ?? AssemblyJobSetupCheck::STATUS_NA),
            ];
        }
    }

    // -------------------------------------------------------------------------
    // Phase 4: Lifecycle (Submit / Approve / Reopen) & Clone Previous Shift
    // -------------------------------------------------------------------------

    public function submitReport(): void
    {
        if (! Gate::allows('assembly.reports.submit') && ! Gate::allows('assembly.reports.create')) {
            abort(403);
        }

        if ($this->report->isLocked()) {
            $this->addError('report', 'Laporan sudah dikirim atau disetujui.');

            return;
        }

        $validator = app(AssemblyReportValidator::class);
        $check = $validator->validateForSubmission($this->report->fresh(['jobs.materials', 'jobs.setupChecks']));
        $this->reviewWarnings = $check['warnings'];

        if (! $check['can_submit']) {
            foreach ($check['errors'] as $message) {
                $this->addError('submit', $message);
            }

            return;
        }

        $this->report->update([
            'status' => AssemblyDailyReport::STATUS_SUBMITTED,
            'submitted_at' => now(),
        ]);

        $this->refreshReport();
        $this->saveStatus = 'Laporan berhasil di-submit';
    }

    public function approveReport(): void
    {
        if (! Gate::allows('assembly.reports.approve')) {
            abort(403);
        }

        if ($this->report->status !== AssemblyDailyReport::STATUS_SUBMITTED) {
            $this->addError('report', 'Hanya laporan berstatus submitted yang dapat disetujui.');

            return;
        }

        $this->report->update([
            'status' => AssemblyDailyReport::STATUS_APPROVED,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        $this->refreshReport();
        $this->saveStatus = 'Laporan telah disetujui (Approved)';
    }

    public function reopenReport(): void
    {
        if (! Gate::allows('assembly.reports.approve')) {
            abort(403);
        }

        if (! $this->report->isLocked()) {
            return;
        }

        $this->validate([
            'reopenReason' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'reopenReason.required' => 'Alasan buka ulang laporan wajib diisi.',
        ]);

        $this->report->update([
            'status' => AssemblyDailyReport::STATUS_DRAFT,
            'submitted_at' => null,
            'approved_by' => null,
            'approved_at' => null,
            'reopen_reason' => trim($this->reopenReason),
        ]);

        $this->reopenReason = '';
        $this->refreshReport();
        $this->saveStatus = 'Laporan dibuka kembali ke draft';
    }

    public function deleteReport(): mixed
    {
        if (! Gate::allows('assembly.reports.create')) {
            abort(403);
        }

        if ($this->report->isLocked()) {
            $this->addError('report', 'Hanya laporan berstatus draft yang dapat dihapus.');

            return null;
        }

        $lineCode = $this->report->line_code;
        $this->report->delete();

        session()->flash('success', 'Draft laporan berhasil dihapus.');

        return redirect()->route('assembly.reports.launcher', ['line' => $lineCode]);
    }

    public function clonePreviousShift(): void
    {
        if ($this->report->isLocked()) {
            return;
        }

        $prev = AssemblyDailyReport::where('line_code', $this->report->line_code)
            ->where('id', '!=', $this->report->id)
            ->where(function ($q) {
                $q->where('report_date', '<', $this->report->report_date->toDateString())
                    ->orWhere(function ($q2) {
                        $q2->where('report_date', $this->report->report_date->toDateString())
                            ->where('shift', '<', $this->report->shift);
                    });
            })
            ->with(['jobs.manpower', 'jobs.setupChecks'])
            ->orderByDesc('report_date')
            ->orderByDesc('shift')
            ->first();

        if (! $prev || $prev->jobs->isEmpty()) {
            $this->addError('clone', 'Tidak ditemukan laporan shift sebelumnya untuk line ini.');

            return;
        }

        DB::transaction(function () use ($prev) {
            $nextSeq = (int) ($this->report->jobs()->max('seq_no') ?? 0);
            foreach ($prev->jobs as $oldJob) {
                $nextSeq++;
                $newJob = AssemblyReportJob::create([
                    'report_id' => $this->report->id,
                    'seq_no' => $nextSeq,
                    'customer_name' => $oldJob->customer_name,
                    'part_no' => $oldJob->part_no,
                    'part_name' => $oldJob->part_name,
                    'mp_plan' => $oldJob->mp_plan,
                    'break_minutes' => 0,
                    'output_qty' => 0,
                    'ok_qty' => 0,
                    'ng_qty' => 0,
                ]);

                foreach ($oldJob->manpower as $mp) {
                    AssemblyJobManpower::firstOrCreate([
                        'job_id' => $newJob->id,
                        'operator_id' => $mp->operator_id,
                        'station' => $mp->station,
                    ]);
                }

                foreach ($oldJob->setupChecks as $chk) {
                    AssemblyJobSetupCheck::create([
                        'report_id' => $this->report->id,
                        'job_id' => $newJob->id,
                        'item_key' => $chk->item_key,
                        'item_label' => $chk->item_label,
                        'base_value' => $chk->base_value,
                        'actual_value' => null,
                        'status' => AssemblyJobSetupCheck::STATUS_NA,
                    ]);
                }
            }
        });

        $this->refreshReport();
        if (! $this->activeJobId && $this->report->jobs->isNotEmpty()) {
            $this->selectJob($this->report->jobs->first()->id);
        }
        $this->saveStatus = 'Struktur job, tim & setup disalin dari shift sebelumnya';
    }

    protected function recalculateJobTotals(AssemblyReportJob $job): void
    {
        $calculator = app(AssemblyReportCalculator::class);
        $hourlyRows = $job->hourlyOutputs()->get(['prod_qty'])->toArray();
        $ngRows = $job->ngDetails()->get(['qty'])->toArray();

        $totals = $calculator->calculateJobTotals($hourlyRows, $ngRows);

        $job->update([
            'output_qty' => $totals['output_qty'],
            'ok_qty' => $totals['ok_qty'],
            'ng_qty' => $totals['ng_qty'],
        ]);
    }

    protected function getActiveJob(): ?AssemblyReportJob
    {
        if (! $this->activeJobId) {
            return null;
        }

        return $this->report->jobs->firstWhere('id', $this->activeJobId)
            ?? AssemblyReportJob::where('report_id', $this->report->id)->find($this->activeJobId);
    }

    protected function refreshReport(): void
    {
        $this->report = AssemblyDailyReport::with([
            'jobs.hourlyOutputs',
            'jobs.manpower.operator',
            'jobs.downtimes',
            'jobs.ngDetails.defect',
            'jobs.materials',
            'setupChecks',
        ])->findOrFail($this->report->id);
    }

    public function render()
    {
        $calculator = app(AssemblyReportCalculator::class);
        $activeJob = $this->getActiveJob();

        $hourlyRows = [];
        $rowCount = max(8, $this->hourlyRowCount);
        for ($h = 1; $h <= $rowCount; $h++) {
            $hourlyRows[] = [
                'hour_no' => $h,
                'prod_qty' => (int) ($this->hourlyInputs[$h] ?? 0),
            ];
        }
        $hourlyAccumulated = $calculator->calculateHourlyAccumulation($hourlyRows);

        $activeRunMinutes = $activeJob
            ? $calculator->calculateRunMinutes($this->jobStartTime ?: null, $this->jobEndTime ?: null, (int) $this->jobBreakMinutes)
            : 0;

        $operators = AssemblyLineOperator::active()
            ->orderBy('nickname')
            ->get();

        $lineConfig = config("assembly.lines.{$this->report->line_code}", []);
        $supportsPaint = (bool) ($lineConfig['supports_paint'] ?? false);

        $defects = SecondProcessDefectCatalog::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $ngRate = $activeJob && $activeJob->output_qty > 0
            ? round(($activeJob->ng_qty / $activeJob->output_qty) * 100, 2)
            : 0.0;

        return view('livewire.assembly.daily-report-form', [
            'activeJob' => $activeJob,
            'hourlyAccumulated' => $hourlyAccumulated,
            'activeRunMinutes' => $activeRunMinutes,
            'operators' => $operators,
            'defects' => $defects,
            'ngRate' => $ngRate,
            'stations' => config('assembly.manpower_stations', []),
            'downtimeCategories' => config('assembly.downtime_categories', []),
            'setupItems' => config('assembly.setup_check_items', []),
            'supportsPaint' => $supportsPaint,
        ]);
    }
}
