<?php

namespace Tests\Feature\Assembly;

use App\Livewire\Assembly\DailyReportForm;
use App\Models\AssemblyDailyReport;
use App\Models\AssemblyLineOperator;
use App\Models\AssemblyReportJob;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\User;
use App\Services\NavigationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssemblyRbacAndNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthorized_user_gets_403_on_assembly_routes_and_sees_no_assembly_nav(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('assembly.plans.index'))->assertForbidden();
        $this->actingAs($user)->get(route('assembly.reports.index'))->assertForbidden();
        $this->actingAs($user)->get(route('assembly.reports.launcher'))->assertForbidden();
        $this->actingAs($user)->get(route('assembly.operators.index'))->assertForbidden();

        $menu = app(NavigationService::class)->getMenuGroups($user);
        $assemblyGroup = collect($menu)->firstWhere('label', 'Assembly');
        $this->assertNull($assemblyGroup);
    }

    public function test_scoped_permissions_filter_navigation_and_block_approve(): void
    {
        $role = Role::create(['name' => 'ASSEMBLY-LINE']);
        $group = PermissionGroup::create(['name' => 'ASSEMBLY-LINE-PG', 'is_active' => true]);
        $createPerm = Permission::where('name', 'assembly.reports.create')->firstOrFail();
        $group->permissions()->attach($createPerm->id);

        $lineUser = User::factory()->create([
            'role_id' => $role->id,
            'permission_group_id' => $group->id,
        ]);

        // Can open launcher, cannot access planner or operator CRUD
        $this->actingAs($lineUser)->get(route('assembly.reports.launcher'))->assertOk();
        $this->actingAs($lineUser)->get(route('assembly.plans.index'))->assertForbidden();
        $this->actingAs($lineUser)->get(route('assembly.operators.index'))->assertForbidden();

        // Navigation shows only Form Laporan Mobile under Assembly
        $menu = app(NavigationService::class)->getMenuGroups($lineUser);
        $assemblyGroup = collect($menu)->firstWhere('label', 'Assembly');
        $this->assertNotNull($assemblyGroup);
        $this->assertCount(1, $assemblyGroup['children']);
        $this->assertSame('assembly.reports.launcher', $assemblyGroup['children'][0]['name']);

        // Cannot approve submitted report
        $editor = AssemblyLineOperator::create(['nickname' => 'IYAN', 'full_name' => 'SUPRIYANTO']);
        $qc = AssemblyLineOperator::create(['nickname' => 'EKA', 'full_name' => 'EKA']);
        $report = AssemblyDailyReport::create([
            'report_date' => '2026-12-14',
            'line_code' => 'A',
            'shift' => 1,
            'editor_id' => $editor->id,
            'qc_id' => $qc->id,
            'status' => AssemblyDailyReport::STATUS_SUBMITTED,
        ]);
        AssemblyReportJob::create(['report_id' => $report->id, 'seq_no' => 1, 'part_no' => 'D0B33200']);

        Livewire::actingAs($lineUser)
            ->test(DailyReportForm::class, ['report' => $report])
            ->call('approveReport')
            ->assertForbidden();
    }

    public function test_active_sidebar_link_marks_data_active_and_centers_on_load(): void
    {
        $user = User::factory()->create(['is_superuser' => true]);

        $this->actingAs($user)
            ->get(route('assembly.reports.launcher'))
            ->assertOk()
            ->assertSee('data-active="true"', false)
            ->assertSee('centerActiveLink()', false);
    }

    public function test_seeded_assembly_roles_exist_and_permission_group_isolates_access(): void
    {
        $this->assertNotNull(Role::where('name', 'ASSEMBLY-PLANNER')->first());
        $this->assertNotNull(Role::where('name', 'ASSEMBLY-LEADER')->first());
        $this->assertNotNull(Role::where('name', 'ASSEMBLY-SUPERVISOR')->first());
        $this->assertNotNull(Role::where('name', 'ASSEMBLY-PROCESS')->first());

        $plannerGroup = PermissionGroup::create(['name' => 'ASSEMBLY-PLANNER-PG', 'is_active' => true]);
        $plannerGroup->permissions()->attach(Permission::where('name', 'assembly.plans.manage')->firstOrFail()->id);

        $leaderGroup = PermissionGroup::create(['name' => 'ASSEMBLY-LEADER-PG', 'is_active' => true]);
        $leaderGroup->permissions()->attach(Permission::where('name', 'assembly.reports.approve')->firstOrFail()->id);

        $planner = User::factory()->create(['permission_group_id' => $plannerGroup->id]);
        $leader = User::factory()->create(['permission_group_id' => $leaderGroup->id]);

        $this->assertTrue($planner->hasPermission('assembly.plans.manage'));
        $this->assertFalse($planner->hasPermission('assembly.reports.approve'));

        $this->assertTrue($leader->hasPermission('assembly.reports.approve'));
        $this->assertFalse($leader->hasPermission('assembly.plans.manage'));
    }
}
