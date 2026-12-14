<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $perm = Permission::updateOrCreate(
            ['name' => 'assembly.plans.manage'],
            [
                'label' => 'Assembly Production Plan - Manage',
                'group' => 'Assembly',
                'description' => 'Create, edit, release, and unlock daily Assembly Production Plans.',
            ]
        );

        if (Schema::hasTable('roles') && Schema::hasTable('role_permissions')) {
            $roles = Role::whereIn('name', ['ADMIN', 'SUPER-ADMIN'])->get();
            foreach ($roles as $role) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $role->id, 'permission_id' => $perm->id],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $perm = Permission::where('name', 'assembly.plans.manage')->first();
        if ($perm) {
            if (Schema::hasTable('role_permissions')) {
                DB::table('role_permissions')->where('permission_id', $perm->id)->delete();
            }
            $perm->delete();
        }
    }
};
