<?php

namespace Tests\Feature;

use App\Livewire\Wms\SapDeliveryDailySummary;
use App\Livewire\Wms\SapSyncMonitor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class SapDeliveryDailySummaryTest extends TestCase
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
        Schema::create('wms_pallet_forms', function (Blueprint $table) {
            $table->string('pallet_id')->primary();
            $table->string('part_no')->nullable();
            $table->string('model_name')->nullable();
            $table->date('prod_date')->nullable();
            $table->integer('box_qty')->default(0);
            $table->float('total_pallet_qty')->default(0);
            $table->string('status')->default('STORED');
            $table->boolean('is_split')->default(false);
            $table->text('split_into')->nullable();
            $table->text('merged_from')->nullable();
            $table->integer('sap_sync_status')->default(0);
            $table->text('sap_error_msg')->nullable();
            $table->timestamp('sap_sync_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('wms_pallet_form_details', function (Blueprint $table) {
            $table->id();
            $table->string('pallet_form_id');
            $table->string('part_no')->nullable();
            $table->string('model_name')->nullable();
            $table->string('spk_no')->nullable();
            $table->float('qty')->default(0);
            $table->string('warehouse')->nullable();
            $table->string('label')->nullable();
            $table->boolean('is_no_label')->default(false);
            $table->integer('sap_sync_status')->default(0);
            $table->text('sap_error_msg')->nullable();
            $table->timestamp('sap_sync_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('scanned_data', function (Blueprint $table) {
            $table->id();
            $table->string('doc_num')->nullable();
            $table->string('spk_code')->nullable();
            $table->string('item_code')->nullable();
            $table->string('label')->nullable();
            $table->float('quantity')->default(0);
            $table->timestamps();
        });
    }

    public function test_sap_sync_monitor_has_daily_summary_link(): void
    {
        Livewire::test(SapSyncMonitor::class)
            ->assertSee('Daily Summary & Verifikasi SAP', false)
            ->assertSee('/wms/sap-sync-monitor-delivery/daily-summary');
    }

    public function test_daily_summary_aggregates_by_pallet_and_by_item(): void
    {
        $targetDate = '2026-12-01';

        DB::table('wms_pallet_forms')->insert([
            [
                'pallet_id' => 'PLT-20261201-0002',
                'part_no' => '14093-0962',
                'prod_date' => $targetDate,
                'box_qty' => 1,
                'total_pallet_qty' => 50,
                'sap_sync_status' => 1,
                'sap_sync_at' => '2026-12-01 10:00:00',
                'created_at' => '2026-12-01 09:00:00',
            ],
            [
                'pallet_id' => 'PLT-20261201-0016',
                'part_no' => '14093-0962',
                'prod_date' => $targetDate,
                'box_qty' => 2,
                'total_pallet_qty' => 50,
                'sap_sync_status' => 1,
                'sap_sync_at' => '2026-12-01 10:30:00',
                'created_at' => '2026-12-01 09:30:00',
            ],
            [
                'pallet_id' => 'PLT-20261201-0030',
                'part_no' => 'MIXED',
                'prod_date' => $targetDate,
                'box_qty' => 2,
                'total_pallet_qty' => 688,
                'sap_sync_status' => 0,
                'sap_sync_at' => null,
                'created_at' => '2026-12-01 11:00:00',
            ],
        ]);

        DB::table('wms_pallet_form_details')->insert([
            ['pallet_form_id' => 'PLT-20261201-0002', 'part_no' => '14093-0962', 'spk_no' => '26030001', 'qty' => 50, 'warehouse' => 'FG', 'sap_sync_status' => 1, 'sap_sync_at' => '2026-12-01 10:00:00'],
            ['pallet_form_id' => 'PLT-20261201-0016', 'part_no' => '14093-0962', 'spk_no' => '26030002', 'qty' => 45, 'warehouse' => 'FG', 'sap_sync_status' => 1, 'sap_sync_at' => '2026-12-01 10:30:00'],
            ['pallet_form_id' => 'PLT-20261201-0016', 'part_no' => '14093-0962', 'spk_no' => '26030003', 'qty' => 5, 'warehouse' => 'FG', 'sap_sync_status' => 1, 'sap_sync_at' => '2026-12-01 10:30:00'],
            ['pallet_form_id' => 'PLT-20261201-0030', 'part_no' => '27175M660A', 'spk_no' => '26030004', 'qty' => 240, 'warehouse' => 'FG', 'sap_sync_status' => 0, 'sap_sync_at' => null],
            ['pallet_form_id' => 'PLT-20261201-0030', 'part_no' => '273SYM650A', 'spk_no' => '26030005', 'qty' => 448, 'warehouse' => 'KRFG', 'sap_sync_status' => 0, 'sap_sync_at' => null],
        ]);

        $component = Livewire::test(SapDeliveryDailySummary::class, ['date' => $targetDate]);
        $summary = $component->get('summaryData');

        $this->assertEquals(3, $summary['stats']['total_pallets']);
        $this->assertEquals(3, $summary['stats']['total_items']);
        $this->assertEquals(5, $summary['stats']['total_boxes']);
        $this->assertEquals(788, $summary['stats']['total_qty']);
        $this->assertEquals(100, $summary['stats']['sent_qty']);
        $this->assertEquals(688, $summary['stats']['pending_qty']);

        $item14093 = collect($summary['by_item'])->firstWhere('item_code', '14093-0962');
        $this->assertNotNull($item14093);
        $this->assertEquals(100, $item14093['total_quantity']);
        $this->assertEquals(2, $item14093['pallet_count']);
        $this->assertEquals('sent', $item14093['status']);
    }

    public function test_sap_verification_supports_summary_item_format_and_detail_pallet_format(): void
    {
        $targetDate = '2026-12-01';

        DB::table('wms_pallet_forms')->insert([
            ['pallet_id' => 'PLT-20261201-0002', 'part_no' => '14093-0962', 'prod_date' => $targetDate, 'sap_sync_status' => 1, 'created_at' => '2026-12-01 09:00:00'],
            ['pallet_id' => 'PLT-20261201-0016', 'part_no' => '14093-0962', 'prod_date' => $targetDate, 'sap_sync_status' => 1, 'created_at' => '2026-12-01 09:30:00'],
            ['pallet_id' => 'PLT-20261201-0030', 'part_no' => 'MIXED', 'prod_date' => $targetDate, 'sap_sync_status' => 1, 'created_at' => '2026-12-01 10:00:00'],
        ]);

        DB::table('wms_pallet_form_details')->insert([
            ['pallet_form_id' => 'PLT-20261201-0002', 'part_no' => '14093-0962', 'spk_no' => '26030001', 'qty' => 50, 'warehouse' => 'FG', 'sap_sync_status' => 1],
            ['pallet_form_id' => 'PLT-20261201-0016', 'part_no' => '14093-0962', 'spk_no' => '26030002', 'qty' => 45, 'warehouse' => 'FG', 'sap_sync_status' => 1],
            ['pallet_form_id' => 'PLT-20261201-0016', 'part_no' => '14093-0962', 'spk_no' => '26030003', 'qty' => 5, 'warehouse' => 'FG', 'sap_sync_status' => 1],
            ['pallet_form_id' => 'PLT-20261201-0030', 'part_no' => '27175M660A', 'spk_no' => '26030004', 'qty' => 240, 'warehouse' => 'FG', 'sap_sync_status' => 1],
            ['pallet_form_id' => 'PLT-20261201-0030', 'part_no' => '273SYM650A', 'spk_no' => '26030005', 'qty' => 448, 'warehouse' => 'FG', 'sap_sync_status' => 1],
        ]);

        // Format 1: Summary per Item (# | Posting Date | Item Code | Description | Total QTY | Filter | Warehouse Code)
        $sapSummaryPaste = implode("\n", [
            "#\tPosting Date\tItem Code\tItem/Service Description\tTotal QTY\tFilter\tWarehouse Code",
            "1\t01.12.26\t14093-0962\tCOVER INNER LH (2504)\t100\tFFI\tFG",
            "2\t01.12.26\t27175M660A\tCOVER H/PIPE LHD 5H45\t250.00\tFFI\tFG",
            "3\t01.12.26\tEXTRA-ITEM\tEXTRA SAP ITEM\t30\tFFI\tFG",
        ]);

        $compSummary = Livewire::test(SapDeliveryDailySummary::class, ['date' => $targetDate])
            ->set('viewMode', 'verify')
            ->set('sapRawText', $sapSummaryPaste)
            ->call('runSapVerification');

        $res1 = $compSummary->get('verificationResult');
        $this->assertEquals('item', $res1['match_mode']);
        $this->assertEquals(1, $res1['stats']['match_count']);    // 14093-0962: 100 == 100
        $this->assertEquals(1, $res1['stats']['mismatch_count']); // 27175M660A: 250 vs 240
        $this->assertEquals(1, $res1['stats']['only_mes_count']); // 273SYM650A
        $this->assertEquals(1, $res1['stats']['only_sap_count']); // EXTRA-ITEM

        // Format 2: Detail per Pallet (# | Document Number | Posting Date | Remarks | Item Code | Description | Quantity | Filter | Warehouse Code)
        $sapDetailPaste = implode("\n", [
            "#\tDocument Number\tPosting Date\tRemarks\tItem Code\tItem/Service Description\tQuantity\tFilter\tWarehouse Code",
            "1\t26012369\t01.12.26\tInventory Transfer created from PLT-20261201-0002\t14093-0962\tCOVER INNER LH (2504)\t50\tFFI\tFG",
            "13\t26012392\t01.12.26\tInventory Transfer created from PLT-20261201-0016\t14093-0962\tCOVER INNER LH (2504)\t45\tFFI\tFG",
            "14\t26012392\t01.12.26\tInventory Transfer created from PLT-20261201-0016\t14093-0962\tCOVER INNER LH (2504)\t5\tFFI\tFG",
            "29\t26012415\t01.12.26\tInventory Transfer created from PLT-20261201-0030\t27175M660A\tCOVER H/PIPE LHD 5H45\t240\tFFI\tFG",
            "30\t26012415\t01.12.26\tInventory Transfer created from PLT-20261201-0030\t273SYM650A\tMOTOR FLANGE 5H45\t400\tFFI\tFG",
        ]);

        $compDetail = Livewire::test(SapDeliveryDailySummary::class, ['date' => $targetDate])
            ->set('viewMode', 'verify')
            ->set('sapRawText', $sapDetailPaste)
            ->call('runSapVerification');

        $res2 = $compDetail->get('verificationResult');
        $this->assertEquals('pallet', $res2['match_mode']);
        $this->assertEquals(3, $res2['stats']['match_count']);    // 0002 (50), 0016 (45+5=50), 0030+27175M660A (240)
        $this->assertEquals(1, $res2['stats']['mismatch_count']); // 0030+273SYM650A (400 vs 448)
        $this->assertEquals(0, $res2['stats']['only_mes_count']);
        $this->assertEquals(0, $res2['stats']['only_sap_count']);
    }

    public function test_includes_soft_deleted_shipped_boxes_in_inventory_transfer_summary(): void
    {
        $targetDate = '2026-12-01';

        DB::table('wms_pallet_forms')->insert([
            'pallet_id' => 'PLT-20261201-0104',
            'part_no' => 'R1220910.',
            'prod_date' => $targetDate,
            'box_qty' => 2,
            'total_pallet_qty' => 14,
            'sap_sync_status' => 1,
            'created_at' => '2026-12-01 09:00:00',
        ]);

        // 2 boxes remaining in warehouse (14 pcs) + 14 boxes already shipped out / soft-deleted (98 pcs) = 112 pcs
        DB::table('wms_pallet_form_details')->insert([
            ['pallet_form_id' => 'PLT-20261201-0104', 'part_no' => 'R1220910.', 'spk_no' => '26037184', 'qty' => 14, 'warehouse' => 'FG', 'sap_sync_status' => 1, 'deleted_at' => null],
            ['pallet_form_id' => 'PLT-20261201-0104', 'part_no' => 'R1220910.', 'spk_no' => '26037184', 'qty' => 98, 'warehouse' => 'FG', 'sap_sync_status' => 1, 'deleted_at' => '2026-12-02 10:00:00'],
        ]);

        $sapDetailPaste = implode("\n", [
            "#\tDocument Number\tPosting Date\tRemarks\tItem Code\tItem/Service Description\tQuantity\tFilter\tWarehouse Code",
            "121\t26012516\t01.12.26\tInventory Transfer created from PLT-20261201-0104\tR1220910.\tCOVER MAIN PIPE CENTER FRONT (NEO)\t112\tFFI\tFG",
        ]);

        $component = Livewire::test(SapDeliveryDailySummary::class, ['date' => $targetDate])
            ->set('viewMode', 'verify')
            ->set('sapRawText', $sapDetailPaste)
            ->call('runSapVerification');

        $res = $component->get('verificationResult');
        $this->assertEquals(112, $res['stats']['mes_total_qty']);
        $this->assertEquals(112, $res['stats']['sap_total_qty']);
        $this->assertEquals(1, $res['stats']['match_count']);

        $component->assertSee('sap-sync-monitor-delivery?search=PLT-20261201-0104');
    }

    public function test_sap_sync_monitor_retains_shipped_boxes_and_shows_do_so_and_shipped_time(): void
    {
        DB::table('wms_pallet_forms')->insert([
            'pallet_id' => 'PLT-20261201-0098',
            'part_no' => 'R1220910.',
            'model_name' => 'COVER MAIN PIPE CENTER FRONT (NEO)',
            'prod_date' => '2026-12-01',
            'box_qty' => 0,
            'total_pallet_qty' => 0,
            'sap_sync_status' => 1,
            'sap_sync_at' => '2026-12-02 01:23:29',
            'created_at' => '2026-12-01 08:00:00',
        ]);

        DB::table('wms_pallet_form_details')->insert([
            [
                'pallet_form_id' => 'PLT-20261201-0098',
                'part_no' => 'R1220910.',
                'spk_no' => '26037184',
                'qty' => 56,
                'warehouse' => 'FG',
                'label' => 'LBL-0098-1',
                'sap_sync_status' => 1,
                'deleted_at' => '2026-12-02 10:15:00',
            ],
            [
                'pallet_form_id' => 'PLT-20261201-0098',
                'part_no' => 'R1220910.',
                'spk_no' => '26037184',
                'qty' => 56,
                'warehouse' => 'FG',
                'label' => 'LBL-0098-2',
                'sap_sync_status' => 1,
                'deleted_at' => '2026-12-02 10:15:00',
            ],
        ]);

        DB::table('scanned_data')->insert([
            'doc_num' => '26012599',
            'spk_code' => '26037184',
            'item_code' => 'R1220910.',
            'label' => 'LBL-0098-1',
            'quantity' => 56,
            'created_at' => '2026-12-02 03:15:00',
        ]);

        $component = Livewire::test(SapSyncMonitor::class)
            ->assertSee('PLT-20261201-0098')
            ->assertSee('2 BOXES')
            ->assertDontSee('0 BOXES')
            ->assertSee('Sudah Dikirim Semua')
            ->call('viewDetails', 'PLT-20261201-0098');

        $component->assertSee('112')
            ->assertSee('DO / SO: 26012599')
            ->assertSee('DO/SO: 26012599')
            ->assertSee('Sudah Dikirim');
    }
}
