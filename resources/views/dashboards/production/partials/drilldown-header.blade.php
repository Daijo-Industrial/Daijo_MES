@php
    $todayDate = now()->toDateString();
    $yesterdayDate = now()->subDay()->toDateString();
    $machineList = $machines->values()->all();
    $prevDate = \Carbon\Carbon::parse($selectedDate)->subDay()->toDateString();
    $nextDate = \Carbon\Carbon::parse($selectedDate)->addDay()->toDateString();

    $achPct = $ins['achievement_pct'] ?? 0;
    $effPct = $data['machine_efficiency'] ?? 0;
@endphp

<!-- Unified Machine Report Header -->
<section class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-visible">
    <div class="px-5 py-4 sm:px-6 sm:py-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <!-- Left: Eyebrow, Machine Identity & Supervisor Summary -->
        <div class="space-y-1.5 min-w-0">
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                <span>Daily Machine Report</span>
                @if($zoneName)
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-700">ZONA {{ $zoneName }}</span>
                @endif
                @if(($ins['ongoing_repair_count'] ?? 0) > 0)
                    <span class="ml-1 px-2 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 normal-case tracking-normal font-semibold">
                        Ongoing Repair ({{ $ins['ongoing_repair_count'] }})
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Machine: {{ $machineName }}
                </h1>

                <!-- Date Stepper -->
                <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 overflow-hidden text-xs">
                    <a href="{{ route('djoni.dashboard', ['machine_name' => $machineName, 'date' => $prevDate]) }}"
                       data-loading-link
                       title="Previous day ({{ $prevDate }})"
                       class="px-2.5 py-1.5 text-slate-600 hover:bg-white hover:text-slate-900 border-r border-slate-200 font-semibold transition">
                        &lsaquo;
                    </a>
                    <span class="px-3 py-1.5 font-semibold text-slate-800 bg-white">{{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}</span>
                    <a href="{{ route('djoni.dashboard', ['machine_name' => $machineName, 'date' => $nextDate]) }}"
                       data-loading-link
                       title="Next day ({{ $nextDate }})"
                       class="px-2.5 py-1.5 text-slate-600 hover:bg-white hover:text-slate-900 border-l border-slate-200 font-semibold transition">
                        &rsaquo;
                    </a>
                </div>
            </div>
        </div>

        <!-- Right: Prev/Next Machine, Filter & Item Search Triggers, Checklist -->
        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white overflow-hidden">
                @if($prevMachine)
                    <a href="{{ route('djoni.dashboard', ['machine_name' => $prevMachine, 'date' => $selectedDate]) }}"
                       data-loading-link
                       class="px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 border-r border-slate-200 transition"
                       title="Previous machine: {{ $prevMachine }}">
                        &lsaquo; {{ $prevMachine }}
                    </a>
                @else
                    <span class="px-2.5 py-1.5 text-xs font-medium text-slate-300 border-r border-slate-200 cursor-not-allowed">&lsaquo; Prev</span>
                @endif

                @if($nextMachine)
                    <a href="{{ route('djoni.dashboard', ['machine_name' => $nextMachine, 'date' => $selectedDate]) }}"
                       data-loading-link
                       class="px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                       title="Next machine: {{ $nextMachine }}">
                        {{ $nextMachine }} &rsaquo;
                    </a>
                @else
                    <span class="px-2.5 py-1.5 text-xs font-medium text-slate-300 cursor-not-allowed">Next &rsaquo;</span>
                @endif
            </div>

            <button type="button"
                    @click="filterExpanded = !filterExpanded; if (filterExpanded) showItemLookup = false"
                    :class="filterExpanded ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                    class="px-3 py-1.5 text-xs font-semibold border rounded-lg transition">
                <span x-text="filterExpanded ? 'Close Filter' : 'Change Filter'">Change Filter</span>
            </button>

            <button type="button"
                    @click="showItemLookup = !showItemLookup; if (showItemLookup) filterExpanded = false"
                    :class="showItemLookup ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                    class="px-3 py-1.5 text-xs font-semibold border rounded-lg transition">
                <span x-text="showItemLookup ? 'Close Item Search' : 'Find Item Code'">Find Item Code</span>
            </button>

            <a href="{{ route('djoni.dashboard', ['date' => $selectedDate]) }}"
               data-loading-link
               class="px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200/80 rounded-lg transition">
                Change Machine
            </a>

            @if($machineUserId)
                <button type="button"
                        onclick="openMasterMaintChecklistModal({{ $machineUserId }}, '{{ $machineName }}', '{{ $selectedDate }}')"
                        class="px-3.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                    Cek Maintenance Checklist
                </button>
            @endif
        </div>
    </div>

    <!-- Expandable Quick Filter Drawer -->
    <form method="GET" action="{{ route('djoni.dashboard') }}"
          x-show="filterExpanded" x-cloak
          onsubmit="window.showDashboardLoading()"
          class="border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-6">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-5 relative"
                 x-data="machineCombobox(@js($machineList), @js($machineName))"
                 @click.outside="open = false">
                <label for="machine_search" class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                    Machine
                </label>
                <input type="hidden" name="machine_name" :value="selected">
                <div class="relative">
                    <input
                        id="machine_search"
                        type="text"
                        x-model="search"
                        @focus="open = true; highlightedIndex = 0"
                        @input="onInput()"
                        @keydown.arrow-down.prevent="moveDown()"
                        @keydown.arrow-up.prevent="moveUp()"
                        @keydown.enter.prevent="if (open && filtered.length > 0) { selectAndSubmit(filtered[highlightedIndex] ?? filtered[0], $el.closest('form')); } else { window.showDashboardLoading(); $el.closest('form').submit(); }"
                        @keydown.escape="open = false"
                        placeholder="Type machine name..."
                        autocomplete="off"
                        class="w-full pl-3 pr-14 py-1.5 text-sm bg-white border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-slate-500"
                    >
                    <button type="button" x-show="search !== ''" @click="clear()"
                            class="absolute inset-y-0 right-7 flex items-center px-1.5 text-slate-400 hover:text-slate-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                    <button type="button" @click="open = !open"
                            class="absolute inset-y-0 right-0 flex items-center px-2 text-slate-400 hover:text-slate-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                    </button>
                </div>
                <div x-show="open" x-cloak class="absolute z-30 mt-1 w-full max-h-56 overflow-y-auto bg-white border border-slate-300 rounded-md shadow-lg py-1">
                    <template x-if="filtered.length === 0">
                        <div class="px-3 py-2 text-xs text-slate-500">No matching machine found.</div>
                    </template>
                    <template x-for="(machine, idx) in filtered" :key="machine">
                        <button type="button"
                                @click="selectAndSubmit(machine, $el.closest('form'))"
                                @mouseenter="highlightedIndex = idx"
                                :class="idx === highlightedIndex ? 'bg-slate-800 text-white' : 'text-slate-700 hover:bg-slate-100'"
                                class="w-full text-left px-3 py-1.5 text-sm flex items-center justify-between">
                            <span x-text="machine"></span>
                            <span x-show="selected === machine" class="text-[11px] opacity-75">Selected</span>
                        </button>
                    </template>
                </div>
            </div>

            <div class="md:col-span-4"
                 x-data="dateFilterControl(@js($selectedDate), @js($todayDate), @js($yesterdayDate))">
                <div class="flex items-center justify-between mb-1">
                    <label for="date" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Date</label>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="setDate(today); $nextTick(() => { window.showDashboardLoading(); $el.closest('form').submit(); })"
                                :class="dateValue === today ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-300'"
                                class="px-2 py-0.5 text-[11px] font-semibold border rounded">Today</button>
                        <button type="button" @click="setDate(yesterday); $nextTick(() => { window.showDashboardLoading(); $el.closest('form').submit(); })"
                                :class="dateValue === yesterday ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-300'"
                                class="px-2 py-0.5 text-[11px] font-semibold border rounded">Yesterday</button>
                    </div>
                </div>
                <input type="date" id="date" name="date" value="{{ $selectedDate }}" x-model="dateValue"
                       @change="window.showDashboardLoading(); $el.closest('form').submit()"
                       class="w-full px-3 py-1.5 text-sm bg-white border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-slate-500">
            </div>

            <div class="md:col-span-3 flex items-center gap-2">
                <button type="submit"
                        class="flex-1 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold px-4 py-1.5 rounded-md transition">
                    Load Data
                </button>
                <a href="{{ route('djoni.dashboard') }}" data-loading-link
                   class="px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 bg-white border border-slate-300 rounded-md transition">
                    Reset
                </a>
            </div>
        </div>
    </form>

    <!-- Expandable Item Code Lookup Drawer -->
    <div x-show="showItemLookup" x-cloak
         class="border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-6"
         x-data="itemCodeLookup('{{ route('production-dashboard.search-item-codes') }}', '/get-machines-by-item', '{{ route('djoni.dashboard') }}')"
         @click.outside="dropdownOpen = false">
        @include('dashboards.production.partials.item-code-lookup-body')
    </div>
</section>

<!-- 4-Metric Editorial Summary Strip -->
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-px bg-slate-200 border border-slate-200 rounded-xl overflow-hidden shadow-sm">
    <div class="bg-white px-5 py-4">
        <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Output vs Target</span>
            <span class="text-xs font-semibold {{ $achPct >= 100 ? 'text-emerald-700' : ($achPct >= 80 ? 'text-amber-700' : 'text-rose-700') }}">
                {{ $achPct }}%
            </span>
        </div>
        <div class="mt-2 flex items-baseline gap-1.5">
            <span class="text-2xl font-bold tracking-tight text-slate-900 font-mono">{{ number_format($ins['total_actual_prod'] ?? 0) }}</span>
            <span class="text-xs font-medium text-slate-500">/ {{ number_format($ins['total_target'] ?? 0) }} pcs</span>
        </div>
        <p class="mt-1.5 text-xs text-slate-500">
            Actual Scan: <span class="font-semibold text-slate-700">{{ number_format($ins['total_actual_scan'] ?? 0) }}</span> pcs
        </p>
    </div>

    <div class="bg-white px-5 py-4">
        <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Machine Efficiency</span>
            <span class="text-xs font-medium text-slate-500">{{ $data['total_prod_menit'] ?? 0 }} min</span>
        </div>
        <div class="mt-2 flex items-baseline gap-1.5">
            <span class="text-2xl font-bold tracking-tight font-mono {{ $effPct >= 80 ? 'text-emerald-700' : ($effPct >= 50 ? 'text-amber-700' : 'text-rose-700') }}">
                {{ $effPct }}%
            </span>
        </div>
        <p class="mt-1.5 text-xs text-slate-500">
            Jam Aktif: <span class="font-semibold text-slate-700">{{ $data['total_jam_aktif'] ?? 0 }}</span> jam &middot; Std {{ $data['patokan_jam'] ?? 0 }} jam
        </p>
    </div>

    @php $ngRate = $ins['ng_rate_pct'] ?? 0; @endphp
    <div class="bg-white px-5 py-4">
        <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Scrap / NG Rate</span>
            <span class="text-xs font-semibold {{ $ngRate > 2 ? 'text-rose-700' : 'text-slate-600' }}">{{ $ngRate }}%</span>
        </div>
        <div class="mt-2 flex items-baseline gap-1.5">
            <span class="text-2xl font-bold tracking-tight font-mono {{ ($ins['total_ng'] ?? 0) > 0 ? 'text-rose-700' : 'text-slate-900' }}">
                {{ number_format($ins['total_ng'] ?? 0) }}
            </span>
            <span class="text-xs font-medium text-slate-500">pcs</span>
        </div>
        <p class="mt-1.5 text-xs text-slate-500 truncate">
            @if(!empty($topDefects))
                Top: <span class="font-semibold text-slate-700">{{ $topDefects[0]['type'] }} ({{ number_format($topDefects[0]['qty']) }})</span>
            @else
                No defects logged
            @endif
        </p>
    </div>

    <div class="bg-white px-5 py-4">
        <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Setup &amp; Repair</span>
            <span class="text-xs font-medium text-slate-500">{{ $ins['mould_change_count'] ?? 0 }} Mould</span>
        </div>
        <div class="mt-2 flex items-baseline gap-1.5">
            <span class="text-2xl font-bold tracking-tight font-mono text-slate-900">{{ $mouldMin + $adjustMin + $repairMin }}</span>
            <span class="text-xs font-medium text-slate-500">min</span>
        </div>
        <p class="mt-1.5 text-xs text-slate-500">
            Mould {{ $mouldMin }}m &middot; Adjust {{ $adjustMin }}m &middot; Repair {{ $repairMin }}m
        </p>
    </div>
</section>

<!-- Inline Shift Filter Bar + Collapsible Charts Trigger -->
<div class="flex flex-wrap items-center justify-between gap-3">
    <div class="inline-flex flex-wrap items-center gap-1.5 bg-white border border-slate-200 rounded-xl p-1 shadow-sm">
        <button type="button" @click="shiftFilter = 'all'"
                :class="shiftFilter === 'all' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition flex items-center gap-2">
            <span>All Shifts</span>
            <span class="font-mono text-[11px] opacity-80">{{ $achPct }}%</span>
        </button>

        @foreach([1, 2, 3] as $sNum)
            @php
                $sData = $shiftsMap[$sNum] ?? ['has_data' => false, 'target' => 0, 'actual_prod' => 0, 'ng' => 0, 'achievement_pct' => 0, 'hours_logged' => 0, 'pengawas_name' => null];
                $sPengawas = !empty($sData['pengawas_name']) && $sData['pengawas_name'] !== 'Unknown' ? $sData['pengawas_name'] : null;
            @endphp
            <button type="button" @click="shiftFilter = '{{ $sNum }}'"
                    :class="shiftFilter === '{{ $sNum }}' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition flex items-center gap-2 {{ !$sData['has_data'] ? 'opacity-55' : '' }}">
                <span>Shift {{ $sNum }}</span>
                <span class="font-mono text-[11px] opacity-80">{{ number_format($sData['actual_prod']) }}/{{ number_format($sData['target']) }} ({{ $sData['achievement_pct'] }}%)</span>
                @if($sPengawas)
                    <span class="hidden md:inline text-[11px] font-normal opacity-75 border-l pl-2" :class="shiftFilter === '{{ $sNum }}' ? 'border-slate-700' : 'border-slate-200'">{{ $sPengawas }}</span>
                @endif
            </button>
        @endforeach
    </div>

    <button type="button"
            @click="showCharts = !showCharts; if (showCharts) { $nextTick(() => { if (window.initOrResizeHourlyCharts) window.initOrResizeHourlyCharts(); }); }"
            :class="showCharts ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
            class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-semibold border rounded-xl shadow-sm transition">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
        </svg>
        <span x-text="showCharts ? 'Hide Charts & Breakdown' : 'Charts & Visual Breakdown'">Charts &amp; Visual Breakdown</span>
        <svg :class="showCharts ? 'rotate-180' : ''" class="w-3.5 h-3.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
    </button>
</div>

<!-- Collapsible Visual Breakdown (Collapsed by Default) -->
<section x-show="showCharts" x-cloak class="space-y-4">
    @if(!empty($hourlyChart))
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
            <div class="xl:col-span-9 border border-slate-200 rounded-xl p-5 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <h4 class="text-sm font-bold text-slate-900">Hourly Output vs Target &amp; NG</h4>
                    <span class="text-xs text-slate-500">Bars: Actual Production &amp; NG &middot; Line: Hourly Target</span>
                </div>
                <div class="h-64">
                    <canvas id="{{ $chartId }}" class="js-hourly-chart" data-chart='@json($hourlyChart)'></canvas>
                </div>
            </div>

            <div class="xl:col-span-3 border border-slate-200 rounded-xl p-5 bg-white shadow-sm flex flex-col justify-between">
                <div>
                    <h4 class="text-sm font-bold text-slate-900 mb-3">Top NG Defects</h4>
                    @if(!empty($topDefects))
                        <div class="space-y-3">
                            @php $maxDefectQty = max(array_column($topDefects, 'qty')); @endphp
                            @foreach($topDefects as $def)
                                <div>
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <span class="font-medium text-slate-700 truncate pr-2">{{ $def['type'] }}</span>
                                        <span class="font-mono font-semibold text-rose-700">{{ number_format($def['qty']) }}</span>
                                    </div>
                                    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full bg-rose-600 rounded-full" style="width: {{ $maxDefectQty > 0 ? round(($def['qty'] / $maxDefectQty) * 100) : 0 }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-slate-400">No NG defects recorded for this date.</p>
                    @endif
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 text-xs text-slate-500 flex items-center justify-between">
                    <span>Total NG</span>
                    <span class="font-mono font-bold text-slate-900">{{ number_format($ins['total_ng'] ?? 0) }} pcs ({{ $ngRate }}%)</span>
                </div>
            </div>
        </div>
    @endif

    <div class="border border-slate-200 rounded-xl p-5 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h4 class="text-sm font-bold text-slate-900">Time Utilization &amp; Downtime Split</h4>
            <span class="text-xs text-slate-500">
                Total Mould Changes: <strong class="text-slate-900">{{ count($data['mould_change_log'] ?? []) }}</strong>
                &middot; Setup Downtime: <strong class="text-slate-900">{{ $mouldMin + $adjustMin }} min</strong>
            </span>
        </div>
        <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden flex">
            <div class="bg-emerald-600 h-full" style="width: {{ round(($prodMin / $barTotalMin) * 100, 1) }}%" title="Productive: {{ $prodMin }} min"></div>
            <div class="bg-amber-500 h-full" style="width: {{ round(($mouldMin / $barTotalMin) * 100, 1) }}%" title="Mould Change: {{ $mouldMin }} min"></div>
            <div class="bg-orange-500 h-full" style="width: {{ round(($adjustMin / $barTotalMin) * 100, 1) }}%" title="Adjusting: {{ $adjustMin }} min"></div>
            <div class="bg-rose-600 h-full" style="width: {{ round(($repairMin / $barTotalMin) * 100, 1) }}%" title="Repair: {{ $repairMin }} min"></div>
            <div class="bg-slate-400 h-full" style="width: {{ round(($lossMin / $barTotalMin) * 100, 1) }}%" title="Unaccounted Loss: {{ $lossMin }} min"></div>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-slate-600">
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-600"></span> Productive ({{ $prodMin }}m)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-amber-500"></span> Mould Change ({{ $mouldMin }}m)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-orange-500"></span> Adjusting ({{ $adjustMin }}m)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-rose-600"></span> Repair ({{ $repairMin }}m)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-slate-400"></span> Unaccounted Loss ({{ $lossMin }}m)</span>
        </div>
    </div>
</section>
