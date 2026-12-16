<?php

namespace Tests\Feature\Inspection;

use App\Livewire\Inspection\InspectionIndex;
use App\Models\Inspection\DetailInspectionReport;
use App\Models\Inspection\FirstInspection;
use App\Models\Inspection\InspectionDimension;
use App\Models\Inspection\InspectionJudgement;
use App\Models\Inspection\InspectionPackaging;
use App\Models\Inspection\InspectionQuantity;
use App\Models\Inspection\InspectionReport;
use App\Models\Inspection\InspectionSampling;
use App\Models\Inspection\SecondInspection;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class InspectionIndexTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'QC']);
        $this->user = User::factory()->create([
            'role_id' => $role->id,
            'email_verified_at' => now(),
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('inspection-reports.index'));
        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_access_index_page(): void
    {
        $response = $this->actingAs($this->user)->get(route('inspection-reports.index'));
        $response->assertOk();
        $response->assertSee('Plastic Injection IPQC Inspection Reports');
    }

    public function test_displays_inspection_reports_in_table(): void
    {
        InspectionReport::create([
            'document_number' => 'INSP-20261029-0001-TEST',
            'customer' => 'PT Daijo Industrial',
            'inspection_date' => now()->toDateString(),
            'part_number' => 'PART-999-ABC',
            'part_name' => 'WIDGET ALPHA',
            'weight' => 25.4,
            'weight_uom' => 'g',
            'material' => 'ABS',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => 'CAV-1',
            'machine_number' => 'INJ-01',
            'shift' => 1,
            'operator' => 'Budi',
            'inspector' => 'Siti',
        ]);

        Livewire::actingAs($this->user)
            ->test(InspectionIndex::class)
            ->call('loadData')
            ->assertSee('INSP-20261029-0001-TEST')
            ->assertSee('PT Daijo Industrial')
            ->assertSee('PART-999-ABC')
            ->assertSee('INJ-01');
    }

    public function test_filter_by_search_keyword(): void
    {
        InspectionReport::create([
            'document_number' => 'INSP-MATCH-0001',
            'customer' => 'Client A',
            'inspection_date' => now()->toDateString(),
            'part_number' => 'PART-MATCH-123',
            'part_name' => 'Matched Part',
            'weight' => 10.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'WHITE',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'M1',
            'shift' => 1,
            'operator' => 'Op1',
            'inspector' => 'Insp1',
        ]);

        InspectionReport::create([
            'document_number' => 'INSP-OTHER-0002',
            'customer' => 'Client B',
            'inspection_date' => now()->toDateString(),
            'part_number' => 'PART-OTHER-456',
            'part_name' => 'Other Part',
            'weight' => 10.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'WHITE',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'M1',
            'shift' => 1,
            'operator' => 'Op2',
            'inspector' => 'Insp2',
        ]);

        Livewire::actingAs($this->user)
            ->test(InspectionIndex::class)
            ->call('loadData')
            ->set('search', 'MATCH')
            ->assertSee('INSP-MATCH-0001')
            ->assertDontSee('INSP-OTHER-0002');
    }

    public function test_csv_export_returns_streamed_response(): void
    {
        InspectionReport::create([
            'document_number' => 'INSP-EXPORT-001',
            'customer' => 'Export Client',
            'inspection_date' => '2026-10-29',
            'part_number' => 'EXPORT-PART-01',
            'part_name' => 'Export Item',
            'weight' => 12.5,
            'weight_uom' => 'g',
            'material' => 'POM',
            'color' => 'RED',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'M2',
            'shift' => 2,
            'operator' => 'Op3',
            'inspector' => 'Insp3',
        ]);

        Livewire::actingAs($this->user)
            ->test(InspectionIndex::class)
            ->call('exportCsv')
            ->assertFileDownloaded();
    }

    public function test_filter_bar_progressive_disclosure_and_batch_apply(): void
    {
        $prodDate = app(\App\Services\InspectionDailyReportService::class)->getCurrentProductionDate();

        InspectionReport::create([
            'document_number' => 'INSP-SHIFT-1',
            'customer' => 'Customer A',
            'inspection_date' => $prodDate,
            'part_number' => 'PART-A',
            'part_name' => 'Part A',
            'weight' => 10.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'M1',
            'shift' => 1,
            'operator' => 'Op1',
            'inspector' => 'Insp1',
            'status' => 'submitted',
        ]);

        InspectionReport::create([
            'document_number' => 'INSP-SHIFT-2',
            'customer' => 'Customer B',
            'inspection_date' => $prodDate,
            'part_number' => 'PART-B',
            'part_name' => 'Part B',
            'weight' => 10.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'M1',
            'shift' => 2,
            'operator' => 'Op2',
            'inspector' => 'Insp2',
            'status' => 'draft',
        ]);

        // 1. Initially both today's production-day reports are visible (default preset: today)
        $test = Livewire::actingAs($this->user)
            ->test(InspectionIndex::class)
            ->call('loadData')
            ->assertSet('preset', 'today')
            ->assertSee('INSP-SHIFT-1')
            ->assertSee('INSP-SHIFT-2');

        // 2. Modify draftFilters (shift = 1) and apply batch
        $test->set('draftFilters.shift', '1')
            ->call('applyFilters')
            ->assertSee('INSP-SHIFT-1')
            ->assertDontSee('INSP-SHIFT-2');

        // 3. Remove shift filter pill
        $test->call('removeFilter', 'shift')
            ->assertSee('INSP-SHIFT-1')
            ->assertSee('INSP-SHIFT-2');

        // 4. Test Quick Date Presets & Reset back to today
        $test->call('setPreset', 'all')
            ->call('applyFilters')
            ->assertSet('preset', 'all')
            ->call('clearFilters')
            ->assertSet('preset', 'today')
            ->call('removeFilter', 'date')
            ->assertSet('preset', 'all');
    }

    public function test_default_preset_is_today_and_covers_all_shift_windows(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 10, 0, 0, 'Asia/Jakarta'));

        try {
            // Shift 1 on 2026-12-02 (belongs to 2026-12-02 production day)
            InspectionReport::create([
                'document_number' => 'INSP-TODAY-S1',
                'customer' => 'Customer A',
                'inspection_date' => '2026-12-02',
                'part_number' => 'PART-CURR',
                'part_name' => 'Current Day Shift 1',
                'weight' => 10.0,
                'weight_uom' => 'g',
                'material' => 'PP',
                'color' => 'BLACK',
                'tool_number_or_cav_number' => '1',
                'machine_number' => 'MC-01',
                'shift' => 1,
                'operator' => 'Op1',
                'inspector' => 'Insp1',
                'status' => 'submitted',
            ]);

            // Overnight Shift 3 on 2026-12-03 02:00 (belongs to 2026-12-02 production day 07:30..07:30+1)
            InspectionReport::create([
                'document_number' => 'INSP-TODAY-S3',
                'customer' => 'Customer A',
                'inspection_date' => '2026-12-03',
                'part_number' => 'PART-S3',
                'part_name' => 'Current Day Shift 3',
                'weight' => 10.0,
                'weight_uom' => 'g',
                'material' => 'PP',
                'color' => 'BLACK',
                'tool_number_or_cav_number' => '1',
                'machine_number' => 'MC-02',
                'shift' => 3,
                'operator' => 'Op2',
                'inspector' => 'Insp2',
                'status' => 'submitted',
            ]);
            DetailInspectionReport::create([
                'inspection_report_document_number' => 'INSP-TODAY-S3',
                'document_number' => 'DTL-TODAY-S3',
                'period' => 1,
                'start_datetime' => '2026-12-03 02:00:00',
                'end_datetime' => '2026-12-03 04:00:00',
            ]);

            // Previous day's overnight Shift 3 on 2026-12-02 02:00 (belongs to 2026-12-01, NOT 2026-12-02)
            InspectionReport::create([
                'document_number' => 'INSP-YEST-S3',
                'customer' => 'Customer A',
                'inspection_date' => '2026-12-02',
                'part_number' => 'PART-YEST-S3',
                'part_name' => 'Yesterday Shift 3',
                'weight' => 10.0,
                'weight_uom' => 'g',
                'material' => 'PP',
                'color' => 'BLACK',
                'tool_number_or_cav_number' => '1',
                'machine_number' => 'MC-03',
                'shift' => 3,
                'operator' => 'Op3',
                'inspector' => 'Insp3',
                'status' => 'submitted',
            ]);
            DetailInspectionReport::create([
                'inspection_report_document_number' => 'INSP-YEST-S3',
                'document_number' => 'DTL-YEST-S3',
                'period' => 1,
                'start_datetime' => '2026-12-02 02:00:00',
                'end_datetime' => '2026-12-02 04:00:00',
            ]);

            // Previous month report
            InspectionReport::create([
                'document_number' => 'INSP-PREV-MONTH',
                'customer' => 'Customer A',
                'inspection_date' => '2026-11-15',
                'part_number' => 'PART-PREV',
                'part_name' => 'Previous Month Part',
                'weight' => 10.0,
                'weight_uom' => 'g',
                'material' => 'PP',
                'color' => 'BLACK',
                'tool_number_or_cav_number' => '1',
                'machine_number' => 'MC-01',
                'shift' => 1,
                'operator' => 'Op1',
                'inspector' => 'Insp1',
                'status' => 'submitted',
            ]);

            // 1. Default: preset is 'today' with shiftWindow OFF (normal calendar date filter)
            $test = Livewire::actingAs($this->user)
                ->test(InspectionIndex::class)
                ->call('loadData')
                ->assertSet('preset', 'today')
                ->assertSet('shiftWindow', false)
                ->assertSee('INSP-TODAY-S1')
                ->assertSee('INSP-YEST-S3')
                ->assertDontSee('INSP-TODAY-S3')
                ->assertDontSee('INSP-PREV-MONTH');

            // 2. Toggle Shift Window ON via batch Apply Filter
            $test->set('draftShiftWindow', true)
                ->call('applyFilters')
                ->assertSet('shiftWindow', true)
                ->assertSee('Shift Window (07:30)')
                ->assertSee('INSP-TODAY-S1')
                ->assertSee('INSP-TODAY-S3')
                ->assertDontSee('INSP-YEST-S3')
                ->assertDontSee('INSP-PREV-MONTH');

            // 3. Remove shift_window pill -> returns to normal calendar filter
            $test->call('removeFilter', 'shift_window')
                ->assertSet('shiftWindow', false)
                ->assertSet('draftShiftWindow', false)
                ->assertSee('INSP-TODAY-S1')
                ->assertSee('INSP-YEST-S3')
                ->assertDontSee('INSP-TODAY-S3');

            // 4. Enable shiftWindow again then Reset via clearFilters()
            $test->set('draftShiftWindow', true)
                ->call('applyFilters')
                ->assertSet('shiftWindow', true)
                ->call('clearFilters')
                ->assertSet('shiftWindow', false)
                ->assertSet('draftShiftWindow', false)
                ->assertSet('preset', 'today');

            // 5. Switch to last_month
            $test->call('setPreset', 'last_month')
                ->call('applyFilters')
                ->assertSet('preset', 'last_month')
                ->assertSee('INSP-PREV-MONTH')
                ->assertDontSee('INSP-TODAY-S1');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_filter_by_machine_number_inspector_and_customer_dropdowns(): void
    {
        InspectionReport::create([
            'document_number' => 'INSP-FILTER-1',
            'customer' => 'PT Alpha',
            'inspection_date' => now()->toDateString(),
            'part_number' => 'PART-1',
            'part_name' => 'Part 1',
            'weight' => 10.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'INJ-01',
            'shift' => 1,
            'operator' => 'Op1',
            'inspector' => 'Andi',
            'status' => 'submitted',
        ]);

        InspectionReport::create([
            'document_number' => 'INSP-FILTER-2',
            'customer' => 'PT Beta',
            'inspection_date' => now()->toDateString(),
            'part_number' => 'PART-2',
            'part_name' => 'Part 2',
            'weight' => 10.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'INJ-02',
            'shift' => 1,
            'operator' => 'Op2',
            'inspector' => 'Budi',
            'status' => 'draft',
        ]);

        $test = Livewire::actingAs($this->user)
            ->test(InspectionIndex::class)
            ->call('loadData');

        $test->set('draftFilters.machine_number', 'INJ-01')
            ->call('applyFilters')
            ->assertSee('INSP-FILTER-1')
            ->assertDontSee('INSP-FILTER-2');

        $test->call('removeFilter', 'machine_number')
            ->set('draftFilters.inspector', 'Budi')
            ->call('applyFilters')
            ->assertSee('INSP-FILTER-2')
            ->assertDontSee('INSP-FILTER-1');

        $test->call('removeFilter', 'inspector')
            ->set('draftFilters.customer', 'PT Alpha')
            ->call('applyFilters')
            ->assertSee('INSP-FILTER-1')
            ->assertDontSee('INSP-FILTER-2');
    }

    public function test_global_search_matches_machine_number_and_inspector(): void
    {
        InspectionReport::create([
            'document_number' => 'INSP-SRCH-1',
            'customer' => 'PT Alpha',
            'inspection_date' => now()->toDateString(),
            'part_number' => 'PART-1',
            'part_name' => 'Part 1',
            'weight' => 10.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'INJ-99',
            'shift' => 1,
            'operator' => 'Op1',
            'inspector' => 'Siti',
            'status' => 'submitted',
        ]);

        InspectionReport::create([
            'document_number' => 'INSP-SRCH-2',
            'customer' => 'PT Beta',
            'inspection_date' => now()->toDateString(),
            'part_number' => 'PART-2',
            'part_name' => 'Part 2',
            'weight' => 10.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'INJ-02',
            'shift' => 1,
            'operator' => 'Op2',
            'inspector' => 'Rina',
            'status' => 'submitted',
        ]);

        Livewire::actingAs($this->user)
            ->test(InspectionIndex::class)
            ->call('loadData')
            ->set('search', 'INJ-99')
            ->assertSee('INSP-SRCH-1')
            ->assertDontSee('INSP-SRCH-2')
            ->set('search', 'Rina')
            ->assertSee('INSP-SRCH-2')
            ->assertDontSee('INSP-SRCH-1');
    }

    public function test_create_report_button_redirects_directly_when_no_draft_exists(): void
    {
        session()->flush();

        Livewire::actingAs($this->user)
            ->test(InspectionIndex::class)
            ->call('handleCreateClick')
            ->assertSet('showDraftModal', false)
            ->assertRedirect(route('inspection-reports.create'));
    }

    public function test_create_report_button_opens_modal_when_pending_draft_exists(): void
    {
        $docNum = 'INSP-MODAL-TEST-001';
        session([
            'stepHeaderSaved' => [
                'document_number' => $docNum,
                'customer' => 'PT Astra Daihatsu Motor',
                'inspection_date' => '2026-11-17',
                'part_number' => 'PART-MODAL-001',
                'machine_number' => 'MC-01',
                'shift' => 1,
                'operator' => 'Budi',
                'inspector' => 'Rini',
            ],
            'lastStepVisited' => 2,
        ]);

        Livewire::actingAs($this->user)
            ->test(InspectionIndex::class)
            ->call('handleCreateClick')
            ->assertSet('showDraftModal', true)
            ->assertSee('Draft Ditemukan')
            ->assertSee($docNum)
            ->assertSee('Lanjutkan Draft')
            ->assertSee('Mulai Laporan Baru');
    }

    public function test_modal_start_new_report_clears_session_and_redirects_with_new_flag(): void
    {
        session([
            'stepHeaderSaved' => [
                'document_number' => 'INSP-CLEAR-001',
                'part_number' => 'PART-CLEAR',
            ],
            'lastStepVisited' => 2,
        ]);

        Livewire::actingAs($this->user)
            ->test(InspectionIndex::class)
            ->set('showDraftModal', true)
            ->call('startNewReport')
            ->assertSet('showDraftModal', false)
            ->assertRedirect(route('inspection-reports.create', ['new' => 1]));

        $this->assertNull(session('stepHeaderSaved'));
    }

    public function test_modal_continue_draft_redirects_with_continue_flag(): void
    {
        session([
            'stepHeaderSaved' => [
                'document_number' => 'INSP-CONT-001',
                'part_number' => 'PART-CONT',
            ],
            'lastStepVisited' => 2,
        ]);

        Livewire::actingAs($this->user)
            ->test(InspectionIndex::class)
            ->set('showDraftModal', true)
            ->call('continueDraft')
            ->assertSet('showDraftModal', false)
            ->assertRedirect(route('inspection-reports.create', ['continue' => 1]));
    }

    public function test_user_can_delete_draft_report_and_its_children(): void
    {
        $docNum = 'INSP-DRAFT-DEL-001';
        $report = InspectionReport::create([
            'document_number' => $docNum,
            'customer' => 'Customer Draft',
            'inspection_date' => '2026-11-18',
            'part_number' => 'PART-DRAFT-DEL',
            'part_name' => 'Draft Part to Delete',
            'weight' => 10.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'M1',
            'shift' => 1,
            'operator' => 'Op1',
            'inspector' => 'QC-Insp',
            'status' => 'draft',
        ]);

        $detail = \App\Models\Inspection\DetailInspectionReport::create([
            'inspection_report_document_number' => $docNum,
            'document_number' => 'DIR-' . $docNum . '-1',
            'period' => 1,
            'start_datetime' => now(),
            'end_datetime' => now()->addHour(),
        ]);

        \App\Models\Inspection\FirstInspection::create([
            'detail_inspection_report_document_number' => $detail->document_number,
            'appearance' => 'OK',
            'weight' => 10.0,
            'weight_uom' => 'g',
        ]);

        $second = \App\Models\Inspection\SecondInspection::create([
            'detail_inspection_report_document_number' => $detail->document_number,
            'document_number' => 'SEC-' . $detail->document_number,
        ]);

        \App\Models\Inspection\InspectionPackaging::create([
            'second_inspection_document_number' => $second->document_number,
            'snp' => 100,
            'box_label' => 'LABEL',
            'judgement' => 'OK',
        ]);

        \App\Models\Inspection\InspectionDimension::create([
            'inspection_report_document_number' => $docNum,
            'actual_value' => 5.25,
        ]);

        \App\Models\Inspection\InspectionProblem::create([
            'inspection_report_document_number' => $docNum,
            'type' => 'Setting',
            'time' => '10:00:00',
            'cycle_time' => 30,
        ]);

        \App\Models\Inspection\InspectionQuantity::create([
            'inspection_report_document_number' => $docNum,
            'output_quantity' => 100,
            'pass_quantity' => 95,
            'pass_rate' => 95.0,
            'reject_quantity' => 5,
            'reject_rate' => 5.0,
            'sampling_quantity' => 5,
            'ng_sample_quantity' => 0,
            'ng_sample_rate' => 0.0,
        ]);

        session([
            'stepHeaderSaved' => [
                'document_number' => $docNum,
                'part_number' => 'PART-DRAFT-DEL',
            ],
        ]);

        Livewire::actingAs($this->user)
            ->test(InspectionIndex::class)
            ->call('deleteDraft', $report->id)
            ->assertSee("Draft laporan {$docNum} berhasil dihapus.");

        $this->assertDatabaseMissing('inspection_reports', ['id' => $report->id]);
        $this->assertDatabaseMissing('detail_inspection_reports', ['document_number' => $detail->document_number]);
        $this->assertDatabaseMissing('first_inspections', ['detail_inspection_report_document_number' => $detail->document_number]);
        $this->assertDatabaseMissing('second_inspections', ['document_number' => $second->document_number]);
        $this->assertDatabaseMissing('inspection_packagings', ['second_inspection_document_number' => $second->document_number]);
        $this->assertDatabaseMissing('inspection_dimensions', ['inspection_report_document_number' => $docNum]);
        $this->assertDatabaseMissing('inspection_problems', ['inspection_report_document_number' => $docNum]);
        $this->assertDatabaseMissing('inspection_quantities', ['inspection_report_document_number' => $docNum]);
        $this->assertNull(session('stepHeaderSaved'));
    }

    public function test_user_cannot_delete_submitted_report(): void
    {
        $report = InspectionReport::create([
            'document_number' => 'INSP-SUBMITTED-001',
            'customer' => 'Customer Submitted',
            'inspection_date' => '2026-11-18',
            'part_number' => 'PART-SUBMITTED',
            'part_name' => 'Submitted Part',
            'weight' => 10.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'M1',
            'shift' => 1,
            'operator' => 'Op1',
            'inspector' => 'QC-Insp',
            'status' => 'submitted',
        ]);

        Livewire::actingAs($this->user)
            ->test(InspectionIndex::class)
            ->call('deleteDraft', $report->id)
            ->assertForbidden();

        $this->assertDatabaseHas('inspection_reports', ['id' => $report->id]);
    }

    public function test_unauthorized_user_cannot_access_inspection_reports(): void
    {
        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $operator = User::factory()->create([
            'role_id' => $operatorRole->id,
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($operator)->get(route('inspection-reports.index'));
        $response->assertForbidden();
    }

    public function test_unauthorized_user_cannot_delete_draft_report(): void
    {
        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $operator = User::factory()->create([
            'role_id' => $operatorRole->id,
            'email_verified_at' => now(),
        ]);

        $report = InspectionReport::create([
            'document_number' => 'INSP-UNAUTH-DEL',
            'customer' => 'Customer A',
            'inspection_date' => '2026-11-18',
            'part_number' => 'PART-A',
            'part_name' => 'Part A',
            'weight' => 10.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'M1',
            'shift' => 1,
            'operator' => 'Op1',
            'inspector' => 'QC-Insp',
            'status' => 'draft',
        ]);

        Livewire::actingAs($operator)
            ->test(InspectionIndex::class)
            ->assertForbidden();

        $this->assertDatabaseHas('inspection_reports', ['id' => $report->id]);
    }

    public function test_read_only_user_can_view_and_export_but_cannot_create_or_delete_reports(): void
    {
        $viewerRole = Role::firstOrCreate(['name' => 'VIEWER']);
        $viewerRole->givePermission('view-quality-links');
        $viewer = User::factory()->create([
            'role_id' => $viewerRole->id,
            'email_verified_at' => now(),
        ]);

        $draft = InspectionReport::create([
            'document_number' => 'INSP-VIEWER-DRAFT',
            'customer' => 'Customer A',
            'inspection_date' => now()->toDateString(),
            'part_number' => 'PART-A',
            'part_name' => 'Part A',
            'weight' => 10.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'M1',
            'shift' => 1,
            'operator' => 'Op1',
            'inspector' => 'QC-Insp',
            'status' => 'draft',
        ]);

        $this->actingAs($viewer)
            ->get(route('inspection-reports.index'))
            ->assertOk();

        Livewire::actingAs($viewer)
            ->test(InspectionIndex::class)
            ->call('exportCsv')
            ->assertFileDownloaded();

        Livewire::actingAs($viewer)
            ->test(InspectionIndex::class)
            ->call('handleCreateClick')
            ->assertForbidden();

        Livewire::actingAs($viewer)
            ->test(InspectionIndex::class)
            ->call('startNewReport')
            ->assertForbidden();

        Livewire::actingAs($viewer)
            ->test(InspectionIndex::class)
            ->call('continueDraft')
            ->assertForbidden();

        Livewire::actingAs($viewer)
            ->test(InspectionIndex::class)
            ->call('deleteDraft', $draft->id)
            ->assertForbidden();

        $this->assertDatabaseHas('inspection_reports', ['id' => $draft->id]);
    }

    public function test_renders_daily_matrix_metrics_cycle_time_periods_gates_signatures_and_draft_fallback(): void
    {
        $submitted = InspectionReport::create([
            'document_number' => 'INSP-MTX-SUB',
            'customer' => 'PT Matrix',
            'inspection_date' => '2026-11-20',
            'part_number' => 'PN-MTX-1',
            'part_name' => 'Matrix Submitted Part',
            'weight' => 100.0,
            'weight_uom' => 'g',
            'production_cycle_time' => 30.0,
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => 'CAV-1',
            'machine_number' => 'MC-10',
            'shift' => 1,
            'operator' => 'Op1',
            'inspector' => 'Siti',
            'status' => 'submitted',
            'inspector_autograph' => 'Siti',
            'leader_autograph' => 'Leader',
            'head_autograph' => null,
        ]);

        InspectionQuantity::create([
            'inspection_report_document_number' => $submitted->document_number,
            'output_quantity' => 1000,
            'pass_quantity' => 980,
            'pass_rate' => 98.0,
            'reject_quantity' => 20,
            'reject_rate' => 2.0,
            'sampling_quantity' => 50,
            'ng_sample_quantity' => 2,
            'ng_sample_rate' => 4.0,
        ]);

        $d1 = DetailInspectionReport::create([
            'inspection_report_document_number' => $submitted->document_number,
            'document_number' => 'DIR-MTX-P1',
            'period' => 1,
            'start_datetime' => '2026-11-20 07:30:00',
            'end_datetime' => '2026-11-20 09:30:00',
        ]);
        FirstInspection::create([
            'detail_inspection_report_document_number' => $d1->document_number,
            'appearance' => 'NG',
            'remarks' => 'Flash',
            'weight' => 100.0,
            'weight_uom' => 'g',
            'production_cycle_time' => 31.0,
            'fitting_test' => 'OK',
        ]);

        $d2 = DetailInspectionReport::create([
            'inspection_report_document_number' => $submitted->document_number,
            'document_number' => 'DIR-MTX-P2',
            'period' => 2,
            'start_datetime' => '2026-11-20 09:30:00',
            'end_datetime' => '2026-11-20 11:30:00',
        ]);
        FirstInspection::create([
            'detail_inspection_report_document_number' => $d2->document_number,
            'appearance' => 'OK',
            'weight' => 100.0,
            'weight_uom' => 'g',
            'production_cycle_time' => 32.0,
            'fitting_test' => 'OK',
        ]);

        InspectionDimension::create([
            'inspection_report_document_number' => $submitted->document_number,
            'lower_limit' => 10.0,
            'upper_limit' => 10.5,
            'limit_uom' => 'mm',
            'actual_value' => 10.9,
            'judgement' => 'NG',
            'area' => 'Width',
            'remarks' => 'Oversize',
        ]);

        $sec1 = SecondInspection::create([
            'detail_inspection_report_document_number' => $d1->document_number,
            'document_number' => 'SEC-MTX-P1',
            'lot_size_quantity' => 500,
        ]);
        InspectionSampling::create([
            'second_inspection_document_number' => $sec1->document_number,
            'quantity' => 50,
            'box_label' => 'BOX-1',
            'appearance' => 'NG',
            'ng_quantity' => 2,
            'remarks' => 'Burn mark',
        ]);
        InspectionPackaging::create([
            'second_inspection_document_number' => $sec1->document_number,
            'snp' => 50,
            'box_label' => 'BOX-1',
            'judgement' => 'NG',
            'remarks' => 'Torn partition',
        ]);

        $draft = InspectionReport::create([
            'document_number' => 'INSP-MTX-DFT',
            'customer' => 'PT Draft',
            'inspection_date' => '2026-11-21',
            'part_number' => 'PN-MTX-2',
            'part_name' => 'Matrix Draft Part',
            'weight' => 80.0,
            'weight_uom' => 'g',
            'production_cycle_time' => 24.0,
            'material' => 'ABS',
            'color' => 'WHITE',
            'tool_number_or_cav_number' => 'CAV-2',
            'machine_number' => 'MC-11',
            'shift' => 2,
            'operator' => 'Op2',
            'inspector' => 'Budi',
            'status' => 'draft',
        ]);
        $draftDetail = DetailInspectionReport::create([
            'inspection_report_document_number' => $draft->document_number,
            'document_number' => 'DIR-DFT-P1',
            'period' => 1,
            'start_datetime' => '2026-11-21 15:30:00',
            'end_datetime' => '2026-11-21 17:30:00',
        ]);
        SecondInspection::create([
            'detail_inspection_report_document_number' => $draftDetail->document_number,
            'document_number' => 'SEC-DFT-P1',
            'lot_size_quantity' => 400,
        ]);
        InspectionJudgement::create([
            'detail_inspection_report_document_number' => $draftDetail->document_number,
            'pass_quantity' => 380,
            'reject_quantity' => 20,
        ]);

        Livewire::actingAs($this->user)
            ->withQueryParams(['preset' => 'all'])
            ->test(InspectionIndex::class)
            ->call('loadData')
            ->assertDontSee('>Columns<', false)
            ->assertSee('INSP-MTX-SUB')
            ->assertSee('Std 30s')
            ->assertSee('Act 31.5s')
            ->assertSee('1,000')
            ->assertSee('2.0%')
            ->assertSee('4 NG')
            ->assertSee('S1')
            ->assertSee('Submitted')
            ->assertSee('INSP-MTX-DFT')
            ->assertSee('400')
            ->assertSee('5.0%')
            ->assertSee('S2')
            ->assertSee('Lanjutkan');
    }

    public function test_sorts_reports_by_output_reject_date_shift_machine_and_part_number(): void
    {
        $rLow = InspectionReport::create([
            'document_number' => 'INSP-SORT-LOW',
            'customer' => 'Cust B',
            'inspection_date' => '2026-11-10',
            'part_number' => 'PN-B',
            'part_name' => 'Part B',
            'weight' => 50.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'MC-02',
            'shift' => 2,
            'operator' => 'Op1',
            'inspector' => 'Insp1',
            'status' => 'submitted',
        ]);
        InspectionQuantity::create([
            'inspection_report_document_number' => $rLow->document_number,
            'output_quantity' => 200,
            'pass_quantity' => 150,
            'pass_rate' => 75.0,
            'reject_quantity' => 50,
            'reject_rate' => 25.0,
            'sampling_quantity' => 20,
            'ng_sample_quantity' => 1,
            'ng_sample_rate' => 5.0,
        ]);

        $rHigh = InspectionReport::create([
            'document_number' => 'INSP-SORT-HIGH',
            'customer' => 'Cust A',
            'inspection_date' => '2026-11-12',
            'part_number' => 'PN-A',
            'part_name' => 'Part A',
            'weight' => 50.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'MC-01',
            'shift' => 1,
            'operator' => 'Op1',
            'inspector' => 'Insp2',
            'status' => 'submitted',
        ]);
        InspectionQuantity::create([
            'inspection_report_document_number' => $rHigh->document_number,
            'output_quantity' => 900,
            'pass_quantity' => 895,
            'pass_rate' => 99.44,
            'reject_quantity' => 5,
            'reject_rate' => 0.56,
            'sampling_quantity' => 20,
            'ng_sample_quantity' => 0,
            'ng_sample_rate' => 0.0,
        ]);

        $rZero = InspectionReport::create([
            'document_number' => 'INSP-SORT-ZERO',
            'customer' => 'Cust C',
            'inspection_date' => '2026-11-11',
            'part_number' => 'PN-C',
            'part_name' => 'Part C',
            'weight' => 50.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'MC-03',
            'shift' => 3,
            'operator' => 'Op1',
            'inspector' => 'Insp3',
            'status' => 'draft',
        ]);

        Livewire::actingAs($this->user)
            ->withQueryParams(['preset' => 'all'])
            ->test(InspectionIndex::class)
            ->call('loadData')
            ->call('sortBy', 'output_quantity')
            ->assertSeeInOrder([$rZero->document_number, $rLow->document_number, $rHigh->document_number])
            ->call('sortBy', 'output_quantity')
            ->assertSeeInOrder([$rHigh->document_number, $rLow->document_number, $rZero->document_number])
            ->call('sortBy', 'reject_quantity')
            ->assertSeeInOrder([$rZero->document_number, $rHigh->document_number, $rLow->document_number])
            ->call('sortBy', 'reject_quantity')
            ->assertSeeInOrder([$rLow->document_number, $rHigh->document_number, $rZero->document_number])
            ->call('sortBy', 'inspection_date')
            ->assertSeeInOrder([$rLow->document_number, $rZero->document_number, $rHigh->document_number])
            ->call('sortBy', 'shift')
            ->assertSeeInOrder([$rHigh->document_number, $rLow->document_number, $rZero->document_number])
            ->call('sortBy', 'machine_number')
            ->assertSeeInOrder([$rHigh->document_number, $rLow->document_number, $rZero->document_number])
            ->call('sortBy', 'part_number')
            ->assertSeeInOrder([$rHigh->document_number, $rLow->document_number, $rZero->document_number]);
    }

    public function test_export_csv_includes_enriched_matrix_columns_and_formula_neutralization(): void
    {
        $report = InspectionReport::create([
            'document_number' => 'INSP-CSV-01',
            'customer' => '=CMD()',
            'inspection_date' => '2026-11-25',
            'part_number' => 'PN-CSV-1',
            'part_name' => '+SUM(A1:A2)',
            'weight' => 100.0,
            'weight_uom' => 'g',
            'production_cycle_time' => 25.0,
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'MC-05',
            'shift' => 1,
            'operator' => 'Op-CSV',
            'inspector' => 'Siti',
            'status' => 'submitted',
            'inspector_autograph' => 'Siti',
            'leader_autograph' => null,
            'head_autograph' => 'Head',
        ]);

        InspectionQuantity::create([
            'inspection_report_document_number' => $report->document_number,
            'output_quantity' => 500,
            'pass_quantity' => 495,
            'pass_rate' => 99.0,
            'reject_quantity' => 5,
            'reject_rate' => 1.0,
            'sampling_quantity' => 32,
            'ng_sample_quantity' => 1,
            'ng_sample_rate' => 3.13,
        ]);

        $d1 = DetailInspectionReport::create([
            'inspection_report_document_number' => $report->document_number,
            'document_number' => 'DIR-CSV-P1',
            'period' => 1,
            'start_datetime' => '2026-11-25 07:30:00',
            'end_datetime' => '2026-11-25 09:30:00',
        ]);
        FirstInspection::create([
            'detail_inspection_report_document_number' => $d1->document_number,
            'appearance' => 'OK',
            'weight' => 100.0,
            'weight_uom' => 'g',
            'production_cycle_time' => 26.5,
            'fitting_test' => 'OK',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:15:30'));

        try {
            $csvResponse = Livewire::actingAs($this->user)
                ->withQueryParams(['preset' => 'all'])
                ->test(InspectionIndex::class)
                ->call('exportCsv');

            $csvResponse->assertFileDownloaded('inspection-reports-20261125-101530.csv');

            $csvContent = $csvResponse->effects['download']['content'] ?? null;
            $this->assertIsString($csvContent);
            $decoded = base64_decode($csvContent, true);
            $csvText = $decoded !== false ? $decoded : $csvContent;

            $this->assertStringContainsString('Std Cycle Time (s)', $csvText);
            $this->assertStringContainsString('Avg Actual Cycle Time (s)', $csvText);
            $this->assertStringContainsString('Periods Filled', $csvText);
            $this->assertStringContainsString('Output Qty', $csvText);
            $this->assertStringContainsString('FPI NG', $csvText);
            $this->assertStringContainsString("'=CMD()", $csvText);
            $this->assertStringContainsString("'+SUM(A1:A2)", $csvText);
            $this->assertStringContainsString('25,26.5,P1,500,495,5,99,1,32,1,3.1', $csvText);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_shift_filter_options_and_active_pill_use_mes_config_shifts(): void
    {
        config([
            'mes.shifts' => [
                1 => ['name' => 'Morning Shift', 'start' => '07:00', 'end' => '15:00'],
                2 => ['name' => 'Evening Shift', 'start' => '15:00', 'end' => '23:00'],
            ],
        ]);

        InspectionReport::create([
            'document_number' => 'INSP-SHFT-1',
            'customer' => 'Cust A',
            'inspection_date' => '2026-11-20',
            'part_number' => 'PN-1',
            'part_name' => 'Part 1',
            'weight' => 50.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'MC-01',
            'shift' => 1,
            'operator' => 'Op1',
            'inspector' => 'Insp1',
            'status' => 'submitted',
        ]);

        InspectionReport::create([
            'document_number' => 'INSP-SHFT-2',
            'customer' => 'Cust B',
            'inspection_date' => '2026-11-20',
            'part_number' => 'PN-2',
            'part_name' => 'Part 2',
            'weight' => 50.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'MC-02',
            'shift' => 2,
            'operator' => 'Op2',
            'inspector' => 'Insp2',
            'status' => 'submitted',
        ]);

        Livewire::actingAs($this->user)
            ->withQueryParams(['preset' => 'all'])
            ->test(InspectionIndex::class)
            ->call('loadData')
            ->assertSee('Morning Shift')
            ->assertSee('Evening Shift')
            ->assertDontSee('Shift 3')
            ->set('draftFilters.shift', '2')
            ->call('applyFilters')
            ->assertSee('INSP-SHFT-2')
            ->assertDontSee('INSP-SHFT-1');
    }

    public function test_url_query_parameters_are_sanitized_and_per_page_is_clamped(): void
    {
        Livewire::actingAs($this->user)
            ->withQueryParams([
                'perPage' => 99999,
                'preset' => 'all',
                'f' => [
                    'date_from' => 'not-a-date',
                    'date_to' => '2026-02-30',
                    'document_number' => ['nested-array'],
                    'status' => 'draft',
                ],
            ])
            ->test(InspectionIndex::class)
            ->call('loadData')
            ->assertSet('perPage', 10)
            ->assertSet('filters.date_from', '')
            ->assertSet('filters.date_to', '')
            ->assertSet('filters.document_number', '')
            ->assertSet('filters.status', 'draft')
            ->set('perPage', 0)
            ->assertSet('perPage', 10);

        Livewire::actingAs($this->user)
            ->withQueryParams([
                'preset' => 'bad_preset',
            ])
            ->test(InspectionIndex::class)
            ->assertSet('preset', 'today');
    }

    public function test_handles_empty_draft_exports_while_sorted_by_output_and_neutralizes_whitespace_formulas(): void
    {
        InspectionReport::create([
            'document_number' => 'INSP-EMPTY-DFT',
            'customer' => ' =CMD()',
            'inspection_date' => '2026-11-26',
            'part_number' => 'PN-EMPTY',
            'part_name' => "\n+SUM(1,2)",
            'weight' => 50.0,
            'weight_uom' => 'g',
            'production_cycle_time' => null,
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'MC-99',
            'shift' => 1,
            'operator' => 'Op1',
            'inspector' => 'Insp1',
            'status' => 'draft',
        ]);

        $submitted = InspectionReport::create([
            'document_number' => 'INSP-FULL-SRT',
            'customer' => 'PT Clean',
            'inspection_date' => '2026-11-26',
            'part_number' => 'PN-FULL',
            'part_name' => 'Full Part',
            'weight' => 50.0,
            'weight_uom' => 'g',
            'production_cycle_time' => 28.0,
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => '1',
            'machine_number' => 'MC-08',
            'shift' => 2,
            'operator' => 'Op2',
            'inspector' => 'Insp2',
            'status' => 'submitted',
        ]);

        InspectionQuantity::create([
            'inspection_report_document_number' => $submitted->document_number,
            'output_quantity' => 750,
            'pass_quantity' => 740,
            'pass_rate' => 98.7,
            'reject_quantity' => 10,
            'reject_rate' => 1.3,
            'sampling_quantity' => 32,
            'ng_sample_quantity' => 0,
            'ng_sample_rate' => 0.0,
        ]);

        $csvResponse = Livewire::actingAs($this->user)
            ->withQueryParams(['preset' => 'all'])
            ->test(InspectionIndex::class)
            ->call('loadData')
            ->assertSee('INSP-EMPTY-DFT')
            ->assertSee('Draft')
            ->call('sortBy', 'output_quantity')
            ->assertSeeInOrder(['INSP-EMPTY-DFT', 'INSP-FULL-SRT'])
            ->call('exportCsv');

        $csvContent = $csvResponse->effects['download']['content'] ?? null;
        $this->assertIsString($csvContent);
        $decoded = base64_decode($csvContent, true);
        $csvText = $decoded !== false ? $decoded : $csvContent;

        $this->assertStringContainsString("' =CMD()", $csvText);
        $this->assertStringContainsString("'\n+SUM(1,2)", $csvText);
        $this->assertStringContainsString('INSP-EMPTY-DFT', $csvText);
        $this->assertStringContainsString('INSP-FULL-SRT', $csvText);
    }

    public function test_operator_role_auto_filters_machine_number_and_allows_override(): void
    {
        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $operatorRole->givePermission('view-quality-links');
        $operatorUser = User::factory()->create([
            'name' => 'inj-05',
            'role_id' => $operatorRole->id,
            'email_verified_at' => now(),
        ]);

        InspectionReport::create([
            'document_number' => 'INSP-OP-05',
            'customer' => 'PT Daijo Industrial',
            'inspection_date' => now()->toDateString(),
            'part_number' => 'PART-05',
            'part_name' => 'PART 05',
            'weight' => 10,
            'weight_uom' => 'g',
            'material' => 'ABS',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => 'CAV-1',
            'machine_number' => 'INJ-05',
            'shift' => 1,
            'operator' => 'Budi',
            'inspector' => 'Siti',
        ]);

        InspectionReport::create([
            'document_number' => 'INSP-OP-06',
            'customer' => 'PT Daijo Industrial',
            'inspection_date' => now()->toDateString(),
            'part_number' => 'PART-06',
            'part_name' => 'PART 06',
            'weight' => 10,
            'weight_uom' => 'g',
            'material' => 'ABS',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => 'CAV-1',
            'machine_number' => 'INJ-06',
            'shift' => 1,
            'operator' => 'Budi',
            'inspector' => 'Siti',
        ]);

        Livewire::actingAs($operatorUser)
            ->test(InspectionIndex::class)
            ->assertSet('filters.machine_number', 'INJ-05')
            ->assertSet('draftFilters.machine_number', 'INJ-05')
            ->call('loadData')
            ->assertSee('INSP-OP-05')
            ->assertDontSee('INSP-OP-06')
            ->set('draftFilters.machine_number', '')
            ->call('applyFilters')
            ->assertSee('INSP-OP-05')
            ->assertSee('INSP-OP-06')
            ->call('clearFilters')
            ->assertSet('filters.machine_number', 'INJ-05');
    }

    public function test_csv_export_includes_part_weight_and_first_piece_weights_per_period(): void
    {
        $superUser = User::factory()->create([
            'role_id' => $this->user->role_id,
            'is_superuser' => true,
            'email_verified_at' => now(),
        ]);

        $report = InspectionReport::create([
            'document_number' => 'INSP-CSV-WT-01',
            'customer' => 'PT Daijo Industrial',
            'inspection_date' => now()->toDateString(),
            'part_number' => 'PART-WT-01',
            'part_name' => 'WEIGHT PART',
            'weight' => 54.2,
            'weight_uom' => 'g',
            'material' => 'ABS',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => 'CAV-1',
            'machine_number' => 'INJ-01',
            'shift' => 1,
            'operator' => 'Budi',
            'inspector' => 'Siti',
            'production_cycle_time' => 30.0,
            'status' => 'submitted',
        ]);

        foreach ([1 => 54.1, 2 => 55.3, 4 => 58.9] as $period => $fpiWeight) {
            $detail = DetailInspectionReport::create([
                'inspection_report_document_number' => $report->document_number,
                'document_number' => "DTL-WT-P{$period}",
                'period' => $period,
                'start_datetime' => now()->toDateString() . ' 07:30:00',
                'end_datetime' => now()->toDateString() . ' 09:30:00',
            ]);

            FirstInspection::create([
                'detail_inspection_report_document_number' => $detail->document_number,
                'appearance' => 'OK',
                'weight' => $fpiWeight,
                'weight_uom' => 'g',
                'production_cycle_time' => 31.0,
            ]);
        }

        $csvResponse = Livewire::actingAs($superUser)
            ->test(InspectionIndex::class)
            ->call('exportCsv');

        $csvContent = $csvResponse->effects['download']['content'] ?? null;
        $this->assertIsString($csvContent);
        $decoded = base64_decode($csvContent, true);
        $csvText = $decoded !== false ? $decoded : $csvContent;

        $this->assertStringContainsString('"Part Weight","Weight UOM","FPI P1 Weight","FPI P2 Weight","FPI P3 Weight","FPI P4 Weight"', $csvText);
        $this->assertStringContainsString(',30,31,54.2,g,54.1,55.3,,58.9,', $csvText);
    }
}
