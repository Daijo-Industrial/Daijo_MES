<?php

namespace Tests\Feature\Assembly;

use App\Livewire\Assembly\DailyReportForm;
use App\Livewire\Assembly\OperatorManager;
use App\Models\AssemblyDailyReport;
use App\Models\AssemblyJobManpower;
use App\Models\AssemblyJobSetupCheck;
use App\Models\AssemblyLineOperator;
use App\Models\AssemblyReportJob;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssemblyLifecycleAndOperatorTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['is_superuser' => true]);
    }

    public function test_operator_crud_and_soft_deactivation(): void
    {
        Livewire::actingAs($this->user)
            ->test(OperatorManager::class)
            ->call('openCreate')
            ->set('nickname', 'freda')
            ->set('fullName', 'freda putri')
            ->set('gender', 'F')
            ->set('defaultLine', 'J')
            ->set('roleType', 'qc')
            ->call('save')
            ->assertHasNoErrors();

        $op = AssemblyLineOperator::where('nickname', 'FREDA')->first();
        $this->assertNotNull($op);
        $this->assertSame('FREDA PUTRI', $op->full_name);
        $this->assertTrue($op->is_active);

        Livewire::actingAs($this->user)
            ->test(OperatorManager::class)
            ->call('toggleActive', $op->id);

        $this->assertFalse($op->fresh()->is_active);
        $this->assertSame(0, AssemblyLineOperator::active()->count());
    }

    public function test_full_lifecycle_draft_submit_approve_reopen(): void
    {
        $editor = AssemblyLineOperator::create(['nickname' => 'IYAN', 'full_name' => 'SUPRIYANTO']);
        $qc = AssemblyLineOperator::create(['nickname' => 'EKA', 'full_name' => 'EKA']);

        $report = AssemblyDailyReport::create([
            'report_date' => '2026-11-28',
            'line_code' => 'A',
            'shift' => 1,
        ]);

        AssemblyReportJob::create([
            'report_id' => $report->id,
            'seq_no' => 1,
            'part_no' => '76911C021P',
            'output_qty' => 120,
            'ok_qty' => 120,
            'ng_qty' => 0,
        ]);

        // Submit fails without Editor/QC
        $comp = Livewire::actingAs($this->user)
            ->test(DailyReportForm::class, ['report' => $report])
            ->call('submitReport')
            ->assertHasErrors(['submit']);

        $this->assertSame('draft', $report->fresh()->status);

        // Set Editor & QC -> submit succeeds with soft warnings
        $comp->set('editorId', $editor->id)
            ->set('qcId', $qc->id)
            ->call('submitReport')
            ->assertHasNoErrors();

        $this->assertSame('submitted', $report->fresh()->status);
        $this->assertNotNull($report->fresh()->submitted_at);

        // Approve
        $comp->call('approveReport')
            ->assertHasNoErrors();

        $this->assertSame('approved', $report->fresh()->status);
        $this->assertSame($this->user->id, $report->fresh()->approved_by);

        // Reopen requires reason
        $comp->call('reopenReport')
            ->assertHasErrors(['reopenReason']);

        $comp->set('reopenReason', 'Koreksi qty output')
            ->call('reopenReport')
            ->assertHasNoErrors();

        $this->assertSame('draft', $report->fresh()->status);
        $this->assertSame('Koreksi qty output', $report->fresh()->reopen_reason);
    }

    public function test_clone_previous_shift_copies_jobs_team_and_setup_without_outputs(): void
    {
        $op = AssemblyLineOperator::create(['nickname' => 'SUHARJA', 'full_name' => 'SUHARJA']);

        $prev = AssemblyDailyReport::create([
            'report_date' => '2026-11-27',
            'line_code' => 'C',
            'shift' => 2,
        ]);
        $prevJob = AssemblyReportJob::create([
            'report_id' => $prev->id,
            'seq_no' => 1,
            'part_no' => '62040B000P',
            'part_name' => 'BRKT ASSY FR BMPR',
            'output_qty' => 160,
        ]);
        AssemblyJobManpower::create(['job_id' => $prevJob->id, 'operator_id' => $op->id, 'station' => 'input']);
        AssemblyJobSetupCheck::create([
            'report_id' => $prev->id,
            'job_id' => $prevJob->id,
            'item_key' => 'jig',
            'item_label' => 'Jig',
            'base_value' => '1',
            'actual_value' => '1',
            'status' => 'ok',
        ]);

        $today = AssemblyDailyReport::create([
            'report_date' => '2026-11-28',
            'line_code' => 'C',
            'shift' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(DailyReportForm::class, ['report' => $today])
            ->call('clonePreviousShift')
            ->assertHasNoErrors();

        $clonedJob = $today->fresh()->jobs()->first();
        $this->assertNotNull($clonedJob);
        $this->assertSame('62040B000P', $clonedJob->part_no);
        $this->assertSame(0, $clonedJob->output_qty);
        $this->assertSame(1, $clonedJob->manpower()->count());
        $this->assertSame('na', $clonedJob->setupChecks()->first()->status);
    }

    public function test_operator_can_delete_draft_report_only_and_cannot_delete_submitted(): void
    {
        $lineRole = Role::where('name', 'ASSEMBLY-PROCESS')->firstOrFail();
        $group = PermissionGroup::create(['name' => 'ASSEMBLY-LINE-TEST', 'is_active' => true]);
        $createPerm = Permission::where('name', 'assembly.reports.create')->firstOrFail();
        $group->permissions()->attach($createPerm->id);

        $lineUser = User::factory()->create([
            'role_id' => $lineRole->id,
            'permission_group_id' => $group->id,
        ]);

        $draft = AssemblyDailyReport::create([
            'report_date' => '2026-12-21',
            'line_code' => 'A',
            'shift' => 1,
            'status' => AssemblyDailyReport::STATUS_DRAFT,
        ]);
        AssemblyReportJob::create(['report_id' => $draft->id, 'seq_no' => 1, 'part_no' => 'D0B33200']);

        // Can delete draft via Livewire
        Livewire::actingAs($lineUser)
            ->test(DailyReportForm::class, ['report' => $draft])
            ->call('deleteReport')
            ->assertRedirect(route('assembly.reports.launcher', ['line' => 'A']));

        $this->assertDatabaseMissing('assembly_daily_reports', ['id' => $draft->id]);

        // Can delete draft via HTTP DELETE route
        $draft2 = AssemblyDailyReport::create([
            'report_date' => '2026-12-21',
            'line_code' => 'B',
            'shift' => 1,
            'status' => AssemblyDailyReport::STATUS_DRAFT,
        ]);

        $this->actingAs($lineUser)
            ->delete(route('assembly.reports.destroy', $draft2))
            ->assertRedirect();
        $this->assertDatabaseMissing('assembly_daily_reports', ['id' => $draft2->id]);

        // Cannot delete submitted report
        $submitted = AssemblyDailyReport::create([
            'report_date' => '2026-12-21',
            'line_code' => 'C',
            'shift' => 1,
            'status' => AssemblyDailyReport::STATUS_SUBMITTED,
        ]);

        Livewire::actingAs($lineUser)
            ->test(DailyReportForm::class, ['report' => $submitted])
            ->call('deleteReport')
            ->assertHasErrors(['report']);

        $this->actingAs($lineUser)
            ->delete(route('assembly.reports.destroy', $submitted))
            ->assertSessionHasErrors(['report']);

        $this->assertDatabaseHas('assembly_daily_reports', ['id' => $submitted->id]);

        // Unauthorized user gets 403
        $noRoleUser = User::factory()->create();
        $this->actingAs($noRoleUser)
            ->delete(route('assembly.reports.destroy', $submitted))
            ->assertForbidden();
    }
}
