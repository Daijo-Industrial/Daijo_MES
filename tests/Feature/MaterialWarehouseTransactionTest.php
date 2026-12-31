<?php

namespace Tests\Feature;

use App\Livewire\MaterialWarehouse\MasterListMaterialIndex;
use App\Livewire\MaterialWarehouse\MaterialIncomingCreator;
use App\Livewire\MaterialWarehouse\MaterialOutgoingCreator;
use App\Livewire\MaterialWarehouse\MaterialPalletIndex;
use App\Livewire\MaterialWarehouse\MaterialQrLookup;
use App\Livewire\MaterialWarehouse\MaterialStockCard;
use App\Models\MasterListMaterial;
use App\Models\MwhPallet;
use App\Models\MwhPosition;
use App\Models\MwhRack;
use App\Models\MwhWarehouse;
use App\Models\User;
use App\Services\MaterialWarehouseService;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class MaterialWarehouseTransactionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]]);

        $this->createTestSchema();
        (require database_path('migrations/2026_12_22_000003_add_is_hidden_to_master_list_materials.php'))->up();
        (require database_path('migrations/2026_12_22_000008_add_item_group_to_master_list_materials_table.php'))->up();
        (require database_path('migrations/2026_12_16_000002_create_mwh_pallet_returns_table.php'))->up();
    }

    private function createTestSchema(): void
    {
        Schema::dropIfExists('mwh_outgoings');
        Schema::dropIfExists('mwh_pallets');
        Schema::dropIfExists('mwh_incoming_headers');

        if (! Schema::hasTable('mwh_warehouses')) {
            Schema::create('mwh_warehouses', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('whse_code')->unique();
                $table->string('whse_name');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('mwh_racks')) {
            Schema::create('mwh_racks', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->foreignId('whse_id');
                $table->string('rack_code');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('mwh_positions')) {
            Schema::create('mwh_positions', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->foreignId('rack_id');
                $table->integer('level_no');
                $table->integer('slot_no');
                $table->string('position_code')->unique();
                $table->string('slot_label')->nullable();
                $table->string('status')->default('EMPTY');
                $table->string('last_item_code')->nullable();
                $table->integer('max_capacity')->default(1000);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('master_list_materials')) {
            Schema::create('master_list_materials', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('item_code', 100)->unique();
                $table->text('item_description')->nullable();
                $table->string('preferred_supplier', 100)->nullable();
                $table->string('purchasing_uom', 50)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('mwh_incoming_headers')) {
            Schema::create('mwh_incoming_headers', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->foreignId('whse_id')->nullable();
                $table->string('document_no')->unique();
                $table->string('incoming_type')->default('SUPPLIER');
                $table->string('supplier_name')->nullable();
                $table->string('returned_from')->nullable();
                $table->string('po_number')->nullable();
                $table->string('original_outgoing_code')->nullable();
                $table->date('arrival_date');
                $table->text('remarks')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('mwh_pallets')) {
            Schema::create('mwh_pallets', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->foreignId('whse_id')->nullable();
                $table->string('pallet_id')->unique();
                $table->foreignId('incoming_header_id')->nullable();
                $table->string('item_code');
                $table->string('lot_no')->nullable();
                $table->decimal('initial_qty', 12, 2)->default(0);
                $table->decimal('current_qty', 12, 2)->default(0);
                $table->string('uom', 20)->default('KG');
                $table->foreignId('position_id')->nullable();
                $table->foreignId('initial_position_id')->nullable();
                $table->enum('status', ['STORED', 'PARTIAL', 'EMPTY'])->default('STORED');
                $table->boolean('is_qc_hold')->default(false);
                $table->text('qc_hold_reason')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('mwh_outgoings')) {
            Schema::create('mwh_outgoings', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->foreignId('whse_id')->nullable();
                $table->string('outgoing_code')->unique();
                $table->string('pallet_id');
                $table->foreignId('position_id')->nullable();
                $table->string('item_code');
                $table->decimal('qty_taken', 12, 2)->default(0);
                $table->string('uom', 20)->default('KG');
                $table->date('outgoing_date');
                $table->string('issued_to')->nullable();
                $table->text('remarks')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('users')) {
            Schema::create('users', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->foreignId('role_id')->nullable();
                $table->string('password')->default('password');
                $table->timestamps();
            });
        }
    }

    public function test_sidebar_form_saves_and_revokes_a_mode_with_a_dotted_route_name(): void
    {
        Schema::table('users', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->softDeletes();
        });
        foreach ([
            '2026_12_22_000010_add_blocked_sidebar_routes_to_users_table.php',
            '2026_12_22_000011_add_extra_sidebar_routes_to_users_table.php',
            '2026_12_22_000012_add_store_moulding_full_access_to_users_table.php',
            '2026_12_22_000013_add_sidebar_feature_modes_to_users_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        $target = User::create(['name' => 'Warehouse Viewer', 'email' => 'viewer@example.test']);
        $admin = new User(['name' => 'Admin', 'is_superuser' => true]);
        $this->actingAs($admin);

        $url = route('admin.user-sidebar.update', $target);
        $this->put($url, [
            'extra' => ['wms.mapping'],
            'feature_modes' => ['wms.mapping' => 'view'],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue($target->fresh()->sidebarFeatureIsReadOnly('wms.mapping'));

        $this->put($url, [
            'extra' => ['wms.mapping'],
            'feature_modes' => ['wms.mapping' => 'full'],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('full', $target->fresh()->sidebar_feature_modes['wms.mapping']);

        $this->put($url, [])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame([], $target->fresh()->sidebar_feature_modes);
    }

    public function test_view_mode_rejects_direct_material_transaction_actions(): void
    {
        foreach ([
            '2026_10_13_000001_create_mwh_daily_audits_table.php',
            '2026_11_06_000002_create_production_material_requests_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }

        $user = new User(['name' => 'Material Viewer']);
        $this->actingAs($user);
        $cases = [
            'mwh.incoming.create' => [MaterialIncomingCreator::class, ['saveIncoming' => []]],
            'mwh.outgoing.create' => [MaterialOutgoingCreator::class, ['processPicking' => []]],
            'mwh.outgoing.history' => [\App\Livewire\MaterialWarehouse\MaterialOutgoingHistory::class, ['deleteOutgoing' => []]],
            'mwh.pallets.index' => [MaterialPalletIndex::class, [
                'saveQcHold' => [], 'toggleQcHoldDirect' => [1], 'saveRelocation' => [], 'deletePallet' => [1],
            ]],
            'mwh.requests' => [\App\Livewire\MaterialWarehouse\MaterialRequestManager::class, ['confirmReject' => []]],
            'mwh.daily-audit' => [\App\Livewire\MaterialWarehouse\MaterialDailyAudit::class, ['saveAudit' => []]],
        ];

        foreach ($cases as $feature => [$component, $actions]) {
            $user->sidebar_feature_modes = [$feature => 'view'];
            foreach ($actions as $method => $arguments) {
                Livewire::test($component)->call($method, ...$arguments)->assertForbidden();
            }
        }
        $this->assertDatabaseCount('mwh_warehouses', 0);

        $user->sidebar_feature_modes = ['mwh.requests' => 'view'];
        Livewire::test(MaterialOutgoingCreator::class)
            ->set('request_id', 1)->call('processPicking')->assertForbidden();
    }

    public function test_view_mode_blocks_writes_through_livewire(): void
    {
        foreach ([
            '2026_10_29_000001_create_master_machines_table.php',
            '2026_11_06_000001_create_production_material_station_tables.php',
            '2026_11_06_000002_create_production_material_requests_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }

        $user = new \App\Models\User(['name' => 'Station Viewer']);
        $user->sidebar_feature_modes = ['production.material-station' => 'view'];
        $this->actingAs($user);
        $actions = [
            'quickScanReceive' => [],
            'confirmVerification' => [],
            'revertReceipt' => [1],
            'saveMaterialUsage' => [],
            'deleteUsage' => [1],
            'saveMaterialRequest' => [],
            'cancelRequest' => [1],
        ];
        foreach ($actions as $method => $arguments) {
            Livewire::test(\App\Livewire\Production\ProductionMaterialStation::class)->call($method, ...$arguments)->assertForbidden();
        }
    }

    public function test_master_machine_view_mode_rejects_livewire_writes(): void
    {
        (require database_path('migrations/2026_10_29_000001_create_master_machines_table.php'))->up();
        $user = new User(['name' => 'Master Machine Viewer']);
        $user->sidebar_feature_modes = ['master-machine.index' => 'view'];
        $this->actingAs($user);

        foreach ([
            'syncFromOperatorUsers' => [], 'toggleActive' => [1], 'setAllActive' => [true],
            'saveMachine' => [], 'deleteMachine' => [1],
        ] as $method => $arguments) {
            Livewire::test(\App\Livewire\MasterMachineManager::class)->call($method, ...$arguments)->assertForbidden();
        }
        $this->assertDatabaseCount('master_machines', 0);
    }

    public function test_delivery_schedule_view_mode_rejects_livewire_writes(): void
    {
        (require database_path('migrations/2026_01_22_061650_create_master_delivery_schedule_table.php'))->up();
        $user = new User(['name' => 'Delivery Schedule Viewer']);
        $user->sidebar_feature_modes = [
            'delivery-schedule.form' => 'view',
            'delivery-schedule.calendar' => 'view',
        ];
        $this->actingAs($user);

        Livewire::test(\App\Livewire\DeliveryScheduleForm::class)->call('processImport')->assertForbidden();
        Livewire::test(\App\Livewire\DeliveryScheduleForm::class)->call('submit')->assertForbidden();
        Livewire::test(\App\Livewire\DeliveryScheduleCalendar::class)->call('saveSchedule')->assertForbidden();
        Livewire::test(\App\Livewire\DeliveryScheduleCalendar::class)->call('deleteSchedule', 1)->assertForbidden();
        $this->assertDatabaseCount('master_delivery_schedule', 0);
    }

    public function test_ppic_list_up_view_mode_rejects_livewire_writes(): void
    {
        Schema::table('users', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->softDeletes();
        });
        (require database_path('migrations/2026_10_02_000002_create_ppic_list_ups_table.php'))->up();
        $user = new User(['name' => 'PPIC Viewer']);
        $user->sidebar_feature_modes = ['ppic.listup.index' => 'view'];
        $this->actingAs($user);

        foreach (['reopenDraft', 'saveDraft', 'generateToDailyItemCodes'] as $action) {
            Livewire::test(\App\Livewire\Ppic\PpicListUpMachine::class)->call($action)->assertForbidden();
        }
        $this->assertDatabaseCount('ppic_list_ups', 0);
    }

    public function test_assembly_view_mode_blocks_operator_and_plan_writes(): void
    {
        foreach ([
            '2026_12_11_000001_create_assembly_daily_report_tables.php',
            '2026_12_14_000001_create_assembly_production_plans_tables.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        $user = new User(['name' => 'Assembly Viewer']);
        $user->sidebar_feature_modes = [
            'assembly.operators.index' => 'view',
            'assembly.plans.index' => 'view',
        ];
        $this->actingAs($user);

        Livewire::test(\App\Livewire\Assembly\OperatorManager::class)->call('save')->assertForbidden();
        Livewire::test(\App\Livewire\Assembly\OperatorManager::class)->call('toggleActive', 1)->assertForbidden();
        foreach ([
            'addItem' => [], 'removeItem' => [1], 'moveItem' => [1, 'up'],
            'clonePreviousDay' => [], 'releaseToLines' => [], 'unlockPlan' => [],
        ] as $method => $arguments) {
            Livewire::test(\App\Livewire\Assembly\ProductionPlanManager::class)->call($method, ...$arguments)->assertForbidden();
        }
        $this->assertDatabaseCount('assembly_production_plans', 0);
        $this->assertDatabaseCount('assembly_line_operators', 0);
    }

    public function test_master_item_view_mode_rejects_livewire_file_changes(): void
    {
        (require database_path('migrations/2024_12_03_072914_create_master_list_items_table.php'))->up();
        $user = new User(['name' => 'Master Item Viewer']);
        $user->sidebar_feature_modes = ['master-item.index' => 'view'];
        $this->actingAs($user);

        Livewire::test(\App\Livewire\ItemSearch::class)->call('setFileActive', 1, false)->assertForbidden();
        Livewire::test(\App\Livewire\ItemSearch::class)->call('deleteFile', 1)->assertForbidden();
    }

    public function test_operator_machine_report_view_mode_blocks_livewire_lot_changes(): void
    {
        Schema::table('users', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->softDeletes();
        });
        (require database_path('migrations/2025_10_29_033157_create_production_ng_types_table.php'))->up();
        $role = new \App\Models\Role(['name' => 'OPERATOR']);
        $user = new User(['name' => 'Operator Viewer']);
        $user->setRelation('role', $role);
        $user->sidebar_feature_modes = ['operator.daily-report' => 'view'];
        $this->actingAs($user);

        foreach (['saveMaterialLot' => [], 'addAccessoryLot' => [], 'deleteAccessoryLot' => [1]] as $method => $arguments) {
            Livewire::test(\App\Livewire\Report\MachineDailyReport::class)
                ->call($method, ...$arguments)->assertForbidden();
        }
    }

    public function test_customer_and_business_partner_view_modes_block_livewire_changes(): void
    {
        foreach ([
            '2026_09_10_000001_create_branches_table.php',
            '2026_01_22_061734_create_master_customer_delivery_table.php',
            '2026_10_07_000001_create_master_business_partners_table.php',
            '2026_10_09_055751_add_industry_to_master_business_partners_table.php',
            '2026_11_03_000001_add_branch_id_to_master_business_partners_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        $user = new User(['name' => 'Customer Data Viewer']);
        $user->sidebar_feature_modes = [
            'admin.business-partner-manager' => 'view',
            'admin.customer-delivery-manager' => 'view',
        ];
        $this->actingAs($user);

        foreach (['updateIndustry' => [1, 'GENERAL'], 'updateBranch' => [1, null], 'uploadFile' => []] as $method => $arguments) {
            Livewire::test(\App\Livewire\Admin\BusinessPartnerManager::class)
                ->call($method, ...$arguments)->assertForbidden();
        }
        foreach (['saveEdit' => [], 'createCustomer' => [], 'deleteCustomer' => [1]] as $method => $arguments) {
            Livewire::test(\App\Livewire\Admin\CustomerDeliveryManager::class)
                ->call($method, ...$arguments)->assertForbidden();
        }
    }

    public function test_branch_view_mode_rejects_writes_and_full_keeps_the_branch_gate(): void
    {
        (require database_path('migrations/2026_09_10_000001_create_branches_table.php'))->up();
        Schema::table('users', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->softDeletes();
            $table->unsignedBigInteger('branch_id')->nullable();
        });
        $user = new User(['name' => 'Branch Viewer']);
        $this->actingAs($user);
        \Illuminate\Support\Facades\Gate::define('manage-branches-departments', fn () => true);

        $user->sidebar_feature_modes = ['admin.branches' => 'view'];
        Livewire::test(\App\Livewire\Admin\BranchManager::class)->call('saveBranch')->assertForbidden();
        Livewire::test(\App\Livewire\Admin\BranchManager::class)->call('toggleBranchActive', 1)->assertForbidden();

        $user->sidebar_feature_modes = ['admin.branches' => 'full'];
        Livewire::test(\App\Livewire\Admin\BranchManager::class)->call('saveBranch')->assertHasErrors('branchCode');
        \Illuminate\Support\Facades\Gate::define('manage-branches-departments', fn () => false);
        Livewire::test(\App\Livewire\Admin\BranchManager::class)->assertForbidden();
        $this->assertDatabaseCount('branches', 0);
    }

    public function test_master_list_manager_view_mode_blocks_manual_and_import_writes(): void
    {
        foreach ([
            '2024_12_03_072914_create_master_list_items_table.php',
            '2024_12_03_073027_create_daily_item_codes_table.php',
            '2026_07_06_085000_create_master_item_logs_table.php',
            '2026_10_07_000001_create_master_business_partners_table.php',
            '2026_01_22_061734_create_master_customer_delivery_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        Schema::table('daily_item_codes', function ($table) {
            $table->date('schedule_date')->nullable();
            $table->softDeletes();
        });
        Schema::table('master_list_items', function ($table) {
            $table->string('item_name')->nullable();
            $table->string('customer_code')->nullable();
        });

        $user = new User(['name' => 'Master List Viewer']);
        $user->sidebar_feature_modes = ['admin.master-list-manager' => 'view'];
        $this->actingAs($user);
        foreach (['createManualItem', 'saveEdit', 'startImport', 'importChunk', 'cancelImport'] as $method) {
            Livewire::test(\App\Livewire\Admin\MasterListManager::class)->call($method)->assertForbidden();
        }
        $this->assertDatabaseCount('master_list_items', 0);
    }

    public function test_activity_log_view_mode_cannot_deactivate_users(): void
    {
        (require database_path('migrations/2026_09_10_000001_create_branches_table.php'))->up();
        require_once database_path('migrations/2026_10_16_025848_create_activity_log_table.php');
        (new \CreateActivityLogTable)->up();
        Schema::table('users', function ($table) {
            $table->softDeletes();
            $table->string('username')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_superuser')->default(false);
            $table->timestamp('last_activity_at')->nullable();
        });
        $user = new User(['name' => 'Audit Viewer']);
        $this->actingAs($user);
        \Illuminate\Support\Facades\Gate::define('manage-users-roles', fn () => true);
        $user->sidebar_feature_modes = ['admin.activity-logs' => 'view'];
        foreach (['deactivateUser', 'bulkDeactivate'] as $method) {
            Livewire::test(\App\Livewire\Admin\UserActivityDashboard::class)->call($method)->assertForbidden();
        }

        $user->sidebar_feature_modes = ['admin.activity-logs' => 'full'];
        \Illuminate\Support\Facades\Gate::define('manage-users-roles', fn () => false);
        Livewire::test(\App\Livewire\Admin\UserActivityDashboard::class)->assertForbidden();
    }

    public function test_access_management_view_mode_blocks_writes_and_keeps_existing_gate(): void
    {
        (require database_path('migrations/2026_09_10_000001_create_branches_table.php'))->up();
        Schema::table('users', function ($table) {
            $table->softDeletes();
            $table->unsignedBigInteger('permission_group_id')->nullable();
        });
        Schema::create('master_zone', function ($table) {
            $table->id();
            $table->string('zone_name');
        });
        Schema::create('permission_groups', function ($table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
        });
        Schema::create('permissions', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('label');
            $table->string('group');
        });
        Schema::create('permission_group_permissions', function ($table) {
            $table->unsignedBigInteger('permission_group_id');
            $table->unsignedBigInteger('permission_id');
        });

        $user = new User(['name' => 'Access Viewer']);
        $user->sidebar_feature_modes = ['admin.access-management' => 'view'];
        $this->actingAs($user);
        \Illuminate\Support\Facades\Gate::define('manage-users-roles', fn () => true);
        $cases = [
            \App\Livewire\Admin\UserRoleManager::class => [
                'createUser' => [],
                'toggleActivation' => [1],
                'toggleAutoLogin' => [1],
                'changeRole' => [1, 1],
                'changeBranch' => [1, 1],
                'changePermissionGroup' => [1, 1],
                'deprecateUser' => [1],
                'restoreUser' => [1],
                'forceChangePassword' => [],
            ],
            \App\Livewire\Admin\RoleManager::class => [
                'createRole' => [],
                'updateRole' => [],
                'deleteRole' => [1],
            ],
            \App\Livewire\Admin\PermissionManager::class => [
                'updatePermission' => [],
            ],
            \App\Livewire\Admin\PermissionGroupManager::class => [
                'createGroup' => [],
                'updateGroup' => [],
                'toggleActive' => [1],
                'deleteGroup' => [1],
                'savePermissions' => [],
            ],
        ];

        foreach ($cases as $component => $methods) {
            foreach ($methods as $method => $arguments) {
                Livewire::test($component)->call($method, ...$arguments)->assertForbidden();
            }
        }
        $this->putJson(route('admin.user-sidebar.update', ['user' => 1]))->assertForbidden();

        $user->sidebar_feature_modes = ['admin.access-management' => 'full'];
        $editor = Livewire::test(\App\Livewire\Admin\RoleManager::class);
        $editor->call('createRole')->assertHasErrors('name');
        \Illuminate\Support\Facades\Gate::define('manage-users-roles', fn () => false);
        $editor->set('name', 'DENIED')->call('createRole')->assertForbidden();
        $this->assertDatabaseCount('roles', 0);
    }

    public function test_master_list_export_includes_all_filtered_rows_regardless_of_page(): void
    {
        config(['excel.temporary_files.local_path' => sys_get_temp_dir()]);

        foreach (range(1, 125) as $index) {
            $code = str_pad((string) $index, 5, '0', STR_PAD_LEFT);
            MasterListMaterial::create([
                'item_code' => $code, 'item_description' => 'Resin Alpha',
                'preferred_supplier' => '=SUPPLIER', 'purchasing_uom' => 'KG',
            ]);
            MwhPallet::create([
                'pallet_id' => 'EXPORT-'.$code, 'item_code' => $code, 'initial_qty' => 2.75,
                'current_qty' => 2.75, 'status' => 'STORED',
            ]);
        }

        $hidden = MasterListMaterial::create(['item_code' => 'HIDDEN-RESIN', 'item_description' => 'Resin Alpha']);
        $hidden->forceFill(['is_hidden' => true])->save();
        MasterListMaterial::create(['item_code' => 'OTHER-STOCK', 'item_description' => 'Other Material']);
        MasterListMaterial::create(['item_code' => 'NO-STOCK', 'item_description' => 'Resin Alpha']);
        foreach (['HIDDEN-RESIN', 'OTHER-STOCK'] as $code) {
            MwhPallet::create([
                'pallet_id' => 'EXPORT-'.$code, 'item_code' => $code, 'initial_qty' => 3,
                'current_qty' => 3, 'status' => 'STORED',
            ]);
        }

        $component = Livewire::test(MasterListMaterialIndex::class)
            ->set('search', 'Resin Alpha')
            ->set('stockFilter', 'in_stock')
            ->set('visibilityFilter', 'visible')
            ->call('setPage', 5)
            ->set('selectedMaterialIds', ['125'])
            ->assertSee('Export Excel (125)')
            ->call('exportExcel')
            ->assertFileDownloaded('Master_List_Material_'.now()->format('Ymd').'.xlsx');

        $path = tempnam(sys_get_temp_dir(), 'material_export_');
        try {
            file_put_contents($path, base64_decode($component->effects['download']['content'], true));
            $workbook = (new \PhpOffice\PhpSpreadsheet\Reader\Xlsx)->load($path);
            $sheet = $workbook->getActiveSheet();

            $this->assertSame(126, $sheet->getHighestDataRow());
            $this->assertSame('00001', $sheet->getCell('A2')->getValue());
            $this->assertSame('00125', $sheet->getCell('A126')->getValue());
            $this->assertSame('=SUPPLIER', $sheet->getCell('D2')->getValue());
            $this->assertSame('s', $sheet->getCell('D2')->getDataType());
            $this->assertEquals(2.75, $sheet->getCell('F2')->getValue());

            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($path));
            $sheetXml = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
            $zip->close();
            $stockCell = $sheetXml->xpath('//*[local-name()="c" and @r="F2"]')[0];
            $this->assertContains((string) $stockCell['t'], ['', 'n']);
            $this->assertSame('Tampil', $sheet->getCell('G126')->getValue());
        } finally {
            unlink($path);
        }
    }

    public function test_master_list_shows_live_stock_and_bulk_hides_selected_materials(): void
    {
        $stocked = MasterListMaterial::create(['item_code' => 'MAT-STOCK', 'item_description' => 'Common Resin']);
        $emptyA = MasterListMaterial::create(['item_code' => 'MAT-EMPTY-A', 'item_description' => 'Common Resin']);
        $emptyB = MasterListMaterial::create(['item_code' => 'MAT-EMPTY-B', 'item_description' => 'Common Resin']);
        $kbn = MwhWarehouse::create(['whse_code' => 'KBN', 'whse_name' => 'KBN']);
        $krw = MwhWarehouse::create(['whse_code' => 'KRW', 'whse_name' => 'Karawang']);

        foreach ([[$kbn->id, 11.25], [$krw->id, 15.75]] as $i => [$warehouseId, $quantity]) {
            MwhPallet::create([
                'whse_id' => $warehouseId, 'pallet_id' => 'MAT-PAL-'.$i, 'item_code' => $stocked->item_code,
                'initial_qty' => $quantity, 'current_qty' => $quantity, 'status' => 'STORED',
            ]);
        }
        MwhPallet::create([
            'pallet_id' => 'ZERO-PAL', 'item_code' => $emptyB->item_code,
            'initial_qty' => 10, 'current_qty' => 0, 'status' => 'EMPTY',
        ]);
        MwhPallet::create([
            'pallet_id' => 'DELETED-PAL', 'item_code' => $emptyA->item_code,
            'initial_qty' => 25, 'current_qty' => 25, 'status' => 'STORED',
        ])->delete();

        $component = Livewire::test(MasterListMaterialIndex::class)
            ->set('search', 'Common Resin')
            ->set('stockFilter', 'in_stock')
            ->assertSee($stocked->item_code)->assertSee('27,00')->assertDontSee($emptyA->item_code)
            ->set('stockFilter', 'out_of_stock')
            ->assertSee($emptyA->item_code)->assertSee($emptyB->item_code)->assertDontSee($stocked->item_code)
            ->call('selectCurrentPage')
            ->assertSet('selectedMaterialIds', [(string) $emptyA->id, (string) $emptyB->id])
            ->call('setSelectedVisibility', true)
            ->set('visibilityFilter', 'hidden')
            ->assertSee($emptyA->item_code)->assertSee($emptyB->item_code);

        $this->assertTrue($emptyA->fresh()->is_hidden);
        $this->assertTrue($emptyB->fresh()->is_hidden);
        $this->assertFalse($stocked->fresh()->is_hidden);

        Livewire::test(MaterialIncomingCreator::class)
            ->set('items.0.item_code', 'Common')
            ->assertSee($stocked->item_code)->assertDontSee($emptyA->item_code)->assertDontSee($emptyB->item_code);
        Livewire::test(MaterialOutgoingCreator::class)
            ->set('selected_item_code', 'Common')
            ->assertSee($stocked->item_code)->assertDontSee($emptyA->item_code)->assertDontSee($emptyB->item_code);

        $component->set('selectedMaterialIds', [(string) $emptyA->id])->call('setSelectedVisibility', false)
            ->assertDontSee($emptyA->item_code)->assertSee($emptyB->item_code);
        $this->assertFalse($emptyA->fresh()->is_hidden);
        $this->assertTrue($emptyB->fresh()->is_hidden);
        $this->assertDatabaseCount('mwh_pallets', 4);
    }

    public function test_incoming_splits_qty_over_1000kg_into_multiple_pallets()
    {
        $wh = MwhWarehouse::firstOrCreate(['whse_code' => 'MTR-01'], ['whse_name' => 'Gudang Material']);
        $rack = MwhRack::firstOrCreate(['whse_id' => $wh->id, 'rack_code' => 'RAK-A1']);
        $pos = MwhPosition::firstOrCreate([
            'rack_id' => $rack->id,
            'level_no' => 1,
            'slot_no' => 1,
            'position_code' => 'RAK-A1-L01-S01',
        ], ['max_capacity' => 2000]);

        $mat = MasterListMaterial::firstOrCreate([
            'item_code' => '180-CN890-FL',
        ], [
            'item_description' => 'SPK CORD 22AWG 3M TR TUBE W-B',
            'purchasing_uom' => 'PCS',
        ]);

        $role = \App\Models\Role::firstOrCreate(['name' => 'ADMIN']);
        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin_' . uniqid() . '@example.com',
            'role_id' => $role->id,
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($user);

        Livewire::test(MaterialIncomingCreator::class)
            ->set('supplier_name', 'PT Material Supplier')
            ->set('po_number', 'PO-998811')
            ->set('arrival_date', '2026-07-22')
            ->set('items.0.item_code', '180-CN890-FL')
            ->set('items.0.qty', '2500') // 2500 KG -> should split into 1000, 1000, 500
            ->set('items.0.position_id', $pos->id)
            ->call('saveIncoming')
            ->assertHasNoErrors();

        // 3 pallets should be created
        $this->assertEquals(3, MwhPallet::where('item_code', '180-CN890-FL')->count());

        $pallets = MwhPallet::where('item_code', '180-CN890-FL')->orderBy('initial_qty', 'desc')->get();
        $this->assertEquals(1000.00, $pallets[0]->initial_qty);
        $this->assertEquals(1000.00, $pallets[1]->initial_qty);
        $this->assertEquals(500.00, $pallets[2]->initial_qty);
    }

    public function test_return_form_lists_outgoing_references_and_prefills_the_selected_lot(): void
    {
        $kbn = MwhWarehouse::create(['whse_code' => 'KBN', 'whse_name' => 'KBN']);
        $krw = MwhWarehouse::create(['whse_code' => 'KRW', 'whse_name' => 'Karawang']);
        MasterListMaterial::create(['item_code' => 'RESIN-A', 'item_description' => 'Resin A', 'purchasing_uom' => 'KG']);
        $rack = MwhRack::create(['whse_id' => $kbn->id, 'rack_code' => 'RET-RACK']);
        $origin = MwhPosition::create(['rack_id' => $rack->id, 'level_no' => 1, 'slot_no' => 1, 'position_code' => 'RET-A1', 'status' => 'FULL', 'max_capacity' => 50]);
        $alternate = MwhPosition::create(['rack_id' => $rack->id, 'level_no' => 1, 'slot_no' => 2, 'position_code' => 'RET-A2', 'status' => 'EMPTY', 'max_capacity' => 200]);
        foreach ([
            [$kbn, 'OUT-OLDER', 'LOT-001', 'Line A', '2026-12-17'],
            [$kbn, 'OUT-LATEST', 'LOT-002', 'Line B', '2026-12-18'],
            [$krw, 'OUT-OTHER-WH', 'LOT-003', 'Line C', '2026-12-19'],
        ] as [$warehouse, $code, $lot, $line, $date]) {
            $originId = $code === 'OUT-LATEST' ? $origin->id : null;
            $pallet = MwhPallet::create([
                'whse_id' => $warehouse->id, 'pallet_id' => 'P-'.$code, 'item_code' => 'RESIN-A',
                'lot_no' => $lot, 'position_id' => $originId, 'initial_qty' => 100, 'current_qty' => 50, 'status' => 'PARTIAL',
            ]);
            \App\Models\MwhOutgoing::create([
                'whse_id' => $warehouse->id, 'outgoing_code' => $code, 'pallet_id' => $pallet->pallet_id, 'position_id' => $originId,
                'item_code' => 'RESIN-A', 'qty_taken' => 50, 'issued_to' => $line, 'outgoing_date' => $date,
            ]);
        }

        Livewire::test(MaterialIncomingCreator::class)
            ->set('incoming_type', 'RETURN_PRODUCTION')
            ->set('whse_id', $kbn->id)
            ->call('selectMaterial', 0, 'RESIN-A', 'Resin A')
            ->assertSeeInOrder(['OUT-LATEST', 'OUT-OLDER'])
            ->assertDontSee('OUT-OTHER-WH')
            ->assertSet('original_outgoing_code', 'OUT-LATEST')
            ->assertSet('items.0.lot_no', 'LOT-002')
            ->assertSet('items.0.position_id', (string) $origin->id)
            ->assertSee('Sisa kapasitas rak RET-A1')
            ->assertSee('0,00 KG')
            ->set('items.0.position_id', (string) $alternate->id)
            ->assertSee('Sisa kapasitas rak RET-A2')
            ->assertSee('200,00 KG')
            ->set('original_outgoing_code', 'OUT-OLDER')
            ->assertSet('items.0.lot_no', 'LOT-001')
            ->assertSet('items.0.position_id', 'TEMPORARY')
            ->assertSet('returned_from', 'Line A');

        Livewire::withQueryParams([
            'type' => 'RETURN_PRODUCTION', 'outgoing_code' => 'OUT-OTHER-WH',
            'item_code' => 'RESIN-A', 'whse_id' => $krw->id,
        ])->test(MaterialIncomingCreator::class)
            ->assertSet('original_outgoing_code', 'OUT-OTHER-WH')
            ->assertSet('items.0.lot_no', 'LOT-003')
            ->assertSet('returned_from', 'Line C')
            ->assertDontSee('OUT-LATEST');

        $this->assertDatabaseCount('mwh_incoming_headers', 0);
    }

    public function test_returns_reuse_pallet_when_possible_and_limit_total_to_the_outgoing(): void
    {
        $warehouse = MwhWarehouse::create(['whse_code' => 'KBN', 'whse_name' => 'Gudang KBN']);
        $pallet = MwhPallet::create([
            'whse_id' => $warehouse->id, 'pallet_id' => 'MPLT-RET-1', 'item_code' => 'RESIN-A',
            'lot_no' => '000LOT', 'initial_qty' => 950, 'current_qty' => 950, 'status' => 'STORED',
        ]);
        $outgoing = \App\Models\MwhOutgoing::create([
            'whse_id' => $warehouse->id, 'outgoing_code' => 'OUT-RET-1', 'pallet_id' => $pallet->pallet_id,
            'item_code' => 'RESIN-A', 'qty_taken' => 100, 'outgoing_date' => '2026-12-18', 'issued_to' => 'Line 1',
        ]);
        $data = [
            'whse_id' => $warehouse->id, 'arrival_date' => '2026-12-18', 'original_outgoing_code' => $outgoing->outgoing_code,
            'items' => [['item_code' => 'RESIN-A', 'lot_no' => '000LOT', 'qty' => 30, 'position_id' => 'TEMPORARY']],
        ];
        $service = app(\App\Services\MaterialProductionReturnService::class);

        [$first, $firstPallets] = $service->receive($data);
        $this->assertTrue($firstPallets[0]['reused']);
        $this->assertEquals(980, $pallet->fresh()->current_qty);
        $this->assertEquals(950, $pallet->fresh()->initial_qty);
        $this->assertDatabaseHas('mwh_pallet_returns', ['outgoing_id' => $outgoing->id, 'pallet_id' => $pallet->id, 'quantity' => 30]);

        $data['items'][0]['qty'] = 60;
        [$second, $secondPallets] = $service->receive($data);
        $this->assertFalse($secondPallets[0]['reused']);
        $this->assertNotSame($first->document_no, $second->document_no);
        $this->assertEquals(60, $second->pallets()->firstOrFail()->current_qty);
        $this->assertEquals(980, $pallet->fresh()->current_qty);
        $this->assertEquals(100, $outgoing->fresh()->qty_taken);

        $data['items'][0]['qty'] = 11;
        try {
            $service->receive($data);
            $this->fail('Retur melampaui outgoing.');
        } catch (\Illuminate\Validation\ValidationException $error) {
            $this->assertArrayHasKey('items.0.qty', $error->errors());
        }

        $this->assertDatabaseCount('mwh_incoming_headers', 2);
        $this->assertDatabaseCount('mwh_pallets', 2);

        Livewire::test(MaterialStockCard::class)
            ->set('whse_id', (string) $warehouse->id)
            ->set('selectedItemCode', 'RESIN-A')
            ->assertSee($first->document_no)
            ->assertSee($second->document_no)
            ->assertSee($outgoing->outgoing_code);

    }

    public function test_partial_outgoing_picking_reduces_pallet_qty_and_updates_status()
    {
        $mwhService = app(MaterialWarehouseService::class);

        $wh = MwhWarehouse::firstOrCreate(['whse_code' => 'MTR-01'], ['whse_name' => 'Gudang Material']);
        $rack = MwhRack::firstOrCreate(['whse_id' => $wh->id, 'rack_code' => 'RAK-A1']);
        $pos = MwhPosition::firstOrCreate([
            'rack_id' => $rack->id,
            'level_no' => 1,
            'slot_no' => 2,
            'position_code' => 'RAK-A1-L01-S02',
        ], ['max_capacity' => 1000]);

        $pallet = MwhPallet::create([
            'pallet_id' => 'MPLT-TEST-001',
            'item_code' => '180-CN890-FL',
            'initial_qty' => 800.00,
            'current_qty' => 800.00,
            'uom' => 'KG',
            'position_id' => $pos->id,
            'status' => 'STORED',
        ]);

        $mwhService->updatePositionStatus($pos->id);

        // Pick 300 KG (Partial picking)
        $mwhService->processOutgoingPicking('MPLT-TEST-001', 300.00, '2026-07-22', 'Mesin 01', 'Pemakaian Moulding');

        $pallet->refresh();
        $this->assertEquals(500.00, $pallet->current_qty);
        $this->assertEquals('PARTIAL', $pallet->status);

        $this->assertDatabaseHas('mwh_outgoings', [
            'pallet_id' => 'MPLT-TEST-001',
            'qty_taken' => 300.00,
            'issued_to' => 'Mesin 01',
        ]);
    }

    public function test_can_render_material_warehouse_components()
    {
        $role = \App\Models\Role::firstOrCreate(['name' => 'ADMIN']);
        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin_' . uniqid() . '@example.com',
            'role_id' => $role->id,
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($user);

        Livewire::test(MaterialIncomingCreator::class)->assertStatus(200);
        Livewire::test(MaterialPalletIndex::class)->assertStatus(200);
        Livewire::test(MaterialOutgoingCreator::class)->assertStatus(200);
        Livewire::test(MaterialQrLookup::class)->assertStatus(200);
        Livewire::test(\App\Livewire\MaterialWarehouse\RackMapping::class)->assertStatus(200);
    }

    public function test_rack_mapping_search_highlights_matching_slot_and_shows_detail()
    {
        $wh = MwhWarehouse::firstOrCreate(['whse_code' => 'MTR-01'], ['whse_name' => 'Gudang Material']);
        $rack = MwhRack::firstOrCreate(['whse_id' => $wh->id, 'rack_code' => 'RAK-B1']);
        $pos = MwhPosition::firstOrCreate([
            'rack_id' => $rack->id,
            'level_no' => 1,
            'slot_no' => 1,
            'position_code' => 'RAK-B1-L01-S01',
        ], ['max_capacity' => 1000]);

        $pallet = MwhPallet::create([
            'pallet_id' => 'MPLT-SEARCH-999',
            'item_code' => 'SEARCH-ITEM-01',
            'initial_qty' => 750.00,
            'current_qty' => 750.00,
            'position_id' => $pos->id,
            'status' => 'STORED',
        ]);

        $role = \App\Models\Role::firstOrCreate(['name' => 'ADMIN']);
        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin_' . uniqid() . '@example.com',
            'role_id' => $role->id,
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($user);

        Livewire::test(\App\Livewire\MaterialWarehouse\RackMapping::class)
            ->set('searchTerm', 'SEARCH-ITEM-01')
            ->assertViewHas('matchingPositionIds', function ($ids) use ($pos) {
                return in_array($pos->id, $ids);
            })
            ->call('selectPosition', $pos->id)
            ->assertSet('selectedPositionId', $pos->id)
            ->assertSee('MPLT-SEARCH-999')
            ->assertSee('SEARCH-ITEM-01');
    }

    public function test_rack_mapping_can_store_material_directly_into_selected_slot()
    {
        $wh = MwhWarehouse::firstOrCreate(['whse_code' => 'MTR-01'], ['whse_name' => 'Gudang Material']);
        $rack = MwhRack::firstOrCreate(['whse_id' => $wh->id, 'rack_code' => 'RAK-C1']);
        $pos = MwhPosition::firstOrCreate([
            'rack_id' => $rack->id,
            'level_no' => 1,
            'slot_no' => 1,
            'position_code' => 'RAK-C1-L01-S01',
        ], ['max_capacity' => 1000]);

        MasterListMaterial::firstOrCreate([
            'item_code' => 'MAT-DIRECT-01',
        ], [
            'item_description' => 'Direct Test Material',
            'purchasing_uom' => 'KG',
        ]);

        $role = \App\Models\Role::firstOrCreate(['name' => 'ADMIN']);
        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin_' . uniqid() . '@example.com',
            'role_id' => $role->id,
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($user);

        Livewire::test(\App\Livewire\MaterialWarehouse\RackMapping::class)
            ->call('selectPosition', $pos->id)
            ->set('new_item_code', 'MAT-DIRECT-01')
            ->set('new_qty', '650')
            ->set('new_created_at', '2026-06-15')
            ->set('new_lot_no', 'LOT-DIRECT-99')
            ->call('storeMaterialToSlot')
            ->assertHasNoErrors();

        $pallet = MwhPallet::where('position_id', $pos->id)->where('item_code', 'MAT-DIRECT-01')->first();
        $this->assertNotNull($pallet);
        $this->assertEquals(650.00, $pallet->current_qty);
        $this->assertEquals('LOT-DIRECT-99', $pallet->lot_no);
        $this->assertEquals('2026-06-15', $pallet->created_at->format('Y-m-d'));

        $pos->refresh();
        $this->assertEquals('PARTIAL', $pos->status);

        // Create outgoing transaction for this test pallet
        app(MaterialWarehouseService::class)->processOutgoingPicking($pallet->pallet_id, 100.00, '2026-06-16', 'Mesin 02', 'Test Outgoing');

        $this->assertDatabaseHas('mwh_outgoings', ['pallet_id' => $pallet->pallet_id, 'deleted_at' => null]);

        // Delete pallet from slot
        Livewire::test(\App\Livewire\MaterialWarehouse\RackMapping::class)
            ->call('selectPosition', $pos->id)
            ->call('deletePalletFromSlot', $pallet->id)
            ->assertHasNoErrors();

        $this->assertSoftDeleted('mwh_pallets', ['id' => $pallet->id]);
        $this->assertSoftDeleted('mwh_outgoings', ['pallet_id' => $pallet->pallet_id]);
    }

    public function test_public_pallet_lookup_accessible_without_authentication()
    {
        $pallet = MwhPallet::create([
            'pallet_id' => 'MPLT-PUBLIC-777',
            'item_code' => 'PUBLIC-ITEM-01',
            'initial_qty' => 500.00,
            'current_qty' => 500.00,
            'status' => 'STORED',
        ]);

        // Unsigned request should be rejected with 403 Forbidden
        $this->get('/public/material-pallet/MPLT-PUBLIC-777')->assertStatus(403);

        // Signed URL request should succeed without login
        $signedUrl = \Illuminate\Support\Facades\URL::signedRoute('mwh.public-pallet-lookup', ['palletId' => 'MPLT-PUBLIC-777']);
        $response = $this->get($signedUrl);

        $response->assertStatus(200);
        $response->assertSee('MPLT-PUBLIC-777');
        $response->assertSee('PUBLIC-ITEM-01');
        $response->assertSee('500.00');
    }

    public function test_generating_code_after_soft_delete_prevents_duplicate_entry()
    {
        $mwhService = app(MaterialWarehouseService::class);

        $p1Code = $mwhService->generatePalletId();
        $p1 = MwhPallet::create([
            'pallet_id' => $p1Code,
            'item_code' => 'TEST-ITEM-DUP',
            'initial_qty' => 100,
            'current_qty' => 100,
            'status' => 'STORED',
        ]);

        // Soft delete p1
        $p1->delete();
        $this->assertSoftDeleted('mwh_pallets', ['id' => $p1->id]);

        // Generate next pallet ID
        $p2Code = $mwhService->generatePalletId();
        $this->assertNotEquals($p1Code, $p2Code);

        // Creating p2 must succeed without Duplicate Entry exception
        $p2 = MwhPallet::create([
            'pallet_id' => $p2Code,
            'item_code' => 'TEST-ITEM-DUP',
            'initial_qty' => 200,
            'current_qty' => 200,
            'status' => 'STORED',
        ]);

        $this->assertDatabaseHas('mwh_pallets', ['pallet_id' => $p2Code, 'deleted_at' => null]);
    }

    public function test_public_material_warehouse_mapping_accessible_without_authentication()
    {
        $response = $this->get('/public/material-warehouse/mapping');
        $response->assertStatus(200);
        $response->assertSee('Public View-Only');
        $response->assertSee('MATERIAL WAREHOUSE RACK MAPPING');
    }

    public function test_qc_hold_prevents_outgoing_picking_and_can_be_toggled()
    {
        $mwhService = app(MaterialWarehouseService::class);

        $pallet = MwhPallet::create([
            'pallet_id' => 'MPLT-QCHOLD-001',
            'item_code' => 'MAT-QCHOLD-99',
            'initial_qty' => 500.00,
            'current_qty' => 500.00,
            'status' => 'STORED',
            'is_qc_hold' => true,
            'qc_hold_reason' => 'Warna tidak sesuai spesifikasi QC',
        ]);

        // Attempting outgoing picking on QC HOLD pallet must throw InvalidArgumentException
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Pallet MPLT-QCHOLD-001 sedang di-HOLD oleh QC');

        $mwhService->processOutgoingPicking('MPLT-QCHOLD-001', 100.00, '2026-07-28');
    }

    public function test_material_stock_card_renders_and_calculates_movements_correctly()
    {
        $mat = MasterListMaterial::firstOrCreate([
            'item_code' => 'MAT-STOCKCARD-01',
        ], [
            'item_description' => 'RESIN ABS NATURAL HI-IMPACT',
            'purchasing_uom' => 'KG',
        ]);

        $pallet = MwhPallet::create([
            'pallet_id' => 'MPLT-SC-001',
            'item_code' => 'MAT-STOCKCARD-01',
            'initial_qty' => 1000.00,
            'current_qty' => 750.00,
            'uom' => 'KG',
            'status' => 'PARTIAL',
        ]);

        \App\Models\MwhOutgoing::create([
            'outgoing_code' => 'OUT-SC-001',
            'pallet_id' => 'MPLT-SC-001',
            'item_code' => 'MAT-STOCKCARD-01',
            'qty_taken' => 250.00,
            'uom' => 'KG',
            'outgoing_date' => now()->toDateString(),
            'issued_to' => 'PRODUKSI MOLDING 01',
        ]);

        $role = \App\Models\Role::firstOrCreate(['name' => 'ADMIN']);
        $user = User::create([
            'name' => 'StockCard User',
            'email' => 'stockcard_' . uniqid() . '@example.com',
            'role_id' => $role->id,
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($user);

        Livewire::test(\App\Livewire\MaterialWarehouse\MaterialStockCard::class)
            ->set('selectedItemCode', 'MAT-STOCKCARD-01')
            ->assertSee('MAT-STOCKCARD-01')
            ->assertSee('RESIN ABS NATURAL HI-IMPACT')
            ->assertSee('MPLT-SC-001')
            ->assertSee('OUT-SC-001');
    }

    public function test_material_stock_card_calculates_running_pallet_balance_accurately_across_outgoings()
    {
        $mat = MasterListMaterial::firstOrCreate([
            'item_code' => '400-TYLCT440Y',
        ], [
            'item_description' => 'ABS TOYOLAC 440Y MHI B1 BLACK',
            'purchasing_uom' => 'KG',
        ]);

        $pallet = MwhPallet::create([
            'pallet_id' => 'MPLT-20260901-TEST',
            'item_code' => '400-TYLCT440Y',
            'initial_qty' => 500.00,
            'current_qty' => 0.00, // Pallet is currently 0 in database!
            'uom' => 'KG',
            'status' => 'EMPTY',
            'created_at' => '2026-09-01 10:00:00',
        ]);

        // Create 2 outgoings: -200 KG and -300 KG
        \App\Models\MwhOutgoing::create([
            'outgoing_code' => 'OUT-TEST-001',
            'pallet_id' => 'MPLT-20260901-TEST',
            'item_code' => '400-TYLCT440Y',
            'qty_taken' => 200.00,
            'uom' => 'KG',
            'outgoing_date' => '2026-10-10',
            'created_at' => '2026-10-10 13:00:00',
            'issued_to' => 'Produksi',
        ]);

        \App\Models\MwhOutgoing::create([
            'outgoing_code' => 'OUT-TEST-002',
            'pallet_id' => 'MPLT-20260901-TEST',
            'item_code' => '400-TYLCT440Y',
            'qty_taken' => 300.00,
            'uom' => 'KG',
            'outgoing_date' => '2026-10-20',
            'created_at' => '2026-10-20 12:00:00',
            'issued_to' => 'Produksi',
        ]);

        $role = \App\Models\Role::firstOrCreate(['name' => 'ADMIN']);
        $user = User::create([
            'name' => 'StockCard Tester',
            'email' => 'stockcard_test_' . uniqid() . '@example.com',
            'role_id' => $role->id,
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($user);

        // Test in ASC order:
        // 1. Incoming: 500.00 KG sisa
        // 2. Outgoing 1: 300.00 KG sisa (500 - 200)
        // 3. Outgoing 2: 0.00 KG sisa (300 - 300)
        $componentAsc = Livewire::test(\App\Livewire\MaterialWarehouse\MaterialStockCard::class)
            ->set('search', 'MPLT-20260901-TEST')
            ->set('fromDate', '2026-09-01')
            ->set('toDate', '2026-10-31')
            ->set('sortDirection', 'ASC');

        $movementsAsc = $componentAsc->viewData('movements');
        $this->assertCount(3, $movementsAsc);
        $this->assertEquals(500.00, $movementsAsc[0]['pallet_qty']);
        $this->assertEquals(300.00, $movementsAsc[1]['pallet_qty']);
        $this->assertEquals(0.00, $movementsAsc[2]['pallet_qty']);

        // Test in DESC order (default view in user's UI):
        // 1. Outgoing 2: 0.00 KG sisa
        // 2. Outgoing 1: 300.00 KG sisa
        // 3. Incoming: 500.00 KG sisa
        $componentDesc = Livewire::test(\App\Livewire\MaterialWarehouse\MaterialStockCard::class)
            ->set('search', 'MPLT-20260901-TEST')
            ->set('fromDate', '2026-09-01')
            ->set('toDate', '2026-10-31')
            ->set('sortDirection', 'DESC');

        $movementsDesc = $componentDesc->viewData('movements');
        $this->assertCount(3, $movementsDesc);
        $this->assertEquals(0.00, $movementsDesc[0]['pallet_qty']);
        $this->assertEquals(300.00, $movementsDesc[1]['pallet_qty']);
        $this->assertEquals(500.00, $movementsDesc[2]['pallet_qty']);
    }

    public function test_branch_separation_between_kbn_and_karawang()
    {
        $kbn = MwhWarehouse::firstOrCreate(['whse_code' => 'KBN'], ['whse_name' => 'Gudang Material KBN']);
        $krw = MwhWarehouse::firstOrCreate(['whse_code' => 'KRW'], ['whse_name' => 'Gudang Material Karawang']);

        $rackKbn = MwhRack::create(['whse_id' => $kbn->id, 'rack_code' => 'RAK-KBN-01']);
        $posKbn = MwhPosition::create([
            'rack_id' => $rackKbn->id,
            'level_no' => 1,
            'slot_no' => 1,
            'position_code' => 'RAK-KBN-01-L01-S01',
            'max_capacity' => 1000,
        ]);

        $rackKrw = MwhRack::create(['whse_id' => $krw->id, 'rack_code' => 'RAK-KRW-01']);
        $posKrw = MwhPosition::create([
            'rack_id' => $rackKrw->id,
            'level_no' => 1,
            'slot_no' => 1,
            'position_code' => 'RAK-KRW-01-L01-S01',
            'max_capacity' => 1000,
        ]);

        $mat = MasterListMaterial::firstOrCreate([
            'item_code' => 'MAT-BRANCH-TEST',
        ], [
            'item_description' => 'TEST RESIN FOR BRANCH SEPARATION',
            'purchasing_uom' => 'KG',
        ]);

        $role = \App\Models\Role::firstOrCreate(['name' => 'ADMIN']);
        $user = User::create([
            'name' => 'Branch User',
            'email' => 'branch_' . uniqid() . '@example.com',
            'role_id' => $role->id,
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($user);

        // 1. Store incoming in Karawang
        Livewire::test(MaterialIncomingCreator::class)
            ->set('whse_id', $krw->id)
            ->set('arrival_date', '2026-09-01')
            ->set('items.0.item_code', 'MAT-BRANCH-TEST')
            ->set('items.0.qty', '500')
            ->set('items.0.position_id', $posKrw->id)
            ->call('saveIncoming')
            ->assertHasNoErrors();

        $krwPallet = MwhPallet::where('item_code', 'MAT-BRANCH-TEST')->where('whse_id', $krw->id)->first();
        $this->assertNotNull($krwPallet);
        $this->assertEquals(500.00, $krwPallet->current_qty);

        // 2. FIFO recommendation in Karawang must return this pallet, while KBN must NOT return it
        $mwhService = app(MaterialWarehouseService::class);
        $krwFifo = $mwhService->getFifoRecommendations('MAT-BRANCH-TEST', $krw->id);
        $kbnFifo = $mwhService->getFifoRecommendations('MAT-BRANCH-TEST', $kbn->id);

        $this->assertCount(1, $krwFifo);
        $this->assertCount(0, $kbnFifo);

        // 3. Rack mapping with Karawang filter sees Karawang rack, KBN sees KBN rack
        Livewire::test(\App\Livewire\MaterialWarehouse\RackMapping::class)
            ->set('selectedWhseId', $krw->id)
            ->assertSee('RAK-KRW-01')
            ->assertDontSee('RAK-KBN-01');

        Livewire::test(\App\Livewire\MaterialWarehouse\RackMapping::class)
            ->set('selectedWhseId', $kbn->id)
            ->assertSee('RAK-KBN-01')
            ->assertDontSee('RAK-KRW-01');
    }

    public function test_direct_input_and_consumed_pallets_maintain_slot_visibility_in_stock_card()
    {
        $mwhService = app(MaterialWarehouseService::class);

        $wh = MwhWarehouse::firstOrCreate(['whse_code' => 'MTR-01'], ['whse_name' => 'Gudang Material']);
        $rack = MwhRack::firstOrCreate(['whse_id' => $wh->id, 'rack_code' => 'RAK-DIR']);
        $pos = MwhPosition::firstOrCreate([
            'rack_id' => $rack->id,
            'level_no' => 1,
            'slot_no' => 1,
            'position_code' => 'RAK-DIR-L01-S01',
        ], ['max_capacity' => 1000]);

        MasterListMaterial::firstOrCreate([
            'item_code' => '400-TBP7JA127BLU',
        ], [
            'item_description' => 'ABS CLEAR BLUE 244 TBP7JA127',
            'purchasing_uom' => 'KG',
        ]);

        $role = \App\Models\Role::firstOrCreate(['name' => 'ADMIN']);
        $user = User::create([
            'name' => 'Store User',
            'email' => 'store_' . uniqid() . '@example.com',
            'role_id' => $role->id,
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($user);

        // 1. Direct input via Rack Mapping into slot RAK-DIR-L01-S01
        Livewire::test(\App\Livewire\MaterialWarehouse\RackMapping::class)
            ->call('selectPosition', $pos->id)
            ->set('new_item_code', '400-TBP7JA127BLU')
            ->set('new_qty', '1000')
            ->set('new_lot_no', 'LOT-TOYOINK-01')
            ->set('new_supplier_name', 'PT. TOYOINK')
            ->set('new_created_at', '2026-08-19')
            ->call('storeMaterialToSlot')
            ->assertHasNoErrors();

        $pallet = MwhPallet::where('item_code', '400-TBP7JA127BLU')->first();
        $this->assertNotNull($pallet);
        $this->assertEquals($pos->id, $pallet->position_id);
        $this->assertEquals($pos->id, $pallet->initial_position_id);

        // 2. Perform Outgoing picking taking ALL 1000 KG (Pallet becomes EMPTY)
        $mwhService->processOutgoingPicking($pallet->pallet_id, 1000.00, '2026-08-19', 'Produksi Line 1', 'Direct usage');

        $pallet->refresh();
        $this->assertEquals(0, $pallet->current_qty);
        $this->assertNull($pallet->position_id); // position_id is null to free physical slot
        $this->assertEquals($pos->id, $pallet->initial_position_id); // initial_position_id remains intact!

        // 3. Test Material Stock Card shows RAK-DIR-L01-S01 for both INCOMING and OUTGOING without showing UNASSIGNED
        Livewire::test(MaterialStockCard::class)
            ->set('selectedItemCode', '400-TBP7JA127BLU')
            ->set('fromDate', '2026-08-01')
            ->set('toDate', '2026-08-31')
            ->assertSee('RAK-DIR-L01-S01')
            ->assertDontSee('UNASSIGNED');

        // 4. Test legacy pallet without initial_position_id fallback to outgoings history
        $legacyPallet = MwhPallet::create([
            'whse_id' => $wh->id,
            'pallet_id' => 'MPLT-LEGACY-001',
            'item_code' => '400-TBP7JA127BLU',
            'initial_qty' => 500,
            'current_qty' => 0,
            'position_id' => null,
            'initial_position_id' => null,
            'status' => 'EMPTY',
            'created_at' => '2026-08-20 08:00:00',
        ]);

        \App\Models\MwhOutgoing::create([
            'whse_id' => $wh->id,
            'outgoing_code' => 'OUT-LEGACY-001',
            'pallet_id' => 'MPLT-LEGACY-001',
            'position_id' => $pos->id,
            'item_code' => '400-TBP7JA127BLU',
            'qty_taken' => 500,
            'outgoing_date' => '2026-08-20',
        ]);

        Livewire::test(MaterialStockCard::class)
            ->set('selectedItemCode', '400-TBP7JA127BLU')
            ->set('fromDate', '2026-08-01')
            ->set('toDate', '2026-08-31')
            ->assertSee('MPLT-LEGACY-001')
            ->assertSee('RAK-DIR-L01-S01')
            ->assertDontSee('UNASSIGNED');
    }

    public function test_incoming_material_can_be_placed_in_temporary_without_slot_limits(): void
    {
        $kbnWh = MwhWarehouse::firstOrCreate(['whse_code' => 'KBN'], ['whse_name' => 'Gudang Material KBN']);
        $krwWh = MwhWarehouse::firstOrCreate(['whse_code' => 'KRW'], ['whse_name' => 'Gudang Material Karawang']);

        MasterListMaterial::firstOrCreate(
            ['item_code' => 'RAW-TMP-PP'],
            ['item_description' => 'Polypropylene Temporary Resin Test', 'purchasing_uom' => 'KG']
        );

        // 1. Incoming ke Temporary di KBN (2500 KG -> dipecah 3 pallet: 1000, 1000, 500 KG)
        Livewire::test(MaterialIncomingCreator::class)
            ->set('whse_id', $kbnWh->id)
            ->set('incoming_type', 'SUPPLIER')
            ->set('supplier_name', 'PT. Supplier KBN')
            ->set('arrival_date', '2026-10-15')
            ->set('items', [
                [
                    'item_code' => 'RAW-TMP-PP',
                    'item_description' => 'Polypropylene Temporary Resin Test',
                    'lot_no' => 'LOT-KBN-01',
                    'qty' => '2500',
                    'position_id' => 'TEMPORARY',
                    'searchResults' => [],
                ],
            ])
            ->call('saveIncoming')
            ->assertHasNoErrors()
            ->assertSet('showSuccessModal', true);

        $kbnPallets = MwhPallet::where('whse_id', $kbnWh->id)->where('item_code', 'RAW-TMP-PP')->get();
        $this->assertCount(3, $kbnPallets);
        $this->assertEquals(2500.0, $kbnPallets->sum('current_qty'));
        foreach ($kbnPallets as $p) {
            $this->assertNull($p->position_id);
            $this->assertNull($p->initial_position_id);
            $this->assertEquals('STORED', $p->status);
            $this->assertTrue($p->isTemporary());
        }

        // 2. Incoming ke Temporary di Karawang (1500 KG -> dipecah 2 pallet: 1000, 500 KG)
        Livewire::test(MaterialIncomingCreator::class)
            ->set('whse_id', $krwWh->id)
            ->set('incoming_type', 'SUPPLIER')
            ->set('supplier_name', 'PT. Supplier Karawang')
            ->set('arrival_date', '2026-10-15')
            ->set('items', [
                [
                    'item_code' => 'RAW-TMP-PP',
                    'item_description' => 'Polypropylene Temporary Resin Test',
                    'lot_no' => 'LOT-KRW-01',
                    'qty' => '1500',
                    'position_id' => 'TEMPORARY',
                    'searchResults' => [],
                ],
            ])
            ->call('saveIncoming')
            ->assertHasNoErrors()
            ->assertSet('showSuccessModal', true);

        $krwPallets = MwhPallet::where('whse_id', $krwWh->id)->where('item_code', 'RAW-TMP-PP')->get();
        $this->assertCount(2, $krwPallets);
        $this->assertEquals(1500.0, $krwPallets->sum('current_qty'));
        foreach ($krwPallets as $p) {
            $this->assertNull($p->position_id);
            $this->assertNull($p->initial_position_id);
            $this->assertEquals('STORED', $p->status);
            $this->assertTrue($p->isTemporary());
        }
    }

    public function test_temporary_pallet_can_be_filtered_and_relocated_to_slot(): void
    {
        $kbnWh = MwhWarehouse::firstOrCreate(['whse_code' => 'KBN'], ['whse_name' => 'Gudang Material KBN']);

        $rack = MwhRack::create(['whse_id' => $kbnWh->id, 'rack_code' => 'RAK-TMP-A']);
        $slot = MwhPosition::create([
            'rack_id' => $rack->id,
            'level_no' => 1,
            'slot_no' => 1,
            'position_code' => 'RAK-TMP-A-L01-S01',
            'status' => 'EMPTY',
            'max_capacity' => 1000,
        ]);

        $pallet = MwhPallet::create([
            'whse_id' => $kbnWh->id,
            'pallet_id' => 'MPLT-TMP-RELOC-1',
            'item_code' => 'RAW-TMP-PP',
            'initial_qty' => 800,
            'current_qty' => 800,
            'position_id' => null,
            'initial_position_id' => null,
            'status' => 'STORED',
        ]);

        $this->assertTrue($pallet->isTemporary());

        // Test Filter TEMPORARY in MaterialPalletIndex
        Livewire::test(MaterialPalletIndex::class)
            ->set('statusFilter', 'TEMPORARY')
            ->assertSee('MPLT-TMP-RELOC-1')
            ->assertSee('TEMPORARY')
            ->assertSee('Masuk Slot')
            ->call('openRelocateModal', $pallet->id)
            ->assertSet('isFromTemporary', true)
            ->set('newPositionId', $slot->id)
            ->call('saveRelocation')
            ->assertHasNoErrors();

        $pallet->refresh();
        $slot->refresh();

        $this->assertEquals($slot->id, $pallet->position_id);
        $this->assertEquals($slot->id, $pallet->initial_position_id);
        $this->assertFalse($pallet->isTemporary());
        $this->assertEquals('PARTIAL', $slot->status);
        $this->assertEquals('RAW-TMP-PP', $slot->last_item_code);
    }

    public function test_rack_mapping_can_view_temporary_pallets_and_assign_to_slot(): void
    {
        $krwWh = MwhWarehouse::firstOrCreate(['whse_code' => 'KRW'], ['whse_name' => 'Gudang Material Karawang']);

        $rack = MwhRack::create(['whse_id' => $krwWh->id, 'rack_code' => 'RAK-MAP-KRW']);
        $slot = MwhPosition::create([
            'rack_id' => $rack->id,
            'level_no' => 1,
            'slot_no' => 1,
            'position_code' => 'RAK-MAP-KRW-L01-S01',
            'status' => 'EMPTY',
            'max_capacity' => 1000,
        ]);

        $tempPallet = MwhPallet::create([
            'whse_id' => $krwWh->id,
            'pallet_id' => 'MPLT-MAP-TEMP-99',
            'item_code' => 'RAW-TMP-PP',
            'initial_qty' => 600,
            'current_qty' => 600,
            'position_id' => null,
            'initial_position_id' => null,
            'status' => 'STORED',
        ]);

        Livewire::test(\App\Livewire\MaterialWarehouse\RackMapping::class)
            ->set('selectedWhseId', $krwWh->id)
            ->assertSee('MATERIAL DI AREA TEMPORARY (BELUM ADA SLOT)')
            ->call('selectPosition', $slot->id)
            ->assertSee('Masukkan dari Area Temporary')
            ->assertSee('MPLT-MAP-TEMP-99')
            ->call('assignTemporaryPalletToSlot', $tempPallet->id)
            ->assertHasNoErrors();

        $tempPallet->refresh();
        $slot->refresh();

        $this->assertEquals($slot->id, $tempPallet->position_id);
        $this->assertEquals('PARTIAL', $slot->status);
    }
}
