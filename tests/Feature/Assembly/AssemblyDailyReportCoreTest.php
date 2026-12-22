<?php

namespace Tests\Feature\Assembly;

use App\Livewire\Assembly\DailyReportForm;
use App\Models\AssemblyDailyReport;
use App\Models\AssemblyLineOperator;
use App\Models\AssemblyReportJob;
use App\Models\MasterListItem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssemblyDailyReportCoreTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['is_superuser' => true]);
    }

    public function test_launcher_and_open_or_create_is_idempotent(): void
    {
        $this->actingAs($this->user)
            ->get(route('assembly.reports.launcher', ['line' => 'B']))
            ->assertOk()
            ->assertSee('Laporan Harian Assembly')
            ->assertSee('Line B');

        $payload = [
            'report_date' => '2026-11-28',
            'line_code' => 'B',
            'shift' => 1,
        ];

        $first = $this->actingAs($this->user)->post(route('assembly.reports.open'), $payload);
        $report = AssemblyDailyReport::first();
        $this->assertNotNull($report);
        $first->assertRedirect(route('assembly.reports.edit', $report));

        $second = $this->actingAs($this->user)->post(route('assembly.reports.open'), $payload);
        $second->assertRedirect(route('assembly.reports.edit', $report));
        $this->assertSame(1, AssemblyDailyReport::count());
    }

    public function test_livewire_master_item_lookup_and_add_job(): void
    {
        MasterListItem::create([
            'item_code' => '76911C021P',
            'item_name' => 'GARNISH ASSY PREMIUM RH 5J45',
            'customer_code' => 'IKUYO',
        ]);

        $report = AssemblyDailyReport::create([
            'report_date' => '2026-11-28',
            'line_code' => 'A',
            'shift' => 1,
            'created_by' => $this->user->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(DailyReportForm::class, ['report' => $report])
            ->set('partSearch', '76911C021')
            ->assertSee('GARNISH ASSY PREMIUM RH 5J45')
            ->call('pickMasterItem', '76911C021P')
            ->assertSet('partSelected', true)
            ->assertSet('newPartNo', '76911C021P')
            ->assertSet('newCustomerName', 'IKUYO')
            ->set('newPlanQty', 120)
            ->call('addJob')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('assembly_report_jobs', [
            'report_id' => $report->id,
            'part_no' => '76911C021P',
            'part_name' => 'GARNISH ASSY PREMIUM RH 5J45',
            'customer_name' => 'IKUYO',
            'plan_qty' => 120,
        ]);
    }

    public function test_hourly_output_rejects_text_pollution_and_updates_totals(): void
    {
        $report = AssemblyDailyReport::create([
            'report_date' => '2026-11-28',
            'line_code' => 'A',
            'shift' => 1,
        ]);

        $job = AssemblyReportJob::create([
            'report_id' => $report->id,
            'seq_no' => 1,
            'part_no' => '76911C021P',
        ]);

        Livewire::actingAs($this->user)
            ->test(DailyReportForm::class, ['report' => $report])
            ->set('hourlyInputs.1', '120 pcs')
            ->call('saveHourlyOutputs')
            ->assertHasErrors(['hourlyInputs.1']);

        Livewire::actingAs($this->user)
            ->test(DailyReportForm::class, ['report' => $report])
            ->assertSet('hourlyRowCount', 8)
            ->call('addHourlyRow')
            ->assertSet('hourlyRowCount', 9)
            ->set('hourlyInputs.1', 88)
            ->call('bumpHour', 2, 10)
            ->call('bumpHour', 2, 50)
            ->call('bumpHour', 9, 20)
            ->assertHasNoErrors();

        $fresh = $job->fresh();
        $this->assertSame(168, $fresh->output_qty);
        $this->assertSame(168, $fresh->ok_qty);
        $this->assertSame(0, $fresh->ng_qty);

        Livewire::actingAs($this->user)
            ->test(DailyReportForm::class, ['report' => $report])
            ->call('removeHourlyRow', 9)
            ->assertSet('hourlyRowCount', 8)
            ->assertHasNoErrors();

        $this->assertSame(148, $job->fresh()->output_qty);
    }

    public function test_manpower_copy_team_and_downtime_integration(): void
    {
        $op1 = AssemblyLineOperator::create(['nickname' => 'SUHARJA', 'full_name' => 'SUHARJA', 'gender' => 'M']);
        $op2 = AssemblyLineOperator::create(['nickname' => 'MARULI', 'full_name' => 'MARULI HALOHO', 'gender' => 'M']);

        $report = AssemblyDailyReport::create([
            'report_date' => '2026-11-28',
            'line_code' => 'A',
            'shift' => 1,
        ]);

        $job1 = AssemblyReportJob::create([
            'report_id' => $report->id,
            'seq_no' => 1,
            'part_no' => '76911C021P',
        ]);

        $job2 = AssemblyReportJob::create([
            'report_id' => $report->id,
            'seq_no' => 2,
            'part_no' => '76912C021P',
            'is_parallel' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(DailyReportForm::class, ['report' => $report])
            ->call('selectJob', $job1->id)
            ->set('selectedStation', 'input')
            ->set('selectedOperatorId', $op1->id)
            ->call('addManpower')
            ->set('selectedStation', 'packing')
            ->set('selectedOperatorId', $op2->id)
            ->call('addManpower')
            ->set('dtCategory', 'material')
            ->call('setQuickDowntime', 15)
            ->set('dtReason', 'Ornament delay')
            ->call('addDowntime')
            ->call('selectJob', $job2->id)
            ->call('copyTeamFromPreviousJob')
            ->assertHasNoErrors();

        $this->assertSame(2, $job1->manpower()->count());
        $this->assertSame(2, $job2->manpower()->count());
        $this->assertDatabaseHas('assembly_job_downtimes', [
            'job_id' => $job1->id,
            'category' => 'material',
            'minutes' => 15,
            'reason' => 'Ornament delay',
        ]);
    }

    public function test_daily_report_form_renders_collapsible_list_separated_badge_and_searchable_dropdowns(): void
    {
        $report = AssemblyDailyReport::create([
            'report_date' => '2026-12-21',
            'line_code' => 'A',
            'shift' => 1,
        ]);

        AssemblyReportJob::create([
            'report_id' => $report->id,
            'seq_no' => 1,
            'part_no' => '76911C021P',
            'part_name' => 'GARNISH ASSY PREMIUM RH 5J45',
        ]);

        Livewire::actingAs($this->user)
            ->test(DailyReportForm::class, ['report' => $report])
            ->assertSee('jobListOpen', false)
            ->assertSee('Daftar Job (1)')
            ->assertSee('data-tom-model="editorId"', false)
            ->assertSee('data-tom-model="qcId"', false)
            ->set('activeTab', 'manpower')
            ->assertSee('data-tom-model="selectedStation"', false)
            ->assertSee('data-tom-model="selectedOperatorId"', false)
            ->set('activeTab', 'ng')
            ->assertSee('data-tom-model="ngDefectId"', false);
    }
}
