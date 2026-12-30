<x-dashboard-layout>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; font-size: 11px; }
            .shadow-sm, .shadow, .shadow-md, .shadow-xl { box-shadow: none !important; }
            .border { border-color: #e2e8f0 !important; }
            .break-inside-avoid { break-inside: avoid; }
        }
    </style>

    @php
        $activePresetLabels = [
            'today' => 'Today',
            'yesterday' => 'Yesterday',
            'this_week' => 'This Week',
            'this_month' => 'This Month',
            'last_month' => 'Last Month',
            'custom' => ($dateFrom || $dateTo) ? trim(($dateFrom ?? '...') . ' - ' . ($dateTo ?? '...')) : 'Custom Range',
            'all' => 'All Dates',
        ];
        $activeRangeLabel = $activePresetLabels[$activePreset ?? request('preset', 'this_month')] ?? 'This Month';
        $activeFilterChips = array_values(array_filter([
            ['label' => 'Date', 'value' => $activeRangeLabel],
            ($selectedLineGroup ?? request('line_group')) ? ['label' => 'Group', 'value' => $selectedLineGroup ?? request('line_group')] : null,
            request('unit_line') ? ['label' => 'Line', 'value' => request('unit_line')] : null,
            request('shift') ? ['label' => 'Shift', 'value' => 'Shift ' . request('shift')] : null,
            request('process_prod') ? ['label' => 'Process', 'value' => request('process_prod')] : null,
            request('customer') ? ['label' => 'Customer', 'value' => request('customer')] : null,
            ($selectedIndustry ?? request('industry')) ? ['label' => 'Industry', 'value' => $industries[$selectedIndustry ?? request('industry')] ?? ($selectedIndustry ?? request('industry'))] : null,
            request('status') ? ['label' => 'Status', 'value' => ucwords(str_replace('_', ' ', request('status')))] : null,
            request('sisa_filter') ? ['label' => 'Sisa', 'value' => ucwords(str_replace('_', ' ', request('sisa_filter')))] : null,
            ($selectedNgCategory ?? request('ng_category')) ? ['label' => 'NG', 'value' => $selectedNgCategory ?? request('ng_category')] : null,
        ]));
        $activeFilterCount = count($activeFilterChips);
    @endphp

    <div x-data="{ drawerOpen: false }" @keydown.escape.window="drawerOpen = false" class="min-h-screen w-full bg-slate-100">
        {{-- Analytics Loading Overlay --}}
        <div id="analytics-loading-overlay" class="hidden fixed inset-0 bg-slate-900/30 backdrop-blur-[1px] flex items-center justify-center z-50 transition-opacity no-print">
            <div class="inline-flex items-center gap-2.5 px-4 py-3 rounded-xl bg-white shadow-2xl border border-slate-200 text-sm font-bold text-slate-800">
                <svg class="animate-spin h-5 w-5 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Loading analytics...</span>
            </div>
        </div>

        {{-- Constant-Height 1-Row Sticky Top Bar (zero auto-collapse, zero scroll flicker) --}}
        <header class="sticky top-0 z-30 bg-white border-b border-slate-200 shadow-sm no-print">
            <div class="w-full px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between gap-3">
                {{-- Left: Back to Filters + Title + Active Filter Chips --}}
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <a href="{{ route('second-process.report-analytics') }}"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-lg px-2.5 py-1.5 transition shrink-0"
                        title="Back to Filter Setup">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                        <span class="hidden sm:inline">Filters Setup</span>
                    </a>
                    <h1 class="font-bold text-sm sm:text-base text-slate-800 whitespace-nowrap shrink-0 hidden md:block">
                        Second Process Analytics
                    </h1>
                    <div class="h-4 w-px bg-slate-200 shrink-0 hidden md:block"></div>
                    <div class="flex items-center gap-1.5 overflow-x-auto min-w-0 py-0.5">
                        @foreach($activeFilterChips as $chip)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-700 whitespace-nowrap shrink-0">
                                <span class="text-slate-400 font-normal">{{ $chip['label'] }}:</span>
                                <span>{{ $chip['value'] }}</span>
                            </span>
                        @endforeach
                    </div>
                </div>

                {{-- Right: Edit Filters Drawer Button + Export CSV + Print --}}
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" @click="drawerOpen = true"
                        class="inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-1.5 px-3 rounded-lg text-xs shadow-sm transition whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                        <span>Filters ({{ $activeFilterCount }})</span>
                    </button>

                    {{-- Multi-Option CSV Export Dropdown --}}
                    <div class="relative hidden sm:block" x-data="{ openExport: false }">
                        <button type="button" @click="openExport = !openExport" @click.away="openExport = false"
                            class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-1.5 px-3 rounded-lg text-xs shadow-sm transition whitespace-nowrap">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            <span>Export CSV</span>
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openExport" x-cloak
                            class="absolute right-0 mt-1.5 w-64 bg-white rounded-lg shadow-xl border border-slate-200 py-1.5 z-40 text-xs text-slate-700">
                            <div class="px-3 py-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                                Report Summary
                            </div>
                            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv', 'material_type' => null]) }}"
                                class="flex items-center gap-2 px-3 py-2 hover:bg-slate-50 text-slate-800 transition">
                                <div>
                                    <div class="font-bold">Reports Summary CSV</div>
                                    <div class="text-[10px] text-slate-500">Output, OK, NG, Target, Yield</div>
                                </div>
                            </a>
                            <div class="px-3 py-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-t border-b border-slate-100 mt-1">
                                Materials Breakdown
                            </div>
                            <a href="{{ request()->fullUrlWithQuery(['export' => 'materials', 'material_type' => null]) }}"
                                class="flex items-center gap-2 px-3 py-2 hover:bg-slate-50 text-slate-800 transition">
                                <div>
                                    <div class="font-bold">All Materials CSV</div>
                                    <div class="text-[10px] text-slate-500">Parts &amp; Paints itemized rows</div>
                                </div>
                            </a>
                            <a href="{{ request()->fullUrlWithQuery(['export' => 'materials', 'material_type' => 'paint']) }}"
                                class="flex items-center gap-2 px-3 py-2 hover:bg-slate-50 text-slate-800 transition">
                                <div>
                                    <div class="font-bold">Paint &amp; Chemicals Only</div>
                                    <div class="text-[10px] text-slate-500">Viscosity, ratio, usage per 1k pcs</div>
                                </div>
                            </a>
                            <a href="{{ request()->fullUrlWithQuery(['export' => 'materials', 'material_type' => 'part']) }}"
                                class="flex items-center gap-2 px-3 py-2 hover:bg-slate-50 text-slate-800 transition">
                                <div>
                                    <div class="font-bold">Part / WIP Only</div>
                                    <div class="text-[10px] text-slate-500">Input WIP, part yield, line variance</div>
                                </div>
                            </a>
                        </div>
                    </div>

                    <button type="button" onclick="window.print()"
                        class="hidden sm:inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold py-1.5 px-3 rounded-lg text-xs border border-slate-300 transition whitespace-nowrap">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                        <span>Print</span>
                    </button>
                </div>
            </div>
        </header>

        {{-- Slide-Over Filter Drawer (right side, zero layout shift, Esc/backdrop close) --}}
        <div x-show="drawerOpen" x-cloak class="fixed inset-0 z-40 flex justify-end no-print" role="dialog" aria-modal="true" aria-label="Edit Report Filters">
            <div x-show="drawerOpen"
                x-transition:enter="transition-opacity ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="drawerOpen = false"
                class="fixed inset-0 bg-slate-900/40 backdrop-blur-[1px]"></div>

            <form id="analytics-filter-form" method="GET" action="{{ route('second-process.report-analytics') }}"
                onsubmit="showAnalyticsLoadingState()"
                x-show="drawerOpen"
                x-transition:enter="transition ease-out duration-200 transform"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-150 transform"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="relative w-full max-w-lg bg-white h-full shadow-2xl flex flex-col z-10">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between shrink-0">
                    <div>
                        <h2 class="text-base font-bold text-slate-800">Report Filters</h2>
                        <p class="text-xs text-slate-500">Adjust filters and click Apply to reload report</p>
                    </div>
                    <button type="button" @click="drawerOpen = false"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition"
                        aria-label="Close filters">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-5">
                    @include('second_process.partials._analytics_filter_fields', ['layout' => 'drawer'])
                </div>

                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50 flex items-center justify-between gap-3 shrink-0">
                    <a href="{{ route('second-process.report-analytics') }}"
                        class="text-xs font-semibold text-slate-600 hover:text-slate-900 px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 transition">
                        Reset
                    </a>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="drawerOpen = false"
                            class="text-xs font-semibold text-slate-600 hover:text-slate-900 px-3.5 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 transition">
                            Cancel
                        </button>
                        <button type="submit" id="analytics-submit-btn"
                            class="inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs px-5 py-2 rounded-lg shadow-sm transition">
                            <span>Apply Filters</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        {{-- Full-Width Report Body --}}
        <div class="w-full px-4 sm:px-6 lg:px-8 py-6 space-y-6">
            {{-- Summary KPI Cards --}}
            <div id="section-kpis" data-analytics-section="section-kpis" class="space-y-4 scroll-mt-20">
                <div>
                    <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider">Production & Quality Performance</h3>
                </div>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    {{-- Card 1: Total Reports --}}
                    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between break-inside-avoid">
                        <div>
                            <div class="text-xs font-bold text-gray-500 uppercase tracking-wide">Total Reports</div>
                            <div class="text-3xl font-bold text-gray-900 mt-1">{{ number_format($summary->total_reports) }}</div>
                            <div class="text-[11px] text-gray-400 mt-0.5 flex items-center gap-1.5">
                                <span>Submitted &amp; recorded</span>
                                <a href="{{ route('second-process-reports.index', array_filter([
                                    'preset' => $activePreset ?? request('preset'),
                                    'date_from' => $dateFrom ?? request('date_from'),
                                    'date_to' => $dateTo ?? request('date_to'),
                                    'unit_line' => request('unit_line'),
                                    'shift' => request('shift'),
                                    'process_prod' => request('process_prod'),
                                    'industry' => $selectedIndustry ?? request('industry'),
                                    'customer' => request('customer'),
                                    'status' => request('status'),
                                ], fn($v) => !is_null($v) && $v !== '')) }}" class="text-blue-600 hover:underline font-semibold no-print">
                                    Lihat di tabel &rarr;
                                </a>
                            </div>
                        </div>
                        <div class="p-3 bg-blue-50 text-blue-600 rounded-xl no-print">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        </div>
                    </div>

                    {{-- Card 2: Target vs Actual (Production Output) --}}
                    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between break-inside-avoid">
                        <div>
                            <div class="text-xs font-bold text-gray-500 uppercase tracking-wide">Production vs Target</div>
                            <div class="text-3xl font-bold text-blue-600 mt-1 flex items-baseline gap-2">
                                {{ number_format($summary->total_output) }}
                                @if($targetAchievementRate !== null)
                                    <span class="text-xs font-bold px-2 py-0.5 rounded-full {{ $targetAchievementRate >= 100 ? 'bg-emerald-100 text-emerald-800' : ($targetAchievementRate >= 85 ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') }}">
                                        {{ $targetAchievementRate }}% Plan
                                    </span>
                                @else
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-gray-100 text-gray-500">
                                        No Target Set
                                    </span>
                                @endif
                            </div>
                            <div class="text-[11px] text-gray-400 mt-0.5">
                                Target: <span class="font-semibold text-gray-600">{{ number_format($summary->total_target) }}</span> units
                            </div>
                        </div>
                        <div class="p-3 bg-blue-50 text-blue-600 rounded-xl no-print">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                        </div>
                    </div>

                    {{-- Card 3: Total OK & Yield Rate --}}
                    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between break-inside-avoid">
                        <div>
                            <div class="text-xs font-bold text-gray-500 uppercase tracking-wide">Total OK Qty</div>
                            <div class="text-3xl font-bold text-green-600 mt-1 flex items-baseline gap-2">
                                {{ number_format($summary->total_ok) }}
                                <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-green-100 text-green-800">
                                    {{ $yieldRate }}% Yield
                                </span>
                            </div>
                            <div class="text-[11px] text-gray-400 mt-0.5">Good quality output</div>
                        </div>
                        <div class="p-3 bg-green-50 text-green-600 rounded-xl no-print">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>

                    {{-- Card 4: Total NG & NG Rate --}}
                    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between break-inside-avoid">
                        <div>
                            <div class="text-xs font-bold text-gray-500 uppercase tracking-wide">Total NG & Rate</div>
                            <div class="text-3xl font-bold text-red-600 mt-1 flex items-baseline gap-2">
                                {{ number_format($summary->total_ng) }}
                                <span class="text-xs font-bold px-2 py-0.5 rounded-full {{ $avgNgRate >= 3 ? 'bg-red-100 text-red-800' : ($avgNgRate >= $targetNgRate ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-800') }}">
                                    {{ $avgNgRate }}%
                                </span>
                            </div>
                            <div class="text-[11px] text-gray-400 mt-0.5">Defect count (Target: &le;{{ $targetNgRate }}%)</div>
                        </div>
                        <div class="p-3 bg-red-50 text-red-600 rounded-xl no-print">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        </div>
                    </div>
                </div>

                {{-- Summary KPI Cards: Row 2 - Material Balance, Scrap & Loss Time --}}
                <div>
                    <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mt-2">Material Balance, Reconciliation & Availability</h3>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
                    {{-- Total Input WIP --}}
                    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between break-inside-avoid">
                        <div>
                            <div class="text-xs font-bold text-gray-500 uppercase tracking-wide">Total Input WIP</div>
                            <div class="text-2xl font-bold text-indigo-600 mt-1">{{ number_format($summary->total_input_wip) }}</div>
                            <div class="text-[11px] text-gray-400 mt-0.5">Raw WIP fed into line</div>
                        </div>
                        <div class="p-2.5 bg-indigo-50 text-indigo-600 rounded-xl no-print">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                        </div>
                    </div>

                    {{-- Total Repairan --}}
                    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between break-inside-avoid">
                        <div>
                            <div class="text-xs font-bold text-gray-500 uppercase tracking-wide">Total Repairan</div>
                            <div class="text-2xl font-bold text-purple-600 mt-1">{{ number_format($summary->total_repairan) }}</div>
                            <div class="text-[11px] text-gray-400 mt-0.5">Rework / repair fed</div>
                        </div>
                        <div class="p-2.5 bg-purple-50 text-purple-600 rounded-xl no-print">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        </div>
                    </div>

                    {{-- Total Scrap --}}
                    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between break-inside-avoid">
                        <div>
                            <div class="text-xs font-bold text-gray-500 uppercase tracking-wide">Total Scrap (Lebur)</div>
                            <div class="text-2xl font-bold text-rose-600 mt-1 flex items-baseline gap-1.5">
                                {{ number_format($summary->total_scrap) }}
                                <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-rose-100 text-rose-800">
                                    {{ $scrapRate }}%
                                </span>
                            </div>
                            <div class="text-[11px] text-gray-400 mt-0.5">Scrap / input ratio</div>
                        </div>
                        <div class="p-2.5 bg-rose-50 text-rose-600 rounded-xl no-print">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </div>
                    </div>

                    {{-- WIP Reconciliation / Variance --}}
                    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between break-inside-avoid">
                        <div>
                            <div class="text-xs font-bold text-gray-500 uppercase tracking-wide">WIP Reconciliation (Open Sisa)</div>
                            <div class="text-2xl font-bold mt-1 flex items-baseline gap-2">
                                @if($wipVariance === 0)
                                    <span class="text-emerald-600">0</span>
                                    <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">
                                        Balanced
                                    </span>
                                @elseif($wipVariance > 0)
                                    <span class="text-amber-600">+{{ number_format($wipVariance) }}</span>
                                    <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800" title="Sisa material belum terserap/diproses di shift lanjutan">
                                        Open Sisa
                                    </span>
                                @else
                                    <span class="text-rose-600">{{ number_format($wipVariance) }}</span>
                                    <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-rose-100 text-rose-800" title="Output exceeds fed WIP">
                                        Defisit
                                    </span>
                                @endif
                            </div>
                            <div class="text-[11px] text-gray-400 mt-0.5">
                                @if(($reconciledSisaTotal ?? 0) > 0)
                                    <span>{{ number_format($reconciledSisaTotal) }} pcs sisa telah tertutup</span>
                                @else
                                    <span>Sisa WIP yang belum diserap</span>
                                @endif
                            </div>
                        </div>
                        <div class="p-2.5 bg-gray-100 text-gray-600 rounded-xl no-print">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"></path></svg>
                        </div>
                    </div>

                    {{-- Total Downtime --}}
                    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between break-inside-avoid">
                        <div>
                            <div class="text-xs font-bold text-gray-500 uppercase tracking-wide">Total Downtime</div>
                            <div class="text-2xl font-bold text-slate-700 mt-1 flex items-baseline gap-1.5">
                                {{ number_format($totalDowntimeMinutes) }}<span class="text-sm font-bold text-slate-500">m</span>
                                <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">
                                    {{ $totalDowntimeHours }} hrs
                                </span>
                            </div>
                            <div class="text-[11px] text-gray-400 mt-0.5">Total recorded loss time</div>
                        </div>
                        <div class="p-2.5 bg-slate-100 text-slate-700 rounded-xl no-print">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Charts Row 1: Daily Production Trend & Daily NG Rate --}}
            <div id="section-daily-trends" data-analytics-section="section-daily-trends" class="grid grid-cols-1 lg:grid-cols-2 gap-6 scroll-mt-20">
                {{-- Chart 1: Daily Output Stacked --}}
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-bold text-gray-800 text-sm">Daily Production Volume (OK vs NG)</h3>
                        <span class="text-xs text-gray-400">Stacked Bar</span>
                    </div>
                    <div class="relative h-72">
                        <canvas id="chartDailyTrend"></canvas>
                    </div>
                </div>

                {{-- Chart 2: Daily NG Rate Trend --}}
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-bold text-gray-800 text-sm">Daily NG Rate Trend (%)</h3>
                        <span class="text-xs text-gray-400">Target Line: {{ $targetNgRate }}%</span>
                    </div>
                    <div class="relative h-72">
                        <canvas id="chartDailyNgRate"></canvas>
                    </div>
                </div>
            </div>

            {{-- Chart 2b: Output & Quality by Line Group (Full-Width Macro View) --}}
            <div id="section-line-group" data-analytics-section="section-line-group" class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm break-inside-avoid scroll-mt-20">
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-1 mb-4">
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Output &amp; Quality by Line Group</h3>
                        <p class="text-xs text-gray-400">Physical line families (Painting, Buffing, Packing, Assembly, Amplas)</p>
                    </div>
                    <span class="text-xs text-gray-400">Stacked Bar + NG Rate (%)</span>
                </div>
                <div class="relative h-72">
                    <canvas id="chartByLineGroup"></canvas>
                </div>
            </div>

            {{-- Charts Row 2: Output by Line & Top NG Categories (Pareto) --}}
            <div id="section-lines-pareto" data-analytics-section="section-lines-pareto" class="grid grid-cols-1 lg:grid-cols-2 gap-6 scroll-mt-20">
                {{-- Chart 3: Line Output Comparison --}}
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-bold text-gray-800 text-sm">Output & Quality by Line / Area</h3>
                        <span class="text-xs text-gray-400">Grouped Bar</span>
                    </div>
                    <div class="relative h-72">
                        <canvas id="chartByLine"></canvas>
                    </div>
                </div>

                {{-- Chart 4: NG Defects Pareto --}}
                <div id="top-ng-card" class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm scroll-mt-24">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="font-bold text-gray-800 text-sm">Top NG Defects (Pareto Analysis)</h3>
                                @if(!empty($selectedNgCategory))
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-700 border border-purple-200">
                                        {{ $selectedNgCategory }}
                                        <a href="{{ request()->fullUrlWithQuery(['ng_category' => null]) }}#top-ng-card" class="hover:text-purple-900 ml-0.5 font-bold leading-none" title="Clear category filter">&times;</a>
                                    </span>
                                @endif
                            </div>
                            <span class="text-xs text-gray-400">
                                @if(!empty($selectedNgCategory))
                                    Defect Qty &amp; Cumulative % for <strong>{{ $selectedNgCategory }}</strong>
                                @else
                                    Defect Qty &amp; Cumulative % across all categories
                                @endif
                            </span>
                        </div>
                        {{-- Category Filter Select on Card --}}
                        <div class="flex items-center gap-1.5 no-print">
                            <label for="pareto-ng-category" class="text-xs font-semibold text-gray-500 whitespace-nowrap">NG Category:</label>
                            <select id="pareto-ng-category" class="text-xs border-gray-300 rounded-lg py-1 px-2 focus:ring-purple-500 focus:border-purple-500 bg-white shadow-sm"
                                onchange="filterByNgCategory(this.value)">
                                <option value="">All Categories</option>
                                @foreach($ngCategories as $cat)
                                    <option value="{{ $cat }}" {{ ($selectedNgCategory ?? request('ng_category')) == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Category Breakdown Summary Badges --}}
                    @if(!empty($categoryBreakdown))
                        <div class="flex flex-wrap items-center gap-1.5 mb-3 no-print">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wide mr-0.5">Distribution:</span>
                            <a href="{{ request()->fullUrlWithQuery(['ng_category' => null]) }}"
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold transition {{ empty($selectedNgCategory) ? 'bg-gray-800 text-white shadow-sm' : 'bg-gray-100 hover:bg-gray-200 text-gray-700' }}"
                                title="Show all defect categories">
                                <span>All:</span>
                                <span>{{ number_format(array_sum(array_column($categoryBreakdown, 'qty'))) }}</span>
                            </a>
                            @foreach($categoryBreakdown as $catName => $catData)
                                <a href="{{ request()->fullUrlWithQuery(['ng_category' => $selectedNgCategory == $catName ? null : $catName]) }}"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold transition {{ $selectedNgCategory == $catName ? 'bg-purple-600 text-white shadow-sm ring-2 ring-purple-300' : 'bg-gray-100 hover:bg-gray-200 text-gray-700' }}"
                                    title="Filter by {{ $catName }}">
                                    <span>{{ $catName }}:</span>
                                    <span>{{ number_format($catData['qty']) }}</span>
                                    <span class="text-[10px] {{ $selectedNgCategory == $catName ? 'text-purple-200' : 'text-gray-400' }}">({{ $catData['percentage'] }}%)</span>
                                </a>
                            @endforeach
                        </div>
                    @endif

                    <div class="relative h-72">
                        <canvas id="chartTopNg"></canvas>
                    </div>
                </div>
            </div>

            {{-- Charts Row 3: Output by Shift & Downtime by Category --}}
            <div id="section-shift-downtime" data-analytics-section="section-shift-downtime" class="grid grid-cols-1 lg:grid-cols-2 gap-6 scroll-mt-20">
                {{-- Chart 5: Output by Shift --}}
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-bold text-gray-800 text-sm">Production Share by Shift</h3>
                        <span class="text-xs text-gray-400">Doughnut</span>
                    </div>
                    <div class="relative h-72 flex justify-center">
                        <canvas id="chartByShift"></canvas>
                    </div>
                </div>

                {{-- Chart 6: Downtime by Category --}}
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-bold text-gray-800 text-sm">Process Downtime (Loss Minutes)</h3>
                        <span class="text-xs text-gray-400">Horizontal Bar</span>
                    </div>
                    <div class="relative h-72">
                        <canvas id="chartDowntime"></canvas>
                    </div>
                </div>
            </div>

            {{-- Section 4: Top Production & Defect Parts Table (Dual Tab) --}}
            <div id="section-top-parts" data-analytics-section="section-top-parts" class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden break-inside-avoid scroll-mt-20" x-data="{ rankingTab: 'volume' }">
                <div class="p-5 border-b border-gray-200 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm" x-text="rankingTab === 'volume' ? 'Top Production Parts by Volume' : 'Top Defect / High-Risk Parts (Quality Alert)'"></h3>
                        <p class="text-xs text-gray-400 mt-0.5" x-text="rankingTab === 'volume' ? 'Ranked by total production volume in selected range' : 'Ranked by highest reject count (NG Qty) to prioritize corrective actions'"></p>
                    </div>
                    <div class="flex items-center bg-gray-100 p-1 rounded-lg border border-gray-200 no-print">
                        <button type="button" @click="rankingTab = 'volume'"
                            :class="rankingTab === 'volume' ? 'bg-white text-blue-600 font-bold shadow-sm' : 'text-gray-600 hover:text-gray-900 font-semibold'"
                            class="px-3 py-1 rounded-md text-xs transition flex items-center gap-1">
                            <span>Top Volume</span>
                        </button>
                        <button type="button" @click="rankingTab = 'defects'"
                            :class="rankingTab === 'defects' ? 'bg-white text-red-600 font-bold shadow-sm' : 'text-gray-600 hover:text-gray-900 font-semibold'"
                            class="px-3 py-1 rounded-md text-xs transition flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                            <span>Top Defects / High Risk</span>
                        </button>
                    </div>
                </div>

                {{-- Tab 1: Top by Volume Table --}}
                <div class="overflow-x-auto" x-show="rankingTab === 'volume'">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase">Rank</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase">Part Number</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase">Part Name</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase">Customer</th>
                                <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase">Total Output</th>
                                <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase">OK Qty</th>
                                <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase">NG Qty</th>
                                <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase">NG Rate</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse($topProductsRaw as $index => $prod)
                                @php
                                    $pNgRate = $prod->total_output > 0 ? round(($prod->total_ng / $prod->total_output) * 100, 2) : 0;
                                @endphp
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-5 py-3 text-sm font-bold text-gray-400">#{{ $index + 1 }}</td>
                                    <td class="px-5 py-3 text-sm font-bold text-blue-600">
                                        <a href="{{ route('second-process-reports.index', array_filter([
                                            'search' => $prod->part_number,
                                            'preset' => $activePreset ?? request('preset'),
                                            'date_from' => $dateFrom ?? request('date_from'),
                                            'date_to' => $dateTo ?? request('date_to'),
                                            'unit_line' => request('unit_line'),
                                            'shift' => request('shift'),
                                            'process_prod' => request('process_prod'),
                                            'industry' => $selectedIndustry ?? request('industry'),
                                            'customer' => $prod->customer ?: request('customer'),
                                            'status' => request('status'),
                                        ], fn($v) => !is_null($v) && $v !== '')) }}" class="hover:underline hover:text-blue-800 transition" title="Buka data laporan untuk part {{ $prod->part_number }} di tabel">
                                            {{ $prod->part_number }}
                                        </a>
                                    </td>
                                    <td class="px-5 py-3 text-sm text-gray-800">{{ $prod->part_name }}</td>
                                    <td class="px-5 py-3 text-sm text-gray-500">{{ $prod->customer }}</td>
                                    <td class="px-5 py-3 text-sm text-right font-semibold text-gray-900">{{ number_format($prod->total_output) }}</td>
                                    <td class="px-5 py-3 text-sm text-right font-bold text-green-600">{{ number_format($prod->total_ok) }}</td>
                                    <td class="px-5 py-3 text-sm text-right font-bold text-red-600">{{ number_format($prod->total_ng) }}</td>
                                    <td class="px-5 py-3 text-sm text-right font-bold {{ $pNgRate >= 3 ? 'text-red-500' : ($pNgRate >= $targetNgRate ? 'text-yellow-600' : 'text-green-600') }}">
                                        {{ $pNgRate }}%
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-8 text-center text-gray-400 text-sm">
                                        No production volume data found for the selected filter range.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Tab 2: Top by Defects Table --}}
                <div class="overflow-x-auto" x-show="rankingTab === 'defects'" style="display: none;">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-red-50/50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-bold text-red-700 uppercase">Rank</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase">Part Number</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase">Part Name</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase">Customer</th>
                                <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase">Total Output</th>
                                <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase">OK Qty</th>
                                <th class="px-5 py-3 text-right text-xs font-bold text-red-700 uppercase">Defects (NG)</th>
                                <th class="px-5 py-3 text-right text-xs font-bold text-red-700 uppercase">NG Rate (%)</th>
                                <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase">Scrap (Lebur)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse($topDefectProductsRaw as $idx => $defProd)
                                @php
                                    $dNgRate = $defProd->total_output > 0 ? round(($defProd->total_ng / $defProd->total_output) * 100, 2) : 0;
                                @endphp
                                <tr class="hover:bg-red-50/30 transition">
                                    <td class="px-5 py-3 text-sm font-bold text-red-500">#{{ $idx + 1 }}</td>
                                    <td class="px-5 py-3 text-sm font-bold text-blue-600">
                                        <a href="{{ route('second-process-reports.index', array_filter([
                                            'search' => $defProd->part_number,
                                            'preset' => $activePreset ?? request('preset'),
                                            'date_from' => $dateFrom ?? request('date_from'),
                                            'date_to' => $dateTo ?? request('date_to'),
                                            'unit_line' => request('unit_line'),
                                            'shift' => request('shift'),
                                            'process_prod' => request('process_prod'),
                                            'industry' => $selectedIndustry ?? request('industry'),
                                            'customer' => $defProd->customer ?: request('customer'),
                                            'status' => request('status'),
                                        ], fn($v) => !is_null($v) && $v !== '')) }}" class="hover:underline hover:text-blue-800 transition" title="Buka data laporan untuk part {{ $defProd->part_number }} di tabel">
                                            {{ $defProd->part_number }}
                                        </a>
                                    </td>
                                    <td class="px-5 py-3 text-sm text-gray-800">{{ $defProd->part_name }}</td>
                                    <td class="px-5 py-3 text-sm text-gray-500">{{ $defProd->customer }}</td>
                                    <td class="px-5 py-3 text-sm text-right text-gray-700 font-semibold">{{ number_format($defProd->total_output) }}</td>
                                    <td class="px-5 py-3 text-sm text-right text-green-600 font-semibold">{{ number_format($defProd->total_ok) }}</td>
                                    <td class="px-5 py-3 text-sm text-right font-semibold text-red-600">{{ number_format($defProd->total_ng) }}</td>
                                    <td class="px-5 py-3 text-sm text-right font-semibold {{ $dNgRate >= 3 ? 'text-red-600' : 'text-amber-600' }}">
                                        {{ $dNgRate }}%
                                    </td>
                                    <td class="px-5 py-3 text-sm text-right text-rose-600 font-bold">{{ number_format($defProd->total_scrap) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-5 py-8 text-center text-gray-400 text-sm">
                                        No quality defect records found for the selected filter range.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Section 5: Top Downtime Incidents & Countermeasures Table --}}
            <div id="section-downtime-incidents" data-analytics-section="section-downtime-incidents" class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden scroll-mt-20">
                <div class="p-5 border-b border-gray-200 flex justify-between items-center">
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Top Downtime Incidents & Countermeasures</h3>
                        <p class="text-xs text-gray-400 mt-0.5">Highest loss-time occurrences with registered solutions</p>
                    </div>
                    <span class="text-xs font-bold px-2.5 py-1 bg-slate-100 text-slate-700 rounded-full">
                        Total: {{ number_format($totalDowntimeMinutes) }} mins ({{ $totalDowntimeHours }} hrs)
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase">#</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase">Date & Line</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase">Part Information</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase">Category</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase">Problem (Masalah)</th>
                                <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase">Loss Time</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase">Countermeasure (Penanganan)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse($topTroubles as $idx => $trouble)
                                @php
                                    $cat = $trouble->category ?: ($trouble->penyebab ?: 'Other');
                                    $badgeColor = match(strtolower($cat)) {
                                        'mesin' => 'bg-amber-100 text-amber-800 border-amber-200',
                                        'man', 'manpower' => 'bg-blue-100 text-blue-800 border-blue-200',
                                        'material', 'part' => 'bg-purple-100 text-purple-800 border-purple-200',
                                        'metode', 'method' => 'bg-cyan-100 text-cyan-800 border-cyan-200',
                                        default => 'bg-gray-100 text-gray-800 border-gray-200'
                                    };
                                @endphp
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-5 py-3 text-sm font-bold text-gray-400">#{{ $idx + 1 }}</td>
                                    <td class="px-5 py-3 text-sm text-gray-800 whitespace-nowrap">
                                        @if($trouble->report)
                                            <div class="font-semibold">{{ \Carbon\Carbon::parse($trouble->report->date)->format('d M Y') }}</div>
                                            <div class="text-xs text-gray-500">{{ $trouble->report->unit_line }} (Shift {{ $trouble->report->shift }})</div>
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-sm">
                                        @if($trouble->report)
                                            <div class="font-bold text-blue-600">{{ $trouble->report->part_number }}</div>
                                            <div class="text-xs text-gray-600 truncate max-w-xs">{{ $trouble->report->part_name }}</div>
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-sm whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold border {{ $badgeColor }}">
                                            {{ $cat }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-sm font-medium text-gray-900 max-w-xs break-words">
                                        {{ $trouble->masalah ?: ($trouble->penyebab ?: '-') }}
                                    </td>
                                    <td class="px-5 py-3 text-sm text-right font-semibold text-red-600 whitespace-nowrap">
                                        {{ $trouble->loss_time_minutes ?? 0 }} <span class="text-xs font-normal text-gray-500">mins</span>
                                    </td>
                                    <td class="px-5 py-3 text-sm text-gray-700 max-w-md break-words">
                                        {{ $trouble->penanganan ?: '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-8 text-center text-gray-400 text-sm">
                                        No downtime incidents recorded for the selected filter range.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            
            {{-- Section 6: Materials Consumption & Efficiency Analytics --}}
            <div id="section-materials" data-analytics-section="section-materials" class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden break-inside-avoid scroll-mt-20">
                <div class="p-5 border-b border-gray-200 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm flex items-center gap-2">
                            <span>Materials Consumption &amp; Efficiency Analytics</span>
                            <span class="text-[10px] bg-indigo-50 text-indigo-700 font-bold px-2 py-0.5 rounded border border-indigo-200">Chemicals &amp; WIP</span>
                        </h3>
                        <p class="text-xs text-gray-400 mt-0.5">Summary of paint/chemical consumables and component part utilization across filtered reports</p>
                    </div>
                    <div class="flex items-center gap-2 no-print">
                        <a href="{{ request()->fullUrlWithQuery(['export' => 'materials', 'material_type' => 'paint']) }}"
                            class="text-xs text-purple-700 bg-purple-50 hover:bg-purple-100 border border-purple-200 font-bold py-1 px-2.5 rounded-lg transition inline-flex items-center gap-1.5 shadow-xs">
                            <svg class="w-3.5 h-3.5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            <span>Export Paint CSV</span>
                        </a>
                        <a href="{{ request()->fullUrlWithQuery(['export' => 'materials', 'material_type' => 'part']) }}"
                            class="text-xs text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 font-bold py-1 px-2.5 rounded-lg transition inline-flex items-center gap-1.5 shadow-xs">
                            <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            <span>Export Parts CSV</span>
                        </a>
                    </div>
                </div>

                <div class="p-5 grid grid-cols-1 lg:grid-cols-2 gap-6 bg-gray-50/40">
                    {{-- Left Card: Paint & Chemical Consumables --}}
                    <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-xs flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between border-b pb-3 mb-4">
                                <h4 class="font-bold text-gray-800 text-xs uppercase tracking-wider flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-purple-500 inline-block"></span>
                                    <span>Paint & Chemicals Usage</span>
                                </h4>
                                <span class="text-[11px] font-semibold text-gray-500">
                                    Process: Painting ({{ number_format($totalOkInPainting) }} Pcs OK)
                                </span>
                            </div>

                            {{-- Paint Stat KPIs --}}
                            <div class="grid grid-cols-2 gap-3 mb-4">
                                <div class="bg-purple-50/60 border border-purple-100 rounded-lg p-3">
                                    <div class="text-[11px] font-semibold text-purple-700">Total Paint Consumed</div>
                                    <div class="text-xl font-bold text-purple-900 mt-1">
                                        {{ number_format($totalPaintQty, 2) }} <span class="text-xs font-normal text-purple-600">Qty</span>
                                    </div>
                                </div>
                                <div class="bg-indigo-50/60 border border-indigo-100 rounded-lg p-3">
                                    <div class="text-[11px] font-semibold text-indigo-700">Specific Usage Index</div>
                                    <div class="text-xl font-bold text-indigo-900 mt-1">
                                        {{ $paintIndexPer1000 > 0 ? number_format($paintIndexPer1000, 2) : '-' }}
                                        <span class="text-xs font-normal text-indigo-600">Qty / 1k OK</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Top Paint Items Table --}}
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-3 py-2 text-left font-bold text-gray-500 uppercase">Item Paint</th>
                                            <th class="px-2 py-2 text-center font-bold text-gray-500 uppercase">UOM</th>
                                            <th class="px-2 py-2 text-center font-bold text-gray-500 uppercase">Batches</th>
                                            <th class="px-3 py-2 text-right font-bold text-gray-500 uppercase">Total Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        @forelse($topPaints as $paint)
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3 py-2 font-semibold text-gray-800">{{ $paint->item_name }}</td>
                                                <td class="px-2 py-2 text-center text-gray-500 font-mono">{{ $paint->uom ?: '-' }}</td>
                                                <td class="px-2 py-2 text-center text-gray-600 font-mono">{{ $paint->reports_count }}</td>
                                                <td class="px-3 py-2 text-right font-bold text-purple-900 font-mono">{{ number_format($paint->total_qty, 2) }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="px-3 py-6 text-center text-gray-400">
                                                    No paint materials recorded in this period.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- Right Card: Component Parts & WIP Reconciliation --}}
                    <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-xs flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between border-b pb-3 mb-4">
                                <h4 class="font-bold text-gray-800 text-xs uppercase tracking-wider flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-blue-500 inline-block"></span>
                                    <span>Component Parts & WIP Breakdown</span>
                                </h4>
                                <span class="text-[11px] font-semibold text-gray-500">
                                    Total Input: {{ number_format($totalInput) }} Pcs
                                </span>
                            </div>

                            {{-- Part Stat KPIs --}}
                            <div class="grid grid-cols-2 gap-3 mb-4">
                                <div class="bg-blue-50/60 border border-blue-100 rounded-lg p-3">
                                    <div class="text-[11px] font-semibold text-blue-700">Part Yield Rate</div>
                                    <div class="text-xl font-bold text-blue-900 mt-1">
                                        {{ $yieldRate }}%
                                    </div>
                                </div>
                                <div class="bg-amber-50/60 border border-amber-100 rounded-lg p-3">
                                    <div class="text-[11px] font-semibold text-amber-700">WIP Line Variance</div>
                                    <div class="text-xl font-bold {{ $wipVariance == 0 ? 'text-green-700' : 'text-amber-900' }} mt-1">
                                        {{ $wipVariance > 0 ? '+' . number_format($wipVariance) : number_format($wipVariance) }}
                                        <span class="text-xs font-normal text-gray-500">Pcs</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Top Part Items Table --}}
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-3 py-2 text-left font-bold text-gray-500 uppercase">Part / WIP Item</th>
                                            <th class="px-2 py-2 text-center font-bold text-gray-500 uppercase">UOM</th>
                                            <th class="px-2 py-2 text-center font-bold text-gray-500 uppercase">Reports</th>
                                            <th class="px-3 py-2 text-right font-bold text-gray-500 uppercase">Total Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        @forelse($topParts as $part)
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3 py-2 font-semibold text-gray-800">{{ $part->item_name }}</td>
                                                <td class="px-2 py-2 text-center text-gray-500 font-mono">{{ $part->uom ?: 'Pcs' }}</td>
                                                <td class="px-2 py-2 text-center text-gray-600 font-mono">{{ $part->reports_count }}</td>
                                                <td class="px-3 py-2 text-right font-bold text-blue-900 font-mono">{{ number_format($part->total_qty) }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="px-3 py-6 text-center text-gray-400">
                                                    No part materials recorded in this period.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- Chart JS & Filter Initialization --}}
    <script>
        function showAnalyticsLoadingState() {
            const overlay = document.getElementById('analytics-loading-overlay');
            if (overlay) overlay.classList.remove('hidden');
            const btn = document.getElementById('analytics-submit-btn');
            if (btn) {
                btn.disabled = true;
                btn.classList.add('opacity-75', 'cursor-not-allowed');
            }
        }

        function selectAnalyticsPreset(preset) {
            const presetInput = document.getElementById('analytics-preset-input');
            const customDates = document.getElementById('analytics-custom-dates');
            const fromInput = document.getElementById('analytics-date-from');
            const toInput = document.getElementById('analytics-date-to');

            if (presetInput) {
                presetInput.value = preset;
            }

            const activeClasses = ['bg-blue-600', 'text-white', 'border-blue-600', 'shadow-sm'];
            const inactiveClasses = ['bg-slate-50', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-100'];

            document.querySelectorAll('[data-preset]').forEach((btn) => {
                const isActive = btn.getAttribute('data-preset') === preset;
                if (isActive) {
                    btn.classList.remove(...inactiveClasses);
                    btn.classList.add(...activeClasses);
                } else {
                    btn.classList.remove(...activeClasses);
                    btn.classList.add(...inactiveClasses);
                }
            });

            if (customDates) {
                if (preset === 'custom') {
                    customDates.classList.remove('hidden');
                    customDates.classList.add('flex');
                    if (fromInput && !fromInput.value) {
                        fromInput.focus();
                    }
                } else {
                    customDates.classList.add('hidden');
                    customDates.classList.remove('flex');
                    if (fromInput) fromInput.value = '';
                    if (toInput) toInput.value = '';
                }
            }
        }

        function filterByNgCategory(val) {
            let catInput = document.querySelector('#analytics-filter-form input[name="ng_category"]');
            if (!catInput) {
                const form = document.getElementById('analytics-filter-form');
                if (form) {
                    catInput = document.createElement('input');
                    catInput.type = 'hidden';
                    catInput.name = 'ng_category';
                    form.appendChild(catInput);
                }
            }
            if (catInput) {
                catInput.value = val;
            }
            const form = document.getElementById('analytics-filter-form');
            if (form) {
                showAnalyticsLoadingState();
                form.action = "{{ route('second-process.report-analytics') }}";
                form.submit();
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            if (typeof window.Chart === 'undefined') {
                console.error('Chart.js is not loaded');
                return;
            }

            const dailyTrendData = @json($dailyTrend);
            const byLineGroupData = @json($byLineGroup);
            const byLineData = @json($byLine);
            const topNgData = @json($topNg);
            const byShiftData = @json($byShift);
            const downtimeData = @json($downtime);

            // Chart 1: Daily Production Stacked Bar
            new window.Chart(document.getElementById('chartDailyTrend'), {
                type: 'bar',
                data: {
                    labels: dailyTrendData.labels,
                    datasets: [
                        {
                            label: 'OK Qty',
                            data: dailyTrendData.ok,
                            backgroundColor: '#22c55e',
                            borderRadius: 4,
                        },
                        {
                            label: 'NG Qty',
                            data: dailyTrendData.ng,
                            backgroundColor: '#ef4444',
                            borderRadius: 4,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { stacked: true },
                        y: { stacked: true, beginAtZero: true }
                    },
                    plugins: {
                        legend: { position: 'top' }
                    }
                }
            });

            const targetNgRate = {{ $targetNgRate }};

            // Chart 2: Daily NG Rate Line
            new window.Chart(document.getElementById('chartDailyNgRate'), {
                type: 'line',
                data: {
                    labels: dailyTrendData.labels,
                    datasets: [
                        {
                            label: 'NG Rate (%)',
                            data: dailyTrendData.ng_rate,
                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.1)',
                            fill: true,
                            tension: 0.3,
                            pointRadius: 4,
                            pointBackgroundColor: '#ef4444'
                        },
                        {
                            label: 'Target Limit (' + targetNgRate + '%)',
                            data: new Array(dailyTrendData.labels.length).fill(targetNgRate),
                            borderColor: '#f59e0b',
                            borderDash: [5, 5],
                            pointRadius: 0,
                            fill: false
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true, ticks: { callback: v => v + '%' } }
                    },
                    plugins: {
                        legend: { position: 'top' }
                    }
                }
            });

            // Chart 2b: Output & Quality by Line Group
            new window.Chart(document.getElementById('chartByLineGroup'), {
                type: 'bar',
                data: {
                    labels: byLineGroupData.labels.length ? byLineGroupData.labels : ['No Data'],
                    datasets: [
                        {
                            type: 'line',
                            label: 'NG Rate (%)',
                            data: byLineGroupData.ng_rate.length ? byLineGroupData.ng_rate : [0],
                            borderColor: '#f59e0b',
                            backgroundColor: 'rgba(245, 158, 11, 0.1)',
                            yAxisID: 'y1',
                            tension: 0.2,
                            pointRadius: 4,
                            pointBackgroundColor: '#f59e0b',
                            order: 0
                        },
                        {
                            type: 'bar',
                            label: 'OK Qty',
                            data: byLineGroupData.ok.length ? byLineGroupData.ok : [0],
                            backgroundColor: '#10b981',
                            borderRadius: 4,
                            stack: 'lineGroupQty',
                            yAxisID: 'y',
                            order: 1
                        },
                        {
                            type: 'bar',
                            label: 'NG Qty',
                            data: byLineGroupData.ng.length ? byLineGroupData.ng : [0],
                            backgroundColor: '#ef4444',
                            borderRadius: 4,
                            stack: 'lineGroupQty',
                            yAxisID: 'y',
                            order: 1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { stacked: true },
                        y: {
                            type: 'linear',
                            position: 'left',
                            stacked: true,
                            beginAtZero: true,
                            title: { display: true, text: 'Qty (Pcs)' }
                        },
                        y1: {
                            type: 'linear',
                            position: 'right',
                            beginAtZero: true,
                            grid: { drawOnChartArea: false },
                            ticks: { callback: v => v + '%' },
                            title: { display: true, text: 'NG Rate (%)' }
                        }
                    },
                    plugins: {
                        legend: { position: 'top' }
                    }
                }
            });

            // Chart 3: Line Output Comparison
            new window.Chart(document.getElementById('chartByLine'), {
                type: 'bar',
                data: {
                    labels: byLineData.labels,
                    datasets: [
                        {
                            label: 'OK Qty',
                            data: byLineData.ok,
                            backgroundColor: '#3b82f6',
                            borderRadius: 4,
                        },
                        {
                            label: 'NG Qty',
                            data: byLineData.ng,
                            backgroundColor: '#f97316',
                            borderRadius: 4,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true }
                    },
                    plugins: {
                        legend: { position: 'top' }
                    }
                }
            });

            // Chart 4: Top NG Defects Pareto (Bar + Cumulative Line)
            new window.Chart(document.getElementById('chartTopNg'), {
                type: 'bar',
                data: {
                    labels: topNgData.labels.length ? topNgData.labels : ['No Defects'],
                    datasets: [
                        {
                            type: 'line',
                            label: 'Cumulative %',
                            data: topNgData.cumulative_pct.length ? topNgData.cumulative_pct : [0],
                            borderColor: '#8b5cf6',
                            backgroundColor: 'transparent',
                            yAxisID: 'y1',
                            tension: 0.2,
                            pointRadius: 4
                        },
                        {
                            type: 'bar',
                            label: 'Defect Qty',
                            data: topNgData.values.length ? topNgData.values : [0],
                            backgroundColor: '#ec4899',
                            borderRadius: 4,
                            yAxisID: 'y'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            type: 'linear',
                            position: 'left',
                            beginAtZero: true,
                            title: { display: true, text: 'Defect Qty' }
                        },
                        y1: {
                            type: 'linear',
                            position: 'right',
                            beginAtZero: true,
                            max: 100,
                            grid: { drawOnChartArea: false },
                            ticks: { callback: v => v + '%' },
                            title: { display: true, text: 'Cumulative %' }
                        }
                    },
                    plugins: {
                        legend: { position: 'top' }
                    }
                }
            });

            // Chart 5: Output by Shift Doughnut
            new window.Chart(document.getElementById('chartByShift'), {
                type: 'doughnut',
                data: {
                    labels: byShiftData.labels.length ? byShiftData.labels : ['Shift 1', 'Shift 2', 'Shift 3'],
                    datasets: [{
                        data: byShiftData.output.length ? byShiftData.output : [0, 0, 0],
                        backgroundColor: ['#3b82f6', '#10b981', '#f59e0b'],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });

            // Chart 6: Downtime by Category Horizontal Bar
            new window.Chart(document.getElementById('chartDowntime'), {
                type: 'bar',
                data: {
                    labels: downtimeData.labels.length ? downtimeData.labels : ['No Downtime'],
                    datasets: [{
                        label: 'Downtime (Minutes)',
                        data: downtimeData.minutes.length ? downtimeData.minutes : [0],
                        backgroundColor: '#64748b',
                        borderRadius: 4
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { beginAtZero: true, title: { display: true, text: 'Minutes' } }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        });
    </script>
</x-dashboard-layout>
