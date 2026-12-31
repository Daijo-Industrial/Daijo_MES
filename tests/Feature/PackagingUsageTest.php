<?php

namespace Tests\Feature;

use App\Http\Controllers\BarcodeController;
use App\Models\StoreBoxData;
use App\Models\User;
use App\Services\PackagingUsageService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PackagingUsageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);

        (require database_path('migrations/2026_09_10_000001_create_branches_table.php'))->up();

        Schema::create('store_box_data', function (Blueprint $table) {
            $table->id();
            $table->string('part_no')->unique();
            $table->string('part_name')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_22_000002_add_usage_limit_to_store_box_data.php'))->up();

        Schema::create('barcode_packaging_master', function (Blueprint $table) {
            $table->id();
            $table->string('customer')->nullable();
            $table->string('noDokumen')->nullable();
            $table->string('so_number')->nullable();
            $table->string('tipeBarcode');
            $table->string('location');
        });
        Schema::create('barcode_packaging_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('masterId');
            $table->string('partNo');
            $table->string('label');
            $table->string('position');
            $table->dateTime('scantime');
            $table->string('noDokumen');
        });
    }

    public function test_packaging_requires_in_between_first_and_second_out_across_manual_and_so(): void
    {
        foreach ([
            '2026_12_22_000007_create_operational_cutoffs_table.php',
            '2026_04_02_075100_create_store_box_details_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        Schema::table('barcode_packaging_details', function (Blueprint $table) {
            $table->integer('quantity')->nullable();
            $table->timestamps();
        });
        Schema::create('spk_item_histories', function (Blueprint $table) {
            $table->string('spk_number');
            $table->string('item_code');
        });
        Schema::create('so_datas', function (Blueprint $table) {
            $table->string('doc_num');
            $table->string('item_code');
            $table->integer('quantity');
            $table->integer('packaging_quantity');
        });
        Schema::create('scanned_data', function (Blueprint $table) {
            $table->string('doc_num');
            $table->string('item_code');
            $table->integer('quantity');
        });
        StoreBoxData::create(['part_no' => 'BOX-A']);
        DB::table('spk_item_histories')->insert(['spk_number' => 'SPK-1', 'item_code' => 'ITEM-1']);
        DB::table('so_datas')->insert(['doc_num' => 'SO-1', 'item_code' => 'ITEM-1', 'quantity' => 10, 'packaging_quantity' => 1]);
        DB::table('barcode_packaging_master')->insert([
            ['noDokumen' => 'FIRST-OUT', 'so_number' => null, 'tipeBarcode' => 'out', 'location' => 'Jakarta'],
            ['noDokumen' => 'RETURN-IN', 'so_number' => null, 'tipeBarcode' => 'in', 'location' => 'Karawang'],
            ['noDokumen' => 'SECOND-OUT', 'so_number' => null, 'tipeBarcode' => 'out', 'location' => 'Karawang'],
            ['noDokumen' => 'OUT/SO/SO-1', 'so_number' => 'SO-1', 'tipeBarcode' => 'out', 'location' => 'Karawang'],
        ]);

        $this->actingAs(new User(['name' => 'Packaging Operator']));
        $manual = fn ($document, $position) => $this->post(route('processbarcodeinandout'), [
            'noDokumen' => $document, 'position' => $position, 'partno1' => 'BOX-A', 'label1' => '1', 'scantime1' => '29/12/2026 08:00:00',
        ]);
        $so = fn () => $this->postJson(route('so.scanBarcode'), [
            'so_number' => 'SO-1', 'spk_code' => 'SPK-1', 'warehouse' => 'FG', 'quantity' => 1,
            'label' => '1', 'packaging_name' => 'BOX-A', 'packaging_label' => '1', 'packaging_warehouse' => 'CustomerKarawang',
        ]);

        $manual('FIRST-OUT', 'CustomerJakarta')->assertRedirect();
        $this->assertDatabaseCount('barcode_packaging_details', 1);
        $manual('SECOND-OUT', 'CustomerKarawang')->assertSessionHas('success', fn ($message) => str_contains($message, 'Scan IN dulu'));
        $so()->assertJsonPath('success', false)->assertJsonFragment(['message' => 'Label BOX-A/1 masih OUT. Scan IN dulu sebelum OUT lagi.']);
        $this->assertDatabaseCount('barcode_packaging_details', 1);

        $manual('RETURN-IN', 'Karawang')->assertRedirect();
        $so()->assertJsonPath('success', true);
        $this->assertDatabaseCount('barcode_packaging_details', 3);
        $manual('SECOND-OUT', 'CustomerKarawang')->assertSessionHas('success', fn ($message) => str_contains($message, 'Scan IN dulu'));
        $this->assertDatabaseCount('barcode_packaging_details', 3);
    }

    public function test_packaging_dashboard_counts_completed_customer_cycles_per_box(): void
    {
        (require database_path('migrations/2026_12_22_000007_create_operational_cutoffs_table.php'))->up();
        StoreBoxData::create(['part_no' => 'BOX-A', 'part_name' => 'Box A', 'usage_limit' => 1]);
        StoreBoxData::create(['part_no' => 'BOX-B', 'part_name' => 'Box B']);

        $this->movement('BOX-A', '007', 'Jakarta');
        $this->movement('BOX-A', '007', 'CustomerJakarta', 'Customer A', 'out');
        $this->movement('BOX-A', '007', 'CustomerJakarta', 'Customer A', 'out');
        $this->movement('BOX-A', '007', 'Karawang');
        $this->movement('BOX-A', '007', 'Jakarta');
        $this->movement('BOX-A', '007', 'CustomerJakarta', 'Daijo Karawang', 'out');
        $this->movement('BOX-A', '007', 'Karawang');
        $this->movement('BOX-A', '007', 'CustomerKarawang', 'PT Daijo Jakarta', 'out');
        $this->movement('BOX-A', '007', 'Jakarta');
        $this->movement('BOX-A', '007', 'CustomerJakarta', 'Customer B', 'out');
        $this->movement('BOX-A', '007', 'Karawang');
        $this->movement('BOX-A', '007', 'CustomerKarawang', 'Customer B', 'out');

        $this->movement('BOX-A', '008', 'CustomerKarawang', 'Customer B', 'out');
        $this->movement('BOX-A', '008', 'Jakarta');
        $this->movement('BOX-B', '007', 'Jakarta');
        $this->movement('BOX-A', 'ADJUST', 'CustomerJakarta', 'Customer A', 'out');
        $this->movement('BOX-A', 'ADJUST', 'Jakarta');

        $view = app(BarcodeController::class)->summaryDashboard(app(PackagingUsageService::class));
        $data = $view->getData();
        $positions = $data['latestPositions']->keyBy(fn ($row) => $row->partNo.'/'.$row->label);

        $this->assertSame(2, $positions['BOX-A/007']->usage_count);
        $this->assertSame('over', $positions['BOX-A/007']->usage_status);
        $this->assertSame(1, $positions['BOX-A/008']->usage_count);
        $this->assertSame('at_limit', $positions['BOX-A/008']->usage_status);
        $this->assertSame(0, $positions['BOX-B/007']->usage_count);
        $this->assertSame('unset', $positions['BOX-B/007']->usage_status);
        $this->assertFalse($positions->has('BOX-A/ADJUST'));
        $this->assertSame(1, $data['overLimitCount']);
        $this->assertSame(1, $data['atLimitCount']);
        $this->assertStringContainsString('1 melewati batas', $view->render());
    }

    public function test_cutoff_filters_balance_and_history_by_label_generation_date(): void
    {
        \Illuminate\Support\Facades\Cache::forever('packaging_summary_cutoff_date', '2026-12-17');
        \Illuminate\Support\Facades\Cache::forever('wms_pallet_history_cutoff_date', '2026-12-16');
        (require database_path('migrations/2026_12_22_000007_create_operational_cutoffs_table.php'))->up();
        $this->assertDatabaseHas('operational_cutoffs', ['feature' => 'store_packaging', 'cutoff_date' => '2026-12-17']);
        $this->assertDatabaseHas('operational_cutoffs', ['feature' => 'warehouse_finished_goods', 'cutoff_date' => '2026-12-16']);
        (require database_path('migrations/2026_04_02_075100_create_store_box_details_table.php'))->up();
        StoreBoxData::create(['part_no' => 'BOX-A', 'usage_limit' => 1]);
        foreach ([1 => '2026-12-17 23:59:59', 2 => '2026-12-18 00:00:00', 3 => '2026-12-19 09:00:00'] as $label => $createdAt) {
            DB::table('store_box_details')->insert(['part_no' => 'BOX-A', 'label' => $label, 'created_at' => $createdAt]);
        }
        $this->movement('BOX-A', '1', 'Jakarta');
        $this->movement('BOX-A', '1', 'CustomerJakarta', 'Old Customer', 'out');
        $this->movement('BOX-A', '2', 'CustomerJakarta', 'New Customer', 'out');
        $this->movement('BOX-A', '2', 'Karawang');
        $this->movement('BOX-A', '3', 'CustomerJakarta', 'New Customer', 'out');
        $this->movement('BOX-A', '4', 'Jakarta');

        $controller = app(BarcodeController::class);
        $service = app(PackagingUsageService::class);
        $user = (new \App\Models\User)->forceFill(['is_superuser' => true]);
        $request = fn (array $data) => Request::create('/barcode/summary/cutoff', 'POST', $data)
            ->setUserResolver(fn () => $user);

        $controller->updateSummaryCutoff($request(['cutoff_date' => '2026-12-18']));
        \Illuminate\Support\Facades\Cache::flush();
        $data = $controller->summaryDashboard($service)->getData();
        $this->assertSame('2026-12-18', $data['cutoffDate']);
        $this->assertSame(1, $data['kpi']['total_types']);
        $this->assertSame(2, $data['kpi']['total_physical']);
        $this->assertSame(0, $data['kpi']['total_daijo']);
        $this->assertSame(1, $data['kpi']['total_kiic']);
        $this->assertSame(1, $data['kpi']['total_customer']);
        $this->assertSame(['New Customer'], array_column($data['customerBalances'], 'customer'));
        $this->assertEqualsCanonicalizing(['2', '3'], $data['latestPositions']->pluck('label')->all());
        $this->assertSame(1, $data['atLimitCount']);
        $oldHistory = Request::create('/api/barcode/label-history', 'GET', ['partNo' => 'BOX-A', 'label' => '1']);
        $this->assertSame([], $controller->getLabelHistory($oldHistory, $service)->getData(true));
        $daily = $controller->dailyTransactions(Request::create('/barcode/transactions/daily', 'GET', [
            'date' => '2026-12-18', 'part_no' => 'BOX-A',
        ]), $service)->getData();
        $this->assertSame(3, $daily['transactions']->total());
        $this->assertSame(1, $daily['counts']->get('in')->boxes);
        $this->assertSame(2, $daily['counts']->get('out')->boxes);

        $this->assertFalse($service->allowsLabel('BOX-A', '1'));
        $this->assertFalse($service->allowsLabel('BOX-A', '4'));
        $this->assertTrue($service->allowsLabel('BOX-A', '2'));
        $generatedHistory = app(\App\Livewire\BarcodeHistory::class)->getRecordsProperty();
        $this->assertEqualsCanonicalizing([2, 3], $generatedHistory->pluck('label')->all());
        $this->assertCount(2, $controller->indexBarcode(Request::create('/indexbarcode'))->getData()['recentLabels']);
        $oldId = DB::table('store_box_details')->where('label', 1)->value('id');
        $controller->reprintBarcode(Request::create('/barcode/reprint', 'POST', ['ids' => [$oldId]]));
        $this->assertSame('Label yang dipilih tidak tersedia untuk cetak ulang.', session('error'));
        $this->assertSame(3, \App\Models\BarcodePackagingMaster::withVisibleDetails()->count());

        $controller->updateSummaryCutoff($request(['cutoff_date' => null]));
        $this->assertDatabaseMissing('operational_cutoffs', ['feature' => 'store_packaging']);
        $this->assertDatabaseHas('operational_cutoffs', ['feature' => 'warehouse_finished_goods', 'cutoff_date' => '2026-12-16']);
        $this->assertSame(4, $controller->summaryDashboard($service)->getData()['kpi']['total_physical']);
        $this->assertCount(2, $controller->getLabelHistory($oldHistory, $service)->getData(true));
        $this->assertTrue($service->allowsLabel('BOX-A', '1'));
    }

    public function test_daily_transactions_filters_box_scans_using_wib_boundaries(): void
    {
        (require database_path('migrations/2026_12_22_000007_create_operational_cutoffs_table.php'))->up();
        config(['app.timezone' => 'UTC']);
        StoreBoxData::create(['part_no' => 'BOX-A', 'part_name' => 'Box Test']);
        $this->movement('BOX-A', '1', 'Jakarta');
        $this->movement('BOX-A', '2', 'CustomerKarawang', 'Customer A', 'out');
        $this->movement('BOX-A', '3', 'CustomerKarawang', 'Customer A', 'out');
        $this->movement('BOX-B', '4', 'Jakarta');
        $this->movement('BOX-A', 'ADJUST', 'Jakarta');

        DB::table('barcode_packaging_master')->whereIn('id', [2, 3])->update(['so_number' => '26001', 'location' => 'Karawang']);
        DB::table('barcode_packaging_details')->where('id', 2)->update(['scantime' => '2026-12-17 17:00:00']);
        DB::table('barcode_packaging_details')->where('id', 3)->update(['scantime' => '2026-12-18 17:00:00']);
        $controller = app(BarcodeController::class);
        $service = app(PackagingUsageService::class);
        $request = fn (array $filters) => Request::create('/barcode/transactions/daily', 'GET', $filters);

        $all = $controller->dailyTransactions($request(['date' => '2026-12-18']), $service)->getData();
        $this->assertSame(2, $all['counts']->get('in')->boxes);
        $this->assertSame(1, $all['counts']->get('out')->documents);

        $view = $controller->dailyTransactions($request([
            'date' => '2026-12-18', 'part_no' => 'BOX-A', 'type' => 'out', 'location' => 'karawang',
        ]), $service);
        $data = $view->getData();
        $this->assertSame(['2'], $data['transactions']->pluck('label')->all());
        $html = $view->with('errors', new \Illuminate\Support\ViewErrorBag)->render();
        $this->assertStringContainsString('00:00:00', $html);
        $this->assertStringContainsString('Box Test', $html);
        $this->assertSame('/barcode/transactions/daily', route('barcode.transactions.daily', [], false));
    }

    public function test_packaging_customer_management_lists_and_searches_dropdown_names(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        DB::table('customers')->insert([['name' => 'TVS'], ['name' => 'HMAI'], ['name' => 'HMAI KARAWANG']]);

        $controller = app(BarcodeController::class);
        $all = $controller->addCustomer(Request::create('/add-customer'))->getData()['customers'];
        $this->assertSame(['HMAI', 'HMAI KARAWANG', 'TVS'], $all->pluck('name')->all());

        $view = $controller->addCustomer(Request::create('/add-customer', 'GET', ['search' => 'HMAI']));
        $this->assertSame(['HMAI', 'HMAI KARAWANG'], $view->getData()['customers']->pluck('name')->all());
        $html = $view->with('errors', new \Illuminate\Support\ViewErrorBag)->render();
        $this->assertStringContainsString('Customer Packaging', $html);
        $this->assertStringContainsString(route('inandout.index'), $html);
        $this->assertStringNotContainsString('TVS', $html);
    }

    public function test_master_box_validates_persists_and_clears_the_usage_limit(): void
    {
        $controller = app(BarcodeController::class);
        $request = fn (array $data) => Request::create('/barcode/box-master', 'POST', $data);
        $controller->storeStoreBoxData($request(['part_no' => 'BOX-A', 'usage_limit' => '25']));
        $box = StoreBoxData::firstOrFail();
        $this->assertSame(25, $box->usage_limit);

        try {
            $controller->updateStoreBoxData($request(['part_no' => 'BOX-A', 'usage_limit' => '0']), $box->id);
            $this->fail('Batas nol seharusnya ditolak.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('usage_limit', $error->errors());
        }

        $controller->updateStoreBoxData($request(['part_no' => 'BOX-A', 'usage_limit' => null]), $box->id);
        $this->assertNull($box->fresh()->usage_limit);
    }

    private function movement(string $part, string $label, string $position, string $customer = 'Daijo Jakarta', string $direction = 'in'): void
    {
        $id = DB::table('barcode_packaging_master')->insertGetId([
            'customer' => $customer,
            'tipeBarcode' => $direction,
            'location' => 'Jakarta',
        ]);
        DB::table('barcode_packaging_details')->insert([
            'masterId' => $id,
            'partNo' => $part,
            'label' => $label,
            'position' => $position,
            'scantime' => '2026-12-18 16:20:00',
            'noDokumen' => 'PACK-'.$id,
        ]);
    }
}
