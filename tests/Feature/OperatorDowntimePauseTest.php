<?php

namespace Tests\Feature;

use App\Models\AdjustMachineLog;
use App\Models\DailyItemCode;
use App\Models\MachineJob;
use App\Models\MouldChangeLog;
use App\Models\OperatorUser;
use App\Models\OtherDowntimeLog;
use App\Models\RepairMachineLog;
use App\Models\Role;
use App\Models\User;
use App\Services\MachineDowntimeService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OperatorDowntimePauseTest extends TestCase
{
    private User $machine;
    private OperatorUser $operator;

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
        config(['activitylog.enabled' => false]);

        $this->createTestSchema();
        $this->seedTestData();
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
            $table->string('password');
            $table->foreignId('role_id')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('operator_user', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('password');
            $table->string('profile_picture')->nullable();
            $table->string('department')->nullable();
            $table->string('position')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('machine_jobs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('item_code')->nullable();
            $table->integer('shift')->nullable();
            $table->string('employee_name')->nullable();
            $table->unsignedBigInteger('dic_id')->nullable();
        });

        Schema::create('daily_item_codes', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('item_code');
            $table->date('schedule_date');
            $table->string('start_time')->nullable();
            $table->string('end_time')->nullable();
            $table->date('end_date')->nullable();
            $table->integer('shift')->default(1);
            $table->integer('is_done')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('mould_change_logs', function ($table) {
            $table->id();
            $table->integer('user_id');
            $table->string('item_code')->nullable();
            $table->string('pic')->nullable();
            $table->text('remark')->nullable();
            $table->dateTime('end_time')->nullable();
            $table->timestamps();
        });

        Schema::create('adjust_machine_logs', function ($table) {
            $table->id();
            $table->integer('user_id');
            $table->string('item_code')->nullable();
            $table->string('pic')->nullable();
            $table->text('remark')->nullable();
            $table->dateTime('end_time')->nullable();
            $table->timestamps();
        });

        Schema::create('adjust_machine_ng_details', function ($table) {
            $table->id();
            $table->unsignedBigInteger('adjust_machine_log_id');
            $table->unsignedBigInteger('ng_type_id');
            $table->integer('ng_quantity');
            $table->string('ng_remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('repair_machine_logs', function ($table) {
            $table->id();
            $table->integer('user_id');
            $table->string('item_code')->nullable();
            $table->string('problem')->nullable();
            $table->string('pic')->nullable();
            $table->text('remark')->nullable();
            $table->dateTime('finish_repair')->nullable();
            $table->timestamps();
        });

        Schema::create('other_downtime_logs', function ($table) {
            $table->id();
            $table->integer('user_id');
            $table->string('item_code')->nullable();
            $table->string('reason');
            $table->string('pic');
            $table->dateTime('end_time')->nullable();
            $table->text('remark')->nullable();
            $table->timestamps();
        });

        Schema::create('hourly_remarks', function ($table) {
            $table->id();
            $table->unsignedBigInteger('dic_id');
            $table->integer('target')->default(0);
            $table->integer('actual_production')->nullable();
            $table->integer('NG')->default(0);
            $table->string('remark')->nullable();
            $table->string('pic')->nullable();
            $table->string('pic_2')->nullable();
            $table->string('pic_3')->nullable();
            $table->timestamps();
        });
    }

    private function seedTestData(): void
    {
        $role = Role::create(['name' => 'OPERATOR']);

        $this->machine = User::create([
            'name' => 'M01',
            'email' => 'm01@daijo.com',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
        ]);

        $this->operator = OperatorUser::create([
            'name' => 'Operator Satu',
            'password' => '1234',
            'position' => 'Operator',
        ]);

        MachineJob::create([
            'user_id' => $this->machine->id,
            'item_code' => 'ITEM-01',
            'shift' => 1,
        ]);

        DailyItemCode::create([
            'user_id' => $this->machine->id,
            'item_code' => 'ITEM-01',
            'schedule_date' => Carbon::today('Asia/Jakarta')->toDateString(),
            'start_time' => '07:30',
            'end_time' => '16:00',
            'shift' => 1,
        ]);
    }

    public function test_other_downtime_start_and_end_lifecycle(): void
    {
        // Invalid credentials rejected on start
        $bad = $this->actingAs($this->machine)->postJson(route('other.downtime.start'), [
            'pic_name' => $this->operator->name,
            'reason' => 'Material Habis',
            'nik' => $this->operator->name,
            'password' => 'wrong',
        ]);
        $bad->assertStatus(401);

        // Valid start succeeds
        $start = $this->actingAs($this->machine)->postJson(route('other.downtime.start'), [
            'pic_name' => $this->operator->name,
            'reason' => 'Material Habis',
            'remark' => 'Tunggu resin datang',
            'nik' => $this->operator->name,
            'password' => '1234',
        ]);
        $start->assertStatus(200);

        $this->assertDatabaseHas('other_downtime_logs', [
            'user_id' => $this->machine->id,
            'reason' => 'Material Habis',
            'pic' => 'Operator Satu',
            'end_time' => null,
        ]);

        // End succeeds WITHOUT needing NIK+password again
        $end = $this->actingAs($this->machine)->postJson(route('other.downtime.end'), [
            'remarks' => 'Resin sudah datang',
        ]);
        $end->assertStatus(200);

        $log = OtherDowntimeLog::where('user_id', $this->machine->id)->first();
        $this->assertNotNull($log->end_time);
        $this->assertEquals('Resin sudah datang', $log->remark);
    }

    public function test_starting_second_downtime_while_paused_is_strictly_blocked(): void
    {
        OtherDowntimeLog::create([
            'user_id' => $this->machine->id,
            'item_code' => 'ITEM-01',
            'reason' => 'Tunggu QC / First Piece',
            'pic' => $this->operator->name,
            'created_at' => now(),
        ]);

        $this->actingAs($this->machine)->postJson(route('mould.change.start'), [
            'pic_name' => $this->operator->name,
            'item_code' => 'ITEM-01',
        ])->assertStatus(423);

        $this->actingAs($this->machine)->postJson(route('adjust.machine.start'), [
            'pic_name' => $this->operator->name,
            'item_code' => 'ITEM-01',
        ])->assertStatus(423);

        $this->actingAs($this->machine)->postJson(route('repair.machine.start'), [
            'pic_name' => $this->operator->name,
            'item_code' => 'ITEM-01',
            'problem' => 'Heater rusak',
        ])->assertStatus(423);

        $this->actingAs($this->machine)->postJson(route('other.downtime.start'), [
            'pic_name' => $this->operator->name,
            'reason' => 'Cleaning / 5S',
        ])->assertStatus(423);
    }

    public function test_mutating_endpoints_return_423_when_paused(): void
    {
        $dic = DailyItemCode::first();

        MouldChangeLog::create([
            'user_id' => $this->machine->id,
            'item_code' => 'ITEM-01',
            'pic' => $this->operator->name,
            'created_at' => now(),
        ]);

        $this->actingAs($this->machine)->postJson(route('process.productionbarcode'), [])->assertStatus(423);
        $this->actingAs($this->machine)->postJson(route('hourly-remarks.store'), ['dic_id' => $dic->id])->assertStatus(423);
        $this->actingAs($this->machine)->postJson(route('update.machine_job'), ['dic_id' => $dic->id])->assertStatus(423);
        $this->actingAs($this->machine)->postJson(route('updateEmployeeName'), ['employee_name' => 'A'])->assertStatus(423);
        $this->actingAs($this->machine)->postJson(route('production.output-log.store'), [])->assertStatus(423);
    }

    public function test_close_all_open_closes_all_four_downtime_tables(): void
    {
        MouldChangeLog::create(['user_id' => $this->machine->id, 'item_code' => 'ITEM-01', 'pic' => 'A']);
        AdjustMachineLog::create(['user_id' => $this->machine->id, 'item_code' => 'ITEM-01', 'pic' => 'B']);
        RepairMachineLog::create(['user_id' => $this->machine->id, 'item_code' => 'ITEM-01', 'pic' => 'C']);
        OtherDowntimeLog::create(['user_id' => $this->machine->id, 'item_code' => 'ITEM-01', 'reason' => 'Lainnya', 'pic' => 'D']);

        $closed = app(MachineDowntimeService::class)->closeAllOpen($this->machine->id, '[Auto-closed on SPK submit]');

        $this->assertEquals(4, $closed);
        $this->assertEquals(0, MouldChangeLog::whereNull('end_time')->count());
        $this->assertEquals(0, AdjustMachineLog::whereNull('end_time')->count());
        $this->assertEquals(0, RepairMachineLog::whereNull('finish_repair')->count());
        $this->assertEquals(0, OtherDowntimeLog::whereNull('end_time')->count());
    }
}
