<?php

namespace App\Http\Controllers;

use App\Models\AssemblyDailyReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssemblyDailyReportController extends Controller
{
    public function index(Request $request): View
    {
        $lines = config('assembly.lines', []);
        $shifts = config('assembly.shifts', []);

        $date = (string) $request->query('date', now()->toDateString());
        $shift = (int) $request->query('shift', 1);
        if (! array_key_exists($shift, $shifts)) {
            $shift = 1;
        }

        $reports = AssemblyDailyReport::with([
            'editor',
            'qc',
            'jobs.downtimes',
        ])
            ->whereDate('report_date', $date)
            ->where('shift', $shift)
            ->get()
            ->keyBy('line_code');

        $rows = [];
        $totalOutput = 0;
        $totalNg = 0;
        $totalDowntime = 0;
        $submittedCount = 0;

        foreach ($lines as $code => $lineCfg) {
            $report = $reports->get($code);
            $output = 0;
            $ng = 0;
            $downtime = 0;
            $jobsCount = 0;

            if ($report) {
                $jobsCount = $report->jobs->count();
                foreach ($report->jobs as $job) {
                    $output += (int) $job->output_qty;
                    $ng += (int) $job->ng_qty;
                    $downtime += (int) $job->downtimes->sum('minutes');
                }
                if (in_array($report->status, [AssemblyDailyReport::STATUS_SUBMITTED, AssemblyDailyReport::STATUS_APPROVED], true)) {
                    $submittedCount++;
                }
            }

            $totalOutput += $output;
            $totalNg += $ng;
            $totalDowntime += $downtime;

            $rows[] = [
                'code' => $code,
                'label' => $lineCfg['label'],
                'report' => $report,
                'jobs_count' => $jobsCount,
                'output_qty' => $output,
                'ng_qty' => $ng,
                'downtime_minutes' => $downtime,
                'status' => $report?->status ?? 'missing',
            ];
        }

        $kpis = [
            'total_output' => $totalOutput,
            'total_ng' => $totalNg,
            'ng_rate' => $totalOutput > 0 ? round(($totalNg / $totalOutput) * 100, 2) : 0.0,
            'total_downtime' => $totalDowntime,
            'submitted_count' => $submittedCount,
            'total_lines' => count($lines),
        ];

        return view('assembly.reports.index', compact('date', 'shift', 'shifts', 'rows', 'kpis'));
    }

    public function print(AssemblyDailyReport $report): View
    {
        $report->load([
            'editor',
            'qc',
            'approver',
            'jobs.hourlyOutputs',
            'jobs.manpower.operator',
            'jobs.downtimes',
            'jobs.ngDetails.defect',
            'jobs.materials',
            'jobs.setupChecks',
        ]);

        return view('assembly.reports.print', [
            'report' => $report,
            'docs' => config('assembly.documents', []),
            'downtimeCategories' => config('assembly.downtime_categories', []),
            'stations' => config('assembly.manpower_stations', []),
        ]);
    }

    public function launcher(Request $request): View
    {
        $lines = config('assembly.lines', []);
        $shifts = config('assembly.shifts', []);

        $defaultDate = $request->query('date', now()->toDateString());
        $defaultLine = strtoupper((string) $request->query('line', ''));
        if (! array_key_exists($defaultLine, $lines)) {
            $defaultLine = array_key_first($lines) ?? 'A';
        }

        $defaultShift = (int) $request->query('shift', 1);
        if (! array_key_exists($defaultShift, $shifts)) {
            $defaultShift = 1;
        }

        $recentReports = AssemblyDailyReport::withCount('jobs')
            ->orderByDesc('report_date')
            ->orderBy('line_code')
            ->orderBy('shift')
            ->limit(8)
            ->get();

        return view('assembly.reports.launcher', compact(
            'lines',
            'shifts',
            'defaultDate',
            'defaultLine',
            'defaultShift',
            'recentReports'
        ));
    }

    public function openOrCreate(Request $request): RedirectResponse
    {
        $lineKeys = array_keys(config('assembly.lines', []));
        $shiftKeys = array_keys(config('assembly.shifts', []));

        $validated = $request->validate([
            'report_date' => ['required', 'date'],
            'line_code' => ['required', 'string', Rule::in($lineKeys)],
            'shift' => ['required', 'integer', Rule::in($shiftKeys)],
        ]);

        $report = AssemblyDailyReport::firstOrCreate(
            [
                'report_date' => $validated['report_date'],
                'line_code' => $validated['line_code'],
                'shift' => (int) $validated['shift'],
            ],
            [
                'status' => AssemblyDailyReport::STATUS_DRAFT,
                'created_by' => $request->user()?->id,
            ]
        );

        return redirect()->route('assembly.reports.edit', $report);
    }

    public function destroy(AssemblyDailyReport $report): RedirectResponse
    {
        if ($report->isLocked()) {
            return back()->withErrors(['report' => 'Hanya laporan berstatus draft yang dapat dihapus.']);
        }

        $report->delete();

        return back()->with('success', 'Draft laporan berhasil dihapus.');
    }
}
