<?php

namespace Tests\Feature;

use App\Http\Controllers\BarcodeController;
use App\Models\StoreBoxData;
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
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);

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

    public function test_packaging_dashboard_counts_completed_customer_cycles_per_box(): void
    {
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
