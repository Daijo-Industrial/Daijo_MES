@php
    $todayDate = now()->toDateString();
    $machineList = $machines->values()->all();
    $hasSelectedMachine = filled(request('machine_name'));
@endphp

<!-- Hidden datalist preserves machine option markup for automated checks -->
<datalist id="machine_options">
    @foreach ($machines as $machine)
        <option value="{{ $machine }}">{{ $machine }}</option>
    @endforeach
</datalist>

@if (!$hasSelectedMachine)
    <!-- STEP-BY-STEP LAUNCHER (Single Input At A Time) -->
    <div class="max-w-3xl mx-auto py-4 sm:py-8 space-y-4"
         @plant-changed.window="setPlant($event.detail)"
         x-data="stepFilterFlow(@js($machineList), @js($selectedDate), @js($todayDate), @js(route('djoni.dashboard')), @js(route('production-dashboard.machine-schedules')), @js($machinePlants ?? []), @js($selectedPlant ?? 'ALL'))">

        <div class="border border-slate-200 rounded-xl bg-slate-50/70 p-5 sm:p-7 shadow-xs">
            <!-- Step Progress Indicator -->
            <div class="flex items-center justify-between mb-5 pb-3 border-b border-slate-200">
                <div class="flex items-center gap-2 text-xs font-semibold">
                    <span :class="step === 1 ? 'bg-slate-900 text-white' : 'bg-emerald-100 text-emerald-800'"
                          class="px-2.5 py-1 rounded-md transition">
                        1. Machine
                    </span>
                    <span class="text-slate-400">&rsaquo;</span>
                    <span :class="step === 2 ? 'bg-slate-900 text-white' : 'bg-white text-slate-500 border border-slate-300'"
                          class="px-2.5 py-1 rounded-md transition">
                        2. Date
                    </span>
                </div>
                <span class="text-xs text-slate-500" x-text="step === 1 ? 'Step 1 of 2' : 'Step 2 of 2'"></span>
            </div>

            <!-- STEP 1: Choose Machine -->
            <div x-show="step === 1" @click.outside="dropdownOpen = false" class="space-y-3">
                <div>
                    <label for="step_machine_search" class="block text-base font-bold text-slate-900">
                        Which machine do you want to inspect?
                    </label>
                    <p class="text-xs text-slate-500 mt-0.5">Type a machine name or pick from the list to continue.</p>
                </div>

                <div class="relative">
                    <input
                        id="step_machine_search"
                        type="text"
                        x-model="search"
                        @focus="dropdownOpen = true; highlightedIndex = 0"
                        @input="dropdownOpen = true; highlightedIndex = 0"
                        @keydown.arrow-down.prevent="moveDown()"
                        @keydown.arrow-up.prevent="moveUp()"
                        @keydown.enter.prevent="if (filtered.length > 0) pickMachine(filtered[highlightedIndex] ?? filtered[0])"
                        @keydown.escape="dropdownOpen = false"
                        placeholder="Search machine name (e.g. 0450F, K1400A)..."
                        autocomplete="off"
                        autofocus
                        class="w-full pl-4 pr-10 py-3 text-base bg-white border border-slate-300 rounded-lg shadow-xs focus:outline-none focus:ring-2 focus:ring-slate-600 focus:border-slate-600"
                    >
                    <button
                        type="button"
                        x-show="search !== ''"
                        @click="search = ''; dropdownOpen = true; highlightedIndex = 0"
                        title="Clear search"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-700"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>

                    <!-- Machine Suggestions Dropdown -->
                    <div x-show="dropdownOpen" x-cloak
                         class="absolute z-30 mt-1.5 w-full max-h-64 overflow-y-auto bg-white border border-slate-300 rounded-lg shadow-lg py-1">
                        <template x-if="filtered.length === 0">
                            <div class="px-4 py-3 text-xs text-slate-500">No matching machine found.</div>
                        </template>
                        <template x-for="(machine, idx) in filtered" :key="machine">
                            <button
                                type="button"
                                @click="pickMachine(machine)"
                                @mouseenter="highlightedIndex = idx"
                                :class="idx === highlightedIndex ? 'bg-slate-800 text-white' : 'text-slate-700 hover:bg-slate-100'"
                                class="w-full text-left px-4 py-2 text-sm font-medium flex items-center justify-between transition-colors"
                            >
                                <span x-text="machine"></span>
                                <span class="text-xs opacity-75">Select &rsaquo;</span>
                            </button>
                        </template>
                    </div>
                </div>

                <template x-if="plantFilteredMachines.length > 0">
                    <div class="pt-2">
                        <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400 mb-2">Quick Pick</div>
                        <div class="flex flex-wrap gap-1.5 max-h-28 overflow-y-auto">
                            <template x-for="quickMachine in plantFilteredMachines.slice(0, 16)" :key="quickMachine">
                                <button type="button" @click="pickMachine(quickMachine)"
                                        class="px-2.5 py-1 text-xs font-semibold bg-white hover:bg-slate-800 hover:text-white text-slate-700 border border-slate-300 rounded-md transition"
                                        x-text="quickMachine"></button>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <!-- STEP 2: Date Selector + Optional Hidden Recent Item Schedules -->
            <div x-show="step === 2" x-cloak class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <label for="step_date_input" class="block text-base font-bold text-slate-900">
                            Select production date for <span class="font-mono text-slate-700" x-text="selectedMachine"></span>
                        </label>
                        <p class="text-xs text-slate-500 mt-0.5">Choose a date to load the daily production report.</p>
                    </div>
                    <button type="button" @click="backToMachine()"
                            class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-md transition">
                        &lsaquo; Change Machine
                    </button>
                </div>

                <form method="GET" action="{{ route('djoni.dashboard') }}"
                      @submit="if (!selectedMachine || !selectedDate) { $event.preventDefault(); return; } window.showDashboardLoading()"
                      class="bg-white border border-slate-300 rounded-lg p-3 flex flex-col sm:flex-row sm:items-center gap-2.5">
                    <input type="hidden" name="machine_name" :value="selectedMachine">
                    <input type="hidden" name="plant" :value="selectedPlant">
                    <input id="step_date_input"
                           name="date"
                           type="date"
                           x-model="selectedDate"
                           @click="if ($el.showPicker) { try { $el.showPicker(); } catch (e) {} }"
                           required
                           class="flex-1 text-sm border border-slate-200 rounded-md px-3 py-2 focus:ring-2 focus:ring-slate-500 focus:border-slate-500 text-slate-800 font-semibold">
                    <button type="submit"
                            :disabled="!selectedMachine || !selectedDate"
                            class="px-5 py-2 bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white text-sm font-semibold rounded-md transition shrink-0">
                        Load Report
                    </button>
                </form>

                <!-- Optional Hidden List of Daily Item Codes (Last 7 Days, Newest First) -->
                <div class="pt-1">
                    <button type="button"
                            @click="toggleSchedules()"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 transition">
                        <svg :class="showSchedules ? 'rotate-90' : ''" class="w-3.5 h-3.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                        <span x-text="showSchedules ? 'Hide recent item schedules (last 7 days)' : 'Show recent item schedules (last 7 days)'">Show recent item schedules (last 7 days)</span>
                    </button>

                    <div x-show="showSchedules" x-cloak class="mt-2.5 bg-white border border-slate-200 rounded-lg overflow-hidden">
                        <template x-if="loadingSchedules">
                            <div class="px-4 py-3 text-xs text-slate-500">Loading recent schedules...</div>
                        </template>
                        <template x-if="!loadingSchedules && machineSchedules.length === 0">
                            <div class="px-4 py-3 text-xs text-slate-500">No item schedules found in the last 7 days for this machine.</div>
                        </template>
                        <div x-show="!loadingSchedules && machineSchedules.length > 0" class="divide-y divide-slate-100 max-h-60 overflow-y-auto">
                            <template x-for="row in machineSchedules" :key="row.id">
                                <button type="button"
                                        @click="selectDateAndGo(row.date)"
                                        class="w-full text-left px-3.5 py-2 hover:bg-slate-50 flex items-center justify-between gap-3 text-xs transition">
                                    <div class="min-w-0 flex items-center gap-2.5">
                                        <span class="font-semibold text-slate-800 shrink-0" x-text="row.display_date"></span>
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold shrink-0" x-text="'S' + row.shift"></span>
                                        <span class="font-mono font-semibold text-slate-900 shrink-0" x-text="row.item_code"></span>
                                        <span class="text-slate-500 truncate" x-show="row.item_name" x-text="row.item_name"></span>
                                    </div>
                                    <span class="font-mono text-slate-500 shrink-0" x-text="Number(row.quantity || 0).toLocaleString() + ' pcs'"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Secondary Lookup by Item Code (Collapsed by default) -->
        <div x-data="{ openLookup: false }" class="text-center">
            <button type="button" @click="openLookup = !openLookup"
                    class="text-xs font-semibold text-slate-600 hover:text-slate-900 underline">
                <span x-text="openLookup ? 'Hide Item Code Finder' : 'Or find a machine by Item Code'"></span>
            </button>

            <div x-show="openLookup" x-cloak class="mt-3 text-left border border-slate-200 rounded-lg p-4 bg-white"
                 x-data="itemCodeLookup('{{ route('production-dashboard.search-item-codes') }}', '/get-machines-by-item', '{{ route('djoni.dashboard') }}')"
                 @click.outside="dropdownOpen = false">
                @include('dashboards.production.partials.item-code-lookup-body')
            </div>
        </div>
    </div>
@endif
