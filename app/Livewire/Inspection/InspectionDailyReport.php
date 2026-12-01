<?php

namespace App\Livewire\Inspection;

use App\Services\InspectionDailyReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InspectionDailyReport extends Component
{
    #[Url(as: 'date', except: '')]
    public string $selectedDate = '';

    #[Url(as: 'status', except: 'all')]
    public string $status = 'all';

    #[Url(as: 'shift', except: '')]
    public string $shift = '';

    #[Url(as: 'customer', except: '')]
    public string $customer = '';

    #[Url(as: 'machine', except: '')]
    public string $machineNumber = '';

    #[Url(as: 'inspector', except: '')]
    public string $inspector = '';

    /** @var array<string, mixed> */
    public array $draftFilters = [
        'customer' => '',
        'machine_number' => '',
        'inspector' => '',
    ];

    /** @var array<int, string> */
    #[Locked]
    public array $availableDates = [];

    /** @var array<int, array{id: int, key: string, name: string, start: string, end: string, crosses_midnight: bool, window_start: string, window_end: string, window_label: string}> */
    #[Locked]
    public array $shiftOptions = [];

    /** @var array<int, string> */
    #[Locked]
    public array $customerOptions = [];

    /** @var array<int, string> */
    #[Locked]
    public array $machineOptions = [];

    /** @var array<int, string> */
    #[Locked]
    public array $inspectorOptions = [];

    /** @var array<string, mixed> */
    #[Locked]
    public array $dailyData = [];

    public function boot(): void
    {
        Gate::authorize('ipqc-daily-report');
    }

    public function mount(InspectionDailyReportService $service): void
    {
        Gate::authorize('ipqc-daily-report');

        if (! in_array($this->status, ['all', 'submitted', 'draft'], true)) {
            $this->status = 'all';
        }

        $allowedShifts = $this->allowedShiftKeys($service);
        if (! in_array($this->shift, $allowedShifts, true)) {
            $this->shift = '';
        }

        $this->availableDates = $service->getAvailableDates($this->status);

        if ($this->selectedDate !== '') {
            $this->selectedDate = $this->normalizeDateInput($this->selectedDate);
        }

        if ($this->selectedDate === '') {
            $this->selectedDate = $service->resolveInitialDate($this->availableDates);
        }

        $this->syncDraftFromActive();
        $this->refreshDailyReport($service, dispatchEvents: false);
    }

    public function updatedSelectedDate(mixed $value, InspectionDailyReportService $service): void
    {
        $this->availableDates = $service->getAvailableDates($this->status);
        $normalized = is_scalar($value) ? $this->normalizeDateInput((string) $value) : '';
        if ($normalized === '') {
            $normalized = $service->resolveInitialDate($this->availableDates);
        }

        $this->selectedDate = $normalized;
        $this->refreshDailyReport($service);
    }

    public function updatedStatus(mixed $value, InspectionDailyReportService $service): void
    {
        $status = is_string($value) && in_array($value, ['all', 'submitted', 'draft'], true) ? $value : 'all';
        $this->setStatusScope($status, $service);
    }

    public function updatedShift(mixed $value, InspectionDailyReportService $service): void
    {
        $candidate = is_scalar($value) ? (string) $value : '';
        $shift = in_array($candidate, $this->allowedShiftKeys($service), true) ? $candidate : '';
        $this->setShiftFilter($shift, $service);
    }

    public function goToPreviousAvailableDate(InspectionDailyReportService $service): void
    {
        $prev = $this->navigationValue('prev');
        if ($prev === null) {
            return;
        }

        $this->selectedDate = $prev;
        $this->refreshDailyReport($service, refreshDates: true);
    }

    public function goToNextAvailableDate(InspectionDailyReportService $service): void
    {
        $next = $this->navigationValue('next');
        if ($next === null) {
            return;
        }

        $this->selectedDate = $next;
        $this->refreshDailyReport($service, refreshDates: true);
    }

    public function goToLatestDate(InspectionDailyReportService $service): void
    {
        $latest = $this->navigationValue('latest');
        if ($latest === null) {
            return;
        }

        $this->selectedDate = $latest;
        $this->refreshDailyReport($service, refreshDates: true);
    }

    public function jumpToNearestAvailableDate(InspectionDailyReportService $service): void
    {
        $target = $this->navigationValue('nearest') ?? $this->navigationValue('latest');
        if ($target === null) {
            return;
        }

        $this->selectedDate = $target;
        $this->refreshDailyReport($service, refreshDates: true);
    }

    private function navigationValue(string $key): ?string
    {
        $nav = $this->dailyData['navigation'] ?? null;
        if (! is_array($nav)) {
            return null;
        }

        $value = $nav[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function setStatusScope(string $status, InspectionDailyReportService $service): void
    {
        if (! in_array($status, ['all', 'submitted', 'draft'], true)) {
            return;
        }

        $this->status = $status;
        $this->availableDates = $service->getAvailableDates($this->status);

        if ($this->selectedDate === '' || ! in_array($this->selectedDate, $this->availableDates, true)) {
            $this->selectedDate = $service->resolveInitialDate($this->availableDates);
        }

        $this->refreshDailyReport($service);
    }

    public function setShiftFilter(string $shift, InspectionDailyReportService $service): void
    {
        if (! in_array($shift, $this->allowedShiftKeys($service), true)) {
            return;
        }

        $this->shift = $shift;
        $this->refreshDailyReport($service);
    }

    public function applySecondaryFilters(InspectionDailyReportService $service): void
    {
        $this->customer = $this->extractDraftFilter('customer');
        $this->machineNumber = $this->extractDraftFilter('machine_number');
        $this->inspector = $this->extractDraftFilter('inspector');

        $this->syncDraftFromActive();
        $this->refreshDailyReport($service);
    }

    private function extractDraftFilter(string $key): string
    {
        $value = $this->draftFilters[$key] ?? '';

        return is_scalar($value) ? trim((string) $value) : '';
    }

    public function removeSecondaryFilter(string $key, InspectionDailyReportService $service): void
    {
        match ($key) {
            'customer' => $this->customer = '',
            'machine_number' => $this->machineNumber = '',
            'inspector' => $this->inspector = '',
            default => null,
        };

        $this->syncDraftFromActive();
        $this->refreshDailyReport($service);
    }

    public function resetSecondaryFilters(InspectionDailyReportService $service): void
    {
        $this->customer = '';
        $this->machineNumber = '';
        $this->inspector = '';
        $this->syncDraftFromActive();
        $this->refreshDailyReport($service);
    }

    public function resetAllFilters(InspectionDailyReportService $service): void
    {
        $this->shift = '';
        $this->customer = '';
        $this->machineNumber = '';
        $this->inspector = '';
        $this->syncDraftFromActive();
        $this->refreshDailyReport($service);
    }

    public function getHasSecondaryFiltersProperty(): bool
    {
        return $this->customer !== '' || $this->machineNumber !== '' || $this->inspector !== '';
    }

    public function exportCsv(InspectionDailyReportService $service): StreamedResponse
    {
        Gate::authorize('ipqc-daily-report');

        $matrix = $service->buildReportMatrixForDate($this->selectedDate, $this->activeFilters());
        $dateSlug = $this->selectedDate !== '' ? str_replace('-', '', $this->selectedDate) : now()->format('Ymd');
        $filename = "ipqc-daily-report-{$dateSlug}.csv";
        $headers = $this->csvHeaders();
        $dateLabel = $this->selectedDate;

        return response()->streamDownload(
            function () use ($headers, $matrix, $dateLabel): void {
                $out = fopen('php://output', 'w');
                if ($out === false) {
                    return;
                }

                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, $headers);

                foreach ($matrix as $row) {
                    fputcsv($out, $this->formatCsvRow($row, $dateLabel));
                }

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

    /**
     * @return array<int, string>
     */
    private function allowedShiftKeys(InspectionDailyReportService $service): array
    {
        return array_merge(
            [''],
            array_map(fn (int $id): string => (string) $id, array_keys($service->getShiftsConfig()))
        );
    }

    /**
     * @return array<int, string>
     */
    private function csvHeaders(): array
    {
        return [
            'Date',
            'Document No',
            'Status',
            'Shift',
            'Customer',
            'Machine No',
            'Part Number',
            'Part Name',
            'Operator',
            'Inspector',
            'Std Cycle Time (s)',
            'Avg Actual Cycle Time (s)',
            'Periods Filled',
            'Output Qty',
            'Pass Qty',
            'Reject Qty',
            'Pass Rate (%)',
            'Reject Rate (%)',
            'Sampling Qty',
            'NG Sample Qty',
            'NG Sample Rate (%)',
            'Problem Count',
            'Loss Time (min)',
            'FPI NG',
            'Dimension NG',
            'Sampling NG',
            'Packaging NG',
            'Inspector Signed',
            'Leader Signed',
            'Head Signed',
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<int, string|int|float>
     */
    private function formatCsvRow(array $row, string $dateLabel): array
    {
        $periods = is_array($row['periods_filled'] ?? null) ? $row['periods_filled'] : [];
        $periodsStr = empty($periods)
            ? 'None'
            : implode(',', array_map(fn (mixed $p): string => 'P' . (is_scalar($p) ? (string) $p : ''), $periods));

        $signatures = is_array($row['signatures'] ?? null) ? $row['signatures'] : [];
        $shiftDisplay = is_string($row['shift_name'] ?? null) && $row['shift_name'] !== ''
            ? $row['shift_name']
            : (is_numeric($row['shift'] ?? null) ? 'Shift ' . (int) $row['shift'] : '');

        return [
            $this->csvSafe($dateLabel),
            $this->csvSafe($row['document_number'] ?? ''),
            $this->csvSafe(ucfirst(is_scalar($row['status'] ?? null) ? (string) $row['status'] : '')),
            $this->csvSafe($shiftDisplay),
            $this->csvSafe($row['customer'] ?? ''),
            $this->csvSafe($row['machine_number'] ?? ''),
            $this->csvSafe($row['part_number'] ?? ''),
            $this->csvSafe($row['part_name'] ?? ''),
            $this->csvSafe($row['operator'] ?? ''),
            $this->csvSafe($row['inspector'] ?? ''),
            is_numeric($row['std_cycle_time'] ?? null) ? (float) $row['std_cycle_time'] : '',
            is_numeric($row['avg_actual_cycle_time'] ?? null) ? (float) $row['avg_actual_cycle_time'] : '',
            $this->csvSafe($periodsStr),
            is_numeric($row['output_quantity'] ?? null) ? (int) $row['output_quantity'] : 0,
            is_numeric($row['pass_quantity'] ?? null) ? (int) $row['pass_quantity'] : 0,
            is_numeric($row['reject_quantity'] ?? null) ? (int) $row['reject_quantity'] : 0,
            is_numeric($row['pass_rate'] ?? null) ? (float) $row['pass_rate'] : 0.0,
            is_numeric($row['reject_rate'] ?? null) ? (float) $row['reject_rate'] : 0.0,
            is_numeric($row['sampling_quantity'] ?? null) ? (int) $row['sampling_quantity'] : 0,
            is_numeric($row['ng_sample_quantity'] ?? null) ? (int) $row['ng_sample_quantity'] : 0,
            is_numeric($row['ng_sample_rate'] ?? null) ? (float) $row['ng_sample_rate'] : 0.0,
            is_numeric($row['problem_count'] ?? null) ? (int) $row['problem_count'] : 0,
            is_numeric($row['loss_time'] ?? null) ? (int) $row['loss_time'] : 0,
            is_numeric($row['fpi_ng_count'] ?? null) ? (int) $row['fpi_ng_count'] : 0,
            is_numeric($row['dim_ng_count'] ?? null) ? (int) $row['dim_ng_count'] : 0,
            is_numeric($row['sample_ng_count'] ?? null) ? (int) $row['sample_ng_count'] : 0,
            is_numeric($row['pkg_ng_count'] ?? null) ? (int) $row['pkg_ng_count'] : 0,
            ! empty($signatures['inspector']) ? 'Yes' : 'No',
            ! empty($signatures['leader']) ? 'Yes' : 'No',
            ! empty($signatures['head']) ? 'Yes' : 'No',
        ];
    }

    /**
     * Neutralize spreadsheet formula prefixes (=, +, -, @, tab, CR) on exported text cells.
     */
    private function csvSafe(mixed $value): string
    {
        $str = is_scalar($value) ? (string) $value : '';
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str) === 1) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * @return array<string, string>
     */
    private function activeFilters(): array
    {
        return [
            'status' => $this->status,
            'shift' => $this->shift,
            'customer' => $this->customer,
            'machine_number' => $this->machineNumber,
            'inspector' => $this->inspector,
        ];
    }

    private function syncDraftFromActive(): void
    {
        $this->draftFilters = [
            'customer' => $this->customer,
            'machine_number' => $this->machineNumber,
            'inspector' => $this->inspector,
        ];
    }

    private function refreshDailyReport(
        InspectionDailyReportService $service,
        bool $dispatchEvents = true,
        bool $refreshDates = false
    ): void {
        if ($refreshDates) {
            $this->availableDates = $service->getAvailableDates($this->status);
        }

        $this->shiftOptions = $service->getShiftWindowOptions($this->selectedDate);

        $options = $service->getFilterOptions($this->selectedDate, $this->status);

        $this->customerOptions = $this->mergeCurrentOption($options['customers'], $this->customer);
        $this->machineOptions = $this->mergeCurrentOption($options['machines'], $this->machineNumber);
        $this->inspectorOptions = $this->mergeCurrentOption($options['inspectors'], $this->inspector);

        $this->dailyData = $service->buildDailyReport($this->selectedDate, $this->activeFilters(), $this->availableDates);

        if ($dispatchEvents) {
            $this->dispatch(
                'daily-dates-updated',
                date: $this->selectedDate,
                availableDates: $this->availableDates
            );
            $this->dispatch(
                'daily-charts-ready',
                shiftChart: $this->dailyData['shift_chart'],
                problemChart: $this->dailyData['problem_chart']
            );
        }
    }

    /**
     * Keep an already-selected filter value visible in its select options if date changes.
     *
     * @param array<int, string> $options
     * @return array<int, string>
     */
    private function mergeCurrentOption(array $options, string $current): array
    {
        if ($current !== '' && ! in_array($current, $options, true)) {
            $options[] = $current;
            sort($options);
        }

        return $options;
    }

    private function normalizeDateInput(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) !== 1) {
            return '';
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $trimmed);

            return $parsed instanceof Carbon && $parsed->format('Y-m-d') === $trimmed ? $trimmed : '';
        } catch (\Throwable) {
            return '';
        }
    }

    public function render(): View
    {
        return view('livewire.inspection.daily-report')->layout('layouts.app');
    }
}
