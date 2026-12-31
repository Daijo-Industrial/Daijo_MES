<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\ChecksSidebarWrites;
use App\Models\Role;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class RoleManager extends Component
{
    use ChecksSidebarWrites;

    use WithPagination;

    public string $search = '';

    public string $name = '';

    public ?int $editingRoleId = null;

    public string $editingRoleName = '';

    protected $paginationTheme = 'tailwind';

    protected $queryString = [
        'search' => ['except' => ''],
    ];

    public function mount(): void
    {
        if (Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function createRole(): void
    {
        if (Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }
        $this->authorizeSidebarWrite('admin.access-management');

        $this->name = strtoupper(trim($this->name));

        $this->validate([
            'name' => 'required|string|max:50|unique:roles,name',
        ]);

        $role = Role::create([
            'name' => $this->name,
        ]);

        $this->reset(['name']);
        $this->resetErrorBag();
        $this->dispatch('close-modal', 'create-role-modal');
        session()->flash('message', "Role '{$role->name}' created successfully.");
    }

    public function editRole(int $roleId): void
    {
        if (Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }

        $role = Role::findOrFail($roleId);

        $this->editingRoleId = $role->id;
        $this->editingRoleName = $role->name;
        $this->resetErrorBag();
        $this->dispatch('open-modal', 'edit-role-modal');
    }

    public function updateRole(): void
    {
        if (Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }
        $this->authorizeSidebarWrite('admin.access-management');

        $role = Role::findOrFail($this->editingRoleId);

        $this->editingRoleName = strtoupper(trim($this->editingRoleName));

        $this->validate([
            'editingRoleName' => 'required|string|max:50|unique:roles,name,' . $role->id,
        ]);

        $role->update([
            'name' => $this->editingRoleName,
        ]);

        $this->reset(['editingRoleId', 'editingRoleName']);
        $this->dispatch('close-modal', 'edit-role-modal');
        session()->flash('message', "Role '{$role->name}' updated successfully.");
    }

    public function deleteRole(int $roleId): void
    {
        if (Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }
        $this->authorizeSidebarWrite('admin.access-management');

        $role = Role::withCount('users')->findOrFail($roleId);

        if ($role->users_count > 0) {
            session()->flash('error', "Cannot delete role '{$role->name}' because it is still assigned to {$role->users_count} user(s). Reassign them first.");

            return;
        }

        $roleName = $role->name;
        $role->delete();

        session()->flash('message', "Role '{$roleName}' deleted successfully.");
    }

    public function render()
    {
        $rolesQuery = Role::withCount('users')->orderBy('name');

        if (! empty($this->search)) {
            $rolesQuery->where('name', 'like', '%' . $this->search . '%');
        }

        $roles = $rolesQuery->paginate(12);

        return view('livewire.admin.role-manager', [
            'roles' => $roles,
        ]);
    }
}
