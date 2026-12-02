<?php

namespace App\Livewire;

use App\Models\MasterMachine;
use App\Models\User;
use App\Services\PlantContextService;
use App\Services\ProductionDashboardService;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.dashboard')]
class ProductionYearlyDashboard extends Component
{
    public int $year;

    public string $plant = ''; // '', 'karawang', 'kbn'

    public ?int $machineUserId = null;

    public array $years = [];

    public array $allMachines = [];

    public array $machines = [];

    protected ProductionDashboardService $productionService;

    public function boot(ProductionDashboardService $service)
    {
        $this->productionService = $service;
    }

    public function mount()
    {
        $plantService = app(PlantContextService::class);
        $effectiveBranch = $plantService->getEffectiveBranch();
        if ($effectiveBranch) {
            $this->plant = strtolower($effectiveBranch->code) === 'krw' ? 'karawang' : 'kbn';
        }

        $this->year = now()->year;

        $this->populateFilterOptions();
    }

    private function populateFilterOptions(): void
    {
        $currentYear = now()->year;

        $this->years = [];
        for ($i = -4; $i <= 1; $i++) {
            $this->years[] = $currentYear + $i;
        }

        $this->allMachines = $this->productionService->getRegisteredMachines();
        $this->updateFilteredMachines();
    }

    private function updateFilteredMachines(): void
    {
        if ($this->plant === 'karawang') {
            $this->machines = array_values(array_filter($this->allMachines, fn ($m) => $m['plant'] === 'karawang'));
        } elseif ($this->plant === 'kbn') {
            $this->machines = array_values(array_filter($this->allMachines, fn ($m) => $m['plant'] === 'kbn'));
        } else {
            $this->machines = $this->allMachines;
        }

        if ($this->machineUserId) {
            $machineExists = collect($this->machines)->contains('id', (int) $this->machineUserId);
            if (! $machineExists) {
                $this->machineUserId = null;
            }
        }
    }

    public function updatedPlant(): void
    {
        $this->machineUserId = null;
        $this->updateFilteredMachines();
    }

    public function updatedYear(): void
    {
        // Livewire auto re-renders
    }

    public function updatedMachineUserId(): void
    {
        // Livewire auto re-renders
    }

    public function refreshData(): void
    {
        $this->productionService->clearDashboardCache((int) $this->year, $this->plant ?: null, $this->machineUserId);
        $this->productionService->getYearlyDashboardData(
            (int) $this->year,
            $this->plant ?: null,
            $this->machineUserId,
            true
        );
    }

    public function resetFilters(): void
    {
        $this->year = now()->year;
        $this->plant = '';
        $this->machineUserId = null;
        $this->updateFilteredMachines();
    }

    public function render()
    {
        $data = $this->productionService->getYearlyDashboardData(
            (int) $this->year,
            $this->plant ?: null,
            $this->machineUserId
        );

        return view('livewire.production-yearly-dashboard', [
            'summary' => $data['summary'],
            'monthlyMetrics' => $data['monthly_metrics'],
            'machineMetrics' => $data['machine_metrics'],
            'topMachines' => $data['top_machines'],
            'attentionMachines' => $data['attention_machines'],
            'topDefects' => $data['top_defects'],
        ]);
    }
}
