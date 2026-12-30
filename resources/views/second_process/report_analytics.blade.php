<x-dashboard-layout>
    <style>
        @media print {
            .no-print { display: none !important; }
            .print-tab-panel { display: block !important; margin-bottom: 1.5rem; }
            .print-section-title { display: block !important; }
            body { background: white !important; font-size: 11px; }
            .shadow-sm, .shadow, .shadow-md, .shadow-xl { box-shadow: none !important; }
            .border { border-color: #cbd5e1 !important; }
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
            request('sisa_filter') ? ['label' => 'WIP', 'value' => ucwords(str_replace('_', ' ', request('sisa_filter')))] : null,
            ($selectedNgCategory ?? request('ng_category')) ? ['label' => 'NG', 'value' => $selectedNgCategory ?? request('ng_category')] : null,
        ]));
        $activeFilterCount = count($activeFilterChips);
    @endphp

    <div
        x-data="{
            drawerOpen: false,
            activeTab: '{{ !empty($selectedNgCategory) ? 'quality' : 'overview' }}',
            switchTab(tab) {
                this.activeTab = tab;
                this.$nextTick(() => {
                    if (typeof window.ensureAnalyticsTabCharts === 'function') {
                        window.ensureAnalyticsTabCharts(tab);
                    }
                });
            }
        }"
        @keydown.escape.window="drawerOpen = false"
        class="min-h-screen w-full bg-slate-100">

        {{-- Loading Overlay --}}
        <div id="analytics-loading-overlay" class="hidden fixed inset-0 bg-slate-900/30 flex items-center justify-center z-50 no-print">
            <div class="inline-flex items-center gap-2.5 px-4 py-3 rounded-xl bg-white shadow-xl border border-slate-200 text-sm font-semibold text-slate-800">
                <svg class="animate-spin h-4 w-4 text-slate-700" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Loading report...</span>
            </div>
        </div>

        {{-- Constant-Height 1-Row Sticky Top Bar --}}
        <header class="sticky top-0 z-30 bg-white border-b border-slate-200 shadow-sm no-print">
            <div class="w-full px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <a href="{{ route('second-process.report-analytics') }}"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-lg px-2.5 py-1.5 transition shrink-0"
                        title="Back to Filter Setup">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                        <span class="hidden sm:inline">Filters Setup</span>
                    </a>
                    <h1 class="font-bold text-sm text-slate-900 whitespace-nowrap shrink-0 hidden md:block">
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

                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" @click="drawerOpen = true"
                        class="inline-flex items-center gap-1.5 bg-slate-900 hover:bg-slate-800 text-white font-semibold py-1.5 px-3 rounded-lg text-xs shadow-sm transition whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                        <span>Filters ({{ $activeFilterCount }})</span>
                    </button>

                    {{-- Export CSV Dropdown --}}
                    <div class="relative hidden sm:block" x-data="{ openExport: false }">
                        <button type="button" @click="openExport = !openExport" @click.away="openExport = false"
                            class="inline-flex items-center gap-1.5 bg-white hover:bg-slate-50 text-slate-700 font-semibold py-1.5 px-3 rounded-lg text-xs border border-slate-300 transition whitespace-nowrap">
                            <span>Export CSV</span>
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openExport" x-cloak
                            class="absolute right-0 mt-1.5 w-60 bg-white rounded-lg shadow-xl border border-slate-200 py-1 z-40 text-xs text-slate-700">
                            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv', 'material_type' => null]) }}"
                                class="block px-3 py-2 hover:bg-slate-50 text-slate-800 font-semibold">
                                Reports Summary CSV
                            </a>
                            <div class="border-t border-slate-100 my-1"></div>
                            <a href="{{ request()->fullUrlWithQuery(['export' => 'materials', 'material_type' => null]) }}"
                                class="block px-3 py-2 hover:bg-slate-50 text-slate-700">
                                All Materials CSV
                            </a>
                            <a href="{{ request()->fullUrlWithQuery(['export' => 'materials', 'material_type' => 'paint']) }}"
                                class="block px-3 py-2 hover:bg-slate-50 text-slate-700">
                                Paint &amp; Chemicals CSV
                            </a>
                            <a href="{{ request()->fullUrlWithQuery(['export' => 'materials', 'material_type' => 'part']) }}"
                                class="block px-3 py-2 hover:bg-slate-50 text-slate-700">
                                Parts / WIP CSV
                            </a>
                        </div>
                    </div>

                    <button type="button" onclick="window.print()"
                        class="hidden sm:inline-flex items-center gap-1.5 bg-white hover:bg-slate-50 text-slate-700 font-semibold py-1.5 px-3 rounded-lg text-xs border border-slate-300 transition whitespace-nowrap">
                        <span>Print</span>
                    </button>
                </div>
            </div>
        </header>

        {{-- Slide-Over Filter Drawer --}}
        <div x-show="drawerOpen" x-cloak class="fixed inset-0 z-40 flex justify-end no-print" role="dialog" aria-modal="true" aria-label="Edit Report Filters">
            <div x-show="drawerOpen"
                x-transition:enter="transition-opacity ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="drawerOpen = false"
                class="fixed inset-0 bg-slate-900/40"></div>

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
                    <h2 class="text-base font-bold text-slate-900">Report Filters</h2>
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
                            class="bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs px-5 py-2 rounded-lg shadow-sm transition">
                            Apply Filters
                        </button>
                    </div>
                </div>
            </form>
        </div>

        {{-- Full-Width Report Content --}}
        <div class="w-full px-4 sm:px-6 lg:px-8 py-5 space-y-5">
            {{-- Print-only title --}}
            <div class="hidden print:block border-b border-slate-300 pb-2 mb-3">
                <h1 class="text-lg font-bold text-slate-900">Second Process Analytics Report</h1>
                <p class="text-xs text-slate-600">
                    @foreach($activeFilterChips as $idx => $chip)
                        {{ $idx > 0 ? ' | ' : '' }}{{ $chip['label'] }}: {{ $chip['value'] }}
                    @endforeach
                </p>
            </div>

            @if((int) ($summary->total_reports ?? 0) === 0)
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-12 text-center">
                    <h2 class="text-base font-bold text-slate-800">No reports match the selected filters</h2>
                    <p class="text-sm text-slate-500 mt-1">Adjust the date range or clear one or more filters to view analytics.</p>
                    <div class="mt-5 flex items-center justify-center gap-2 no-print">
                        <button type="button" @click="drawerOpen = true"
                            class="bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs px-4 py-2 rounded-lg transition">
                            Edit Filters
                        </button>
                        <a href="{{ route('second-process.report-analytics') }}"
                            class="bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs px-4 py-2 rounded-lg border border-slate-300 transition">
                            Reset Filters
                        </a>
                    </div>
                </div>
            @else
                {{-- Calm 5-KPI Summary Strip --}}
                @include('second_process.partials.analytics._kpi_strip')

                {{-- Segmented Tab Navigation --}}
                <nav class="flex items-center gap-1 border-b border-slate-200 no-print" aria-label="Analytics sections">
                    <button type="button" @click="switchTab('overview')"
                        :class="activeTab === 'overview' ? 'border-slate-900 text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                        class="px-4 py-2.5 text-sm font-semibold border-b-2 transition whitespace-nowrap">
                        Overview
                    </button>
                    <button type="button" @click="switchTab('quality')"
                        :class="activeTab === 'quality' ? 'border-slate-900 text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                        class="px-4 py-2.5 text-sm font-semibold border-b-2 transition whitespace-nowrap">
                        Quality &amp; Parts
                    </button>
                    <button type="button" @click="switchTab('downtime')"
                        :class="activeTab === 'downtime' ? 'border-slate-900 text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                        class="px-4 py-2.5 text-sm font-semibold border-b-2 transition whitespace-nowrap">
                        Downtime &amp; Materials
                    </button>
                </nav>

                {{-- Tab Panels (all auto-expand on Print) --}}
                <section x-show="activeTab === 'overview'" class="print-tab-panel">
                    <h2 class="hidden print-section-title text-sm font-bold text-slate-800 uppercase tracking-wide mb-3">Overview</h2>
                    @include('second_process.partials.analytics._tab_overview')
                </section>

                <section x-show="activeTab === 'quality'" x-cloak class="print-tab-panel">
                    <h2 class="hidden print-section-title text-sm font-bold text-slate-800 uppercase tracking-wide mb-3">Quality &amp; Parts</h2>
                    @include('second_process.partials.analytics._tab_quality')
                </section>

                <section x-show="activeTab === 'downtime'" x-cloak class="print-tab-panel">
                    <h2 class="hidden print-section-title text-sm font-bold text-slate-800 uppercase tracking-wide mb-3">Downtime &amp; Materials</h2>
                    @include('second_process.partials.analytics._tab_downtime_materials')
                </section>
            @endif
        </div>
    </div>

    @include('second_process.partials.analytics._charts_script')
</x-dashboard-layout>
