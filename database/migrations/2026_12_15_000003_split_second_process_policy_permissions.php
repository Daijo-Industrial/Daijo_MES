<?php

use App\Models\Permission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $splitPermissions = [
            // Work Orders
            [
                'name' => 'second-process-work-orders.view',
                'label' => 'SP Work Orders: View',
                'group' => 'Second Process',
                'description' => 'View Second Process work orders list and details.',
            ],
            [
                'name' => 'second-process-work-orders.create',
                'label' => 'SP Work Orders: Create',
                'group' => 'Second Process',
                'description' => 'Create new Second Process work orders.',
            ],
            [
                'name' => 'second-process-work-orders.update',
                'label' => 'SP Work Orders: Edit',
                'group' => 'Second Process',
                'description' => 'Edit draft Second Process work orders.',
            ],
            [
                'name' => 'second-process-work-orders.release',
                'label' => 'SP Work Orders: Release',
                'group' => 'Second Process',
                'description' => 'Release draft Second Process work orders to production.',
            ],
            [
                'name' => 'second-process-work-orders.revert',
                'label' => 'SP Work Orders: Revert to Draft',
                'group' => 'Second Process',
                'description' => 'Revert planned Second Process work orders back to draft.',
            ],
            [
                'name' => 'second-process-work-orders.delete',
                'label' => 'SP Work Orders: Delete',
                'group' => 'Second Process',
                'description' => 'Delete draft or planned Second Process work orders.',
            ],

            // Daily Production Reports
            [
                'name' => 'second-process-reports.view',
                'label' => 'SP Daily Reports: View',
                'group' => 'Second Process',
                'description' => 'View Second Process daily production reports and reconciliation.',
            ],
            [
                'name' => 'second-process-reports.create',
                'label' => 'SP Daily Reports: Create',
                'group' => 'Second Process',
                'description' => 'Create new Second Process daily production reports.',
            ],
            [
                'name' => 'second-process-reports.update',
                'label' => 'SP Daily Reports: Edit',
                'group' => 'Second Process',
                'description' => 'Edit Second Process daily production reports.',
            ],
            [
                'name' => 'second-process-reports.delete',
                'label' => 'SP Daily Reports: Delete',
                'group' => 'Second Process',
                'description' => 'Delete Second Process daily production reports.',
            ],
            [
                'name' => 'second-process-reports.sign',
                'label' => 'SP Daily Reports: Sign',
                'group' => 'Second Process',
                'description' => 'Sign approval slots on Second Process daily production reports.',
            ],
            [
                'name' => 'second-process-reports.reject',
                'label' => 'SP Daily Reports: Reject',
                'group' => 'Second Process',
                'description' => 'Reject submitted or in-review Second Process daily production reports back to draft.',
            ],

            // First Piece Inspections
            [
                'name' => 'second-process-first-piece.view',
                'label' => 'SP First Piece: View',
                'group' => 'Second Process',
                'description' => 'View First Piece Inspection (FPI) records.',
            ],
            [
                'name' => 'second-process-first-piece.create',
                'label' => 'SP First Piece: Create',
                'group' => 'Second Process',
                'description' => 'Create First Piece Inspection (FPI) records.',
            ],
            [
                'name' => 'second-process-first-piece.update',
                'label' => 'SP First Piece: Edit',
                'group' => 'Second Process',
                'description' => 'Edit unchecked First Piece Inspection (FPI) records.',
            ],
            [
                'name' => 'second-process-first-piece.delete',
                'label' => 'SP First Piece: Delete',
                'group' => 'Second Process',
                'description' => 'Delete First Piece Inspection (FPI) records.',
            ],
            [
                'name' => 'second-process-first-piece.sign',
                'label' => 'SP First Piece: Sign',
                'group' => 'Second Process',
                'description' => 'Sign QC check and approval slots on First Piece Inspections.',
            ],

            // IPQC Inspections
            [
                'name' => 'second-process-ipqc.view',
                'label' => 'SP IPQC: View',
                'group' => 'Second Process',
                'description' => 'View In-Process Quality Control (IPQC) inspection records.',
            ],
            [
                'name' => 'second-process-ipqc.create',
                'label' => 'SP IPQC: Create',
                'group' => 'Second Process',
                'description' => 'Create In-Process Quality Control (IPQC) inspection records.',
            ],
            [
                'name' => 'second-process-ipqc.update',
                'label' => 'SP IPQC: Edit',
                'group' => 'Second Process',
                'description' => 'Edit ongoing In-Process Quality Control (IPQC) inspection records.',
            ],
            [
                'name' => 'second-process-ipqc.delete',
                'label' => 'SP IPQC: Delete',
                'group' => 'Second Process',
                'description' => 'Delete In-Process Quality Control (IPQC) inspection records.',
            ],
        ];

        foreach ($splitPermissions as $permData) {
            Permission::updateOrCreate(
                ['name' => $permData['name']],
                $permData
            );
        }

        $mapping = [
            'second-process-work-orders' => [
                'second-process-work-orders.view',
                'second-process-work-orders.create',
                'second-process-work-orders.update',
                'second-process-work-orders.release',
                'second-process-work-orders.revert',
                'second-process-work-orders.delete',
            ],
            'second-process-reports' => [
                'second-process-reports.view',
                'second-process-reports.create',
                'second-process-reports.update',
                'second-process-reports.delete',
                'second-process-reports.sign',
                'second-process-reports.reject',
            ],
            'second-process-first-piece' => [
                'second-process-first-piece.view',
                'second-process-first-piece.create',
                'second-process-first-piece.update',
                'second-process-first-piece.delete',
                'second-process-first-piece.sign',
            ],
            'second-process-ipqc' => [
                'second-process-ipqc.view',
                'second-process-ipqc.create',
                'second-process-ipqc.update',
                'second-process-ipqc.delete',
            ],
        ];

        $now = now();

        foreach ($mapping as $coarseName => $abilityNames) {
            $coarsePerm = Permission::where('name', $coarseName)->first();
            if (! $coarsePerm) {
                continue;
            }

            $roleIds = DB::table('role_permissions')
                ->where('permission_id', $coarsePerm->id)
                ->pluck('role_id')
                ->unique();

            $abilityPermIds = Permission::whereIn('name', $abilityNames)->pluck('id');

            foreach ($roleIds as $roleId) {
                foreach ($abilityPermIds as $permId) {
                    DB::table('role_permissions')->updateOrInsert(
                        ['role_id' => $roleId, 'permission_id' => $permId],
                        ['created_at' => $now, 'updated_at' => $now]
                    );
                }
            }
        }

        Permission::whereIn('name', array_keys($mapping))->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $coarsePermissions = [
            [
                'name' => 'second-process-work-orders',
                'label' => 'SP Work Orders',
                'group' => 'Second Process',
                'description' => 'Full access to Second Process work orders: view, create, edit, release, and revert lot dispatches.',
            ],
            [
                'name' => 'second-process-first-piece',
                'label' => 'SP First Piece Inspections',
                'group' => 'Second Process',
                'description' => 'Access and inspect First Piece Inspection (FPI) setup and approval gate records.',
            ],
            [
                'name' => 'second-process-ipqc',
                'label' => 'SP IPQC Inspections',
                'group' => 'Second Process',
                'description' => 'Access and manage In-Process Quality Control (IPQC) sample measurement records.',
            ],
            [
                'name' => 'second-process-reports',
                'label' => 'SP Daily Production Reports',
                'group' => 'Second Process',
                'description' => 'Full access to daily reports: view, create, edit, delete, reconcile material input/output, and print.',
            ],
        ];

        foreach ($coarsePermissions as $permData) {
            Permission::updateOrCreate(['name' => $permData['name']], $permData);
        }

        $reverseMapping = [
            'second-process-work-orders' => [
                'second-process-work-orders.view',
                'second-process-work-orders.create',
                'second-process-work-orders.update',
                'second-process-work-orders.release',
                'second-process-work-orders.revert',
                'second-process-work-orders.delete',
            ],
            'second-process-reports' => [
                'second-process-reports.view',
                'second-process-reports.create',
                'second-process-reports.update',
                'second-process-reports.delete',
                'second-process-reports.sign',
                'second-process-reports.reject',
            ],
            'second-process-first-piece' => [
                'second-process-first-piece.view',
                'second-process-first-piece.create',
                'second-process-first-piece.update',
                'second-process-first-piece.delete',
                'second-process-first-piece.sign',
            ],
            'second-process-ipqc' => [
                'second-process-ipqc.view',
                'second-process-ipqc.create',
                'second-process-ipqc.update',
                'second-process-ipqc.delete',
            ],
        ];

        $now = now();

        foreach ($reverseMapping as $coarseName => $abilityNames) {
            $coarsePerm = Permission::where('name', $coarseName)->first();
            if (! $coarsePerm) {
                continue;
            }

            $abilityPermIds = Permission::whereIn('name', $abilityNames)->pluck('id');
            if ($abilityPermIds->isEmpty()) {
                continue;
            }

            $roleIds = DB::table('role_permissions')
                ->whereIn('permission_id', $abilityPermIds)
                ->pluck('role_id')
                ->unique();

            foreach ($roleIds as $roleId) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $coarsePerm->id],
                    ['created_at' => $now, 'updated_at' => $now]
                );
            }

            Permission::whereIn('id', $abilityPermIds)->delete();
        }
    }
};
