<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecondProcessPlantAccessTest extends TestCase
{
    use RefreshDatabase;

    protected Role $superAdminRole;

    protected Role $adminRole;

    protected Role $leaderRole;

    protected Role $ppicRole;

    protected Role $prodRole;

    protected Branch $jakartaBranch;

    protected Branch $karawangBranch;

    protected PermissionGroup $spGroup;

    protected PermissionGroup $ppicGroup;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdminRole = Role::firstOrCreate(['name' => 'SUPER-ADMIN']);
        $this->adminRole = Role::firstOrCreate(['name' => 'ADMIN']);
        $this->leaderRole = Role::firstOrCreate(['name' => 'LEADER']);
        $this->ppicRole = Role::firstOrCreate(['name' => 'PPIC']);
        $this->prodRole = Role::firstOrCreate(['name' => 'PRODUCTION']);

        $this->jakartaBranch = Branch::firstOrCreate(
            ['code' => 'JKT'],
            [
                'name' => 'Jakarta Plant',
                'address' => 'KBN Cakung',
                'is_main' => true,
                'is_active' => true,
            ]
        );

        $this->karawangBranch = Branch::firstOrCreate(
            ['code' => 'KRW'],
            [
                'name' => 'Karawang Plant',
                'address' => 'KIIC Karawang',
                'is_main' => false,
                'is_active' => true,
            ]
        );

        $this->spGroup = PermissionGroup::create(['name' => 'SP Ops & Reports']);
        $this->spGroup->givePermission('second-process-work-orders.view');
        $this->spGroup->givePermission('second-process-reports.view');

        $this->ppicGroup = PermissionGroup::create(['name' => 'PPIC View Only']);
        $this->ppicGroup->givePermission('second-process-reports.view');
        $this->ppicGroup->givePermission('second-process-analytics');
    }

    /**
     * Superuser has unrestricted access as-is.
     */
    public function test_super_admin_has_unrestricted_access_to_sp_routes(): void
    {
        $superAdmin = User::factory()->create([
            'role_id' => $this->superAdminRole->id,
            'branch_id' => $this->karawangBranch->id, // Even if assigned to Karawang
            'is_superuser' => true,
        ]);

        $response = $this->actingAs($superAdmin)->get(route('sp-work-orders.index'));
        $response->assertOk();

        $response = $this->actingAs($superAdmin)->get(route('second-process-reports.index'));
        $response->assertOk();
    }

    /**
     * Second Process staff at Jakarta Plant can access Work Orders and Reports using standardized role (LEADER).
     */
    public function test_second_process_user_in_jakarta_can_access_sp_ops_and_reports(): void
    {
        $spUser = User::factory()->create([
            'role_id' => $this->leaderRole->id,
            'permission_group_id' => $this->spGroup->id,
            'branch_id' => $this->jakartaBranch->id,
        ]);

        $response = $this->actingAs($spUser)->get(route('sp-work-orders.index'));
        $response->assertOk();

        $response = $this->actingAs($spUser)->get(route('second-process-reports.index'));
        $response->assertOk();
    }

    /**
     * PPIC user at Jakarta Plant has cross-department access to Reports & Analytics.
     */
    public function test_ppic_user_in_jakarta_can_access_sp_reports_cross_department(): void
    {
        $ppicUser = User::factory()->create([
            'role_id' => $this->ppicRole->id,
            'permission_group_id' => $this->ppicGroup->id,
            'branch_id' => $this->jakartaBranch->id,
        ]);

        // Access to reports is allowed for PPIC
        $response = $this->actingAs($ppicUser)->get(route('second-process-reports.index'));
        $response->assertOk();

        // Access to report analytics is allowed for PPIC
        $response = $this->actingAs($ppicUser)->get(route('second-process.report-analytics'));
        $response->assertOk();
    }

    /**
     * PPIC user at Jakarta Plant is forbidden from shop floor ops (Work Orders).
     */
    public function test_ppic_user_in_jakarta_is_forbidden_from_sp_work_orders(): void
    {
        $ppicUser = User::factory()->create([
            'role_id' => $this->ppicRole->id,
            'permission_group_id' => $this->ppicGroup->id,
            'branch_id' => $this->jakartaBranch->id,
        ]);

        $response = $this->actingAs($ppicUser)->get(route('sp-work-orders.index'));
        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    /**
     * User at Karawang Plant is forbidden from all Second Process routes because SP is not operated at Karawang.
     */
    public function test_karawang_user_is_forbidden_from_all_sp_routes(): void
    {
        $krwUser = User::factory()->create([
            'role_id' => $this->leaderRole->id,
            'permission_group_id' => $this->spGroup->id,
            'branch_id' => $this->karawangBranch->id,
        ]);

        $response = $this->actingAs($krwUser)->get(route('sp-work-orders.index'));
        $response->assertRedirect();
        $response->assertSessionHas('error');

        $response = $this->actingAs($krwUser)->get(route('second-process-reports.index'));
        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    /**
     * Legacy user with null branch and Admin role retains access (zero regression).
     */
    public function test_legacy_user_with_null_branch_and_admin_role_retains_access(): void
    {
        $legacyAdmin = User::factory()->create([
            'role_id' => $this->adminRole->id,
            'permission_group_id' => $this->spGroup->id,
            'branch_id' => null,
        ]);

        $response = $this->actingAs($legacyAdmin)->get(route('second-process-reports.index'));
        $response->assertOk();

        $response = $this->actingAs($legacyAdmin)->get(route('sp-work-orders.index'));
        $response->assertOk();
    }

    /**
     * JSON requests in forbidden context receive a clean 403 JSON response.
     */
    public function test_json_request_in_karawang_receives_json_403(): void
    {
        $krwUser = User::factory()->create([
            'role_id' => $this->prodRole->id,
            'branch_id' => $this->karawangBranch->id,
        ]);

        $response = $this->actingAs($krwUser)
            ->getJson(route('second-process-reports.index'));

        $response->assertStatus(403);
        $response->assertJsonStructure(['message']);
    }
}
