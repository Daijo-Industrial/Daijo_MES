<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6">
    @php
        $nav = $dailyData['navigation'] ?? [];
        $kpi = $dailyData['kpi'] ?? [];
        $deltas = $dailyData['deltas'] ?? null;
        $prevDate = $dailyData['previous_date'] ?? null;
        $shiftBreakdown = $dailyData['shift_breakdown'] ?? [];
        $alerts = $dailyData['alerts'] ?? ['total_count' => 0, 'fpi' => [], 'dimensions' => [], 'sampling_packaging' => [], 'completeness' => []];
        $problemSummary = $dailyData['problem_summary'] ?? [];
        $problemLogs = $dailyData['problem_logs'] ?? [];
        $matrix = $dailyData['matrix'] ?? [];
        $formattedDate = $selectedDate !== '' ? \Illuminate\Support\Carbon::parse($selectedDate)->format('d M Y') : 'No Reports Yet';
        $prevDateLabel = $prevDate ? \Illuminate\Support\Carbon::parse($prevDate)->format('d M') : null;
        $availableCount = count($availableDates);
    @endphp

    <style>
        @media print {
            aside, nav, .print\:hidden { display: none !important; }
            .lg\:pl-64 { padding-left: 0 !important; }
            body { background: #ffffff !important; font-size: 11px !important; }
            .break-inside-avoid { break-inside: avoid; }
        }
    </style>

    {{-- Page Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-zinc-500 mb-1 print:hidden">
                @can('viewAny', \App\Models\Inspection\InspectionReport::class)
                    <a href="{{ route('inspection-reports.index') }}" wire:navigate class="hover:text-zinc-900 transition">Plastic Injection IPQC</a>
                @else
                    <span>Plastic Injection IPQC</span>
                @endcan
                <span>/</span>
                <span class="text-zinc-900 font-semibold">Daily Report</span>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-bold text-zinc-900 tracking-tight flex items-center gap-2">
                    <svg class="w-6 h-6 text-zinc-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>Plastic Injection IPQC Daily Report</span>
                </h1>
                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-zinc-900 text-white font-mono">
                    {{ $formattedDate }}
                </span>
                @if ($availableCount > 0)
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-zinc-100 text-zinc-600 border border-zinc-200 print:hidden">
                        {{ $availableCount }} available {{ \Illuminate\Support\Str::plural('date', $availableCount) }}
                    </span>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 print:hidden">
            @can('viewAny', \App\Models\Inspection\InspectionReport::class)
                <a href="{{ route('inspection-reports.index') }}" wire:navigate
                   class="inline-flex items-center gap-1.5 px-3 py-2 border border-zinc-300 shadow-sm text-xs font-semibold rounded-lg text-zinc-700 bg-white hover:bg-zinc-50 transition">
                    Reports List
                </a>
                <a href="{{ route('inspection-reports.dashboard') }}" wire:navigate
                   class="inline-flex items-center gap-1.5 px-3 py-2 border border-zinc-300 shadow-sm text-xs font-semibold rounded-lg text-zinc-700 bg-white hover:bg-zinc-50 transition">
                    Analytics Dashboard
                </a>
            @endcan
            <button type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-1.5 px-3 py-2 border border-zinc-300 shadow-sm text-xs font-semibold rounded-lg text-zinc-700 bg-white hover:bg-zinc-50 transition cursor-pointer">
                <svg class="w-3.5 h-3.5 text-zinc-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Print</span>
            </button>
            <button type="button"
                    wire:click="exportCsv"
                    @disabled(empty($matrix))
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 border border-transparent shadow-sm text-xs font-semibold rounded-lg text-white bg-zinc-900 hover:bg-zinc-800 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export CSV</span>
            </button>
        </div>
    </div>

    {{-- Smart Date Navigator & Filter Toolbar --}}
    <div x-data="{ secondaryOpen: false }" class="bg-white rounded-xl border border-zinc-200 shadow-sm p-4 space-y-3 print:hidden">
        <div class="flex flex-wrap items-center justify-between gap-3">
            {{-- Smart Date Selector (Distinct Available Dates Only) --}}
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button"
                        wire:click="goToPreviousAvailableDate"
                        @disabled(empty($nav['prev']))
                        title="{{ ! empty($nav['prev']) ? 'Previous available: ' . $nav['prev'] : 'No earlier available date' }}"
                        class="inline-flex items-center gap-1 px-2.5 py-2 text-xs font-semibold rounded-lg border border-zinc-300 bg-white text-zinc-700 hover:bg-zinc-50 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    <span>Prev</span>
                </button>

                <div wire:ignore
                     x-data="ipqcSmartDatePicker({ date: @js($selectedDate), availableDates: @js($availableDates) })"
                     class="relative">
                    <div class="relative flex items-center">
                        <svg class="w-3.5 h-3.5 text-zinc-500 absolute left-3 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <input type="text"
                               x-ref="dateInput"
                               readonly
                               placeholder="Select report date..."
                               aria-label="Select inspection report date"
                               class="w-40 pl-8 pr-3 py-2 text-xs font-semibold text-zinc-900 bg-zinc-50 border border-zinc-300 rounded-lg focus:ring-zinc-900 focus:border-zinc-900 cursor-pointer">
                    </div>
                </div>

                <button type="button"
                        wire:click="goToNextAvailableDate"
                        @disabled(empty($nav['next']))
                        title="{{ ! empty($nav['next']) ? 'Next available: ' . $nav['next'] : 'No later available date' }}"
                        class="inline-flex items-center gap-1 px-2.5 py-2 text-xs font-semibold rounded-lg border border-zinc-300 bg-white text-zinc-700 hover:bg-zinc-50 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer">
                    <span>Next</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>

                @if (! empty($nav['latest']) && $selectedDate !== $nav['latest'])
                    <button type="button"
                            wire:click="goToLatestDate"
                            class="px-2.5 py-2 text-xs font-semibold rounded-lg border border-zinc-300 bg-zinc-100 text-zinc-800 hover:bg-zinc-200 transition cursor-pointer">
                        Latest ({{ \Illuminate\Support\Carbon::parse($nav['latest'])->format('d M') }})
                    </button>
                @endif
            </div>

            {{-- Status Scope & Shift Quick Pills --}}
            <div class="flex flex-wrap items-center gap-3">
                {{-- Status Scope --}}
                <div class="inline-flex items-center rounded-lg border border-zinc-200 bg-zinc-50 p-0.5">
                    @foreach (['all' => 'All', 'submitted' => 'Submitted', 'draft' => 'Draft'] as $statusKey => $statusLabel)
                        <button type="button"
                                wire:click="setStatusScope('{{ $statusKey }}')"
                                class="px-2.5 py-1 text-xs font-semibold rounded-md transition cursor-pointer {{ $status === $statusKey ? 'bg-zinc-900 text-white shadow-xs' : 'text-zinc-600 hover:text-zinc-900' }}">
                            {{ $statusLabel }}
                        </button>
                    @endforeach
                </div>

                {{-- Shift Pills (from config/mes.php) --}}
                <div class="inline-flex items-center rounded-lg border border-zinc-200 bg-zinc-50 p-0.5">
                    <button type="button"
                            wire:click="setShiftFilter('')"
                            class="px-2.5 py-1 text-xs font-semibold rounded-md transition cursor-pointer {{ $shift === '' ? 'bg-zinc-900 text-white shadow-xs' : 'text-zinc-600 hover:text-zinc-900' }}">
                        All Shifts
                    </button>
                    @foreach ($shiftOptions as $opt)
                        <button type="button"
                                wire:click="setShiftFilter('{{ $opt['key'] }}')"
                                title="{{ $opt['window_label'] }}"
                                class="px-2.5 py-1 text-xs font-semibold rounded-md transition cursor-pointer {{ $shift === $opt['key'] ? 'bg-zinc-900 text-white shadow-xs' : 'text-zinc-600 hover:text-zinc-900' }}">
                            {{ $opt['name'] }}
                        </button>
                    @endforeach
                </div>

                {{-- Secondary Filter Toggle --}}
                <button type="button"
                        @click="secondaryOpen = !secondaryOpen"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border transition cursor-pointer"
                        :class="secondaryOpen ? 'bg-zinc-900 text-white border-zinc-900' : 'bg-white hover:bg-zinc-50 text-zinc-700 border-zinc-300'">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    <span x-text="secondaryOpen ? 'Tutup Filter' : 'Ubah Filter'">Ubah Filter</span>
                </button>
            </div>
        </div>

        {{-- Active Secondary Filter Chips --}}
        @if ($this->hasSecondaryFilters)
            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-zinc-100">
                <span class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wider">Active Filters:</span>
                @if ($customer !== '')
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-300">
                        Customer: {{ $customer }}
                        <button type="button" wire:click="removeSecondaryFilter('customer')" class="text-zinc-400 hover:text-rose-600 ml-0.5 cursor-pointer" title="Remove customer filter">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @endif
                @if ($machineNumber !== '')
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-300">
                        Machine: {{ $machineNumber }}
                        <button type="button" wire:click="removeSecondaryFilter('machine_number')" class="text-zinc-400 hover:text-rose-600 ml-0.5 cursor-pointer" title="Remove machine filter">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @endif
                @if ($inspector !== '')
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-300">
                        Inspector: {{ $inspector }}
                        <button type="button" wire:click="removeSecondaryFilter('inspector')" class="text-zinc-400 hover:text-rose-600 ml-0.5 cursor-pointer" title="Remove inspector filter">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @endif
                <button type="button" wire:click="resetSecondaryFilters" class="text-xs font-semibold text-zinc-500 hover:text-rose-600 ml-auto cursor-pointer">
                    Reset Filters
                </button>
            </div>
        @endif

        {{-- Collapsible Secondary Filters (Batch Apply) --}}
        <div x-show="secondaryOpen" x-cloak class="pt-3 border-t border-zinc-100 space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Customer</label>
                    <select wire:model="draftFilters.customer"
                            class="w-full text-xs font-normal rounded-lg border-zinc-300 py-2 focus:ring-zinc-900 focus:border-zinc-900">
                        <option value="">All Customers</option>
                        @foreach ($customerOptions as $opt)
                            <option value="{{ $opt }}">{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Machine No</label>
                    <select wire:model="draftFilters.machine_number"
                            class="w-full text-xs font-normal rounded-lg border-zinc-300 py-2 focus:ring-zinc-900 focus:border-zinc-900">
                        <option value="">All Machines</option>
                        @foreach ($machineOptions as $opt)
                            <option value="{{ $opt }}">{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Inspector</label>
                    <select wire:model="draftFilters.inspector"
                            class="w-full text-xs font-normal rounded-lg border-zinc-300 py-2 focus:ring-zinc-900 focus:border-zinc-900">
                        <option value="">All Inspectors</option>
                        @foreach ($inspectorOptions as $opt)
                            <option value="{{ $opt }}">{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2">
                <button type="button"
                        @click="secondaryOpen = false"
                        wire:click="resetSecondaryFilters"
                        class="px-3.5 py-1.5 border border-zinc-300 text-xs font-semibold text-zinc-700 bg-white hover:bg-zinc-50 rounded-lg transition cursor-pointer">
                    Reset
                </button>
                <button type="button"
                        @click="secondaryOpen = false"
                        wire:click="applySecondaryFilters"
                        class="px-4 py-1.5 bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-semibold rounded-lg transition cursor-pointer">
                    Apply Filter
                </button>
            </div>
        </div>
    </div>

    {{-- Empty / Unavailable Date State --}}
    @if ($selectedDate === '' || ($kpi['total_reports'] ?? 0) === 0)
        <div class="bg-white rounded-xl border border-dashed border-zinc-300 p-8 text-center space-y-3">
            <div class="mx-auto w-10 h-10 rounded-full bg-zinc-100 flex items-center justify-center text-zinc-500">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <h2 class="text-sm font-bold text-zinc-900">
                @if ($availableCount === 0)
                    No Plastic Injection IPQC reports available for the selected status scope
                @else
                    No matching IPQC reports on {{ $formattedDate }}
                @endif
            </h2>
            <p class="text-xs text-zinc-500 max-w-md mx-auto">
                @if ($availableCount === 0)
                    Switch the status scope to All or create an IPQC inspection report to populate the daily report.
                @elseif (! ($nav['is_available'] ?? false))
                    There are no Plastic Injection IPQC reports recorded for {{ $formattedDate }}. Use the smart date picker or jump to the nearest available date.
                @else
                    No reports matched your active shift or secondary filters on {{ $formattedDate }}.
                @endif
            </p>
            <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                @if (! ($nav['is_available'] ?? false) && ! empty($nav['nearest']))
                    <button type="button"
                            wire:click="jumpToNearestAvailableDate"
                            class="px-3.5 py-2 text-xs font-semibold rounded-lg bg-zinc-900 text-white hover:bg-zinc-800 transition cursor-pointer">
                        Jump to Nearest Date ({{ \Illuminate\Support\Carbon::parse($nav['nearest'])->format('d M Y') }})
                    </button>
                @endif
                @if ($this->hasSecondaryFilters || $shift !== '')
                    <button type="button"
                            wire:click="resetAllFilters"
                            class="px-3.5 py-2 text-xs font-semibold rounded-lg border border-zinc-300 bg-white text-zinc-700 hover:bg-zinc-50 transition cursor-pointer">
                        Clear Shift & Secondary Filters
                    </button>
                @endif
            </div>
        </div>
    @else
        {{-- 1. Daily KPI Summary Cards --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 break-inside-avoid">
            {{-- Total Reports --}}
            <div class="bg-white p-3.5 rounded-xl border border-zinc-200 shadow-sm">
                <span class="block text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Reports</span>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <span class="text-2xl font-bold font-mono text-zinc-900">{{ number_format($kpi['total_reports'] ?? 0) }}</span>
                    @if ($deltas !== null)
                        @php $d = $deltas['reports']; @endphp
                        <span class="text-[11px] font-mono font-semibold {{ $d >= 0 ? 'text-zinc-600' : 'text-zinc-500' }}">
                            {{ $d > 0 ? '+' . $d : $d }} vs {{ $prevDateLabel }}
                        </span>
                    @endif
                </div>
                <span class="block text-[11px] text-zinc-500 mt-1">
                    {{ $kpi['submitted_count'] ?? 0 }} Submitted / {{ $kpi['draft_count'] ?? 0 }} Draft
                </span>
            </div>

            {{-- Total Output --}}
            <div class="bg-white p-3.5 rounded-xl border border-zinc-200 shadow-sm">
                <span class="block text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Total Output</span>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <span class="text-2xl font-bold font-mono text-zinc-900">{{ number_format($kpi['total_output'] ?? 0) }}</span>
                    @if ($deltas !== null)
                        @php $d = $deltas['output']; @endphp
                        <span class="text-[11px] font-mono font-semibold {{ $d >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $d > 0 ? '+' . number_format($d) : number_format($d) }}
                        </span>
                    @endif
                </div>
                <span class="block text-[11px] text-zinc-500 mt-1">
                    {{ $kpi['active_machines'] ?? 0 }} Machines / {{ $kpi['active_parts'] ?? 0 }} Parts
                </span>
            </div>

            {{-- Pass Rate --}}
            <div class="bg-white p-3.5 rounded-xl border border-zinc-200 shadow-sm">
                <span class="block text-[11px] font-semibold text-emerald-700 uppercase tracking-wider">Pass Rate</span>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <span class="text-2xl font-bold font-mono text-emerald-700">{{ number_format($kpi['pass_rate'] ?? 0, 1) }}%</span>
                    @if ($deltas !== null)
                        @php $d = $deltas['pass_rate']; @endphp
                        <span class="text-[11px] font-mono font-semibold {{ $d >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $d > 0 ? '+' . number_format($d, 1) : number_format($d, 1) }}pp
                        </span>
                    @endif
                </div>
                <span class="block text-[11px] text-zinc-500 mt-1">
                    {{ number_format($kpi['total_pass'] ?? 0) }} pcs passed
                </span>
            </div>

            {{-- Reject Rate --}}
            <div class="bg-white p-3.5 rounded-xl border border-zinc-200 shadow-sm">
                <span class="block text-[11px] font-semibold text-rose-700 uppercase tracking-wider">Reject Rate</span>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <span class="text-2xl font-bold font-mono text-rose-700">{{ number_format($kpi['reject_rate'] ?? 0, 1) }}%</span>
                    @if ($deltas !== null)
                        @php $d = $deltas['reject_rate']; @endphp
                        <span class="text-[11px] font-mono font-semibold {{ $d <= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $d > 0 ? '+' . number_format($d, 1) : number_format($d, 1) }}pp
                        </span>
                    @endif
                </div>
                <span class="block text-[11px] text-zinc-500 mt-1">
                    {{ number_format($kpi['total_reject'] ?? 0) }} pcs rejected
                </span>
            </div>

            {{-- NG Sample Rate --}}
            <div class="bg-white p-3.5 rounded-xl border border-zinc-200 shadow-sm">
                <span class="block text-[11px] font-semibold text-amber-700 uppercase tracking-wider">NG Sample Rate</span>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <span class="text-2xl font-bold font-mono text-amber-700">{{ number_format($kpi['ng_sample_rate'] ?? 0, 1) }}%</span>
                    @if ($deltas !== null)
                        @php $d = $deltas['ng_sample_rate']; @endphp
                        <span class="text-[11px] font-mono font-semibold {{ $d <= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $d > 0 ? '+' . number_format($d, 1) : number_format($d, 1) }}pp
                        </span>
                    @endif
                </div>
                <span class="block text-[11px] text-zinc-500 mt-1">
                    {{ number_format($kpi['total_ng_sample'] ?? 0) }} / {{ number_format($kpi['total_sampling'] ?? 0) }} sampled
                </span>
            </div>

            {{-- Problems & Loss Time --}}
            <div class="bg-white p-3.5 rounded-xl border border-zinc-200 shadow-sm">
                <span class="block text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Loss Time</span>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <span class="text-2xl font-bold font-mono text-zinc-900">{{ number_format($kpi['total_loss_time'] ?? 0) }} <span class="text-xs font-medium text-zinc-500">m</span></span>
                    @if ($deltas !== null)
                        @php $d = $deltas['loss_time']; @endphp
                        <span class="text-[11px] font-mono font-semibold {{ $d <= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $d > 0 ? '+' . $d : $d }}m
                        </span>
                    @endif
                </div>
                <span class="block text-[11px] text-zinc-500 mt-1">
                    {{ number_format($kpi['total_problems'] ?? 0) }} shift {{ \Illuminate\Support\Str::plural('incident', $kpi['total_problems'] ?? 0) }}
                </span>
            </div>
        </div>

        {{-- 2. Shift Comparison Table & Chart.js Visuals --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 break-inside-avoid">
            <div class="lg:col-span-7 bg-white rounded-xl border border-zinc-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-zinc-50 border-b border-zinc-200 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-zinc-900">Shift Performance Comparison</h2>
                    <span class="text-xs text-zinc-500 font-mono">{{ $formattedDate }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full table-fixed divide-y divide-zinc-200 text-xs">
                        <thead class="bg-zinc-50 text-zinc-600 font-semibold">
                            <tr>
                                <th class="w-[26%] px-2.5 py-2.5 text-left">Shift & Window</th>
                                <th class="w-[10%] px-1.5 py-2.5 text-center">Reports</th>
                                <th class="w-[14%] px-2 py-2.5 text-right">Output</th>
                                <th class="w-[14%] px-2 py-2.5 text-right">Pass</th>
                                <th class="w-[12%] px-2 py-2.5 text-right">Reject</th>
                                <th class="w-[12%] px-2 py-2.5 text-right">Reject %</th>
                                <th class="w-[12%] px-2.5 py-2.5 text-right">Loss (m)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 bg-white">
                            @foreach ($shiftBreakdown as $row)
                                <tr class="hover:bg-zinc-50/70 transition">
                                    <td class="px-2.5 py-2.5">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-semibold text-zinc-900">{{ $row['shift_name'] ?? ('Shift ' . $row['shift']) }}</span>
                                            @if (! empty($row['crosses_midnight']))
                                                <span class="px-1 py-0.5 rounded text-[10px] font-semibold bg-zinc-100 text-zinc-700 border border-zinc-200">+1d</span>
                                            @endif
                                        </div>
                                        <span class="block text-[10px] font-mono text-zinc-500 truncate" title="{{ $row['window_label'] ?? '' }}">
                                            {{ $row['window_label'] ?? (($row['start'] ?? '') . ' - ' . ($row['end'] ?? '')) }}
                                        </span>
                                    </td>
                                    <td class="px-1.5 py-2.5 text-center font-mono text-zinc-700">{{ $row['total_reports'] }}</td>
                                    <td class="px-2 py-2.5 text-right font-mono text-zinc-900">{{ number_format($row['total_output']) }}</td>
                                    <td class="px-2 py-2.5 text-right font-mono text-emerald-700">{{ number_format($row['total_pass']) }}</td>
                                    <td class="px-2 py-2.5 text-right font-mono {{ $row['total_reject'] > 0 ? 'text-rose-700 font-semibold' : 'text-zinc-500' }}">
                                        {{ number_format($row['total_reject']) }}
                                    </td>
                                    <td class="px-2 py-2.5 text-right font-mono {{ $row['reject_rate'] > 0 ? 'text-rose-700 font-semibold' : 'text-zinc-500' }}">
                                        {{ number_format($row['reject_rate'], 1) }}%
                                    </td>
                                    <td class="px-2.5 py-2.5 text-right font-mono {{ $row['total_loss_time'] > 0 ? 'text-amber-700 font-semibold' : 'text-zinc-500' }}">
                                        {{ number_format($row['total_loss_time']) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="lg:col-span-5 bg-white rounded-xl border border-zinc-200 shadow-sm p-4 space-y-2"
                 wire:ignore
                 x-data="ipqcDailyCharts({ shiftChart: @js($dailyData['shift_chart']), problemChart: @js($dailyData['problem_chart']) })">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-zinc-900">Shift Output Breakdown</h2>
                    <span class="text-[11px] font-medium text-zinc-500">Pass vs Reject (pcs)</span>
                </div>
                <div class="relative h-48">
                    <canvas id="dailyShiftChartCanvas"></canvas>
                </div>
            </div>
        </div>

        {{-- 3. Quality Alerts & Gate Health (Inline Expandable Details) --}}
        <div class="bg-white rounded-xl border border-zinc-200 shadow-sm overflow-hidden break-inside-avoid">
            <div class="px-5 py-3.5 bg-zinc-50 border-b border-zinc-200 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-bold text-zinc-900">Quality Alerts & Gate Health</h2>
                    @if (($alerts['total_count'] ?? 0) > 0)
                        <span class="px-2 py-0.5 rounded text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200">
                            {{ $alerts['total_count'] }} flagged
                        </span>
                    @else
                        <span class="px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                            All Gates Clear
                        </span>
                    @endif
                </div>
            </div>

            @if (($alerts['total_count'] ?? 0) === 0)
                <div class="p-6 text-center text-xs text-zinc-500">
                    No FPI failures, dimension NG points, sampling/packaging NG items, drafts, or missing sign-offs on {{ $formattedDate }}.
                </div>
            @else
                @php
                    $alertsKey = md5(json_encode([$selectedDate, $status, $shift, $customer, $machineNumber, $inspector]));
                @endphp
                <div class="p-4 grid grid-cols-1 md:grid-cols-2 gap-4"
                     wire:key="alerts-{{ $alertsKey }}"
                     x-data="{ openPanel: { fpi: {{ count($alerts['fpi']) > 0 ? 'true' : 'false' }}, dim: {{ count($alerts['dimensions']) > 0 ? 'true' : 'false' }}, sp: {{ count($alerts['sampling_packaging']) > 0 ? 'true' : 'false' }}, comp: {{ count($alerts['completeness']) > 0 ? 'true' : 'false' }} } }">
                    {{-- FPI Alerts --}}
                    <div class="border border-zinc-200 rounded-lg overflow-hidden">
                        <button type="button"
                                @click="openPanel.fpi = !openPanel.fpi"
                                class="w-full px-3.5 py-2.5 bg-zinc-50 flex items-center justify-between text-xs font-semibold text-zinc-900 hover:bg-zinc-100 transition cursor-pointer">
                            <span>First Piece Inspection (FPI) Alerts</span>
                            <span class="font-mono px-2 py-0.5 rounded {{ count($alerts['fpi']) > 0 ? 'bg-rose-50 text-rose-800 border border-rose-200' : 'bg-zinc-200 text-zinc-600' }}">
                                {{ count($alerts['fpi']) }}
                            </span>
                        </button>
                        <div x-show="openPanel.fpi" class="divide-y divide-zinc-100 max-h-60 overflow-y-auto">
                            @forelse ($alerts['fpi'] as $a)
                                <div class="p-3 text-xs space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        @can('viewAny', \App\Models\Inspection\InspectionReport::class)
                                            <a href="{{ route('inspection-reports.show', $a['report_id']) }}" wire:navigate class="font-mono font-semibold text-zinc-900 hover:underline">
                                                {{ $a['document_number'] }} (P{{ $a['period'] }})
                                            </a>
                                        @else
                                            <span class="font-mono font-semibold text-zinc-900">{{ $a['document_number'] }} (P{{ $a['period'] }})</span>
                                        @endcan
                                        <span class="px-1.5 py-0.5 rounded text-[11px] font-semibold bg-rose-50 text-rose-800 border border-rose-200">
                                            {{ $a['issue_type'] }}
                                        </span>
                                    </div>
                                    <div class="text-zinc-600">
                                        Machine {{ $a['machine_number'] }} &bull; {{ $a['part_number'] }} &bull; Shift {{ $a['shift'] }}
                                    </div>
                                    <div class="text-zinc-500">
                                        Weight: {{ $a['actual_weight'] ?? '-' }} {{ $a['weight_uom'] }} (Std: {{ $a['std_weight'] ?? '-' }})
                                        @if ($a['deviation_pct'] !== null)
                                            &bull; Diff {{ $a['deviation_pct'] }}%
                                        @endif
                                        @if (! empty($a['remarks']))
                                            &bull; {{ $a['remarks'] }}
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="p-3 text-xs text-zinc-400">No FPI alerts.</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- Dimension NG Alerts --}}
                    <div class="border border-zinc-200 rounded-lg overflow-hidden">
                        <button type="button"
                                @click="openPanel.dim = !openPanel.dim"
                                class="w-full px-3.5 py-2.5 bg-zinc-50 flex items-center justify-between text-xs font-semibold text-zinc-900 hover:bg-zinc-100 transition cursor-pointer">
                            <span>Dimension Out-of-Spec (NG)</span>
                            <span class="font-mono px-2 py-0.5 rounded {{ count($alerts['dimensions']) > 0 ? 'bg-rose-50 text-rose-800 border border-rose-200' : 'bg-zinc-200 text-zinc-600' }}">
                                {{ count($alerts['dimensions']) }}
                            </span>
                        </button>
                        <div x-show="openPanel.dim" class="divide-y divide-zinc-100 max-h-60 overflow-y-auto">
                            @forelse ($alerts['dimensions'] as $a)
                                <div class="p-3 text-xs space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        @can('viewAny', \App\Models\Inspection\InspectionReport::class)
                                            <a href="{{ route('inspection-reports.show', $a['report_id']) }}" wire:navigate class="font-mono font-semibold text-zinc-900 hover:underline">
                                                {{ $a['document_number'] }}
                                            </a>
                                        @else
                                            <span class="font-mono font-semibold text-zinc-900">{{ $a['document_number'] }}</span>
                                        @endcan
                                        <span class="px-1.5 py-0.5 rounded text-[11px] font-semibold bg-rose-50 text-rose-800 border border-rose-200">
                                            {{ $a['area'] }}
                                        </span>
                                    </div>
                                    <div class="text-zinc-600">
                                        Machine {{ $a['machine_number'] }} &bull; {{ $a['part_number'] }} &bull; Shift {{ $a['shift'] }}
                                    </div>
                                    <div class="text-zinc-500 font-mono">
                                        Actual: {{ $a['actual_value'] ?? '-' }} {{ $a['limit_uom'] }} (Spec: {{ $a['lower_limit'] ?? '-' }} - {{ $a['upper_limit'] ?? '-' }})
                                        @if (! empty($a['remarks']))
                                            <span class="font-sans">&bull; {{ $a['remarks'] }}</span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="p-3 text-xs text-zinc-400">No dimension NG records.</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- Sampling & Packaging NG --}}
                    <div class="border border-zinc-200 rounded-lg overflow-hidden">
                        <button type="button"
                                @click="openPanel.sp = !openPanel.sp"
                                class="w-full px-3.5 py-2.5 bg-zinc-50 flex items-center justify-between text-xs font-semibold text-zinc-900 hover:bg-zinc-100 transition cursor-pointer">
                            <span>Sampling & Packaging NG</span>
                            <span class="font-mono px-2 py-0.5 rounded {{ count($alerts['sampling_packaging']) > 0 ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-zinc-200 text-zinc-600' }}">
                                {{ count($alerts['sampling_packaging']) }}
                            </span>
                        </button>
                        <div x-show="openPanel.sp" class="divide-y divide-zinc-100 max-h-60 overflow-y-auto">
                            @forelse ($alerts['sampling_packaging'] as $a)
                                <div class="p-3 text-xs space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        @can('viewAny', \App\Models\Inspection\InspectionReport::class)
                                            <a href="{{ route('inspection-reports.show', $a['report_id']) }}" wire:navigate class="font-mono font-semibold text-zinc-900 hover:underline">
                                                {{ $a['document_number'] }} (P{{ $a['period'] }})
                                            </a>
                                        @else
                                            <span class="font-mono font-semibold text-zinc-900">{{ $a['document_number'] }} (P{{ $a['period'] }})</span>
                                        @endcan
                                        <span class="px-1.5 py-0.5 rounded text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                            {{ $a['category'] }} NG
                                        </span>
                                    </div>
                                    <div class="text-zinc-600">
                                        Box {{ $a['box_label'] }} &bull; Machine {{ $a['machine_number'] }} &bull; {{ $a['part_number'] }}
                                    </div>
                                    <div class="text-zinc-500">
                                        @if ($a['category'] === 'Sampling')
                                            Sample {{ $a['quantity'] }} pcs, NG {{ $a['ng_quantity'] }} pcs
                                        @else
                                            SNP {{ $a['quantity'] }} pcs
                                        @endif
                                        @if (! empty($a['remarks']))
                                            &bull; {{ $a['remarks'] }}
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="p-3 text-xs text-zinc-400">No sampling or packaging NG records.</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- Drafts & Missing Signoffs --}}
                    <div class="border border-zinc-200 rounded-lg overflow-hidden">
                        <button type="button"
                                @click="openPanel.comp = !openPanel.comp"
                                class="w-full px-3.5 py-2.5 bg-zinc-50 flex items-center justify-between text-xs font-semibold text-zinc-900 hover:bg-zinc-100 transition cursor-pointer">
                            <span>Drafts & Missing Sign-offs</span>
                            <span class="font-mono px-2 py-0.5 rounded {{ count($alerts['completeness']) > 0 ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-zinc-200 text-zinc-600' }}">
                                {{ count($alerts['completeness']) }}
                            </span>
                        </button>
                        <div x-show="openPanel.comp" class="divide-y divide-zinc-100 max-h-60 overflow-y-auto">
                            @forelse ($alerts['completeness'] as $a)
                                <div class="p-3 text-xs space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        @can('viewAny', \App\Models\Inspection\InspectionReport::class)
                                            <a href="{{ route('inspection-reports.show', $a['report_id']) }}" wire:navigate class="font-mono font-semibold text-zinc-900 hover:underline">
                                                {{ $a['document_number'] }}
                                            </a>
                                        @else
                                            <span class="font-mono font-semibold text-zinc-900">{{ $a['document_number'] }}</span>
                                        @endcan
                                        <span class="px-1.5 py-0.5 rounded text-[11px] font-semibold {{ $a['status'] === 'draft' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-zinc-100 text-zinc-700 border border-zinc-200' }}">
                                            {{ ucfirst((string) $a['status']) }}
                                        </span>
                                    </div>
                                    <div class="text-zinc-600">
                                        Machine {{ $a['machine_number'] }} &bull; {{ $a['part_number'] }} &bull; Periods: {{ count($a['filled_periods']) }}/4
                                    </div>
                                    @if (! empty($a['missing_signoffs']))
                                        <div class="text-zinc-500">
                                            Missing sign-off: {{ implode(', ', $a['missing_signoffs']) }}
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <p class="p-3 text-xs text-zinc-400">All reports submitted and fully signed.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- 4. Shift Problems & Loss Time Section --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 break-inside-avoid">
            <div class="lg:col-span-5 bg-white rounded-xl border border-zinc-200 shadow-sm p-4 space-y-3"
                 wire:ignore
                 x-data="{ hasData: {{ ! empty($problemLogs) ? 'true' : 'false' }} }"
                 x-on:daily-charts-ready.window="const d = Array.isArray($event.detail) ? $event.detail[0] : $event.detail; hasData = !!(d && d.problemChart && d.problemChart.labels && d.problemChart.labels.length);">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-zinc-900">Problem Types & Loss Time</h2>
                    <span class="text-[11px] text-zinc-500">Minutes by type</span>
                </div>
                <div class="relative h-56">
                    <canvas id="dailyProblemChartCanvas" x-show="hasData"></canvas>
                    <div x-show="!hasData" x-cloak class="absolute inset-0 flex items-center justify-center text-xs text-zinc-400">
                        No shift problem loss time logged on this date.
                    </div>
                </div>
            </div>

            <div class="lg:col-span-7 bg-white rounded-xl border border-zinc-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-zinc-50 border-b border-zinc-200 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-zinc-900">Shift Problems & Loss Time Log</h2>
                    <span class="text-xs font-mono text-zinc-600">
                        {{ count($problemLogs) }} events ({{ number_format($kpi['total_loss_time'] ?? 0) }} min)
                    </span>
                </div>
                <div class="overflow-x-auto max-h-72 overflow-y-auto">
                    <table class="w-full table-fixed divide-y divide-zinc-200 text-xs">
                        <thead class="bg-zinc-50 text-zinc-600 font-semibold sticky top-0">
                            <tr>
                                <th class="w-[10%] px-2 py-2 text-left">Time</th>
                                <th class="w-[10%] px-2 py-2 text-center">Shift</th>
                                <th class="w-[16%] px-2 py-2 text-left">Machine</th>
                                <th class="w-[22%] px-2 py-2 text-left">Problem Type</th>
                                <th class="w-[12%] px-2 py-2 text-right">Loss (m)</th>
                                <th class="w-[30%] px-2 py-2 text-left">Remarks</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 bg-white">
                            @forelse ($problemLogs as $log)
                                <tr class="hover:bg-zinc-50/70 transition">
                                    <td class="px-2 py-2 font-mono text-zinc-700">{{ $log['time'] }}</td>
                                    <td class="px-2 py-2 text-center text-zinc-700">S{{ $log['shift'] }}</td>
                                    <td class="px-2 py-2 truncate text-zinc-900 font-medium" title="{{ $log['machine_number'] }} ({{ $log['part_number'] }})">
                                        @can('viewAny', \App\Models\Inspection\InspectionReport::class)
                                            <a href="{{ route('inspection-reports.show', $log['report_id']) }}" wire:navigate class="hover:underline">
                                                {{ $log['machine_number'] }}
                                            </a>
                                        @else
                                            <span>{{ $log['machine_number'] }}</span>
                                        @endcan
                                    </td>
                                    <td class="px-2 py-2 truncate font-semibold text-amber-800" title="{{ $log['type'] }}">{{ $log['type'] }}</td>
                                    <td class="px-2 py-2 text-right font-mono font-semibold text-rose-700">{{ $log['cycle_time'] }}</td>
                                    <td class="px-2 py-2 truncate text-zinc-600" title="{{ $log['remarks'] ?: '-' }}">{{ $log['remarks'] ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-zinc-400">
                                        No shift problems recorded on {{ $formattedDate }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- 5. Machine / Part Daily Matrix (Zero Horizontal Scroll at Desktop >= xl) --}}
        <div class="bg-white rounded-xl border border-zinc-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 bg-zinc-50 border-b border-zinc-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-zinc-900">Daily Inspection Matrix</h2>
                <span class="text-xs font-mono text-zinc-600">{{ count($matrix) }} {{ \Illuminate\Support\Str::plural('report', count($matrix)) }}</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full table-fixed divide-y divide-zinc-200 text-xs">
                    <thead class="bg-zinc-50 text-zinc-600 font-semibold">
                        <tr>
                            <th class="w-[14%] px-2 py-2.5 text-left">Document</th>
                            <th class="w-[5%] px-1.5 py-2.5 text-center">Shift</th>
                            <th class="w-[8%] px-1.5 py-2.5 text-left">Machine</th>
                            <th class="w-[16%] px-2 py-2.5 text-left">Part / Customer</th>
                            <th class="w-[9%] px-1.5 py-2.5 text-right">Cycle (s)</th>
                            <th class="w-[9%] px-1.5 py-2.5 text-center">Periods</th>
                            <th class="w-[8%] px-1.5 py-2.5 text-right">Output</th>
                            <th class="w-[8%] px-1.5 py-2.5 text-right">Reject</th>
                            <th class="w-[8%] px-1.5 py-2.5 text-center">Gates NG</th>
                            <th class="w-[7%] px-1.5 py-2.5 text-center">Sign</th>
                            <th class="w-[8%] px-2 py-2.5 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 bg-white">
                        @foreach ($matrix as $row)
                            @php
                                $totalGateNg = ($row['fpi_ng_count'] ?? 0) + ($row['dim_ng_count'] ?? 0) + ($row['sample_ng_count'] ?? 0) + ($row['pkg_ng_count'] ?? 0);
                            @endphp
                            <tr class="hover:bg-zinc-50/70 transition">
                                <td class="px-2 py-2.5 truncate">
                                    @can('viewAny', \App\Models\Inspection\InspectionReport::class)
                                        <a href="{{ route('inspection-reports.show', $row['id']) }}" wire:navigate
                                           title="{{ $row['document_number'] }}"
                                           class="font-mono font-semibold text-zinc-900 hover:underline block truncate">
                                            {{ $row['document_number'] }}
                                        </a>
                                    @else
                                        <span title="{{ $row['document_number'] }}" class="font-mono font-semibold text-zinc-900 block truncate">
                                            {{ $row['document_number'] }}
                                        </span>
                                    @endcan
                                    <span class="text-[11px] text-zinc-500 block truncate" title="{{ $row['inspector'] }}">{{ $row['inspector'] }}</span>
                                </td>
                                <td class="px-1.5 py-2.5 text-center font-mono text-zinc-700" title="{{ $row['shift_name'] ?? ('Shift ' . $row['shift']) }}">
                                    S{{ $row['shift'] }}
                                </td>
                                <td class="px-1.5 py-2.5 truncate font-semibold text-zinc-900" title="{{ $row['machine_number'] }}">
                                    {{ $row['machine_number'] }}
                                </td>
                                <td class="px-2 py-2.5 truncate">
                                    <span class="font-mono font-semibold text-zinc-900 block truncate" title="{{ $row['part_number'] }} - {{ $row['part_name'] }}">
                                        {{ $row['part_number'] }}
                                    </span>
                                    <span class="text-[11px] text-zinc-500 block truncate" title="{{ $row['customer'] }}">{{ $row['customer'] }}</span>
                                </td>
                                <td class="px-1.5 py-2.5 text-right font-mono">
                                    @php
                                        $stdCtStr = \App\Models\Inspection\InspectionReport::formatCycleTime($row['std_cycle_time'] ?? null);
                                        $actCtStr = \App\Models\Inspection\InspectionReport::formatCycleTime($row['avg_actual_cycle_time'] ?? null, 1);
                                    @endphp
                                    @if ($stdCtStr === '-' && $actCtStr === '-')
                                        <span class="text-zinc-400">-</span>
                                    @else
                                        <span class="block text-zinc-900 font-semibold" title="Standard Cycle Time">{{ $stdCtStr !== '-' ? 'Std ' . $stdCtStr . 's' : 'Std -' }}</span>
                                        <span class="block text-[10px] text-zinc-500" title="Avg Actual Cycle Time">{{ $actCtStr !== '-' ? 'Act ' . $actCtStr . 's' : 'Act -' }}</span>
                                    @endif
                                </td>
                                <td class="px-1.5 py-2.5 text-center">
                                    <div class="inline-flex items-center gap-0.5">
                                        @foreach (range(1, 4) as $p)
                                            @php $hasP = in_array($p, $row['periods_filled'], true); @endphp
                                            <span class="px-1 py-0.5 rounded text-[10px] font-mono font-semibold {{ $hasP ? 'bg-emerald-100 text-emerald-800' : 'bg-zinc-100 text-zinc-400' }}">
                                                {{ $p }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-1.5 py-2.5 text-right font-mono text-zinc-900">
                                    {{ number_format($row['output_quantity']) }}
                                </td>
                                <td class="px-1.5 py-2.5 text-right font-mono">
                                    <span class="{{ $row['reject_quantity'] > 0 ? 'text-rose-700 font-semibold' : 'text-zinc-500' }}">
                                        {{ number_format($row['reject_quantity']) }}
                                    </span>
                                    <span class="block text-[10px] text-zinc-500">{{ number_format($row['reject_rate'], 1) }}%</span>
                                </td>
                                <td class="px-1.5 py-2.5 text-center">
                                    @if ($totalGateNg > 0)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-mono font-semibold bg-rose-50 text-rose-800 border border-rose-200"
                                              title="FPI: {{ $row['fpi_ng_count'] }}, Dim: {{ $row['dim_ng_count'] }}, Sample: {{ $row['sample_ng_count'] }}, Pkg: {{ $row['pkg_ng_count'] }}">
                                            {{ $totalGateNg }} NG
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                            OK
                                        </span>
                                    @endif
                                </td>
                                <td class="px-1.5 py-2.5 text-center">
                                    <div class="inline-flex items-center gap-0.5 font-mono text-[10px] font-semibold">
                                        <span title="Inspector" class="px-1 py-0.5 rounded {{ $row['signatures']['inspector'] ? 'bg-zinc-900 text-white' : 'bg-zinc-100 text-zinc-400' }}">I</span>
                                        <span title="Leader" class="px-1 py-0.5 rounded {{ $row['signatures']['leader'] ? 'bg-zinc-900 text-white' : 'bg-zinc-100 text-zinc-400' }}">L</span>
                                        <span title="Section Head" class="px-1 py-0.5 rounded {{ $row['signatures']['head'] ? 'bg-zinc-900 text-white' : 'bg-zinc-100 text-zinc-400' }}">H</span>
                                    </div>
                                </td>
                                <td class="px-2 py-2.5 text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold {{ $row['status'] === 'submitted' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                        {{ ucfirst((string) $row['status']) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <script>
        function ipqcSmartDatePicker(initial) {
            return {
                fp: null,
                unsubscribe: null,
                currentDate: initial.date || '',
                availableDates: initial.availableDates || [],
                init() {
                    this.mountFlatpickr(0);
                    this.unsubscribe = Livewire.on('daily-dates-updated', (payload) => {
                        const data = Array.isArray(payload) ? payload[0] : payload;
                        if (!data) return;
                        this.currentDate = data.date || '';
                        this.availableDates = data.availableDates || [];
                        if (this.fp) {
                            this.fp.set('enable', this.availableDates);
                            this.fp.setDate(this.currentDate || null, false);
                        }
                    });
                },
                mountFlatpickr(attempt) {
                    if (typeof window.flatpickr === 'undefined') {
                        if (attempt < 25) {
                            setTimeout(() => this.mountFlatpickr(attempt + 1), 60);
                        }
                        return;
                    }
                    if (!this.$refs.dateInput) return;

                    this.fp = window.flatpickr(this.$refs.dateInput, {
                        dateFormat: 'Y-m-d',
                        altInput: true,
                        altFormat: 'd M Y',
                        defaultDate: this.currentDate || null,
                        enable: this.availableDates,
                        allowInput: false,
                        disableMobile: true,
                        onChange: (selectedDates, dateStr) => {
                            if (dateStr && dateStr !== this.currentDate) {
                                this.currentDate = dateStr;
                                this.$wire.set('selectedDate', dateStr);
                            }
                        }
                    });
                },
                destroy() {
                    if (typeof this.unsubscribe === 'function') {
                        this.unsubscribe();
                        this.unsubscribe = null;
                    }
                    if (this.fp) {
                        this.fp.destroy();
                        this.fp = null;
                    }
                }
            };
        }

        function ipqcDailyCharts(initial) {
            return {
                charts: {},
                unsubscribe: null,
                init() {
                    this.tryRender(initial, 0);
                    this.unsubscribe = Livewire.on('daily-charts-ready', (payload) => {
                        const data = Array.isArray(payload) ? payload[0] : payload;
                        if (data) {
                            this.tryRender(data, 0);
                        }
                    });
                },
                destroy() {
                    if (typeof this.unsubscribe === 'function') {
                        this.unsubscribe();
                        this.unsubscribe = null;
                    }
                    this.destroyChart('shift');
                    this.destroyChart('problem');
                },
                tryRender(data, attempt) {
                    if (typeof window.Chart === 'undefined') {
                        if (attempt < 25) {
                            setTimeout(() => this.tryRender(data, attempt + 1), 60);
                        }
                        return;
                    }
                    this.$nextTick(() => this.renderAll(data));
                },
                destroyChart(key) {
                    if (this.charts[key]) {
                        this.charts[key].destroy();
                        delete this.charts[key];
                    }
                },
                renderAll(data) {
                    this.destroyChart('shift');
                    const shiftEl = document.getElementById('dailyShiftChartCanvas');
                    if (shiftEl && data.shiftChart) {
                        this.charts.shift = new window.Chart(shiftEl, {
                            type: 'bar',
                            data: {
                                labels: data.shiftChart.labels || [],
                                datasets: [
                                    {
                                        label: 'Pass Qty',
                                        data: data.shiftChart.pass || [],
                                        backgroundColor: '#10b981',
                                        borderRadius: 4
                                    },
                                    {
                                        label: 'Reject Qty',
                                        data: data.shiftChart.reject || [],
                                        backgroundColor: '#f43f5e',
                                        borderRadius: 4
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } }
                                },
                                scales: {
                                    y: { beginAtZero: true },
                                    x: { grid: { display: false } }
                                }
                            }
                        });
                    }

                    this.destroyChart('problem');
                    const probEl = document.getElementById('dailyProblemChartCanvas');
                    if (probEl && data.problemChart) {
                        this.charts.problem = new window.Chart(probEl, {
                            type: 'bar',
                            data: {
                                labels: data.problemChart.labels || [],
                                datasets: [{
                                    label: 'Loss Time (min)',
                                    data: data.problemChart.loss_times || [],
                                    backgroundColor: '#d97706',
                                    borderRadius: 4
                                }]
                            },
                            options: {
                                indexAxis: 'y',
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    x: { beginAtZero: true, ticks: { precision: 0 } },
                                    y: { grid: { display: false } }
                                }
                            }
                        });
                    }
                }
            };
        }
    </script>
</div>
