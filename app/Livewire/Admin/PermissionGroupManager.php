<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\ChecksSidebarWrites;
use App\Models\Permission;
use App\Models\PermissionGroup;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class PermissionGroupManager extends Component
{
    use ChecksSidebarWrites;

    use WithPagination;

    public string $search = '';

    public string $name = '';

    public string $description = '';

    public ?int $editingGroupId = null;

    public string $editingGroupName = '';

    public string $editingGroupDescription = '';

    // View Mode Properties ('table' or 'matrix')
    public string $viewMode = 'table';

    public string $matrixSearch = '';

    public string $matrixGroupFilter = '';

    // Permission Management Properties
    public ?int $managingGroupId = null;

    public string $managingGroupName = '';

    public array $selectedPermissions = [];

    public string $permissionSearch = '';

    public array $newGroupPermissions = [];

    protected $paginationTheme = 'tailwind';

    protected $queryString = [
        'search' => ['except' => ''],
        'viewMode' => ['except' => 'table', 'as' => 'view'],
        'matrixSearch' => ['except' => ''],
        'matrixGroupFilter' => ['except' => ''],
    ];

    public function mount(string $initialViewMode = 'table'): void
    {
        if (Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }

        if ($initialViewMode === 'matrix' || request()->query('tab') === 'matrix') {
            $this->viewMode = 'matrix';
        }
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = in_array($mode, ['table', 'matrix'], true) ? $mode : 'table';
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function createGroup(): void
    {
        if (Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }
        $this->authorizeSidebarWrite('admin.access-management');

        $this->name = trim($this->name);
        $this->description = trim($this->description);

        $this->validate([
            'name' => 'required|string|max:100|unique:permission_groups,name',
            'description' => 'nullable|string|max:500',
        ]);

        $group = PermissionGroup::create([
            'name' => $this->name,
            'description' => $this->description ?: null,
            'is_active' => true,
        ]);

        if (! empty($this->newGroupPermissions)) {
            $permIds = array_map('intval', array_filter($this->newGroupPermissions, 'is_numeric'));
            $group->syncPermissions($permIds);
        }

        $this->reset(['name', 'description', 'newGroupPermissions']);
        $this->resetErrorBag();
        $this->dispatch('close-modal', 'create-group-modal');
        session()->flash('message', "Permission group '{$group->name}' created successfully.");
    }

    public function editGroup(int $groupId): void
    {
        if (Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }

        $group = PermissionGroup::findOrFail($groupId);

        $this->editingGroupId = $group->id;
        $this->editingGroupName = $group->name;
        $this->editingGroupDescription = $group->description ?? '';
        $this->resetErrorBag();
        $this->dispatch('open-modal', 'edit-group-modal');
    }

    public function updateGroup(): void
    {
        if (Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }
        $this->authorizeSidebarWrite('admin.access-management');

        $group = PermissionGroup::findOrFail($this->editingGroupId);
        $this->editingGroupName = trim($this->editingGroupName);
        $this->editingGroupDescription = trim($this->editingGroupDescription);

        $this->validate([
            'editingGroupName' => 'required|string|max:100|unique:permission_groups,name,' . $group->id,
            'editingGroupDescription' => 'nullable|string|max:500',
        ]);

        $group->update([
            'name' => $this->editingGroupName,
            'description' => $this->editingGroupDescription ?: null,
        ]);

        $this->reset(['editingGroupId', 'editingGroupName', 'editingGroupDescription']);
        $this->dispatch('close-modal', 'edit-group-modal');
        session()->flash('message', "Permission group '{$group->name}' updated successfully.");
    }

    public function toggleActive(int $groupId): void
    {
        if (Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }
        $this->authorizeSidebarWrite('admin.access-management');

        $group = PermissionGroup::findOrFail($groupId);
        $group->is_active = ! $group->is_active;
        $group->save();

        session()->flash('message', "Permission group '{$group->name}' is now " . ($group->is_active ? 'Active' : 'Inactive') . '.');
    }

    public function deleteGroup(int $groupId): void
    {
        if (Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }
        $this->authorizeSidebarWrite('admin.access-management');

        $group = PermissionGroup::withCount('users')->findOrFail($groupId);

        if ($group->users_count > 0) {
            session()->flash('error', "Cannot delete group '{$group->name}' because it is assigned to {$group->users_count} user(s).");

            return;
        }

        $groupName = $group->name;
        $group->delete();

        session()->flash('message', "Permission group '{$groupName}' deleted successfully.");
    }

    public function openPermissionsModal(int $groupId): void
    {
        if (Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }

        $group = PermissionGroup::with('permissions')->findOrFail($groupId);

        $this->managingGroupId = $group->id;
        $this->managingGroupName = $group->name;
        $this->permissionSearch = '';
        $this->selectedPermissions = $group->permissions->pluck('id')->map(fn ($id) => (string) $id)->toArray();

        $this->dispatch('open-modal', 'manage-group-permissions-modal');
    }

    public function savePermissions(): void
    {
        if (Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }
        $this->authorizeSidebarWrite('admin.access-management');

        $group = PermissionGroup::findOrFail($this->managingGroupId);
        $permissionIds = array_map('intval', array_filter($this->selectedPermissions, 'is_numeric'));
        $group->syncPermissions($permissionIds);

        $this->dispatch('close-modal', 'manage-group-permissions-modal');
        session()->flash('message', "Permissions for '{$group->name}' updated successfully.");
    }

    public function selectAllPermissions(): void
    {
        $this->selectedPermissions = Permission::pluck('id')->map(fn ($id) => (string) $id)->toArray();
    }

    public function deselectAllPermissions(): void
    {
        $this->selectedPermissions = [];
    }

    public function toggleGroupPermissions(string $groupName): void
    {
        $groupPermissionIds = Permission::where('group', $groupName)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->toArray();

        $allSelected = empty(array_diff($groupPermissionIds, $this->selectedPermissions));

        if ($allSelected) {
            $this->selectedPermissions = array_values(array_diff($this->selectedPermissions, $groupPermissionIds));
        } else {
            $this->selectedPermissions = array_values(array_unique(array_merge($this->selectedPermissions, $groupPermissionIds)));
        }
    }

    public function render()
    {
        $groupsQuery = PermissionGroup::withCount(['users', 'permissions'])->orderBy('name');

        if (! empty($this->search)) {
            $groupsQuery->where('name', 'like', '%' . $this->search . '%');
        }

        $groups = $groupsQuery->paginate(12);

        $allPermissionsQuery = Permission::orderBy('group')->orderBy('label');
        $allPermissionsUnfiltered = (clone $allPermissionsQuery)->get();

        $allGroupsList = $allPermissionsUnfiltered->pluck('group')->unique()->sort()->values();

        if (! empty($this->permissionSearch)) {
            $term = '%' . $this->permissionSearch . '%';
            $allPermissionsQuery->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('label', 'like', $term)
                    ->orWhere('group', 'like', $term);
            });
        }

        $groupedPermissions = $allPermissionsQuery->get()->groupBy('group');
        $allGroupedPermissions = $allPermissionsUnfiltered->groupBy('group');

        $matrixPermissionsQuery = Permission::orderBy('group')->orderBy('label');
        if (! empty($this->matrixSearch)) {
            $term = '%' . $this->matrixSearch . '%';
            $matrixPermissionsQuery->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('label', 'like', $term)
                    ->orWhere('group', 'like', $term);
            });
        }
        if (! empty($this->matrixGroupFilter)) {
            $matrixPermissionsQuery->where('group', $this->matrixGroupFilter);
        }
        $matrixGroupedPermissions = $matrixPermissionsQuery->get()->groupBy('group');

        $allGroups = PermissionGroup::with('permissions')->orderBy('name')->get();
        $matrixState = [];
        foreach ($allGroups as $g) {
            $groupPermNames = $g->permissions->pluck('name')->toArray();
            foreach ($allPermissionsUnfiltered as $p) {
                $matrixState[$g->id][$p->id] = in_array($p->name, $groupPermNames, true);
            }
        }

        return view('livewire.admin.permission-group-manager', [
            'groups' => $groups,
            'groupedPermissions' => $groupedPermissions,
            'allGroupedPermissions' => $allGroupedPermissions,
            'totalPermissionsCount' => $allPermissionsUnfiltered->count(),
            'allGroups' => $allGroups,
            'allGroupsList' => $allGroupsList,
            'matrixGroupedPermissions' => $matrixGroupedPermissions,
            'matrixState' => $matrixState,
        ]);
    }
}
