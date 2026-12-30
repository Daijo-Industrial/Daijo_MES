<x-dashboard-layout>
    @php
        $hasSelectedMachine = filled(request('machine_name'));
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="font-bold text-lg text-slate-900 leading-tight">
                    @if ($hasSelectedMachine)
                        <a href="{{ route('djoni.dashboard', ($selectedPlant ?? 'ALL') !== 'ALL' ? ['plant' => $selectedPlant] : []) }}" data-loading-link class="hover:text-slate-700 transition">
                            Production Dashboard
                        </a>
                    @else
                        Production Dashboard
                    @endif
                </h2>
                <span class="text-xs font-medium text-slate-500 border-l border-slate-200 pl-3">
                    Daily Production &middot; {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}
                </span>
            </div>

            @if ($hasSelectedMachine)
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('djoni.dashboard.machine-status') }}"
                       class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-md transition"
                       title="Open dedicated no-scroll machine status screen">
                        <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <span>Machine Status Screen</span>
                    </a>

                    <a href="{{ route('master-machine.index') }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-md transition"
                       title="Kelola daftar mesin yang ditampilkan di dashboard">
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Manage Machines</span>
                    </a>

                    <button type="button" id="showLongMouldModal"
                            data-date="{{ $selectedDate }}"
                            data-machine="{{ request('machine_name') }}"
                            data-plant="{{ $selectedPlant ?? 'ALL' }}"
                            data-url="{{ route('production-dashboard.alerts.long-moulds') }}"
                            class="{{ ($longMouldCount ?? 0) > 0 ? 'bg-rose-600 hover:bg-rose-700 text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-600 border border-slate-200' }} px-2.5 py-1 rounded-md inline-flex items-center gap-1.5 text-xs font-semibold shadow-sm transition">
                        <span>Mould Change &gt; 20m</span>
                        <span class="{{ ($longMouldCount ?? 0) > 0 ? 'bg-white text-rose-700 font-bold' : 'bg-slate-200 text-slate-600 font-semibold' }} px-1.5 py-0.5 rounded-full text-[11px] leading-none">{{ $longMouldCount ?? 0 }}</span>
                    </button>

                    <button type="button" id="showZeroActualModal"
                            data-date="{{ $selectedDate }}"
                            data-machine="{{ request('machine_name') }}"
                            data-plant="{{ $selectedPlant ?? 'ALL' }}"
                            data-url="{{ route('production-dashboard.alerts.zero-actuals') }}"
                            class="{{ ($zeroActualCount ?? 0) > 0 ? 'bg-amber-600 hover:bg-amber-700 text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-600 border border-slate-200' }} px-2.5 py-1 rounded-md inline-flex items-center gap-1.5 text-xs font-semibold shadow-sm transition">
                        <span>Actual Produksi 0</span>
                        <span class="{{ ($zeroActualCount ?? 0) > 0 ? 'bg-white text-amber-700 font-bold' : 'bg-slate-200 text-slate-600 font-semibold' }} px-1.5 py-0.5 rounded-full text-[11px] leading-none">{{ $zeroActualCount ?? 0 }}</span>
                    </button>
                </div>
            @endif
        </div>
    </x-slot>

    <!-- Full-Viewport Loading Overlay -->
    <div id="dashboardLoadingOverlay"
         class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-900/35 backdrop-blur-[1px]">
        <div class="bg-white border border-slate-200 rounded-lg shadow-xl px-5 py-3.5 flex items-center gap-3">
            <svg class="animate-spin h-5 w-5 text-slate-800" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="text-sm font-semibold text-slate-800">Loading machine production data...</span>
        </div>
    </div>

    <div class="py-5 sm:py-6">
        <div class="w-full px-3 sm:px-5 lg:px-6">
            @if (! $hasSelectedMachine)
                <div x-data="{ selectedPlant: @js($selectedPlant ?? 'ALL'), plantCounts: @js($plantAlertCounts ?? ['ALL' => ['long_mould' => 0, 'zero_actual' => 0]]) }"
                     class="bg-white shadow-sm border border-slate-200 rounded-xl p-4 sm:p-6 space-y-5">
                    <!-- Top Action & Alert Toolbar (Initial Launcher Mode) -->
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-200">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('djoni.dashboard.machine-status') }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-slate-800 hover:bg-slate-900 rounded-md transition"
                               title="Open dedicated no-scroll machine status screen">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                                <span>Machine Status Screen</span>
                            </a>

                            <a href="{{ route('master-machine.index') }}" target="_blank"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-md transition"
                               title="Kelola daftar mesin yang ditampilkan di dashboard">
                                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>Manage Machines</span>
                            </a>

                            <div class="flex items-center gap-1.5 pl-1 border-l border-slate-200">
                                <label for="launcher_plant_filter" class="text-xs font-semibold text-slate-500">Plant:</label>
                                <select id="launcher_plant_filter"
                                        x-model="selectedPlant"
                                        @change="$dispatch('plant-changed', selectedPlant)"
                                        class="text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-md px-2.5 py-1.5 focus:border-slate-800 focus:ring-slate-800">
                                    <option value="ALL">All Plants</option>
                                    @foreach ($plants ?? [] as $plantOption)
                                        <option value="{{ $plantOption }}">{{ $plantOption }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="showLongMouldModal"
                                    data-date="{{ $selectedDate }}"
                                    :data-plant="selectedPlant"
                                    data-url="{{ route('production-dashboard.alerts.long-moulds') }}"
                                    :class="(plantCounts[selectedPlant]?.long_mould ?? 0) > 0 ? 'bg-rose-600 hover:bg-rose-700 text-white shadow-sm' : 'bg-slate-200 hover:bg-slate-300 text-slate-600'"
                                    class="px-3.5 py-1.5 rounded-md flex items-center gap-2 text-xs font-semibold transition">
                                <span>Mould Change &gt; 20m</span>
                                <span :class="(plantCounts[selectedPlant]?.long_mould ?? 0) > 0 ? 'bg-white text-rose-700 font-bold' : 'bg-slate-300 text-slate-600 font-semibold'"
                                      class="px-1.5 py-0.5 rounded-full text-[11px]"
                                      x-text="plantCounts[selectedPlant]?.long_mould ?? 0">{{ $longMouldCount ?? 0 }}</span>
                            </button>

                            <button type="button" id="showZeroActualModal"
                                    data-date="{{ $selectedDate }}"
                                    :data-plant="selectedPlant"
                                    data-url="{{ route('production-dashboard.alerts.zero-actuals') }}"
                                    :class="(plantCounts[selectedPlant]?.zero_actual ?? 0) > 0 ? 'bg-amber-600 hover:bg-amber-700 text-white shadow-sm' : 'bg-slate-200 hover:bg-slate-300 text-slate-600'"
                                    class="px-3.5 py-1.5 rounded-md flex items-center gap-2 text-xs font-semibold transition">
                                <span>Actual Produksi 0</span>
                                <span :class="(plantCounts[selectedPlant]?.zero_actual ?? 0) > 0 ? 'bg-white text-amber-700 font-bold' : 'bg-slate-300 text-slate-600 font-semibold'"
                                      class="px-1.5 py-0.5 rounded-full text-[11px]"
                                      x-text="plantCounts[selectedPlant]?.zero_actual ?? 0">{{ $zeroActualCount ?? 0 }}</span>
                            </button>
                        </div>
                    </div>

                    @include('dashboards.production.partials.filter-bar')
                    @include('dashboards.production.partials.modals')
                </div>
            @else
                @include('dashboards.production.partials.filter-bar')

                @forelse($structuredData as $machineName => $data)
                    @php
                        $zoneName = collect($data['pengawas'])->pluck('zone_name')->first();
                        $ins = $data['insights'] ?? [];
                        $shiftsMap = $ins['shifts'] ?? [];
                        $topDefects = $ins['top_defects'] ?? [];
                        $hourlyChart = $ins['hourly_chart'] ?? [];
                        $chartId = 'hourlyChart_' . \Illuminate\Support\Str::slug($machineName, '_');

                        $remarksNotes = collect($data['daily_item_code'] ?? [])->filter(fn ($dic) => ! empty($dic['remark']));
                        $filteredRepairLogs = collect($data['repair_machine_logs'] ?? [])->values();
                        $filteredOtherLogs = collect($data['other_downtime_logs'] ?? [])->values();
                        $otherMin = (float) $filteredOtherLogs->sum('actual_time');
                        $combinedMouldAdjustLogs = array_merge($data['mould_change_log'] ?? [], $data['adjust_machine_logs'] ?? []);
                        usort($combinedMouldAdjustLogs, fn ($a, $b) => strcmp($a['item_code'] ?? '', $b['item_code'] ?? ''));

                        $prodMin = (float) ($ins['total_prod_menit'] ?? 0);
                        $mouldMin = (float) ($ins['mould_change_minutes'] ?? 0);
                        $adjustMin = (float) ($ins['adjust_minutes'] ?? 0);
                        $repairMin = (float) ($ins['repair_minutes'] ?? 0);
                        $lossMin = (float) ($ins['unplanned_loss_minutes'] ?? 0);
                        $barTotalMin = max($prodMin + $mouldMin + $adjustMin + $repairMin + $lossMin, 1);
                        $ngRate = $ins['ng_rate_pct'] ?? 0;

                        $spkSummary = [];
                        $spkDetails = [];
                        foreach ($data['daily_item_code'] ?? [] as $dailyItem) {
                            foreach ($dailyItem['scanned_data'] ?? [] as $scan) {
                                $sItemCode = $scan['item_code'];
                                $sSpkCode = $scan['spk_code'];
                                $spkKey = $sItemCode . '-' . $sSpkCode;
                                if (! isset($spkSummary[$spkKey])) {
                                    $spkSummary[$spkKey] = [
                                        'item_code' => $sItemCode,
                                        'spk_code' => $sSpkCode,
                                        'accumulated_quantity' => 0,
                                    ];
                                    $spkDetails[$spkKey] = [];
                                }
                                $spkSummary[$spkKey]['accumulated_quantity'] += $scan['quantity'];
                                $spkDetails[$spkKey][] = [
                                    'warehouse' => $scan['warehouse'],
                                    'quantity' => $scan['quantity'],
                                    'label' => $scan['label'],
                                    'user' => $scan['user'],
                                    'scanned_at' => $scan['scanned_at'],
                                    'pallet_id' => $scan['pallet_id'] ?? null,
                                    'pallet_status' => $scan['pallet_status'] ?? null,
                                    'rack_position' => $scan['rack_position'] ?? null,
                                    'pallet_assigned_at' => $scan['pallet_assigned_at'] ?? null,
                                ];
                            }
                        }
                    @endphp

                    <div x-data="{ shiftFilter: 'all', showMachineSwitcher: false, ...reportQuickJump(['section-summary', 'section-production', 'section-schedule', 'section-downtime', 'section-ipqc']) }">
                        <!-- Mobile / Tablet Sticky Quick-Jump Bar (< xl fallback) -->
                        <nav aria-label="Report sections mobile"
                             class="xl:hidden sticky top-2 z-30 mb-5 bg-white/95 backdrop-blur-sm border border-slate-200 rounded-xl shadow-sm px-2.5 py-2 overflow-x-auto">
                            <div class="flex items-center gap-1 whitespace-nowrap">
                                <a href="#section-summary"
                                   @click.prevent="jumpTo('section-summary')"
                                   :class="activeSection === 'section-summary' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                                   class="px-2.5 py-1 rounded-lg text-xs font-semibold transition">
                                    Summary &amp; Charts
                                </a>
                                <a href="#section-production"
                                   @click.prevent="jumpTo('section-production')"
                                   :class="activeSection === 'section-production' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                                   class="px-2.5 py-1 rounded-lg text-xs font-semibold transition">
                                    01 Hourly ({{ count($data['hourly_remarks'] ?? []) }})
                                </a>
                                <a href="#section-schedule"
                                   @click.prevent="jumpTo('section-schedule')"
                                   :class="activeSection === 'section-schedule' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                                   class="px-2.5 py-1 rounded-lg text-xs font-semibold transition">
                                    02 Schedule ({{ count($data['daily_item_code'] ?? []) }})
                                </a>
                                <a href="#section-downtime"
                                   @click.prevent="jumpTo('section-downtime')"
                                   :class="activeSection === 'section-downtime' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                                   class="px-2.5 py-1 rounded-lg text-xs font-semibold transition">
                                    03 Downtime ({{ count($combinedMouldAdjustLogs) + count($filteredRepairLogs) + count($filteredOtherLogs) }})
                                </a>
                                <a href="#section-ipqc"
                                   @click.prevent="jumpTo('section-ipqc')"
                                   :class="activeSection === 'section-ipqc' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                                   class="px-2.5 py-1 rounded-lg text-xs font-semibold transition">
                                    04 IPQC ({{ count($data['ipqc_reports'] ?? []) }})
                                </a>
                            </div>
                        </nav>

                        <!-- Symmetric 12-Column Layout: 2-col Left Sticky TOC + 8-col Centered Report + 2-col Right Spacer -->
                        <div class="xl:grid xl:grid-cols-12 xl:gap-6 items-start">
                            @include('dashboards.production.partials.quick-jump-rail')

                            <div class="xl:col-span-8 min-w-0 space-y-6">
                                @include('dashboards.production.partials.drilldown-header')
                                @include('dashboards.production.partials.report-summary')

                                <div class="space-y-10">
                                    @include('dashboards.production.partials.tab-production')
                                    @include('dashboards.production.partials.tab-schedule')
                                    @include('dashboards.production.partials.tab-downtime')
                                    @include('dashboards.production.partials.tab-ipqc')
                                </div>
                            </div>

                            <!-- Equal 2-Column Balancing Spacer on the Right -->
                            <div class="hidden xl:block xl:col-span-2" aria-hidden="true"></div>
                        </div>
                    </div>

                    @include('dashboards.production.partials.modals')
                @empty
                    <div class="bg-white border border-slate-200 rounded-xl p-8 text-center space-y-3 shadow-sm">
                        <p class="text-sm text-slate-600">
                            No machine data found for <span class="font-semibold text-slate-900">{{ request('machine_name') }}</span> on {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}.
                        </p>
                        <div>
                            <a href="{{ route('djoni.dashboard', ['date' => $selectedDate]) }}"
                               data-loading-link
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-md transition">
                                Back to All Machines
                            </a>
                        </div>
                    </div>
                    @include('dashboards.production.partials.modals')
                @endforelse
            @endif
        </div>
    </div>

    @include('dashboards.production.partials.scripts')
</x-dashboard-layout>
