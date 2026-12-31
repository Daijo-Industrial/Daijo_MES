<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SidebarFeatureAccessTest extends TestCase
{
    public function test_every_sidebar_menu_has_an_access_mode(): void
    {
        $navigation = app(\App\Services\NavigationService::class);
        $configured = array_keys(config('sidebar-feature-access'));
        $configured[] = 'store-moulding.index';

        $this->assertEqualsCanonicalizing(array_keys($navigation->sidebarOptions()), $configured);
    }

    public function test_user_session_cannot_write_through_sap_integration_api(): void
    {
        $user = new User(['name' => 'API Viewer']);
        $user->sidebar_feature_modes = [
            'so.index' => 'view',
            'spk.changes.index' => 'view',
            'admin.master-list-manager' => 'view',
        ];
        $this->actingAs($user);
        foreach (['do', 'spk', 'master-list-item'] as $endpoint) {
            $this->postJson('/api/sap/'.$endpoint)->assertForbidden();
        }
    }

    public function test_assembly_report_view_modes_block_the_livewire_editor(): void
    {
        $user = new User(['name' => 'Assembly Viewer']);
        $this->actingAs($user);
        foreach (['assembly.reports.index', 'assembly.reports.launcher'] as $feature) {
            $user->sidebar_feature_modes = [$feature => 'view'];
            \Livewire\Livewire::test(\App\Livewire\Assembly\DailyReportForm::class)->assertForbidden();
        }
    }

    public function test_inspection_view_mode_blocks_edit_components_during_livewire_boot(): void
    {
        $user = new User(['name' => 'Inspection Viewer']);
        $user->sidebar_feature_modes = ['inspection-reports.index' => 'view'];
        $this->actingAs($user);

        foreach ([
            \App\Livewire\Inspection\InspectionForm::class,
            \App\Livewire\Inspection\InspectionForm\StepHeader::class,
            \App\Livewire\Inspection\InspectionForm\StepDetail::class,
            \App\Livewire\Inspection\InspectionForm\StepProblem::class,
            \App\Livewire\Inspection\InspectionForm\FinalSubmit::class,
        ] as $component) {
            \Livewire\Livewire::test($component)->assertForbidden();
        }
    }

    public function test_view_mode_rejects_each_registered_write_route(): void
    {
        $user = new User(['name' => 'Packaging Viewer']);
        $this->actingAs($user);

        foreach (config('sidebar-feature-access') as $feature => $writeRoutes) {
            $user->extra_sidebar_routes = [$feature];
            $user->sidebar_feature_modes = [$feature => 'view'];

            foreach ($writeRoutes as $name) {
                $route = Route::getRoutes()->getByName($name);
                $this->assertNotNull($route, $name);
                $parameters = array_fill_keys($route->parameterNames(), 1);

                $this->json($route->methods()[0], route($name, $parameters))->assertForbidden();
            }
        }
    }
}
