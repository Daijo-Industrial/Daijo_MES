<?php

namespace App\Livewire\Production;

use App\Livewire\Concerns\ChecksSidebarWrites;
use App\Models\AdjustMachineLog;
use App\Models\MouldChangeLog;
use App\Services\ProductionDashboardService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.dashboard')]
class SetupAnomalyManager extends Component
{
    use ChecksSidebarWrites;

    public string $typeFilter = 'all'; // 'all', 'adjust', 'mould_change'

    public string $statusFilter = 'all_anomalies'; // 'all_anomalies', 'over_threshold', 'hanging'

    public int $thresholdMinutes = 120;

    public string $plant = ''; // '', 'karawang', 'kbn'

    public string $startDate = '';

    public string $endDate = '';

    public string $search = '';

    // Edit Modal State
    public bool $showEditModal = false;

    public string $editingType = ''; // 'adjust' or 'mould_change'

    public ?int $editingId = null;

    public string $editingMachine = '';

    public string $editingPic = '';

    public string $editingItemCode = '';

    public string $editingStartWib = '';

    public string $editingEndWib = '';

    public string $editingRemark = '';

    public function mount(): void
    {
        $this->startDate = now('Asia/Jakarta')->subDays(60)->format('Y-m-d');
        $this->endDate = now('Asia/Jakarta')->format('Y-m-d');
    }

    public function resetFilters(): void
    {
        $this->typeFilter = 'all';
        $this->statusFilter = 'all_anomalies';
        $this->thresholdMinutes = 120;
        $this->plant = '';
        $this->startDate = now('Asia/Jakarta')->subDays(60)->format('Y-m-d');
        $this->endDate = now('Asia/Jakarta')->format('Y-m-d');
        $this->search = '';
    }

    public function openEditModal(string $type, int $id): void
    {
        $record = $type === 'mould_change'
            ? MouldChangeLog::with('user:id,name')->find($id)
            : AdjustMachineLog::with('user:id,name')->find($id);

        if (! $record) {
            session()->flash('error', 'Data log tidak ditemukan.');

            return;
        }

        $startWib = Carbon::parse($record->created_at, 'UTC')->setTimezone('Asia/Jakarta');
        $endWib = $record->end_time
            ? Carbon::parse($record->end_time, 'UTC')->setTimezone('Asia/Jakarta')
            : $startWib->copy()->addMinutes(30);

        $this->editingType = $type;
        $this->editingId = $record->id;
        $this->editingMachine = $record->user?->name ?? '-';
        $this->editingPic = $record->pic ?? '-';
        $this->editingItemCode = $record->item_code ?? '-';
        $this->editingStartWib = $startWib->format('Y-m-d\TH:i');
        $this->editingEndWib = $endWib->format('Y-m-d\TH:i');
        $this->editingRemark = (string) ($record->remark ?? '');
        $this->showEditModal = true;
    }

    public function applyPresetDuration(int $minutes): void
    {
        if (! $this->editingStartWib) {
            return;
        }

        $startWib = Carbon::createFromFormat('Y-m-d\TH:i', $this->editingStartWib, 'Asia/Jakarta');
        $this->editingEndWib = $startWib->copy()->addMinutes($minutes)->format('Y-m-d\TH:i');
    }

    public function saveEndTime(): void
    {
        $this->authorizeSidebarWrite('production.setup-anomalies');

        $this->validate([
            'editingEndWib' => 'required|date',
            'editingRemark' => 'nullable|string|max:500',
        ]);

        $record = $this->editingType === 'mould_change'
            ? MouldChangeLog::find($this->editingId)
            : AdjustMachineLog::find($this->editingId);

        if (! $record) {
            session()->flash('error', 'Data log tidak ditemukan.');
            $this->closeEditModal();

            return;
        }

        $startUtc = Carbon::parse($record->created_at, 'UTC');
        $newEndUtc = Carbon::parse($this->editingEndWib, 'Asia/Jakarta')->setTimezone('UTC');

        if ($newEndUtc->lt($startUtc)) {
            $this->addError('editingEndWib', 'Waktu selesai tidak boleh lebih awal dari waktu mulai.');

            return;
        }

        $adminNote = trim($this->editingRemark);
        $actor = Auth::user()?->name ?? 'Admin';
        if ($adminNote === '') {
            $adminNote = "[Koreksi jam selesai oleh {$actor}]";
        } elseif (! str_contains($adminNote, 'Koreksi jam selesai')) {
            $adminNote .= " [Koreksi jam selesai oleh {$actor}]";
        }

        $record->update([
            'end_time' => $newEndUtc->format('Y-m-d H:i:s'),
            'remark' => $adminNote,
        ]);

        app(ProductionDashboardService::class)->clearDashboardCache($startUtc->copy()->setTimezone('Asia/Jakarta')->year);

        $this->closeEditModal();
        session()->flash('success', "Waktu selesai {$this->editingMachine} ({$this->editingPic}) berhasil dikoreksi.");
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->editingType = '';
        $this->editingId = null;
        $this->resetValidation();
    }

    public function deleteLog(string $type, int $id): void
    {
        $this->authorizeSidebarWrite('production.setup-anomalies');

        $record = $type === 'mould_change'
            ? MouldChangeLog::find($id)
            : AdjustMachineLog::find($id);

        if (! $record) {
            session()->flash('error', 'Data log tidak ditemukan.');

            return;
        }

        $year = Carbon::parse($record->created_at, 'UTC')->setTimezone('Asia/Jakarta')->year;
        $record->delete();

        app(ProductionDashboardService::class)->clearDashboardCache($year);
        session()->flash('success', 'Log anomali berhasil dihapus.');
    }

    public function getAnomaliesProperty(): Collection
    {
        $threshold = max(1, (int) $this->thresholdMinutes);
        $nowUtc = Carbon::now('UTC');

        $windowStartUtc = $this->startDate
            ? Carbon::parse($this->startDate . ' 00:00:00', 'Asia/Jakarta')->setTimezone('UTC')->format('Y-m-d H:i:s')
            : null;
        $windowEndUtc = $this->endDate
            ? Carbon::parse($this->endDate . ' 23:59:59', 'Asia/Jakarta')->setTimezone('UTC')->format('Y-m-d H:i:s')
            : null;

        $rows = collect();

        if ($this->typeFilter === 'all' || $this->typeFilter === 'adjust') {
            $adjustQuery = AdjustMachineLog::with('user:id,name')
                ->when($windowStartUtc, fn ($q) => $q->where('created_at', '>=', $windowStartUtc))
                ->when($windowEndUtc, fn ($q) => $q->where('created_at', '<=', $windowEndUtc));

            foreach ($adjustQuery->get() as $log) {
                $rows->push($this->mapAnomalyRow($log, 'adjust', $threshold, $nowUtc));
            }
        }

        if ($this->typeFilter === 'all' || $this->typeFilter === 'mould_change') {
            $mouldQuery = MouldChangeLog::with('user:id,name')
                ->when($windowStartUtc, fn ($q) => $q->where('created_at', '>=', $windowStartUtc))
                ->when($windowEndUtc, fn ($q) => $q->where('created_at', '<=', $windowEndUtc));

            foreach ($mouldQuery->get() as $log) {
                $rows->push($this->mapAnomalyRow($log, 'mould_change', $threshold, $nowUtc));
            }
        }

        $searchTerm = strtolower(trim($this->search));

        return $rows
            ->filter(function (array $row) {
                if (! $row['is_anomaly']) {
                    return false;
                }
                if ($this->statusFilter === 'over_threshold' && $row['is_hanging']) {
                    return false;
                }
                if ($this->statusFilter === 'hanging' && ! $row['is_hanging']) {
                    return false;
                }
                if ($this->plant !== '' && $row['plant_key'] !== $this->plant) {
                    return false;
                }

                return true;
            })
            ->when($searchTerm !== '', function (Collection $col) use ($searchTerm) {
                return $col->filter(function (array $row) use ($searchTerm) {
                    return str_contains(strtolower($row['machine_name']), $searchTerm)
                        || str_contains(strtolower($row['pic']), $searchTerm)
                        || str_contains(strtolower($row['item_code']), $searchTerm);
                });
            })
            ->sortByDesc('duration_minutes')
            ->values();
    }

    private function mapAnomalyRow(object $log, string $type, int $threshold, Carbon $nowUtc): array
    {
        $startUtc = Carbon::parse($log->created_at, 'UTC');
        $endUtc = $log->end_time ? Carbon::parse($log->end_time, 'UTC') : null;
        $isHanging = $endUtc === null;

        $durationMinutes = $endUtc
            ? max(0.0, round($startUtc->diffInSeconds($endUtc, false) / 60, 1))
            : max(0.0, round($startUtc->diffInSeconds($nowUtc, false) / 60, 1));

        $isAnomaly = $durationMinutes >= $threshold;

        $machineName = $log->user?->name ?? 'Unknown';
        $isKarawang = str_starts_with(strtoupper($machineName), 'K');

        $startWib = $startUtc->copy()->setTimezone('Asia/Jakarta');
        $endWib = $endUtc?->copy()->setTimezone('Asia/Jakarta');

        return [
            'id' => $log->id,
            'type' => $type,
            'type_label' => $type === 'adjust' ? 'Adjust Machine' : 'Change Mould',
            'machine_name' => $machineName,
            'plant_key' => $isKarawang ? 'karawang' : 'kbn',
            'plant_label' => $isKarawang ? 'Karawang' : 'KBN',
            'item_code' => $log->item_code ?? '-',
            'pic' => trim((string) ($log->pic ?? '')) ?: '-',
            'start_wib' => $startWib->format('d/m/Y H:i'),
            'end_wib' => $endWib ? $endWib->format('d/m/Y H:i') : null,
            'duration_minutes' => $durationMinutes,
            'duration_human' => $this->formatDurationHuman($durationMinutes),
            'is_hanging' => $isHanging,
            'is_anomaly' => $isAnomaly,
            'remark' => (string) ($log->remark ?? ''),
        ];
    }

    private function formatDurationHuman(float $minutes): string
    {
        $totalMins = (int) round($minutes);
        if ($totalMins < 60) {
            return "{$totalMins} menit";
        }
        $hours = intdiv($totalMins, 60);
        $remMins = $totalMins % 60;
        if ($hours < 24) {
            return "{$hours} jam {$remMins} mnt";
        }
        $days = intdiv($hours, 24);
        $remHours = $hours % 24;

        return "{$days} hari {$remHours} jam";
    }

    public function render()
    {
        $anomalies = $this->anomalies;

        $adjustRows = $anomalies->where('type', 'adjust');
        $mouldRows = $anomalies->where('type', 'mould_change');

        $stats = [
            'total_count' => $anomalies->count(),
            'adjust_count' => $adjustRows->count(),
            'adjust_hours' => round($adjustRows->sum('duration_minutes') / 60, 1),
            'mould_count' => $mouldRows->count(),
            'mould_hours' => round($mouldRows->sum('duration_minutes') / 60, 1),
            'hanging_count' => $anomalies->where('is_hanging', true)->count(),
            'max_duration_human' => $anomalies->first()['duration_human'] ?? '-',
        ];

        return view('livewire.production.setup-anomaly-manager', [
            'anomalies' => $anomalies,
            'stats' => $stats,
        ]);
    }
}
