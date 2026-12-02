<?php

namespace Tests\Feature;

use App\Livewire\Production\SetupAnomalyManager;
use App\Models\AdjustMachineLog;
use App\Models\MouldChangeLog;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class SetupAnomalyManagerTest extends TestCase
{
    use DatabaseTransactions;

    private function getAdminUser(): User
    {
        $role = Role::firstOrCreate(['name' => 'ADMIN']);

        return User::firstOrCreate(
            ['email' => 'admin_anomaly_test@daijo.co.id'],
            [
                'name' => 'Admin Anomaly Tester',
                'username' => 'adminanomaly',
                'password' => bcrypt('password'),
                'role_id' => $role->id,
                'is_active' => true,
            ]
        );
    }

    public function test_route_and_component_detects_over_threshold_and_hanging_anomalies(): void
    {
        $admin = $this->getAdminUser();
        $opRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $kbnMachine = User::firstOrCreate(['name' => '0360C'], ['email' => '0360c_anom@test.com', 'password' => 'secret', 'role_id' => $opRole->id]);
        $krwMachine = User::firstOrCreate(['name' => 'K1400C'], ['email' => 'k1400c_anom@test.com', 'password' => 'secret', 'role_id' => $opRole->id]);

        $now = Carbon::now('UTC');

        // 1. Normal Adjust (30 mins) -> should NOT show
        $normalAdj = AdjustMachineLog::create([
            'user_id' => $kbnMachine->id,
            'item_code' => 'NORMAL-ADJ-01',
            'pic' => 'Normal Guy',
            'end_time' => $now->copy()->subHours(2)->addMinutes(30)->format('Y-m-d H:i:s'),
        ]);
        $normalAdj->created_at = $now->copy()->subHours(2)->format('Y-m-d H:i:s');
        $normalAdj->save();

        // 2. Extreme Adjust (500 mins) -> SHOULD show
        $extremeAdj = AdjustMachineLog::create([
            'user_id' => $kbnMachine->id,
            'item_code' => 'EXTREME-ADJ-01',
            'pic' => 'Roslim Anomaly',
            'end_time' => $now->copy()->subHours(10)->addMinutes(500)->format('Y-m-d H:i:s'),
        ]);
        $extremeAdj->created_at = $now->copy()->subHours(10)->format('Y-m-d H:i:s');
        $extremeAdj->save();

        // 3. Hanging Mould Change (started 5 hours ago, end_time null) -> SHOULD show
        $hangingMould = MouldChangeLog::create([
            'user_id' => $krwMachine->id,
            'item_code' => 'HANGING-MLD-01',
            'pic' => 'Mould Hanging',
            'end_time' => null,
        ]);
        $hangingMould->created_at = $now->copy()->subHours(5)->format('Y-m-d H:i:s');
        $hangingMould->save();

        $this->actingAs($admin)
            ->get(route('production.setup-anomalies'))
            ->assertOk()
            ->assertSee('Log Anomali Adjust & Change Mould')
            ->assertSee('EXTREME-ADJ-01')
            ->assertSee('HANGING-MLD-01')
            ->assertDontSee('NORMAL-ADJ-01');

        // Filter by plant karawang
        Livewire::actingAs($admin)
            ->test(SetupAnomalyManager::class)
            ->set('plant', 'karawang')
            ->assertSee('HANGING-MLD-01')
            ->assertDontSee('EXTREME-ADJ-01');

        // Filter by status hanging
        Livewire::actingAs($admin)
            ->test(SetupAnomalyManager::class)
            ->set('statusFilter', 'hanging')
            ->assertSee('HANGING-MLD-01')
            ->assertDontSee('EXTREME-ADJ-01');
    }

    public function test_admin_can_correct_end_time_with_wib_to_utc_conversion_and_preset(): void
    {
        $admin = $this->getAdminUser();
        $opRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $machine = User::firstOrCreate(['name' => '0360C'], ['email' => '0360c_fix@test.com', 'password' => 'secret', 'role_id' => $opRole->id]);

        // Start at 2026-11-10 01:00:00 UTC (08:00 WIB)
        $startUtc = Carbon::create(2026, 11, 10, 1, 0, 0, 'UTC');
        $log = AdjustMachineLog::create([
            'user_id' => $machine->id,
            'item_code' => 'FIX-ITEM-01',
            'pic' => 'Adjuster Lupa',
            'end_time' => $startUtc->copy()->addDays(5)->format('Y-m-d H:i:s'),
        ]);
        $log->created_at = $startUtc->format('Y-m-d H:i:s');
        $log->save();

        Livewire::actingAs($admin)
            ->test(SetupAnomalyManager::class)
            ->set('startDate', '2026-11-01')
            ->set('endDate', '2026-11-30')
            ->call('openEditModal', 'adjust', $log->id)
            ->assertSet('showEditModal', true)
            ->assertSet('editingStartWib', '2026-11-10T08:00')
            ->call('applyPresetDuration', 30)
            ->assertSet('editingEndWib', '2026-11-10T08:30')
            ->call('saveEndTime')
            ->assertSet('showEditModal', false);

        $log->refresh();
        $this->assertSame('2026-11-10 01:30:00', Carbon::parse($log->end_time)->format('Y-m-d H:i:s'));
        $this->assertStringContainsString('Koreksi jam selesai', $log->remark);
    }

    public function test_admin_can_delete_erroneous_anomaly_log(): void
    {
        $admin = $this->getAdminUser();
        $opRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $machine = User::firstOrCreate(['name' => '0650D'], ['email' => '0650d_del@test.com', 'password' => 'secret', 'role_id' => $opRole->id]);

        $startUtc = Carbon::now('UTC')->subHours(12);
        $log = MouldChangeLog::create([
            'user_id' => $machine->id,
            'item_code' => 'DUP-MLD-01',
            'pic' => 'Dup Pic',
            'end_time' => $startUtc->copy()->addHours(10)->format('Y-m-d H:i:s'),
        ]);
        $log->created_at = $startUtc->format('Y-m-d H:i:s');
        $log->save();

        Livewire::actingAs($admin)
            ->test(SetupAnomalyManager::class)
            ->call('deleteLog', 'mould_change', $log->id);

        $this->assertDatabaseMissing('mould_change_logs', ['id' => $log->id]);
    }
}
