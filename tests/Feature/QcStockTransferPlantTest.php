<?php

namespace Tests\Feature;

use App\Livewire\Qc\QcStockTransfer;
use App\Livewire\Qc\QcStockTransferKbn;
use App\Models\QcTransferLog;
use App\Models\Role;
use App\Models\User;
use App\Services\QcTransferService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class QcStockTransferPlantTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::fake([
            '*/auth/token' => Http::response(['access_token' => 'fake_test_token'], 200),
            '*/api/inventory_transfer/create' => Http::response(['status' => true, 'message' => 'Success'], 200),
        ]);
    }

    private function getQualityUser()
    {
        $role = Role::firstOrCreate(['name' => 'QUALITY']);

        return User::firstOrCreate(
            ['email' => 'qc_test@daijo.co.id'],
            [
                'name' => 'QC Tester',
                'username' => 'qctester',
                'password' => bcrypt('password'),
                'role_id' => $role->id,
                'is_active' => true,
            ]
        );
    }

    public function test_kbn_inspection_only_transfers_ng_to_rjct_and_skips_ok()
    {
        $user = $this->getQualityUser();
        $uniq = uniqid();

        // 1. Create a dummy production summary for KBN (warehouse = FFI)
        $summaryId = DB::table('production_summary')->insertGetId([
            'spk_code' => 'SPK-KBN-' . $uniq,
            'total_quantity' => 100,
            'warehouse' => 'FFI',
            'label' => 'LBL-KBN-' . $uniq,
            'sap_sent' => 1,
            'qc_status' => 0,
            'created_date' => now()->format('Y-m-d'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $boxId = DB::table('production_scanned_data')->insertGetId([
            'summary_id' => $summaryId,
            'dic_id' => 1,
            'spk_code' => 'SPK-KBN-' . $uniq,
            'item_code' => 'ITEM-KBN-001',
            'quantity' => 100,
            'label' => 'BOX-KBN-' . $uniq,
            'warehouse' => 'FFI',
            'user' => 'Operator 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $service = app(QcTransferService::class);

        // Process inspection with 15 NG, 85 OK (isKbn = true)
        $result = $service->processSingleBoxInspection($boxId, 15, $user->id, 'Testing KBN NG', true);

        $this->assertTrue($result['success']);

        $log = QcTransferLog::where('scanned_data_id', $boxId)->first();
        $this->assertNotNull($log);
        $this->assertEquals(85, $log->ok_qty);
        $this->assertEquals(15, $log->ng_qty);

        // Verify KBN rules: OK must NOT have target warehouse, ok_sap_status must be 1 (skipped), NG must be RJCT
        $this->assertNull($log->ok_to_warehouse);
        $this->assertEquals(1, $log->ok_sap_status);
        $this->assertEquals('RJCT', $log->ng_to_warehouse);
        $this->assertEquals(1, $log->ng_sap_status); // Success from mock HTTP
    }

    public function test_karawang_inspection_transfers_both_ok_and_ng()
    {
        $user = $this->getQualityUser();
        $uniq = uniqid();

        // Create a dummy production summary for Karawang (warehouse = KRFFI)
        $summaryId = DB::table('production_summary')->insertGetId([
            'spk_code' => 'SPK-KRW-' . $uniq,
            'total_quantity' => 100,
            'warehouse' => 'KRFFI',
            'label' => 'LBL-KRW-' . $uniq,
            'sap_sent' => 1,
            'qc_status' => 0,
            'created_date' => now()->format('Y-m-d'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $boxId = DB::table('production_scanned_data')->insertGetId([
            'summary_id' => $summaryId,
            'dic_id' => 1,
            'spk_code' => 'SPK-KRW-' . $uniq,
            'item_code' => 'ITEM-KRW-001',
            'quantity' => 100,
            'label' => 'BOX-KRW-' . $uniq,
            'warehouse' => 'KRFFI',
            'user' => 'Operator 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $service = app(QcTransferService::class);

        // Process inspection with 10 NG, 90 OK (isKbn = false)
        $result = $service->processSingleBoxInspection($boxId, 10, $user->id, 'Testing KRW', false);

        $this->assertTrue($result['success']);

        $log = QcTransferLog::where('scanned_data_id', $boxId)->first();
        $this->assertNotNull($log);
        $this->assertEquals(90, $log->ok_qty);
        $this->assertEquals(10, $log->ng_qty);

        // Verify Karawang rules: OK goes to KRFG, NG goes to KRRJCT
        $this->assertEquals('KRFG', $log->ok_to_warehouse);
        $this->assertEquals(1, $log->ok_sap_status);
        $this->assertEquals('KRRJCT', $log->ng_to_warehouse);
        $this->assertEquals(1, $log->ng_sap_status);
    }

    public function test_livewire_kbn_and_karawang_components_render()
    {
        $user = $this->getQualityUser();

        $this->actingAs($user);

        Livewire::test(QcStockTransfer::class)
            ->assertSet('plant', 'karawang')
            ->assertSee('QC Stock Transfer - Karawang');

        Livewire::test(QcStockTransferKbn::class)
            ->assertSet('plant', 'kbn')
            ->assertSee('QC Stock Transfer - KBN');
    }

    public function test_submit_single_box_prevents_duplicate_inspection()
    {
        $user = $this->getQualityUser();
        $this->actingAs($user);
        $uniq = uniqid();

        $summaryId = DB::table('production_summary')->insertGetId([
            'spk_code' => 'SPK-TEST-' . $uniq,
            'total_quantity' => 50,
            'warehouse' => 'KRFFI',
            'label' => 'LBL-' . $uniq,
            'sap_sent' => 1,
            'qc_status' => 0,
            'created_date' => now()->format('Y-m-d'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $boxId = DB::table('production_scanned_data')->insertGetId([
            'summary_id' => $summaryId,
            'dic_id' => 1,
            'spk_code' => 'SPK-TEST-' . $uniq,
            'item_code' => 'ITEM-' . $uniq,
            'quantity' => 50,
            'label' => 'BOX-' . $uniq,
            'warehouse' => 'KRFFI',
            'user' => 'Operator 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $test = Livewire::test(QcStockTransfer::class);

        // First submit
        $test->call('submitSingleBox', $boxId, $summaryId, 5, 'Remark 1')
            ->assertDispatched('push-notification');

        $this->assertEquals(1, QcTransferLog::where('scanned_data_id', $boxId)->count());

        // Second duplicate submit attempt (simulating accidental double-tap or slow network lag)
        $test->call('submitSingleBox', $boxId, $summaryId, 5, 'Remark 2')
            ->assertDispatched('push-notification', fn ($name, $params) => ($params[0]['status'] ?? null) === 'warning');

        // Verify no duplicate record created
        $this->assertEquals(1, QcTransferLog::where('scanned_data_id', $boxId)->count());
    }

    public function test_submit_whole_summary_prevents_duplicate_inspection()
    {
        $user = $this->getQualityUser();
        $this->actingAs($user);
        $uniq = uniqid();

        $summaryId = DB::table('production_summary')->insertGetId([
            'spk_code' => 'SPK-SUM-' . $uniq,
            'total_quantity' => 100,
            'warehouse' => 'FFI',
            'label' => 'LBL-SUM-' . $uniq,
            'sap_sent' => 1,
            'qc_status' => 0,
            'created_date' => now()->format('Y-m-d'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $box1 = DB::table('production_scanned_data')->insertGetId([
            'summary_id' => $summaryId,
            'dic_id' => 1,
            'spk_code' => 'SPK-SUM-' . $uniq,
            'item_code' => 'ITEM-SUM-01',
            'quantity' => 50,
            'label' => 'BOX-SUM-1-' . $uniq,
            'warehouse' => 'FFI',
            'user' => 'Operator 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $box2 = DB::table('production_scanned_data')->insertGetId([
            'summary_id' => $summaryId,
            'dic_id' => 1,
            'spk_code' => 'SPK-SUM-' . $uniq,
            'item_code' => 'ITEM-SUM-01',
            'quantity' => 50,
            'label' => 'BOX-SUM-2-' . $uniq,
            'warehouse' => 'FFI',
            'user' => 'Operator 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $test = Livewire::test(QcStockTransferKbn::class);

        // First batch submit
        $test->call('submitWholeSummary', $summaryId, [
            $box1 => 2,
            $box2 => 0,
        ])->assertDispatched('push-notification');

        $this->assertEquals(2, QcTransferLog::where('production_summary_id', $summaryId)->count());

        // Second batch submit attempt with same map
        $test->call('submitWholeSummary', $summaryId, [
            $box1 => 2,
            $box2 => 0,
        ])->assertDispatched('push-notification', fn ($name, $params) => ($params[0]['status'] ?? null) === 'warning');

        // Ensure count is still exactly 2
        $this->assertEquals(2, QcTransferLog::where('production_summary_id', $summaryId)->count());
    }

    public function test_view_contains_anti_lag_and_tablet_attributes()
    {
        $user = $this->getQualityUser();
        $this->actingAs($user);

        Livewire::test(QcStockTransfer::class)
            ->assertSeeHtml('wire:loading.delay')
            ->assertSeeHtml('debounce.500ms')
            ->assertSee('Label Box')
            ->assertSee('No SPK');
    }

    public function test_filter_by_spk_and_label_box_independently()
    {
        $user = $this->getQualityUser();
        $this->actingAs($user);

        $uniq = uniqid();

        $sum1 = DB::table('production_summary')->insertGetId([
            'spk_code' => 'SPK-ALPHA-' . $uniq,
            'total_quantity' => 10,
            'warehouse' => 'KRFFI',
            'label' => 'SUM-LBL-1',
            'sap_sent' => 1,
            'qc_status' => 0,
            'created_date' => now()->format('Y-m-d'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('production_scanned_data')->insertGetId([
            'summary_id' => $sum1,
            'dic_id' => 1,
            'spk_code' => 'SPK-ALPHA-' . $uniq,
            'item_code' => 'ITEM-01',
            'quantity' => 10,
            'label' => '181',
            'warehouse' => 'KRFFI',
            'user' => 'Op 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sum2 = DB::table('production_summary')->insertGetId([
            'spk_code' => 'SPK-BETA-' . $uniq,
            'total_quantity' => 10,
            'warehouse' => 'KRFFI',
            'label' => 'SUM-LBL-2',
            'sap_sent' => 1,
            'qc_status' => 0,
            'created_date' => now()->format('Y-m-d'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('production_scanned_data')->insertGetId([
            'summary_id' => $sum2,
            'dic_id' => 1,
            'spk_code' => 'SPK-BETA-' . $uniq,
            'item_code' => 'ITEM-02',
            'quantity' => 10,
            'label' => '182',
            'warehouse' => 'KRFFI',
            'user' => 'Op 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Filter SPK ALPHA
        Livewire::test(QcStockTransfer::class)
            ->set('filterSpk', 'SPK-ALPHA-' . $uniq)
            ->assertSee('SPK-ALPHA-' . $uniq)
            ->assertDontSee('SPK-BETA-' . $uniq);

        // Filter Label Box 182 (with prefix "Box #182" or "182")
        Livewire::test(QcStockTransfer::class)
            ->set('filterLabelBox', 'Box #182')
            ->assertSee('SPK-BETA-' . $uniq)
            ->assertDontSee('SPK-ALPHA-' . $uniq);

        // Filter Label Box with plain number "181"
        Livewire::test(QcStockTransfer::class)
            ->set('filterLabelBox', '181')
            ->assertSee('SPK-ALPHA-' . $uniq)
            ->assertDontSee('SPK-BETA-' . $uniq);
    }
}
