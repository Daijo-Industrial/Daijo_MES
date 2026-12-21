<?php

namespace Tests\Feature\Assembly;

use App\Livewire\Assembly\DailyReportForm;
use App\Livewire\Assembly\ProductionPlanManager;
use App\Models\AssemblyDailyReport;
use App\Models\AssemblyLineOperator;
use App\Models\AssemblyProductionPlan;
use App\Models\AssemblyProductionPlanItem;
use App\Models\AssemblyReportJob;
use App\Models\MasterListItem;
use App\Models\Role;
use App\Models\User;
use App\Services\AssemblyProductionPlanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssemblyProductionPlanTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['is_superuser' => true]);
    }

    public function test_livewire_plan_manager_creates_clones_and_releases_to_lines(): void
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

        // Seed yesterday's plan for clone test
        $yesterday = AssemblyProductionPlan::create(['plan_date' => '2026-12-13']);
        AssemblyProductionPlanItem::create([
            'plan_id' => $yesterday->id,
            'line_code' => 'E',
            'shift' => 1,
            'seq_no' => 1,
            'part_no' => '28452B000P',
            'plan_qty' => 630,
            'mp_plan' => 5,
        ]);

        Livewire::actingAs($this->user)
            ->test(ProductionPlanManager::class)
            ->call('loadPlanForDate', '2026-12-14')
            ->call('clonePreviousDay')
            ->call('openLineAdd', 'J')
            ->set('partSearch', '75830B000P')
            ->call('pickMasterItem', '75830B000P')
            ->set('selectedShift', 1)
            ->set('picOperatorId', $pic->id)
            ->set('planQty', 201)
            ->set('targetPerHour', 80)
            ->set('mpPlan', 3)
            ->call('addItem')
            ->call('releaseToLines')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('assembly_production_plans', [
            'plan_date' => '2026-12-14',
            'status' => AssemblyProductionPlan::STATUS_RELEASED,
        ]);

        $reportJ = AssemblyDailyReport::whereDate('report_date', '2026-12-14')
            ->where('line_code', 'J')
            ->where('shift', 1)
            ->first();

        $this->assertNotNull($reportJ);
        $this->assertSame($pic->id, $reportJ->editor_id);

        $this->assertDatabaseHas('assembly_report_jobs', [
            'report_id' => $reportJ->id,
            'part_no' => '75830B000P',
            'plan_qty' => 201,
            'target_per_hour' => 80,
            'mp_plan' => 3,
            'source' => AssemblyReportJob::SOURCE_PLAN,
            'is_unplanned' => false,
        ]);
    }

    public function test_non_destructive_resync_skips_started_jobs_and_locked_reports(): void
    {
        $plan = AssemblyProductionPlan::create(['plan_date' => '2026-12-14']);

        $unstartedItem = AssemblyProductionPlanItem::create([
            'plan_id' => $plan->id,
            'line_code' => 'A',
            'shift' => 1,
            'seq_no' => 1,
            'part_no' => 'D0B33200',
            'plan_qty' => 140,
        ]);

        $startedItem = AssemblyProductionPlanItem::create([
            'plan_id' => $plan->id,
            'line_code' => 'B',
            'shift' => 1,
            'seq_no' => 1,
            'part_no' => '76912C021P',
            'plan_qty' => 75,
        ]);

        $service = new AssemblyProductionPlanService;
        $firstStats = $service->releaseAndSyncToReports($plan, $this->user->id);
        $this->assertSame(2, $firstStats['created']);

        // Floor logs output on Line B's job
        $jobB = AssemblyReportJob::where('plan_item_id', $startedItem->id)->first();
        $jobB->update(['output_qty' => 50, 'ok_qty' => 50]);

        // Planner updates both items and re-releases
        $unstartedItem->update(['plan_qty' => 200]);
        $startedItem->update(['plan_qty' => 999]);

        $secondStats = $service->releaseAndSyncToReports($plan->fresh(), $this->user->id);

        $this->assertSame(1, $secondStats['updated']);
        $this->assertSame(1, $secondStats['skipped_started']);

        // Unstarted job A updated to 200, started job B preserved at 75
        $this->assertSame(200, AssemblyReportJob::where('plan_item_id', $unstartedItem->id)->value('plan_qty'));
        $this->assertSame(75, $jobB->fresh()->plan_qty);
    }

    public function test_floor_form_uses_process_first_ux_for_planned_jobs_and_tags_unplanned_swaps(): void
    {
        $report = AssemblyDailyReport::create([
            'report_date' => '2026-12-14',
            'line_code' => 'J',
            'shift' => 1,
        ]);

        $plannedJob = AssemblyReportJob::create([
            'report_id' => $report->id,
            'seq_no' => 1,
            'part_no' => '75830B000P',
            'part_name' => 'COVER ENG UNDER ASSY 5H45',
            'plan_qty' => 201,
            'target_per_hour' => 80,
            'mp_plan' => 3,
            'source' => AssemblyReportJob::SOURCE_PLAN,
            'is_unplanned' => false,
        ]);

        // Opens directly on hourly tab, displays read-only Plan badge & Target/jam
        $comp = Livewire::actingAs($this->user)
            ->test(DailyReportForm::class, ['report' => $report])
            ->assertSet('activeTab', 'hourly')
            ->assertSee('Plan: 201 pcs')
            ->assertSee('Target: 80/jam')
            ->assertSee('Target: 80 pcs/jam.')
            ->set('activeTab', 'produksi')
            ->set('jobPlanQty', 999)
            ->set('jobMpActual', 3)
            ->call('saveActiveJob')
            ->assertHasNoErrors();

        // Planner's plan_qty is preserved while process param mp_actual saves
        $this->assertSame(201, $plannedJob->fresh()->plan_qty);
        $this->assertSame(3, $plannedJob->fresh()->mp_actual);

        // Floor adds an urgent unplanned/swap job
        $comp->set('manualPartMode', true)
            ->set('newPartNo', '82871C000P-1')
            ->call('addJob')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('assembly_report_jobs', [
            'report_id' => $report->id,
            'part_no' => '82871C000P-1',
            'source' => AssemblyReportJob::SOURCE_FLOOR,
            'is_unplanned' => true,
        ]);
    }

    public function test_plan_manager_defaults_to_az_view_and_calendar_shows_per_date_job_badges(): void
    {
        $plan1 = AssemblyProductionPlan::create(['plan_date' => '2026-12-21']);
        AssemblyProductionPlanItem::create([
            'plan_id' => $plan1->id,
            'line_code' => 'A',
            'shift' => 1,
            'seq_no' => 1,
            'part_no' => 'D0B33200',
            'plan_qty' => 100,
        ]);
        AssemblyProductionPlanItem::create([
            'plan_id' => $plan1->id,
            'line_code' => 'B',
            'shift' => 1,
            'seq_no' => 1,
            'part_no' => '76912C021P',
            'plan_qty' => 75,
        ]);

        $plan2 = AssemblyProductionPlan::create(['plan_date' => '2026-12-22']);
        AssemblyProductionPlanItem::create([
            'plan_id' => $plan2->id,
            'line_code' => 'C',
            'shift' => 1,
            'seq_no' => 1,
            'part_no' => '62040B000P',
            'plan_qty' => 50,
        ]);

        $comp = Livewire::actingAs($this->user)
            ->test(ProductionPlanManager::class)
            ->set('planDate', '2026-12-21')
            ->assertSet('viewMode', 'floor')
            ->assertSee('2 job')
            ->assertSee('Floor 1')
            ->assertSee('Floor 2')
            ->call('toggleCalendar')
            ->assertSet('showCalendar', true)
            ->call('selectCalendarDate', '2026-12-22')
            ->assertSet('showCalendar', false)
            ->assertSet('planDate', '2026-12-22')
            ->assertSee('1 job')
            ->set('viewMode', 'az')
            ->assertDontSee('Floor 1');
    }

    public function test_focused_line_modal_keeps_shift_pic_mp_sticky_for_multi_job_entry_and_reorders(): void
    {
        $pic = AssemblyLineOperator::create(['nickname' => 'IQBAL', 'full_name' => 'IQBAL FADULLOH']);

        $comp = Livewire::actingAs($this->user)
            ->test(ProductionPlanManager::class)
            ->call('loadPlanForDate', '2026-12-21')
            ->call('openLineAdd', 'B')
            ->set('selectedShift', 2)
            ->set('picOperatorId', $pic->id)
            ->set('mpPlan', 5)
            ->set('manualPartMode', true)
            ->set('partNo', '76912C021P')
            ->set('planQty', 75)
            ->call('addItem')
            ->assertHasNoErrors()
            // Modal stays open and Shift / PIC / MP Plan remain sticky
            ->assertSet('selectedLine', 'B')
            ->assertSet('selectedShift', 2)
            ->assertSet('picOperatorId', $pic->id)
            ->assertSet('mpPlan', 5)
            ->assertSet('partNo', '')
            ->assertSet('planQty', null)
            // Add 2nd job immediately
            ->set('manualPartMode', true)
            ->set('partNo', '76911C021P')
            ->set('planQty', 80)
            ->call('addItem')
            ->assertHasNoErrors();

        $items = AssemblyProductionPlanItem::where('line_code', 'B')->orderBy('seq_no')->get();
        $this->assertCount(2, $items);
        $this->assertSame('76912C021P', $items[0]->part_no);
        $this->assertSame('76911C021P', $items[1]->part_no);

        // Move 2nd item up
        $comp->call('moveItem', $items[1]->id, 'up')
            ->call('closeLineModal')
            ->assertSet('selectedLine', '');

        $reordered = AssemblyProductionPlanItem::where('line_code', 'B')->orderBy('seq_no')->get();
        $this->assertSame('76911C021P', $reordered[0]->part_no);
        $this->assertSame('76912C021P', $reordered[1]->part_no);
    }
}
