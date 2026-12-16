<?php

namespace App\Services;

use App\Models\Inspection\DetailInspectionReport;
use App\Models\Inspection\FirstInspection;
use App\Models\Inspection\InspectionDimension;
use App\Models\Inspection\InspectionPackaging;
use App\Models\Inspection\InspectionReport;
use App\Models\Inspection\InspectionSampling;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class InspectionDailyReportService
{
    /**
     * Get normalized factory shift schedules from config/mes.php.
     *
     * @return array<int, array{id: int, name: string, start: string, end: string, crosses_midnight: bool}>
     */
    public function getShiftsConfig(): array
    {
        $raw = config('mes.shifts', []);
        if (! is_array($raw) || empty($raw)) {
            return [];
        }

        $shifts = [];
        foreach ($raw as $shiftId => $schedule) {
            if (! is_numeric($shiftId) || ! is_array($schedule)) {
                continue;
            }

            $id = (int) $shiftId;
            $start = $this->normalizeTimeHi(is_string($schedule['start'] ?? null) ? $schedule['start'] : '07:30');
            $end = $this->normalizeTimeHi(is_string($schedule['end'] ?? null) ? $schedule['end'] : '15:30');
            $name = is_string($schedule['name'] ?? null) && trim($schedule['name']) !== ''
                ? trim($schedule['name'])
                : "Shift {$id}";

            $shifts[$id] = [
                'id' => $id,
                'name' => $name,
                'start' => $start,
                'end' => $end,
                'crosses_midnight' => $start >= $end,
            ];
        }

        ksort($shifts);

        return $shifts;
    }

    /**
     * Build shift options with computed [D start .. D(+1) end] display windows for the selected date.
     *
     * @return array<int, array{id: int, key: string, name: string, start: string, end: string, crosses_midnight: bool, window_start: string, window_end: string, window_label: string}>
     */
    public function getShiftWindowOptions(string $selectedDate): array
    {
        $options = [];
        foreach ($this->getShiftsConfig() as $shift) {
            $window = $this->resolveShiftDateWindow($selectedDate, $shift);
            $options[] = [
                'id' => $shift['id'],
                'key' => (string) $shift['id'],
                'name' => $shift['name'],
                'start' => $shift['start'],
                'end' => $shift['end'],
                'crosses_midnight' => $shift['crosses_midnight'],
                'window_start' => $window['window_start'],
                'window_end' => $window['window_end'],
                'window_label' => $window['window_label'],
            ];
        }

        return $options;
    }

    /**
     * Get distinct available production dates sorted ascending (Y-m-d), accounting for overnight shifts.
     *
     * @return array<int, string>
     */
    public function getAvailableDates(string $statusFilter = 'all'): array
    {
        $overnightIds = $this->getOvernightShiftIds();

        $standardDates = InspectionReport::query()
            ->select('inspection_date')
            ->whereNotNull('inspection_date')
            ->when(
                in_array($statusFilter, ['submitted', 'draft'], true),
                fn (Builder $q) => $q->where('status', $statusFilter)
            )
            ->when(
                ! empty($overnightIds),
                fn (Builder $q) => $q->whereNotIn('shift', $overnightIds)
            )
            ->distinct()
            ->orderBy('inspection_date')
            ->pluck('inspection_date')
            ->map(fn (mixed $date): string => $this->formatDateYmd($date))
            ->filter(fn (string $date): bool => $date !== '');

        if (empty($overnightIds)) {
            return $standardDates->unique()->sort()->values()->all();
        }

        $overnightReports = InspectionReport::query()
            ->select(['id', 'document_number', 'inspection_date', 'shift', 'created_at'])
            ->whereNotNull('inspection_date')
            ->whereIn('shift', $overnightIds)
            ->when(
                in_array($statusFilter, ['submitted', 'draft'], true),
                fn (Builder $q) => $q->where('status', $statusFilter)
            )
            ->with(['detailInspectionReports' => fn ($q) => $q->select(['id', 'inspection_report_document_number', 'period', 'start_datetime'])->orderBy('period')])
            ->get();

        $overnightDates = $overnightReports->map(
            fn (InspectionReport $report): string => $this->resolveProductionDate($report)
        )->filter(fn (string $date): bool => $date !== '');

        return $standardDates
            ->merge($overnightDates)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Pick initial landing date: active production date if reports exist, otherwise latest available date.
     *
     * @param array<int, string> $availableDates
     */
    public function getCurrentProductionDate(): string
    {
        $timezone = $this->getMesTimezone();
        $now = Carbon::now($timezone);
        $cutoffTime = $this->getDayCutoffTime();

        return $now->format('H:i') < $cutoffTime
            ? $now->copy()->subDay()->toDateString()
            : $now->toDateString();
    }

    public function resolveInitialDate(array $availableDates): string
    {
        if (empty($availableDates)) {
            return '';
        }

        $currentProductionDate = $this->getCurrentProductionDate();

        if (in_array($currentProductionDate, $availableDates, true)) {
            return $currentProductionDate;
        }

        return (string) end($availableDates);
    }

    /**
     * Compute previous, next, latest, and nearest available dates relative to selectedDate.
     *
     * @param array<int, string> $availableDates
     * @return array{is_available: bool, prev: ?string, next: ?string, latest: ?string, nearest: ?string}
     */
    public function resolveNavigationDates(array $availableDates, string $selectedDate): array
    {
        if (empty($availableDates)) {
            return [
                'is_available' => false,
                'prev' => null,
                'next' => null,
                'latest' => null,
                'nearest' => null,
            ];
        }

        $latest = (string) end($availableDates);
        $isAvailable = $selectedDate !== '' && in_array($selectedDate, $availableDates, true);

        if ($selectedDate === '') {
            return [
                'is_available' => false,
                'prev' => null,
                'next' => null,
                'latest' => $latest,
                'nearest' => $latest,
            ];
        }

        $prev = null;
        $next = null;

        foreach ($availableDates as $date) {
            if ($date < $selectedDate) {
                $prev = $date;
            } elseif ($date > $selectedDate && $next === null) {
                $next = $date;
                break;
            }
        }

        $nearest = $isAvailable ? $selectedDate : $this->findNearestDate($availableDates, $selectedDate);

        return [
            'is_available' => $isAvailable,
            'prev' => $prev,
            'next' => $next,
            'latest' => $latest,
            'nearest' => $nearest,
        ];
    }

    /**
     * Get distinct secondary filter options scoped to the selected production date and status.
     *
     * @return array{customers: array<int, string>, machines: array<int, string>, inspectors: array<int, string>}
     */
    public function getFilterOptions(string $selectedDate, string $statusFilter = 'all'): array
    {
        if ($selectedDate === '') {
            return [
                'customers' => [],
                'machines' => [],
                'inspectors' => [],
            ];
        }

        $reports = $this->loadCandidateReportsForDate($selectedDate, ['status' => $statusFilter], includeDetailsForProductionDateOnly: true);

        return [
            'customers' => $this->distinctCollectionField($reports, 'customer'),
            'machines' => $this->distinctCollectionField($reports, 'machine_number'),
            'inspectors' => $this->distinctCollectionField($reports, 'inspector'),
        ];
    }

    /**
     * Build the complete single-date IPQC Daily Report payload.
     *
     * @param array<string, string> $filters
     * @param array<int, string> $availableDates
     * @return array<string, mixed>
     */
    public function buildDailyReport(string $selectedDate, array $filters = [], array $availableDates = []): array
    {
        $nav = $this->resolveNavigationDates($availableDates, $selectedDate);

        if ($selectedDate === '') {
            return $this->emptyDailyPayload($nav, $selectedDate);
        }

        $reports = $this->loadReportsForDate($selectedDate, $filters);
        $kpi = $this->aggregateCollectionMetrics($reports);
        $deltas = $this->computePreviousDayDeltas($nav['prev'], $filters, $kpi);
        $shiftBreakdown = $this->buildShiftBreakdown($reports, $selectedDate);
        $alerts = $this->buildQualityAlerts($reports);
        $problems = $this->buildProblemsPayload($reports);
        $matrix = $this->buildReportMatrix($reports);

        return [
            'navigation' => $nav,
            'kpi' => $kpi,
            'deltas' => $deltas,
            'previous_date' => $nav['prev'],
            'shift_breakdown' => $shiftBreakdown,
            'shift_chart' => [
                'labels' => array_map(
                    fn (array $row): string => is_string($row['shift_name'] ?? null) ? $row['shift_name'] : ('Shift ' . $this->toInt($row['shift'] ?? 0)),
                    $shiftBreakdown
                ),
                'pass' => array_map(fn (array $row): int => $this->toInt($row['total_pass'] ?? 0), $shiftBreakdown),
                'reject' => array_map(fn (array $row): int => $this->toInt($row['total_reject'] ?? 0), $shiftBreakdown),
            ],
            'alerts' => $alerts,
            'problem_summary' => $problems['summary'],
            'problem_logs' => $problems['logs'],
            'problem_chart' => $problems['chart'],
            'matrix' => $matrix,
        ];
    }

    /**
     * Build only the flat report matrix for a selected date (used by CSV export).
     *
     * @param array<string, string> $filters
     * @return array<int, array<string, mixed>>
     */
    public function buildReportMatrixForDate(string $selectedDate, array $filters = []): array
    {
        if ($selectedDate === '') {
            return [];
        }

        return $this->buildReportMatrix($this->loadReportsForDate($selectedDate, $filters));
    }

    /**
     * Resolve which production date a report belongs to, rolling early-morning
     * overnight-shift entries (00:00 .. shift end) back to the shift's start date (D - 1).
     */
    public function resolveProductionDate(InspectionReport $report): string
    {
        $inspDate = $this->formatDateYmd($report->inspection_date);
        if ($inspDate === '') {
            return '';
        }

        $shifts = $this->getShiftsConfig();
        $shiftId = (int) $report->shift;
        $shiftCfg = $shifts[$shiftId] ?? null;

        if (! $shiftCfg || ! $shiftCfg['crosses_midnight']) {
            return $inspDate;
        }

        $shiftEnd = $shiftCfg['end'];
        $timezone = $this->getMesTimezone();

        $earliestDetail = $report->detailInspectionReports
            ->sortBy('period')
            ->first();

        if ($earliestDetail !== null) {
            $detailStart = Carbon::parse($earliestDetail->start_datetime);
            if ($detailStart->toDateString() === $inspDate && $detailStart->format('H:i') < $shiftEnd) {
                return Carbon::parse($inspDate)->subDay()->toDateString();
            }
        }

        if ($report->created_at) {
            $createdLocal = Carbon::parse($report->created_at)->setTimezone($timezone);
            if ($createdLocal->toDateString() === $inspDate && $createdLocal->format('H:i') < $shiftEnd) {
                return Carbon::parse($inspDate)->subDay()->toDateString();
            }
        }

        return $inspDate;
    }

    /**
     * Filter an InspectionReport query by MES production date range, accounting for overnight shifts.
     *
     * @param Builder<InspectionReport> $query
     */
    public function applyProductionDateRangeFilter(Builder $query, string $dateFrom, string $dateTo): void
    {
        if ($dateFrom === '' && $dateTo === '') {
            return;
        }

        $overnightIds = $this->getOvernightShiftIds();

        if (empty($overnightIds)) {
            $query
                ->when($dateFrom !== '', fn (Builder $q) => $q->whereDate('inspection_reports.inspection_date', '>=', $dateFrom))
                ->when($dateTo !== '', fn (Builder $q) => $q->whereDate('inspection_reports.inspection_date', '<=', $dateTo));

            return;
        }

        $boundaryDates = [];
        if ($dateFrom !== '') {
            $boundaryDates[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $boundaryDates[] = Carbon::parse($dateTo)->addDay()->toDateString();
        }
        $boundaryDates = array_values(array_unique($boundaryDates));

        $matchingBoundaryIds = InspectionReport::query()
            ->select(['id', 'document_number', 'inspection_date', 'shift', 'created_at'])
            ->whereIn('shift', $overnightIds)
            ->where(function (Builder $q) use ($boundaryDates): void {
                foreach ($boundaryDates as $bDate) {
                    $q->orWhereDate('inspection_date', $bDate);
                }
            })
            ->with(['detailInspectionReports' => fn ($q) => $q->select(['id', 'inspection_report_document_number', 'period', 'start_datetime'])->orderBy('period')])
            ->get()
            ->filter(function (InspectionReport $report) use ($dateFrom, $dateTo): bool {
                $prodDate = $this->resolveProductionDate($report);
                if ($prodDate === '') {
                    return false;
                }
                if ($dateFrom !== '' && $prodDate < $dateFrom) {
                    return false;
                }
                if ($dateTo !== '' && $prodDate > $dateTo) {
                    return false;
                }

                return true;
            })
            ->pluck('id')
            ->all();

        $query->where(function (Builder $q) use ($dateFrom, $dateTo, $overnightIds, $boundaryDates, $matchingBoundaryIds): void {
            // Non-overnight shifts use inspection_date directly
            $q->where(function (Builder $std) use ($dateFrom, $dateTo, $overnightIds): void {
                $std->whereNotIn('inspection_reports.shift', $overnightIds)
                    ->when($dateFrom !== '', fn (Builder $sub) => $sub->whereDate('inspection_reports.inspection_date', '>=', $dateFrom))
                    ->when($dateTo !== '', fn (Builder $sub) => $sub->whereDate('inspection_reports.inspection_date', '<=', $dateTo));
            });

            // Overnight shifts: interior dates (always in range) + resolved boundary IDs
            $q->orWhere(function (Builder $ov) use ($dateFrom, $dateTo, $overnightIds, $boundaryDates, $matchingBoundaryIds): void {
                $ov->whereIn('inspection_reports.shift', $overnightIds)
                    ->where(function (Builder $inner) use ($dateFrom, $dateTo, $boundaryDates, $matchingBoundaryIds): void {
                        $hasInterior = false;

                        if ($dateFrom !== '' && $dateTo !== '') {
                            if ($dateFrom < $dateTo) {
                                $hasInterior = true;
                                $inner->where(function (Builder $range) use ($dateFrom, $dateTo): void {
                                    $range->whereDate('inspection_reports.inspection_date', '>', $dateFrom)
                                        ->whereDate('inspection_reports.inspection_date', '<=', $dateTo);
                                });
                            }
                        } else {
                            $hasInterior = true;
                            $inner->where(function (Builder $range) use ($dateFrom, $dateTo): void {
                                $range->when($dateFrom !== '', fn (Builder $sub) => $sub->whereDate('inspection_reports.inspection_date', '>', $dateFrom))
                                    ->when($dateTo !== '', fn (Builder $sub) => $sub->whereDate('inspection_reports.inspection_date', '<=', $dateTo));
                            });
                        }

                        if (! empty($matchingBoundaryIds)) {
                            $method = $hasInterior ? 'orWhereIn' : 'whereIn';
                            $inner->{$method}('inspection_reports.id', $matchingBoundaryIds);
                        } elseif (! $hasInterior) {
                            $inner->whereRaw('1 = 0');
                        }
                    });
            });
        });
    }

    /**
     * @param array<string, string> $filters
     * @return Collection<int, InspectionReport>
     */
    private function loadReportsForDate(string $selectedDate, array $filters): Collection
    {
        return $this->loadCandidateReportsForDate($selectedDate, $filters, includeDetailsForProductionDateOnly: false);
    }

    /**
     * @param array<string, string> $filters
     * @return Collection<int, InspectionReport>
     */
    private function loadCandidateReportsForDate(
        string $selectedDate,
        array $filters,
        bool $includeDetailsForProductionDateOnly
    ): Collection {
        $overnightIds = $this->getOvernightShiftIds();
        $nextDate = Carbon::parse($selectedDate)->addDay()->toDateString();

        $query = $this->baseFilteredQuery($filters)
            ->where(function (Builder $q) use ($selectedDate, $nextDate, $overnightIds): void {
                $q->where('inspection_date', $selectedDate);

                if (! empty($overnightIds)) {
                    $q->orWhere(function (Builder $sub) use ($nextDate, $overnightIds): void {
                        $sub->where('inspection_date', $nextDate)
                            ->whereIn('shift', $overnightIds);
                    });
                }
            });

        if ($includeDetailsForProductionDateOnly) {
            $query->select(['id', 'document_number', 'inspection_date', 'shift', 'customer', 'machine_number', 'inspector', 'created_at'])
                ->with(['detailInspectionReports' => fn ($q) => $q->select(['id', 'inspection_report_document_number', 'period', 'start_datetime'])->orderBy('period')]);
        } else {
            $query->with($this->matrixRelations());
        }

        return $query
            ->orderBy('shift')
            ->orderBy('machine_number')
            ->orderBy('id')
            ->get()
            ->filter(fn (InspectionReport $report): bool => $this->resolveProductionDate($report) === $selectedDate)
            ->values();
    }

    /**
     * @param array<string, string> $filters
     * @return Builder<InspectionReport>
     */
    private function baseFilteredQuery(array $filters): Builder
    {
        $statusFilter = $filters['status'] ?? 'all';
        $shiftFilter = (string) ($filters['shift'] ?? '');
        $customer = trim((string) ($filters['customer'] ?? ''));
        $machineNumber = trim((string) ($filters['machine_number'] ?? ''));
        $inspector = trim((string) ($filters['inspector'] ?? ''));

        return InspectionReport::query()
            ->when(in_array($statusFilter, ['submitted', 'draft'], true), fn (Builder $q) => $q->where('status', $statusFilter))
            ->when($shiftFilter !== '', fn (Builder $q) => $q->where('shift', (int) $shiftFilter))
            ->when($customer !== '', fn (Builder $q) => $q->where('customer', $customer))
            ->when($machineNumber !== '', fn (Builder $q) => $q->where('machine_number', $machineNumber))
            ->when($inspector !== '', fn (Builder $q) => $q->where('inspector', $inspector));
    }

    /**
     * @return array<int, int>
     */
    private function getOvernightShiftIds(): array
    {
        return array_values(array_map(
            fn (array $shift): int => $shift['id'],
            array_filter($this->getShiftsConfig(), fn (array $shift): bool => $shift['crosses_midnight'])
        ));
    }

    private function getMesTimezone(): string
    {
        $configuredTz = config('mes.timezone');

        return is_string($configuredTz) && $configuredTz !== '' ? $configuredTz : 'Asia/Jakarta';
    }

    private function getDayCutoffTime(): string
    {
        $shifts = $this->getShiftsConfig();
        $standardStarts = array_map(
            fn (array $s): string => $s['start'],
            array_filter($shifts, fn (array $s): bool => ! $s['crosses_midnight'])
        );

        if (! empty($standardStarts)) {
            sort($standardStarts);

            return $standardStarts[0];
        }

        return '07:30';
    }

    private function normalizeTimeHi(string $time): string
    {
        $trimmed = trim($time);
        if (preg_match('/^\d{2}:\d{2}/', $trimmed, $m) === 1) {
            return $m[0];
        }

        return '07:30';
    }

    private function formatDateYmd(mixed $date): string
    {
        if ($date instanceof \DateTimeInterface) {
            return Carbon::instance($date)->toDateString();
        }

        if (! is_string($date) || trim($date) === '') {
            return '';
        }

        try {
            return Carbon::parse($date)->toDateString();
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * @param array{id: int, name: string, start: string, end: string, crosses_midnight: bool} $shiftCfg
     * @return array{window_start: string, window_end: string, window_label: string}
     */
    private function resolveShiftDateWindow(string $selectedDate, array $shiftCfg): array
    {
        if ($selectedDate === '') {
            $suffix = $shiftCfg['crosses_midnight'] ? ' (+1d)' : '';

            return [
                'window_start' => $shiftCfg['start'],
                'window_end' => $shiftCfg['end'],
                'window_label' => "{$shiftCfg['start']} - {$shiftCfg['end']}{$suffix}",
            ];
        }

        $timezone = $this->getMesTimezone();
        $startAt = Carbon::createFromFormat('Y-m-d H:i', "{$selectedDate} {$shiftCfg['start']}", $timezone);
        $endAt = Carbon::createFromFormat('Y-m-d H:i', "{$selectedDate} {$shiftCfg['end']}", $timezone);

        if (! $startAt || ! $endAt) {
            return [
                'window_start' => $shiftCfg['start'],
                'window_end' => $shiftCfg['end'],
                'window_label' => "{$shiftCfg['start']} - {$shiftCfg['end']}",
            ];
        }

        if ($shiftCfg['crosses_midnight']) {
            $endAt->addDay();
            $label = $startAt->format('d M H:i') . ' - ' . $endAt->format('d M H:i');
        } else {
            $label = $startAt->format('d M H:i') . ' - ' . $endAt->format('H:i');
        }

        return [
            'window_start' => $startAt->format('Y-m-d H:i'),
            'window_end' => $endAt->format('Y-m-d H:i'),
            'window_label' => $label,
        ];
    }

    /**
     * @param Collection<int, InspectionReport> $reports
     * @return array<int, string>
     */
    private function distinctCollectionField(Collection $reports, string $field): array
    {
        return $reports
            ->pluck($field)
            ->map(fn (mixed $v): string => is_scalar($v) ? trim((string) $v) : '')
            ->filter(fn (string $v): bool => $v !== '')
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * @param array<int, string> $availableDates
     */
    private function findNearestDate(array $availableDates, string $targetDate): string
    {
        $targetTs = (int) Carbon::parse($targetDate)->timestamp;
        $bestDate = (string) end($availableDates);
        $bestDiff = PHP_INT_MAX;

        foreach ($availableDates as $candidate) {
            $diff = abs((int) Carbon::parse($candidate)->timestamp - $targetTs);
            if ($diff < $bestDiff) {
                $bestDiff = $diff;
                $bestDate = $candidate;
            }
        }

        return $bestDate;
    }

    /**
     * Extract normalized quantity and problem metrics for a single report.
     * Falls back to period detail records when a draft report has no InspectionQuantity row yet.
     *
     * @return array{
     *     output: int,
     *     pass: int,
     *     reject: int,
     *     sampling: int,
     *     ng_sample: int,
     *     pass_rate: float,
     *     reject_rate: float,
     *     ng_sample_rate: float,
     *     problem_count: int,
     *     loss_time: int
     * }
     */
    private function extractReportMetrics(InspectionReport $report): array
    {
        $qty = $report->quantityData;

        if ($qty) {
            $output = (int) $qty->output_quantity;
            $pass = (int) $qty->pass_quantity;
            $reject = (int) $qty->reject_quantity;
            $sampling = (int) $qty->sampling_quantity;
            $ngSample = (int) $qty->ng_sample_quantity;
        } else {
            $details = $report->detailInspectionReports;
            $lotTotal = $this->toInt($details->flatMap->secondInspections->sum(fn ($s): int => (int) ($s->lot_size_quantity ?? 0)));
            $pass = $this->toInt($details->flatMap->judgementData->sum(fn ($j): int => (int) ($j->pass_quantity ?? 0)));
            $reject = $this->toInt($details->flatMap->judgementData->sum(fn ($j): int => (int) ($j->reject_quantity ?? 0)));
            $output = $lotTotal > 0 ? $lotTotal : ($pass + $reject);
            $sampling = $this->toInt($details->flatMap->secondInspections->flatMap->samplingData->sum(fn ($s): int => (int) ($s->quantity ?? 0)));
            $ngSample = $this->toInt($details->flatMap->secondInspections->flatMap->samplingData->sum(fn ($s): int => (int) ($s->ng_quantity ?? 0)));
        }

        $problemCount = $report->problemData->count();
        $lossTime = $this->toInt($report->problemData->sum(fn ($p): int => (int) ($p->cycle_time ?? 0)));

        return [
            'output' => $output,
            'pass' => $pass,
            'reject' => $reject,
            'sampling' => $sampling,
            'ng_sample' => $ngSample,
            'pass_rate' => $output > 0 ? round(($pass / $output) * 100, 1) : 0.0,
            'reject_rate' => $output > 0 ? round(($reject / $output) * 100, 1) : 0.0,
            'ng_sample_rate' => $sampling > 0 ? round(($ngSample / $sampling) * 100, 1) : 0.0,
            'problem_count' => $problemCount,
            'loss_time' => $lossTime,
        ];
    }

    /**
     * @param Collection<int, InspectionReport> $reports
     * @return array{
     *     total_reports: int,
     *     submitted_count: int,
     *     draft_count: int,
     *     active_machines: int,
     *     active_parts: int,
     *     total_output: int,
     *     total_pass: int,
     *     total_reject: int,
     *     pass_rate: float,
     *     reject_rate: float,
     *     total_sampling: int,
     *     total_ng_sample: int,
     *     ng_sample_rate: float,
     *     total_problems: int,
     *     total_loss_time: int
     * }
     */
    private function aggregateCollectionMetrics(Collection $reports): array
    {
        if ($reports->isEmpty()) {
            return $this->zeroKpiMetrics();
        }

        $totalReports = $reports->count();
        $submittedCount = $reports->where('status', 'submitted')->count();
        $draftCount = $reports->where('status', 'draft')->count();

        $totalOutput = 0;
        $totalPass = 0;
        $totalReject = 0;
        $totalSampling = 0;
        $totalNgSample = 0;
        $totalProblems = 0;
        $totalLossTime = 0;

        foreach ($reports as $report) {
            $m = $this->extractReportMetrics($report);
            $totalOutput += $m['output'];
            $totalPass += $m['pass'];
            $totalReject += $m['reject'];
            $totalSampling += $m['sampling'];
            $totalNgSample += $m['ng_sample'];
            $totalProblems += $m['problem_count'];
            $totalLossTime += $m['loss_time'];
        }

        return [
            'total_reports' => $totalReports,
            'submitted_count' => $submittedCount,
            'draft_count' => $draftCount,
            'active_machines' => $reports->pluck('machine_number')->filter()->unique()->count(),
            'active_parts' => $reports->pluck('part_number')->filter()->unique()->count(),
            'total_output' => $totalOutput,
            'total_pass' => $totalPass,
            'total_reject' => $totalReject,
            'pass_rate' => $totalOutput > 0 ? round(($totalPass / $totalOutput) * 100, 1) : 0.0,
            'reject_rate' => $totalOutput > 0 ? round(($totalReject / $totalOutput) * 100, 1) : 0.0,
            'total_sampling' => $totalSampling,
            'total_ng_sample' => $totalNgSample,
            'ng_sample_rate' => $totalSampling > 0 ? round(($totalNgSample / $totalSampling) * 100, 1) : 0.0,
            'total_problems' => $totalProblems,
            'total_loss_time' => $totalLossTime,
        ];
    }

    /**
     * @param array<string, string> $filters
     * @param array<string, int|float> $currentKpi
     * @return ?array<string, int|float>
     */
    private function computePreviousDayDeltas(?string $prevDate, array $filters, array $currentKpi): ?array
    {
        if ($prevDate === null || (int) $currentKpi['total_reports'] === 0) {
            return null;
        }

        $prevReports = $this->loadCandidateReportsForDate($prevDate, $filters, includeDetailsForProductionDateOnly: false);

        if ($prevReports->isEmpty()) {
            return null;
        }

        $prevKpi = $this->aggregateCollectionMetrics($prevReports);

        return [
            'reports' => (int) $currentKpi['total_reports'] - $prevKpi['total_reports'],
            'output' => (int) $currentKpi['total_output'] - $prevKpi['total_output'],
            'pass_rate' => round((float) $currentKpi['pass_rate'] - $prevKpi['pass_rate'], 1),
            'reject_rate' => round((float) $currentKpi['reject_rate'] - $prevKpi['reject_rate'], 1),
            'ng_sample_rate' => round((float) $currentKpi['ng_sample_rate'] - $prevKpi['ng_sample_rate'], 1),
            'loss_time' => (int) $currentKpi['total_loss_time'] - $prevKpi['total_loss_time'],
        ];
    }

    /**
     * @param Collection<int, InspectionReport> $reports
     * @return array<int, array<string, mixed>>
     */
    private function buildShiftBreakdown(Collection $reports, string $selectedDate): array
    {
        $shiftsConfig = $this->getShiftsConfig();
        $configuredIds = array_keys($shiftsConfig);

        $shiftNumbers = collect($configuredIds)
            ->merge($reports->pluck('shift')->filter()->map(fn (mixed $s): int => is_numeric($s) ? (int) $s : 0)->filter())
            ->unique()
            ->sort()
            ->values();

        $rows = [];
        foreach ($shiftNumbers as $shiftNum) {
            $subset = $reports->filter(fn (InspectionReport $r): bool => (int) $r->shift === $shiftNum);
            $agg = $this->aggregateCollectionMetrics($subset);

            $cfg = $shiftsConfig[$shiftNum] ?? [
                'id' => $shiftNum,
                'name' => "Shift {$shiftNum}",
                'start' => '07:30',
                'end' => '15:30',
                'crosses_midnight' => false,
            ];
            $window = $this->resolveShiftDateWindow($selectedDate, $cfg);

            $rows[] = array_merge([
                'shift' => $shiftNum,
                'shift_name' => $cfg['name'],
                'start' => $cfg['start'],
                'end' => $cfg['end'],
                'crosses_midnight' => $cfg['crosses_midnight'],
                'window_start' => $window['window_start'],
                'window_end' => $window['window_end'],
                'window_label' => $window['window_label'],
            ], $agg);
        }

        return $rows;
    }

    /**
     * @param Collection<int, InspectionReport> $reports
     * @return array<string, mixed>
     */
    private function buildQualityAlerts(Collection $reports): array
    {
        $fpiAlerts = [];
        $dimensionAlerts = [];
        $samplingPackagingAlerts = [];
        $completenessAlerts = [];

        foreach ($reports as $report) {
            $baseMeta = [
                'report_id' => $report->id,
                'document_number' => $report->document_number,
                'shift' => $report->shift,
                'machine_number' => $report->machine_number ?: '-',
                'part_number' => $report->part_number ?: '-',
                'part_name' => $report->part_name ?: '-',
            ];

            $fpiAlerts = array_merge($fpiAlerts, $this->collectFpiAlertsForReport($report, $baseMeta));
            $samplingPackagingAlerts = array_merge($samplingPackagingAlerts, $this->collectSamplingPackagingAlertsForReport($report, $baseMeta));
            $dimensionAlerts = array_merge($dimensionAlerts, $this->collectDimensionAlertsForReport($report, $baseMeta));

            $completenessAlert = $this->collectCompletenessAlertForReport($report, $baseMeta);
            if ($completenessAlert !== null) {
                $completenessAlerts[] = $completenessAlert;
            }
        }

        $totalAlerts = count($fpiAlerts) + count($dimensionAlerts) + count($samplingPackagingAlerts) + count($completenessAlerts);

        return [
            'total_count' => $totalAlerts,
            'fpi' => $fpiAlerts,
            'dimensions' => $dimensionAlerts,
            'sampling_packaging' => $samplingPackagingAlerts,
            'completeness' => $completenessAlerts,
        ];
    }

    /**
     * Evaluate a FirstInspection record for appearance NG or >5% weight deviation.
     *
     * @return ?array{issue_type: string, weight_deviation_pct: ?float}
     */
    public function evaluateFirstInspectionIssue(InspectionReport $report, FirstInspection $first): ?array
    {
        $appearanceNg = strtoupper(trim((string) $first->appearance)) !== 'OK';
        $weightDevPct = $this->computeWeightDeviationPercent($report, $first);
        $weightOut = $weightDevPct !== null && $weightDevPct > 5.0;

        if (! $appearanceNg && ! $weightOut) {
            return null;
        }

        $reasons = [];
        if ($appearanceNg) {
            $reasons[] = 'Appearance NG';
        }
        if ($weightOut) {
            $reasons[] = 'Weight Variance (>5%)';
        }

        return [
            'issue_type' => implode(' & ', $reasons),
            'weight_deviation_pct' => $weightDevPct,
        ];
    }

    /**
     * @param array<string, mixed> $baseMeta
     * @return array<int, array<string, mixed>>
     */
    private function collectFpiAlertsForReport(InspectionReport $report, array $baseMeta): array
    {
        $items = [];
        foreach ($report->detailInspectionReports as $detail) {
            foreach ($detail->firstInspections as $first) {
                $evaluation = $this->evaluateFirstInspectionIssue($report, $first);
                if ($evaluation === null) {
                    continue;
                }

                $items[] = array_merge($baseMeta, [
                    'period' => $detail->period,
                    'issue_type' => $evaluation['issue_type'],
                    'appearance' => $first->appearance,
                    'actual_weight' => $first->weight,
                    'std_weight' => $report->weight,
                    'weight_uom' => $first->weight_uom ?: $report->weight_uom,
                    'deviation_pct' => $evaluation['weight_deviation_pct'],
                    'fitting_test' => $first->fitting_test,
                    'remarks' => $first->remarks,
                ]);
            }
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $baseMeta
     * @return array<int, array<string, mixed>>
     */
    private function collectSamplingPackagingAlertsForReport(InspectionReport $report, array $baseMeta): array
    {
        $items = [];
        foreach ($report->detailInspectionReports as $detail) {
            foreach ($detail->secondInspections as $second) {
                foreach ($second->samplingData as $sample) {
                    if (! $this->isSamplingNg($sample)) {
                        continue;
                    }

                    $items[] = array_merge($baseMeta, [
                        'period' => $detail->period,
                        'category' => 'Sampling',
                        'box_label' => $sample->box_label ?: '-',
                        'quantity' => (int) $sample->quantity,
                        'ng_quantity' => (int) ($sample->ng_quantity ?? 0),
                        'judgement' => $sample->appearance,
                        'remarks' => $sample->remarks,
                    ]);
                }

                foreach ($second->packagingData as $pkg) {
                    if (! $this->isPackagingNg($pkg)) {
                        continue;
                    }

                    $items[] = array_merge($baseMeta, [
                        'period' => $detail->period,
                        'category' => 'Packaging',
                        'box_label' => $pkg->box_label ?: '-',
                        'quantity' => (int) $pkg->snp,
                        'ng_quantity' => 0,
                        'judgement' => $pkg->judgement,
                        'remarks' => $pkg->remarks,
                    ]);
                }
            }
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $baseMeta
     * @return array<int, array<string, mixed>>
     */
    private function collectDimensionAlertsForReport(InspectionReport $report, array $baseMeta): array
    {
        $items = [];
        foreach ($report->dimensionData as $dim) {
            if (! $this->isDimensionNg($dim)) {
                continue;
            }

            $items[] = array_merge($baseMeta, [
                'area' => $dim->area ?: 'Unknown Area',
                'lower_limit' => $dim->lower_limit,
                'upper_limit' => $dim->upper_limit,
                'limit_uom' => $dim->limit_uom,
                'actual_value' => $dim->actual_value,
                'remarks' => $dim->remarks,
            ]);
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $baseMeta
     * @return ?array<string, mixed>
     */
    private function collectCompletenessAlertForReport(InspectionReport $report, array $baseMeta): ?array
    {
        $missingSignoffs = [];
        if (empty($report->inspector_autograph)) {
            $missingSignoffs[] = 'Inspector';
        }
        if (empty($report->leader_autograph)) {
            $missingSignoffs[] = 'Leader';
        }
        if (empty($report->head_autograph)) {
            $missingSignoffs[] = 'Section Head';
        }

        $filledPeriods = $report->detailInspectionReports->pluck('period')->unique()->sort()->values()->all();
        $status = $report->status ?: 'draft';

        if ($status !== 'draft' && empty($missingSignoffs) && ! empty($filledPeriods)) {
            return null;
        }

        return array_merge($baseMeta, [
            'status' => $status,
            'filled_periods' => $filledPeriods,
            'missing_signoffs' => $missingSignoffs,
        ]);
    }

    private function isSamplingNg(InspectionSampling $sample): bool
    {
        return strtoupper(trim((string) $sample->appearance)) === 'NG' || ((int) ($sample->ng_quantity ?? 0) > 0);
    }

    private function isPackagingNg(InspectionPackaging $pkg): bool
    {
        return strtoupper(trim((string) $pkg->judgement)) === 'NG';
    }

    private function isDimensionNg(InspectionDimension $dim): bool
    {
        return strtoupper(trim((string) $dim->judgement)) === 'NG';
    }

    private function computeWeightDeviationPercent(InspectionReport $report, FirstInspection $firstInspection): ?float
    {
        if ((float) $report->weight <= 0 || $firstInspection->weight <= 0) {
            return null;
        }

        $headerUom = strtolower(trim((string) $report->weight_uom));
        $firstUom = strtolower(trim((string) ($firstInspection->weight_uom ?: $report->weight_uom)));
        if ($headerUom !== '' && $firstUom !== '' && $headerUom !== $firstUom) {
            return null;
        }

        return round(abs((float) $firstInspection->weight - (float) $report->weight) / (float) $report->weight * 100, 1);
    }

    /**
     * @param Collection<int, InspectionReport> $reports
     * @return array<string, mixed>
     */
    private function buildProblemsPayload(Collection $reports): array
    {
        $logs = [];
        $grouped = [];

        foreach ($reports as $report) {
            foreach ($report->problemData as $problem) {
                $type = trim((string) $problem->type) ?: 'OTHER PROBLEM';
                $lossTime = (int) ($problem->cycle_time ?? 0);

                $logs[] = [
                    'report_id' => $report->id,
                    'document_number' => $report->document_number,
                    'shift' => $report->shift,
                    'machine_number' => $report->machine_number ?: '-',
                    'part_number' => $report->part_number ?: '-',
                    'type' => $type,
                    'time' => $problem->time ? substr((string) $problem->time, 0, 5) : '-',
                    'cycle_time' => $lossTime,
                    'remarks' => $problem->remarks,
                ];

                if (! isset($grouped[$type])) {
                    $grouped[$type] = [
                        'type' => $type,
                        'count' => 0,
                        'loss_time' => 0,
                    ];
                }
                $grouped[$type]['count']++;
                $grouped[$type]['loss_time'] += $lossTime;
            }
        }

        usort($logs, fn (array $a, array $b): int => strcmp((string) $a['time'], (string) $b['time']));
        $summary = array_values($grouped);
        usort($summary, fn (array $a, array $b): int => ($b['loss_time'] <=> $a['loss_time']) ?: ($b['count'] <=> $a['count']));

        return [
            'summary' => $summary,
            'logs' => $logs,
            'chart' => [
                'labels' => array_map(fn (array $row): string => $row['type'], $summary),
                'counts' => array_map(fn (array $row): int => $row['count'], $summary),
                'loss_times' => array_map(fn (array $row): int => $row['loss_time'], $summary),
            ],
        ];
    }

    /**
     * @param Collection<int, InspectionReport> $reports
     * @return array<int, array<string, mixed>>
     */
    private function buildReportMatrix(Collection $reports): array
    {
        return $reports->map(fn (InspectionReport $report): array => $this->mapReportToMatrixRow($report))->values()->all();
    }

    /**
     * Eager-loading relations required to build a 1-line matrix row without N+1 queries.
     *
     * @return array<int|string, mixed>
     */
    public function matrixRelations(): array
    {
        return [
            'quantityData',
            'problemData',
            'dimensionData',
            'detailInspectionReports' => fn ($q) => $q->orderBy('period'),
            'detailInspectionReports.firstInspections',
            'detailInspectionReports.secondInspections.samplingData',
            'detailInspectionReports.secondInspections.packagingData',
            'detailInspectionReports.judgementData',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function matrixCsvHeaders(): array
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
            'Part Weight',
            'Weight UOM',
            'FPI P1 Weight',
            'FPI P2 Weight',
            'FPI P3 Weight',
            'FPI P4 Weight',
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
    public function formatMatrixCsvRow(array $row, string $dateLabel): array
    {
        $periods = is_array($row['periods_filled'] ?? null) ? $row['periods_filled'] : [];
        $periodsStr = empty($periods)
            ? 'None'
            : implode(',', array_map(fn (mixed $p): string => 'P' . (is_scalar($p) ? (string) $p : ''), $periods));

        $signatures = is_array($row['signatures'] ?? null) ? $row['signatures'] : [];
        $fpiWeights = is_array($row['fpi_weights'] ?? null) ? $row['fpi_weights'] : [];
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
            is_numeric($row['part_weight'] ?? null) ? (float) $row['part_weight'] : '',
            $this->csvSafe($row['weight_uom'] ?? ''),
            is_numeric($fpiWeights[1] ?? null) ? (float) $fpiWeights[1] : '',
            is_numeric($fpiWeights[2] ?? null) ? (float) $fpiWeights[2] : '',
            is_numeric($fpiWeights[3] ?? null) ? (float) $fpiWeights[3] : '',
            is_numeric($fpiWeights[4] ?? null) ? (float) $fpiWeights[4] : '',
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
    public function csvSafe(mixed $value): string
    {
        $str = is_scalar($value) ? (string) $value : '';
        if ($str !== '' && preg_match('/^(?:[\t\r\n]|\s*[=+\-@])/', $str) === 1) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * @return array<string, mixed>
     */
    public function mapReportToMatrixRow(InspectionReport $report): array
    {
        $metrics = $this->extractReportMetrics($report);
        $filledPeriods = $report->detailInspectionReports->pluck('period')->unique()->sort()->values()->all();
        $shiftsConfig = $this->getShiftsConfig();
        $shiftId = (int) $report->shift;
        $shiftName = $shiftsConfig[$shiftId]['name'] ?? "Shift {$shiftId}";

        $fpiInspections = $report->detailInspectionReports
            ->flatMap(fn (DetailInspectionReport $detail) => $detail->firstInspections);

        $fpiNgCount = $fpiInspections
            ->filter(fn (FirstInspection $first): bool => $this->evaluateFirstInspectionIssue($report, $first) !== null)
            ->count();

        $actualCycleTimes = $fpiInspections
            ->map(fn (FirstInspection $first): ?float => InspectionReport::normalizeCycleTime($first->production_cycle_time))
            ->filter(fn (?float $ct): bool => $ct !== null);

        $stdCycleTime = InspectionReport::normalizeCycleTime($report->production_cycle_time);
        $avgActualCycleTime = $actualCycleTimes->isNotEmpty()
            ? round((float) $actualCycleTimes->avg(), 1)
            : null;

        $fpiWeights = [];
        foreach ([1, 2, 3, 4] as $periodNum) {
            $detail = $report->detailInspectionReports->firstWhere('period', $periodNum);
            $first = $detail?->firstInspections->first();
            $fpiWeights[$periodNum] = ($first && $first->weight !== null) ? (float) $first->weight : null;
        }

        $dimNgCount = $report->dimensionData
            ->filter(fn (InspectionDimension $dim): bool => $this->isDimensionNg($dim))
            ->count();

        $secondInspections = $report->detailInspectionReports->flatMap->secondInspections;

        $sampleNgCount = $secondInspections
            ->flatMap->samplingData
            ->filter(fn (InspectionSampling $sample): bool => $this->isSamplingNg($sample))
            ->count();

        $pkgNgCount = $secondInspections
            ->flatMap->packagingData
            ->filter(fn (InspectionPackaging $pkg): bool => $this->isPackagingNg($pkg))
            ->count();

        return [
            'id' => $report->id,
            'document_number' => $report->document_number,
            'status' => $report->status ?: 'draft',
            'shift' => $report->shift,
            'shift_name' => $shiftName,
            'customer' => $report->customer ?: '-',
            'machine_number' => $report->machine_number ?: '-',
            'part_number' => $report->part_number ?: '-',
            'part_name' => $report->part_name ?: '-',
            'operator' => $report->operator ?: '-',
            'inspector' => $report->inspector ?: '-',
            'std_cycle_time' => $stdCycleTime,
            'avg_actual_cycle_time' => $avgActualCycleTime,
            'part_weight' => $report->weight !== null ? (float) $report->weight : null,
            'weight_uom' => $report->weight_uom ?: '',
            'fpi_weights' => $fpiWeights,
            'periods_filled' => $filledPeriods,
            'output_quantity' => $metrics['output'],
            'pass_quantity' => $metrics['pass'],
            'reject_quantity' => $metrics['reject'],
            'pass_rate' => $metrics['pass_rate'],
            'reject_rate' => $metrics['reject_rate'],
            'sampling_quantity' => $metrics['sampling'],
            'ng_sample_quantity' => $metrics['ng_sample'],
            'ng_sample_rate' => $metrics['ng_sample_rate'],
            'problem_count' => $metrics['problem_count'],
            'loss_time' => $metrics['loss_time'],
            'fpi_ng_count' => $fpiNgCount,
            'dim_ng_count' => $dimNgCount,
            'sample_ng_count' => $sampleNgCount,
            'pkg_ng_count' => $pkgNgCount,
            'signatures' => [
                'inspector' => ! empty($report->inspector_autograph),
                'leader' => ! empty($report->leader_autograph),
                'head' => ! empty($report->head_autograph),
            ],
        ];
    }

    private function toInt(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * @return array{
     *     total_reports: int,
     *     submitted_count: int,
     *     draft_count: int,
     *     active_machines: int,
     *     active_parts: int,
     *     total_output: int,
     *     total_pass: int,
     *     total_reject: int,
     *     pass_rate: float,
     *     reject_rate: float,
     *     total_sampling: int,
     *     total_ng_sample: int,
     *     ng_sample_rate: float,
     *     total_problems: int,
     *     total_loss_time: int
     * }
     */
    private function zeroKpiMetrics(): array
    {
        return [
            'total_reports' => 0,
            'submitted_count' => 0,
            'draft_count' => 0,
            'active_machines' => 0,
            'active_parts' => 0,
            'total_output' => 0,
            'total_pass' => 0,
            'total_reject' => 0,
            'pass_rate' => 0.0,
            'reject_rate' => 0.0,
            'total_sampling' => 0,
            'total_ng_sample' => 0,
            'ng_sample_rate' => 0.0,
            'total_problems' => 0,
            'total_loss_time' => 0,
        ];
    }

    /**
     * @param array<string, mixed> $nav
     * @return array<string, mixed>
     */
    private function emptyDailyPayload(array $nav, string $selectedDate): array
    {
        $shiftWindows = $this->getShiftWindowOptions($selectedDate);
        $shiftBreakdown = array_map(
            fn (array $cfg): array => array_merge([
                'shift' => $cfg['id'],
                'shift_name' => $cfg['name'],
                'start' => $cfg['start'],
                'end' => $cfg['end'],
                'crosses_midnight' => $cfg['crosses_midnight'],
                'window_start' => $cfg['window_start'],
                'window_end' => $cfg['window_end'],
                'window_label' => $cfg['window_label'],
            ], $this->zeroKpiMetrics()),
            $shiftWindows
        );

        return [
            'navigation' => $nav,
            'kpi' => $this->zeroKpiMetrics(),
            'deltas' => null,
            'previous_date' => $nav['prev'],
            'shift_breakdown' => $shiftBreakdown,
            'shift_chart' => [
                'labels' => array_map(fn (array $cfg): string => $cfg['name'], $shiftWindows),
                'pass' => array_fill(0, count($shiftWindows), 0),
                'reject' => array_fill(0, count($shiftWindows), 0),
            ],
            'alerts' => [
                'total_count' => 0,
                'fpi' => [],
                'dimensions' => [],
                'sampling_packaging' => [],
                'completeness' => [],
            ],
            'problem_summary' => [],
            'problem_logs' => [],
            'problem_chart' => [
                'labels' => [],
                'counts' => [],
                'loss_times' => [],
            ],
            'matrix' => [],
        ];
    }
}
