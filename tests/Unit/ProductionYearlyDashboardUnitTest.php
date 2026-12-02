<?php

namespace Tests\Unit;

use App\Livewire\ProductionYearlyDashboard;
use App\Services\NavigationService;
use App\Services\PlantContextService;
use Illuminate\Support\Facades\Route;
use Mockery;
use Tests\TestCase;

class ProductionYearlyDashboardUnitTest extends TestCase
{
    public function test_navigation_schema_includes_yearly_production_dashboard(): void
    {
        $mock = Mockery::mock(PlantContextService::class);
        $mock->shouldReceive('supportsSecondProcess')->andReturn(true)->byDefault();
        $navService = new NavigationService($mock);

        $schema = $navService->navigationSchema();
        $dashboardGroup = collect($schema)->firstWhere('label', 'Dashboard All');
        $this->assertNotNull($dashboardGroup);

        $yearlyItem = collect($dashboardGroup['children'] ?? [])->firstWhere('name', 'production-yearly-dashboard');
        $this->assertNotNull($yearlyItem);
        $this->assertSame('Yearly Production Dashboard (BOD)', $yearlyItem['label']);
        $this->assertContains('view-production-links', $yearlyItem['can']);

        $monthlyItem = collect($dashboardGroup['children'] ?? [])->firstWhere('name', 'production-dashboard');
        $this->assertNotNull($monthlyItem);
        $this->assertSame('Production Dashboard', $monthlyItem['label']);
    }

    public function test_route_production_yearly_dashboard_is_registered(): void
    {
        $this->assertTrue(Route::has('production-yearly-dashboard'));
        $this->assertSame(url('/production-yearly-dashboard'), route('production-yearly-dashboard'));

        // Assert uses layouts.dashboard (clean fullscreen without sidebar, like production-dashboard)
        $ref = new \ReflectionClass(ProductionYearlyDashboard::class);
        $attributes = $ref->getAttributes(\Livewire\Attributes\Layout::class);
        $this->assertNotEmpty($attributes);
        $this->assertSame('layouts.dashboard', $attributes[0]->getArguments()[0]);
    }

    public function test_machine_filter_partitioning_by_plant(): void
    {
        $component = new class extends ProductionYearlyDashboard
        {
            public function setAllMachinesForTest(array $machines): void
            {
                $this->allMachines = $machines;
            }

            public function testFilter(): void
            {
                // call protected/private via reflection or wrapper
                $ref = new \ReflectionMethod(ProductionYearlyDashboard::class, 'updateFilteredMachines');
                $ref->setAccessible(true);
                $ref->invoke($this);
            }
        };

        $dummyMachines = [
            ['id' => 1, 'name' => 'K0150A', 'plant' => 'karawang'],
            ['id' => 2, 'name' => 'K2800A', 'plant' => 'karawang'],
            ['id' => 3, 'name' => 'MC-05', 'plant' => 'kbn'],
            ['id' => 4, 'name' => 'MC-10', 'plant' => 'kbn'],
        ];

        $component->setAllMachinesForTest($dummyMachines);

        // Test Karawang filter
        $component->plant = 'karawang';
        $component->testFilter();
        $this->assertCount(2, $component->machines);
        $this->assertEquals(['K0150A', 'K2800A'], array_column($component->machines, 'name'));

        // Test KBN filter
        $component->plant = 'kbn';
        $component->testFilter();
        $this->assertCount(2, $component->machines);
        $this->assertEquals(['MC-05', 'MC-10'], array_column($component->machines, 'name'));

        // Test All Plants filter
        $component->plant = '';
        $component->testFilter();
        $this->assertCount(4, $component->machines);
    }

    public function test_yearly_view_structure_meets_bod_executive_requirements(): void
    {
        $viewContent = file_get_contents(resource_path('views/livewire/production-yearly-dashboard.blade.php'));

        // 1. Executive Header & BOD labels
        $this->assertStringContainsString('Executive Production Dashboard (Tahunan)', $viewContent);
        $this->assertStringContainsString('Dewan Direksi', $viewContent);

        // 2. 4 Hero KPI Cards
        $this->assertStringContainsString('Total Target Tahunan', $viewContent);
        $this->assertStringContainsString('Total Output Aktual', $viewContent);
        $this->assertStringContainsString('Rasio Pencapaian (% Achievement)', $viewContent);
        $this->assertStringContainsString('Tingkat Cacat (NG Rate Tahunan)', $viewContent);

        // 3. 12-Month Performance Trend & Machine Matrix
        $this->assertStringContainsString('Perkembangan Kinerja Bulanan', $viewContent);
        $this->assertStringContainsString('Matriks Produktivitas & Efisiensi Mesin', $viewContent);
        $this->assertStringContainsString('Analisis 5 Kategori Defect Terbesar', $viewContent);

        // 4. Shop-floor & Enterprise Invariant Compliance
        // No decorative emojis: ✓, ⏳, ⛔, 📋, 📝, 🔧
        $this->assertDoesNotMatchRegularExpression('/[✓⏳⛔📋📝🔧]/u', $viewContent);
        // Table layout fixed for desktop zero horizontal scroll
        $this->assertStringContainsString('table-fixed', $viewContent);

        // 5. User BOD Color & Threshold Criteria
        // Left bar Target: neutral slate; Right bar Actual: >=90% emerald, 80-89% blue, <80% rose
        $this->assertStringContainsString('bg-slate-300 dark:bg-slate-600', $viewContent);
        $this->assertStringContainsString('bg-emerald-500', $viewContent);
        $this->assertStringContainsString('bg-blue-500', $viewContent);
        $this->assertStringContainsString('bg-rose-500', $viewContent);
        $this->assertStringContainsString('≥90% (Tercapai)', $viewContent);
        $this->assertStringContainsString('80-89% (Kurang)', $viewContent);
        $this->assertStringContainsString('&lt;80% (Kritis)', $viewContent);
    }

    public function test_monthly_dashboard_contains_bod_yearly_switcher(): void
    {
        $content = file_get_contents(resource_path('views/livewire/Production-dashboard.blade.php'));

        $this->assertStringContainsString("route('production-yearly-dashboard')", $content);
        $this->assertStringContainsString('Yearly Dashboard (BOD)', $content);
    }

    public function test_yearly_dashboard_service_code_calculates_target_from_hourly_remarks_without_unstarted_quantity(): void
    {
        $serviceCode = file_get_contents(app_path('Services/ProductionDashboardService.php'));

        $this->assertStringContainsString('$target = $dicTarget;', $serviceCode);
        $this->assertStringNotContainsString('$target = $dicTarget > 0 ? $dicTarget : (int) ($dic->quantity ?? 0);', $serviceCode);
    }

    public function test_monthly_and_yearly_actual_and_target_are_strictly_synchronized(): void
    {
        $service = app(\App\Services\ProductionDashboardService::class);

        // Pre-create machines and DICs
        $role = \App\Models\Role::firstOrCreate(['name' => 'OPERATOR']);
        $user = \App\Models\User::firstOrCreate(
            ['name' => '0450J'],
            ['email' => '0450j@test.com', 'password' => 'secret', 'role_id' => $role->id, 'is_active' => true]
        );
        $date = \Carbon\Carbon::parse('2026-11-15');

        $dic = \App\Models\DailyItemCode::create([
            'user_id' => $user->id,
            'start_date' => $date->toDateString(),
            'item_code' => 'TEST-SYNC-ITEM',
            'shift' => 1,
            'plan_target' => 500,
            'actual_target' => 500,
            'total_ok' => 450,
        ]);

        $hr = \App\Models\HourlyRemark::create([
            'dic_id' => $dic->id,
            'start_time' => '08:00',
            'end_time' => '09:00',
            'target' => 500,
            'actual_production' => 450,
            'pic' => 'Tester',
        ]);

        // Monthly calculation
        $monthly = $service->getAllDashboardData($date->copy()->startOfMonth(), $date->copy()->endOfMonth(), null, null, 'kbn', null, true);
        $monthlyTarget = $monthly['summary']['total_target'] ?? 0;
        $monthlyActual = $monthly['summary']['total_actual'] ?? 0;

        // Yearly calculation
        $yearly = $service->getYearlyDashboardData(2026, 'kbn', null, true);
        $novData = collect($yearly['monthly_metrics'])->firstWhere('month_number', 11);
        $yearlyTarget = $novData['target'] ?? 0;
        $yearlyActual = $novData['actual'] ?? 0;

        $this->assertSame($monthlyTarget, $yearlyTarget, 'Monthly and Yearly Target must be identical');
        $this->assertSame($monthlyActual, $yearlyActual, 'Monthly and Yearly Actual must be identical');
    }

    public function test_yearly_top_defects_includes_affected_models_breakdown(): void
    {
        $service = app(\App\Services\ProductionDashboardService::class);
        $role = \App\Models\Role::firstOrCreate(['name' => 'OPERATOR']);
        $machine = \App\Models\User::firstOrCreate(
            ['name' => '0450J'],
            ['email' => '0450j_defect@test.com', 'password' => 'secret', 'role_id' => $role->id, 'is_active' => true]
        );

        $ngGas = \App\Models\ProductionNgType::firstOrCreate(['ng_type' => 'GASMARK']);

        // Create 2 models with GASMARK NG
        $dic1 = \App\Models\DailyItemCode::create([
            'user_id' => $machine->id,
            'start_date' => '2026-10-10',
            'item_code' => 'YEARLY-MOD-A',
            'shift' => 1,
        ]);
        $hr1 = \App\Models\HourlyRemark::create([
            'dic_id' => $dic1->id,
            'start_time' => '08:00',
            'end_time' => '09:00',
            'target' => 100,
            'actual_production' => 80,
            'pic' => 'Op 1',
        ]);
        \App\Models\ProductionNgDetail::create([
            'hourly_remark_id' => $hr1->id,
            'ng_type_id' => $ngGas->id,
            'ng_quantity' => 25,
        ]);

        $dic2 = \App\Models\DailyItemCode::create([
            'user_id' => $machine->id,
            'start_date' => '2026-11-12',
            'item_code' => 'YEARLY-MOD-B',
            'shift' => 2,
        ]);
        $hr2 = \App\Models\HourlyRemark::create([
            'dic_id' => $dic2->id,
            'start_time' => '16:00',
            'end_time' => '17:00',
            'target' => 200,
            'actual_production' => 150,
            'pic' => 'Op 2',
        ]);
        \App\Models\ProductionNgDetail::create([
            'hourly_remark_id' => $hr2->id,
            'ng_type_id' => $ngGas->id,
            'ng_quantity' => 75,
        ]);

        $yearly = $service->getYearlyDashboardData(2026, 'kbn', $machine->id, true);
        $gas = collect($yearly['top_defects'])->firstWhere('type_name', 'GASMARK');

        $this->assertNotNull($gas);
        $this->assertSame(100, $gas['quantity']);
        $this->assertSame(2, $gas['models_count']);
        $this->assertCount(2, $gas['models']);

        // Sorted descending by NG quantity
        $this->assertSame('YEARLY-MOD-B', $gas['models'][0]['item_code']);
        $this->assertSame(75, $gas['models'][0]['quantity']);
        $this->assertSame(75.0, $gas['models'][0]['percentage']);

        $this->assertSame('YEARLY-MOD-A', $gas['models'][1]['item_code']);
        $this->assertSame(25, $gas['models'][1]['quantity']);
        $this->assertSame(25.0, $gas['models'][1]['percentage']);
    }
}
