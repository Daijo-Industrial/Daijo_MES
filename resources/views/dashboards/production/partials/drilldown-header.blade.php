@php
    $machineList = $machines->values()->all();
    $prevDate = \Carbon\Carbon::parse($selectedDate)->subDay()->toDateString();
    $nextDate = \Carbon\Carbon::parse($selectedDate)->addDay()->toDateString();
@endphp

<!-- Unified Machine Report Header -->
<section id="report-top" class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-visible">
    <div class="px-5 py-4 sm:px-6 sm:py-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <!-- Left: Eyebrow, Machine Identity & Direct Date Selector -->
        <div class="space-y-1.5 min-w-0">
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                <a href="{{ route('djoni.dashboard', ['date' => $selectedDate]) }}"
                   data-loading-link
                   title="Back to machine selector"
                   class="inline-flex items-center gap-1 text-slate-600 hover:text-slate-900 transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>All Machines</span>
                </a>
                <span class="text-slate-300">/</span>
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

                <!-- Date Stepper + Direct Native Date Picker Trigger -->
                <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 overflow-hidden text-xs">
                    <a href="{{ route('djoni.dashboard', ['machine_name' => $machineName, 'date' => $prevDate]) }}"
                       data-loading-link
                       title="Previous day ({{ $prevDate }})"
                       class="px-2.5 py-1.5 text-slate-600 hover:bg-white hover:text-slate-900 border-r border-slate-200 font-semibold transition">
                        &lsaquo;
                    </a>

                    <form method="GET" action="{{ route('djoni.dashboard') }}"
                          class="relative inline-flex items-center bg-white hover:bg-slate-50 transition">
                        <input type="hidden" name="machine_name" value="{{ $machineName }}">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 font-semibold text-slate-800 pointer-events-none select-none">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span>{{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}</span>
                        </span>
                        <input type="date"
                               name="date"
                               value="{{ $selectedDate }}"
                               aria-label="Select production date"
                               title="Click to pick another date"
                               onclick="if (this.showPicker) { try { this.showPicker(); } catch (e) {} }"
                               onchange="if (this.value && this.value !== '{{ $selectedDate }}') { window.showDashboardLoading(); this.form.submit(); }"
                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                    </form>

                    <a href="{{ route('djoni.dashboard', ['machine_name' => $machineName, 'date' => $nextDate]) }}"
                       data-loading-link
                       title="Next day ({{ $nextDate }})"
                       class="px-2.5 py-1.5 text-slate-600 hover:bg-white hover:text-slate-900 border-l border-slate-200 font-semibold transition">
                        &rsaquo;
                    </a>
                </div>
            </div>
        </div>

        <!-- Right: Change Machine & Maintenance Checklist -->
        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    @click="showMachineSwitcher = !showMachineSwitcher; if (showMachineSwitcher) { $nextTick(() => { const el = document.getElementById('change_machine_search'); if (el) el.focus(); }); }"
                    :class="showMachineSwitcher ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                    class="px-3 py-1.5 text-xs font-semibold border rounded-lg transition">
                <span x-text="showMachineSwitcher ? 'Close Machine' : 'Change Machine'">Change Machine</span>
            </button>

            @if($machineUserId)
                <button type="button"
                        onclick="openMasterMaintChecklistModal({{ $machineUserId }}, '{{ $machineName }}', '{{ $selectedDate }}')"
                        class="px-3.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                    Cek Maintenance Checklist
                </button>
            @endif
        </div>
    </div>

    <!-- Expandable Searchable Change Machine Drawer -->
    <div x-show="showMachineSwitcher" x-cloak
         class="border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-6"
         x-data="machineSwitcher(@js($machineList), @js($machineName), @js($selectedDate), @js(route('djoni.dashboard')))"
         @click.outside="dropdownOpen = false">
        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
            <label for="change_machine_search" class="text-xs font-semibold uppercase tracking-wide text-slate-600 shrink-0">
                Change Machine
            </label>
            <div class="relative flex-1 max-w-md">
                <input
                    id="change_machine_search"
                    type="text"
                    x-model="search"
                    @focus="dropdownOpen = true; highlightedIndex = 0"
                    @input="dropdownOpen = true; highlightedIndex = 0"
                    @keydown.arrow-down.prevent="moveDown()"
                    @keydown.arrow-up.prevent="moveUp()"
                    @keydown.enter.prevent="if (filtered.length > 0) pickMachine(filtered[highlightedIndex] ?? filtered[0])"
                    @keydown.escape="dropdownOpen = false"
                    placeholder="Type machine name (e.g. 0450F, K1400A)..."
                    autocomplete="off"
                    class="w-full pl-3 pr-14 py-1.5 text-sm bg-white border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-slate-500"
                >
                <button type="button"
                        x-show="search !== ''"
                        @click="search = ''; dropdownOpen = true; highlightedIndex = 0"
                        title="Clear machine search"
                        class="absolute inset-y-0 right-7 flex items-center px-1.5 text-slate-400 hover:text-slate-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
                <button type="button"
                        @click="dropdownOpen = !dropdownOpen"
                        title="Toggle machine list"
                        class="absolute inset-y-0 right-0 flex items-center px-2 text-slate-400 hover:text-slate-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                </button>

                <div x-show="dropdownOpen" x-cloak
                     class="absolute z-30 mt-1 w-full max-h-60 overflow-y-auto bg-white border border-slate-300 rounded-md shadow-lg py-1">
                    <template x-if="filtered.length === 0">
                        <div class="px-3 py-2 text-xs text-slate-500">No matching machine found.</div>
                    </template>
                    <template x-for="(machine, idx) in filtered" :key="machine">
                        <button type="button"
                                @click="pickMachine(machine)"
                                @mouseenter="highlightedIndex = idx"
                                :class="idx === highlightedIndex ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100'"
                                class="w-full text-left px-3 py-1.5 text-sm font-medium flex items-center justify-between transition-colors">
                            <span x-text="machine"></span>
                            <span x-show="machine === currentMachine" class="text-[11px] opacity-75">Current</span>
                        </button>
                    </template>
                </div>
            </div>
            <span class="text-xs text-slate-500">
                Date: <strong class="font-semibold text-slate-700">{{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}</strong>
            </span>
        </div>
    </div>
</section>
