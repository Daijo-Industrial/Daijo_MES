<?php

namespace Tests\Feature;

use App\Models\DailyItemCode;
use App\Models\HourlyRemark;
use App\Models\OperatorUser;
use App\Models\ProductionNgDetail;
use App\Models\ProductionNgType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminOperatorManualHourlyRemarksTest extends TestCase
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
        Schema::create('roles', function ($table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('users', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->foreignId('role_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('daily_item_codes', function ($table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('item_code')->nullable();
            $table->integer('shift')->nullable();
            $table->integer('quantity')->default(0);
            $table->integer('actual_quantity')->default(0);
            $table->integer('final_quantity')->nullable();
            $table->integer('loss_package_quantity')->nullable();
            $table->date('schedule_date')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('temporal_cycle_time')->nullable();
            $table->integer('temporal_cavity')->nullable();
            $table->string('remark')->nullable();
            $table->boolean('is_done')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('machine_jobs', function ($table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('item_code')->nullable();
            $table->integer('shift')->nullable();
            $table->string('employee_name')->nullable();
            $table->unsignedBigInteger('dic_id')->nullable();
            $table->timestamps();
        });

        Schema::create('hourly_remarks', function ($table) {
            $table->id();
            $table->foreignId('dic_id');
            $table->time('start_time');
            $table->time('end_time');
            $table->integer('target')->default(0);
            $table->integer('actual')->default(0);
            $table->integer('actual_production')->nullable();
            $table->integer('NG')->nullable();
            $table->text('remark')->nullable();
            $table->boolean('is_achieve')->default(0);
            $table->string('pic');
            $table->string('pic_2')->nullable();
            $table->string('pic_3')->nullable();
            $table->timestamps();
        });

        Schema::create('production_scanned_data', function ($table) {
            $table->id();
            $table->foreignId('dic_id');
            $table->string('spk_code')->nullable();
            $table->string('item_code')->nullable();
            $table->string('warehouse')->nullable();
            $table->integer('quantity')->default(0);
            $table->string('label')->nullable();
            $table->string('user')->nullable();
            $table->boolean('processed')->default(false);
            $table->timestamps();
            $table->unsignedBigInteger('summary_id')->nullable();
        });

        Schema::create('operator_user', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('password')->default('123');
            $table->string('profile_picture')->nullable();
            $table->string('department')->nullable();
            $table->string('position')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sap_inventory_fg', function ($table) {
            $table->id();
            $table->string('item_code')->nullable();
            $table->float('cycle_time')->nullable();
            $table->timestamps();
        });

        Schema::create('master_list_items', function ($table) {
            $table->id();
            $table->string('item_code')->nullable();
            $table->string('item_name')->nullable();
            $table->string('pair')->nullable();
            $table->decimal('cycle_time', 8, 2)->nullable();
            $table->integer('cavity')->nullable();
            $table->timestamps();
        });

        Schema::create('branches', function ($table) {
            $table->id();
            $table->string('name')->nullable();
            $table->timestamps();
        });

        Schema::create('production_ng_types', function ($table) {
            $table->id();
            $table->string('ng_type');
            $table->timestamps();
        });

        Schema::create('production_ng_details', function ($table) {
            $table->id();
            $table->integer('hourly_remark_id');
            $table->integer('ng_type_id');
            $table->integer('ng_quantity');
            $table->string('ng_remarks')->nullable();
            $table->timestamps();
        });
    }

    public function test_adminoperator_view_renders_successfully_for_operator(): void
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);
        $user = User::create([
            'name' => 'Mesin 0850D',
            'email' => '0850d@daijo.co.id',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'role_id' => $role->id,
        ]);
        $this->actingAs($user);

        OperatorUser::create(['name' => 'Siti Aminah', 'position' => 'Operator']);
        OperatorUser::create(['name' => 'Budi Santoso', 'position' => 'Operator']);

        DailyItemCode::create([
            'user_id' => $user->id,
            'item_code' => '401-84796-17AA0',
            'shift' => 3,
            'start_date' => Carbon::yesterday()->toDateString(),
            'end_date' => Carbon::today()->toDateString(),
            'start_time' => '23:30',
            'end_time' => '07:30',
            'quantity' => 800,
        ]);

        $response = $this->get(route('adminoperator'));

        $response->assertStatus(200);
        $response->assertSee('Jadwal Produksi Operator');
        $response->assertSee('401-84796-17AA0');
        $response->assertSee('Shift 3');
        $response->assertSee('Tambah Data Jam Manual');
        $response->assertSee('Generate Semua Jam Shift 3');
    }

    public function test_operator_can_create_manual_hourly_remark_without_scan(): void
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);
        $user = User::create([
            'name' => 'Mesin 0850D',
            'email' => '0850d@daijo.co.id',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'role_id' => $role->id,
        ]);
        $this->actingAs($user);

        $dic = DailyItemCode::create([
            'user_id' => $user->id,
            'item_code' => '401-84796-17AA0',
            'shift' => 3,
            'temporal_cycle_time' => '30', // target 120
            'start_date' => Carbon::yesterday()->toDateString(),
        ]);

        $response = $this->post(route('hourly-remarks.store'), [
            'dic_id' => $dic->id,
            'start_time' => '23:30',
            'end_time' => '00:30',
            'actual_production' => 110,
            'target' => 120,
            'pic' => 'Siti Aminah',
            'remark' => 'Produksi shift 3 manual susulan',
            'NG' => 2,
        ]);

        $response->assertRedirect();

        $created = HourlyRemark::where('dic_id', $dic->id)
            ->where('start_time', '23:30:00')
            ->first();

        $this->assertNotNull($created);
        $this->assertEquals('23:30:00', $created->start_time);
        $this->assertEquals('00:30:00', $created->end_time);
        $this->assertEquals(110, $created->actual_production);
        $this->assertEquals(0, $created->actual); // tanpa scan
        $this->assertEquals(120, $created->target);
        $this->assertEquals('Siti Aminah', $created->pic);
        $this->assertEquals('Produksi shift 3 manual susulan', $created->remark);
        $this->assertEquals(2, $created->NG);
    }

    public function test_operator_can_generate_all_8_slots_for_shift_3_at_once(): void
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);
        $user = User::create([
            'name' => 'Mesin 0850D',
            'email' => '0850d@daijo.co.id',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'role_id' => $role->id,
        ]);
        $this->actingAs($user);

        $dic = DailyItemCode::create([
            'user_id' => $user->id,
            'item_code' => '401-84796-17AA0',
            'shift' => 3,
            'temporal_cycle_time' => '30', // target 120
            'start_date' => Carbon::yesterday()->toDateString(),
        ]);

        $response = $this->postJson(route('adminoperator.generate-shift-remarks'), [
            'dic_id' => $dic->id,
            'pic' => 'Budi Santoso',
            'remark' => 'Input Shift 3 Susulan',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'created_count' => 8,
        ]);

        $this->assertCount(8, HourlyRemark::where('dic_id', $dic->id)->get());

        $firstSlot = HourlyRemark::where('dic_id', $dic->id)->where('start_time', '23:30:00')->first();
        $this->assertNotNull($firstSlot);
        $this->assertEquals('00:30:00', $firstSlot->end_time);
        $this->assertEquals('Budi Santoso', $firstSlot->pic);
        $this->assertEquals(120, $firstSlot->target);
        $this->assertEquals(0, $firstSlot->actual);

        $lastSlot = HourlyRemark::where('dic_id', $dic->id)->where('start_time', '06:30:00')->first();
        $this->assertNotNull($lastSlot);
        $this->assertEquals('07:30:00', $lastSlot->end_time);
    }

    public function test_create_daily_item_from_admin_can_auto_generate_slots(): void
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);
        $user = User::create([
            'name' => 'Mesin 0850D',
            'email' => '0850d@daijo.co.id',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'role_id' => $role->id,
        ]);
        $this->actingAs($user);

        $response = $this->post(route('dicadmin.store'), [
            'user_id' => $user->id,
            'item_code' => '401-84796-17AA0',
            'shift' => 3,
            'start_schedule_date' => Carbon::yesterday()->toDateString(),
            'end_schedule_date' => Carbon::today()->toDateString(),
            'start_time' => '23:30',
            'end_time' => '07:30',
            'quantity' => 800,
            'auto_generate_slots' => true,
            'pic' => 'Haerul Anwar',
        ]);

        $response->assertRedirect();

        $dic = DailyItemCode::where('item_code', '401-84796-17AA0')->where('shift', 3)->first();
        $this->assertNotNull($dic);

        // 8 hourly remarks harus otomatis terbuat
        $this->assertCount(8, HourlyRemark::where('dic_id', $dic->id)->get());
    }

    public function test_existing_activedic_store_from_operator_dashboard_remains_backward_compatible(): void
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);
        $user = User::create([
            'name' => 'Mesin 0850D',
            'email' => '0850d@daijo.co.id',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'role_id' => $role->id,
        ]);
        $this->actingAs($user);

        $dic = DailyItemCode::create([
            'user_id' => $user->id,
            'item_code' => 'LEGACY-PART',
            'shift' => 1,
            'temporal_cycle_time' => '60',
        ]);

        $response = $this->postJson(route('hourly-remarks.store'), [
            'start_time' => '07:30',
            'activedic' => json_encode(['id' => $dic->id, 'item_code' => 'LEGACY-PART']),
            'nik' => 'Operator Legacy',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $created = HourlyRemark::where('dic_id', $dic->id)->where('start_time', '07:30:00')->first();
        $this->assertNotNull($created);
        $this->assertEquals('Operator Legacy', $created->pic);
    }

    public function test_target_automatically_multiplies_by_pair_or_cavity(): void
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);
        $user = User::create([
            'name' => 'Mesin 0850D',
            'email' => '0850d@daijo.co.id',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'role_id' => $role->id,
        ]);
        $this->actingAs($user);

        // Master item with pair
        \App\Models\MasterListItem::create([
            'item_code' => '401-7405A825',
            'item_name' => 'PROTECTOR LH (SEMI)',
            'pair' => '401-7405A826',
            'cavity' => 1,
        ]);

        $dic = DailyItemCode::create([
            'user_id' => $user->id,
            'item_code' => '401-7405A825',
            'shift' => 3,
            'temporal_cycle_time' => '50', // 3600 / 50 = 72. With pair -> 144!
            'start_date' => Carbon::yesterday()->toDateString(),
        ]);

        $response = $this->post(route('hourly-remarks.store'), [
            'dic_id' => $dic->id,
            'start_time' => '06:30',
            'end_time' => '07:30',
            'actual_production' => 144,
            'pic' => 'U Fahmi Palahudin',
        ]);

        $response->assertRedirect();

        $slot = HourlyRemark::where('dic_id', $dic->id)->where('start_time', '06:30:00')->first();
        $this->assertNotNull($slot);
        // Target harus 144 (72 * 2 karena pair), bukan 72!
        $this->assertEquals(144, $slot->target);
        $this->assertEquals(1, $slot->is_achieve);
    }

    public function test_update_remark_can_update_target_and_is_achieve(): void
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);
        $user = User::create([
            'name' => 'Mesin 0850D',
            'email' => '0850d@daijo.co.id',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'role_id' => $role->id,
        ]);
        $this->actingAs($user);

        $dic = DailyItemCode::create([
            'user_id' => $user->id,
            'item_code' => '401-TEST',
            'shift' => 3,
        ]);

        $slot = HourlyRemark::create([
            'dic_id' => $dic->id,
            'start_time' => '06:30:00',
            'end_time' => '07:30:00',
            'target' => 72,
            'actual_production' => 144,
            'pic' => 'Operator A',
        ]);

        $response = $this->postJson("/hourly-remarks/{$slot->id}/update-remark", [
            'target' => 144,
            'actual_production' => 144,
            'remark' => 'Fixed target to 144',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $slot->refresh();
        $this->assertEquals(144, $slot->target);
        $this->assertEquals('Fixed target to 144', $slot->remark);
        $this->assertEquals(1, $slot->is_achieve);
    }

    public function test_admin_operator_can_create_daily_item_with_cycle_time_and_cavity(): void
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);
        $user = User::create([
            'name' => 'Mesin 0850D',
            'email' => '0850d@daijo.co.id',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'role_id' => $role->id,
        ]);
        $this->actingAs($user);

        $response = $this->post(route('dicadmin.store'), [
            'user_id' => $user->id,
            'item_code' => '401-7405A825',
            'shift' => 3,
            'start_schedule_date' => Carbon::today()->toDateString(),
            'end_schedule_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '23:30',
            'end_time' => '07:30',
            'quantity' => 1000,
            'temporal_cycle_time' => 50,
            'temporal_cavity' => 2,
            'auto_generate_slots' => 1,
            'pic' => 'U Fahmi Palahudin',
        ]);

        $response->assertRedirect();

        $dic = DailyItemCode::where('item_code', '401-7405A825')->where('shift', 3)->first();
        $this->assertNotNull($dic);
        $this->assertEquals(50, $dic->temporal_cycle_time);
        $this->assertEquals(2, $dic->temporal_cavity);

        // 8 slot jam harus otomatis terbuat dengan target = 144 (3600 / 50 * 2)
        $remarks = HourlyRemark::where('dic_id', $dic->id)->get();
        $this->assertCount(8, $remarks);
        foreach ($remarks as $remark) {
            $this->assertEquals(144, $remark->target);
        }
    }

    public function test_admin_operator_can_update_cycle_time_and_cavity_and_recalculate_targets(): void
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);
        $user = User::create([
            'name' => 'Mesin 0850D',
            'email' => '0850d@daijo.co.id',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'role_id' => $role->id,
        ]);
        $this->actingAs($user);

        $dic = DailyItemCode::create([
            'user_id' => $user->id,
            'item_code' => '401-TEST-ITEM',
            'shift' => 1,
            'temporal_cycle_time' => 60,
            'temporal_cavity' => 1,
        ]);

        $remark1 = HourlyRemark::create([
            'dic_id' => $dic->id,
            'start_time' => '07:30:00',
            'end_time' => '08:30:00',
            'target' => 60, // 3600 / 60 * 1
            'actual_production' => 120,
            'pic' => 'Operator A',
        ]);

        // Update cycle time jadi 50 dan cavity jadi 2 -> Target harus jadi 144 (3600 / 50 * 2)
        $response = $this->put(route('daily-item-codes.updateCycleTimeCavity', $dic->id), [
            'temporal_cycle_time' => 50,
            'temporal_cavity' => 2,
        ]);

        $response->assertRedirect();

        $dic->refresh();
        $this->assertEquals(50, $dic->temporal_cycle_time);
        $this->assertEquals(2, $dic->temporal_cavity);

        $remark1->refresh();
        $this->assertEquals(144, $remark1->target);
    }

    public function test_updating_cavity_to_one_on_paired_item_produces_single_cavity_target(): void
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);
        $user = User::create([
            'name' => 'Mesin 0850D',
            'email' => 'mesin_paired@daijo.co.id',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
        ]);
        $this->actingAs($user);

        $dic = DailyItemCode::create([
            'user_id' => $user->id,
            'item_code' => '401-62040-C000P',
            'shift' => 1,
            'temporal_cycle_time' => 95,
            'temporal_cavity' => 2,
        ]);

        $remark = HourlyRemark::create([
            'dic_id' => $dic->id,
            'start_time' => '07:30:00',
            'end_time' => '08:30:00',
            'target' => 74,
            'actual_production' => 37,
            'pic' => 'Egi Gustian',
        ]);

        // When user changes cavity to 1:
        $response = $this->put(route('daily-item-codes.updateCycleTimeCavity', $dic->id), [
            'temporal_cycle_time' => 95,
            'temporal_cavity' => 1,
        ]);

        $response->assertRedirect();

        $dic->refresh();
        $this->assertEquals(1, $dic->temporal_cavity);
        $this->assertEquals(1, $dic->effective_cavity);

        $remark->refresh();
        $this->assertEquals(37, $remark->target);
        $this->assertEquals(1, $remark->is_achieve);
    }

    public function test_adminoperator_can_fetch_ng_details_and_render_ng_column(): void
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);
        $user = User::create([
            'name' => 'Mesin 0850D',
            'email' => 'mesin_ng@daijo.co.id',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
        ]);
        $this->actingAs($user);

        $ngType = ProductionNgType::create(['ng_type' => 'GASMARK']);
        $dic = DailyItemCode::create([
            'user_id' => $user->id,
            'item_code' => '401-62040-C000P',
            'shift' => 1,
            'start_date' => Carbon::today()->toDateString(),
        ]);

        $remark = HourlyRemark::create([
            'dic_id' => $dic->id,
            'start_time' => '07:30:00',
            'end_time' => '08:30:00',
            'target' => 100,
            'actual_production' => 95,
            'NG' => 5,
            'pic' => 'Egi Gustian',
        ]);

        ProductionNgDetail::create([
            'hourly_remark_id' => $remark->id,
            'ng_type_id' => $ngType->id,
            'ng_quantity' => 5,
            'ng_remarks' => 'Gasmark di bagian bawah',
        ]);

        // 1. Check view renders NG column and badges
        $viewResponse = $this->get(route('adminoperator'));
        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('GASMARK: 5');
        $viewResponse->assertSee('Kelola NG');

        // 2. Fetch JSON ng details
        $jsonResponse = $this->getJson("/hourly-remark/{$remark->id}/ng-details");
        $jsonResponse->assertStatus(200);
        $jsonResponse->assertJson([
            'success' => true,
            'hourly_remark_id' => $remark->id,
            'total_ng' => 5,
        ]);
        $this->assertCount(1, $jsonResponse->json('ng_details'));
        $this->assertEquals('GASMARK', $jsonResponse->json('ng_details.0.ng_type_name'));
    }

    public function test_operator_can_add_edit_and_delete_ng_detail(): void
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);
        $user = User::create([
            'name' => 'Mesin 0850D',
            'email' => 'operator_ng_crud@daijo.co.id',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
        ]);
        $this->actingAs($user);

        $type1 = ProductionNgType::create(['ng_type' => 'BLACKDOT']);
        $type2 = ProductionNgType::create(['ng_type' => 'SHORTMOULD']);

        $dic = DailyItemCode::create([
            'user_id' => $user->id,
            'item_code' => '401-62040-C000P',
            'shift' => 1,
            'start_date' => Carbon::today()->toDateString(),
        ]);

        $remark = HourlyRemark::create([
            'dic_id' => $dic->id,
            'start_time' => '07:30:00',
            'end_time' => '08:30:00',
            'target' => 100,
            'actual_production' => 90,
            'NG' => 0,
            'pic' => 'Egi Gustian',
        ]);

        // 1. ADD NG
        $addRes = $this->postJson("/hourly-remark/{$remark->id}/add-ng", [
            'ng_type_id' => $type1->id,
            'ng_quantity' => 4,
            'ng_remarks' => 'Titik hitam',
        ]);
        $addRes->assertStatus(200);
        $addRes->assertJson(['success' => true, 'total_ng' => 4]);

        $remark->refresh();
        $this->assertEquals(4, $remark->NG);
        $this->assertDatabaseHas('production_ng_details', [
            'hourly_remark_id' => $remark->id,
            'ng_type_id' => $type1->id,
            'ng_quantity' => 4,
        ]);

        $ngDetail = ProductionNgDetail::where('hourly_remark_id', $remark->id)->first();

        // 2. EDIT NG
        $updateRes = $this->putJson("/ng-detail/{$ngDetail->id}", [
            'ng_type_id' => $type2->id,
            'ng_quantity' => 7,
            'ng_remarks' => 'Diubah jadi shortmould',
        ]);
        $updateRes->assertStatus(200);
        $updateRes->assertJson(['success' => true, 'total_ng' => 7]);

        $remark->refresh();
        $this->assertEquals(7, $remark->NG);
        $this->assertDatabaseHas('production_ng_details', [
            'id' => $ngDetail->id,
            'ng_type_id' => $type2->id,
            'ng_quantity' => 7,
        ]);

        // 3. DELETE NG
        $deleteRes = $this->deleteJson("/ng-detail/{$ngDetail->id}");
        $deleteRes->assertStatus(200);
        $deleteRes->assertJson(['success' => true, 'total_ng' => 0]);

        $remark->refresh();
        $this->assertEquals(0, $remark->NG);
        $this->assertDatabaseMissing('production_ng_details', [
            'id' => $ngDetail->id,
        ]);
    }

    public function test_admin_user_can_access_adminoperator_and_switch_machine(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'ADMIN']);
        $opRole = Role::firstOrCreate(['name' => 'OPERATOR']);

        $admin = User::create([
            'name' => 'Administrator',
            'email' => 'admin_user@daijo.co.id',
            'password' => bcrypt('password'),
            'role_id' => $adminRole->id,
        ]);

        $machine1 = User::create([
            'name' => '0850B',
            'email' => '0850b@daijo.co.id',
            'password' => bcrypt('password'),
            'role_id' => $opRole->id,
        ]);

        $machine2 = User::create([
            'name' => '0850D',
            'email' => '0850d_machine@daijo.co.id',
            'password' => bcrypt('password'),
            'role_id' => $opRole->id,
        ]);

        DailyItemCode::create([
            'user_id' => $machine2->id,
            'item_code' => 'ITEM-0850D-TEST',
            'shift' => 1,
            'start_date' => Carbon::today()->toDateString(),
        ]);

        $this->actingAs($admin);

        // Access without param defaults to first operator or machine
        $res = $this->get(route('adminoperator'));
        $res->assertStatus(200);

        // Access with ?user_id for machine2
        $resMachine2 = $this->get(route('adminoperator', ['user_id' => $machine2->id]));
        $resMachine2->assertStatus(200);
        $resMachine2->assertSee('ITEM-0850D-TEST');
        $resMachine2->assertSee('openEditItemCodeModal');
        $resMachine2->assertSee('editItemCodeModal');
    }

    public function test_admin_or_operator_can_update_item_code_of_daily_item_code(): void
    {
        $opRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $operator = User::create([
            'name' => 'Operator Machine 1',
            'email' => 'op_machine1@daijo.co.id',
            'password' => bcrypt('password'),
            'role_id' => $opRole->id,
        ]);

        $daily = DailyItemCode::create([
            'user_id' => $operator->id,
            'item_code' => 'ITEM-OLD-01',
            'shift' => 1,
            'start_date' => Carbon::today()->toDateString(),
            'temporal_cycle_time' => 60,
            'temporal_cavity' => 1,
        ]);

        $remark = HourlyRemark::create([
            'dic_id' => $daily->id,
            'start_time' => '07:30:00',
            'end_time' => '08:30:00',
            'target' => 60,
            'actual' => 0,
            'actual_production' => 0,
            'pic' => 'Budi',
        ]);

        \App\Models\ProductionScannedData::create([
            'dic_id' => $daily->id,
            'item_code' => 'ITEM-OLD-01',
            'spk_code' => 'SPK-TEST-1',
            'quantity' => 10,
            'processed' => false,
        ]);

        \App\Models\MasterListItem::create([
            'item_code' => 'ITEM-NEW-02',
            'item_name' => 'Cover Bracket RH',
            'cycle_time' => 40.0,
            'cavity' => 2,
        ]);

        $this->actingAs($operator);

        $response = $this->put(route('adminoperator.dailyitemcodes.update-item-code', $daily->id), [
            'item_code' => 'ITEM-NEW-02',
            'shift' => 3,
            'sync_cycle_time' => 1,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('message');

        $daily->refresh();
        $this->assertEquals('ITEM-NEW-02', $daily->item_code);
        $this->assertEquals(3, $daily->shift);
        $this->assertSame('23:30:00', $daily->start_time);
        $this->assertSame('07:30:00', $daily->end_time);
        $this->assertSame(Carbon::parse($daily->start_date)->addDay()->toDateString(), (string) $daily->end_date);
        $this->assertEquals(40.0, (float) $daily->temporal_cycle_time);
        $this->assertEquals(2, $daily->temporal_cavity);

        // Unprocessed scan item_code must be updated
        $this->assertDatabaseHas('production_scanned_data', [
            'dic_id' => $daily->id,
            'item_code' => 'ITEM-NEW-02',
        ]);

        // Remark target should be recalculated: floor(3600 / 40) * 2 = 90 * 2 = 180
        $remark->refresh();
        $this->assertEquals(180, $remark->target);
    }

    public function test_update_item_code_preserves_processed_and_summarized_scans(): void
    {
        $opRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $operator = User::create([
            'name' => 'Operator Machine 2',
            'email' => 'op_machine2@daijo.co.id',
            'password' => bcrypt('password'),
            'role_id' => $opRole->id,
        ]);

        $daily = DailyItemCode::create([
            'user_id' => $operator->id,
            'item_code' => 'ITEM-PROCESSED-01',
            'shift' => 1,
            'start_date' => Carbon::today()->toDateString(),
        ]);

        \App\Models\ProductionScannedData::create([
            'dic_id' => $daily->id,
            'item_code' => 'ITEM-PROCESSED-01',
            'spk_code' => 'SPK-PROCESSED-1',
            'quantity' => 25,
            'processed' => true,
        ]);

        \App\Models\ProductionScannedData::create([
            'dic_id' => $daily->id,
            'item_code' => 'ITEM-PROCESSED-01',
            'spk_code' => 'SPK-LINKED-1',
            'quantity' => 5,
            'processed' => false,
            'summary_id' => 123,
        ]);

        $this->actingAs($operator);

        $response = $this->put(route('adminoperator.dailyitemcodes.update-item-code', $daily->id), [
            'item_code' => 'ITEM-REVISED',
        ]);

        $response->assertSessionHas('message');

        $daily->refresh();
        $this->assertEquals('ITEM-REVISED', $daily->item_code);
        $this->assertDatabaseHas('production_scanned_data', [
            'spk_code' => 'SPK-PROCESSED-1',
            'item_code' => 'ITEM-PROCESSED-01',
            'processed' => true,
        ]);
        $this->assertDatabaseHas('production_scanned_data', [
            'spk_code' => 'SPK-LINKED-1',
            'item_code' => 'ITEM-PROCESSED-01',
            'summary_id' => 123,
        ]);
    }

    public function test_operator_cannot_update_item_code_of_another_machine(): void
    {
        $opRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $op1 = User::create([
            'name' => 'Operator 1',
            'email' => 'op1@daijo.co.id',
            'password' => bcrypt('password'),
            'role_id' => $opRole->id,
        ]);
        $op2 = User::create([
            'name' => 'Operator 2',
            'email' => 'op2@daijo.co.id',
            'password' => bcrypt('password'),
            'role_id' => $opRole->id,
        ]);

        $dailyOp2 = DailyItemCode::create([
            'user_id' => $op2->id,
            'item_code' => 'ITEM-OP2',
            'shift' => 1,
            'start_date' => Carbon::today()->toDateString(),
        ]);

        $this->actingAs($op1);

        $response = $this->put(route('adminoperator.dailyitemcodes.update-item-code', $dailyOp2->id), [
            'item_code' => 'ITEM-HACKED',
        ]);

        $response->assertSessionHas('error');
        $dailyOp2->refresh();
        $this->assertEquals('ITEM-OP2', $dailyOp2->item_code);
    }
}
