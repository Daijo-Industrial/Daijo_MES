<?php

namespace Tests\Feature;

use App\Imports\MasterListMaterialImport;
use App\Livewire\MaterialWarehouse\MasterListMaterialIndex;
use App\Models\MasterListMaterial;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class MasterListMaterialImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        $this->createTestSchema();
        (require database_path('migrations/2026_12_22_000003_add_is_hidden_to_master_list_materials.php'))->up();
        (require database_path('migrations/2026_12_22_000008_add_item_group_to_master_list_materials_table.php'))->up();
    }

    public function test_view_mode_rejects_direct_material_write_actions(): void
    {
        $user = new User(['name' => 'Material Viewer']);
        $user->sidebar_feature_modes = ['mwh.master-list.index' => 'view'];
        $this->actingAs($user);

        foreach (['startImport' => [], 'saveItem' => [], 'deleteItem' => [1], 'setSelectedVisibility' => [true]] as $method => $arguments) {
            Livewire::test(MasterListMaterialIndex::class)->call($method, ...$arguments)->assertForbidden();
        }

        $this->assertDatabaseCount('master_list_materials', 0);
    }

    private function createTestSchema(): void
    {
        Schema::dropIfExists('master_list_materials');
        Schema::create('master_list_materials', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->string('item_code', 100)->unique();
            $table->text('item_description')->nullable();
            $table->string('preferred_supplier', 100)->nullable();
            $table->string('purchasing_uom', 50)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        if (! Schema::hasTable('mwh_pallets')) {
            Schema::create('mwh_pallets', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('item_code');
                $table->decimal('current_qty', 12, 2);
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

    public function test_can_create_and_query_master_list_material()
    {
        $material = MasterListMaterial::create([
            'item_code' => '180-CN890-FL',
            'item_description' => 'SPK CORD 22AWG 3M TR TUBE W-B',
            'preferred_supplier' => null,
            'purchasing_uom' => 'PCS',
        ]);

        $this->assertDatabaseHas('master_list_materials', [
            'item_code' => '180-CN890-FL',
            'purchasing_uom' => 'PCS',
        ]);

        $this->assertNull($material->preferred_supplier);
    }

    public function test_import_collection_upsert_and_null_conversion()
    {
        $rows = new Collection([
            [
                'item_no' => '180-CN890-FL',
                'item_description' => 'SPK CORD 22AWG 3M TR TUBE W-B',
                'preferred_supplier' => '', // should be converted to null
                'purchasing_uom' => 'PCS',
            ],
            [
                'item_no' => '182-BEATS-SPK',
                'item_description' => 'SPEAKER WIRE 2-PIN L-95mm',
                'preferred_supplier' => 'VMI0000561',
                'purchasing_uom' => 'PCS',
            ],
        ]);

        $hidden = MasterListMaterial::create(['item_code' => '180-CN890-FL', 'item_description' => 'Lama']);
        $hidden->forceFill(['is_hidden' => true])->save();

        $import = new MasterListMaterialImport('test_batch_123');
        $import->collection($rows);
        $this->assertTrue($hidden->fresh()->is_hidden);

        $this->assertDatabaseHas('master_list_materials', [
            'item_code' => '180-CN890-FL',
            'preferred_supplier' => null,
        ]);

        $this->assertDatabaseHas('master_list_materials', [
            'item_code' => '182-BEATS-SPK',
            'preferred_supplier' => 'VMI0000561',
        ]);
    }

    public function test_sap_item_group_import_updates_existing_material_in_place(): void
    {
        $item = MasterListMaterial::create(['item_code' => '00042', 'item_description' => 'Lama', 'item_group' => '105']);
        $item->forceFill(['is_hidden' => true])->save();
        MasterListMaterial::create(['item_code' => 'NOT-IN-FILE']);
        $import = new MasterListMaterialImport('sap-group');
        $import->collection(collect([[
            'item_no' => '00042', 'item_description' => 'Baru', 'item_group' => 104,
            'preferred_supplier' => 'VMI000091', 'purchasing_uom' => 'PCS',
        ], [
            'itemcode' => '00043', 'itemname' => 'Material Baru', 'itmsgrpcod' => 167,
            'cardcode' => 'VMI000092', 'buyunitmsr' => 'KG',
        ]]));

        $item->refresh();
        $this->assertSame('104', $item->item_group);
        $this->assertSame('Baru', $item->item_description);
        $this->assertSame('VMI000091', $item->preferred_supplier);
        $this->assertSame('PCS', $item->purchasing_uom);
        $this->assertTrue($item->is_hidden);
        $this->assertDatabaseHas('master_list_materials', ['item_code' => '00043', 'item_group' => '167', 'purchasing_uom' => 'KG']);
        $this->assertDatabaseHas('master_list_materials', ['item_code' => 'NOT-IN-FILE']);

        $import->collection(collect([[
            'item_no' => '00042', 'item_description' => 'Impor lama', 'preferred_supplier' => 'VMI000093', 'purchasing_uom' => 'PCS',
        ]]));
        $this->assertSame('104', $item->fresh()->item_group);
    }

    public function test_can_render_master_list_material_index_component()
    {
        $role = \App\Models\Role::firstOrCreate(['name' => 'ADMIN']);
        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin_' . uniqid() . '@example.com',
            'role_id' => $role->id,
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($user);

        Livewire::test(MasterListMaterialIndex::class)
            ->assertStatus(200)
            ->assertSee('Master List Material');
    }
}
