<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $permissions = [
        [
            'name' => 'assembly.reports.view',
            'label' => 'Assembly Daily Reports - View',
            'group' => 'Assembly',
            'description' => 'View Assembly Daily Reports overview and details.',
        ],
        [
            'name' => 'assembly.reports.create',
            'label' => 'Assembly Daily Reports - Create/Edit',
            'group' => 'Assembly',
            'description' => 'Create and edit draft Assembly Daily Reports.',
        ],
        [
            'name' => 'assembly.reports.submit',
            'label' => 'Assembly Daily Reports - Submit',
            'group' => 'Assembly',
            'description' => 'Submit draft Assembly Daily Reports for review.',
        ],
        [
            'name' => 'assembly.reports.approve',
            'label' => 'Assembly Daily Reports - Approve/Reopen',
            'group' => 'Assembly',
            'description' => 'Approve or reopen submitted Assembly Daily Reports (Line Leader / Supervisor).',
        ],
        [
            'name' => 'assembly.operators.manage',
            'label' => 'Assembly Line Operators - Manage',
            'group' => 'Assembly',
            'description' => 'Create, edit, and deactivate Assembly Line Operators roster.',
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $permIds = [];
        foreach ($this->permissions as $data) {
            $perm = Permission::updateOrCreate(['name' => $data['name']], $data);
            $permIds[] = $perm->id;
        }

        if (Schema::hasTable('roles') && Schema::hasTable('role_permissions')) {
            $adminRoles = Role::whereIn('name', ['ADMIN', 'SUPER-ADMIN'])->get();
            foreach ($adminRoles as $role) {
                foreach ($permIds as $permId) {
                    DB::table('role_permissions')->updateOrInsert(
                        ['role_id' => $role->id, 'permission_id' => $permId],
                        ['created_at' => now(), 'updated_at' => now()]
                    );
                }
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $names = array_column($this->permissions, 'name');
        $perms = Permission::whereIn('name', $names)->get();
        foreach ($perms as $perm) {
            if (Schema::hasTable('role_permissions')) {
                DB::table('role_permissions')->where('permission_id', $perm->id)->delete();
            }
            $perm->delete();
        }
    }
};
