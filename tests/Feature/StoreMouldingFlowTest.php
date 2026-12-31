<?php

namespace Tests\Feature;

use App\Models\MasterListMaterial;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreMouldingFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array', 'session.driver' => 'array']);
        foreach ([
            '2026_07_22_000001_create_master_list_materials_table.php',
            '2026_09_10_000001_create_branches_table.php',
            '2026_12_22_000003_add_is_hidden_to_master_list_materials.php',
            '2026_12_22_000008_add_item_group_to_master_list_materials_table.php',
            '2026_12_22_000009_create_store_moulding_tables.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        $this->actingAs(new User(['name' => 'Store Moulding Test', 'is_superuser' => true]));
    }

    public function test_receipt_print_grpo_gate_partial_outgoing_return_and_reprint(): void
    {
        MasterListMaterial::create(['item_code' => 'PIN-01', 'item_description' => 'Ejector Pin', 'purchasing_uom' => 'PCS', 'item_group' => '167']);
        $this->get('/store-moulding/penerimaan/baru')->assertOk()->assertSee('Simpan Draft');
        $this->getJson('/store-moulding/items?q=PIN')->assertOk()->assertJsonPath('0.item_group', '167');

        $receipt = [
            'request_key' => (string) Str::uuid(), 'action' => 'draft', 'supplier' => 'Supplier Uji',
            'delivery_note' => 'SJ-001', 'arrival_date' => '2026-12-29',
            'packages' => [[
                'item_code' => 'PIN-01', 'po_number' => 'PO-710', 'lot_number' => 'A001', 'location' => 'R1',
                'label_mode' => 'package', 'document_qty' => '20', 'received_qty' => '20',
            ]],
        ];
        $this->post('/store-moulding/penerimaan', $receipt)->assertRedirect('/store-moulding/penerimaan/1');
        $this->get('/store-moulding/penerimaan/1')->assertOk()->assertSee('Draft surat jalan');
        $this->get('/store-moulding/penerimaan/1/label')->assertNotFound();
        $this->assertDatabaseHas('store_moulding_packages', ['balance_qty' => 0]);

        $receipt['action'] = 'confirm';
        $this->post('/store-moulding/penerimaan', $receipt)->assertRedirect('/store-moulding/penerimaan/1');
        $this->post('/store-moulding/penerimaan', $receipt)->assertRedirect('/store-moulding/penerimaan/1');
        $this->assertDatabaseCount('store_moulding_packages', 1);
        $package = DB::table('store_moulding_packages')->first();
        $qr = 'SM-'.$package->label_id;

        $firstPrint = $this->get('/store-moulding/penerimaan/1/label')->assertOk()
            ->assertSee('size: 30mm 20mm')->assertSee('Cetak Label 30 × 20 mm')
            ->assertSee('Qty Awal 20 PCS')->assertSee('data:image/svg+xml;base64,')->getContent();
        $this->getJson('/store-moulding/lookup?label='.$qr)->assertOk()->assertJsonPath('grpo_number', null);
        $this->get('/store-moulding?tab=penerimaan')->assertOk()->assertSee('Pending')->assertSee('Isi GRPO');
        $this->get('/store-moulding')->assertOk()->assertSee('Saldo per Item dan Lokasi')->assertSee($package->item_code);
        $this->get('/store-moulding?tab=label')->assertOk()->assertSee($package->label_id);
        $this->get('/store-moulding/bon-keluar')->assertOk();

        $issue = [
            'request_key' => (string) Str::uuid(), 'destination' => 'Mesin 0350F', 'recipient' => 'Operator A',
            'lines' => [['label' => $qr, 'qty' => '5']],
        ];
        $this->postJson('/store-moulding/bon-keluar', $issue)->assertUnprocessable()->assertJsonValidationErrors('lines.0.label');
        $this->assertDatabaseHas('store_moulding_packages', ['balance_qty' => 20000]);
        $this->assertDatabaseCount('store_moulding_documents', 0);

        $this->post('/store-moulding/penerimaan/1/grpo', ['grpo_number' => 'GRPO-99'])->assertRedirect();
        $this->getJson('/store-moulding/lookup?label='.$qr)->assertOk()->assertJsonPath('grpo_number', 'GRPO-99');
        $this->post('/store-moulding/bon-keluar', $issue)->assertRedirect('/store-moulding');
        $this->post('/store-moulding/bon-keluar', $issue)->assertRedirect('/store-moulding');
        $this->assertDatabaseHas('store_moulding_packages', ['balance_qty' => 15000]);
        $this->assertDatabaseCount('store_moulding_movements', 1);
        $this->assertSame($firstPrint, $this->get('/store-moulding/penerimaan/1/label')->assertOk()->getContent());

        $return = ['request_key' => (string) Str::uuid(), 'qty' => '2', 'recipient' => 'Operator A', 'remark' => 'Layak pakai'];
        $this->get('/store-moulding/retur/1')->assertOk();
        $this->post('/store-moulding/retur/1', $return)->assertRedirect('/store-moulding');
        $this->post('/store-moulding/retur/1', $return)->assertRedirect('/store-moulding');
        $this->assertDatabaseHas('store_moulding_packages', ['balance_qty' => 17000]);
        $this->assertDatabaseHas('store_moulding_movements', ['outgoing_id' => 1, 'quantity' => 2000]);
        $this->postJson('/store-moulding/retur/1', array_replace($return, ['request_key' => (string) Str::uuid(), 'qty' => '4']))
            ->assertUnprocessable()->assertJsonValidationErrors('qty');
        $this->assertDatabaseCount('store_moulding_movements', 2);
        $this->get('/store-moulding?tab=kartu-stok&search=PIN')->assertOk()->assertSee('RETURN-2')->assertSee('17 PCS');
        $this->get('/store-moulding/penerimaan/1')->assertSee('Hapus Penerimaan Uji');
        $this->delete('/store-moulding/penerimaan/1')->assertRedirect('/store-moulding?tab=penerimaan');
        foreach (['receipts', 'packages', 'movements', 'documents'] as $table) {
            $this->assertDatabaseCount('store_moulding_'.$table, 0);
        }
        $this->assertDatabaseHas('master_list_materials', ['item_code' => 'PIN-01']);
    }

    public function test_mixed_bon_does_not_deduct_ready_stock_if_one_grpo_is_pending(): void
    {
        MasterListMaterial::create(['item_code' => 'PIN']);
        foreach (['SJ-A', 'SJ-B'] as $note) {
            $this->post('/store-moulding/penerimaan', [
                'request_key' => (string) Str::uuid(), 'action' => 'confirm', 'supplier' => 'Supplier',
                'delivery_note' => $note, 'arrival_date' => '2026-12-29',
                'packages' => [[
                    'item_code' => 'PIN', 'uom' => 'PCS', 'po_number' => 'PO-1', 'location' => 'R1',
                    'label_mode' => 'package', 'document_qty' => '10', 'received_qty' => '10',
                ]],
            ])->assertRedirect();
        }
        $this->post('/store-moulding/penerimaan/1/grpo', ['grpo_number' => 'GRPO-01'])->assertRedirect();
        $lines = DB::table('store_moulding_packages')->orderBy('id')->pluck('label_id')
            ->map(fn ($label) => ['label' => 'SM-'.$label, 'qty' => '3'])->all();
        $this->postJson('/store-moulding/bon-keluar', [
            'request_key' => (string) Str::uuid(), 'destination' => 'Line A', 'recipient' => 'Operator', 'lines' => $lines,
        ])->assertUnprocessable()->assertJsonValidationErrors('lines.1.label');

        $this->assertSame(2, DB::table('store_moulding_packages')->where('balance_qty', 10000)->where('uom', 'PCS')->count());
        $this->assertNull(MasterListMaterial::where('item_code', 'PIN')->value('purchasing_uom'));
        $this->assertDatabaseCount('store_moulding_documents', 0);
        $this->assertDatabaseCount('store_moulding_movements', 0);
    }

    public function test_per_unit_receipt_prints_only_the_80_accepted_units(): void
    {
        MasterListMaterial::create(['item_code' => 'PIN']);
        $receipt = [
            'request_key' => (string) Str::uuid(),
            'supplier' => 'Supplier', 'delivery_note' => 'SJ-80', 'arrival_date' => '2026-12-29',
            'packages' => [[
                'item_code' => 'PIN', 'uom' => 'KG', 'po_number' => 'PO-1', 'location' => 'A12',
                'label_mode' => 'unit', 'document_qty' => 100, 'received_qty' => 80,
                'discrepancy' => 'Rusak 20',
            ]],
        ];

        $this->post('/store-moulding/penerimaan', $receipt + ['action' => 'draft'])->assertRedirect();
        $this->assertDatabaseCount('store_moulding_packages', 1);
        $this->post('/store-moulding/penerimaan', $receipt + ['action' => 'confirm'])->assertRedirect();
        $this->post('/store-moulding/penerimaan', $receipt + ['action' => 'confirm'])->assertRedirect();

        $packages = DB::table('store_moulding_packages')->get();
        $this->assertCount(81, $packages);
        $this->assertCount(80, $packages->where('balance_qty', 1000)->pluck('label_id')->unique());
        $this->assertSame(100000, $packages->sum('document_qty'));
        $this->assertSame(80000, $packages->sum('received_qty'));
        $this->assertDatabaseHas('store_moulding_packages', [
            'document_qty' => 20000, 'balance_qty' => 0, 'discrepancy' => 'Rusak 20',
        ]);
        $print = $this->get('/store-moulding/penerimaan/1/label')->assertOk()->getContent();
        $this->assertSame(80, substr_count($print, 'alt="QR Store Moulding"'));
    }

    public function test_view_mode_blocks_mutations_and_full_mode_reaches_receipt_validation(): void
    {
        $user = new User(['name' => 'Read Only']);
        $user->extra_sidebar_routes = ['store-moulding.index'];
        $this->actingAs($user);

        $this->get('/store-moulding')->assertOk();
        $this->postJson('/store-moulding/penerimaan')->assertForbidden();
        $this->postJson('/store-moulding/penerimaan/1/grpo')->assertForbidden();
        $this->postJson('/store-moulding/bon-keluar')->assertForbidden();
        $this->postJson('/store-moulding/retur/1')->assertForbidden();
        $this->deleteJson('/store-moulding/penerimaan/1')->assertForbidden();

        $user->sidebar_feature_modes = ['store-moulding.index' => 'full'];
        $this->postJson('/store-moulding/penerimaan')->assertUnprocessable()
            ->assertJsonValidationErrors('delivery_note');
        $this->deleteJson('/store-moulding/penerimaan/1')->assertForbidden();
    }
}
