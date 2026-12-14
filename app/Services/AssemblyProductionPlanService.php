<?php

namespace App\Services;

use App\Models\AssemblyDailyReport;
use App\Models\AssemblyProductionPlan;
use App\Models\AssemblyProductionPlanItem;
use App\Models\AssemblyReportJob;
use Illuminate\Support\Facades\DB;

class AssemblyProductionPlanService
{
    public function getOrCreatePlanForDate(string $date, ?int $userId = null): AssemblyProductionPlan
    {
        return AssemblyProductionPlan::firstOrCreate(
            ['plan_date' => $date],
            [
                'status' => AssemblyProductionPlan::STATUS_DRAFT,
                'created_by' => $userId,
            ]
        );
    }

    public function cloneFromDate(string $sourceDate, AssemblyProductionPlan $targetPlan): int
    {
        $sourcePlan = AssemblyProductionPlan::with('items')
            ->whereDate('plan_date', $sourceDate)
            ->first();

        if (! $sourcePlan || $sourcePlan->items->isEmpty()) {
            return 0;
        }

        $copied = 0;

        DB::transaction(function () use ($sourcePlan, $targetPlan, &$copied) {
            foreach ($sourcePlan->items as $item) {
                $nextSeq = (int) ($targetPlan->items()
                    ->where('line_code', $item->line_code)
                    ->where('shift', $item->shift)
                    ->max('seq_no') ?? 0) + 1;

                AssemblyProductionPlanItem::create([
                    'plan_id' => $targetPlan->id,
                    'line_code' => $item->line_code,
                    'shift' => $item->shift,
                    'seq_no' => $nextSeq,
                    'pic_operator_id' => $item->pic_operator_id,
                    'part_no' => $item->part_no,
                    'part_name' => $item->part_name,
                    'customer_name' => $item->customer_name,
                    'spk_no' => $item->spk_no,
                    'plan_qty' => $item->plan_qty,
                    'target_per_hour' => $item->target_per_hour,
                    'mp_plan' => $item->mp_plan,
                    'notes' => $item->notes,
                ]);
                $copied++;
            }
        });

        return $copied;
    }

    /**
     * Non-destructive sync of AssemblyProductionPlan items into AssemblyDailyReport & AssemblyReportJob.
     *
     * @return array{created: int, updated: int, deleted_unstarted: int, skipped_started: int, skipped_locked: int}
     */
    public function releaseAndSyncToReports(AssemblyProductionPlan $plan, ?int $userId = null): array
    {
        $plan->load('items');

        $stats = [
            'created' => 0,
            'updated' => 0,
            'deleted_unstarted' => 0,
            'skipped_started' => 0,
            'skipped_locked' => 0,
        ];

        DB::transaction(function () use ($plan, $userId, &$stats) {
            $grouped = $plan->items->groupBy(fn ($item) => $item->line_code . '|' . $item->shift);

            foreach ($grouped as $items) {
                $first = $items->first();
                $lineCode = $first->line_code;
                $shift = (int) $first->shift;
                $shiftStart = config("assembly.shifts.{$shift}.start");

                $report = AssemblyDailyReport::firstOrCreate(
                    [
                        'report_date' => $plan->plan_date->toDateString(),
                        'line_code' => $lineCode,
                        'shift' => $shift,
                    ],
                    [
                        'status' => AssemblyDailyReport::STATUS_DRAFT,
                        'editor_id' => $first->pic_operator_id,
                        'created_by' => $userId,
                    ]
                );

                if ($report->isLocked()) {
                    $stats['skipped_locked'] += $items->count();

                    continue;
                }

                // Pre-fill editor_id from PIC if still unset on draft
                if (! $report->editor_id && $first->pic_operator_id) {
                    $report->update(['editor_id' => $first->pic_operator_id]);
                }

                $activePlanItemIds = $items->pluck('id')->all();

                // Remove unstarted planned jobs that were removed from this line/shift plan
                $staleJobs = AssemblyReportJob::where('report_id', $report->id)
                    ->where('source', AssemblyReportJob::SOURCE_PLAN)
                    ->whereNotIn('plan_item_id', $activePlanItemIds)
                    ->get();

                foreach ($staleJobs as $stale) {
                    if ($this->hasJobStarted($stale)) {
                        $stats['skipped_started']++;
                    } else {
                        $stale->delete();
                        $stats['deleted_unstarted']++;
                    }
                }

                foreach ($items as $item) {
                    $existing = AssemblyReportJob::where('report_id', $report->id)
                        ->where('plan_item_id', $item->id)
                        ->first();

                    if ($existing) {
                        if ($this->hasJobStarted($existing)) {
                            $stats['skipped_started']++;

                            continue;
                        }

                        $existing->update([
                            'seq_no' => $item->seq_no,
                            'spk_no' => $item->spk_no,
                            'customer_name' => $item->customer_name,
                            'part_no' => $item->part_no,
                            'part_name' => $item->part_name,
                            'plan_qty' => $item->plan_qty,
                            'target_per_hour' => $item->target_per_hour,
                            'mp_plan' => $item->mp_plan,
                        ]);
                        $stats['updated']++;
                    } else {
                        AssemblyReportJob::create([
                            'report_id' => $report->id,
                            'plan_item_id' => $item->id,
                            'seq_no' => $item->seq_no,
                            'spk_no' => $item->spk_no,
                            'customer_name' => $item->customer_name,
                            'part_no' => $item->part_no,
                            'part_name' => $item->part_name,
                            'plan_qty' => $item->plan_qty,
                            'target_per_hour' => $item->target_per_hour,
                            'mp_plan' => $item->mp_plan,
                            'start_time' => $shiftStart,
                            'break_minutes' => 0,
                            'source' => AssemblyReportJob::SOURCE_PLAN,
                            'is_unplanned' => false,
                        ]);
                        $stats['created']++;
                    }
                }
            }

            $plan->update([
                'status' => AssemblyProductionPlan::STATUS_RELEASED,
                'released_at' => now(),
            ]);
        });

        return $stats;
    }

    public function hasJobStarted(AssemblyReportJob $job): bool
    {
        if ((int) $job->output_qty > 0 || (int) $job->ng_qty > 0) {
            return true;
        }

        return $job->hourlyOutputs()->exists()
            || $job->manpower()->exists()
            || $job->downtimes()->exists()
            || $job->ngDetails()->exists()
            || $job->materials()->exists()
            || $job->setupChecks()->exists();
    }
}
