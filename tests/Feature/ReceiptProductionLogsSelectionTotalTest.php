<?php

namespace Tests\Feature;

use App\Livewire\ReceiptProductionLogs;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ReceiptProductionLogsSelectionTotalTest extends TestCase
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

        Schema::create('production_summary', function (Blueprint $table) {
            $table->id();
            $table->string('spk_code');
            $table->integer('total_quantity');
            $table->string('warehouse');
            $table->string('label')->nullable();
            $table->date('created_date');
            $table->integer('sap_sent')->default(0);
            $table->timestamp('sap_sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_failing_waiting_receipts_includes_today_and_preserves_active_transfers(): void
    {
        $today = now('Asia/Jakarta');
        foreach ([
            ['OLD-NEW', 'FFI', $today->copy()->subDay(), 0],
            ['OLD-ACTIVE', 'FFI', $today->copy()->subDay(), 2],
            ['OLD-SENT', 'FFI', $today->copy()->subDay(), 1],
            ['TODAY-NEW', 'FFI', $today, 0],
            ['OTHER-WAREHOUSE', 'FG', $today->copy()->subDay(), 0],
        ] as [$spk, $warehouse, $date, $status]) {
            DB::table('production_summary')->insert([
                'spk_code' => $spk,
                'warehouse' => $warehouse,
                'created_date' => $date->toDateString(),
                'sap_sent' => $status,
                'total_quantity' => 1,
            ]);
        }

        (new ReceiptProductionLogs)->failAllWaitingReceipts();

        $this->assertSame([
            'OLD-NEW' => 3,
            'OLD-ACTIVE' => 2,
            'OLD-SENT' => 1,
            'TODAY-NEW' => 3,
            'OTHER-WAREHOUSE' => 0,
        ], DB::table('production_summary')->orderBy('id')->pluck('sap_sent', 'spk_code')->all());
    }

    public function test_poll_refreshes_cached_processing_status_after_receipt_is_sent(): void
    {
        $today = now('Asia/Jakarta')->toDateString();
        $id = DB::table('production_summary')->insertGetId([
            'spk_code' => 'SPK-POLL',
            'warehouse' => 'FFI',
            'created_date' => $today,
            'sap_sent' => 2,
            'total_quantity' => 10,
        ]);

        $monitor = new ReceiptProductionLogs;
        $monitor->mount();
        $before = $monitor->getStatsProperty();
        $this->assertSame(1, (int) $before['processing']);

        DB::table('production_summary')->where('id', $id)->update(['sap_sent' => 1]);
        $monitor->pollReceiptStatus(hash('sha256', serialize($before)));

        $after = $monitor->getStatsProperty();
        $this->assertSame(0, (int) $after['processing']);
        $this->assertSame(1, (int) $after['sent']);
    }

    public function test_selected_spk_calculates_total_quantity_in_real_time(): void
    {
        $today = now()->timezone('Asia/Jakarta')->format('Y-m-d');

        $id1 = DB::table('production_summary')->insertGetId([
            'spk_code' => 'SPK-001',
            'total_quantity' => 120,
            'warehouse' => 'FFI',
            'label' => 'L1',
            'created_date' => $today,
            'sap_sent' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $id2 = DB::table('production_summary')->insertGetId([
            'spk_code' => 'SPK-002',
            'total_quantity' => 380,
            'warehouse' => 'FFI',
            'label' => 'L2',
            'created_date' => $today,
            'sap_sent' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $id3 = DB::table('production_summary')->insertGetId([
            'spk_code' => 'SPK-003',
            'total_quantity' => 500,
            'warehouse' => 'FFI',
            'label' => 'L3',
            'created_date' => $today,
            'sap_sent' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Livewire::test(ReceiptProductionLogs::class)
            ->assertSet('selectedSummary.count', 0)
            ->assertSet('selectedSummary.total_qty', 0)
            // Select SPK 1 and SPK 2 -> 120 + 380 = 500 pcs
            ->set('selectedLogs', [(string) $id1, (string) $id2])
            ->assertSet('selectedSummary.count', 2)
            ->assertSet('selectedSummary.total_qty', 500)
            ->assertSee('2')
            ->assertSee('500 pcs')
            ->assertSee('Total Akan Dikirim:')
            // Add SPK 3 -> 500 + 500 = 1,000 pcs
            ->set('selectedLogs', [(string) $id1, (string) $id2, (string) $id3])
            ->assertSet('selectedSummary.count', 3)
            ->assertSet('selectedSummary.total_qty', 1000)
            ->assertSee('1,000 pcs')
            // Deselect all
            ->set('selectedLogs', [])
            ->assertSet('selectedSummary.count', 0)
            ->assertSet('selectedSummary.total_qty', 0);
    }
}
