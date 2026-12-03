<?php

namespace Tests\Feature;

use App\Models\DailyItemCode;
use App\Models\MachineJob;
use App\Models\ProductionOutputLog;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DualMachineScanModeTest extends TestCase
{
    use DatabaseTransactions;

    private function createOperatorMachine(string $name): User
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);

        return User::create([
            'name' => $name,
            'email' => strtolower($name) . '_dual@daijo.co.id',
            'username' => strtolower($name) . '_dual',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    public function test_operator_can_open_collab_embed_scan_mode_for_second_machine(): void
    {
        $m1 = $this->createOperatorMachine('0350F-DUAL1');
        $m2 = $this->createOperatorMachine('0350G-DUAL2');

        $now = Carbon::now('Asia/Jakarta');
        $shiftDate = ($now->hour < 7 || ($now->hour === 7 && $now->minute < 30))
            ? $now->copy()->subDay()->toDateString()
            : $now->toDateString();

        $dic2 = DailyItemCode::create([
            'user_id' => $m2->id,
            'item_code' => 'ITEM-M2-XYZ',
            'schedule_date' => $shiftDate,
            'shift' => 1,
            'quantity' => 500,
            'start_date' => $shiftDate,
            'start_time' => '07:30:00',
            'end_date' => $shiftDate,
            'end_time' => '15:30:00',
        ]);

        MachineJob::create([
            'user_id' => $m2->id,
            'item_code' => 'ITEM-M2-XYZ',
            'shift' => 1,
            'dic_id' => $dic2->id,
        ]);

        $response = $this->actingAs($m1)->get(route('dashboard'));
        $response->assertStatus(200)
            ->assertSee('0350G-DUAL2');

        $embedResponse = $this->actingAs($m1)->get(route('dashboard', [
            'collab_machine_id' => $m2->id,
            'collab_embed' => 1,
        ]));

        $embedResponse->assertStatus(200)
            ->assertSee('ITEM-M2-XYZ')
            ->assertSee('Mesin Aktif: 0350G-DUAL2')
            ->assertSee('name="target_user_id" value="' . $m2->id . '"', false);
    }

    public function test_collab_machine_rejects_non_operator_target_user(): void
    {
        $m1 = $this->createOperatorMachine('0350F-DUAL3');
        $adminRole = Role::firstOrCreate(['name' => 'ADMIN']);
        $admin = User::create([
            'name' => 'Admin-Dual-Test',
            'email' => 'admin_dual_test@daijo.co.id',
            'username' => 'admin_dual_test',
            'password' => bcrypt('password'),
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($m1)->get(route('dashboard', [
            'collab_machine_id' => $admin->id,
            'collab_embed' => 1,
        ]));

        $response->assertStatus(200)
            ->assertSee('Mesin Aktif: 0350F-DUAL3')
            ->assertDontSee('Admin-Dual-Test');
    }

    public function test_store_output_log_targets_second_machine_when_target_user_id_provided(): void
    {
        $m1 = $this->createOperatorMachine('0350F-DUAL4');
        $m2 = $this->createOperatorMachine('0350G-DUAL5');

        $today = Carbon::today()->toDateString();

        $dic1 = DailyItemCode::create([
            'user_id' => $m1->id,
            'item_code' => 'ITEM-M1-AAA',
            'schedule_date' => $today,
            'shift' => 1,
            'quantity' => 100,
        ]);

        $dic2 = DailyItemCode::create([
            'user_id' => $m2->id,
            'item_code' => 'ITEM-M2-BBB',
            'schedule_date' => $today,
            'shift' => 1,
            'quantity' => 200,
        ]);

        MachineJob::create([
            'user_id' => $m1->id,
            'item_code' => 'ITEM-M1-AAA',
            'shift' => 1,
            'dic_id' => $dic1->id,
        ]);

        MachineJob::create([
            'user_id' => $m2->id,
            'item_code' => 'ITEM-M2-BBB',
            'shift' => 1,
            'dic_id' => $dic2->id,
        ]);

        $response = $this->actingAs($m1)->postJson(route('production.output-log.store'), [
            'operator_name' => 'BUDI',
            'target_user_id' => $m2->id,
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('production_output_logs', [
            'dic_id' => $dic2->id,
            'operator_name' => 'BUDI',
        ]);
        $this->assertEquals(0, ProductionOutputLog::where('dic_id', $dic1->id)->count());
    }
}
