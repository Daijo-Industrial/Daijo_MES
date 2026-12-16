<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('permission_groups')) {
            Schema::create('permission_groups', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('permission_group_permissions')) {
            Schema::create('permission_group_permissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('permission_group_id')->constrained('permission_groups')->cascadeOnDelete();
                $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['permission_group_id', 'permission_id'], 'pg_perm_unique');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'permission_group_id')) {
                $table->foreignId('permission_group_id')
                    ->nullable()
                    ->after('role_id')
                    ->constrained('permission_groups')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('users', 'is_superuser')) {
                $table->boolean('is_superuser')
                    ->default(false)
                    ->after('is_active');
            }
        });

        // Backfill is_superuser for existing SUPER-ADMIN users
        $superAdminRoleIds = DB::table('roles')
            ->whereRaw('UPPER(TRIM(name)) = ?', ['SUPER-ADMIN'])
            ->pluck('id');

        if ($superAdminRoleIds->isNotEmpty()) {
            DB::table('users')
                ->whereIn('role_id', $superAdminRoleIds)
                ->update(['is_superuser' => true]);
        }

        // Backfill PermissionGroups from existing non-SUPER-ADMIN roles
        $now = now();
        $defaultMap = [
            'ADMIN' => [
                'view-admin-links', 'manage-branches-departments', 'view-workshop-links',
                'view-warehouse-links', 'view-operator-links', 'view-pe-links',
                'view-store-links', 'view-ppic-links', 'view-maintenance-links',
                'second-process-work-orders.view', 'second-process-work-orders.create',
                'second-process-work-orders.update', 'second-process-work-orders.release',
                'second-process-work-orders.revert', 'second-process-work-orders.delete',
                'second-process-first-piece.view', 'second-process-first-piece.create',
                'second-process-first-piece.update', 'second-process-first-piece.delete',
                'second-process-first-piece.sign',
                'second-process-ipqc.view', 'second-process-ipqc.create',
                'second-process-ipqc.update', 'second-process-ipqc.delete',
                'second-process-dashboard', 'second-process-sessions', 'second-process-approvals',
                'second-process-reports.view', 'second-process-reports.create',
                'second-process-reports.update', 'second-process-reports.delete',
                'second-process-reports.sign', 'second-process-reports.reject',
                'second-process-analytics', 'second-process-defects',
                'view-assembly-process-links', 'view-business-links', 'view-production-links',
                'view-quality-links', 'execute-qc-inspections', 'ipqc-daily-report',
            ],
            'WORKSHOP' => ['view-workshop-links'],
            'WAREHOUSE' => ['view-warehouse-links'],
            'OPERATOR' => ['view-operator-links'],
            'PE' => [
                'view-pe-links',
                'second-process-work-orders.view', 'second-process-work-orders.create',
                'second-process-work-orders.update', 'second-process-work-orders.release',
                'second-process-work-orders.revert', 'second-process-work-orders.delete',
                'second-process-dashboard', 'second-process-reports.view',
                'second-process-reports.create', 'second-process-reports.update',
                'second-process-analytics', 'second-process-defects',
            ],
            'STORE' => ['view-store-links'],
            'PPIC' => ['view-ppic-links', 'second-process-reports.view', 'second-process-analytics'],
            'MAINTENANCE' => ['view-maintenance-links'],
            'ASSEMBLY-PROCESS' => ['view-assembly-process-links'],
            'BUSINESS' => ['view-business-links'],
            'PRODUCTION' => [
                'view-production-links', 'second-process-reports.view',
                'second-process-reports.create', 'second-process-reports.update',
                'second-process-reports.sign', 'second-process-dashboard', 'second-process-sessions',
            ],
            'QUALITY' => [
                'view-quality-links', 'execute-qc-inspections', 'ipqc-daily-report',
                'second-process-first-piece.view', 'second-process-first-piece.create',
                'second-process-first-piece.update', 'second-process-first-piece.delete',
                'second-process-first-piece.sign',
                'second-process-ipqc.view', 'second-process-ipqc.create',
                'second-process-ipqc.update', 'second-process-ipqc.delete',
                'second-process-reports.view', 'second-process-reports.sign',
                'second-process-reports.reject', 'second-process-dashboard', 'second-process-defects',
            ],
            'QC' => [
                'view-quality-links', 'execute-qc-inspections', 'ipqc-daily-report',
                'second-process-first-piece.view', 'second-process-first-piece.create',
                'second-process-first-piece.update', 'second-process-first-piece.delete',
                'second-process-first-piece.sign',
                'second-process-ipqc.view', 'second-process-ipqc.create',
                'second-process-ipqc.update', 'second-process-ipqc.delete',
                'second-process-reports.view', 'second-process-reports.sign',
                'second-process-reports.reject', 'second-process-dashboard', 'second-process-defects',
            ],
            'CHECKER' => [
                'view-operator-links', 'view-production-links',
                'second-process-reports.view', 'second-process-reports.create',
                'second-process-reports.update', 'second-process-reports.sign',
                'second-process-dashboard',
            ],
            'LEADER' => [
                'view-operator-links', 'view-production-links',
                'second-process-reports.view', 'second-process-reports.create',
                'second-process-reports.update', 'second-process-reports.sign',
                'second-process-reports.reject', 'second-process-dashboard',
                'second-process-work-orders.view', 'second-process-work-orders.create',
                'second-process-work-orders.update', 'second-process-work-orders.release',
                'second-process-work-orders.revert', 'second-process-approvals',
                'second-process-sessions', 'second-process-analytics', 'second-process-defects',
            ],
            'SUPERVISOR' => [
                'view-operator-links', 'view-production-links',
                'second-process-reports.view', 'second-process-reports.create',
                'second-process-reports.update', 'second-process-reports.delete',
                'second-process-reports.sign', 'second-process-reports.reject',
                'second-process-dashboard',
                'second-process-work-orders.view', 'second-process-work-orders.create',
                'second-process-work-orders.update', 'second-process-work-orders.release',
                'second-process-work-orders.revert', 'second-process-work-orders.delete',
                'second-process-approvals', 'second-process-sessions',
                'second-process-analytics', 'second-process-defects',
            ],
        ];

        $roles = DB::table('roles')->get();
        $permissionsByName = DB::table('permissions')->pluck('id', 'name');
        $hasRolePermissions = Schema::hasTable('role_permissions');
        $hasConfiguredCol = Schema::hasColumn('roles', 'permissions_configured');

        foreach ($roles as $role) {
            $roleNameUpper = strtoupper(trim($role->name));
            if ($roleNameUpper === 'SUPER-ADMIN') {
                continue;
            }

            $existingGroup = DB::table('permission_groups')->where('name', $role->name)->first();
            $groupId = $existingGroup?->id ?? DB::table('permission_groups')->insertGetId([
                'name' => $role->name,
                'description' => "Migrated from {$role->name} role",
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $permIds = collect();
            if ($hasRolePermissions && $hasConfiguredCol && $role->permissions_configured) {
                $permIds = DB::table('role_permissions')
                    ->where('role_id', $role->id)
                    ->pluck('permission_id');
            } elseif (isset($defaultMap[$roleNameUpper])) {
                $permIds = collect($defaultMap[$roleNameUpper])
                    ->map(fn ($name) => $permissionsByName[$name] ?? null)
                    ->filter()
                    ->values();
            }

            foreach ($permIds as $permId) {
                DB::table('permission_group_permissions')->updateOrInsert(
                    ['permission_group_id' => $groupId, 'permission_id' => $permId],
                    ['created_at' => $now, 'updated_at' => $now]
                );
            }

            DB::table('users')
                ->where('role_id', $role->id)
                ->whereNull('permission_group_id')
                ->update(['permission_group_id' => $groupId]);
        }

        if (Schema::hasTable('role_permissions')) {
            Schema::dropIfExists('role_permissions');
        }

        if (Schema::hasColumn('roles', 'permissions_configured')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->dropColumn('permissions_configured');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('roles', 'permissions_configured')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->boolean('permissions_configured')->default(false)->after('name');
            });
        }

        if (! Schema::hasTable('role_permissions')) {
            Schema::create('role_permissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['role_id', 'permission_id']);
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'permission_group_id')) {
                $table->dropConstrainedForeignId('permission_group_id');
            }

            if (Schema::hasColumn('users', 'is_superuser')) {
                $table->dropColumn('is_superuser');
            }
        });

        Schema::dropIfExists('permission_group_permissions');
        Schema::dropIfExists('permission_groups');
    }
};
