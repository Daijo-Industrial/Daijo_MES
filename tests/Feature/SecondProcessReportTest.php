<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\FirstPieceInspection;
use App\Models\MasterBusinessPartner;
use App\Models\MasterCustomerDelivery;
use App\Models\MasterListItem;
use App\Models\PermissionGroup;
use App\Models\Role;
use App\Models\SecondProcessNgRecord;
use App\Models\SecondProcessReport;
use App\Models\SecondProcessTrouble;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecondProcessReportTest extends TestCase
{
    use RefreshDatabase;

    protected Role $adminRole;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminRole = Role::firstOrCreate(['name' => 'ADMIN']);

        MasterCustomerDelivery::create([
            'customer_code' => 'CUST-TOYOTA',
            'customer_name' => 'Toyota Motor Corp',
        ]);
    }

    /**
     * Test index page requires authentication.
     */
    public function test_index_page_requires_authentication(): void
    {
        $response = $this->get(route('second-process-reports.index'));
        $response->assertRedirect('/login');
    }

    /**
     * Test index page is accessible for authenticated users.
     */
    public function test_index_page_is_accessible_to_authenticated_users(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $response = $this->actingAs($user)->get(route('second-process-reports.index'));
        $response->assertOk();
        $response->assertSee('Quick Presets:');
        $response->assertSee('Today');
        $response->assertSee('Yesterday');
        $response->assertSee('This Week');
        $response->assertSee('This Month');
        $response->assertSee('Part Name');
    }

    /**
     * Test index page displays part name in the table.
     */
    public function test_index_page_displays_part_name(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        SecondProcessReport::create([
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PN-INDEX-TEST',
            'part_name' => 'Custom Front Bumper Part Name',
            'model' => 'Model X',
            'customer' => 'Toyota Motor Corp',
            'target_per_hour' => 100,
            'sisa_input' => 25,
            'sisa_input_remark' => 'Leftover from lot A',
            'status' => 'submitted',
        ]);

        $response = $this->actingAs($user)->get(route('second-process-reports.index'));
        $response->assertOk();
        $response->assertSee('Custom Front Bumper Part Name');
        $response->assertSee('Sisa Input');
        $response->assertSee('+25');
        $response->assertSee('filter-loading-overlay');
        $response->assertSee('<select name="customer"', false);
    }

    /**
     * Test quick filter date presets (today, yesterday, this_month).
     */
    public function test_index_page_filters_by_quick_date_presets(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $todayDate = now()->toDateString();
        $yesterdayDate = now()->subDay()->toDateString();
        $olderDate = now()->subDays(40)->toDateString();

        $todayReport = SecondProcessReport::create([
            'date' => $todayDate,
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-PRESET-TODAY',
            'customer' => 'Toyota Motor Corp',
        ]);

        $yesterdayReport = SecondProcessReport::create([
            'date' => $yesterdayDate,
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-PRESET-YEST',
            'customer' => 'Toyota Motor Corp',
        ]);

        $olderReport = SecondProcessReport::create([
            'date' => $olderDate,
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-PRESET-OLDER',
            'customer' => 'Toyota Motor Corp',
        ]);

        // 1. Preset Today
        $resToday = $this->get(route('second-process-reports.index', ['preset' => 'today']));
        $resToday->assertOk();
        $resToday->assertSee('PART-PRESET-TODAY');
        $resToday->assertDontSee('PART-PRESET-YEST');
        $resToday->assertDontSee('PART-PRESET-OLDER');
        $resToday->assertSee('Custom Range');
        $resToday->assertSee('showCustomDates: false', false);
        $resToday->assertSee('applyCustomDateIfComplete()');

        // 2. Preset Yesterday
        $resYest = $this->get(route('second-process-reports.index', ['preset' => 'yesterday']));
        $resYest->assertOk();
        $resYest->assertSee('PART-PRESET-YEST');
        $resYest->assertDontSee('PART-PRESET-TODAY');
        $resYest->assertDontSee('PART-PRESET-OLDER');

        // 3. Preset This Month
        $resMonth = $this->get(route('second-process-reports.index', ['preset' => 'this_month']));
        $resMonth->assertOk();
        $resMonth->assertSee('PART-PRESET-TODAY');
        $resMonth->assertDontSee('PART-PRESET-OLDER');

        // 4. Custom date_from and date_to takes precedence over preset
        $resCustom = $this->get(route('second-process-reports.index', [
            'preset' => 'today',
            'date_from' => $olderDate,
            'date_to' => $olderDate,
        ]));
        $resCustom->assertOk();
        $resCustom->assertSee('PART-PRESET-OLDER');
        $resCustom->assertDontSee('PART-PRESET-TODAY');
        $resCustom->assertViewHas('activePreset', 'custom');
        $resCustom->assertSee('showCustomDates: true', false);
        $resCustom->assertSee('value="' . $olderDate . '"', false);

        // 5. Default first-time landing with no parameters defaults to this_month
        $resDefault = $this->get(route('second-process-reports.index'));
        $resDefault->assertOk();
        $resDefault->assertViewHas('activePreset', 'this_month');
        $resDefault->assertSee('PART-PRESET-TODAY');
        $resDefault->assertDontSee('PART-PRESET-OLDER');

        // 6. Explicit preset 'all' clears date filter
        $resAll = $this->get(route('second-process-reports.index', ['preset' => 'all']));
        $resAll->assertOk();
        $resAll->assertViewHas('activePreset', null);
        $resAll->assertSee('PART-PRESET-TODAY');
        $resAll->assertSee('PART-PRESET-OLDER');
    }

    /**
     * Test quick filter preset persists when user submits other filters with empty date inputs.
     */
    public function test_index_page_persists_quick_filter_preset_when_submitting_other_filters(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $todayDate = now()->toDateString();
        $olderDate = now()->subDays(40)->toDateString();

        SecondProcessReport::create([
            'date' => $todayDate,
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-LINE1-TODAY',
            'customer' => 'Toyota Motor Corp',
        ]);

        SecondProcessReport::create([
            'date' => $todayDate,
            'unit_line' => 'Line 2',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-LINE2-TODAY',
            'customer' => 'Toyota Motor Corp',
        ]);

        SecondProcessReport::create([
            'date' => $olderDate,
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-LINE1-OLD',
            'customer' => 'Toyota Motor Corp',
        ]);

        // 1. Initial page landing defaults to this_month and renders hidden preset input
        $resLanding = $this->get(route('second-process-reports.index'));
        $resLanding->assertOk();
        $resLanding->assertViewHas('activePreset', 'this_month');
        $resLanding->assertSee('name="preset" id="filter-preset-input" value="this_month"', false);

        // 2. User filters by Unit Line with preset 'today' and empty date inputs
        $resTodayFilter = $this->get(route('second-process-reports.index', [
            'preset' => 'today',
            'date_from' => '',
            'date_to' => '',
            'unit_line' => 'Line 1',
        ]));
        $resTodayFilter->assertOk();
        $resTodayFilter->assertViewHas('activePreset', 'today');
        $resTodayFilter->assertSee('name="preset" id="filter-preset-input" value="today"', false);
        $resTodayFilter->assertSee('PART-LINE1-TODAY');
        $resTodayFilter->assertDontSee('PART-LINE2-TODAY');
        $resTodayFilter->assertDontSee('PART-LINE1-OLD');

        // 3. User filters with preset 'this_month' and empty date inputs
        $resMonthFilter = $this->get(route('second-process-reports.index', [
            'preset' => 'this_month',
            'date_from' => '',
            'date_to' => '',
            'unit_line' => 'Line 2',
        ]));
        $resMonthFilter->assertOk();
        $resMonthFilter->assertViewHas('activePreset', 'this_month');
        $resMonthFilter->assertSee('name="preset" id="filter-preset-input" value="this_month"', false);
        $resMonthFilter->assertSee('PART-LINE2-TODAY');
        $resMonthFilter->assertDontSee('PART-LINE1-TODAY');
        $resMonthFilter->assertDontSee('PART-LINE1-OLD');

        // 4. Custom range persists custom dates and displays custom inputs populated
        $resCustomFilter = $this->get(route('second-process-reports.index', [
            'preset' => 'custom',
            'date_from' => $olderDate,
            'date_to' => $olderDate,
            'unit_line' => 'Line 1',
        ]));
        $resCustomFilter->assertOk();
        $resCustomFilter->assertViewHas('activePreset', 'custom');
        $resCustomFilter->assertSee('name="preset" id="filter-preset-input" value="custom"', false);
        $resCustomFilter->assertSee('PART-LINE1-OLD');
        $resCustomFilter->assertDontSee('PART-LINE1-TODAY');
        $resCustomFilter->assertSee('value="' . $olderDate . '"', false);
    }

    /**
     * Test filtering reports by customer distinct list and handling N/A.
     */
    public function test_index_page_filters_by_customer_distinct_list(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $report1 = SecondProcessReport::create([
            'date' => now()->toDateString(),
            'unit_line' => 'Line A',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-CUST-TOYOTA',
            'customer' => 'PT Toyota Tsusho',
        ]);

        $report2 = SecondProcessReport::create([
            'date' => now()->toDateString(),
            'unit_line' => 'Line B',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-CUST-DENSO',
            'customer' => 'PT Denso Indonesia',
        ]);

        $report3 = SecondProcessReport::create([
            'date' => now()->toDateString(),
            'unit_line' => 'Buffing 1',
            'shift' => '1',
            'process_prod' => 'Buffing',
            'part_number' => 'PART-CUST-NA',
            'customer' => 'N/A',
        ]);

        // 1. Unfiltered index passes distinct customers list from reports to view
        $res = $this->get(route('second-process-reports.index'));
        $res->assertOk();
        $res->assertViewHas('customers', function ($customers) {
            return $customers->contains('PT Toyota Tsusho')
                && $customers->contains('PT Denso Indonesia')
                && $customers->contains('N/A');
        });
        $res->assertSee('PART-CUST-TOYOTA');
        $res->assertSee('PART-CUST-DENSO');
        $res->assertSee('PART-CUST-NA');

        // 2. Filter by PT Toyota Tsusho
        $resToyota = $this->get(route('second-process-reports.index', ['customer' => 'PT Toyota Tsusho']));
        $resToyota->assertOk();
        $resToyota->assertSee('PART-CUST-TOYOTA');
        $resToyota->assertDontSee('PART-CUST-DENSO');
        $resToyota->assertDontSee('PART-CUST-NA');

        // 3. Filter by N/A
        $resNa = $this->get(route('second-process-reports.index', ['customer' => 'N/A']));
        $resNa->assertOk();
        $resNa->assertSee('PART-CUST-NA');
        $resNa->assertDontSee('PART-CUST-TOYOTA');
        $resNa->assertDontSee('PART-CUST-DENSO');
    }

    /**
     * Test filtering reports by customer industry (Sektor Industri) and group of expected customers.
     */
    public function test_index_page_filters_by_customer_industry_sector(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        MasterBusinessPartner::create([
            'bp_code' => 'BP-AUTO-01',
            'bp_name' => 'PT Astra Honda Motor',
            'category' => MasterBusinessPartner::CATEGORY_CUSTOMER,
            'industry' => MasterBusinessPartner::INDUSTRY_AUTOMOTIVE,
        ]);

        MasterBusinessPartner::create([
            'bp_code' => 'BP-ELEC-01',
            'bp_name' => 'PT Sharp Electronics',
            'category' => MasterBusinessPartner::CATEGORY_CUSTOMER,
            'industry' => MasterBusinessPartner::INDUSTRY_ELECTRONICS,
        ]);

        MasterBusinessPartner::create([
            'bp_code' => 'BP-MOLD-01',
            'bp_name' => 'PT Honda Lock Indonesia',
            'category' => MasterBusinessPartner::CATEGORY_CUSTOMER,
            'industry' => MasterBusinessPartner::INDUSTRY_MOULDING,
        ]);

        SecondProcessReport::create([
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-AHM',
            'customer' => 'PT Astra Honda Motor',
            'jumlah_output' => 500,
            'jumlah_ok' => 490,
            'jumlah_ng' => 10,
        ]);

        SecondProcessReport::create([
            'date' => now()->toDateString(),
            'unit_line' => 'Line 2',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-SHARP',
            'customer' => 'PT Sharp Electronics',
            'jumlah_output' => 300,
            'jumlah_ok' => 295,
            'jumlah_ng' => 5,
        ]);

        SecondProcessReport::create([
            'date' => now()->toDateString(),
            'unit_line' => 'Buffing 1',
            'shift' => '1',
            'process_prod' => 'Buffing',
            'part_number' => 'PART-HLI',
            'customer' => 'PT Honda Lock Indonesia',
            'jumlah_output' => 200,
            'jumlah_ok' => 200,
            'jumlah_ng' => 0,
        ]);

        // 1. Unfiltered page shows all and renders Sektor Industri filter before Customer
        $resAll = $this->get(route('second-process-reports.index'));
        $resAll->assertOk();
        $resAll->assertViewHas('industries');
        $resAll->assertViewHas('selectedIndustry', null);
        $resAll->assertSee('PART-AHM');
        $resAll->assertSee('PART-SHARP');
        $resAll->assertSee('PART-HLI');
        $resAll->assertSee('name="industry"', false);
        $resAll->assertSee('name="customer"', false);

        // Verify order: Sektor Industri appears before Customer in DOM
        $content = $resAll->getContent();
        $industryPos = strpos($content, 'name="industry"');
        $customerPos = strpos($content, 'name="customer"');
        $this->assertNotFalse($industryPos);
        $this->assertNotFalse($customerPos);
        $this->assertLessThan($customerPos, $industryPos, 'Sektor Industri filter must appear before Customer filter in DOM');

        // 2. Filter by AUTOMOTIVE sector
        $resAuto = $this->get(route('second-process-reports.index', ['industry' => 'AUTOMOTIVE']));
        $resAuto->assertOk();
        $resAuto->assertViewHas('selectedIndustry', 'AUTOMOTIVE');
        $resAuto->assertSee('PART-AHM');
        $resAuto->assertDontSee('PART-SHARP');
        $resAuto->assertDontSee('PART-HLI');

        // 3. Filter by ELECTRONICS sector
        $resElec = $this->get(route('second-process-reports.index', ['industry' => 'ELECTRONICS']));
        $resElec->assertOk();
        $resElec->assertViewHas('selectedIndustry', 'ELECTRONICS');
        $resElec->assertSee('PART-SHARP');
        $resElec->assertDontSee('PART-AHM');
        $resElec->assertDontSee('PART-HLI');

        // 4. Filter by MOULDING sector
        $resMold = $this->get(route('second-process-reports.index', ['industry' => 'MOULDING']));
        $resMold->assertOk();
        $resMold->assertViewHas('selectedIndustry', 'MOULDING');
        $resMold->assertSee('PART-HLI');
        $resMold->assertDontSee('PART-AHM');
        $resMold->assertDontSee('PART-SHARP');

        // 5. Filter combining industry and customer
        $resCombined = $this->get(route('second-process-reports.index', [
            'industry' => 'AUTOMOTIVE',
            'customer' => 'PT Astra Honda Motor',
        ]));
        $resCombined->assertOk();
        $resCombined->assertSee('PART-AHM');
        $resCombined->assertDontSee('PART-SHARP');
    }

    /**
     * Test filtering reports by unit/line using config('mes.sp_lines') and avoiding collisions.
     */
    public function test_index_page_filters_by_unit_line_using_sp_lines_config(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $reportA = SecondProcessReport::create([
            'date' => now()->toDateString(),
            'unit_line' => 'Line A',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-LINE-A',
            'customer' => 'PT Toyota Tsusho',
        ]);

        $reportBuf1 = SecondProcessReport::create([
            'date' => now()->toDateString(),
            'unit_line' => 'Buffing 1',
            'shift' => '1',
            'process_prod' => 'Buffing',
            'part_number' => 'PART-BUF-1',
            'customer' => 'PT Toyota Tsusho',
        ]);

        $reportBuf10 = SecondProcessReport::create([
            'date' => now()->toDateString(),
            'unit_line' => 'Buffing 10',
            'shift' => '1',
            'process_prod' => 'Buffing',
            'part_number' => 'PART-BUF-10',
            'customer' => 'PT Toyota Tsusho',
        ]);

        // 1. Check sp_lines options are rendered in unit_line select dropdown
        $res = $this->get(route('second-process-reports.index'));
        $res->assertOk();
        $res->assertSee('<select name="unit_line"', false);
        foreach (config('mes.sp_lines') as $slug => $displayName) {
            $res->assertSee($displayName);
        }

        // 2. Filter by display name 'Buffing 1' - must NOT collide with 'Buffing 10'
        $resBuf1 = $this->get(route('second-process-reports.index', ['unit_line' => 'Buffing 1']));
        $resBuf1->assertOk();
        $resBuf1->assertSee('PART-BUF-1');
        $resBuf1->assertDontSee('PART-BUF-10');
        $resBuf1->assertDontSee('PART-LINE-A');

        // 3. Filter by slug 'buffing-1' - also resolves to 'Buffing 1'
        $resSlug = $this->get(route('second-process-reports.index', ['unit_line' => 'buffing-1']));
        $resSlug->assertOk();
        $resSlug->assertSee('PART-BUF-1');
        $resSlug->assertDontSee('PART-BUF-10');
        $resSlug->assertDontSee('PART-LINE-A');

        // 4. Filter by 'Line A'
        $resLineA = $this->get(route('second-process-reports.index', ['unit_line' => 'Line A']));
        $resLineA->assertOk();
        $resLineA->assertSee('PART-LINE-A');
        $resLineA->assertDontSee('PART-BUF-1');
        $resLineA->assertDontSee('PART-BUF-10');
    }

    /**
     * Test create page is accessible to authenticated users.
     */
    public function test_create_page_is_accessible_to_authenticated_users(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $response = $this->actingAs($user)->get(route('second-process-reports.create'));
        $response->assertOk();
        $response->assertDontSee('1 (07:30-08:30)');
        $response->assertDontSee('8 (14:30-15:30)');
    }

    /**
     * Test storing a report with full nested relationship payload including IPQC.
     */
    public function test_can_store_second_process_report(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $payload = [
            'date' => '2026-07-07',
            'unit_line' => 'Painting Line A',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'draft',
            'output_destination' => 'fg',
            'part_number' => 'PART-XYZ-01',
            'part_name' => 'Car Bumper Cover',
            'model' => 'Sedan 2026',
            'customer' => 'Toyota Motor Corp',
            'target_per_hour' => 100,
            'jml_input_wip' => 800,
            'repairan' => 10,
            'jml_ng_lebur' => 5,
            'ng_remarks' => 'Minor paint run observed on hour 4',

            // IPQC Header & Records
            'ipqc_lot_color' => 'LOT-RED-01',
            'ipqc_std_glossy' => '80-90',
            'ipqc_std_viscosity' => '10-12s',
            'ipqc' => [
                [
                    'hour_ke' => 1,
                    'fitting_test' => 'OK',
                    'tape_test_judgement' => 'OK',
                    'output_qty' => 183,
                    'sample_qty' => 50,
                    'reject_sample_qty' => 0,
                    'pass_qty' => 183,
                    'reject_qty' => 0,
                    'judgement' => 'OK',
                ],
            ],

            // Materials
            'materials' => [
                [
                    'type' => 'paint',
                    'item_name' => 'Paint Primer',
                    'lot_number' => 'LOT-PRM-99',
                    'visco' => '14s',
                    'mixing_ratio' => '1:1.5',
                    'qty' => 5,
                ],
            ],

            // Manpower
            'manpower' => [
                [
                    'role' => 'loading',
                    'no' => 1,
                    'name' => 'John Doe',
                ],
            ],

            // Hourly Productions
            'hourly' => [
                [
                    'hour_ke' => 1,
                    'ok_qty' => 90,
                    'ng_qty' => 10,
                    'acumulasi_qty' => 90,
                ],
            ],
        ];

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), $payload);

        $response->assertRedirect(route('second-process-reports.index'));
        $this->assertDatabaseHas('second_process_reports', [
            'part_number' => 'PART-XYZ-01',
        ]);
    }

    /**
     * Test PQC approval blocks when First Piece is missing or not approved.
     */
    public function test_pqc_approval_blocks_when_first_piece_not_approved(): void
    {
        $qualityRole = Role::firstOrCreate(['name' => 'QUALITY']);
        $pqcGroup = PermissionGroup::create(['name' => 'PQC Signer']);
        $pqcGroup->givePermission('second-process-reports.view');
        $pqcGroup->givePermission('second-process-reports.sign');
        $user = User::factory()->create(['role_id' => $qualityRole->id, 'permission_group_id' => $pqcGroup->id, 'name' => 'Approver PQC']);

        $report = SecondProcessReport::create([
            'date' => '2026-07-07',
            'unit_line' => 'Painting Line A',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'leader_approved',
            'part_number' => 'PART-UNAPPROVED-01',
            'part_name' => 'Bumper Cover',
            'model' => 'Sedan 2026',
            'customer' => 'Toyota Corp',
        ]);

        // Attempt PQC sign without First Piece approval
        $response = $this->actingAs($user)->post(route('second-process-reports.sign', [$report->id, 'pqc']));
        $response->assertRedirect();
        $response->assertSessionHasErrors('error');

        $report->refresh();
        $this->assertEquals('leader_approved', $report->status);
    }

    /**
     * Test full signature workflow including optional PQC after Leader.
     */
    public function test_approval_signature_workflow(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true, 'name' => 'Approver Admin']);

        // Create approved First Piece inspection
        FirstPieceInspection::create([
            'date' => '2026-07-07',
            'model' => 'Sedan 2026',
            'part_name' => 'Bumper Cover',
            'part_number' => 'PART-XYZ-01',
            'overall_judgement' => 'OK',
            'checked_by' => 'QC Inspector',
            'checked_at' => now(),
        ]);

        $report = SecondProcessReport::create([
            'date' => '2026-07-07',
            'unit_line' => 'Painting Line A',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'draft',
            'part_number' => 'PART-XYZ-01',
            'part_name' => 'Bumper Cover',
            'model' => 'Sedan 2026',
            'customer' => 'Toyota Corp',
        ]);

        // 1. Submit as Checker
        $response = $this->actingAs($user)->post(route('second-process-reports.sign', [$report->id, 'checker']));
        $response->assertRedirect();
        $report->refresh();
        $this->assertEquals('submitted', $report->status);

        // 2. Sign as Leader
        $response = $this->actingAs($user)->post(route('second-process-reports.sign', [$report->id, 'leader']));
        $response->assertRedirect();
        $report->refresh();
        $this->assertEquals('leader_approved', $report->status);
        $this->assertEquals('Approver Admin', $report->leader_name);

        // 3. Optional PQC signs after Leader
        $response = $this->actingAs($user)->post(route('second-process-reports.sign', [$report->id, 'pqc']));
        $response->assertRedirect();
        $report->refresh();
        $this->assertEquals('pqc_approved', $report->status);
        $this->assertEquals('Approver Admin', $report->pqc_name);

        // 4. Sign as Supervisor (acknowledged)
        $response = $this->actingAs($user)->post(route('second-process-reports.sign', [$report->id, 'acknowledged']));
        $response->assertRedirect();
        $report->refresh();
        $this->assertEquals('acknowledged', $report->status);
        $this->assertEquals('Approver Admin', $report->acknowledged_by_name);
    }

    /**
     * Test signature workflow when optional PQC is skipped.
     */
    public function test_approval_signature_workflow_skips_optional_pqc(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true, 'name' => 'Approver Admin']);

        $report = SecondProcessReport::create([
            'date' => '2026-07-07',
            'unit_line' => 'Painting Line A',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'draft',
            'part_number' => 'PART-XYZ-02',
            'part_name' => 'Bumper Cover',
            'model' => 'Sedan 2026',
            'customer' => 'Toyota Corp',
        ]);

        // 1. Submit as Checker
        $this->actingAs($user)->post(route('second-process-reports.sign', [$report->id, 'checker']));
        $report->refresh();
        $this->assertEquals('submitted', $report->status);

        // 2. Sign as Leader
        $this->actingAs($user)->post(route('second-process-reports.sign', [$report->id, 'leader']));
        $report->refresh();
        $this->assertEquals('leader_approved', $report->status);

        // 3. Directly sign as Supervisor (skipping optional PQC)
        $this->actingAs($user)->post(route('second-process-reports.sign', [$report->id, 'acknowledged']));
        $report->refresh();
        $this->assertEquals('acknowledged', $report->status);
        $this->assertNull($report->pqc_name);
        $this->assertNull($report->pqc_signed_at);
    }

    /**
     * Test configurable sign mapping allows designated roles and rejects unauthorized roles.
     */
    public function test_configurable_sign_mapping_enforces_allowed_roles(): void
    {
        $checkerRole = Role::firstOrCreate(['name' => 'CHECKER']);
        $leaderRole = Role::firstOrCreate(['name' => 'LEADER']);
        $qualityRole = Role::firstOrCreate(['name' => 'QUALITY']);
        $supervisorRole = Role::firstOrCreate(['name' => 'SUPERVISOR']);
        $maintenanceRole = Role::firstOrCreate(['name' => 'MAINTENANCE']);

        $signGroup = PermissionGroup::create(['name' => 'SP Signers']);
        $signGroup->givePermission('second-process-reports.view');
        $signGroup->givePermission('second-process-reports.sign');

        $checkerUser = User::factory()->create(['role_id' => $checkerRole->id, 'permission_group_id' => $signGroup->id, 'name' => 'Checker Bob']);
        $leaderUser = User::factory()->create(['role_id' => $leaderRole->id, 'permission_group_id' => $signGroup->id, 'name' => 'Leader Alice']);
        $qualityUser = User::factory()->create(['role_id' => $qualityRole->id, 'permission_group_id' => $signGroup->id, 'name' => 'QC Charlie']);
        $supervisorUser = User::factory()->create(['role_id' => $supervisorRole->id, 'permission_group_id' => $signGroup->id, 'name' => 'Supervisor Dave']);
        $maintenanceUser = User::factory()->create(['role_id' => $maintenanceRole->id, 'permission_group_id' => $signGroup->id, 'name' => 'Maint Mike']);

        // First piece for PQC check
        FirstPieceInspection::create([
            'date' => '2026-07-07',
            'model' => 'Sedan 2026',
            'part_name' => 'Bumper Cover',
            'part_number' => 'PART-ROLE-TEST-01',
            'overall_judgement' => 'OK',
            'checked_by' => 'QC Inspector',
            'checked_at' => now(),
        ]);

        $report = SecondProcessReport::create([
            'date' => '2026-07-07',
            'unit_line' => 'Painting Line A',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'draft',
            'part_number' => 'PART-ROLE-TEST-01',
            'part_name' => 'Bumper Cover',
            'model' => 'Sedan 2026',
            'customer' => 'Toyota Corp',
        ]);

        // 1. Unauthorized role (MAINTENANCE) cannot sign as Checker
        $res = $this->actingAs($maintenanceUser)->post(route('second-process-reports.sign', [$report->id, 'checker']));
        $res->assertSessionHasErrors('error');
        $report->refresh();
        $this->assertEquals('draft', $report->status);

        // 2. CHECKER signs draft -> becomes submitted
        $res = $this->actingAs($checkerUser)->post(route('second-process-reports.sign', [$report->id, 'checker']));
        $res->assertRedirect();
        $report->refresh();
        $this->assertEquals('submitted', $report->status);
        $this->assertEquals('Checker Bob', $report->created_by_name);

        // 3. CHECKER tries to sign as Leader -> denied
        $res = $this->actingAs($checkerUser)->post(route('second-process-reports.sign', [$report->id, 'leader']));
        $res->assertSessionHasErrors('error');
        $report->refresh();
        $this->assertEquals('submitted', $report->status);

        // 4. LEADER signs as Leader -> becomes leader_approved
        $res = $this->actingAs($leaderUser)->post(route('second-process-reports.sign', [$report->id, 'leader']));
        $res->assertRedirect();
        $report->refresh();
        $this->assertEquals('leader_approved', $report->status);
        $this->assertEquals('Leader Alice', $report->leader_name);

        // 5. LEADER tries to sign as PQC -> denied
        $res = $this->actingAs($leaderUser)->post(route('second-process-reports.sign', [$report->id, 'pqc']));
        $res->assertSessionHasErrors('error');

        // 6. QUALITY signs as PQC -> becomes pqc_approved
        $res = $this->actingAs($qualityUser)->post(route('second-process-reports.sign', [$report->id, 'pqc']));
        $res->assertRedirect();
        $report->refresh();
        $this->assertEquals('pqc_approved', $report->status);
        $this->assertEquals('QC Charlie', $report->pqc_name);

        // 7. QUALITY tries to sign as Supervisor -> denied
        $res = $this->actingAs($qualityUser)->post(route('second-process-reports.sign', [$report->id, 'acknowledged']));
        $res->assertSessionHasErrors('error');

        // 8. SUPERVISOR signs as Acknowledged -> becomes acknowledged
        $res = $this->actingAs($supervisorUser)->post(route('second-process-reports.sign', [$report->id, 'acknowledged']));
        $res->assertRedirect();
        $report->refresh();
        $this->assertEquals('acknowledged', $report->status);
        $this->assertEquals('Supervisor Dave', $report->acknowledged_by_name);
    }

    /**
     * Test configurable sign mapping can be dynamically overridden in runtime config.
     */
    public function test_configurable_sign_mapping_can_be_customized_via_config(): void
    {
        $customRole = Role::firstOrCreate(['name' => 'SPECIAL_AUDITOR']);
        $customGroup = PermissionGroup::create(['name' => 'Custom Auditor Group']);
        $customGroup->givePermission('second-process-reports.view');
        $customGroup->givePermission('second-process-reports.sign');
        $customUser = User::factory()->create(['role_id' => $customRole->id, 'permission_group_id' => $customGroup->id, 'name' => 'Auditor Eve']);

        $report = SecondProcessReport::create([
            'date' => '2026-07-07',
            'unit_line' => 'Painting Line A',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'draft',
            'part_number' => 'PART-CUSTOM-01',
            'part_name' => 'Bumper Cover',
            'model' => 'Sedan 2026',
            'customer' => 'Toyota Corp',
        ]);

        // Default config does not allow SPECIAL_AUDITOR to sign checker
        $this->actingAs($customUser)->post(route('second-process-reports.sign', [$report->id, 'checker']))
            ->assertSessionHasErrors('error');

        // Override config dynamically
        config(['roles.signature_mapping.second_process.checker' => ['SPECIAL_AUDITOR']]);

        // Now SPECIAL_AUDITOR is authorized
        $this->actingAs($customUser)->post(route('second-process-reports.sign', [$report->id, 'checker']))
            ->assertRedirect();

        $report->refresh();
        $this->assertEquals('submitted', $report->status);
        $this->assertEquals('Auditor Eve', $report->created_by_name);
    }

    /**
     * Test search items endpoint returns project_code and customer_name.
     */
    public function test_search_items_returns_project_code_and_customer(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $cust = \App\Models\MasterCustomerDelivery::create([
            'customer_code' => 'CUST-TEST-01',
            'customer_name' => 'Test Customer Corp',
        ]);

        \App\Models\MasterListItem::create([
            'item_code' => 'ITEM-SEARCH-01',
            'item_name' => 'Test Widget Part',
            'tipe_mesin' => '0',
            'standart_packaging_list' => 10,
            'setup_time_minute' => '0',
            'pair' => '0',
            'cavity' => 1,
            'cycle_time' => 1.0,
            'project_code' => 'MODEL-TEST-99',
            'customer_code' => 'CUST-TEST-01',
        ]);

        $response = $this->actingAs($user)->get(route('second-process-reports.search-items', ['query' => 'ITEM-SEARCH']));

        $response->assertOk()
            ->assertJsonFragment([
                'item_code' => 'ITEM-SEARCH-01',
                'item_name' => 'Test Widget Part',
                'project_code' => 'MODEL-TEST-99',
                'customer_name' => 'Test Customer Corp',
            ]);
    }

    /**
     * Test search customers endpoint only returns MasterBusinessPartner customers from Jakarta branch and not Moulding industry.
     */
    public function test_search_customers_returns_master_customer(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $jktBranch = Branch::firstOrCreate(
            ['code' => 'JKT'],
            ['name' => 'Jakarta Plant', 'is_active' => true]
        );

        $krwBranch = Branch::firstOrCreate(
            ['code' => 'KRW'],
            ['name' => 'Karawang Plant', 'is_active' => true]
        );

        // Jakarta customer with non-moulding industry (should be returned)
        MasterBusinessPartner::create([
            'bp_code' => 'CUST-DEL-88',
            'bp_name' => 'Daijo Motor Supply',
            'category' => MasterBusinessPartner::CATEGORY_CUSTOMER,
            'industry' => MasterBusinessPartner::INDUSTRY_AUTOMOTIVE,
            'branch_id' => $jktBranch->id,
        ]);

        // Karawang customer (should be excluded)
        MasterBusinessPartner::create([
            'bp_code' => 'CUST-KRW-88',
            'bp_name' => 'Daijo Karawang Supply',
            'category' => MasterBusinessPartner::CATEGORY_CUSTOMER,
            'industry' => MasterBusinessPartner::INDUSTRY_AUTOMOTIVE,
            'branch_id' => $krwBranch->id,
        ]);

        // Moulding industry customer (should be excluded)
        MasterBusinessPartner::create([
            'bp_code' => 'CUST-MOLD-88',
            'bp_name' => 'Daijo Moulding Supply',
            'category' => MasterBusinessPartner::CATEGORY_CUSTOMER,
            'industry' => MasterBusinessPartner::INDUSTRY_MOULDING,
            'branch_id' => $jktBranch->id,
        ]);

        // Legacy MasterCustomerDelivery without business partner should NOT be returned
        MasterCustomerDelivery::create([
            'customer_code' => 'CUST-DEL-OLD',
            'customer_name' => 'Daijo Old Delivery',
        ]);

        $response = $this->actingAs($user)->get(route('second-process-reports.search-customers', ['query' => 'Daijo']));

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(1, $data);
        $this->assertEquals('CUST-DEL-88', $data[0]['customer_code']);
        $this->assertEquals('Daijo Motor Supply', $data[0]['customer_name']);
    }

    /**
     * Test storing freeform materials in second process report.
     */
    public function test_store_freeform_materials_for_painting_process(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $payload = [
            'date' => '2026-08-03',
            'shift' => '1',
            'unit_line' => 'Painting Line A',
            'process_prod' => 'Painting',
            'part_number' => 'FREEFORM-PART-01',
            'part_name' => 'Custom Painted Cover',
            'model' => 'MODEL-FREEFORM',
            'target_per_hour' => 100,
            'materials' => [
                [
                    'type' => 'paint',
                    'item_name' => 'Paint Primer Black',
                    'lot_number' => 'LOT-EP-001',
                    'visco' => '16s',
                    'mixing_ratio' => '2:1',
                    'qty' => 10,
                ],
                [
                    'type' => 'part',
                    'item_name' => 'WIP #1 Sub-assembly',
                    'lot_number' => 'WIP-LOT-99',
                    'qty' => 50,
                ],
            ],
            'hourly' => [
                [
                    'hour_ke' => 1,
                    'ok_qty' => 50,
                    'ng_qty' => 0,
                    'acumulasi_qty' => 50,
                ],
            ],
        ];

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), $payload);

        $response->assertRedirect(route('second-process-reports.index'));
        $this->assertDatabaseHas('second_process_materials', [
            'type' => 'paint',
            'item_name' => 'Paint Primer Black',
            'lot_number' => 'LOT-EP-001',
            'visco' => '16s',
            'mixing_ratio' => '2:1',
            'qty' => 10,
        ]);
        $this->assertDatabaseHas('second_process_materials', [
            'type' => 'part',
            'item_name' => 'WIP #1 Sub-assembly',
            'lot_number' => 'WIP-LOT-99',
            'qty' => 50,
        ]);
    }

    public function test_store_legacy_report_stores_null_when_schedule_is_empty_or_all_blank()
    {
        $user = User::factory()->create(['is_superuser' => true]);

        $payload = [
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-SCHED-01',
            'next_production_schedule' => ['', '   ', null, ''],
        ];

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $report = SecondProcessReport::where('part_number', 'PART-SCHED-01')->first();
        $this->assertNotNull($report);
        $this->assertNull($report->next_production_schedule);
    }

    public function test_store_legacy_report_stores_trimmed_array_when_valid_schedule_items_provided()
    {
        $user = User::factory()->create(['is_superuser' => true]);

        $payload = [
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-SCHED-02',
            'next_production_schedule' => ['Part X Shift 1', '', '  Part Y Shift 2  ', ''],
        ];

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $report = SecondProcessReport::where('part_number', 'PART-SCHED-02')->first();
        $this->assertNotNull($report);
        $this->assertIsArray($report->next_production_schedule);
        $this->assertEquals(['Part X Shift 1', 'Part Y Shift 2'], $report->next_production_schedule);
    }

    public function test_store_legacy_report_does_not_save_untouched_material_presets()
    {
        $user = User::factory()->create(['is_superuser' => true]);

        $payload = [
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-MAT-PRESET',
            'materials' => [
                ['type' => 'paint', 'item_name' => 'Paint Primer', 'lot_number' => '', 'visco' => '', 'mixing_ratio' => '', 'qty' => '', 'uom' => ''],
                ['type' => 'paint', 'item_name' => 'Hardener', 'lot_number' => '', 'visco' => '', 'mixing_ratio' => '', 'qty' => '', 'uom' => ''],
                ['type' => 'paint', 'item_name' => 'Paint Basecoat', 'lot_number' => '', 'visco' => '', 'mixing_ratio' => '', 'qty' => '', 'uom' => ''],
            ],
        ];

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $report = SecondProcessReport::where('part_number', 'PART-MAT-PRESET')->first();
        $this->assertNotNull($report);
        $this->assertCount(0, $report->materials);
    }

    public function test_store_legacy_report_validates_output_destination_in_list()
    {
        $user = User::factory()->create(['is_superuser' => true]);

        // Invalid output destination fails
        $failResponse = $this->actingAs($user)->post(route('second-process-reports.store'), [
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-DEST-01',
            'output_destination' => 'warehouse_unknown',
        ]);
        $failResponse->assertSessionHasErrors('output_destination');

        // Valid output destination succeeds
        $successResponse = $this->actingAs($user)->post(route('second-process-reports.store'), [
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-DEST-02',
            'output_destination' => 'next_process',
        ]);
        $successResponse->assertRedirect(route('second-process-reports.index'));

        $report = SecondProcessReport::where('part_number', 'PART-DEST-02')->first();
        $this->assertNotNull($report);
        $this->assertEquals('next_process', $report->output_destination);
    }

    public function test_show_legacy_report_renders_material_empty_states_when_no_materials_recorded()
    {
        $user = User::factory()->create(['is_superuser' => true]);

        $report = SecondProcessReport::create([
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-EMPTY-MAT',
        ]);

        $response = $this->actingAs($user)->get(route('second-process-reports.show', $report->id));

        $response->assertOk();
        $response->assertSee('No paint materials recorded');
        $response->assertSee('No item parts recorded');
    }

    public function test_store_legacy_report_omits_empty_trouble_records()
    {
        $user = User::factory()->create(['is_superuser' => true]);
        $this->actingAs($user);

        FirstPieceInspection::create([
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-TROUBLE-NONE',
            'part_name' => 'Test Part',
            'model' => 'Model X',
            'overall_judgement' => 'OK',
            'checked_by' => 'QC Tester',
            'checked_at' => now(),
        ]);

        $payload = [
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-TROUBLE-NONE',
            'part_name' => 'Test Part',
            'model' => 'Model X',
            'target_qty' => 100,
            'output_destination' => 'fg',
            'troubles' => [
                ['penyebab' => 'Man', 'masalah' => '', 'penanganan' => '', 'loss_time_minutes' => ''],
                ['penyebab' => 'Mesin', 'masalah' => '', 'penanganan' => '', 'loss_time_minutes' => ''],
                ['penyebab' => 'Part', 'masalah' => '', 'penanganan' => '', 'loss_time_minutes' => ''],
                ['penyebab' => 'PPS', 'masalah' => '', 'penanganan' => '', 'loss_time_minutes' => ''],
                ['penyebab' => 'Lingkungan', 'masalah' => '', 'penanganan' => '', 'loss_time_minutes' => ''],
            ],
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $report = SecondProcessReport::where('part_number', 'PART-TROUBLE-NONE')->first();
        $this->assertNotNull($report);
        $this->assertEquals(0, SecondProcessTrouble::where('report_id', $report->id)->count());
    }

    public function test_store_legacy_report_persists_populated_troubles_with_auto_generated_loss_time()
    {
        $user = User::factory()->create(['is_superuser' => true]);
        $this->actingAs($user);

        FirstPieceInspection::create([
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-TROUBLE-POP',
            'part_name' => 'Test Part',
            'model' => 'Model X',
            'overall_judgement' => 'OK',
            'checked_by' => 'QC Tester',
            'checked_at' => now(),
        ]);

        $payload = [
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-TROUBLE-POP',
            'part_name' => 'Test Part',
            'model' => 'Model X',
            'target_qty' => 100,
            'output_destination' => 'fg',
            'troubles' => [
                ['penyebab' => 'Man', 'masalah' => '', 'penanganan' => '', 'loss_time_minutes' => ''],
                ['penyebab' => 'Mesin', 'masalah' => 'Nozzle clogged', 'penanganan' => 'Cleaned nozzle', 'loss_time_minutes' => '30'],
                ['penyebab' => 'Part', 'masalah' => 'Waiting raw materials', 'penanganan' => 'Contacted warehouse', 'loss_time_minutes' => '15'],
                ['penyebab' => 'PPS', 'masalah' => '', 'penanganan' => '', 'loss_time_minutes' => ''],
                ['penyebab' => 'Lingkungan', 'masalah' => '', 'penanganan' => '', 'loss_time_minutes' => ''],
            ],
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $report = SecondProcessReport::where('part_number', 'PART-TROUBLE-POP')->first();
        $this->assertNotNull($report);

        $troubles = SecondProcessTrouble::where('report_id', $report->id)->get();
        $this->assertCount(2, $troubles);

        $mesinTrouble = $troubles->where('penyebab', 'Mesin')->first();
        $this->assertNotNull($mesinTrouble);
        $this->assertEquals('Nozzle clogged', $mesinTrouble->masalah);
        $this->assertEquals('Cleaned nozzle', $mesinTrouble->penanganan);
        $this->assertEquals(30, $mesinTrouble->loss_time_minutes);
        $this->assertEquals('30 mins', $mesinTrouble->loss_time);

        $partTrouble = $troubles->where('penyebab', 'Part')->first();
        $this->assertNotNull($partTrouble);
        $this->assertEquals('Waiting raw materials', $partTrouble->masalah);
        $this->assertEquals('Contacted warehouse', $partTrouble->penanganan);
        $this->assertEquals(15, $partTrouble->loss_time_minutes);
        $this->assertEquals('15 mins', $partTrouble->loss_time);

        // Show page check
        $showResponse = $this->get(route('second-process-reports.show', $report->id));
        $showResponse->assertOk();
        $showResponse->assertSee('Nozzle clogged');
        $showResponse->assertSee('Waiting raw materials');
        $showResponse->assertSee('Total Loss Time:');
        $showResponse->assertSee('45 mins');
    }

    public function test_store_legacy_report_with_problem_approach_repeater()
    {
        $user = User::factory()->create(['is_superuser' => true]);
        $this->actingAs($user);

        FirstPieceInspection::create([
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-PROB-APP',
            'part_name' => 'Test Part',
            'model' => 'Model X',
            'overall_judgement' => 'OK',
            'checked_by' => 'QC Tester',
            'checked_at' => now(),
        ]);

        $payload = [
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-PROB-APP',
            'part_name' => 'Test Part',
            'model' => 'Model X',
            'target_qty' => 100,
            'output_destination' => 'fg',
            'troubles' => [
                [
                    'masalah' => 'Problem A: Operator misplacement',
                    'penyebab' => 'Man',
                    'penanganan' => 'Retrained operator on jigs',
                    'loss_time_minutes' => '10',
                ],
                [
                    'masalah' => 'Problem B: Heater thermocouple failure',
                    'penyebab' => 'Mesin',
                    'penanganan' => 'Replaced sensor probe',
                    'loss_time_minutes' => '25',
                ],
                [
                    'masalah' => 'Problem C: Viscosity parameter off-spec',
                    'penyebab' => 'PPS',
                    'penanganan' => 'Adjusted thinner ratio',
                    'loss_time_minutes' => '15',
                ],
            ],
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $report = SecondProcessReport::where('part_number', 'PART-PROB-APP')->first();
        $this->assertNotNull($report);

        $troubles = SecondProcessTrouble::where('report_id', $report->id)->orderBy('id')->get();
        $this->assertCount(3, $troubles);

        $this->assertEquals('Problem A: Operator misplacement', $troubles[0]->masalah);
        $this->assertEquals('Man', $troubles[0]->penyebab);
        $this->assertEquals(10, $troubles[0]->loss_time_minutes);
        $this->assertEquals('10 mins', $troubles[0]->loss_time);

        $this->assertEquals('Problem B: Heater thermocouple failure', $troubles[1]->masalah);
        $this->assertEquals('Mesin', $troubles[1]->penyebab);
        $this->assertEquals(25, $troubles[1]->loss_time_minutes);
        $this->assertEquals('25 mins', $troubles[1]->loss_time);

        $this->assertEquals('Problem C: Viscosity parameter off-spec', $troubles[2]->masalah);
        $this->assertEquals('PPS', $troubles[2]->penyebab);
        $this->assertEquals(15, $troubles[2]->loss_time_minutes);
        $this->assertEquals('15 mins', $troubles[2]->loss_time);

        // Show page verification
        $showResponse = $this->get(route('second-process-reports.show', $report->id));
        $showResponse->assertOk();
        $showResponse->assertSee('Problem A: Operator misplacement');
        $showResponse->assertSee('Problem B: Heater thermocouple failure');
        $showResponse->assertSee('Problem C: Viscosity parameter off-spec');
        $showResponse->assertSee('50 mins');
    }

    public function test_part_materials_breakdown_automatically_calculates_jml_input_wip_and_repairan()
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Line A',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'draft',
            'part_number' => 'PART-BREAKDOWN-01',
            'part_name' => 'Door Panel',
            'target_per_hour' => 100,

            // Part materials breakdown
            'materials' => [
                [
                    'type' => 'part',
                    'item_name' => 'WIP 1',
                    'lot_number' => 'LOT-WIP-A',
                    'qty' => 450,
                    'uom' => 'Pcs',
                ],
                [
                    'type' => 'part',
                    'item_name' => 'WIP 2',
                    'lot_number' => 'LOT-WIP-B',
                    'qty' => 350,
                    'uom' => 'Pcs',
                ],
                [
                    'type' => 'part',
                    'item_name' => 'Repairan 1',
                    'lot_number' => 'LOT-REP-01',
                    'qty' => 80,
                    'uom' => 'Pcs',
                ],
                [
                    'type' => 'paint',
                    'item_name' => 'Paint Primer',
                    'lot_number' => 'LOT-P-01',
                    'qty' => 5,
                ],
            ],
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $report = SecondProcessReport::where('part_number', 'PART-BREAKDOWN-01')->first();
        $this->assertNotNull($report);

        // Assert that jml_input_wip was automatically calculated from WIP 1 (450) + WIP 2 (350) = 800
        $this->assertEquals(800, $report->jml_input_wip);

        // Assert that repairan was automatically calculated from Repairan 1 = 80
        $this->assertEquals(80, $report->repairan);

        // Verify part materials are properly stored
        $this->assertCount(3, $report->materials->where('type', 'part'));
        $this->assertCount(1, $report->materials->where('type', 'paint'));
    }

    public function test_item_paint_materials_ignored_when_process_prod_is_not_painting()
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Area Buffing',
            'shift' => '1',
            'process_prod' => 'Buffing',
            'status' => 'draft',
            'part_number' => 'PART-BUFFING-01',
            'part_name' => 'Side Mirror',
            'target_per_hour' => 100,

            // Mixed materials (both paint and part)
            'materials' => [
                [
                    'type' => 'part',
                    'item_name' => 'WIP 1',
                    'lot_number' => 'LOT-WIP-BUF',
                    'qty' => 300,
                    'uom' => 'Pcs',
                ],
                [
                    'type' => 'paint',
                    'item_name' => 'Paint Primer',
                    'lot_number' => 'LOT-P-ERR',
                    'visco' => '14s',
                    'mixing_ratio' => '1:1',
                    'qty' => 10,
                ],
            ],
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $report = SecondProcessReport::where('part_number', 'PART-BUFFING-01')->first();
        $this->assertNotNull($report);

        // Verify part materials are stored, but paint materials are ignored because process_prod is Buffing
        $this->assertCount(1, $report->materials->where('type', 'part'));
        $this->assertCount(0, $report->materials->where('type', 'paint'));
    }

    public function test_item_paint_materials_allowed_when_process_prod_is_repair()
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Repair',
            'status' => 'draft',
            'part_number' => 'PART-REPAIR-01',
            'part_name' => 'Side Mirror',
            'target_per_hour' => 100,

            // Mixed materials (both paint and part)
            'materials' => [
                [
                    'type' => 'part',
                    'item_name' => 'Repairan 1',
                    'lot_number' => 'LOT-REP-01',
                    'qty' => 50,
                    'uom' => 'Pcs',
                ],
                [
                    'type' => 'paint',
                    'item_name' => 'Paint Primer',
                    'lot_number' => 'LOT-P-REP',
                    'visco' => '14s',
                    'mixing_ratio' => '1:1',
                    'qty' => 5,
                ],
            ],
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $report = SecondProcessReport::where('part_number', 'PART-REPAIR-01')->first();
        $this->assertNotNull($report);

        // Verify both part and paint materials are stored because process_prod is Repair
        $this->assertCount(1, $report->materials->where('type', 'part'));
        $this->assertCount(1, $report->materials->where('type', 'paint'));
    }

    public function test_edit_form_view_renders_paint_materials_enabled_for_repair_process()
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $report = SecondProcessReport::create([
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Repair',
            'part_number' => 'PART-EDIT-REPAIR',
        ]);

        $response = $this->get(route('second-process-reports.edit', $report->id));
        $response->assertOk();
        $response->assertSee('Hanya untuk Proses Painting & Repair', false);
        $response->assertSee('id="paint-disabled-notice" class="hidden', false);
    }

    public function test_store_cleans_empty_material_rows_and_does_not_fail_validation()
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-EMPTY-MAT-ROW',
            'materials' => [
                // Valid material row
                [
                    'type' => 'paint',
                    'item_name' => 'Paint Primer',
                    'lot_number' => 'LOT-01',
                    'qty' => 5,
                ],
                // Blank dynamic row (e.g. operator added row then left empty)
                [
                    'type' => 'paint',
                    'item_name' => '',
                    'lot_number' => '',
                    'visco' => '',
                    'mixing_ratio' => '',
                    'qty' => '',
                    'uom' => '',
                ],
            ],
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('second-process-reports.index'));

        $report = SecondProcessReport::where('part_number', 'PART-EMPTY-MAT-ROW')->first();
        $this->assertNotNull($report);
        $this->assertCount(1, $report->materials);
    }

    public function test_store_cleans_empty_trouble_rows_and_does_not_fail_validation()
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-EMPTY-TR-ROW',
            'troubles' => [
                // Blank trouble row
                [
                    'masalah' => '',
                    'penanganan' => '',
                    'loss_time_minutes' => '',
                    'loss_time' => '',
                ],
            ],
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('second-process-reports.index'));

        $report = SecondProcessReport::where('part_number', 'PART-EMPTY-TR-ROW')->first();
        $this->assertNotNull($report);
        $this->assertCount(0, $report->troubles);
    }

    public function test_store_validates_materials_with_missing_name_when_other_fields_are_filled()
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-INVALID-MAT',
            'materials' => [
                // Qty entered but item_name is missing
                [
                    'type' => 'paint',
                    'item_name' => '',
                    'lot_number' => 'LOT-ERR',
                    'qty' => 10,
                ],
            ],
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertSessionHasErrors(['materials.0.item_name']);
    }

    public function test_create_form_view_renders_error_banner_and_tab_badges_when_validation_fails()
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        // Attempting store with missing part_number
        $response = $this->post(route('second-process-reports.store'), [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            // part_number is omitted
        ]);

        $response->assertSessionHasErrors(['part_number']);

        // Now follow redirect to create page with session errors
        $viewResponse = $this->get(route('second-process-reports.create'));
        $viewResponse->assertOk();
        $viewResponse->assertSee('form-error-summary');
        $viewResponse->assertSee('Part Number wajib diisi.');
    }

    public function test_submitting_report_fails_when_ng_greater_than_zero_without_remark(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-NG-TEST-01',
            'target_per_hour' => 100,
            'status' => 'submitted',
            'ngs' => [
                [
                    'ng_name' => 'SCRATCH',
                    'hours' => [
                        1 => 5,
                    ],
                    'ng_input_item' => '',
                    'ng_input_qty' => null,
                ],
            ],
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertSessionHasErrors(['ngs.0.ng_input_item']);
    }

    public function test_submitting_report_fails_when_remark_quantity_mismatches_total_ng(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-NG-TEST-02',
            'target_per_hour' => 100,
            'status' => 'submitted',
            'ngs' => [
                [
                    'ng_name' => 'SCRATCH',
                    'hours' => [
                        1 => 5,
                    ],
                    'ng_input_item' => '[3] NG-INPUT',
                    'ng_input_qty' => 3, // Mismatch: 3 vs 5
                ],
            ],
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertSessionHasErrors(['ngs.0.ng_input_qty']);
    }

    public function test_submitting_report_succeeds_and_normalizes_to_uppercase_when_remarks_match(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-NG-TEST-03',
            'target_per_hour' => 100,
            'jml_input_wip' => 5,
            'status' => 'submitted',
            'ngs' => [
                [
                    'ng_name' => 'SCRATCH',
                    'hours' => [
                        1 => 2,
                        2 => 3,
                    ],
                    // Mixed case & duplicates to test uppercase consolidation
                    'ng_input_item' => '[2] ng-input | [3] Ng-Input',
                    'ng_input_qty' => 5,
                ],
            ],
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $this->assertDatabaseHas('second_process_ng_records', [
            'ng_name' => 'SCRATCH',
            'total_ng' => 5,
            'ng_input_item' => '[5] NG-INPUT',
            'ng_input_qty' => 5,
        ]);
    }

    public function test_draft_report_can_be_saved_with_partial_or_missing_ng_remarks(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-NG-DRAFT-01',
            'status' => 'draft',
            'ngs' => [
                [
                    'ng_name' => 'SCRATCH',
                    'hours' => [
                        1 => 5,
                    ],
                    'ng_input_item' => '',
                    'ng_input_qty' => null,
                ],
            ],
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $this->assertDatabaseHas('second_process_reports', [
            'part_number' => 'PART-NG-DRAFT-01',
            'status' => 'draft',
        ]);
    }

    public function test_search_items_returns_na_when_customer_relationship_is_missing(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        MasterListItem::create([
            'item_code' => 'PART-DISCONNECTED-01',
            'item_name' => 'Disconnected Widget',
            'tipe_mesin' => '0',
            'standart_packaging_list' => 10,
            'setup_time_minute' => '0',
            'pair' => '0',
            'cavity' => 1,
            'cycle_time' => 1.0,
            'project_code' => 'MODEL-DISC',
            'customer_code' => '0',
        ]);

        $response = $this->actingAs($user)->get(route('second-process-reports.search-items', ['query' => 'PART-DISCONNECTED']));

        $response->assertOk()
            ->assertJsonFragment([
                'item_code' => 'PART-DISCONNECTED-01',
                'customer_name' => 'N/A',
            ]);
    }

    public function test_save_report_auto_converts_customer_code_to_customer_name(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Painting Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'draft',
            'part_number' => 'PART-AUTO-CONVERT',
            'customer' => 'CUST-TOYOTA',
        ];

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $this->assertDatabaseHas('second_process_reports', [
            'part_number' => 'PART-AUTO-CONVERT',
            'customer' => 'Toyota Motor Corp',
        ]);
    }

    public function test_save_report_rejects_unregistered_customer(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Painting Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'draft',
            'part_number' => 'PART-UNREG-01',
            'customer' => 'Completely Non-Existent Company',
        ];

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), $payload);
        $response->assertSessionHasErrors(['customer']);
        $this->assertDatabaseMissing('second_process_reports', [
            'part_number' => 'PART-UNREG-01',
        ]);
    }

    public function test_save_report_accepts_na_and_variants(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        // Variant 1: lowercase n/a
        $payload1 = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Painting Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'draft',
            'part_number' => 'PART-NA-01',
            'customer' => 'n/a',
        ];

        $response1 = $this->actingAs($user)->post(route('second-process-reports.store'), $payload1);
        $response1->assertRedirect(route('second-process-reports.index'));

        $this->assertDatabaseHas('second_process_reports', [
            'part_number' => 'PART-NA-01',
            'customer' => 'N/A',
        ]);

        // Variant 2: empty string
        $payload2 = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Painting Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'draft',
            'part_number' => 'PART-NA-02',
            'customer' => '',
        ];

        $response2 = $this->actingAs($user)->post(route('second-process-reports.store'), $payload2);
        $response2->assertRedirect(route('second-process-reports.index'));

        $this->assertDatabaseHas('second_process_reports', [
            'part_number' => 'PART-NA-02',
            'customer' => 'N/A',
        ]);
    }

    public function test_submitting_report_fails_when_total_input_less_than_total_output(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Painting Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-INPUT-DEFICIT',
            'customer' => 'Toyota Motor Corp',
            'target_per_hour' => 100,
            'status' => 'submitted',
            'jml_input_wip' => 50,
            'repairan' => 0,
            'hourly' => [
                ['hour_ke' => 1, 'ok_qty' => 60, 'ng_qty' => 0],
            ],
        ];

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), $payload);
        $response->assertSessionHasErrors(['sisa_input']);
        $this->assertDatabaseMissing('second_process_reports', [
            'part_number' => 'PART-INPUT-DEFICIT',
        ]);
    }

    public function test_submitting_report_fails_when_remaining_input_exists_without_remark(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Painting Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-REMAINING-NO-REMARK',
            'customer' => 'Toyota Motor Corp',
            'target_per_hour' => 100,
            'status' => 'submitted',
            'jml_input_wip' => 100,
            'repairan' => 0,
            'sisa_input_remark' => '',
            'hourly' => [
                ['hour_ke' => 1, 'ok_qty' => 80, 'ng_qty' => 0],
            ],
        ];

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), $payload);
        $response->assertSessionHasErrors(['sisa_input_remark']);
        $this->assertDatabaseMissing('second_process_reports', [
            'part_number' => 'PART-REMAINING-NO-REMARK',
        ]);
    }

    public function test_submitting_report_succeeds_when_remaining_input_has_valid_remark(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Painting Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-REMAINING-WITH-REMARK',
            'customer' => 'Toyota Motor Corp',
            'target_per_hour' => 100,
            'status' => 'submitted',
            'jml_input_wip' => 100,
            'repairan' => 0,
            'sisa_input_remark' => 'Sisa 20 pcs dilanjutkan ke shift 2',
            'hourly' => [
                ['hour_ke' => 1, 'ok_qty' => 80, 'ng_qty' => 0],
            ],
        ];

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $this->assertDatabaseHas('second_process_reports', [
            'part_number' => 'PART-REMAINING-WITH-REMARK',
            'status' => 'submitted',
            'sisa_input' => 20,
            'sisa_input_remark' => 'Sisa 20 pcs dilanjutkan ke shift 2',
        ]);
    }

    public function test_submitting_report_succeeds_when_input_equals_output_without_sisa_remark(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Painting Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-INPUT-EQUALS-OUTPUT',
            'customer' => 'Toyota Motor Corp',
            'target_per_hour' => 100,
            'status' => 'submitted',
            'jml_input_wip' => 100,
            'repairan' => 0,
            'sisa_input_remark' => null,
            'hourly' => [
                ['hour_ke' => 1, 'ok_qty' => 100, 'ng_qty' => 0],
            ],
        ];

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $this->assertDatabaseHas('second_process_reports', [
            'part_number' => 'PART-INPUT-EQUALS-OUTPUT',
            'status' => 'submitted',
            'sisa_input' => 0,
        ]);
    }

    public function test_saving_draft_allowed_when_input_less_than_output_or_missing_remark(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Painting Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-DRAFT-ANOMALY',
            'customer' => 'Toyota Motor Corp',
            'status' => 'draft',
            'jml_input_wip' => 50,
            'repairan' => 0,
            'sisa_input_remark' => '',
            'hourly' => [
                ['hour_ke' => 1, 'ok_qty' => 80, 'ng_qty' => 0],
            ],
        ];

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $this->assertDatabaseHas('second_process_reports', [
            'part_number' => 'PART-DRAFT-ANOMALY',
            'status' => 'draft',
            'sisa_input' => -30,
        ]);
    }

    public function test_submitting_report_includes_scrap_ng_lebur_in_output_accumulation(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Painting Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-SCRAP-ACCUMULATION',
            'customer' => 'Toyota Motor Corp',
            'target_per_hour' => 100,
            'status' => 'submitted',
            'jml_input_wip' => 100,
            'repairan' => 0,
            'jml_ng_lebur' => 10,
            'sisa_input_remark' => 'Sisa 10 pcs',
            'hourly' => [
                ['hour_ke' => 1, 'ok_qty' => 70, 'ng_qty' => 10],
            ],
            'ngs' => [
                [
                    'ng_name' => 'DEFECT-01',
                    'hours' => [1 => 10],
                    'ng_input_item' => '[10] REMARK',
                    'ng_input_qty' => 10,
                ],
            ],
        ];

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        // Total Output: 70 (OK) + 10 (NG) + 10 (Scrap) = 90
        // Sisa Input: 100 (Input) - 90 (Output) = 10
        $this->assertDatabaseHas('second_process_reports', [
            'part_number' => 'PART-SCRAP-ACCUMULATION',
            'status' => 'submitted',
            'jumlah_output' => 90,
            'sisa_input' => 10,
            'sisa_input_remark' => 'Sisa 10 pcs',
        ]);
    }

    /**
     * Test destroying a report is restricted to Admin or Supervisor.
     */
    public function test_destroy_is_restricted_to_authorized_roles(): void
    {
        $checkerRole = Role::firstOrCreate(['name' => 'CHECKER']);
        $supervisorRole = Role::firstOrCreate(['name' => 'SUPERVISOR']);

        $checkerGroup = PermissionGroup::create(['name' => 'SP View Only Delete Test']);
        $checkerGroup->givePermission('second-process-reports.view');

        $supervisorGroup = PermissionGroup::create(['name' => 'SP Delete Test']);
        $supervisorGroup->givePermission('second-process-reports.view');
        $supervisorGroup->givePermission('second-process-reports.delete');

        $checkerUser = User::factory()->create(['role_id' => $checkerRole->id, 'permission_group_id' => $checkerGroup->id, 'name' => 'Checker Bob']);
        $supervisorUser = User::factory()->create(['role_id' => $supervisorRole->id, 'permission_group_id' => $supervisorGroup->id, 'name' => 'Supervisor Dave']);

        $report = SecondProcessReport::create([
            'date' => '2026-07-07',
            'unit_line' => 'Painting Line A',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'draft',
            'part_number' => 'PART-DEL-01',
            'part_name' => 'Bumper Cover',
            'model' => 'Sedan 2026',
            'customer' => 'Toyota Motor Corp',
        ]);

        // Checker cannot delete
        $res = $this->actingAs($checkerUser)->delete(route('second-process-reports.destroy', $report->id));
        $res->assertSessionHasErrors('error');
        $this->assertDatabaseHas('second_process_reports', ['id' => $report->id]);

        // Supervisor can delete
        $res = $this->actingAs($supervisorUser)->delete(route('second-process-reports.destroy', $report->id));
        $res->assertRedirect(route('second-process-reports.index'));
        $this->assertDatabaseMissing('second_process_reports', ['id' => $report->id]);
    }

    /**
     * Test rejecting a report is restricted to Leader, PQC, Supervisor, or Admin.
     */
    public function test_reject_is_restricted_to_authorized_roles(): void
    {
        $checkerRole = Role::firstOrCreate(['name' => 'CHECKER']);
        $leaderRole = Role::firstOrCreate(['name' => 'LEADER']);

        $checkerGroup = PermissionGroup::create(['name' => 'SP View Only Reject Test']);
        $checkerGroup->givePermission('second-process-reports.view');

        $leaderGroup = PermissionGroup::create(['name' => 'SP Reject Test']);
        $leaderGroup->givePermission('second-process-reports.view');
        $leaderGroup->givePermission('second-process-reports.reject');

        $checkerUser = User::factory()->create(['role_id' => $checkerRole->id, 'permission_group_id' => $checkerGroup->id, 'name' => 'Checker Bob']);
        $leaderUser = User::factory()->create(['role_id' => $leaderRole->id, 'permission_group_id' => $leaderGroup->id, 'name' => 'Leader Alice']);

        $report = SecondProcessReport::create([
            'date' => '2026-07-07',
            'unit_line' => 'Painting Line A',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'submitted',
            'part_number' => 'PART-REJ-01',
            'part_name' => 'Bumper Cover',
            'model' => 'Sedan 2026',
            'customer' => 'Toyota Motor Corp',
            'created_by_name' => 'Checker Bob',
        ]);

        // Checker cannot reject
        $res = $this->actingAs($checkerUser)->post(route('second-process-reports.reject', $report->id), [
            'rejection_reason' => 'Defect counts mismatch',
        ]);
        $res->assertSessionHasErrors('error');
        $report->refresh();
        $this->assertEquals('submitted', $report->status);

        // Leader can reject
        $res = $this->actingAs($leaderUser)->post(route('second-process-reports.reject', $report->id), [
            'rejection_reason' => 'Defect counts mismatch',
        ]);
        $res->assertRedirect(route('second-process-reports.show', $report->id));
        $report->refresh();
        $this->assertEquals('draft', $report->status);
        $this->assertStringContainsString('Rejected by Leader Alice: Defect counts mismatch', $report->ng_remarks);
    }

    /**
     * Test editing draft report is restricted to authorized creators/checkers/admins.
     */
    public function test_edit_and_update_are_restricted_to_authorized_users_or_creator(): void
    {
        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);
        $editGroup = PermissionGroup::create(['name' => 'SP Edit Test']);
        $editGroup->givePermission('second-process-reports.view');
        $editGroup->givePermission('second-process-reports.update');

        $creatorUser = User::factory()->create(['role_id' => $operatorRole->id, 'permission_group_id' => $editGroup->id, 'name' => 'Operator John']);
        $otherUser = User::factory()->create(['role_id' => $operatorRole->id, 'permission_group_id' => $editGroup->id, 'name' => 'Operator Mike']);

        $report = SecondProcessReport::create([
            'date' => '2026-07-07',
            'unit_line' => 'Painting Line A',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'draft',
            'part_number' => 'PART-EDIT-01',
            'part_name' => 'Bumper Cover',
            'model' => 'Sedan 2026',
            'customer' => 'Toyota Motor Corp',
            'created_by_name' => 'Operator John',
        ]);

        // Other operator cannot edit
        $res = $this->actingAs($otherUser)->get(route('second-process-reports.edit', $report->id));
        $res->assertRedirect(route('second-process-reports.show', $report->id));
        $res->assertSessionHas('error');

        // Creator can edit
        $res = $this->actingAs($creatorUser)->get(route('second-process-reports.edit', $report->id));
        $res->assertOk();
    }

    /**
     * Test searching items supports both part number and part name search modes.
     */
    public function test_search_items_supports_part_number_and_part_name_modes(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        MasterListItem::create([
            'item_code' => 'PN-ALPHA-999',
            'item_name' => 'Side Mirror Cover Left',
            'tipe_mesin' => '0',
            'standart_packaging_list' => 10,
            'setup_time_minute' => '0',
            'pair' => '0',
            'cavity' => 1,
            'cycle_time' => 1.0,
            'project_code' => 'MODEL-SEDAN-X',
            'customer_code' => 'CUST-TOYOTA',
        ]);

        MasterListItem::create([
            'item_code' => 'PN-BETA-888',
            'item_name' => 'Handle Bar Inner Cap',
            'tipe_mesin' => '0',
            'standart_packaging_list' => 10,
            'setup_time_minute' => '0',
            'pair' => '0',
            'cavity' => 1,
            'cycle_time' => 1.0,
            'project_code' => 'MODEL-BIKE-Y',
            'customer_code' => 'CUST-TOYOTA',
        ]);

        // 1. Search by part number
        $resNumber = $this->actingAs($user)->getJson(route('second-process-reports.search-items', [
            'query' => 'ALPHA',
            'by' => 'number',
        ]));
        $resNumber->assertOk();
        $dataNumber = $resNumber->json();
        $this->assertNotEmpty($dataNumber);
        $this->assertEquals('PN-ALPHA-999', $dataNumber[0]['item_code']);
        $this->assertEquals('Side Mirror Cover Left', $dataNumber[0]['item_name']);
        $this->assertEquals('Toyota Motor Corp', $dataNumber[0]['customer_name']);

        // 2. Search by part name
        $resName = $this->actingAs($user)->getJson(route('second-process-reports.search-items', [
            'query' => 'Handle Bar',
            'by' => 'name',
        ]));
        $resName->assertOk();
        $dataName = $resName->json();
        $this->assertNotEmpty($dataName);
        $this->assertEquals('PN-BETA-888', $dataName[0]['item_code']);
        $this->assertEquals('Handle Bar Inner Cap', $dataName[0]['item_name']);
        $this->assertEquals('Toyota Motor Corp', $dataName[0]['customer_name']);
    }

    /**
     * Test create form renders part number and part name searchable dropdown containers.
     */
    public function test_create_form_renders_part_number_and_part_name_searchable_dropdowns(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $response = $this->actingAs($user)->get(route('second-process-reports.create'));
        $response->assertOk();
        $response->assertSee('part-number-dropdown');
        $response->assertSee('part-name-dropdown');
        $response->assertSee('name="part_number"', false);
        $response->assertSee('name="part_name"', false);
    }

    /**
     * Test submitting painting process reports fails when target_per_hour is missing or zero.
     */
    public function test_submitting_painting_process_report_fails_when_target_per_hour_is_missing_or_zero(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        foreach (['Painting', 'Painting Basecoat', 'Painting Topcoat'] as $process) {
            $payload = [
                'date' => now()->format('Y-m-d'),
                'unit_line' => 'Line 1',
                'shift' => '1',
                'process_prod' => $process,
                'part_number' => 'PART-PAINT-REQ-01',
                'customer' => 'Toyota Motor Corp',
                'target_per_hour' => 0,
                'status' => 'submitted',
            ];

            $response = $this->post(route('second-process-reports.store'), $payload);
            $response->assertSessionHasErrors(['target_per_hour']);
        }
    }

    /**
     * Test saving draft allows painting process report with zero or missing target_per_hour.
     */
    public function test_saving_draft_allows_painting_process_without_target_per_hour(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-DRAFT-PAINT',
            'customer' => 'Toyota Motor Corp',
            'target_per_hour' => 0,
            'status' => 'draft',
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect();
        $this->assertDatabaseHas('second_process_reports', [
            'part_number' => 'PART-DRAFT-PAINT',
            'status' => 'draft',
            'target_per_hour' => 0,
        ]);
    }

    /**
     * Test paint materials are strictly restricted to Paint, Hardener, and Thinner.
     */
    public function test_paint_materials_restricted_to_paint_hardener_and_thinner(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        // Invalid item name for paint
        $payloadInvalid = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-PAINT-VALIDATE',
            'customer' => 'Toyota Motor Corp',
            'target_per_hour' => 100,
            'status' => 'draft',
            'materials' => [
                [
                    'type' => 'paint',
                    'item_name' => 'Custom Solvent',
                    'qty' => 5,
                ],
            ],
        ];

        $responseInvalid = $this->post(route('second-process-reports.store'), $payloadInvalid);
        $responseInvalid->assertSessionHasErrors(['materials.0.item_name']);

        // Valid item names (Paint, Hardener, Thinner, Paint Basecoat, Paint Topcoat, Paint #2)
        $payloadValid = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-PAINT-VALIDATE-OK',
            'customer' => 'Toyota Motor Corp',
            'target_per_hour' => 100,
            'status' => 'draft',
            'materials' => [
                ['type' => 'paint', 'item_name' => 'Paint', 'qty' => 10],
                ['type' => 'paint', 'item_name' => 'Paint Basecoat', 'qty' => 8],
                ['type' => 'paint', 'item_name' => 'Paint Topcoat', 'qty' => 6],
                ['type' => 'paint', 'item_name' => 'Hardener', 'qty' => 2],
                ['type' => 'paint', 'item_name' => 'Thinner', 'qty' => 5],
                ['type' => 'paint', 'item_name' => 'Paint #2', 'qty' => 4],
            ],
        ];

        $responseValid = $this->post(route('second-process-reports.store'), $payloadValid);
        $responseValid->assertRedirect();
        $this->assertDatabaseHas('second_process_materials', [
            'item_name' => 'Paint',
            'type' => 'paint',
        ]);
        $this->assertDatabaseHas('second_process_materials', [
            'item_name' => 'Paint Basecoat',
            'type' => 'paint',
        ]);
        $this->assertDatabaseHas('second_process_materials', [
            'item_name' => 'Paint Topcoat',
            'type' => 'paint',
        ]);
        $this->assertDatabaseHas('second_process_materials', [
            'item_name' => 'Hardener',
            'type' => 'paint',
        ]);
        $this->assertDatabaseHas('second_process_materials', [
            'item_name' => 'Thinner',
            'type' => 'paint',
        ]);
        $this->assertDatabaseHas('second_process_materials', [
            'item_name' => 'Paint #2',
            'type' => 'paint',
        ]);
    }

    /**
     * Test part materials are restricted to WIP and Repairan batches.
     */
    public function test_part_materials_restricted_to_wip_and_repairan_batches(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        // Invalid part name
        $payloadInvalid = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-PART-RESTRICT',
            'customer' => 'Toyota Motor Corp',
            'status' => 'draft',
            'materials' => [
                [
                    'type' => 'part',
                    'item_name' => 'Unapproved Part',
                    'qty' => 20,
                ],
            ],
        ];

        $responseInvalid = $this->post(route('second-process-reports.store'), $payloadInvalid);
        $responseInvalid->assertSessionHasErrors(['materials.0.item_name']);

        // Valid part batches (WIP #1, WIP #2, Repairan #1)
        $payloadValid = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-PART-RESTRICT-OK',
            'customer' => 'Toyota Motor Corp',
            'status' => 'draft',
            'materials' => [
                ['type' => 'part', 'item_name' => 'WIP #1', 'qty' => 50],
                ['type' => 'part', 'item_name' => 'WIP #2', 'qty' => 30],
                ['type' => 'part', 'item_name' => 'Repairan #1', 'qty' => 10],
            ],
        ];

        $responseValid = $this->post(route('second-process-reports.store'), $payloadValid);
        $responseValid->assertRedirect();
        $this->assertDatabaseHas('second_process_materials', [
            'item_name' => 'WIP #1',
            'type' => 'part',
        ]);
        $this->assertDatabaseHas('second_process_materials', [
            'item_name' => 'Repairan #1',
            'type' => 'part',
        ]);
    }

    /**
     * Test submitting report succeeds with NG category assignment without manual remark modal.
     */
    public function test_submitting_report_succeeds_with_ng_category_assignment_without_manual_remark(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);
        $this->actingAs($user);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'part_number' => 'PART-NG-CATEGORY-OK',
            'customer' => 'Toyota Motor Corp',
            'target_per_hour' => 120,
            'jml_input_wip' => 15,
            'status' => 'submitted',
            'hourly' => [
                ['hour_ke' => 1, 'ok_qty' => 10, 'ng_qty' => 5],
            ],
            'ngs' => [
                [
                    'ng_name' => 'SCRATCH',
                    'ng_category' => 'NG-PROCESS',
                    'hours' => [1 => 5],
                ],
            ],
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect();

        $this->assertDatabaseHas('second_process_ng_records', [
            'ng_name' => 'SCRATCH',
            'ng_category' => 'NG-PROCESS',
            'total_ng' => 5,
            'ng_input_item' => '[5] NG-PROCESS',
            'ng_input_qty' => 5,
        ]);
    }

    /**
     * Test Leader can access edit form and update submitted reports.
     */
    public function test_leader_can_edit_and_update_submitted_report_via_edit_form(): void
    {
        $leaderRole = Role::firstOrCreate(['name' => 'LEADER']);
        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);

        $editGroup = PermissionGroup::create(['name' => 'SP Leader Edit Test']);
        $editGroup->givePermission('second-process-reports.view');
        $editGroup->givePermission('second-process-reports.update');

        $leaderUser = User::factory()->create(['role_id' => $leaderRole->id, 'permission_group_id' => $editGroup->id, 'name' => 'Leader Budi']);
        $operatorUser = User::factory()->create(['role_id' => $operatorRole->id, 'permission_group_id' => $editGroup->id, 'name' => 'Operator Joko']);

        $report = SecondProcessReport::create([
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Painting Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'submitted',
            'part_number' => 'PART-SUBMITTED-EDIT',
            'customer' => 'Toyota Motor Corp',
            'target_per_hour' => 100,
            'jml_input_wip' => 50,
            'created_by_name' => 'Operator Joko',
            'created_by_signed_at' => now(),
        ]);

        // Operator cannot edit submitted report
        $opResponse = $this->actingAs($operatorUser)->get(route('second-process-reports.edit', $report->id));
        $opResponse->assertRedirect(route('second-process-reports.show', $report->id));
        $opResponse->assertSessionHas('error');

        // Leader can access edit form on submitted report
        $leaderResponse = $this->actingAs($leaderUser)->get(route('second-process-reports.edit', $report->id));
        $leaderResponse->assertOk();

        // Leader can update submitted report
        $updatePayload = [
            'date' => $report->date,
            'unit_line' => 'Painting Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'submitted',
            'part_number' => 'PART-SUBMITTED-EDIT',
            'customer' => 'Toyota Motor Corp',
            'target_per_hour' => 150,
            'jml_input_wip' => 50,
            'sisa_input_remark' => 'Sisa 10 pcs disimpan di WIP staging',
            'hourly' => [
                ['hour_ke' => 1, 'ok_qty' => 40, 'ng_qty' => 0],
            ],
        ];

        $updateResponse = $this->actingAs($leaderUser)->put(route('second-process-reports.update', $report->id), $updatePayload);
        $updateResponse->assertRedirect(route('second-process-reports.index'));

        $this->assertDatabaseHas('second_process_reports', [
            'id' => $report->id,
            'target_per_hour' => 150,
            'jumlah_ok' => 40,
            'status' => 'submitted',
        ]);
    }

    /**
     * Test untouched paint presets (Paint, Hardener, Thinner) are skipped on save.
     */
    public function test_untouched_paint_material_presets_are_skipped_on_save(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Painting Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'draft',
            'part_number' => 'PART-UNTOUCHED-PAINT',
            'customer' => 'Toyota Motor Corp',
            'materials' => [
                ['type' => 'paint', 'item_name' => 'Paint', 'lot_number' => '', 'visco' => '', 'mixing_ratio' => '', 'qty' => '', 'uom' => ''],
                ['type' => 'paint', 'item_name' => 'Hardener', 'lot_number' => '', 'visco' => '', 'mixing_ratio' => '', 'qty' => '', 'uom' => ''],
                ['type' => 'paint', 'item_name' => 'Thinner', 'lot_number' => '', 'visco' => '', 'mixing_ratio' => '', 'qty' => '', 'uom' => ''],
            ],
        ];

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $report = SecondProcessReport::where('part_number', 'PART-UNTOUCHED-PAINT')->first();
        $this->assertNotNull($report);
        $this->assertCount(0, $report->materials);
    }

    /**
     * Test partially filled paint presets only save the filled items and skip untouched ones.
     */
    public function test_partially_filled_paint_presets_only_save_filled_items(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Painting Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'draft',
            'part_number' => 'PART-PARTIAL-PAINT',
            'customer' => 'Toyota Motor Corp',
            'materials' => [
                ['type' => 'paint', 'item_name' => 'Paint', 'lot_number' => 'LOT-P-01', 'visco' => '12s', 'mixing_ratio' => '4', 'qty' => 15, 'uom' => 'KG'],
                ['type' => 'paint', 'item_name' => 'Hardener', 'lot_number' => '', 'visco' => '', 'mixing_ratio' => '', 'qty' => '', 'uom' => ''],
                ['type' => 'paint', 'item_name' => 'Thinner', 'lot_number' => '', 'visco' => '', 'mixing_ratio' => '', 'qty' => '', 'uom' => ''],
            ],
        ];

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $report = SecondProcessReport::where('part_number', 'PART-PARTIAL-PAINT')->first();
        $this->assertNotNull($report);
        $this->assertCount(1, $report->materials);
        $this->assertEquals('Paint', $report->materials->first()->item_name);
        $this->assertEquals(15, $report->materials->first()->qty);
    }

    /**
     * Test form renders default paint materials including Paint Basecoat & Paint Topcoat,
     * and that users can save extra paint materials beyond the initial list.
     */
    public function test_can_add_paint_materials_beyond_initial_list_and_form_renders_defaults(): void
    {
        $user = User::factory()->create(['role_id' => $this->adminRole->id, 'is_superuser' => true]);

        $responseView = $this->actingAs($user)->get(route('second-process-reports.create'));
        $responseView->assertOk();
        $responseView->assertSee('Paint Basecoat');
        $responseView->assertSee('Paint Topcoat');
        $responseView->assertSee('paint-item-suggestions');

        $payload = [
            'date' => now()->format('Y-m-d'),
            'unit_line' => 'Painting Line 1',
            'shift' => '1',
            'process_prod' => 'Painting',
            'status' => 'draft',
            'part_number' => 'PART-EXTRAS-PAINT',
            'customer' => 'Toyota Motor Corp',
            'materials' => [
                ['type' => 'paint', 'item_name' => 'Paint', 'lot_number' => 'LOT-01', 'qty' => 10],
                ['type' => 'paint', 'item_name' => 'Paint Basecoat', 'lot_number' => 'LOT-BC', 'qty' => 5],
                ['type' => 'paint', 'item_name' => 'Paint Topcoat', 'lot_number' => 'LOT-TC', 'qty' => 5],
                ['type' => 'paint', 'item_name' => 'Hardener', 'lot_number' => 'LOT-HD', 'qty' => 2],
                ['type' => 'paint', 'item_name' => 'Thinner', 'lot_number' => 'LOT-TH', 'qty' => 3],
                ['type' => 'paint', 'item_name' => 'Paint #2', 'lot_number' => 'LOT-EX1', 'qty' => 4],
                ['type' => 'paint', 'item_name' => 'Topcoat Gloss', 'lot_number' => 'LOT-EX2', 'qty' => 2],
                ['type' => 'paint', 'item_name' => 'Clear Coat', 'lot_number' => 'LOT-EX3', 'qty' => 1],
            ],
        ];

        $response = $this->actingAs($user)->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $report = SecondProcessReport::where('part_number', 'PART-EXTRAS-PAINT')->first();
        $this->assertNotNull($report);
        $this->assertCount(8, $report->materials);

        $savedNames = $report->materials->pluck('item_name')->toArray();
        $this->assertContains('Paint', $savedNames);
        $this->assertContains('Paint Basecoat', $savedNames);
        $this->assertContains('Paint Topcoat', $savedNames);
        $this->assertContains('Hardener', $savedNames);
        $this->assertContains('Thinner', $savedNames);
        $this->assertContains('Paint #2', $savedNames);
        $this->assertContains('Topcoat Gloss', $savedNames);
        $this->assertContains('Clear Coat', $savedNames);
    }

    public function test_create_form_renders_empty_initial_ng_columns_and_reusable_ng_pills(): void
    {
        $user = User::factory()->create(['is_superuser' => true]);
        $this->actingAs($user);

        // Create an existing report with custom NG to test historical NG retrieval
        $existingReport = SecondProcessReport::create([
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Buffing',
            'part_number' => 'PART-HISTORICAL-NG',
            'customer' => 'Toyota Motor Corp',
            'status' => 'draft',
        ]);
        SecondProcessNgRecord::create([
            'report_id' => $existingReport->id,
            'ng_name' => 'ORANGE PEEL CUSTOM',
            'total_ng' => 3,
            'ng_category' => 'NG-PROCESS',
        ]);

        $response = $this->get(route('second-process-reports.create'));
        $response->assertStatus(200);

        // 1. Assert initial spreadsheet table does NOT contain default hardcoded NG column headers
        $response->assertDontSee('<th class="group px-3 py-2 w-36 text-center ng-type-header relative select-none border-b border-gray-200" data-ng="SCRATCH">', false);

        // 2. Assert empty table notice is rendered
        $response->assertSee('id="ng-empty-table-notice"', false);
        $response->assertSee('Belum ada kolom Tipe NG pada tabel');

        // 3. Assert quick preset pills and historical NG are displayed for 1-click reuse
        $response->assertSee('data-ng-preset="SCRATCH"', false);
        $response->assertSee('data-ng-preset="DIRTY"', false);
        $response->assertSee('data-ng-preset="ORANGE PEEL CUSTOM"', false);

        // 4. Assert modal button and modal structure exist
        $response->assertSee('+ NG Type');
        $response->assertSee('id="ng-type-modal"', false);
        $response->assertSee('id="custom-ng-name-input"', false);

        // 5. Assert NG Default Kategori options match config('mes.sp_ng_remark_categories')
        foreach (config('mes.sp_ng_remark_categories') as $cat) {
            $response->assertSee($cat);
        }
    }

    public function test_submitting_trouble_with_zero_minutes_fails_validation(): void
    {
        $user = User::factory()->create(['is_superuser' => true]);
        $this->actingAs($user);

        $payload = [
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Buffing',
            'part_number' => 'PART-TROUBLE-ZERO',
            'customer' => 'Toyota Motor Corp',
            'status' => 'draft',
            'troubles' => [
                [
                    'penyebab' => 'Mesin',
                    'masalah' => 'Sensor nozzle rusak',
                    'penanganan' => 'Kalibrasi ulang sensor',
                    'loss_time_minutes' => 0,
                ],
            ],
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertSessionHasErrors(['troubles.0.loss_time_minutes']);
        $this->assertDatabaseMissing('second_process_reports', ['part_number' => 'PART-TROUBLE-ZERO']);
    }

    public function test_submitting_trouble_with_missing_fields_fails_validation(): void
    {
        $user = User::factory()->create(['is_superuser' => true]);
        $this->actingAs($user);

        // Missing masalah
        $payload1 = [
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Buffing',
            'part_number' => 'PART-TROUBLE-NOMSG',
            'customer' => 'Toyota Motor Corp',
            'status' => 'draft',
            'troubles' => [
                [
                    'penyebab' => 'Mesin',
                    'masalah' => '',
                    'penanganan' => 'Ganti filter',
                    'loss_time_minutes' => 15,
                ],
            ],
        ];

        $response1 = $this->post(route('second-process-reports.store'), $payload1);
        $response1->assertSessionHasErrors(['troubles.0.masalah']);

        // Missing penanganan
        $payload2 = [
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Buffing',
            'part_number' => 'PART-TROUBLE-NOPEN',
            'customer' => 'Toyota Motor Corp',
            'status' => 'draft',
            'troubles' => [
                [
                    'penyebab' => 'Mesin',
                    'masalah' => 'Filter oli tersumbat',
                    'penanganan' => '',
                    'loss_time_minutes' => 15,
                ],
            ],
        ];

        $response2 = $this->post(route('second-process-reports.store'), $payload2);
        $response2->assertSessionHasErrors(['troubles.0.penanganan']);
    }

    public function test_submitting_trouble_with_valid_data_succeeds(): void
    {
        $user = User::factory()->create(['is_superuser' => true]);
        $this->actingAs($user);

        $payload = [
            'date' => now()->toDateString(),
            'unit_line' => 'Line 1',
            'shift' => '1',
            'process_prod' => 'Buffing',
            'part_number' => 'PART-TROUBLE-VALID',
            'customer' => 'Toyota Motor Corp',
            'status' => 'draft',
            'troubles' => [
                [
                    'penyebab' => 'Mesin',
                    'masalah' => 'Dinamo mesin overheating',
                    'penanganan' => 'Pembersihan heatsink dan penggantian pendingin',
                    'loss_time_minutes' => 25,
                ],
            ],
        ];

        $response = $this->post(route('second-process-reports.store'), $payload);
        $response->assertRedirect(route('second-process-reports.index'));

        $report = SecondProcessReport::where('part_number', 'PART-TROUBLE-VALID')->first();
        $this->assertNotNull($report);
        $this->assertCount(1, $report->troubles);

        $trouble = $report->troubles->first();
        $this->assertEquals('Mesin', $trouble->penyebab);
        $this->assertEquals('Dinamo mesin overheating', $trouble->masalah);
        $this->assertEquals('Pembersihan heatsink dan penggantian pendingin', $trouble->penanganan);
        $this->assertEquals(25, $trouble->loss_time_minutes);
        $this->assertEquals('25 mins', $trouble->loss_time);
    }
}
