<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionDayDashboardMachineListTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_day_dashboard_contains_all_specified_machines(): void
    {
        $role = Role::firstOrCreate(['name' => 'ADMIN']);
        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $user = User::factory()->create([
            'role_id' => $role->id,
        ]);

        $machinesToTest = [
            '0350F', '0450F', '0450G', '0450H', 'K1400C',
            'K0750B', 'K1400B', 'K1400A', '0450I', 'K0900A',
            '0450J', '0550B', '0650D', 'K0450A', 'K0650B',
            '0360A', '0360D', '0150E', '0450B', '0650E',
            '0300A', 'K0750A', 'K0650A',
            '0300B', '0360B', '0360C', '0150F', '1300B', '1300C', '1050D',
        ];

        foreach ($machinesToTest as $name) {
            User::firstOrCreate(
                ['name' => $name],
                [
                    'email' => strtolower($name) . '@daijo.co.id',
                    'password' => bcrypt('password'),
                    'role_id' => $operatorRole->id,
                ]
            );
            \App\Models\MasterMachine::firstOrCreate(
                ['name' => $name],
                [
                    'plant' => str_starts_with($name, 'K') ? 'KARAWANG' : 'KBN',
                    'is_active' => true,
                ]
            );
        }

        $response = $this->actingAs($user)->get(route('djoni.dashboard'));
        $response->assertStatus(200);

        foreach ($machinesToTest as $name) {
            $response->assertSee('<option value="' . $name . '"', false);
        }
    }

    public function test_production_day_dashboard_renders_machine_card_even_if_machine_job_was_missing(): void
    {
        $role = Role::firstOrCreate(['name' => 'ADMIN']);
        $admin = User::factory()->create([
            'role_id' => $role->id,
        ]);

        $machineUser = User::firstOrCreate(
            ['name' => '0300A'],
            [
                'email' => '0300a@daijo.co.id',
                'password' => bcrypt('password'),
                'role_id' => 4,
            ]
        );

        $response = $this->actingAs($admin)->get(route('djoni.dashboard', [
            'machine_name' => '0300A',
            'date' => '2026-10-12',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Machine: 0300A');
        $this->assertDatabaseHas('machine_jobs', ['user_id' => $machineUser->id]);
    }

    public function test_production_day_dashboard_renders_newly_added_machines(): void
    {
        $role = Role::firstOrCreate(['name' => 'ADMIN']);
        $admin = User::factory()->create([
            'role_id' => $role->id,
        ]);

        $machine1300B = User::firstOrCreate(
            ['name' => '1300B'],
            [
                'email' => '1300b@daijo.co.id',
                'password' => bcrypt('password'),
                'role_id' => 4,
            ]
        );

        $response = $this->actingAs($admin)->get(route('djoni.dashboard', [
            'machine_name' => '1300B',
            'date' => '2026-10-12',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Machine: 1300B');
        $this->assertDatabaseHas('machine_jobs', ['user_id' => $machine1300B->id]);
    }

    public function test_dashboard_respects_checked_and_unchecked_machines_from_master_machines(): void
    {
        $role = Role::firstOrCreate(['name' => 'ADMIN']);
        $admin = User::factory()->create([
            'role_id' => $role->id,
        ]);

        // Pastikan ada machine user di tabel users
        User::firstOrCreate(
            ['name' => '0450H'],
            ['email' => '0450h@daijo.co.id', 'password' => bcrypt('password'), 'role_id' => $role->id]
        );
        User::firstOrCreate(
            ['name' => 'K1400C'],
            ['email' => 'k1400c@daijo.co.id', 'password' => bcrypt('password'), 'role_id' => $role->id]
        );

        // Uncheck / nonaktifkan 0450H
        \App\Models\MasterMachine::updateOrCreate(['name' => '0450H'], ['plant' => 'KBN', 'is_active' => false]);
        \App\Models\MasterMachine::updateOrCreate(['name' => 'K1400C'], ['plant' => 'KARAWANG', 'is_active' => true]);

        $response = $this->actingAs($admin)->get(route('djoni.dashboard'));
        $response->assertStatus(200);

        // K1400C (checked) harus tampil
        $response->assertSee('<option value="K1400C"', false);
        // 0450H (unchecked) TIDAK BOLEH tampil di dropdown
        $response->assertDontSee('<option value="0450H"', false);
    }

    public function test_master_machine_manager_toggles_machine_visibility(): void
    {
        $role = Role::firstOrCreate(['name' => 'ADMIN']);
        $admin = User::factory()->create([
            'role_id' => $role->id,
        ]);

        $machine = \App\Models\MasterMachine::firstOrCreate(
            ['name' => '0350F'],
            ['plant' => 'KBN', 'is_active' => true]
        );

        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Livewire\MasterMachineManager::class)
            ->assertSee('0350F')
            ->call('toggleActive', $machine->id)
            ->assertDispatched('notify', fn ($name, $params) => ($params['type'] ?? ($params[0]['type'] ?? null)) === 'info');

        $this->assertFalse($machine->fresh()->is_active);

        // Toggle back to active
        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Livewire\MasterMachineManager::class)
            ->call('toggleActive', $machine->id)
            ->assertDispatched('notify', fn ($name, $params) => ($params['type'] ?? ($params[0]['type'] ?? null)) === 'success');

        $this->assertTrue($machine->fresh()->is_active);
    }

    public function test_master_machine_manager_can_create_new_machine_and_sync_user(): void
    {
        $role = Role::firstOrCreate(['name' => 'ADMIN']);
        $admin = User::factory()->create([
            'role_id' => $role->id,
        ]);

        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Livewire\MasterMachineManager::class)
            ->call('openCreateModal')
            ->set('name', 'K1500Z')
            ->assertSet('plant', 'KARAWANG') // Auto-detected from prefix 'K'
            ->set('tonnage', '1500 Ton')
            ->set('brand', 'JSW')
            ->set('is_active', true)
            ->call('saveMachine')
            ->assertDispatched('notify', fn ($name, $params) => ($params['type'] ?? ($params[0]['type'] ?? null)) === 'success');

        $this->assertDatabaseHas('master_machines', [
            'name' => 'K1500Z',
            'plant' => 'KARAWANG',
            'tonnage' => '1500 Ton',
            'brand' => 'JSW',
            'is_active' => true,
        ]);

        // Akun user mesin otomatis terbuat
        $this->assertDatabaseHas('users', [
            'name' => 'K1500Z',
        ]);
    }

    public function test_master_machine_manager_syncs_from_operator_users(): void
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);
        $adminRole = Role::firstOrCreate(['name' => 'ADMIN']);
        $admin = User::factory()->create([
            'role_id' => $adminRole->id,
        ]);

        // Buat user mesin dengan role OPERATOR
        User::firstOrCreate(
            ['name' => '0990A'],
            [
                'email' => '0990a@daijo.co.id',
                'password' => bcrypt('password'),
                'role_id' => $role->id,
            ]
        );

        // Hapus dari master_machines jika sempat ada (bersihkan total)
        \App\Models\MasterMachine::withTrashed()->where('name', '0990A')->forceDelete();

        // Panggil Livewire MasterMachineManager (otomatis sync di mount atau via tombol)
        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Livewire\MasterMachineManager::class)
            ->call('syncFromOperatorUsers')
            ->assertSee('0990A');

        $this->assertDatabaseHas('master_machines', [
            'name' => '0990A',
            'plant' => 'KBN',
            'is_active' => true,
        ]);
    }

    public function test_deleting_machine_does_not_crash_on_sync_or_page_reload(): void
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);
        $adminRole = Role::firstOrCreate(['name' => 'ADMIN']);
        $admin = User::factory()->create([
            'role_id' => $adminRole->id,
        ]);

        // Buat akun user operator AMANDA
        User::firstOrCreate(
            ['name' => 'AMANDA'],
            [
                'email' => 'amanda@daijo.co.id',
                'password' => bcrypt('password'),
                'role_id' => $role->id,
            ]
        );

        // Buat mesin AMANDA di master_machines
        $machine = \App\Models\MasterMachine::firstOrCreate(
            ['name' => 'AMANDA'],
            ['plant' => 'KBN', 'is_active' => true]
        );

        // Delete mesin AMANDA melalui Livewire
        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Livewire\MasterMachineManager::class)
            ->call('deleteMachine', $machine->id)
            ->assertDispatched('notify', fn ($name, $params) => ($params['type'] ?? ($params[0]['type'] ?? null)) === 'info');

        // Pastikan mesin terhapus secara soft delete
        $this->assertSoftDeleted('master_machines', ['name' => 'AMANDA']);

        // Buka kembali halaman MasterMachineManager (mount) atau panggil sync
        // TIDAK BOLEH memicu SQLSTATE[23000] Duplicate entry error
        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Livewire\MasterMachineManager::class)
            ->call('syncFromOperatorUsers')
            ->assertDontSeeHtml('AMANDA'); // AMANDA tetap tersembunyi karena sudah dihapus
    }

    public function test_dashboard_initial_load_shows_step_picker_and_dedicated_machine_status_screen_shows_minimal_cards(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'ADMIN']);
        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $runningUser = User::firstOrCreate(
            ['name' => 'M-RUN'],
            ['email' => 'mrun@daijo.co.id', 'password' => bcrypt('password'), 'role_id' => $operatorRole->id]
        );
        $idleUser = User::firstOrCreate(
            ['name' => 'M-IDLE'],
            ['email' => 'midle@daijo.co.id', 'password' => bcrypt('password'), 'role_id' => $operatorRole->id]
        );

        \App\Models\MasterMachine::firstOrCreate(['name' => 'M-RUN'], ['plant' => 'KBN', 'is_active' => true]);
        \App\Models\MasterMachine::firstOrCreate(['name' => 'M-IDLE'], ['plant' => 'KBN', 'is_active' => true]);

        \App\Models\MachineJob::create([
            'user_id' => $runningUser->id,
            'item_code' => 'ITEM-999',
            'shift' => 1,
            'employee_name' => 'Budi',
        ]);
        \App\Models\MachineJob::create([
            'user_id' => $idleUser->id,
            'item_code' => null,
            'dic_id' => null,
        ]);

        // Main dashboard initial load: step-by-step picker, no heavy Machine Status Overview grid
        $response = $this->actingAs($admin)->get(route('djoni.dashboard'));

        $response->assertOk();
        $response->assertSee('<meta name="viewport"', false);
        $response->assertSee('livewire.js', false);
        $response->assertSee('Production Dashboard');
        $response->assertSee('w-full px-3 sm:px-5 lg:px-6', false);
        $response->assertDontSee('max-w-7xl', false);
        $response->assertSee('Which machine do you want to inspect?');
        $response->assertSee('id="step_date_input"', false);
        $response->assertSee('Show recent item schedules (last 7 days)');
        $response->assertDontSee('>Yesterday<', false);
        $response->assertSee('Machine Status Screen');
        $response->assertSee('dashboardLoadingOverlay', false);
        $response->assertDontSee('Machine Status Overview');

        // Dedicated no-scroll Machine Status Screen: only status + part number
        $statusResponse = $this->actingAs($admin)->get(route('djoni.dashboard.machine-status'));
        $statusResponse->assertOk();
        $statusResponse->assertSee('h-screen overflow-hidden', false);
        $statusResponse->assertSee('Live');
        $statusResponse->assertSee('liveTime', false);
        $statusResponse->assertSee('1000', false);
        $statusResponse->assertSee('Running (', false);
        $statusResponse->assertSee('Idle (', false);
        $statusResponse->assertSee('M-RUN');
        $statusResponse->assertSee('ITEM-999');
        $statusResponse->assertSee('M-IDLE');
        $statusResponse->assertDontSee('Budi');

        $jsonResponse = $this->actingAs($admin)->getJson(route('djoni.dashboard.machine-status', ['format' => 'json']));
        $jsonResponse->assertOk();
        $jsonResponse->assertJsonFragment([
            'machine_name' => 'M-RUN',
            'is_running' => true,
            'part_number' => 'ITEM-999',
        ]);
        $jsonResponse->assertJsonFragment([
            'machine_name' => 'M-IDLE',
            'is_running' => false,
            'part_number' => null,
        ]);
    }

    public function test_search_item_codes_returns_distinct_matching_items(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'ADMIN']);
        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $machine = User::firstOrCreate(
            ['name' => 'M-ITEM'],
            ['email' => 'mitem@daijo.co.id', 'password' => bcrypt('password'), 'role_id' => $operatorRole->id]
        );

        \App\Models\DailyItemCode::create(['user_id' => $machine->id, 'item_code' => 'ABC-100', 'schedule_date' => '2026-12-01', 'shift' => 1]);
        \App\Models\DailyItemCode::create(['user_id' => $machine->id, 'item_code' => 'ABC-100', 'schedule_date' => '2026-12-02', 'shift' => 1]);
        \App\Models\DailyItemCode::create(['user_id' => $machine->id, 'item_code' => 'ABC-200', 'schedule_date' => '2026-12-02', 'shift' => 1]);
        \App\Models\DailyItemCode::create(['user_id' => $machine->id, 'item_code' => 'XYZ-999', 'schedule_date' => '2026-12-02', 'shift' => 1]);

        $response = $this->actingAs($admin)->getJson(route('production-dashboard.search-item-codes', ['q' => 'ABC']));

        $response->assertOk();
        $response->assertExactJson(['ABC-100', 'ABC-200']);
    }

    public function test_get_machines_by_item_returns_latest_15_runs_newest_first(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'ADMIN']);
        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $machine = User::firstOrCreate(
            ['name' => 'M-HIST'],
            ['email' => 'mhist@daijo.co.id', 'password' => bcrypt('password'), 'role_id' => $operatorRole->id]
        );

        for ($i = 1; $i <= 17; $i++) {
            \App\Models\DailyItemCode::create([
                'user_id' => $machine->id,
                'item_code' => 'ITEM-LIMIT',
                'schedule_date' => sprintf('2026-11-%02d', $i),
                'shift' => 1,
            ]);
        }

        $response = $this->actingAs($admin)->getJson('/get-machines-by-item?item_code=ITEM-LIMIT');

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(15, $data);
        $this->assertSame('2026-11-17', $data[0]['date']);
        $this->assertSame('2026-11-03', $data[14]['date']);
    }

    public function test_machine_drilldown_renders_plastic_injection_kpis_shifts_tabs_chart_and_navigation(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'ADMIN']);
        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        foreach (['M-01', 'M-02', 'M-03'] as $name) {
            User::firstOrCreate(
                ['name' => $name],
                ['email' => strtolower($name) . '@daijo.co.id', 'password' => bcrypt('password'), 'role_id' => $operatorRole->id]
            );
            \App\Models\MasterMachine::firstOrCreate(['name' => $name], ['plant' => 'KBN', 'is_active' => true]);
        }

        $m02 = User::where('name', 'M-02')->firstOrFail();
        $dic1 = \App\Models\DailyItemCode::create([
            'user_id' => $m02->id,
            'item_code' => 'INJ-PART-01',
            'schedule_date' => '2026-12-02',
            'shift' => 1,
            'quantity' => 500,
            'resin_usage' => 2.5,
            'start_date' => '2026-12-02',
            'end_date' => '2026-12-02',
            'start_time' => '07:30:00',
            'end_time' => '15:30:00',
        ]);

        \App\Models\HourlyRemark::create([
            'dic_id' => $dic1->id,
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
            'target' => 100,
            'actual' => 90,
            'actual_production' => 95,
            'NG' => 5,
            'is_achieve' => 0,
            'pic' => 'Operator 1',
            'remark' => 'Short shot check',
        ]);

        \App\Models\HourlyRemark::create([
            'dic_id' => $dic1->id,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'target' => 100,
            'actual' => 100,
            'actual_production' => 100,
            'NG' => 0,
            'is_achieve' => 1,
            'pic' => 'Operator 1',
            'remark' => '-',
        ]);

        $response = $this->actingAs($admin)->get(route('djoni.dashboard', [
            'machine_name' => 'M-02',
            'date' => '2026-12-02',
        ]));

        $response->assertOk();
        $response->assertSee('All Machines');
        $response->assertSee('Daily Machine Report');
        $response->assertSee('Change Machine');
        $response->assertSee('id="change_machine_search"', false);
        $response->assertDontSee('Find Item Code');
        $response->assertDontSee('Change Filter');
        $response->assertDontSee('Previous machine:');
        $response->assertDontSee('Next machine:');
        $response->assertDontSee('Load Data');
        $response->assertSee('aria-label="Select production date"', false);
        $response->assertSee('type="date"', false);
        $response->assertSee('Output vs Target');
        $response->assertSee('Machine Efficiency');
        $response->assertSee('Scrap / NG Rate');
        $response->assertSee('Setup &amp; Repair', false);
        $response->assertSee('2.5 KG');
        $response->assertSee('All Shifts');
        $response->assertSee('Shift 1');
        $response->assertSee('Shift 2');
        $response->assertSee('Shift 3');
        $response->assertDontSee('Hide Charts');
        $response->assertDontSee('Charts & Visual Breakdown');
        $response->assertSee('aria-label="Report sections"', false);
        $response->assertSee('aria-label="On this page"', false);
        $response->assertSee('xl:grid-cols-12', false);
        $response->assertSee('xl:col-span-2', false);
        $response->assertSee('xl:col-span-8', false);
        $response->assertSee('On This Page');
        $response->assertSee('aria-label="Shift filter"', false);
        $this->assertSame(1, substr_count($response->getContent(), "shiftFilter = 'all'"));
        $response->assertSee('Back to top');
        $response->assertSee('href="#section-summary"', false);
        $response->assertSee('href="#section-production"', false);
        $response->assertSee('href="#section-schedule"', false);
        $response->assertSee('href="#section-downtime"', false);
        $response->assertSee('href="#section-ipqc"', false);
        $response->assertSee('id="section-summary"', false);
        $response->assertSee('id="section-production"', false);
        $response->assertSee('id="section-schedule"', false);
        $response->assertSee('id="section-downtime"', false);
        $response->assertSee('id="section-ipqc"', false);
        $response->assertSee('js-hourly-chart', false);
        $response->assertSee('Hourly Output vs Target', false);
        $response->assertSee('Time Utilization', false);
        $response->assertSee('01 / Production');
        $response->assertSee('02 / Schedule &amp; Traceability', false);
        $response->assertSee('03 / Downtime &amp; Maintenance', false);
        $response->assertSee('04 / Quality Assurance');
        $response->assertSee('Shift 1 Totals');
        $response->assertSee('Dibuat Jam');
        $response->assertSee('Actual Scan');
        $response->assertDontSee('All Sections');
        $response->assertDontSee('Catatan Penting');
        $response->assertDontSee('Tidak ada remark hari ini');
        $this->assertSame(1, substr_count($response->getContent(), 'id="ngDetailModal"'));

        // Catatan Penting renders when daily item remark is present
        $dic1->update(['remark' => 'Check nozzle heater']);
        $withNoteResponse = $this->actingAs($admin)->get(route('djoni.dashboard', [
            'machine_name' => 'M-02',
            'date' => '2026-12-02',
        ]));
        $withNoteResponse->assertOk();
        $withNoteResponse->assertSee('Catatan Penting');
        $withNoteResponse->assertSee('Check nozzle heater');
    }

    public function test_lazy_alert_endpoints_return_long_mould_and_zero_actual_rows(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'ADMIN']);
        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $machine = User::firstOrCreate(
            ['name' => 'M-ALERT'],
            ['email' => 'malert@daijo.co.id', 'password' => bcrypt('password'), 'role_id' => $operatorRole->id]
        );

        $mouldLog = \App\Models\MouldChangeLog::create([
            'user_id' => $machine->id,
            'item_code' => 'MC-LONG-01',
            'pic' => 'Tech A',
            'end_time' => '2026-12-02 08:35:00',
            'remark' => 'Bolt stuck',
        ]);
        \App\Models\MouldChangeLog::where('id', $mouldLog->id)->update(['created_at' => '2026-12-02 08:00:00']);

        $dic = \App\Models\DailyItemCode::create([
            'user_id' => $machine->id,
            'item_code' => 'ZERO-PART-01',
            'schedule_date' => '2026-12-02',
            'shift' => 1,
            'start_date' => '2026-12-02',
            'end_date' => '2026-12-02',
            'start_time' => '07:30:00',
            'end_time' => '15:30:00',
        ]);

        \App\Models\HourlyRemark::create([
            'dic_id' => $dic->id,
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
            'target' => 80,
            'actual' => 0,
            'actual_production' => 0,
            'NG' => 0,
            'is_achieve' => 0,
            'pic' => 'Op Zero',
            'remark' => 'Waiting material',
        ]);

        $mouldResp = $this->actingAs($admin)->getJson(route('production-dashboard.alerts.long-moulds', ['date' => '2026-12-02']));
        $mouldResp->assertOk();
        $mouldResp->assertJsonFragment(['machine_name' => 'M-ALERT', 'item_code' => 'MC-LONG-01', 'actual_time' => 35]);

        $zeroResp = $this->actingAs($admin)->getJson(route('production-dashboard.alerts.zero-actuals', ['date' => '2026-12-02']));
        $zeroResp->assertOk();
        $zeroResp->assertJsonFragment(['machine_name' => 'M-ALERT', 'item_code' => 'ZERO-PART-01', 'actual_production' => 0]);
    }

    public function test_machine_recent_schedules_returns_last_7_days_newest_first(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'ADMIN']);
        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $machine = User::firstOrCreate(
            ['name' => 'M-RECENT'],
            ['email' => 'mrecent@daijo.co.id', 'password' => bcrypt('password'), 'role_id' => $operatorRole->id]
        );
        $otherMachine = User::firstOrCreate(
            ['name' => 'M-OTHER'],
            ['email' => 'mother@daijo.co.id', 'password' => bcrypt('password'), 'role_id' => $operatorRole->id]
        );

        $today = now()->toDateString();
        $threeDaysAgo = now()->subDays(3)->toDateString();
        $sevenDaysAgo = now()->subDays(7)->toDateString();
        $tenDaysAgo = now()->subDays(10)->toDateString();

        \App\Models\DailyItemCode::create(['user_id' => $machine->id, 'item_code' => 'PART-OLD', 'schedule_date' => $tenDaysAgo, 'shift' => 1, 'quantity' => 100]);
        \App\Models\DailyItemCode::create(['user_id' => $machine->id, 'item_code' => 'PART-7D', 'schedule_date' => $sevenDaysAgo, 'shift' => 2, 'quantity' => 200]);
        \App\Models\DailyItemCode::create(['user_id' => $machine->id, 'item_code' => 'PART-3D', 'schedule_date' => $threeDaysAgo, 'shift' => 1, 'quantity' => 300]);
        \App\Models\DailyItemCode::create(['user_id' => $machine->id, 'item_code' => 'PART-TODAY', 'schedule_date' => $today, 'shift' => 1, 'quantity' => 400]);
        \App\Models\DailyItemCode::create(['user_id' => $otherMachine->id, 'item_code' => 'PART-OTHER', 'schedule_date' => $today, 'shift' => 1, 'quantity' => 500]);

        $response = $this->actingAs($admin)->getJson(route('production-dashboard.machine-schedules', ['machine_name' => 'M-RECENT']));

        $response->assertOk();
        $rows = $response->json();
        $this->assertCount(3, $rows);
        $this->assertSame('PART-TODAY', $rows[0]['item_code']);
        $this->assertSame($today, $rows[0]['date']);
        $this->assertSame('PART-3D', $rows[1]['item_code']);
        $this->assertSame('PART-7D', $rows[2]['item_code']);
    }
}
