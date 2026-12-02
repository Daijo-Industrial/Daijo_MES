<?php

namespace Tests\Feature;

use App\Models\DailyItemCode;
use App\Models\Inspection\DetailInspectionReport;
use App\Models\Inspection\FirstInspection;
use App\Models\Inspection\InspectionJudgement;
use App\Models\Inspection\InspectionReport;
use App\Models\MachineJob;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductionDayDashboardIpqcIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_displays_linked_ipqc_period_summary_strictly_by_dic_id(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $machineUser = User::factory()->create(['name' => 'TEST-IPQC-MC01']);
        MachineJob::create(['user_id' => $machineUser->id]);

        $today = Carbon::now()->toDateString();

        $dailyItem = DailyItemCode::create([
            'user_id' => $machineUser->id,
            'schedule_date' => $today,
            'item_code' => 'PART-IPQC-01',
            'quantity' => 500,
            'actual_quantity' => 120,
            'shift' => 1,
            'start_date' => $today,
            'start_time' => '08:00:00',
            'end_date' => $today,
            'end_time' => '16:00:00',
        ]);

        // Linked report (should appear)
        $linkedReport = InspectionReport::create([
            'document_number' => 'INSP-LINKED-001',
            'dic_id' => $dailyItem->id,
            'customer' => 'PT Daijo Industrial',
            'inspection_date' => $today,
            'part_number' => 'PART-IPQC-01',
            'part_name' => 'BRACKET TEST',
            'weight' => 18.5,
            'weight_uom' => 'g',
            'material' => 'ABS',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => 'CAV-1',
            'production_cycle_time' => 24.5,
            'machine_number' => 'TEST-IPQC-MC01',
            'shift' => 1,
            'operator' => 'Operator 1',
            'inspector' => 'Inspector A',
            'status' => 'submitted',
        ]);

        $detailP1 = DetailInspectionReport::create([
            'inspection_report_document_number' => $linkedReport->document_number,
            'document_number' => 'DET-LINKED-001-P1',
            'period' => 1,
            'start_datetime' => Carbon::parse($today . ' 08:00:00', 'Asia/Jakarta')->setTimezone('UTC'),
            'end_datetime' => Carbon::parse($today . ' 09:30:00', 'Asia/Jakarta')->setTimezone('UTC'),
        ]);

        FirstInspection::create([
            'detail_inspection_report_document_number' => $detailP1->document_number,
            'appearance' => 'OK',
            'fitting_test' => 'PASS',
            'weight' => 18.4,
            'weight_uom' => 'g',
            'production_cycle_time' => 24.2,
        ]);

        InspectionJudgement::create([
            'detail_inspection_report_document_number' => $detailP1->document_number,
            'pass_quantity' => 115,
            'reject_quantity' => 5,
        ]);

        // Unlinked report on same machine/date (should NOT appear due to strict dic_id matching)
        InspectionReport::create([
            'document_number' => 'INSP-UNLINKED-999',
            'dic_id' => null,
            'customer' => 'PT Daijo Industrial',
            'inspection_date' => $today,
            'part_number' => 'PART-UNLINKED',
            'part_name' => 'SHOULD NOT SHOW',
            'weight' => 10,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'WHITE',
            'tool_number_or_cav_number' => 'CAV-2',
            'machine_number' => 'TEST-IPQC-MC01',
            'shift' => 2,
            'operator' => 'Operator 2',
            'inspector' => 'Inspector B',
            'status' => 'draft',
        ]);

        $response = $this->get(route('djoni.dashboard', [
            'machine_name' => 'TEST-IPQC-MC01',
            'date' => $today,
        ]));

        $response->assertOk();
        $response->assertSee('IPQC Period Summary');
        $response->assertSee('INSP-LINKED-001');
        $response->assertSee(route('inspection-reports.show', $linkedReport->id));
        $response->assertSee('BRACKET TEST');
        $response->assertSee('Inspector A');
        $response->assertSee('Submitted');
        $response->assertSee('P1');
        $response->assertSee('08:00 - 09:30');
        $response->assertSee('115');
        $response->assertSee('24.2s');
        $response->assertDontSee('INSP-UNLINKED-999');
    }

    public function test_displays_empty_state_when_no_ipqc_report_linked(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $machineUser = User::factory()->create(['name' => 'TEST-IPQC-EMPTY']);
        MachineJob::create(['user_id' => $machineUser->id]);

        $today = Carbon::now()->toDateString();

        DailyItemCode::create([
            'user_id' => $machineUser->id,
            'schedule_date' => $today,
            'item_code' => 'PART-NO-IPQC',
            'quantity' => 100,
            'actual_quantity' => 0,
            'shift' => 1,
            'start_date' => $today,
            'start_time' => '08:00:00',
            'end_date' => $today,
            'end_time' => '16:00:00',
        ]);

        $response = $this->get(route('djoni.dashboard', [
            'machine_name' => 'TEST-IPQC-EMPTY',
            'date' => $today,
        ]));

        $response->assertOk();
        $response->assertSee('IPQC Period Summary');
        $response->assertSee('No IPQC inspection reports linked to this machine\'s schedule for this date.', false);
    }
}
