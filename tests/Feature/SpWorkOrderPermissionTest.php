<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\SpWorkOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpWorkOrderPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected $authorizedUser;

    protected $unauthorizedUser;

    protected $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $perms = [
            Permission::firstOrCreate(
                ['name' => 'second-process-work-orders.view'],
                ['label' => 'SP Work Orders: View', 'group' => 'Second Process']
            )->id,
            Permission::firstOrCreate(
                ['name' => 'second-process-work-orders.create'],
                ['label' => 'SP Work Orders: Create', 'group' => 'Second Process']
            )->id,
            Permission::firstOrCreate(
                ['name' => 'second-process-work-orders.update'],
                ['label' => 'SP Work Orders: Edit', 'group' => 'Second Process']
            )->id,
            Permission::firstOrCreate(
                ['name' => 'second-process-work-orders.release'],
                ['label' => 'SP Work Orders: Release', 'group' => 'Second Process']
            )->id,
            Permission::firstOrCreate(
                ['name' => 'second-process-work-orders.revert'],
                ['label' => 'SP Work Orders: Revert to Draft', 'group' => 'Second Process']
            )->id,
            Permission::firstOrCreate(
                ['name' => 'second-process-work-orders.delete'],
                ['label' => 'SP Work Orders: Delete', 'group' => 'Second Process']
            )->id,
        ];

        $authGroup = PermissionGroup::create(['name' => 'WO Full Access']);
        $authGroup->syncPermissions($perms);

        $authRole = Role::firstOrCreate(['name' => 'LEADER']);
        $this->authorizedUser = User::factory()->create([
            'role_id' => $authRole->id,
            'permission_group_id' => $authGroup->id,
            'branch_id' => null,
        ]);

        $unauthRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $this->unauthorizedUser = User::factory()->create([
            'role_id' => $unauthRole->id,
            'branch_id' => null,
        ]);

        $adminRole = Role::firstOrCreate(['name' => 'LEADER']);
        $this->superAdmin = User::factory()->create([
            'role_id' => $adminRole->id,
            'branch_id' => null,
            'is_superuser' => true,
        ]);
    }

    public function test_unauthorized_user_is_forbidden_from_accessing_work_orders()
    {
        $this->actingAs($this->unauthorizedUser);

        $response = $this->get(route('sp-work-orders.index'));
        $response->assertRedirect();
        $response->assertSessionHas('error');

        $viewOnlyGroup = PermissionGroup::create(['name' => 'WO View Only']);
        $viewOnlyGroup->givePermission('second-process-work-orders.view');
        $viewOnlyUser = User::factory()->create([
            'role_id' => $this->unauthorizedUser->role_id,
            'permission_group_id' => $viewOnlyGroup->id,
            'branch_id' => null,
        ]);

        $this->actingAs($viewOnlyUser);
        $this->get(route('sp-work-orders.index'))->assertOk();
        $this->get(route('sp-work-orders.create'))->assertStatus(403);
    }

    public function test_authorized_user_can_access_index_and_sees_create_button()
    {
        $this->actingAs($this->authorizedUser);

        $response = $this->get(route('sp-work-orders.index'));
        $response->assertStatus(200);
        $response->assertSee(route('sp-work-orders.create'));
        $response->assertSee('New Work Order');
    }

    public function test_super_admin_bypasses_permission_and_can_access_work_orders()
    {
        $this->actingAs($this->superAdmin);

        $response = $this->get(route('sp-work-orders.index'));
        $response->assertStatus(200);
        $response->assertSee('New Work Order');
    }

    public function test_draft_work_order_shows_edit_and_release_buttons_to_authorized_user()
    {
        $this->actingAs($this->authorizedUser);

        $wo = SpWorkOrder::create([
            'wo_number' => 'WO-TEST-PERM-DRAFT',
            'planned_date' => now()->toDateString(),
            'unit_line' => 'Line A',
            'process_prod' => 'Assembly',
            'part_number' => 'PN-TEST-01',
            'part_name' => 'Test Part',
            'customer' => 'Customer A',
            'target_qty' => 100,
            'status' => 'draft',
        ]);

        $response = $this->get(route('sp-work-orders.index'));
        $response->assertStatus(200);
        $response->assertSee(route('sp-work-orders.edit', $wo->id));
        $response->assertSee(route('sp-work-orders.release', $wo->id));

        $showResponse = $this->get(route('sp-work-orders.show', $wo->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Edit Draft');
        $showResponse->assertSee('Release Order');
    }

    public function test_planned_work_order_hides_edit_button_and_shows_revert_button()
    {
        $this->actingAs($this->authorizedUser);

        $wo = SpWorkOrder::create([
            'wo_number' => 'WO-TEST-PERM-PLANNED',
            'planned_date' => now()->toDateString(),
            'unit_line' => 'Line A',
            'process_prod' => 'Assembly',
            'part_number' => 'PN-TEST-02',
            'part_name' => 'Test Part 2',
            'customer' => 'Customer A',
            'target_qty' => 100,
            'status' => 'planned',
        ]);

        $response = $this->get(route('sp-work-orders.index'));
        $response->assertStatus(200);
        $response->assertDontSee(route('sp-work-orders.edit', $wo->id));
        $response->assertSee(route('sp-work-orders.revert-to-draft', $wo->id));

        $showResponse = $this->get(route('sp-work-orders.show', $wo->id));
        $showResponse->assertStatus(200);
        $showResponse->assertDontSee('Edit Draft');
        $showResponse->assertSee('Revert to Draft');
    }
}
