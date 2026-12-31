<?php

namespace App\Livewire\Assembly;

use App\Livewire\Concerns\ChecksSidebarWrites;
use App\Models\AssemblyLineOperator;
use App\Models\AssemblyProductionPlan;
use App\Models\AssemblyProductionPlanItem;
use App\Models\MasterListItem;
use App\Services\AssemblyProductionPlanService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ProductionPlanManager extends Component
{
    use ChecksSidebarWrites;

    public string $planDate = '';

    public string $viewMode = 'floor'; // floor, az

    public bool $showCalendar = false;

    public int $calendarYear;

    public int $calendarMonth;

    public AssemblyProductionPlan $plan;

    // Add item form
    public string $selectedLine = '';

    public int $selectedShift = 1;

    public ?int $picOperatorId = null;

    public string $partSearch = '';

    public array $partResults = [];

    public bool $partSelected = false;

    public bool $manualPartMode = false;

    public string $partNo = '';

    public string $partName = '';

    public string $customerName = '';

    public string $spkNo = '';

    public ?int $planQty = null;

    public ?int $targetPerHour = null;

    public ?int $mpPlan = null;

    public string $notes = '';

    /** @var array<string, int>|null */
    public ?array $syncStats = null;

    public string $statusMessage = '';

    public function mount(): void
    {
        $this->planDate = request()->query('date', now()->toDateString());
        $this->loadPlanForDate($this->planDate);
    }

    public function updatedPlanDate(string $value): void
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $value);
            if ($parsed && $parsed->format('Y-m-d') === $value) {
                $this->loadPlanForDate($value);
            }
        } catch (\Throwable) {
            // Ignore incomplete intermediate date input
        }
    }

    public function loadPlanForDate(?string $date = null): void
    {
        $target = $date ?: $this->planDate;
        $parsed = Carbon::parse($target);
        $this->planDate = $parsed->toDateString();
        $this->calendarYear = (int) $parsed->year;
        $this->calendarMonth = (int) $parsed->month;
        $this->plan = $this->canWriteSidebarFeature('assembly.plans.index')
            ? app(AssemblyProductionPlanService::class)->getOrCreatePlanForDate($this->planDate, auth()->id())
            : (AssemblyProductionPlan::whereDate('plan_date', $this->planDate)->first()
                ?? new AssemblyProductionPlan(['plan_date' => $this->planDate, 'status' => AssemblyProductionPlan::STATUS_DRAFT]));
        $this->plan->load('items.picOperator');
        $this->syncStats = null;
        $this->statusMessage = '';
    }

    public function toggleCalendar(): void
    {
        $this->showCalendar = ! $this->showCalendar;
        if ($this->showCalendar) {
            $parsed = Carbon::parse($this->planDate);
            $this->calendarYear = (int) $parsed->year;
            $this->calendarMonth = (int) $parsed->month;
        }
    }

    public function prevCalendarMonth(): void
    {
        $dt = Carbon::create($this->calendarYear, $this->calendarMonth, 1)->subMonth();
        $this->calendarYear = (int) $dt->year;
        $this->calendarMonth = (int) $dt->month;
    }

    public function nextCalendarMonth(): void
    {
        $dt = Carbon::create($this->calendarYear, $this->calendarMonth, 1)->addMonth();
        $this->calendarYear = (int) $dt->year;
        $this->calendarMonth = (int) $dt->month;
    }

    public function selectCalendarDate(string $date): void
    {
        $this->showCalendar = false;
        $this->loadPlanForDate($date);
    }

    public function shiftDate(int $days): void
    {
        $newDate = Carbon::parse($this->planDate)->addDays($days)->toDateString();
        $this->loadPlanForDate($newDate);
    }

    public function openLineAdd(string $lineCode): void
    {
        $this->resetItemForm();
        $this->selectedLine = $lineCode;
        $this->selectedShift = 1;

        // Pre-fill sticky PIC and MP Plan from existing items on this line if any
        $lastItem = $this->plan->items
            ->where('line_code', $lineCode)
            ->last();

        if ($lastItem) {
            $this->selectedShift = (int) $lastItem->shift;
            $this->picOperatorId = $lastItem->pic_operator_id;
            $this->mpPlan = $lastItem->mp_plan;
        }

        $this->dispatch('focus-plan-part-search');
    }

    public function closeLineModal(): void
    {
        $this->resetItemForm();
    }

    public function updatedPartSearch(): void
    {
        $q = trim($this->partSearch);
        if (mb_strlen($q) < 2) {
            $this->partResults = [];

            return;
        }

        $this->partResults = MasterListItem::query()
            ->where(function ($query) use ($q) {
                $query->where('item_code', 'like', "%{$q}%")
                    ->orWhere('item_name', 'like', "%{$q}%");
            })
            ->orderBy('item_code')
            ->limit(12)
            ->get(['item_code', 'item_name', 'customer_code'])
            ->toArray();
    }

    public function pickMasterItem(string $itemCode): void
    {
        $item = MasterListItem::where('item_code', $itemCode)->first();
        if (! $item) {
            return;
        }

        $this->partNo = $item->item_code;
        $this->partName = (string) ($item->item_name ?? '');
        $this->customerName = (string) ($item->customer_code ?? '');
        $this->partSelected = true;
        $this->manualPartMode = false;
        $this->partResults = [];
        $this->partSearch = '';
    }

    public function clearPickedPart(): void
    {
        $this->partSelected = false;
        $this->manualPartMode = false;
        $this->partNo = '';
        $this->partName = '';
        $this->customerName = '';
    }

    public function enableManualPart(): void
    {
        $this->manualPartMode = true;
        $this->partSelected = false;
        $this->partResults = [];
    }

    public function addItem(): void
    {
        $this->authorizeSidebarWrite('assembly.plans.index');

        if ($this->plan->isReleased()) {
            $this->addError('plan', 'Plan sudah dirilis. Klik Buka Kunci untuk mengubah.');

            return;
        }

        $lines = array_keys(config('assembly.lines', []));
        $shifts = array_keys(config('assembly.shifts', []));

        $validated = $this->validate([
            'selectedLine' => ['required', 'in:' . implode(',', $lines)],
            'selectedShift' => ['required', 'in:' . implode(',', $shifts)],
            'picOperatorId' => ['nullable', 'exists:assembly_line_operators,id'],
            'partNo' => ['required', 'string', 'max:80'],
            'partName' => ['nullable', 'string', 'max:255'],
            'customerName' => ['nullable', 'string', 'max:120'],
            'spkNo' => ['nullable', 'string', 'max:60'],
            'planQty' => ['required', 'integer', 'min:1'],
            'targetPerHour' => ['nullable', 'integer', 'min:1'],
            'mpPlan' => ['nullable', 'integer', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'partNo.required' => 'Part No wajib dipilih atau diisi.',
            'planQty.required' => 'Plan Qty wajib diisi.',
        ]);

        $nextSeq = (int) ($this->plan->items()
            ->where('line_code', $validated['selectedLine'])
            ->where('shift', $validated['selectedShift'])
            ->max('seq_no') ?? 0) + 1;

        AssemblyProductionPlanItem::create([
            'plan_id' => $this->plan->id,
            'line_code' => $validated['selectedLine'],
            'shift' => (int) $validated['selectedShift'],
            'seq_no' => $nextSeq,
            'pic_operator_id' => $validated['picOperatorId'],
            'part_no' => strtoupper(trim($validated['partNo'])),
            'part_name' => trim($validated['partName'] ?? '') ?: null,
            'customer_name' => trim($validated['customerName'] ?? '') ?: null,
            'spk_no' => trim($validated['spkNo'] ?? '') ?: null,
            'plan_qty' => (int) $validated['planQty'],
            'target_per_hour' => $validated['targetPerHour'],
            'mp_plan' => $validated['mpPlan'],
            'notes' => trim($validated['notes'] ?? '') ?: null,
        ]);

        // Keep modal open and Shift / PIC / MP Plan sticky for rapid multi-job entry
        $this->resetPartAndQtyFields();
        $this->refreshPlan();
        $this->statusMessage = 'Item plan ditambahkan. Siap input part berikutnya.';
        $this->dispatch('focus-plan-part-search');
    }

    public function moveItem(int $itemId, string $direction): void
    {
        $this->authorizeSidebarWrite('assembly.plans.index');

        if ($this->plan->isReleased()) {
            return;
        }

        $item = AssemblyProductionPlanItem::where('plan_id', $this->plan->id)->find($itemId);
        if (! $item) {
            return;
        }

        $siblings = AssemblyProductionPlanItem::where('plan_id', $this->plan->id)
            ->where('line_code', $item->line_code)
            ->where('shift', $item->shift)
            ->orderBy('seq_no')
            ->orderBy('id')
            ->get()
            ->values();

        $index = $siblings->search(fn ($row) => $row->id === $item->id);
        if ($index === false) {
            return;
        }

        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if (! isset($siblings[$swapIndex])) {
            return;
        }

        $target = $siblings[$swapIndex];
        $oldSeq = $item->seq_no;
        $item->update(['seq_no' => $target->seq_no]);
        $target->update(['seq_no' => $oldSeq]);

        $this->refreshPlan();
    }

    public function removeItem(int $itemId): void
    {
        $this->authorizeSidebarWrite('assembly.plans.index');

        if ($this->plan->isReleased()) {
            return;
        }

        AssemblyProductionPlanItem::where('plan_id', $this->plan->id)->where('id', $itemId)->delete();
        $this->refreshPlan();
    }

    public function clonePreviousDay(): void
    {
        $this->authorizeSidebarWrite('assembly.plans.index');

        if ($this->plan->isReleased()) {
            return;
        }

        $yesterday = Carbon::parse($this->planDate)->subDay()->toDateString();
        $copied = app(AssemblyProductionPlanService::class)->cloneFromDate($yesterday, $this->plan);

        if ($copied === 0) {
            $this->addError('clone', "Tidak ada item plan pada tanggal {$yesterday}.");

            return;
        }

        $this->refreshPlan();
        $this->statusMessage = "{$copied} item disalin dari tanggal {$yesterday}.";
    }

    public function releaseToLines(): void
    {
        $this->authorizeSidebarWrite('assembly.plans.index');

        $this->plan->load('items');
        if ($this->plan->items->isEmpty()) {
            $this->addError('plan', 'Tambahkan minimal 1 item sebelum Generate ke Line.');

            return;
        }

        $this->syncStats = app(AssemblyProductionPlanService::class)
            ->releaseAndSyncToReports($this->plan, auth()->id());

        $this->refreshPlan();
        $this->statusMessage = 'Assembly Production Plan berhasil di-generate ke line.';
    }

    public function unlockPlan(): void
    {
        $this->authorizeSidebarWrite('assembly.plans.index');

        $this->plan->update(['status' => AssemblyProductionPlan::STATUS_DRAFT]);
        $this->refreshPlan();
        $this->statusMessage = 'Kunci plan dibuka (DRAFT).';
    }

    protected function resetPartAndQtyFields(): void
    {
        $this->reset([
            'partSearch',
            'partResults',
            'partSelected',
            'manualPartMode',
            'partNo',
            'partName',
            'customerName',
            'spkNo',
            'planQty',
            'targetPerHour',
            'notes',
        ]);
    }

    protected function resetItemForm(): void
    {
        $this->reset([
            'selectedLine',
            'picOperatorId',
            'mpPlan',
        ]);
        $this->resetPartAndQtyFields();
        $this->selectedShift = 1;
    }

    protected function refreshPlan(): void
    {
        $this->plan = AssemblyProductionPlan::with('items.picOperator')->findOrFail($this->plan->id);
    }

    public function render()
    {
        $lines = config('assembly.lines', []);
        $sortedLines = $lines;
        uasort($sortedLines, fn ($a, $b) => strcmp($a['label'], $b['label']));

        $floor1 = array_filter($lines, fn ($l) => ($l['floor'] ?? 1) === 1);
        $floor2 = array_filter($lines, fn ($l) => ($l['floor'] ?? 2) === 2);

        $monthStart = Carbon::create($this->calendarYear, $this->calendarMonth, 1)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $monthJobCounts = AssemblyProductionPlan::withCount('items')
            ->whereBetween('plan_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get()
            ->mapWithKeys(fn ($p) => [$p->plan_date->toDateString() => (int) $p->items_count])
            ->toArray();

        $calendarDays = [];
        for ($pad = 0; $pad < $monthStart->dayOfWeek; $pad++) {
            $calendarDays[] = null;
        }
        for ($day = 1; $day <= $monthEnd->day; $day++) {
            $dateStr = $monthStart->copy()->day($day)->toDateString();
            $calendarDays[] = [
                'day' => $day,
                'date' => $dateStr,
                'count' => $monthJobCounts[$dateStr] ?? 0,
            ];
        }

        return view('livewire.assembly.production-plan-manager', [
            'sortedLines' => $sortedLines,
            'floor1Lines' => $floor1,
            'floor2Lines' => $floor2,
            'lines' => $lines,
            'shifts' => config('assembly.shifts', []),
            'operators' => AssemblyLineOperator::active()->orderBy('nickname')->get(),
            'itemsByLine' => $this->plan->items->groupBy('line_code'),
            'calendarMonthLabel' => $monthStart->translatedFormat('F Y'),
            'calendarDays' => $calendarDays,
            'totalPlanJobs' => $this->plan->items->count(),
        ]);
    }
}
