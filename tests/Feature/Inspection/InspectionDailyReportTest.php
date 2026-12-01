<?php

namespace Tests\Feature\Inspection;

use App\Livewire\Inspection\InspectionDailyReport;
use App\Models\Inspection\DetailInspectionReport;
use App\Models\Inspection\FirstInspection;
use App\Models\Inspection\InspectionDimension;
use App\Models\Inspection\InspectionJudgement;
use App\Models\Inspection\InspectionPackaging;
use App\Models\Inspection\InspectionProblem;
use App\Models\Inspection\InspectionQuantity;
use App\Models\Inspection\InspectionReport;
use App\Models\Inspection\InspectionSampling;
use App\Models\Inspection\SecondInspection;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\NavigationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class InspectionDailyReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $qualityUser;

    protected function setUp(): void
    {
        parent::setUp();

        $qualityRole = Role::firstOrCreate(['name' => 'QUALITY']);
        $this->qualityUser = User::factory()->create([
            'role_id' => $qualityRole->id,
            'email_verified_at' => now(),
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('inspection-reports.daily-report'))
            ->assertRedirect('/login');
    }

    public function test_quality_qc_admin_and_super_admin_can_access_while_other_roles_are_forbidden(): void
    {
        foreach (['QUALITY', 'QC', 'ADMIN', 'SUPER-ADMIN'] as $allowedRoleName) {
            $role = Role::firstOrCreate(['name' => $allowedRoleName]);
            $user = User::factory()->create([
                'role_id' => $role->id,
                'email_verified_at' => now(),
            ]);

            $this->actingAs($user)
                ->get(route('inspection-reports.daily-report'))
                ->assertOk()
                ->assertSee('Plastic Injection IPQC Daily Report');
        }

        foreach (['OPERATOR', 'PPIC', 'PE', 'PRODUCTION', 'STORE'] as $deniedRoleName) {
            $role = Role::firstOrCreate(['name' => $deniedRoleName]);
            $user = User::factory()->create([
                'role_id' => $role->id,
                'email_verified_at' => now(),
            ]);

            $this->actingAs($user)
                ->get(route('inspection-reports.daily-report'))
                ->assertForbidden();
        }
    }

    public function test_rbac_permission_and_navigation_menu_are_enforced(): void
    {
        $dailyPerm = Permission::where('name', 'ipqc-daily-report')->first();
        $this->assertNotNull($dailyPerm);

        $viewQualityPerm = Permission::firstOrCreate(
            ['name' => 'view-quality-links'],
            ['label' => 'View Quality Links', 'group' => 'Engineering & Quality']
        );

        $customRole = Role::create(['name' => 'QUALITY-CUSTOM']);
        $customRole->syncPermissions([$viewQualityPerm->id]);

        $customUser = User::factory()->create([
            'role_id' => $customRole->id,
            'email_verified_at' => now(),
        ]);

        // Has view-quality-links, but NOT ipqc-daily-report -> blocked and menu hidden
        $this->actingAs($customUser)
            ->get(route('inspection-reports.daily-report'))
            ->assertForbidden();

        $nav = app(NavigationService::class);
        $groupsWithoutPerm = $nav->getMenuGroups($customUser->refresh());
        $childNamesWithoutPerm = $this->extractGroupChildNames($groupsWithoutPerm, 'Plastic Injection IPQC');
        $this->assertNotContains('inspection-reports.daily-report', $childNamesWithoutPerm);
        $this->assertContains('inspection-reports.index', $childNamesWithoutPerm);

        // Grant ONLY ipqc-daily-report -> allowed, menu visible, and index/show links hidden
        $customRole->syncPermissions([$dailyPerm->id]);

        $permReport = $this->createSubmittedReport('INSP-PERM-01', '2026-11-20', 1, 'MC-01', 'CUST-A', 'PART-1', 'INSP-A', 100, 100, 0);

        $this->actingAs($customUser->refresh())
            ->get(route('inspection-reports.daily-report'))
            ->assertOk()
            ->assertDontSee('href="' . route('inspection-reports.index') . '"', false)
            ->assertDontSee('href="' . route('inspection-reports.show', $permReport->id) . '"', false);

        $groupsWithPerm = $nav->getMenuGroups($customUser->refresh());
        $childNamesWithPerm = $this->extractGroupChildNames($groupsWithPerm, 'Plastic Injection IPQC');
        $this->assertContains('inspection-reports.daily-report', $childNamesWithPerm);

        // Revoking permission mid-session blocks subsequent Livewire updates via boot()
        $livewire = Livewire::actingAs($customUser->refresh())
            ->test(InspectionDailyReport::class);
        $customRole->syncPermissions([]);
        auth()->setUser($customUser->refresh());
        $livewire->call('setShiftFilter', '1')
            ->assertForbidden();

        // Default QUALITY user also sees dedicated menu
        $qualityGroups = $nav->getMenuGroups($this->qualityUser);
        $qualityChildNames = $this->extractGroupChildNames($qualityGroups, 'Plastic Injection IPQC');
        $this->assertContains('inspection-reports.daily-report', $qualityChildNames);
    }

    /**
     * @param array<int, mixed> $groups
     * @return array<int, string>
     */
    private function extractGroupChildNames(array $groups, string $groupLabel): array
    {
        foreach ($groups as $group) {
            if (! is_array($group) || ($group['label'] ?? null) !== $groupLabel) {
                continue;
            }

            $children = is_array($group['children'] ?? null) ? $group['children'] : [];

            return array_values(array_filter(
                array_map(
                    fn (mixed $child): string => is_array($child) && is_string($child['name'] ?? null) ? $child['name'] : '',
                    $children
                ),
                fn (string $name): bool => $name !== ''
            ));
        }

        return [];
    }

    public function test_migration_assigns_permission_to_existing_configured_quality_qc_and_admin_roles(): void
    {
        $qualityRole = Role::firstOrCreate(['name' => 'QUALITY']);
        $qcRole = Role::firstOrCreate(['name' => 'QC']);
        $adminRole = Role::firstOrCreate(['name' => 'ADMIN']);
        $operatorRole = Role::firstOrCreate(['name' => 'OPERATOR']);

        $qualityRole->syncPermissions([]);
        $qcRole->syncPermissions([]);
        $adminRole->syncPermissions([]);
        $operatorRole->syncPermissions([]);

        $migration = require base_path('database/migrations/2026_12_01_000001_create_ipqc_daily_report_permission.php');
        $migration->up();

        $perm = Permission::where('name', 'ipqc-daily-report')->first();
        $this->assertNotNull($perm);

        foreach ([$qualityRole, $qcRole, $adminRole] as $expectedRole) {
            $this->assertTrue(
                DB::table('role_permissions')
                    ->where('role_id', $expectedRole->id)
                    ->where('permission_id', $perm->id)
                    ->exists(),
                "Role {$expectedRole->name} should receive ipqc-daily-report in role_permissions"
            );
            $this->assertTrue($expectedRole->refresh()->hasPermission('ipqc-daily-report'));
        }

        $this->assertFalse($operatorRole->refresh()->hasPermission('ipqc-daily-report'));
    }

    public function test_smart_date_selector_uses_distinct_available_dates_and_navigates_across_gaps(): void
    {
        $this->createSubmittedReport('INSP-D1-A', '2026-11-10', 1, 'MC-01', 'CUST-A', 'PART-1', 'INSP-A', 1000, 980, 20);
        $this->createSubmittedReport('INSP-D1-B', '2026-11-10', 2, 'MC-02', 'CUST-B', 'PART-2', 'INSP-B', 500, 500, 0);
        $this->createDraftReportWithDetails('INSP-D2-DRAFT', '2026-11-12', 1, 'MC-01', 'CUST-A', 'PART-1', 'INSP-A', 400, 390, 10);
        $this->createSubmittedReport('INSP-D3-A', '2026-11-15', 1, 'MC-03', 'CUST-C', 'PART-3', 'INSP-C', 2000, 1950, 50);

        $component = Livewire::actingAs($this->qualityUser)
            ->test(InspectionDailyReport::class)
            ->assertSet('availableDates', ['2026-11-10', '2026-11-12', '2026-11-15'])
            ->assertSet('selectedDate', '2026-11-15')
            ->assertSet('dailyData.kpi.total_reports', 1)
            ->assertSet('dailyData.kpi.total_output', 2000);

        // Previous available skips 2026-11-14 and 2026-11-13 -> lands on 2026-11-12
        $component->call('goToPreviousAvailableDate')
            ->assertSet('selectedDate', '2026-11-12')
            ->assertSet('dailyData.kpi.draft_count', 1)
            ->assertSet('dailyData.kpi.total_output', 400)
            ->assertSet('dailyData.kpi.total_pass', 390)
            ->assertSet('dailyData.kpi.total_reject', 10);

        // Previous available again -> lands on 2026-11-10 (combines both reports)
        $component->call('goToPreviousAvailableDate')
            ->assertSet('selectedDate', '2026-11-10')
            ->assertSet('dailyData.kpi.total_reports', 2)
            ->assertSet('dailyData.kpi.total_output', 1500)
            ->assertSet('dailyData.kpi.total_pass', 1480)
            ->assertSet('dailyData.kpi.total_reject', 20);

        // Next available -> lands back on 2026-11-12
        $component->call('goToNextAvailableDate')
            ->assertSet('selectedDate', '2026-11-12');

        // Switching to Submitted Only removes 2026-11-12 and snaps to latest submitted date 2026-11-15
        $component->call('setStatusScope', 'submitted')
            ->assertSet('availableDates', ['2026-11-10', '2026-11-15'])
            ->assertSet('selectedDate', '2026-11-15')
            ->assertDispatched('daily-dates-updated');

        // Switching to Draft Only restricts availableDates to ['2026-11-12']
        $component->call('setStatusScope', 'draft')
            ->assertSet('availableDates', ['2026-11-12'])
            ->assertSet('selectedDate', '2026-11-12');
    }

    public function test_initial_date_prefers_today_when_today_has_reports(): void
    {
        $configuredTz = config('mes.timezone');
        $timezone = is_string($configuredTz) && $configuredTz !== '' ? $configuredTz : 'Asia/Jakarta';
        $today = Carbon::now($timezone)->toDateString();
        $earlier = Carbon::now($timezone)->subDays(3)->toDateString();

        $this->createSubmittedReport('INSP-OLD', $earlier, 1, 'MC-01', 'CUST-A', 'PART-1', 'INSP-A', 500, 500, 0);
        $this->createSubmittedReport('INSP-TODAY', $today, 1, 'MC-01', 'CUST-A', 'PART-1', 'INSP-A', 800, 790, 10);

        Livewire::actingAs($this->qualityUser)
            ->test(InspectionDailyReport::class)
            ->assertSet('selectedDate', $today)
            ->assertSet('dailyData.kpi.total_output', 800);
    }

    public function test_unavailable_url_date_shows_empty_state_and_allows_jumping_to_nearest_date(): void
    {
        $this->createSubmittedReport('INSP-AVAIL-1', '2026-11-10', 1, 'MC-01', 'CUST-A', 'PART-1', 'INSP-A', 1000, 990, 10);
        $this->createSubmittedReport('INSP-AVAIL-2', '2026-11-20', 1, 'MC-02', 'CUST-B', 'PART-2', 'INSP-B', 1000, 950, 50);

        Livewire::actingAs($this->qualityUser)
            ->withQueryParams(['date' => '2026-11-12'])
            ->test(InspectionDailyReport::class)
            ->assertSet('selectedDate', '2026-11-12')
            ->assertSet('dailyData.navigation.is_available', false)
            ->assertSee('There are no Plastic Injection IPQC reports recorded')
            ->call('jumpToNearestAvailableDate')
            ->assertSet('selectedDate', '2026-11-10')
            ->assertSet('dailyData.kpi.total_reports', 1);
    }

    public function test_daily_insights_compute_deltas_alerts_problems_filters_and_csv_export(): void
    {
        // Previous day baseline: 1000 output, 950 pass (95.0%), 50 reject (5.0%), 20 min loss time
        $prevReport = $this->createSubmittedReport(
            'INSP-PREV-01',
            '2026-11-18',
            1,
            'MC-01',
            'PT Alpha',
            'PN-PREV',
            'Siti',
            1000,
            950,
            50,
            ['inspector' => 'Siti', 'leader' => 'Leader', 'head' => 'Head']
        );
        InspectionProblem::create([
            'inspection_report_document_number' => $prevReport->document_number,
            'type' => 'MOLD PROBLEM',
            'time' => '09:00:00',
            'cycle_time' => 20,
            'remarks' => 'Vent cleaning',
        ]);

        // Target date: 2 reports across Shift 1 & Shift 2 with full quality gate data
        $r1 = $this->createSubmittedReport(
            'INSP-DAY-01',
            '2026-11-19',
            1,
            'MC-01',
            '=PT Alpha',
            'PN-001',
            'Siti',
            1000,
            990,
            10,
            ['inspector' => 'Siti', 'leader' => null, 'head' => null]
        );
        $d1 = DetailInspectionReport::create([
            'inspection_report_document_number' => $r1->document_number,
            'document_number' => 'DIR-DAY-01-P1',
            'period' => 1,
            'start_datetime' => '2026-11-19 07:30:00',
            'end_datetime' => '2026-11-19 09:30:00',
        ]);
        FirstInspection::create([
            'detail_inspection_report_document_number' => $d1->document_number,
            'appearance' => 'NG',
            'remarks' => 'Flash on parting line',
            'weight' => 112.0,
            'weight_uom' => 'g',
            'fitting_test' => 'Tight',
        ]);
        InspectionDimension::create([
            'inspection_report_document_number' => $r1->document_number,
            'lower_limit' => 10.0,
            'upper_limit' => 10.5,
            'limit_uom' => 'mm',
            'actual_value' => 10.8,
            'judgement' => 'NG',
            'area' => 'Outer Boss B',
            'remarks' => 'Oversize',
        ]);
        $sec1 = SecondInspection::create([
            'detail_inspection_report_document_number' => $d1->document_number,
            'document_number' => 'SEC-DAY-01-P1',
            'lot_size_quantity' => 1000,
        ]);
        InspectionSampling::create([
            'second_inspection_document_number' => $sec1->document_number,
            'quantity' => 50,
            'box_label' => 'BOX-A1',
            'appearance' => 'NG',
            'ng_quantity' => 3,
            'remarks' => 'Silver streak',
        ]);
        InspectionPackaging::create([
            'second_inspection_document_number' => $sec1->document_number,
            'snp' => 50,
            'box_label' => 'BOX-A1',
            'judgement' => 'NG',
            'remarks' => 'Damaged divider',
        ]);
        InspectionProblem::create([
            'inspection_report_document_number' => $r1->document_number,
            'type' => 'MACHINE PROBLEM',
            'time' => '08:15:00',
            'cycle_time' => 35,
            'remarks' => 'Heater zone 2 unstable',
        ]);

        $r2 = $this->createSubmittedReport(
            'INSP-DAY-02',
            '2026-11-19',
            2,
            'MC-02',
            'PT Beta',
            'PN-002',
            'Budi',
            1000,
            970,
            30,
            ['inspector' => 'Budi', 'leader' => 'Leader', 'head' => 'Head']
        );
        $d2 = DetailInspectionReport::create([
            'inspection_report_document_number' => $r2->document_number,
            'document_number' => 'DIR-DAY-02-P1',
            'period' => 1,
            'start_datetime' => '2026-11-19 15:30:00',
            'end_datetime' => '2026-11-19 17:30:00',
        ]);
        // Weight variance > 5% with OK appearance must trigger BOTH FPI alert and matrix Gates NG
        FirstInspection::create([
            'detail_inspection_report_document_number' => $d2->document_number,
            'appearance' => 'OK',
            'remarks' => null,
            'weight' => 110.0,
            'weight_uom' => 'g',
            'fitting_test' => 'OK',
        ]);

        $component = Livewire::actingAs($this->qualityUser)
            ->test(InspectionDailyReport::class)
            ->assertSet('selectedDate', '2026-11-19')
            ->assertSet('dailyData.kpi.total_reports', 2)
            ->assertSet('dailyData.kpi.total_output', 2000)
            ->assertSet('dailyData.kpi.total_pass', 1960)
            ->assertSet('dailyData.kpi.total_reject', 40)
            ->assertSet('dailyData.kpi.pass_rate', 98.0)
            ->assertSet('dailyData.kpi.reject_rate', 2.0)
            ->assertSet('dailyData.kpi.total_loss_time', 35)
            // Deltas vs 2026-11-18: reports +1, output +1000, pass_rate +3.0, reject_rate -3.0, loss_time +15
            ->assertSet('dailyData.deltas.reports', 1)
            ->assertSet('dailyData.deltas.output', 1000)
            ->assertSet('dailyData.deltas.pass_rate', 3.0)
            ->assertSet('dailyData.deltas.reject_rate', -3.0)
            ->assertSet('dailyData.deltas.loss_time', 15)
            ->assertSee('Flash on parting line')
            ->assertSee('Appearance NG & Weight Variance (>5%)')
            ->assertSee('Outer Boss B')
            ->assertSee('BOX-A1')
            ->assertSee('MACHINE PROBLEM')
            ->assertSee('INSP-DAY-01')
            ->assertSee('INSP-DAY-02');

        $alerts = $component->get('dailyData.alerts');
        $this->assertCount(2, $alerts['fpi']);
        $this->assertSame('Appearance NG & Weight Variance (>5%)', $alerts['fpi'][0]['issue_type']);
        $this->assertSame('Weight Variance (>5%)', $alerts['fpi'][1]['issue_type']);
        $this->assertCount(1, $alerts['dimensions']);
        $this->assertCount(2, $alerts['sampling_packaging']);
        $this->assertCount(1, $alerts['completeness']);
        $this->assertSame('INSP-DAY-01', $alerts['completeness'][0]['document_number']);

        $matrix = $component->get('dailyData.matrix');
        $this->assertSame(1, $matrix[0]['fpi_ng_count']);
        $this->assertSame(1, $matrix[1]['fpi_ng_count']);

        // Shift filter highlights Shift 2 pill and narrows to Shift 2 only
        $component->call('setShiftFilter', '2')
            ->assertSet('shift', '2')
            ->assertSet('dailyData.kpi.total_reports', 1)
            ->assertSet('dailyData.kpi.total_output', 1000)
            ->assertSet('dailyData.kpi.total_reject', 30)
            ->assertSeeHtml('wire:click="setShiftFilter(\'2\')"')
            ->assertDispatched('daily-charts-ready');

        $this->assertMatchesRegularExpression(
            '/wire:click="setShiftFilter\(\'2\'\)"[^>]*bg-zinc-900 text-white/',
            $component->html()
        );

        // Reset shift, then verify non-scalar / malformed draftFilters payload is handled safely without TypeError
        $component->call('setShiftFilter', '')
            ->set('draftFilters', ['customer' => ['bad'], 'machine_number' => null])
            ->call('applySecondaryFilters')
            ->assertSet('customer', '')
            ->assertSet('machineNumber', '')
            ->assertSet('inspector', '')
            ->assertSet('dailyData.kpi.total_reports', 2);

        // Apply secondary batch filter for =PT Alpha
        $component->set('draftFilters.customer', '=PT Alpha')
            ->call('applySecondaryFilters')
            ->assertSet('dailyData.kpi.total_reports', 1)
            ->assertSee('INSP-DAY-01')
            ->assertDontSee('INSP-DAY-02');

        // CSV Export neutralizes formula prefix ('=PT Alpha) and outputs selected filtered rows
        $csvResponse = $component->call('exportCsv');
        $csvResponse->assertFileDownloaded('ipqc-daily-report-20261119.csv');
        $csvContent = $csvResponse->effects['download']['content'] ?? null;
        if (is_string($csvContent)) {
            $decoded = base64_decode($csvContent, true);
            $csvText = $decoded !== false ? $decoded : $csvContent;
            $this->assertStringContainsString("'=PT Alpha", $csvText);
        }
    }

    public function test_shift_3_overnight_window_uses_config_mes_shifts_and_rolls_early_morning_entries_to_start_date(): void
    {
        // Shift 3 started before midnight on 2026-12-01 (23:45 WIB)
        $rEvening = $this->createSubmittedReport('INSP-S3-EVE', '2026-12-01', 3, 'MC-01', 'CUST-A', 'PART-S3A', 'INSP-A', 600, 590, 10);
        DB::table('inspection_reports')
            ->where('id', $rEvening->id)
            ->update(['created_at' => Carbon::parse('2026-12-01 23:45:00', 'Asia/Jakarta')->setTimezone('UTC')]);

        // Shift 3 started after midnight on 2026-12-02 (01:30 WIB, saved with calendar date 2026-12-02)
        $rMorning = $this->createSubmittedReport('INSP-S3-AM', '2026-12-02', 3, 'MC-02', 'CUST-A', 'PART-S3B', 'INSP-B', 400, 395, 5);
        DB::table('inspection_reports')
            ->where('id', $rMorning->id)
            ->update(['created_at' => Carbon::parse('2026-12-02 01:30:00', 'Asia/Jakarta')->setTimezone('UTC')]);

        // Shift 3 entry whose period detail starts at 2026-12-02 03:30 WIB (also belongs to 2026-12-01 Shift 3)
        $rPeriod = $this->createSubmittedReport('INSP-S3-PER', '2026-12-02', 3, 'MC-03', 'CUST-A', 'PART-S3C', 'INSP-C', 300, 300, 0);
        DetailInspectionReport::create([
            'inspection_report_document_number' => $rPeriod->document_number,
            'document_number' => 'DIR-S3-PER-P3',
            'period' => 3,
            'start_datetime' => '2026-12-02 03:30:00',
            'end_datetime' => '2026-12-02 05:30:00',
        ]);

        // Shift 1 on 2026-12-02 remains on 2026-12-02
        $this->createSubmittedReport('INSP-S1-DEC2', '2026-12-02', 1, 'MC-04', 'CUST-B', 'PART-S1', 'INSP-D', 500, 500, 0);

        $component = Livewire::actingAs($this->qualityUser)
            ->withQueryParams(['date' => '2026-12-01'])
            ->test(InspectionDailyReport::class)
            ->assertSet('availableDates', ['2026-12-01', '2026-12-02'])
            ->assertSet('dailyData.kpi.total_reports', 3)
            ->assertSet('dailyData.kpi.total_output', 1300)
            ->assertSee('INSP-S3-EVE')
            ->assertSee('INSP-S3-AM')
            ->assertSee('INSP-S3-PER')
            ->assertDontSee('INSP-S1-DEC2')
            ->assertSee('01 Dec 23:30 - 02 Dec 07:30');

        // Navigating to 2026-12-02 shows only Shift 1 (no double-counted Shift 3 from 01 Dec night)
        $component->call('goToNextAvailableDate')
            ->assertSet('selectedDate', '2026-12-02')
            ->assertSet('dailyData.kpi.total_reports', 1)
            ->assertSet('dailyData.kpi.total_output', 500)
            ->assertSee('INSP-S1-DEC2')
            ->assertDontSee('INSP-S3-AM');
    }

    public function test_shifts_and_initial_production_date_are_driven_dynamically_by_config_mes(): void
    {
        config()->set('mes.shifts', [
            1 => ['name' => 'Morning A', 'start' => '07:30', 'end' => '15:30'],
            4 => ['name' => 'Overnight D', 'start' => '23:30', 'end' => '07:30'],
        ]);

        $this->createSubmittedReport('INSP-CFG-1', '2026-12-01', 1, 'MC-01', 'CUST-A', 'PART-1', 'INSP-A', 700, 700, 0);
        $this->createSubmittedReport('INSP-CFG-4', '2026-12-01', 4, 'MC-02', 'CUST-A', 'PART-2', 'INSP-B', 300, 290, 10);

        Carbon::setTestNow(Carbon::create(2026, 12, 2, 2, 0, 0, 'Asia/Jakarta'));

        try {
            Livewire::actingAs($this->qualityUser)
                ->test(InspectionDailyReport::class)
                // Before 07:30 WIB on Dec 02 -> active production date resolves to Dec 01
                ->assertSet('selectedDate', '2026-12-01')
                ->assertSee('Morning A')
                ->assertSee('Overnight D')
                ->assertSee('01 Dec 23:30 - 02 Dec 07:30')
                ->call('setShiftFilter', '4')
                ->assertSet('shift', '4')
                ->assertSet('dailyData.kpi.total_reports', 1)
                ->assertSet('dailyData.kpi.total_output', 300)
                ->assertSee('INSP-CFG-4')
                ->assertDontSee('INSP-CFG-1');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_daily_report_matrix_and_csv_include_std_and_avg_actual_production_cycle_times(): void
    {
        $report = $this->createSubmittedReport('INSP-CT-01', '2026-11-25', 1, 'MC-01', 'CUST-CT', 'PART-CT', 'INSP-CT', 500, 495, 5);
        $report->update(['production_cycle_time' => 30.0]);

        $d1 = DetailInspectionReport::create([
            'inspection_report_document_number' => $report->document_number,
            'document_number' => 'DIR-CT-P1',
            'period' => 1,
            'start_datetime' => '2026-11-25 07:30:00',
            'end_datetime' => '2026-11-25 09:30:00',
        ]);
        FirstInspection::create([
            'detail_inspection_report_document_number' => $d1->document_number,
            'appearance' => 'OK',
            'weight' => 100.0,
            'weight_uom' => 'g',
            'production_cycle_time' => 31.0,
        ]);

        $d2 = DetailInspectionReport::create([
            'inspection_report_document_number' => $report->document_number,
            'document_number' => 'DIR-CT-P2',
            'period' => 2,
            'start_datetime' => '2026-11-25 09:30:00',
            'end_datetime' => '2026-11-25 11:30:00',
        ]);
        FirstInspection::create([
            'detail_inspection_report_document_number' => $d2->document_number,
            'appearance' => 'OK',
            'weight' => 100.0,
            'weight_uom' => 'g',
            'production_cycle_time' => 32.0,
        ]);

        $d3 = DetailInspectionReport::create([
            'inspection_report_document_number' => $report->document_number,
            'document_number' => 'DIR-CT-P3',
            'period' => 3,
            'start_datetime' => '2026-11-25 11:30:00',
            'end_datetime' => '2026-11-25 13:30:00',
        ]);
        FirstInspection::create([
            'detail_inspection_report_document_number' => $d3->document_number,
            'appearance' => 'OK',
            'weight' => 100.0,
            'weight_uom' => 'g',
            'production_cycle_time' => null,
        ]);

        $component = Livewire::actingAs($this->qualityUser)
            ->test(InspectionDailyReport::class)
            ->assertSet('dailyData.matrix.0.std_cycle_time', 30.0)
            ->assertSet('dailyData.matrix.0.avg_actual_cycle_time', 31.5)
            ->assertSee('Std 30s')
            ->assertSee('Act 31.5s');

        $csvResponse = $component->call('exportCsv');
        $csvResponse->assertFileDownloaded('ipqc-daily-report-20261125.csv');
        $csvContent = $csvResponse->effects['download']['content'] ?? null;
        $this->assertIsString($csvContent);
        $decoded = base64_decode($csvContent, true);
        $csvText = $decoded !== false ? $decoded : $csvContent;
        $this->assertStringContainsString('Std Cycle Time (s)', $csvText);
        $this->assertStringContainsString('Avg Actual Cycle Time (s)', $csvText);
        $this->assertStringContainsString(',30,31.5,', $csvText);
    }

    private function createSubmittedReport(
        string $docNum,
        string $date,
        int $shift,
        string $machine,
        string $customer,
        string $partNumber,
        string $inspector,
        int $output,
        int $pass,
        int $reject,
        array $signatures = ['inspector' => 'Signed', 'leader' => 'Signed', 'head' => 'Signed']
    ): InspectionReport {
        $report = InspectionReport::create([
            'document_number' => $docNum,
            'customer' => $customer,
            'inspection_date' => $date,
            'part_number' => $partNumber,
            'part_name' => 'PART ' . $partNumber,
            'weight' => 100.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => 'CAV-1',
            'machine_number' => $machine,
            'shift' => $shift,
            'operator' => 'OP-1',
            'inspector' => $inspector,
            'status' => 'submitted',
            'inspector_autograph' => $signatures['inspector'] ?? null,
            'leader_autograph' => $signatures['leader'] ?? null,
            'head_autograph' => $signatures['head'] ?? null,
        ]);

        InspectionQuantity::create([
            'inspection_report_document_number' => $docNum,
            'output_quantity' => $output,
            'pass_quantity' => $pass,
            'pass_rate' => $output > 0 ? round(($pass / $output) * 100, 2) : 0,
            'reject_quantity' => $reject,
            'reject_rate' => $output > 0 ? round(($reject / $output) * 100, 2) : 0,
            'sampling_quantity' => 50,
            'ng_sample_quantity' => 0,
            'ng_sample_rate' => 0,
        ]);

        return $report;
    }

    private function createDraftReportWithDetails(
        string $docNum,
        string $date,
        int $shift,
        string $machine,
        string $customer,
        string $partNumber,
        string $inspector,
        int $lotSize,
        int $pass,
        int $reject
    ): InspectionReport {
        $report = InspectionReport::create([
            'document_number' => $docNum,
            'customer' => $customer,
            'inspection_date' => $date,
            'part_number' => $partNumber,
            'part_name' => 'PART ' . $partNumber,
            'weight' => 100.0,
            'weight_uom' => 'g',
            'material' => 'PP',
            'color' => 'BLACK',
            'tool_number_or_cav_number' => 'CAV-1',
            'machine_number' => $machine,
            'shift' => $shift,
            'operator' => 'OP-1',
            'inspector' => $inspector,
            'status' => 'draft',
        ]);

        $detail = DetailInspectionReport::create([
            'inspection_report_document_number' => $docNum,
            'document_number' => "DIR-{$docNum}-P1",
            'period' => 1,
            'start_datetime' => "{$date} 07:30:00",
            'end_datetime' => "{$date} 09:30:00",
        ]);

        SecondInspection::create([
            'detail_inspection_report_document_number' => $detail->document_number,
            'document_number' => "SEC-{$docNum}-P1",
            'lot_size_quantity' => $lotSize,
        ]);

        InspectionJudgement::create([
            'detail_inspection_report_document_number' => $detail->document_number,
            'pass_quantity' => $pass,
            'reject_quantity' => $reject,
        ]);

        return $report;
    }
}
