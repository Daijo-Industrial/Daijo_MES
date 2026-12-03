<?php

namespace Tests\Feature;

use App\Livewire\ReceiptProductionDailySummary;
use App\Livewire\ReceiptProductionLogs;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ReceiptProductionLogsDailySummaryTest extends TestCase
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
    }

    private function createTestSchema(): void
    {
        Schema::create('production_summary', function (Blueprint $table) {
            $table->id();
            $table->string('spk_code');
            $table->integer('total_quantity');
            $table->string('warehouse');
            $table->string('label')->nullable();
            $table->date('created_date');
            $table->integer('sap_sent')->default(0);
            $table->timestamp('sap_sent_at')->nullable();
            $table->integer('qc_status')->default(0);
            $table->timestamps();
        });

        Schema::create('production_scanned_data', function (Blueprint $table) {
            $table->id();
            $table->string('spk_code');
            $table->string('warehouse');
            $table->integer('quantity');
            $table->string('item_code')->nullable();
            $table->string('label')->nullable();
            $table->string('user')->nullable();
            $table->boolean('processed')->default(false);
            $table->unsignedBigInteger('summary_id')->nullable();
            $table->timestamps();
        });

        Schema::create('spk_masters', function (Blueprint $table) {
            $table->id();
            $table->string('spk_number')->unique();
            $table->string('item_code')->nullable();
            $table->string('warehouse')->nullable();
            $table->timestamps();
        });
    }

    public function test_receipt_production_logs_has_daily_summary_link(): void
    {
        Livewire::test(ReceiptProductionLogs::class)
            ->set('filterDate', '2026-11-13')
            ->assertSeeHtml(route('receipt-production.daily-summary', ['date' => '2026-11-13']));
    }

    public function test_daily_summary_mounts_with_default_date_or_query_param(): void
    {
        Livewire::withQueryParams(['date' => '2026-11-10'])
            ->test(ReceiptProductionDailySummary::class)
            ->assertSet('date', '2026-11-10');
    }

    public function test_daily_summary_aggregates_total_qty_ids_and_status_by_spk(): void
    {
        $targetDate = '2026-11-13';

        // SPK 1: 2 Batches (14 pcs @ 10:50, 14 pcs @ 11:01), both sent
        $id1 = DB::table('production_summary')->insertGetId([
            'spk_code' => '26036036',
            'total_quantity' => 14,
            'warehouse' => 'FFI',
            'created_date' => $targetDate,
            'sap_sent' => 1,
            'sap_sent_at' => '2026-11-13 03:50:00', // 10:50 WIB
            'created_at' => '2026-11-13 03:50:00',
        ]);

        $id2 = DB::table('production_summary')->insertGetId([
            'spk_code' => '26036036',
            'total_quantity' => 14,
            'warehouse' => 'FFI',
            'created_date' => $targetDate,
            'sap_sent' => 1,
            'sap_sent_at' => '2026-11-13 04:01:00', // 11:01 WIB
            'created_at' => '2026-11-13 04:01:00',
        ]);

        // SPK 2: 1 Batch (40 pcs @ 11:02), sent
        $id3 = DB::table('production_summary')->insertGetId([
            'spk_code' => '26031252',
            'total_quantity' => 40,
            'warehouse' => 'KRFFI',
            'created_date' => $targetDate,
            'sap_sent' => 1,
            'sap_sent_at' => '2026-11-13 04:02:00', // 11:02 WIB
            'created_at' => '2026-11-13 04:02:00',
        ]);

        // SPK 3: 1 Batch (6 pcs @ 11:00), failed
        $id4 = DB::table('production_summary')->insertGetId([
            'spk_code' => '26030453',
            'total_quantity' => 6,
            'warehouse' => 'KRFFI',
            'created_date' => $targetDate,
            'sap_sent' => 3,
            'sap_sent_at' => null,
            'created_at' => '2026-11-13 04:00:00', // 11:00 WIB
        ]);

        // Item code mapping
        DB::table('spk_masters')->insert([
            ['spk_number' => '26036036', 'item_code' => 'R1220910.'],
            ['spk_number' => '26031252', 'item_code' => 'K-84716-17AA0VNB'],
            ['spk_number' => '26030453', 'item_code' => 'K-27128M662A'],
        ]);

        $component = Livewire::test(ReceiptProductionDailySummary::class, ['date' => $targetDate]);

        $summaryData = $component->get('summaryData');

        // Check stats
        $this->assertEquals(3, $summaryData['stats']['total_spk']);
        $this->assertEquals(74, $summaryData['stats']['total_qty']); // 14 + 14 + 40 + 6
        $this->assertEquals(68, $summaryData['stats']['sent_qty']); // 28 + 40
        $this->assertEquals(6, $summaryData['stats']['pending_qty']); // 6 failed

        // Check SPK 26036036 aggregated
        $spk1 = collect($summaryData['by_spk'])->firstWhere('spk_code', '26036036');
        $this->assertNotNull($spk1);
        $this->assertEquals(28, $spk1['total_quantity']);
        $this->assertEquals(2, $spk1['batch_count']);
        $this->assertEquals([$id1, $id2], $spk1['ids']);
        $this->assertEquals('R1220910.', $spk1['item_code']);
        $this->assertEquals('FFI', $spk1['warehouse']);
        $this->assertEquals('sent', $spk1['status']);
        $this->assertEquals('Terkirim', $spk1['status_label']);

        // Check SPK 26031252
        $spk2 = collect($summaryData['by_spk'])->firstWhere('spk_code', '26031252');
        $this->assertNotNull($spk2);
        $this->assertEquals(40, $spk2['total_quantity']);
        $this->assertEquals(1, $spk2['batch_count']);
        $this->assertEquals([$id3], $spk2['ids']);
        $this->assertEquals('KRFFI', $spk2['warehouse']);
        $this->assertEquals('sent', $spk2['status']);

        // Check SPK 26030453
        $spk3 = collect($summaryData['by_spk'])->firstWhere('spk_code', '26030453');
        $this->assertNotNull($spk3);
        $this->assertEquals(6, $spk3['total_quantity']);
        $this->assertEquals('failed', $spk3['status']);
        $this->assertEquals('Gagal', $spk3['status_label']);

        // Check view mode "id"
        $this->assertCount(4, $summaryData['by_id']);
    }

    public function test_daily_summary_search_and_filters(): void
    {
        $targetDate = '2026-11-13';

        DB::table('production_summary')->insert([
            ['id' => 101, 'spk_code' => 'SPK-ALPHA', 'total_quantity' => 50, 'warehouse' => 'FFI', 'created_date' => $targetDate, 'sap_sent' => 1, 'created_at' => now()],
            ['id' => 102, 'spk_code' => 'SPK-BETA', 'total_quantity' => 30, 'warehouse' => 'KRFFI', 'created_date' => $targetDate, 'sap_sent' => 0, 'created_at' => now()],
        ]);

        DB::table('spk_masters')->insert([
            ['spk_number' => 'SPK-ALPHA', 'item_code' => 'ITEM-AAA'],
            ['spk_number' => 'SPK-BETA', 'item_code' => 'ITEM-BBB'],
        ]);

        $component = Livewire::test(ReceiptProductionDailySummary::class, ['date' => $targetDate]);

        // Filter by warehouse KRFFI
        $component->set('warehouse', 'KRFFI');
        $summary = $component->get('summaryData');
        $this->assertCount(1, $summary['by_spk']);
        $this->assertEquals('SPK-BETA', $summary['by_spk'][0]['spk_code']);

        // Reset warehouse, filter by search 'ALPHA'
        $component->set('warehouse', '')
            ->set('search', 'ALPHA');
        $summary = $component->get('summaryData');
        $this->assertCount(1, $summary['by_spk']);
        $this->assertEquals('SPK-ALPHA', $summary['by_spk'][0]['spk_code']);

        // Search by ID '#102'
        $component->set('search', '102');
        $summary = $component->get('summaryData');
        $this->assertCount(1, $summary['by_spk']);
        $this->assertEquals('SPK-BETA', $summary['by_spk'][0]['spk_code']);

        // Filter by status 'sent'
        $component->set('search', '')
            ->set('status', 'sent');
        $summary = $component->get('summaryData');
        $this->assertCount(1, $summary['by_spk']);
        $this->assertEquals('SPK-ALPHA', $summary['by_spk'][0]['spk_code']);
    }

    public function test_sap_verification_mode_parses_mes_id_from_remarks_and_reconciles_quantities(): void
    {
        $targetDate = '2026-12-01';

        DB::table('production_summary')->insert([
            ['id' => 579758, 'spk_code' => '26037184', 'total_quantity' => 7, 'warehouse' => 'FFI', 'created_date' => $targetDate, 'sap_sent' => 1, 'created_at' => now()],
            ['id' => 579764, 'spk_code' => '26037184', 'total_quantity' => 14, 'warehouse' => 'FFI', 'created_date' => $targetDate, 'sap_sent' => 1, 'created_at' => now()],
            ['id' => 579775, 'spk_code' => '26037184', 'total_quantity' => 10, 'warehouse' => 'FFI', 'created_date' => $targetDate, 'sap_sent' => 1, 'created_at' => now()],
        ]);

        // Paste data from SAP:
        // - 579758 matches (7 == 7)
        // - 579764 has quantity mismatch (SAP 21 vs MES 14)
        // - 579775 is missing in SAP (only_mes)
        // - 579999 is only in SAP (only_sap)
        $sapPaste = implode("\n", [
            "544\t26120818\t01.12.26\t01.12.26\tR1220910.\tCOVER MAIN PIPE CENTER FRONT (NEO)\t7.00000\tFFI\tCreated from SPK 26037184 - MES ID: 579758",
            "550\t26120824\t01.12.26\t01.12.26\tR1220910.\tCOVER MAIN PIPE CENTER FRONT (NEO)\t21.00000\tFFI\tCreated from SPK 26037184 - MES ID: 579764",
            "561\t26120835\t01.12.26\t01.12.26\tR1220910.\tCOVER MAIN PIPE CENTER FRONT (NEO)\t14.00000\tFFI\tCreated from SPK 26037184 - MES ID: 579999",
        ]);

        $component = Livewire::test(ReceiptProductionDailySummary::class, ['date' => $targetDate])
            ->set('viewMode', 'verify')
            ->set('sapRawText', $sapPaste)
            ->call('runSapVerification');

        $res = $component->get('verificationResult');

        $this->assertEquals(31, $res['stats']['mes_total_qty']); // 7 + 14 + 10
        $this->assertEquals(42, $res['stats']['sap_total_qty']); // 7 + 21 + 14
        $this->assertEquals(11, $res['stats']['diff_total_qty']);
        $this->assertEquals(1, $res['stats']['match_count']);
        $this->assertEquals(1, $res['stats']['mismatch_count']);
        $this->assertEquals(1, $res['stats']['only_mes_count']);
        $this->assertEquals(1, $res['stats']['only_sap_count']);

        $byId = collect($res['rows'])->keyBy('mes_id');
        $this->assertEquals('match', $byId[579758]['status']);
        $this->assertEquals('mismatch', $byId[579764]['status']);
        $this->assertEquals(7, $byId[579764]['diff']);
        $this->assertEquals('only_mes', $byId[579775]['status']);
        $this->assertEquals('only_sap', $byId[579999]['status']);

        // Filter only issues (should hide 579758)
        $component->set('verifyFilter', 'issues');
        $issuesRes = $component->get('verificationResult');
        $this->assertCount(3, $issuesRes['rows']);
        $this->assertFalse(collect($issuesRes['rows'])->contains('mes_id', 579758));
    }

    public function test_by_item_mode_aggregates_distinct_items_across_multiple_spks(): void
    {
        $targetDate = '2026-12-01';

        DB::table('production_summary')->insert([
            ['id' => 6001, 'spk_code' => '26034579', 'total_quantity' => 1026, 'warehouse' => 'FFI', 'created_date' => $targetDate, 'sap_sent' => 1, 'created_at' => now()],
            ['id' => 6002, 'spk_code' => '26037896', 'total_quantity' => 270, 'warehouse' => 'FFI', 'created_date' => $targetDate, 'sap_sent' => 1, 'created_at' => now()],
            ['id' => 6003, 'spk_code' => '26031529', 'total_quantity' => 20, 'warehouse' => 'KRFFI', 'created_date' => $targetDate, 'sap_sent' => 0, 'created_at' => now()],
        ]);

        DB::table('spk_masters')->insert([
            ['spk_number' => '26034579', 'item_code' => '216PNM650A'],
            ['spk_number' => '26037896', 'item_code' => '216PNM650A'],
            ['spk_number' => '26031529', 'item_code' => 'K-847D6-I8RA0NNB'],
        ]);

        $component = Livewire::test(ReceiptProductionDailySummary::class, ['date' => $targetDate])
            ->set('viewMode', 'item');

        $summary = $component->get('summaryData');
        $this->assertCount(2, $summary['by_item']);

        $item1 = collect($summary['by_item'])->firstWhere('item_code', '216PNM650A');
        $this->assertNotNull($item1);
        $this->assertEquals(1296, $item1['total_quantity']);
        $this->assertEquals('FFI', $item1['warehouse']);
        $this->assertEquals(2, $item1['spk_count']);
        $this->assertEquals(2, $item1['batch_count']);
        $this->assertEquals('sent', $item1['status']);

        $item2 = collect($summary['by_item'])->firstWhere('item_code', 'K-847D6-I8RA0NNB');
        $this->assertNotNull($item2);
        $this->assertEquals(20, $item2['total_quantity']);
        $this->assertEquals('KRFFI', $item2['warehouse']);
        $this->assertEquals('pending', $item2['status']);

        $component->assertSee('Rekap per Item')
            ->assertSee('216PNM650A')
            ->assertSee('1,296');
    }

    public function test_sap_verification_mode_reconciles_per_item_summary_format_without_mes_id(): void
    {
        $targetDate = '2026-12-01';

        DB::table('production_summary')->insert([
            ['id' => 7001, 'spk_code' => '26034579', 'total_quantity' => 1026, 'warehouse' => 'FFI', 'created_date' => $targetDate, 'sap_sent' => 1, 'created_at' => now()],
            ['id' => 7002, 'spk_code' => '26037896', 'total_quantity' => 270, 'warehouse' => 'FFI', 'created_date' => $targetDate, 'sap_sent' => 1, 'created_at' => now()],
            ['id' => 7003, 'spk_code' => '26031529', 'total_quantity' => 20, 'warehouse' => 'KRFFI', 'created_date' => $targetDate, 'sap_sent' => 1, 'created_at' => now()],
            ['id' => 7004, 'spk_code' => '26039999', 'total_quantity' => 50, 'warehouse' => 'FFI', 'created_date' => $targetDate, 'sap_sent' => 0, 'created_at' => now()],
        ]);

        DB::table('spk_masters')->insert([
            ['spk_number' => '26034579', 'item_code' => '216PNM650A'],
            ['spk_number' => '26037896', 'item_code' => '216PNM650A'],
            ['spk_number' => '26031529', 'item_code' => 'K-847D6-I8RA0NNB'],
            ['spk_number' => '26039999', 'item_code' => 'ONLY-MES-ITEM'],
        ]);

        // SAP summary format: # | Posting Date | Item No. | Item/Service Description | Total QTY | Warehouse Code
        $sapPaste = implode("\n", [
            "#\tPosting Date\tItem No.\tItem/Service Description\tTotal QTY\tWarehouse Code",
            "5\t01.12.26\t216PNM650A\tCOVER EVAP PIPE 1 RHD 5H45\t1,296.000000\tFFI",
            "34\t01.12.26\tK-847D6-I8RA0NNB\tASSY CTR FACIA\t25.000000\tKRFFI",
            "99\t01.12.26\tONLY-SAP-ITEM\tEXTRA SAP ITEM\t10.000000\tFFI",
        ]);

        $component = Livewire::test(ReceiptProductionDailySummary::class, ['date' => $targetDate])
            ->set('viewMode', 'verify')
            ->set('sapRawText', $sapPaste)
            ->call('runSapVerification');

        $res = $component->get('verificationResult');

        $this->assertEquals('item', $res['match_mode']);
        $this->assertEquals(1366, $res['stats']['mes_total_qty']); // 1296 + 20 + 50
        $this->assertEquals(1331, $res['stats']['sap_total_qty']); // 1296 + 25 + 10
        $this->assertEquals(-35, $res['stats']['diff_total_qty']);
        $this->assertEquals(1, $res['stats']['match_count']);
        $this->assertEquals(1, $res['stats']['mismatch_count']);
        $this->assertEquals(1, $res['stats']['only_mes_count']);
        $this->assertEquals(1, $res['stats']['only_sap_count']);

        $byItem = collect($res['rows'])->keyBy('item_code');
        $this->assertEquals('match', $byItem['216PNM650A']['status']);
        $this->assertEquals(1296, $byItem['216PNM650A']['mes_qty']);
        $this->assertEquals(1296, $byItem['216PNM650A']['sap_qty']);
        $this->assertEquals('mismatch', $byItem['K-847D6-I8RA0NNB']['status']);
        $this->assertEquals(5, $byItem['K-847D6-I8RA0NNB']['diff']);
        $this->assertEquals('only_mes', $byItem['ONLY-MES-ITEM']['status']);
        $this->assertEquals('only_sap', $byItem['ONLY-SAP-ITEM']['status']);

        $component->assertSee('Mode: Per Item Code');
    }
}
