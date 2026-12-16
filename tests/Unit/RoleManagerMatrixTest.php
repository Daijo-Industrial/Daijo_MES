<?php

namespace Tests\Unit;

use App\Livewire\Admin\PermissionGroupManager;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RoleManagerMatrixTest extends TestCase
{
    public function test_permission_group_manager_view_mode_toggle_and_initialization()
    {
        $user = new User;
        $user->id = 1;
        $user->is_superuser = true;
        $this->actingAs($user);
        Gate::define('manage-users-roles', fn () => true);

        $component = new PermissionGroupManager;
        $this->assertEquals('table', $component->viewMode);

        $component->setViewMode('matrix');
        $this->assertEquals('matrix', $component->viewMode);

        $component->setViewMode('table');
        $this->assertEquals('table', $component->viewMode);

        $component->setViewMode('invalid_mode');
        $this->assertEquals('table', $component->viewMode);

        $matrixComponent = new PermissionGroupManager;
        $matrixComponent->mount('matrix');
        $this->assertEquals('matrix', $matrixComponent->viewMode);
    }

    public function test_superuser_flag_bypasses_permission_group_and_signing()
    {
        $superuser = new User(['is_superuser' => true]);
        $regularUser = new User(['is_superuser' => false]);

        $this->assertTrue($superuser->isSuperuser());
        $this->assertTrue($superuser->hasPermission('second-process-reports.view'));
        $this->assertTrue($superuser->hasPermission('any-custom-permission'));
        $this->assertTrue($superuser->canSign('second_process', 'checker'));

        $this->assertFalse($regularUser->isSuperuser());
        $this->assertFalse($regularUser->hasPermission('second-process-reports.view'));
        $this->assertFalse($regularUser->canSign('second_process', 'checker'));
    }

    public function test_permission_group_grants_permissions_independent_of_role()
    {
        $group = new PermissionGroup(['name' => 'SP Reports Viewer', 'is_active' => true]);
        $perm1 = new Permission(['name' => 'second-process-reports.view']);
        $perm2 = new Permission(['name' => 'second-process-dashboard']);
        $group->setRelation('permissions', collect([$perm1, $perm2]));

        $checkerRole = new Role(['name' => 'CHECKER']);

        $user = new User(['is_superuser' => false]);
        $user->setRelation('role', $checkerRole);
        $user->setRelation('permissionGroup', $group);

        // Access comes from PermissionGroup
        $this->assertTrue($user->hasPermission('second-process-reports.view'));
        $this->assertTrue($user->hasPermission('second-process-dashboard'));
        $this->assertFalse($user->hasPermission('second-process-reports.create'));
        $this->assertFalse($user->hasPermission('second-process-work-orders.view'));

        // Signing eligibility comes from Role
        $this->assertTrue($user->canSign('second_process', 'checker'));
        $this->assertFalse($user->canSign('second_process', 'leader'));
    }

    public function test_role_manager_blade_view_has_single_root_element()
    {
        $roles = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10);
        $viewData = [
            'errors' => new \Illuminate\Support\ViewErrorBag,
            'search' => '',
            'name' => '',
            'editingRoleId' => null,
            'editingRoleName' => '',
            'roles' => $roles,
        ];

        $html = view('livewire.admin.role-manager', $viewData)->render();
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $body = $dom->getElementsByTagName('body')->item(0);
        $tableRoots = 0;
        foreach ($body->childNodes as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE && $child->tagName !== 'script') {
                $tableRoots++;
            }
        }
        $this->assertEquals(1, $tableRoots, 'RoleManager view must have exactly 1 root element');
    }

    public function test_permission_group_manager_blade_view_has_single_root_element()
    {
        $groups = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10);
        $viewData = [
            'errors' => new \Illuminate\Support\ViewErrorBag,
            'viewMode' => 'table',
            'search' => '',
            'name' => '',
            'description' => '',
            'editingGroupId' => null,
            'editingGroupName' => '',
            'editingGroupDescription' => '',
            'permissionSearch' => '',
            'matrixSearch' => '',
            'matrixGroupFilter' => '',
            'selectedPermissions' => [],
            'newGroupPermissions' => [],
            'managingGroupName' => 'TEST',
            'groups' => $groups,
            'groupedPermissions' => collect(),
            'allGroupedPermissions' => collect(),
            'totalPermissionsCount' => 0,
            'allGroups' => collect(),
            'allGroupsList' => collect(),
            'matrixGroupedPermissions' => collect(),
            'matrixState' => [],
        ];

        $html = view('livewire.admin.permission-group-manager', $viewData)->render();
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $body = $dom->getElementsByTagName('body')->item(0);
        $tableRoots = 0;
        foreach ($body->childNodes as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE && $child->tagName !== 'script') {
                $tableRoots++;
            }
        }
        $this->assertEquals(1, $tableRoots, 'PermissionGroupManager table mode must have exactly 1 root element');

        $viewData['viewMode'] = 'matrix';
        $html2 = view('livewire.admin.permission-group-manager', $viewData)->render();
        $dom2 = new \DOMDocument;
        @$dom2->loadHTML($html2);
        $body2 = $dom2->getElementsByTagName('body')->item(0);
        $matrixRoots = 0;
        foreach ($body2->childNodes as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE && $child->tagName !== 'script') {
                $matrixRoots++;
            }
        }
        $this->assertEquals(1, $matrixRoots, 'PermissionGroupManager matrix mode must have exactly 1 root element');
    }

    public function test_user_role_manager_blade_view_has_single_root_element()
    {
        $users = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10);
        $viewData = [
            'errors' => new \Illuminate\Support\ViewErrorBag,
            'search' => '',
            'showDeprecated' => false,
            'username' => '',
            'name' => '',
            'email' => '',
            'password' => '',
            'role_id' => '',
            'permission_group_id' => null,
            'branch_id' => null,
            'zone_id' => null,
            'selectedUserId' => null,
            'selectedUserName' => 'TEST USER',
            'newPassword' => '',
            'users' => $users,
            'roles' => collect(),
            'permissionGroups' => collect(),
            'branches' => collect(),
            'zones' => collect(),
        ];

        $html = view('livewire.admin.user-role-manager', $viewData)->render();
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $body = $dom->getElementsByTagName('body')->item(0);
        $roots = 0;
        foreach ($body->childNodes as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE && $child->tagName !== 'script') {
                $roots++;
            }
        }
        $this->assertEquals(1, $roots, 'user-role-manager view must have exactly 1 root element');
    }

    public function test_permission_manager_blade_view_has_single_root_element()
    {
        $permissions = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10);
        $viewData = [
            'errors' => new \Illuminate\Support\ViewErrorBag,
            'search' => '',
            'groupFilter' => '',
            'editingPermissionId' => null,
            'editingName' => 'test-permission',
            'editingLabel' => 'Test Permission',
            'editingGroup' => 'General',
            'editingDescription' => 'Test description',
            'permissions' => $permissions,
            'availableGroups' => ['General', 'Second Process'],
        ];

        $html = view('livewire.admin.permission-manager', $viewData)->render();
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $body = $dom->getElementsByTagName('body')->item(0);
        $roots = 0;
        foreach ($body->childNodes as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE && $child->tagName !== 'script') {
                $roots++;
            }
        }
        $this->assertEquals(1, $roots, 'permission-manager view must have exactly 1 root element');
    }

    public function test_permission_manager_has_no_create_or_delete_capabilities()
    {
        $reflection = new \ReflectionClass(\App\Livewire\Admin\PermissionManager::class);

        // Assert that create and delete methods do not exist
        $this->assertFalse($reflection->hasMethod('createPermission'));
        $this->assertFalse($reflection->hasMethod('addPermission'));
        $this->assertFalse($reflection->hasMethod('deletePermission'));
        $this->assertFalse($reflection->hasMethod('destroy'));

        // Assert update method exists
        $this->assertTrue($reflection->hasMethod('updatePermission'));
    }
}
