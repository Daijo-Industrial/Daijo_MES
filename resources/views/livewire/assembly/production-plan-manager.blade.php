<div class="max-w-7xl mx-auto px-4 py-6 sm:px-6 space-y-5">
    {{-- Header & Date Navigation --}}
    <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('assembly.reports.index', ['date' => $planDate]) }}"
                        class="text-xs font-semibold text-slate-600 hover:text-slate-900 underline">
                        Overview Laporan
                    </a>
                    <span class="text-slate-300">|</span>
                    <span class="rounded border px-2 py-0.5 text-xs font-semibold uppercase
                        {{ $plan->isReleased() ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-amber-300 bg-amber-50 text-amber-800' }}">
                        {{ $plan->status }}
                    </span>
                </div>
                <h1 class="mt-1 text-xl font-bold text-slate-900">Assembly Production Plan</h1>
                <p class="text-xs text-slate-600">Atur jadwal produksi harian per Floor &amp; Line agar operator langsung fokus ke parameter proses.</p>
            </div>

            <div class="relative flex flex-wrap items-center gap-2">
                <button type="button" wire:click="shiftDate(-1)"
                    class="rounded-md border border-slate-300 bg-white px-2.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                    title="Hari Sebelumnya">
                    &lt;
                </button>
                <button type="button" wire:click="toggleCalendar"
                    class="inline-flex items-center gap-2 rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50"
                    title="Pilih Tanggal dari Kalender">
                    <svg class="h-3.5 w-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>{{ \Carbon\Carbon::parse($planDate)->translatedFormat('d M Y') }}</span>
                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-700">
                        {{ $totalPlanJobs }} job
                    </span>
                </button>
                <button type="button" wire:click="shiftDate(1)"
                    class="rounded-md border border-slate-300 bg-white px-2.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                    title="Hari Berikutnya">
                    &gt;
                </button>

                @if ($showCalendar)
                    <div class="absolute right-0 top-full z-30 mt-2 w-80 rounded-lg border border-slate-300 bg-white p-3 shadow-lg">
                        <div class="flex items-center justify-between mb-2">
                            <button type="button" wire:click="prevCalendarMonth"
                                class="rounded border border-slate-200 px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">&lt;</button>
                            <span class="text-xs font-bold text-slate-900">{{ $calendarMonthLabel }}</span>
                            <button type="button" wire:click="nextCalendarMonth"
                                class="rounded border border-slate-200 px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">&gt;</button>
                        </div>
                        <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-semibold text-slate-500 mb-1">
                            <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                        </div>
                        <div class="grid grid-cols-7 gap-1">
                            @foreach ($calendarDays as $cell)
                                @if ($cell === null)
                                    <div class="h-11"></div>
                                @else
                                    @php $isSelected = $cell['date'] === $planDate; @endphp
                                    <button type="button" wire:click="selectCalendarDate('{{ $cell['date'] }}')"
                                        class="flex h-11 flex-col items-center justify-center rounded border text-xs transition
                                        {{ $isSelected
                                            ? 'border-slate-900 bg-slate-900 text-white font-bold'
                                            : 'border-slate-200 bg-white text-slate-800 hover:bg-slate-50' }}">
                                        <span>{{ $cell['day'] }}</span>
                                        @if ($cell['count'] > 0)
                                            <span class="mt-0.5 rounded px-1 text-[9px] font-bold leading-tight
                                                {{ $isSelected ? 'bg-emerald-500 text-white' : 'bg-emerald-100 text-emerald-800' }}">
                                                {{ $cell['count'] }}
                                            </span>
                                        @endif
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200">
            <div class="flex flex-wrap items-center gap-2">
                @if (! $plan->isReleased())
                    <button type="button" wire:click="clonePreviousDay"
                        class="rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Salin dari Hari Sebelumnya
                    </button>
                    <button type="button" wire:click="releaseToLines"
                        class="rounded-md bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                        Generate ke Line
                    </button>
                @else
                    <button type="button" wire:click="unlockPlan"
                        class="rounded-md border border-amber-400 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900 hover:bg-amber-100">
                        Buka Kunci
                    </button>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-3">
                @if ($statusMessage)
                    <span class="text-xs font-semibold text-emerald-700">{{ $statusMessage }}</span>
                @endif
                <div class="inline-flex rounded-md border border-slate-300 bg-white p-0.5">
                    <button type="button" wire:click="$set('viewMode', 'floor')"
                        class="rounded px-2.5 py-1 text-xs font-semibold transition
                        {{ $viewMode === 'floor' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                        Per Floor
                    </button>
                    <button type="button" wire:click="$set('viewMode', 'az')"
                        class="rounded px-2.5 py-1 text-xs font-semibold transition
                        {{ $viewMode === 'az' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                        Urut A-Z
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-md border border-rose-300 bg-rose-50 px-4 py-3 text-xs text-rose-800">
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($syncStats)
        <div class="rounded-md border border-emerald-300 bg-emerald-50 px-4 py-3 text-xs text-emerald-900">
            <span class="font-bold">Hasil Sync ke Line:</span>
            {{ $syncStats['created'] }} dibuat,
            {{ $syncStats['updated'] }} diperbarui,
            {{ $syncStats['deleted_unstarted'] }} dihapus (belum jalan),
            {{ $syncStats['skipped_started'] }} dilewati (sudah ada input proses),
            {{ $syncStats['skipped_locked'] }} dilewati (laporan terkunci).
        </div>
    @endif

    {{-- Focused Line Multi-Job Modal --}}
    @if ($selectedLine !== '' && ! $plan->isReleased())
        @php $modalLineItems = $itemsByLine->get($selectedLine, collect()); @endphp
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-slate-900/50 p-3 sm:p-4"
            x-data
            x-on:keydown.escape.window="$wire.closeLineModal()"
            x-on:focus-plan-part-search.window="$nextTick(() => $refs.partSearchInput?.focus())">
            <div class="w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-lg border border-slate-300 bg-white shadow-xl">
                <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3">
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">
                            Kelola Plan — {{ $lines[$selectedLine]['label'] ?? $selectedLine }}
                        </h2>
                        <p class="text-[11px] text-slate-600">
                            {{ \Carbon\Carbon::parse($planDate)->translatedFormat('d M Y') }} · {{ $modalLineItems->count() }} job terdaftar
                        </p>
                    </div>
                    <button type="button" wire:click="closeLineModal"
                        class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Selesai
                    </button>
                </div>

                <div class="p-4 space-y-4">
                    {{-- Existing Jobs on Selected Line --}}
                    @if ($modalLineItems->isNotEmpty())
                        <div class="divide-y divide-slate-200 rounded-md border border-slate-200 bg-slate-50/50">
                            @foreach ($modalLineItems as $item)
                                <div class="flex items-center justify-between gap-2 px-3 py-2 text-xs">
                                    <div class="min-w-0">
                                        <div class="font-semibold text-slate-900 truncate">
                                            S{{ $item->shift }} #{{ $item->seq_no }} · {{ $item->part_no }}
                                            @if ($item->part_name)
                                                <span class="font-normal text-slate-600">— {{ $item->part_name }}</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-600">
                                            Plan: <strong>{{ $item->plan_qty }}</strong>
                                            @if ($item->target_per_hour) · Target: {{ $item->target_per_hour }}/jam @endif
                                            @if ($item->mp_plan) · MP: {{ $item->mp_plan }} @endif
                                            @if ($item->picOperator) · PIC: {{ $item->picOperator->nickname }} @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <button type="button" wire:click="moveItem({{ $item->id }}, 'up')"
                                            class="rounded border border-slate-300 bg-white px-1.5 py-0.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-100"
                                            title="Naikkan urutan">
                                            &uarr;
                                        </button>
                                        <button type="button" wire:click="moveItem({{ $item->id }}, 'down')"
                                            class="rounded border border-slate-300 bg-white px-1.5 py-0.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-100"
                                            title="Turunkan urutan">
                                            &darr;
                                        </button>
                                        <button type="button" wire:click="removeItem({{ $item->id }})"
                                            class="ml-1 text-[11px] font-semibold text-rose-700 hover:underline">
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- Rapid Multi-Input Form (Shift, PIC, MP Plan stay sticky) --}}
                    <div class="rounded-md border border-slate-300 bg-slate-50 p-3 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800">Tambah Job (Shift, PIC &amp; MP tetap tersimpan)</span>
                        </div>

                        @if ($partSelected)
                            <div class="flex items-start justify-between gap-2 rounded-md border border-emerald-300 bg-white p-2.5">
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-slate-900">{{ $partNo }}</div>
                                    <div class="text-xs text-slate-600 truncate">{{ $partName ?: '-' }} {{ $customerName ? '· ' . $customerName : '' }}</div>
                                </div>
                                <button type="button" wire:click="clearPickedPart"
                                    class="shrink-0 rounded border border-slate-300 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                    Ganti Part
                                </button>
                            </div>
                        @elseif ($manualPartMode)
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <input type="text" wire:model="partNo" placeholder="Part No *" class="rounded-md border border-slate-300 bg-white px-2.5 py-2 text-xs" />
                                <input type="text" wire:model="partName" placeholder="Part Name" class="rounded-md border border-slate-300 bg-white px-2.5 py-2 text-xs" />
                                <div class="flex gap-2">
                                    <input type="text" wire:model="customerName" placeholder="Customer" class="flex-1 rounded-md border border-slate-300 bg-white px-2.5 py-2 text-xs" />
                                    <button type="button" wire:click="clearPickedPart" class="text-[11px] underline text-slate-600 shrink-0">Katalog</button>
                                </div>
                            </div>
                        @else
                            <div class="space-y-1.5">
                                <input type="text" x-ref="partSearchInput" wire:model.live.debounce.300ms="partSearch"
                                    placeholder="Cari Part No / Part Name dari MasterListItem..."
                                    class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs" />
                                @if (! empty($partResults))
                                    <div class="max-h-44 overflow-y-auto divide-y divide-slate-200 rounded-md border border-slate-200 bg-white">
                                        @foreach ($partResults as $res)
                                            <button type="button" wire:click="pickMasterItem(@js($res['item_code']))"
                                                class="w-full px-3 py-2 text-left hover:bg-slate-50">
                                                <div class="text-xs font-semibold text-slate-900">{{ $res['item_code'] }}</div>
                                                <div class="text-[11px] text-slate-600 truncate">{{ $res['item_name'] }}</div>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                                <button type="button" wire:click="enableManualPart" class="text-[11px] font-semibold text-slate-600 underline">
                                    Part belum terdaftar? Input manual
                                </button>
                            </div>
                        @endif

                        <div class="grid grid-cols-2 sm:grid-cols-6 gap-2">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Shift</label>
                                <select wire:model="selectedShift" class="w-full rounded-md border border-slate-300 bg-white px-2 py-2 text-xs">
                                    @foreach ($shifts as $sKey => $sVal)
                                        <option value="{{ $sKey }}">{{ $sVal['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">PIC (Editor)</label>
                                <select wire:model="picOperatorId" class="w-full rounded-md border border-slate-300 bg-white px-2 py-2 text-xs">
                                    <option value="">-- PIC --</option>
                                    @foreach ($operators as $op)
                                        <option value="{{ $op->id }}">{{ $op->nickname }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Plan Qty *</label>
                                <input type="number" inputmode="numeric" min="1" wire:model="planQty" placeholder="0"
                                    class="w-full rounded-md border border-slate-300 bg-white px-2 py-2 text-xs" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Target / Jam</label>
                                <input type="number" inputmode="numeric" min="1" wire:model="targetPerHour" placeholder="pcs/jam"
                                    class="w-full rounded-md border border-slate-300 bg-white px-2 py-2 text-xs" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">MP Plan</label>
                                <input type="number" inputmode="numeric" min="1" wire:model="mpPlan" placeholder="MP"
                                    class="w-full rounded-md border border-slate-300 bg-white px-2 py-2 text-xs" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">SPK No</label>
                                <input type="text" wire:model="spkNo" placeholder="Opsional"
                                    class="w-full rounded-md border border-slate-300 bg-white px-2 py-2 text-xs" />
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <button type="button" wire:click="addItem"
                                class="rounded-md bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                                Simpan &amp; Tambah Lagi
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Lines Grid: A-Z Default vs Floor Grouped --}}
    @if ($viewMode === 'az')
        <section class="space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach ($sortedLines as $code => $lineCfg)
                    @php $lineItems = $itemsByLine->get($code, collect()); @endphp
                    <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="text-sm font-bold text-slate-900">
                                {{ $lineCfg['label'] }}
                                <span class="ml-1 text-xs font-normal text-slate-500">({{ $lineItems->count() }} job)</span>
                            </div>
                            @if (! $plan->isReleased())
                                <button type="button" wire:click="openLineAdd('{{ $code }}')"
                                    class="rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    Tambah Job
                                </button>
                            @endif
                        </div>

                        @if ($lineItems->isNotEmpty())
                            <div class="divide-y divide-slate-200 rounded border border-slate-200">
                                @foreach ($lineItems as $item)
                                    <div class="flex items-center justify-between gap-2 px-2.5 py-2 text-xs">
                                        <div class="min-w-0">
                                            <div class="font-semibold text-slate-900 truncate">
                                                S{{ $item->shift }} #{{ $item->seq_no }} · {{ $item->part_no }}
                                            </div>
                                            <div class="text-[11px] text-slate-600 truncate">
                                                Plan: <strong>{{ $item->plan_qty }}</strong>
                                                @if ($item->target_per_hour) · Target: {{ $item->target_per_hour }}/jam @endif
                                                @if ($item->mp_plan) · MP: {{ $item->mp_plan }} @endif
                                                @if ($item->picOperator) · PIC: {{ $item->picOperator->nickname }} @endif
                                            </div>
                                        </div>
                                        @if (! $plan->isReleased())
                                            <button type="button" wire:click="removeItem({{ $item->id }})"
                                                class="shrink-0 text-[11px] font-semibold text-rose-700 hover:underline">
                                                Hapus
                                            </button>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="rounded border border-dashed border-slate-200 px-3 py-3 text-center text-xs text-slate-400">
                                Belum ada plan untuk {{ $lineCfg['label'] }}.
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @else
        @foreach ([1 => $floor1Lines, 2 => $floor2Lines] as $floorNum => $floorLines)
            <section class="space-y-3">
                <h2 class="text-sm font-bold uppercase tracking-wide text-slate-700">Floor {{ $floorNum }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach ($floorLines as $code => $lineCfg)
                        @php $lineItems = $itemsByLine->get($code, collect()); @endphp
                        <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="text-sm font-bold text-slate-900">
                                    {{ $lineCfg['label'] }}
                                    <span class="ml-1 text-xs font-normal text-slate-500">({{ $lineItems->count() }} job)</span>
                                </div>
                                @if (! $plan->isReleased())
                                    <button type="button" wire:click="openLineAdd('{{ $code }}')"
                                        class="rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        Tambah Job
                                    </button>
                                @endif
                            </div>

                            @if ($lineItems->isNotEmpty())
                                <div class="divide-y divide-slate-200 rounded border border-slate-200">
                                    @foreach ($lineItems as $item)
                                        <div class="flex items-center justify-between gap-2 px-2.5 py-2 text-xs">
                                            <div class="min-w-0">
                                                <div class="font-semibold text-slate-900 truncate">
                                                    S{{ $item->shift }} #{{ $item->seq_no }} · {{ $item->part_no }}
                                                </div>
                                                <div class="text-[11px] text-slate-600 truncate">
                                                    Plan: <strong>{{ $item->plan_qty }}</strong>
                                                    @if ($item->target_per_hour) · Target: {{ $item->target_per_hour }}/jam @endif
                                                    @if ($item->mp_plan) · MP: {{ $item->mp_plan }} @endif
                                                    @if ($item->picOperator) · PIC: {{ $item->picOperator->nickname }} @endif
                                                </div>
                                            </div>
                                            @if (! $plan->isReleased())
                                                <button type="button" wire:click="removeItem({{ $item->id }})"
                                                    class="shrink-0 text-[11px] font-semibold text-rose-700 hover:underline">
                                                    Hapus
                                                </button>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="rounded border border-dashed border-slate-200 px-3 py-3 text-center text-xs text-slate-400">
                                    Belum ada plan untuk {{ $lineCfg['label'] }}.
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif
</div>
