<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $roleMap = [
        'ASSEMBLY-PROCESS' => [
            'assembly.reports.create',
            'assembly.reports.submit',
        ],
        'ASSEMBLY-LEADER' => [
            'assembly.reports.view',
            'assembly.reports.create',
            'assembly.reports.submit',
            'assembly.reports.approve',
            'assembly.operators.manage',
        ],
        'ASSEMBLY-PLANNER' => [
            'assembly.plans.manage',
            'assembly.reports.view',
        ],
        'ASSEMBLY-SUPERVISOR' => [
            'assembly.plans.manage',
            'assembly.reports.view',
            'assembly.reports.approve',
            'assembly.operators.manage',
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('role_permissions')) {
            return;
        }

        $permIdsByName = Permission::whereIn('name', [
            'assembly.plans.manage',
            'assembly.reports.view',
            'assembly.reports.create',
            'assembly.reports.submit',
            'assembly.reports.approve',
            'assembly.operators.manage',
        ])->pluck('id', 'name');

        // Rename legacy ASSEMBLYPROCESS role to ASSEMBLY-PROCESS if present
        $legacyRole = Role::where('name', 'ASSEMBLYPROCESS')->first();
        if ($legacyRole && ! Role::where('name', 'ASSEMBLY-PROCESS')->exists()) {
            $legacyRole->update(['name' => 'ASSEMBLY-PROCESS']);
        }

        foreach ($this->roleMap as $roleName => $permNames) {
            $role = Role::firstOrCreate(
                ['name' => $roleName],
                ['permissions_configured' => true]
            );

            if (! $role->permissions_configured) {
                $role->update(['permissions_configured' => true]);
            }

            foreach ($permNames as $permName) {
                $permId = $permIdsByName->get($permName);
                if (! $permId) {
                    continue;
                }

                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $role->id, 'permission_id' => $permId],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('role_permissions')) {
            return;
        }

        $permIds = Permission::where('name', 'like', 'assembly.%')->pluck('id');

        foreach (array_keys($this->roleMap) as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if (! $role) {
                continue;
            }

            DB::table('role_permissions')
                ->where('role_id', $role->id)
                ->whereIn('permission_id', $permIds)
                ->delete();

            if ($roleName !== 'ASSEMBLY-PROCESS') {
                $role->delete();
            }
        }
    }
};
