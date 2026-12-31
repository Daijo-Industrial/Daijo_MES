<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\StoreBoxDetail;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PackagingZebraLabelTest extends TestCase
{
    protected User $user;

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
        (require database_path('migrations/2026_12_22_000007_create_operational_cutoffs_table.php'))->up();

        $role = Role::firstOrCreate(['name' => 'ADMIN']);
        $this->user = User::create([
            'name' => 'Store Admin',
            'email' => 'store@test.com',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
        ]);
    }

    private function createTestSchema(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->unsignedBigInteger('role_id')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('store_box_data', function (Blueprint $table) {
            $table->id();
            $table->string('part_no')->unique();
            $table->string('part_name')->nullable();
            $table->timestamps();
        });

        Schema::create('store_box_details', function (Blueprint $table) {
            $table->id();
            $table->string('part_no');
            $table->integer('label');
            $table->string('status')->default('active');
            $table->string('remark')->nullable();
            $table->timestamps();
        });

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function test_generators_reject_blank_part_numbers_before_creating_master_or_serials(): void
    {
        $this->actingAs($this->user);
        foreach (['generatepackagingbarcode', 'generate.zebra.barcode', 'generate.zebra.barcode40x15', 'generate.zebra.barcode30x20'] as $routeName) {
            foreach ([null, '   ', ' /Nama tanpa Part No'] as $part) {
                $this->postJson(route($routeName), ['partNo' => $part, 'print_quantity' => 1])
                    ->assertUnprocessable()->assertJsonValidationErrors('partNo');
            }
        }
        $this->assertDatabaseCount('store_box_data', 0);
        $this->assertDatabaseCount('store_box_details', 0);
    }

    public function test_total_delete_requires_two_confirmations_and_preserves_scanned_boxes(): void
    {
        Schema::create('barcode_packaging_details', function (Blueprint $table) {
            $table->id();
            $table->string('partNo');
        });
        $unused = \App\Models\StoreBoxData::create(['part_no' => '']);
        $used = \App\Models\StoreBoxData::create(['part_no' => 'BOX-USED']);
        StoreBoxDetail::create(['part_no' => '', 'label' => 1]);
        StoreBoxDetail::create(['part_no' => '', 'label' => 2, 'status' => 'removed']);
        StoreBoxDetail::create(['part_no' => 'BOX-USED', 'label' => 1]);
        \Illuminate\Support\Facades\DB::table('barcode_packaging_details')->insert(['partNo' => 'BOX-USED']);

        $this->actingAs($this->user)->get(route('barcode.box_master.index'))->assertOk()->assertSee('Hapus Total');
        $url = route('barcode.box_master.destroy-total', $unused);
        $this->deleteJson($url, ['confirmation' => "HAPUS TOTAL {$unused->id}"])
            ->assertUnprocessable()->assertJsonValidationErrors('acknowledge');
        $this->deleteJson($url, ['acknowledge' => 1, 'confirmation' => 'HAPUS TOTAL 999'])
            ->assertUnprocessable()->assertJsonValidationErrors('confirmation');
        $this->assertDatabaseCount('store_box_details', 3);

        $this->delete(route('barcode.box_master.destroy-total', $used), [
            'acknowledge' => 1, 'confirmation' => "HAPUS TOTAL {$used->id}",
        ])->assertRedirect()->assertSessionHasErrors('confirmation');

        $this->delete($url, ['acknowledge' => 1, 'confirmation' => "HAPUS TOTAL {$unused->id}"])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseMissing('store_box_data', ['id' => $unused->id]);
        $this->assertDatabaseMissing('store_box_details', ['part_no' => '']);
        $this->assertDatabaseHas('store_box_details', ['part_no' => 'BOX-USED']);
        $this->assertDatabaseCount('barcode_packaging_details', 1);
    }

    public function test_reprint_can_browse_all_labels_and_print_a_range_across_pages(): void
    {
        foreach (range(1, 60) as $label) {
            StoreBoxDetail::create(['part_no' => 'BOX-A', 'label' => $label]);
        }
        StoreBoxDetail::create(['part_no' => 'BOX-B', 'label' => 2]);
        $this->actingAs($this->user)->get(route('barcodeindex', ['page' => 2, 'tab' => 'reprint']))
            ->assertOk()->assertViewHas('recentLabels', fn ($labels) => $labels->total() === 61 && $labels->count() === 11);

        $range = ['reprint_part_no' => 'BOX-A', 'reprint_from' => 2, 'reprint_to' => 55];
        $this->get(route('barcodeindex', $range))
            ->assertOk()->assertSee('Cetak Semua Hasil (54)')
            ->assertViewHas('recentLabels', fn ($labels) => $labels->total() === 54);
        $this->post(route('barcode.reprint'), $range + ['selection' => 'filtered', 'format' => 'zebra30x20'])
            ->assertOk()->assertViewHas('barcodes', fn ($rows) => array_column($rows, 'label') === range(2, 55));

        $ids = StoreBoxDetail::where('part_no', 'BOX-A')->whereIn('label', [2, 4, 7])->pluck('id')->all();
        $this->post(route('barcode.reprint'), ['ids' => $ids, 'format' => 'zebra30x20'])
            ->assertOk()->assertViewHas('barcodes', fn ($rows) => array_column($rows, 'label') === [2, 4, 7]);
        $this->getJson(route('barcodeindex', ['reprint_from' => 30, 'reprint_to' => 10]))
            ->assertUnprocessable()->assertJsonValidationErrors('reprint_to');
    }

    public function test_label_can_be_edited_and_unused_serial_can_be_removed_without_reuse(): void
    {
        Schema::create('barcode_packaging_details', function (Blueprint $table) {
            $table->id();
            $table->string('partNo');
            $table->string('label');
        });

        $used = StoreBoxDetail::create(['part_no' => 'BOX-A', 'label' => 1]);
        $unused = StoreBoxDetail::create(['part_no' => 'BOX-A', 'label' => 2]);
        \Illuminate\Support\Facades\DB::table('barcode_packaging_details')->insert(['partNo' => 'BOX-A', 'label' => '1']);

        $this->actingAs($this->user)
            ->put(route('barcode.box_detail.update', $used), ['status' => 'non-active', 'remark' => "Box retak di sisi 'A'"])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('store_box_details', [
            'id' => $used->id, 'part_no' => 'BOX-A', 'label' => 1, 'status' => 'non-active', 'remark' => "Box retak di sisi 'A'",
        ]);
        $this->delete(route('barcode.box_detail.destroy', $used))->assertRedirect()->assertSessionHas('error');

        $this->delete(route('barcode.box_detail.destroy', $unused))->assertRedirect()->assertSessionHas('success');
        $this->get(route('barcode.box_detail.index', ['label' => 2]))
            ->assertOk()->assertViewHas('details', fn ($labels) => $labels->total() === 0);
        $this->post(route('barcode.reprint'), ['ids' => [$unused->id]])->assertRedirect()->assertSessionHas('error');
        $this->assertFalse(app(\App\Services\PackagingUsageService::class)->allowsLabel('BOX-A', '2'));
        $this->post(route('generate.zebra.barcode30x20'), ['partNo' => 'BOX-A', 'print_quantity' => 1])
            ->assertOk()->assertViewHas('barcodes', fn ($rows) => (int) $rows[0]['label'] === 3);
        $this->assertDatabaseCount('barcode_packaging_details', 1);
    }

    public function test_packaging_zebra_30x20_label_displays_large_label_number_and_wib_time(): void
    {
        $response = $this->actingAs($this->user)->post(route('generate.zebra.barcode30x20'), [
            'partNo' => '601-DAIJO19/BOX PP BOARD t5 410X340X180',
            'print_quantity' => 2,
        ]);

        $response->assertStatus(200);

        // Assert large label number is rendered
        $response->assertSee('label-number');
        $response->assertSee('#1');
        $response->assertSee('#2');

        // Assert part_no and part_name are NOT rendered in the right info column
        $response->assertDontSee('<div class="part-no"', false);
        $response->assertDontSee('<div class="part-name"', false);

        // Assert time is formatted with WIB
        $response->assertSee('WIB');

        // Assert item code is rendered below QR code in qr-col
        $response->assertSee('qr-item-code');
        $response->assertSee('601-DAIJO19');

        // Assert autoFitLabels script is present
        $response->assertSee('autoFitLabels');
    }

    public function test_packaging_zebra_30x20_label_auto_sizes_large_label_numbers(): void
    {
        // Create an existing record so the next label number will be 1027
        StoreBoxDetail::create([
            'part_no' => '601-68921B000P',
            'label' => 1026,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)->post(route('generate.zebra.barcode30x20'), [
            'partNo' => '601-68921B000P/SAMPLE PART',
            'print_quantity' => 2,
        ]);

        $response->assertStatus(200);
        $response->assertSee('#1027');
        $response->assertSee('#1028');
        // Label with 5 characters (#1027) gets optimal proportional pt size (9.8pt)
        $response->assertSee('font-size: 9.8pt');
    }

    public function test_store_box_detail_reprint_button_defaults_to_30x20_format(): void
    {
        $detail = StoreBoxDetail::create([
            'part_no' => '601-68921B000P',
            'label' => 1027,
            'status' => 'active',
        ]);

        $indexResponse = $this->actingAs($this->user)->get(route('barcode.box_detail.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('<input type="hidden" name="format" value="zebra30x20">', false);

        // Test sending reprint request with format zebra30x20
        $reprintResponse = $this->actingAs($this->user)->post(route('barcode.reprint'), [
            'ids' => [$detail->id],
            'format' => 'zebra30x20',
        ]);

        $reprintResponse->assertStatus(200);
        $reprintResponse->assertSee('Zebra / Argox Label 30x20');
        $reprintResponse->assertSee('#1027');
        $reprintResponse->assertSee('601-68921B000P');
    }
}
