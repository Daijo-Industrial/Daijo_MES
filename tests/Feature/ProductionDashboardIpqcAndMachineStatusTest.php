<?php

namespace Tests\Feature;

use App\Models\AdjustMachineLog;
use App\Models\DailyItemCode;
use App\Models\Inspection\DetailInspectionReport;
use App\Models\Inspection\InspectionReport;
use App\Models\MachineJob;
use App\Models\MasterMachine;
use App\Models\MouldChangeLog;
use App\Models\RepairMachineLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionDashboardIpqcAndMachineStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_ipqc_period_times_are_not_double_shifted_utc_plus_7(): void
    {
        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $machineUser = User::factory()->create([
            'name' => 'INJ-01',
            'role_id' => $operatorRole->id,
        ]);

        MasterMachine::create([
            'name' => 'INJ-01',
            'is_active' => true,
        ]);

        $today = now()->toDateString();

        $dic = DailyItemCode::create([
            'user_id' => $machineUser->id,
            'item_code' => 'PART-100',
            'start_date' => $today,
            'schedule_date' => $today,
            'shift' => 1,
        ]);

        MachineJob::create([
            'user_id' => $machineUser->id,
            'dic_id' => $dic->id,
            'item_code' => 'PART-100',
            'shift' => 1,
        ]);

        $report = InspectionReport::create([
            'document_number' => 'INSP-TZ-001',
            'dic_id' => $dic->id,
            'customer' => 'PT Daijo',
            'inspection_date' => $today,
            'part_number' => 'PART-100',
            'part_name' => 'PART 100',
            'weight' => 10,
            'weight_uom' => 'g',
            'material' => 'ABS',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => 'CAV-1',
            'machine_number' => 'INJ-01',
            'shift' => 1,
            'operator' => 'Budi',
            'inspector' => 'Siti',
            'status' => 'submitted',
        ]);

        DetailInspectionReport::create([
            'inspection_report_document_number' => $report->document_number,
            'document_number' => 'DET-TZ-001',
            'period' => 1,
            'start_datetime' => $today . ' 07:30:00',
            'end_datetime' => $today . ' 09:30:00',
        ]);

        $response = $this->get(route('djoni.dashboard', [
            'date' => $today,
            'machine_name' => 'INJ-01',
        ]));

        $response->assertOk();
        $response->assertSee('07:30 - 09:30');
        $response->assertDontSee('14:30 - 16:30');
    }

    public function test_guest_can_view_public_dashboard_ipqc_report_while_protected_route_requires_auth(): void
    {
        $report = InspectionReport::create([
            'document_number' => 'INSP-PUB-001',
            'customer' => 'PT Daijo',
            'inspection_date' => now()->toDateString(),
            'part_number' => 'PART-PUB',
            'part_name' => 'PART PUB',
            'weight' => 12,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'WHITE',
            'tool_number_or_cav_number' => 'CAV-2',
            'machine_number' => 'INJ-02',
            'shift' => 1,
            'operator' => 'Andi',
            'inspector' => 'Rina',
            'status' => 'submitted',
        ]);

        $this->get(route('inspection-reports.show', $report->id))
            ->assertRedirect('/login');

        $publicResponse = $this->get(route('djoni.dashboard.ipqc-show', $report->id));
        $publicResponse->assertOk();
        $publicResponse->assertSee('INSP-PUB-001');
        $publicResponse->assertSee('PART-PUB');
    }

    public function test_machine_status_screen_detects_repairing_mould_change_adjusting_running_and_idle(): void
    {
        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);

        $mRepair = User::factory()->create(['name' => 'INJ-R1', 'role_id' => $operatorRole->id]);
        $mMould = User::factory()->create(['name' => 'INJ-M1', 'role_id' => $operatorRole->id]);
        $mAdjust = User::factory()->create(['name' => 'INJ-A1', 'role_id' => $operatorRole->id]);
        $mRun = User::factory()->create(['name' => 'INJ-U1', 'role_id' => $operatorRole->id]);
        $mIdle = User::factory()->create(['name' => 'INJ-I1', 'role_id' => $operatorRole->id]);

        foreach (['INJ-R1', 'INJ-M1', 'INJ-A1', 'INJ-U1', 'INJ-I1'] as $index => $name) {
            MasterMachine::create([
                'name' => $name,
                'plant' => $index % 2 === 0 ? 'KARAWANG' : 'KBN',
                'is_active' => true,
            ]);
        }

        // Running job on all except idle
        foreach ([$mRepair, $mMould, $mAdjust, $mRun] as $u) {
            MachineJob::create([
                'user_id' => $u->id,
                'item_code' => 'ITEM-' . $u->name,
                'shift' => 1,
            ]);
        }

        // Repairing has highest priority even if mould change & adjust also exist
        RepairMachineLog::create([
            'user_id' => $mRepair->id,
            'item_code' => 'ITEM-REPAIR',
            'problem' => 'Heater error',
            'pic' => 'Tech A',
            'finish_repair' => null,
        ]);
        MouldChangeLog::create([
            'user_id' => $mRepair->id,
            'item_code' => 'ITEM-MOULD-IGNORED',
            'pic' => 'Setter X',
            'end_time' => null,
        ]);

        // Mould Change overrides Adjusting & Running
        MouldChangeLog::create([
            'user_id' => $mMould->id,
            'item_code' => 'ITEM-MOULD',
            'pic' => 'Setter B',
            'end_time' => null,
        ]);
        AdjustMachineLog::create([
            'user_id' => $mMould->id,
            'item_code' => 'ITEM-ADJ-IGNORED',
            'pic' => 'Setter Y',
            'end_time' => null,
        ]);

        // Adjusting overrides Running
        AdjustMachineLog::create([
            'user_id' => $mAdjust->id,
            'item_code' => 'ITEM-ADJUST',
            'pic' => 'Setter C',
            'end_time' => null,
        ]);

        // Finished logs should NOT trigger active states on INJ-I1
        MouldChangeLog::create([
            'user_id' => $mIdle->id,
            'item_code' => 'ITEM-OLD',
            'pic' => 'Setter Z',
            'end_time' => now(),
        ]);

        $response = $this->getJson(route('djoni.dashboard.machine-status', ['format' => 'json']));
        $response->assertOk();

        $machines = collect($response->json('machines'))->keyBy('machine_name');

        $this->assertSame('repairing', $machines['INJ-R1']['status']);
        $this->assertSame('KARAWANG', $machines['INJ-R1']['plant']);
        $this->assertSame('Repairing', $machines['INJ-R1']['status_label']);
        $this->assertSame('Tech A', $machines['INJ-R1']['pic']);

        $this->assertSame('mould_change', $machines['INJ-M1']['status']);
        $this->assertSame('KBN', $machines['INJ-M1']['plant']);
        $this->assertSame('Mould Change', $machines['INJ-M1']['status_label']);
        $this->assertSame('Setter B', $machines['INJ-M1']['pic']);

        $this->assertSame('adjusting', $machines['INJ-A1']['status']);
        $this->assertSame('Adjusting', $machines['INJ-A1']['status_label']);
        $this->assertSame('Setter C', $machines['INJ-A1']['pic']);

        $this->assertSame('running', $machines['INJ-U1']['status']);
        $this->assertSame('ITEM-INJ-U1', $machines['INJ-U1']['part_number']);

        $this->assertSame('idle', $machines['INJ-I1']['status']);
        $this->assertNull($machines['INJ-I1']['part_number']);
    }

    public function test_dashboard_plant_context_and_alert_scoping_by_machine_plant_and_date(): void
    {
        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $mKarawang = User::factory()->create(['name' => 'INJ-KW1', 'role_id' => $operatorRole->id]);
        $mKbn = User::factory()->create(['name' => 'INJ-KBN1', 'role_id' => $operatorRole->id]);

        MasterMachine::create(['name' => 'INJ-KW1', 'plant' => 'KARAWANG', 'is_active' => true]);
        MasterMachine::create(['name' => 'INJ-KBN1', 'plant' => 'KBN', 'is_active' => true]);

        $today = '2026-12-14';

        // Mould Change > 20m on both machines
        (new MouldChangeLog)->forceFill([
            'user_id' => $mKarawang->id,
            'item_code' => 'ITEM-KW',
            'pic' => 'Setter KW',
            'created_at' => $today . ' 08:00:00',
            'end_time' => $today . ' 08:30:00',
        ])->save();
        (new MouldChangeLog)->forceFill([
            'user_id' => $mKbn->id,
            'item_code' => 'ITEM-KBN',
            'pic' => 'Setter KBN',
            // 07:00–07:35 WIB the next morning still starts on the selected production day.
            'created_at' => '2026-12-15 00:00:00',
            'end_time' => '2026-12-15 00:35:00',
        ])->save();

        // Launcher defaults to ALL plants (2 long moulds)
        $launcherAll = $this->get(route('djoni.dashboard', ['date' => $today]));
        $launcherAll->assertOk();
        $launcherAll->assertViewHas('selectedPlant', 'ALL');
        $launcherAll->assertViewHas('longMouldCount', 2);

        // Selected machine scopes count to that machine (1 long mould)
        $machineView = $this->get(route('djoni.dashboard', [
            'date' => $today,
            'machine_name' => 'INJ-KW1',
            'plant' => 'KARAWANG',
        ]));
        $machineView->assertOk();
        $machineView->assertViewHas('longMouldCount', 1);

        // Alert endpoint supports machine_name, plant, and date-only (ALL)
        $byMachine = $this->getJson(route('production-dashboard.alerts.long-moulds', [
            'date' => $today,
            'machine_name' => 'INJ-KW1',
        ]));
        $byMachine->assertOk()->assertJsonCount(1);
        $this->assertSame('INJ-KW1', $byMachine->json('0.machine_name'));

        $byPlant = $this->getJson(route('production-dashboard.alerts.long-moulds', [
            'date' => $today,
            'plant' => 'KBN',
        ]));
        $byPlant->assertOk()->assertJsonCount(1);
        $this->assertSame('INJ-KBN1', $byPlant->json('0.machine_name'));

        $byDateOnly = $this->getJson(route('production-dashboard.alerts.long-moulds', [
            'date' => $today,
            'plant' => 'ALL',
        ]));
        $byDateOnly->assertOk()->assertJsonCount(2);
    }
}
