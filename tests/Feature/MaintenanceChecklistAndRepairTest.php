<?php

namespace Tests\Feature;

use App\Models\MaintenanceCheckDetail;
use App\Models\MaintenanceCheckItem;
use App\Models\OperatorUser;
use App\Models\RepairMachineLog;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MaintenanceChecklistAndRepairTest extends TestCase
{
    use DatabaseTransactions;

    private function getMachineUser(): User
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);

        return User::firstOrCreate(
            ['name' => '0350F'],
            [
                'email' => '0350f_maint_test@daijo.co.id',
                'username' => '0350f_maint_test',
                'password' => bcrypt('password'),
                'role_id' => $role->id,
                'is_active' => true,
            ]
        );
    }

    public function test_get_today_data_flags_weekly_on_monday_and_two_weeks_on_1_15_28(): void
    {
        $machine = $this->getMachineUser();

        // Monday (2026-12-07)
        $this->actingAs($machine)
            ->getJson("/maintenance-checklist/today/{$machine->id}?date=2026-12-07")
            ->assertOk()
            ->assertJson([
                'weekly_required' => true,
                'two_weeks_required' => false,
            ]);

        // 15th (Tuesday 2026-12-15)
        $this->actingAs($machine)
            ->getJson("/maintenance-checklist/today/{$machine->id}?date=2026-12-15")
            ->assertOk()
            ->assertJson([
                'weekly_required' => false,
                'two_weeks_required' => true,
            ]);

        // 1st (2026-12-01) and 28th (Monday 2026-12-28)
        $this->actingAs($machine)
            ->getJson("/maintenance-checklist/today/{$machine->id}?date=2026-12-01")
            ->assertOk()
            ->assertJson([
                'weekly_required' => false,
                'two_weeks_required' => true,
            ]);

        $this->actingAs($machine)
            ->getJson("/maintenance-checklist/today/{$machine->id}?date=2026-12-28")
            ->assertOk()
            ->assertJson([
                'weekly_required' => true,
                'two_weeks_required' => true,
            ]);
    }

    public function test_store_checklist_requires_weekly_on_monday_and_saves_ng_remarks_without_approved_by(): void
    {
        $machine = $this->getMachineUser();

        $dailyItem = MaintenanceCheckItem::create([
            'item_name' => 'Machine condition Test',
            'period' => 'Daily',
            'kriteria' => 'Predictive',
            'standard' => 'Berfungsi',
            'input_type' => 'ok_ng',
            'sort_order' => 1,
        ]);

        $weeklyItem = MaintenanceCheckItem::create([
            'item_name' => 'Grease Kolin Test',
            'period' => 'Weekly',
            'kriteria' => 'Predictive',
            'standard' => 'Sesuai Standar',
            'input_type' => 'ok_ng',
            'sort_order' => 12,
        ]);

        // Freeze time to Monday 2026-12-07 10:00 WIB
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 10, 0, 0, 'Asia/Jakarta'));

        try {
            // 1. Skipping Weekly item on Monday must return 422
            $this->actingAs($machine)
                ->postJson('/maintenance-checklist/save', [
                    'machine_id' => $machine->id,
                    'prepared_by' => 'BUDI MAINTENANCE',
                    'items' => [
                        $dailyItem->id => ['value' => 'OK', 'remarks' => ''],
                        $weeklyItem->id => ['value' => '-', 'remarks' => ''],
                    ],
                ])
                ->assertStatus(422)
                ->assertJson(['success' => false]);

            // 2. Answering Weekly item and NG with remark without approved_by succeeds
            $this->actingAs($machine)
                ->postJson('/maintenance-checklist/save', [
                    'machine_id' => $machine->id,
                    'prepared_by' => 'BUDI MAINTENANCE',
                    'items' => [
                        $dailyItem->id => ['value' => 'NG', 'remarks' => 'Bunyi kasar pada motor'],
                        $weeklyItem->id => ['value' => 'OK', 'remarks' => ''],
                    ],
                ])
                ->assertOk()
                ->assertJson(['success' => true]);

            $detail = MaintenanceCheckDetail::where('item_id', $dailyItem->id)->latest('id')->first();
            $this->assertNotNull($detail);
            $this->assertSame('NG', $detail->value);
            $this->assertFalse((bool) $detail->is_normal);
            $this->assertSame('Bunyi kasar pada motor', $detail->remarks);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_store_checklist_requires_two_weeks_on_day_1_15_28(): void
    {
        $machine = $this->getMachineUser();

        $twoWeeksItem = MaintenanceCheckItem::create([
            'item_name' => 'Motor Hidrolik Test',
            'period' => 'Two weeks',
            'kriteria' => 'Predictive',
            'standard' => 'Suara halus',
            'input_type' => 'ok_ng',
            'sort_order' => 14,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

        try {
            $this->actingAs($machine)
                ->postJson('/maintenance-checklist/save', [
                    'machine_id' => $machine->id,
                    'prepared_by' => 'BUDI MAINTENANCE',
                    'items' => [
                        $twoWeeksItem->id => ['value' => '-', 'remarks' => ''],
                    ],
                ])
                ->assertStatus(422)
                ->assertJson(['success' => false]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_repair_machine_can_start_without_schedule_with_reason(): void
    {
        $machine = $this->getMachineUser();
        OperatorUser::create([
            'name' => 'ANDI MAINT',
            'password' => '1234',
            'department' => '351',
            'position' => 'Maintenance',
        ]);

        // Machine has NO DailyItemCode or MachineJob schedule
        $response = $this->actingAs($machine)->postJson(route('repair.machine.start'), [
            'pic_name' => 'ANDI MAINT',
            'item_code' => 'NON-SCHEDULE',
            'problem' => 'Perbaikan pompa hidrolik bocor',
        ]);

        $response->assertOk()
            ->assertJson(['message' => 'Repair Machine started']);

        $log = RepairMachineLog::where('user_id', $machine->id)->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('NON-SCHEDULE', $log->item_code);
        $this->assertSame('Perbaikan pompa hidrolik bocor', $log->problem);
        $this->assertSame('ANDI MAINT', $log->pic);
    }
}
