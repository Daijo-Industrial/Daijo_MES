<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\ChecksSidebarWrites;
use App\Models\Branch;
use App\Models\MasterZone;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use Livewire\WithPagination;

class UserRoleManager extends Component
{
    use ChecksSidebarWrites;

    use WithPagination;

    public $search = '';

    public $showDeprecated = false;

    // Form fields for adding user
    public $username = '';

    public $name = '';

    public $email = '';

    public $password = '';

    public $role_id = '';

    public $permission_group_id = null;

    public $branch_id = null;

    public $zone_id = null;

    public $selectedUserId = null;

    public $selectedUserName = '';

    public $newPassword = '';

    protected $paginationTheme = 'tailwind';

    protected $queryString = [
        'search' => ['except' => ''],
        'showDeprecated' => ['except' => false],
    ];

    protected $rules = [
        'username' => 'nullable|string|max:255|unique:users,username',
        'name' => 'required|string|max:255',
        'email' => 'required|email|max:255|unique:users,email',
        'password' => 'required|string|min:6',
        'role_id' => 'required|exists:roles,id',
        'permission_group_id' => 'nullable|exists:permission_groups,id',
        'branch_id' => 'nullable|exists:branches,id',
        'zone_id' => 'nullable|exists:master_zones,id',
    ];

    public function mount()
    {
        if (Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingShowDeprecated()
    {
        $this->resetPage();
    }

    public function createUser()
    {
        Gate::authorize('manage-users-roles');
        $this->authorizeSidebarWrite('admin.access-management');

        $this->validate();

        User::create([
            'username' => empty(trim($this->username)) ? null : trim($this->username),
            'name' => trim($this->name),
            'email' => trim($this->email),
            'password' => Hash::make($this->password),
            'role_id' => $this->role_id,
            'permission_group_id' => $this->permission_group_id ?: null,
            'branch_id' => $this->branch_id ?: null,
            'zone_id' => $this->zone_id ?: null,
            'is_active' => true,
        ]);

        session()->flash('message', 'User created successfully.');
        $this->reset(['username', 'name', 'email', 'password', 'role_id', 'permission_group_id', 'branch_id', 'zone_id']);
    }

    public function toggleActivation($userId)
    {
        Gate::authorize('manage-users-roles');
        $this->authorizeSidebarWrite('admin.access-management');

        $user = User::withTrashed()->findOrFail($userId);

        // Prevent self-deactivation
        if ($user->id === auth()->id()) {
            session()->flash('error', 'You cannot deactivate your own account.');

            return;
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        session()->flash('message', 'User status updated to ' . ($user->is_active ? 'Active' : 'Inactive') . '.');
    }

    public function toggleAutoLogin($userId)
    {
        Gate::authorize('manage-users-roles');
        $this->authorizeSidebarWrite('admin.access-management');

        abort_unless(auth()->user()?->isSuperuser(), 403, 'Unauthorized Action.');

        $user = User::findOrFail($userId);

        if ($user->isSuperuser()) {
            session()->flash('error', 'Auto-login cannot be enabled for superuser accounts.');

            return;
        }

        $user->allow_auto_login = ! $user->allow_auto_login;
        $user->save();

        session()->flash('message', "Auto-login for {$user->name} has been " . ($user->allow_auto_login ? 'enabled' : 'disabled') . '.');
    }

    public function changeRole($userId, $roleId)
    {
        Gate::authorize('manage-users-roles');
        $this->authorizeSidebarWrite('admin.access-management');

        $user = User::withTrashed()->findOrFail($userId);

        // Prevent changing own role (to prevent accidental lockout)
        if ($user->id === auth()->id()) {
            session()->flash('error', 'You cannot change your own role.');

            return;
        }

        $user->role_id = $roleId;
        $user->save();

        session()->flash('message', 'User role updated successfully.');
    }

    public function changeBranch($userId, $branchId)
    {
        Gate::authorize('manage-users-roles');
        $this->authorizeSidebarWrite('admin.access-management');

        $user = User::withTrashed()->findOrFail($userId);
        $user->branch_id = ! empty($branchId) ? $branchId : null;
        $user->save();

        session()->flash('message', 'User branch updated successfully.');
    }

    public function changePermissionGroup($userId, $groupId)
    {
        Gate::authorize('manage-users-roles');
        $this->authorizeSidebarWrite('admin.access-management');

        $user = User::withTrashed()->findOrFail($userId);
        $user->permission_group_id = ! empty($groupId) ? $groupId : null;
        $user->save();

        session()->flash('message', 'User permission group updated successfully.');
    }

    public function deprecateUser($userId)
    {
        Gate::authorize('manage-users-roles');
        $this->authorizeSidebarWrite('admin.access-management');

        $user = User::findOrFail($userId);

        if ($user->id === auth()->id()) {
            session()->flash('error', 'You cannot delete your own account.');

            return;
        }

        $user->delete();
        session()->flash('message', 'User has been deprecated/soft-deleted.');
    }

    public function restoreUser($userId)
    {
        Gate::authorize('manage-users-roles');
        $this->authorizeSidebarWrite('admin.access-management');

        $user = User::onlyTrashed()->findOrFail($userId);
        $user->restore();
        session()->flash('message', 'User has been restored.');
    }

    public function selectUserForPasswordChange($userId)
    {
        if (Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }

        $user = User::withTrashed()->findOrFail($userId);
        $this->selectedUserId = $user->id;
        $this->selectedUserName = $user->name;
        $this->newPassword = '';
        $this->resetErrorBag();

        $this->dispatch('open-modal', 'force-change-password-modal');
    }

    public function forceChangePassword()
    {
        if (Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }
        $this->authorizeSidebarWrite('admin.access-management');

        $this->validate([
            'newPassword' => 'required|string|min:8',
        ]);

        $user = User::withTrashed()->findOrFail($this->selectedUserId);
        $user->password = Hash::make($this->newPassword);
        $user->save();

        session()->flash('message', "Password for user {$user->name} has been updated successfully.");

        $this->reset(['selectedUserId', 'selectedUserName', 'newPassword']);
        $this->dispatch('close-modal', 'force-change-password-modal');
    }

    public function render()
    {
        $query = User::with([
            'role',
            'permissionGroup',
            'branch',
            'zone' => function ($q) {
                $q->select('*', 'zone_name as name');
            },
        ]);

        if ($this->showDeprecated) {
            $query->onlyTrashed();
        } else {
            $query->withoutTrashed();
        }

        if (! empty($this->search)) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('email', 'like', '%' . $this->search . '%')
                    ->orWhere('username', 'like', '%' . $this->search . '%');
            });
        }

        $users = $query->paginate(10);
        $roles = Role::orderBy('name')->get();
        $permissionGroups = PermissionGroup::active()->orderBy('name')->get();
        $branches = Branch::active()->orderBy('name')->get();

        $zones = MasterZone::select('*', 'zone_name as name')->orderBy('zone_name')->get();

        $trashedCount = User::onlyTrashed()->count();

        return view('livewire.admin.user-role-manager', compact('users', 'roles', 'permissionGroups', 'zones', 'branches', 'trashedCount'));
    }
}
