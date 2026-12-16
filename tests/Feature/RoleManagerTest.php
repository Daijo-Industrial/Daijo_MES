<?php

namespace Tests\Feature;

use App\Livewire\Admin\PermissionGroupManager;
use App\Livewire\Admin\RoleManager;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class RoleManagerTest extends TestCase
{
    use RefreshDatabase;

    protected Role $operatorRole;

    protected User $superAdmin;

    protected User $operatorUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);

        $this->ensurePermissionsSeeded();

        $this->superAdmin = User::create([
            'name' => 'Super User',
            'email' => 'superadmin@test.com',
            'username' => 'superadmin',
            'password' => Hash::make('password123'),
            'role_id' => $this->operatorRole->id,
            'is_active' => true,
            'is_superuser' => true,
        ]);

        $this->operatorUser = User::create([
            'name' => 'Operator User',
            'email' => 'operator@test.com',
            'username' => 'operator',
            'password' => Hash::make('password123'),
            'role_id' => $this->operatorRole->id,
            'is_active' => true,
        ]);
    }

    public function test_non_admin_cannot_access_role_manager(): void
    {
        $this->actingAs($this->operatorUser);

        Livewire::test(RoleManager::class)
            ->assertStatus(403);
    }

    public function test_superadmin_can_access_role_manager(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(RoleManager::class)
            ->assertStatus(200)
            ->assertSee('Role Name')
            ->assertSee('OPERATOR');
    }

    public function test_can_create_new_role(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(RoleManager::class)
            ->set('name', 'AUDITOR')
            ->call('createRole')
            ->assertHasNoErrors()
            ->assertSet('name', '')
            ->assertDispatched('close-modal', 'create-role-modal');

        $this->assertDatabaseHas('roles', [
            'name' => 'AUDITOR',
        ]);
    }

    public function test_cannot_create_duplicate_role_name(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(RoleManager::class)
            ->set('name', 'OPERATOR')
            ->call('createRole')
            ->assertHasErrors(['name' => 'unique']);
    }

    public function test_cannot_create_role_with_empty_name(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(RoleManager::class)
            ->set('name', '')
            ->call('createRole')
            ->assertHasErrors(['name' => 'required']);
    }

    public function test_can_open_edit_modal_and_update_role(): void
    {
        $this->actingAs($this->superAdmin);

        $customRole = Role::create(['name' => 'TESTER']);

        Livewire::test(RoleManager::class)
            ->call('editRole', $customRole->id)
            ->assertSet('editingRoleId', $customRole->id)
            ->assertSet('editingRoleName', 'TESTER')
            ->assertDispatched('open-modal', 'edit-role-modal')
            ->set('editingRoleName', 'QA-TESTER')
            ->call('updateRole')
            ->assertHasNoErrors()
            ->assertSet('editingRoleId', null)
            ->assertSet('editingRoleName', '')
            ->assertDispatched('close-modal', 'edit-role-modal');

        $this->assertDatabaseHas('roles', [
            'id' => $customRole->id,
            'name' => 'QA-TESTER',
        ]);
    }

    public function test_cannot_update_role_to_existing_duplicate_name(): void
    {
        $this->actingAs($this->superAdmin);

        $customRole = Role::create(['name' => 'SECURITY']);

        Livewire::test(RoleManager::class)
            ->call('editRole', $customRole->id)
            ->set('editingRoleName', 'OPERATOR')
            ->call('updateRole')
            ->assertHasErrors(['editingRoleName' => 'unique']);
    }

    public function test_can_delete_unused_custom_role(): void
    {
        $this->actingAs($this->superAdmin);

        $customRole = Role::create(['name' => 'TEMPORARY']);

        Livewire::test(RoleManager::class)
            ->call('deleteRole', $customRole->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('roles', [
            'id' => $customRole->id,
        ]);
    }

    public function test_cannot_delete_role_with_assigned_users(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(RoleManager::class)
            ->call('deleteRole', $this->operatorRole->id);

        $this->assertDatabaseHas('roles', [
            'id' => $this->operatorRole->id,
        ]);
    }

    public function test_search_filters_roles_by_name(): void
    {
        $this->actingAs($this->superAdmin);

        Role::create(['name' => 'INSPECTOR']);

        Livewire::test(RoleManager::class)
            ->set('search', 'INSPEC')
            ->assertSee('INSPECTOR')
            ->assertDontSee('OPERATOR');
    }

    public function test_superadmin_can_open_manage_permissions_modal(): void
    {
        $this->actingAs($this->superAdmin);

        $group = PermissionGroup::create(['name' => 'QC Inspectors']);

        Livewire::test(PermissionGroupManager::class)
            ->call('openPermissionsModal', $group->id)
            ->assertSet('managingGroupId', $group->id)
            ->assertSet('managingGroupName', 'QC Inspectors')
            ->assertDispatched('open-modal', 'manage-group-permissions-modal');
    }

    public function test_superadmin_can_assign_permissions_to_group(): void
    {
        $this->actingAs($this->superAdmin);

        $group = PermissionGroup::create(['name' => 'Warehouse Clerks']);
        $warehousePerm = Permission::where('name', 'view-warehouse-links')->firstOrFail();
        $storePerm = Permission::where('name', 'view-store-links')->firstOrFail();

        Livewire::test(PermissionGroupManager::class)
            ->call('openPermissionsModal', $group->id)
            ->set('selectedPermissions', [$warehousePerm->id, $storePerm->id])
            ->call('savePermissions')
            ->assertHasNoErrors()
            ->assertDispatched('close-modal', 'manage-group-permissions-modal');

        $this->assertDatabaseHas('permission_group_permissions', [
            'permission_group_id' => $group->id,
            'permission_id' => $warehousePerm->id,
        ]);
        $this->assertDatabaseHas('permission_group_permissions', [
            'permission_group_id' => $group->id,
            'permission_id' => $storePerm->id,
        ]);

        $group->refresh();
        $this->assertTrue($group->hasPermission('view-warehouse-links'));
        $this->assertTrue($group->hasPermission('view-store-links'));
        $this->assertFalse($group->hasPermission('view-operator-links'));
    }

    public function test_superadmin_can_unassign_permission_from_group(): void
    {
        $this->actingAs($this->superAdmin);

        $group = PermissionGroup::create(['name' => 'Audit Lead']);
        $qcPerm = Permission::where('name', 'execute-qc-inspections')->firstOrFail();
        $spPerm = Permission::where('name', 'second-process-work-orders.view')->firstOrFail();

        $group->syncPermissions([$qcPerm->id, $spPerm->id]);
        $this->assertTrue($group->fresh()->hasPermission('execute-qc-inspections'));

        Livewire::test(PermissionGroupManager::class)
            ->call('openPermissionsModal', $group->id)
            ->set('selectedPermissions', [$spPerm->id])
            ->call('savePermissions')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('permission_group_permissions', [
            'permission_group_id' => $group->id,
            'permission_id' => $qcPerm->id,
        ]);
        $this->assertDatabaseHas('permission_group_permissions', [
            'permission_group_id' => $group->id,
            'permission_id' => $spPerm->id,
        ]);

        $group->refresh();
        $this->assertFalse($group->hasPermission('execute-qc-inspections'));
        $this->assertTrue($group->hasPermission('second-process-work-orders.view'));
    }

    public function test_assigned_permission_grants_gate_access_and_unassigned_denies_gate_access(): void
    {
        $group = PermissionGroup::create(['name' => 'Dispatcher Group']);
        $warehousePerm = Permission::where('name', 'view-warehouse-links')->firstOrFail();

        $user = User::create([
            'name' => 'Dispatcher User',
            'email' => 'dispatcher@test.com',
            'username' => 'dispatcher',
            'password' => Hash::make('password123'),
            'role_id' => $this->operatorRole->id,
            'permission_group_id' => $group->id,
            'is_active' => true,
        ]);

        $group->syncPermissions([]);
        $this->assertFalse(Gate::forUser($user->fresh())->allows('view-warehouse-links'));

        $group->syncPermissions([$warehousePerm->id]);
        $this->assertTrue(Gate::forUser($user->fresh())->allows('view-warehouse-links'));

        $group->syncPermissions([]);
        $this->assertFalse(Gate::forUser($user->fresh())->allows('view-warehouse-links'));
    }

    public function test_select_all_and_deselect_all_permissions(): void
    {
        $this->actingAs($this->superAdmin);
        $totalPermsCount = Permission::count();

        $component = Livewire::test(PermissionGroupManager::class)
            ->call('selectAllPermissions');

        $selected = $component->get('selectedPermissions');
        $this->assertCount($totalPermsCount, $selected);

        $component->call('deselectAllPermissions');
        $this->assertEmpty($component->get('selectedPermissions'));
    }

    public function test_toggle_group_permissions(): void
    {
        $this->actingAs($this->superAdmin);
        $warehousePermCount = Permission::where('group', 'Warehouse & Inventory')->count();

        $component = Livewire::test(PermissionGroupManager::class)
            ->call('toggleGroupPermissions', 'Warehouse & Inventory');

        $this->assertCount($warehousePermCount, $component->get('selectedPermissions'));

        $component->call('toggleGroupPermissions', 'Warehouse & Inventory');
        $this->assertEmpty($component->get('selectedPermissions'));
    }

    public function test_granular_second_process_permissions_isolation(): void
    {
        $group = PermissionGroup::create(['name' => 'SP-ANALYST']);
        $analyticsPerm = Permission::where('name', 'second-process-analytics')->firstOrFail();
        $workOrdersViewPerm = Permission::where('name', 'second-process-work-orders.view')->firstOrFail();
        $reportsViewPerm = Permission::where('name', 'second-process-reports.view')->firstOrFail();
        $reportsCreatePerm = Permission::where('name', 'second-process-reports.create')->firstOrFail();

        $user = User::create([
            'name' => 'SP Analyst User',
            'email' => 'spanalyst@test.com',
            'username' => 'spanalyst',
            'password' => Hash::make('password123'),
            'role_id' => $this->operatorRole->id,
            'permission_group_id' => $group->id,
            'is_active' => true,
        ]);

        // Assign ONLY analytics
        $group->syncPermissions([$analyticsPerm->id]);
        $refreshedUser = $user->fresh();

        $this->assertTrue(Gate::forUser($refreshedUser)->allows('second-process-analytics'));
        $this->assertFalse(Gate::forUser($refreshedUser)->allows('second-process-reports.view'));
        $this->assertFalse(Gate::forUser($refreshedUser)->allows('second-process-work-orders.view'));
        $this->assertFalse(Gate::forUser($refreshedUser)->allows('second-process-dashboard'));
        $this->assertFalse(Gate::forUser($refreshedUser)->allows('second-process-first-piece.view'));

        // Assign ONLY reports.view
        $group->syncPermissions([$reportsViewPerm->id]);
        $refreshedUser = $user->fresh();

        $this->assertTrue(Gate::forUser($refreshedUser)->allows('second-process-reports.view'));
        $this->assertTrue(Gate::forUser($refreshedUser)->allows('view-second-process-reports'));
        $this->assertFalse(Gate::forUser($refreshedUser)->allows('second-process-reports.create'));
        $this->assertFalse(Gate::forUser($refreshedUser)->allows('second-process-reports.update'));
        $this->assertFalse(Gate::forUser($refreshedUser)->allows('second-process-work-orders.view'));

        // Assign reports.view + reports.create
        $group->syncPermissions([$reportsViewPerm->id, $reportsCreatePerm->id]);
        $refreshedUser = $user->fresh();
        $this->assertTrue(Gate::forUser($refreshedUser)->allows('second-process-reports.create'));

        // Switch to ONLY work orders view
        $group->syncPermissions([$workOrdersViewPerm->id]);
        $refreshedUser = $user->fresh();

        $this->assertFalse(Gate::forUser($refreshedUser)->allows('second-process-analytics'));
        $this->assertFalse(Gate::forUser($refreshedUser)->allows('second-process-reports.view'));
        $this->assertTrue(Gate::forUser($refreshedUser)->allows('second-process-work-orders.view'));
        $this->assertFalse(Gate::forUser($refreshedUser)->allows('second-process-work-orders.create'));
    }

    private function ensurePermissionsSeeded(): void
    {
        $perms = [
            ['name' => 'view-warehouse-links', 'label' => 'View Warehouse Links', 'group' => 'Warehouse & Inventory'],
            ['name' => 'view-store-links', 'label' => 'View Store Links', 'group' => 'Warehouse & Inventory'],
            ['name' => 'view-operator-links', 'label' => 'View Operator Links', 'group' => 'Production & Operations'],
            ['name' => 'execute-qc-inspections', 'label' => 'Execute QC Inspections', 'group' => 'Engineering & Quality'],
            ['name' => 'second-process-work-orders.view', 'label' => 'SP Work Orders: View', 'group' => 'Second Process'],
            ['name' => 'second-process-work-orders.create', 'label' => 'SP Work Orders: Create', 'group' => 'Second Process'],
            ['name' => 'second-process-reports.view', 'label' => 'SP Daily Reports: View', 'group' => 'Second Process'],
            ['name' => 'second-process-reports.create', 'label' => 'SP Daily Reports: Create', 'group' => 'Second Process'],
            ['name' => 'second-process-approvals', 'label' => 'Second Process Approvals', 'group' => 'Second Process'],
            ['name' => 'second-process-dashboard', 'label' => 'Second Process Dashboard', 'group' => 'Second Process'],
            ['name' => 'second-process-first-piece.view', 'label' => 'SP First Piece: View', 'group' => 'Second Process'],
            ['name' => 'second-process-ipqc.view', 'label' => 'SP IPQC: View', 'group' => 'Second Process'],
            ['name' => 'second-process-sessions', 'label' => 'Second Process Sessions', 'group' => 'Second Process'],
            ['name' => 'second-process-analytics', 'label' => 'Second Process Analytics', 'group' => 'Second Process'],
        ];

        foreach ($perms as $p) {
            Permission::firstOrCreate(['name' => $p['name']], $p);
        }
    }
}
