<?php

namespace Tests\Feature\Assembly;

use App\Models\AssemblyDailyReport;
use App\Models\AssemblyLineOperator;
use App\Models\AssemblyProductionPlan;
use App\Models\AssemblyProductionPlanItem;
use App\Models\AssemblyReportJob;
use App\Models\MasterListItem;
use App\Models\Permission;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssemblyProductionPlanSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_floor_is_configured_on_all_14_assembly_lines(): void
    {
        $lines = config('assembly.lines');
        $this->assertCount(14, $lines);
        foreach ($lines as $code => $line) {
            $this->assertContains($line['floor'], [1, 2], "Line {$code} must define floor 1 or 2.");
        }
    }

    public function test_unique_constraint_blocks_duplicate_plan_for_same_date(): void
    {
        AssemblyProductionPlan::create(['plan_date' => '2026-12-14', 'status' => AssemblyProductionPlan::STATUS_DRAFT]);

        $this->expectException(QueryException::class);

        AssemblyProductionPlan::create(['plan_date' => '2026-12-14', 'status' => AssemblyProductionPlan::STATUS_DRAFT]);
    }

    public function test_plan_item_links_to_master_list_item_operator_and_report_job(): void
    {
        MasterListItem::create([
            'item_code' => '75830B000P',
            'item_name' => 'COVER ENG UNDER ASSY 5H45',
            'customer_code' => 'IKUYO',
        ]);

        $pic = AssemblyLineOperator::create([
            'nickname' => 'AGUNG',
            'full_name' => 'AGUNG DWI LAKSONO',
        ]);

        $plan = AssemblyProductionPlan::create(['plan_date' => '2026-12-14']);
        $item = AssemblyProductionPlanItem::create([
            'plan_id' => $plan->id,
            'line_code' => 'J',
            'shift' => 1,
            'seq_no' => 1,
            'pic_operator_id' => $pic->id,
            'part_no' => '75830B000P',
            'part_name' => 'COVER ENG UNDER ASSY 5H45',
            'customer_name' => 'IKUYO',
            'plan_qty' => 200,
            'target_per_hour' => 80,
            'mp_plan' => 3,
        ]);

        $this->assertSame(2.5, $item->estimated_hours);
        $this->assertSame('AGUNG', $item->picOperator->nickname);
        $this->assertSame('COVER ENG UNDER ASSY 5H45', $item->masterItem->item_name);

        $report = AssemblyDailyReport::create([
            'report_date' => '2026-12-14',
            'line_code' => 'J',
            'shift' => 1,
        ]);

        $job = AssemblyReportJob::create([
            'report_id' => $report->id,
            'plan_item_id' => $item->id,
            'seq_no' => 1,
            'part_no' => $item->part_no,
            'plan_qty' => $item->plan_qty,
            'target_per_hour' => $item->target_per_hour,
            'source' => AssemblyReportJob::SOURCE_PLAN,
            'is_unplanned' => false,
        ]);

        $this->assertSame($item->id, $job->planItem->id);
        $this->assertTrue(Permission::where('name', 'assembly.plans.manage')->exists());
    }
}
