<?php

namespace App\Livewire\Inspection;

use App\Livewire\Concerns\ChecksSidebarWrites;
use App\Livewire\Inspection\Concerns\HandlesInspectionDraft;
use App\Models\Inspection\DetailInspectionReport;
use App\Models\Inspection\FirstInspection;
use App\Models\Inspection\InspectionDimension;
use App\Models\Inspection\InspectionJudgement;
use App\Models\Inspection\InspectionPackaging;
use App\Models\Inspection\InspectionProblem;
use App\Models\Inspection\InspectionQuantity;
use App\Models\Inspection\InspectionReport;
use App\Models\Inspection\InspectionSampling;
use App\Models\Inspection\SecondInspection;
use App\Services\InspectionDailyReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InspectionIndex extends Component
{
    use ChecksSidebarWrites;

    use HandlesInspectionDraft;
    use WithPagination;

    public bool $showDraftModal = false;

    /** @var array<string, mixed>|null */
    public ?array $pendingDraftInfo = null;

    #[Url(as: 's', except: '')]
    public string $search = '';

    #[Url(as: 'sort', except: 'id')]
    public string $sortField = 'id';

    #[Url(as: 'dir', except: 'desc')]
    public string $sortDir = 'desc';

    #[Url(as: 'perPage', except: 10)]
    public int $perPage = 10;

    /** @var array<string, string> */
    #[Url(as: 'f')]
    public array $filters = self::DEFAULT_FILTERS;

    /** @var array<string, string> */
    public array $draftFilters = [];

    #[Url(as: 'preset', except: 'today')]
    public string $preset = 'today';

    #[Url(as: 'sw', except: false)]
    public bool $shiftWindow = false;

    public bool $draftShiftWindow = false;

    public bool $ready = false;

    private const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    private const ALLOWED_PRESETS = [
        'today',
        'yesterday',
        'this_week',
        'this_month',
        'last_month',
        'custom',
        'all',
    ];

    /** @var array<string, string> */
    private const DEFAULT_FILTERS = [
        'document_number' => '',
        'date_from' => '',
        'date_to' => '',
        'shift' => '',
        'customer' => '',
        'machine_number' => '',
        'inspector' => '',
        'part_number' => '',
        'status' => '',
    ];

    private const SORTABLE = [
        'id',
        'inspection_date',
        'shift',
        'customer',
        'machine_number',
        'part_number',
        'inspector',
        'output_quantity',
        'reject_quantity',
    ];

    public function boot(): void
    {
        $this->authorize('viewAny', InspectionReport::class);
    }

    public function mount(): void
    {
        $this->authorize('viewAny', InspectionReport::class);

        $this->ready = false;
        $this->normalizePerPage();
        $this->filters = $this->sanitizeFilters($this->filters);

        if (! in_array($this->preset, self::ALLOWED_PRESETS, true)) {
            $this->preset = 'today';
        }

        if ($this->filters['date_from'] === '' && $this->filters['date_to'] === '') {
            if ($this->preset !== 'all' && $this->preset !== 'custom') {
                [$from, $to] = $this->resolvePresetDates($this->preset);
                $this->filters['date_from'] = $from;
                $this->filters['date_to'] = $to;
            }
        } else {
            $this->determinePresetFromDates();
        }

        if ($this->filters['machine_number'] === '') {
            $this->filters['machine_number'] = $this->resolveDefaultMachineFilter();
        }

        $this->draftFilters = $this->filters;
        $this->draftShiftWindow = $this->shiftWindow;
    }

    private function resolveDefaultMachineFilter(): string
    {
        $user = auth()->user();

        if ($user && $user->hasRole('OPERATOR')) {
            return strtoupper(trim((string) $user->name));
        }

        return '';
    }

    private function resolvePresetDates(string $preset): array
    {
        if ($this->shiftWindow) {
            $now = Carbon::parse(app(InspectionDailyReportService::class)->getCurrentProductionDate());
        } else {
            $timezone = config('mes.timezone');
            $tz = is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Jakarta';
            $now = Carbon::now($tz);
        }

        return match ($preset) {
            'today' => [$now->toDateString(), $now->toDateString()],
            'yesterday' => [
                $now->copy()->subDay()->toDateString(),
                $now->copy()->subDay()->toDateString(),
            ],
            'this_week' => [
                $now->copy()->startOfWeek()->toDateString(),
                $now->copy()->endOfWeek()->toDateString(),
            ],
            'this_month' => [
                $now->copy()->startOfMonth()->toDateString(),
                $now->copy()->endOfMonth()->toDateString(),
            ],
            'last_month' => [
                $now->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                $now->copy()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            ],
            default => ['', ''],
        };
    }

    public function load(): void
    {
        $this->ready = true;
    }

    public function loadData(): void
    {
        $this->ready = true;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->normalizePerPage();
        $this->resetPage();
    }

    public function updatedFilters(): void
    {
        $this->filters = $this->sanitizeFilters($this->filters);
    }

    public function setPreset(string $preset): void
    {
        [$from, $to] = $this->resolvePresetDates($preset);
        $this->draftFilters['date_from'] = $from;
        $this->draftFilters['date_to'] = $to;
    }

    public function applyFilters(): void
    {
        $this->draftFilters = $this->sanitizeFilters($this->draftFilters);

        if ($this->draftFilters['date_from'] !== '' && $this->draftFilters['date_to'] !== '') {
            if ($this->draftFilters['date_from'] > $this->draftFilters['date_to']) {
                [$this->draftFilters['date_from'], $this->draftFilters['date_to']] = [
                    $this->draftFilters['date_to'],
                    $this->draftFilters['date_from'],
                ];
            }
        }

        $this->filters = $this->draftFilters;
        $this->shiftWindow = $this->draftShiftWindow;
        $this->determinePresetFromDates();
        $this->resetPage();
    }

    public function removeFilter(string $key): void
    {
        if ($key === 'date') {
            $this->filters['date_from'] = '';
            $this->filters['date_to'] = '';
            $this->preset = 'all';
            $this->draftFilters['date_from'] = '';
            $this->draftFilters['date_to'] = '';
        } elseif ($key === 'shift_window') {
            $this->shiftWindow = false;
            $this->draftShiftWindow = false;
        } elseif (array_key_exists($key, $this->filters)) {
            $this->filters[$key] = '';
            $this->draftFilters[$key] = '';
        }
        $this->resetPage();
    }

    public function getHasActiveFiltersProperty(): bool
    {
        return $this->preset !== 'today'
            || $this->shiftWindow
            || $this->filters['document_number'] !== ''
            || $this->filters['shift'] !== ''
            || $this->filters['customer'] !== ''
            || $this->filters['machine_number'] !== ''
            || $this->filters['inspector'] !== ''
            || $this->filters['part_number'] !== ''
            || $this->filters['status'] !== '';
    }

    private function determinePresetFromDates(): void
    {
        $from = $this->filters['date_from'] ?? '';
        $to = $this->filters['date_to'] ?? '';

        if ($from === '' && $to === '') {
            $this->preset = 'all';

            return;
        }

        foreach (['today', 'yesterday', 'this_week', 'this_month', 'last_month'] as $candidate) {
            [$expectedFrom, $expectedTo] = $this->resolvePresetDates($candidate);
            if ($from === $expectedFrom && $to === $expectedTo) {
                $this->preset = $candidate;

                return;
            }
        }

        $this->preset = 'custom';
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDir = 'asc';
        }
        $this->resetPage();
    }

    public function clearSearch(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->shiftWindow = false;
        $this->draftShiftWindow = false;
        $this->preset = 'today';
        [$from, $to] = $this->resolvePresetDates('today');

        $this->filters = [
            'document_number' => '',
            'date_from' => $from,
            'date_to' => $to,
            'shift' => '',
            'customer' => '',
            'machine_number' => $this->resolveDefaultMachineFilter(),
            'inspector' => '',
            'part_number' => '',
            'status' => '',
        ];
        $this->draftFilters = $this->filters;
        $this->resetPage();
    }

    /**
     * @return Builder<InspectionReport>
     */
    private function baseQuery(InspectionDailyReportService $service): Builder
    {
        $field = in_array($this->sortField, self::SORTABLE, true)
            ? $this->sortField
            : 'id';
        $dir = $this->sortDir === 'asc' ? 'asc' : 'desc';

        $query = InspectionReport::query()
            ->select([
                'inspection_reports.id',
                'inspection_reports.document_number',
                'inspection_reports.inspection_date',
                'inspection_reports.shift',
                'inspection_reports.customer',
                'inspection_reports.part_number',
                'inspection_reports.part_name',
                'inspection_reports.weight',
                'inspection_reports.weight_uom',
                'inspection_reports.production_cycle_time',
                'inspection_reports.machine_number',
                'inspection_reports.operator',
                'inspection_reports.inspector',
                'inspection_reports.status',
                'inspection_reports.inspector_autograph',
                'inspection_reports.leader_autograph',
                'inspection_reports.head_autograph',
            ])
            ->with($service->matrixRelations());

        $this->applyQueryFilters($query, $service);

        if ($field === 'output_quantity' || $field === 'reject_quantity') {
            // Quantity sort uses persisted inspection_quantities (unsaved drafts without rows sort as 0).
            $qtySub = DB::table('inspection_quantities')
                ->selectRaw('inspection_report_document_number, MAX(output_quantity) as output_quantity, MAX(reject_quantity) as reject_quantity')
                ->groupBy('inspection_report_document_number');

            $sortExpr = $field === 'output_quantity'
                ? 'COALESCE(iq_sort.output_quantity, 0)'
                : 'COALESCE(iq_sort.reject_quantity, 0)';

            $query->leftJoinSub($qtySub, 'iq_sort', function ($join): void {
                $join->on('iq_sort.inspection_report_document_number', '=', 'inspection_reports.document_number');
            })
                ->orderByRaw("{$sortExpr} {$dir}")
                ->orderBy('inspection_reports.id', 'desc');
        } else {
            $query->orderBy('inspection_reports.' . $field, $dir)
                ->when($field !== 'id', fn (Builder $q) => $q->orderBy('inspection_reports.id', 'desc'));
        }

        return $query;
    }

    /**
     * @param Builder<InspectionReport> $query
     */
    private function applyQueryFilters(Builder $query, InspectionDailyReportService $service): void
    {
        $filters = $this->sanitizeFilters($this->filters);
        $search = trim($this->search);

        $query
            ->when($search !== '', function (Builder $q) use ($search): void {
                $s = '%' . $search . '%';
                $q->where(
                    fn (Builder $qq) => $qq
                        ->where('inspection_reports.document_number', 'like', $s)
                        ->orWhere('inspection_reports.customer', 'like', $s)
                        ->orWhere('inspection_reports.part_number', 'like', $s)
                        ->orWhere('inspection_reports.part_name', 'like', $s)
                        ->orWhere('inspection_reports.machine_number', 'like', $s)
                        ->orWhere('inspection_reports.inspector', 'like', $s)
                );
            })
            ->when(
                $filters['document_number'] !== '',
                fn (Builder $q) => $q->where('inspection_reports.document_number', 'like', '%' . $filters['document_number'] . '%')
            )
            ->when(
                $filters['customer'] !== '',
                fn (Builder $q) => $q->where('inspection_reports.customer', $filters['customer'])
            )
            ->when(
                $filters['machine_number'] !== '',
                fn (Builder $q) => $q->where('inspection_reports.machine_number', $filters['machine_number'])
            )
            ->when(
                $filters['inspector'] !== '',
                fn (Builder $q) => $q->where('inspection_reports.inspector', $filters['inspector'])
            )
            ->when(
                $filters['part_number'] !== '',
                fn (Builder $q) => $q->where('inspection_reports.part_number', 'like', '%' . $filters['part_number'] . '%')
            )
            ->when(
                $filters['shift'] !== '',
                fn (Builder $q) => $q->where('inspection_reports.shift', $filters['shift'])
            )
            ->when(
                $filters['status'] !== '',
                fn (Builder $q) => $q->where('inspection_reports.status', $filters['status'])
            );

        if ($this->shiftWindow) {
            $service->applyProductionDateRangeFilter($query, $filters['date_from'], $filters['date_to']);
        } else {
            $query
                ->when(
                    $filters['date_from'] !== '',
                    fn (Builder $q) => $q->whereDate('inspection_reports.inspection_date', '>=', $filters['date_from'])
                )
                ->when(
                    $filters['date_to'] !== '',
                    fn (Builder $q) => $q->whereDate('inspection_reports.inspection_date', '<=', $filters['date_to'])
                );
        }
    }

    private function normalizePerPage(): void
    {
        if (! in_array($this->perPage, self::PER_PAGE_OPTIONS, true)) {
            $this->perPage = 10;
        }
    }

    /**
     * @param array<mixed> $rawFilters
     * @return array<string, string>
     */
    private function sanitizeFilters(array $rawFilters): array
    {
        $sanitized = self::DEFAULT_FILTERS;

        foreach (array_keys(self::DEFAULT_FILTERS) as $key) {
            $val = $rawFilters[$key] ?? '';
            $sanitized[$key] = is_scalar($val) ? trim((string) $val) : '';
        }

        foreach (['date_from', 'date_to'] as $dateKey) {
            if ($sanitized[$dateKey] !== '') {
                if (
                    preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $sanitized[$dateKey], $matches) !== 1
                    || ! checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])
                ) {
                    $sanitized[$dateKey] = '';
                }
            }
        }

        return $sanitized;
    }

    public function exportCsv(InspectionDailyReportService $service): StreamedResponse
    {
        $this->authorize('viewAny', InspectionReport::class);

        if (! $this->ready) {
            $this->ready = true;
        }

        $filename = 'inspection-reports-' . now()->format('Ymd-His') . '.csv';
        $headers = $service->matrixCsvHeaders();

        return response()->streamDownload(
            function () use ($headers, $service): void {
                $out = fopen('php://output', 'w');
                if ($out === false) {
                    return;
                }

                fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM
                fputcsv($out, $headers);

                $this->baseQuery($service)->chunk(500, function ($chunk) use ($out, $service): void {
                    foreach ($chunk as $report) {
                        $dateValue = $report->getAttribute('inspection_date');
                        $dateStr = match (true) {
                            $dateValue instanceof \DateTimeInterface => $dateValue->format('Y-m-d'),
                            is_string($dateValue) && $dateValue !== '' => Carbon::parse($dateValue)->format('Y-m-d'),
                            default => '-',
                        };
                        $row = $service->mapReportToMatrixRow($report);
                        fputcsv($out, $service->formatMatrixCsvRow($row, $dateStr));
                    }
                });

                fclose($out);
            },
            $filename,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
                'Pragma' => 'no-cache',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]
        );
    }

    public function handleCreateClick(): void
    {
        $this->authorize('create', InspectionReport::class);

        $draft = $this->findPendingDraft();
        if ($draft) {
            $this->pendingDraftInfo = $draft;
            $this->showDraftModal = true;

            return;
        }

        $this->redirect(route('inspection-reports.create'), navigate: true);
    }

    public function startNewReport(): void
    {
        $this->authorize('create', InspectionReport::class);

        $this->clearWizardSession();
        $this->showDraftModal = false;

        $this->redirect(route('inspection-reports.create', ['new' => 1]), navigate: true);
    }

    public function continueDraft(): void
    {
        $this->authorize('create', InspectionReport::class);

        $this->showDraftModal = false;

        $this->redirect(route('inspection-reports.create', ['continue' => 1]), navigate: true);
    }

    public function deleteDraft(int $id): void
    {
        $this->authorizeSidebarWrite('inspection-reports.index');

        $report = InspectionReport::find($id);

        if (! $report) {
            session()->flash('error', 'Laporan tidak ditemukan.');

            return;
        }

        $this->authorize('delete', $report);

        $docNum = $report->document_number;

        DB::transaction(function () use ($report, $docNum) {
            $details = DetailInspectionReport::where('inspection_report_document_number', $docNum)->get();

            foreach ($details as $detail) {
                FirstInspection::where('detail_inspection_report_document_number', $detail->document_number)->delete();

                $secondInspections = SecondInspection::where('detail_inspection_report_document_number', $detail->document_number)->get();
                foreach ($secondInspections as $second) {
                    InspectionPackaging::where('second_inspection_document_number', $second->document_number)->delete();
                    InspectionSampling::where('second_inspection_document_number', $second->document_number)->delete();
                    $second->delete();
                }

                InspectionJudgement::where('detail_inspection_report_document_number', $detail->document_number)->delete();
                $detail->delete();
            }

            InspectionDimension::where('inspection_report_document_number', $docNum)->delete();
            InspectionProblem::where('inspection_report_document_number', $docNum)->delete();
            InspectionQuantity::where('inspection_report_document_number', $docNum)->delete();

            $report->delete();
        });

        if (session('stepHeaderSaved.document_number') === $docNum) {
            $this->clearWizardSession();
        }

        if ($this->showDraftModal) {
            $this->showDraftModal = false;
            $this->pendingDraftInfo = null;
        }

        session()->flash('success', "Draft laporan {$docNum} berhasil dihapus.");
    }

    public function render(InspectionDailyReportService $service): View
    {
        $shiftsConfig = $service->getShiftsConfig();
        $shiftNames = collect($shiftsConfig)
            ->mapWithKeys(fn (array $shift): array => [$shift['id'] => $shift['name']])
            ->all();
        $shiftOptions = array_keys($shiftNames);

        $customerOptions = InspectionReport::query()
            ->select('customer')
            ->whereNotNull('customer')
            ->where('customer', '!=', '')
            ->distinct()
            ->orderBy('customer')
            ->pluck('customer')
            ->all();

        $machineOptions = InspectionReport::query()
            ->select('machine_number')
            ->whereNotNull('machine_number')
            ->where('machine_number', '!=', '')
            ->distinct()
            ->orderBy('machine_number')
            ->pluck('machine_number')
            ->all();

        $inspectorOptions = InspectionReport::query()
            ->select('inspector')
            ->whereNotNull('inspector')
            ->where('inspector', '!=', '')
            ->distinct()
            ->orderBy('inspector')
            ->pluck('inspector')
            ->all();

        $perPageOptions = self::PER_PAGE_OPTIONS;
        $this->normalizePerPage();

        $matrixById = [];
        if ($this->ready) {
            $reports = $this->baseQuery($service)->paginate($this->perPage)->withQueryString();
            foreach ($reports->items() as $report) {
                $matrixById[$report->id] = $service->mapReportToMatrixRow($report);
            }
        } else {
            $reports = collect();
        }

        return view(
            'livewire.inspection.index',
            compact(
                'reports',
                'matrixById',
                'shiftOptions',
                'shiftNames',
                'customerOptions',
                'machineOptions',
                'inspectorOptions',
                'perPageOptions'
            )
        )->layout('layouts.app');
    }
}
