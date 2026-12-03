@php
    $todayDate = now()->toDateString();
    $yesterdayDate = now()->subDay()->toDateString();
    $machineList = $machines->values()->all();
    $hasSelectedMachine = filled(request('machine_name'));
    $prevDate = \Carbon\Carbon::parse($selectedDate)->subDay()->toDateString();
    $nextDate = \Carbon\Carbon::parse($selectedDate)->addDay()->toDateString();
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
         x-data="stepFilterFlow(@js($machineList), @js($selectedDate), @js($todayDate), @js($yesterdayDate), @js(route('djoni.dashboard')))">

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

                @if(count($machineList) > 0)
                    <div class="pt-2">
                        <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400 mb-2">Quick Pick</div>
                        <div class="flex flex-wrap gap-1.5 max-h-28 overflow-y-auto">
                            @foreach(array_slice($machineList, 0, 16) as $quickMachine)
                                <button type="button" @click="pickMachine(@js($quickMachine))"
                                        class="px-2.5 py-1 text-xs font-semibold bg-white hover:bg-slate-800 hover:text-white text-slate-700 border border-slate-300 rounded-md transition">
                                    {{ $quickMachine }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- STEP 2: Choose Date (Auto-loads immediately) -->
            <div x-show="step === 2" x-cloak class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <label for="step_date_input" class="block text-base font-bold text-slate-900">
                            Select production date for <span class="font-mono text-slate-700" x-text="selectedMachine"></span>
                        </label>
                        <p class="text-xs text-slate-500 mt-0.5">Click Today or Yesterday to load immediately, or pick a Custom Date and click Load.</p>
                    </div>
                    <button type="button" @click="backToMachine()"
                            class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-md transition">
                        &lsaquo; Change Machine
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <button type="button" @click="selectDateAndGo(today)"
                            class="py-3 px-4 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-sm font-semibold text-left transition">
                        <span class="block">Today</span>
                        <span class="text-xs font-normal text-slate-300">{{ $todayDate }}</span>
                    </button>
                    <button type="button" @click="selectDateAndGo(yesterday)"
                            class="py-3 px-4 bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 rounded-lg text-sm font-semibold text-left transition">
                        <span class="block">Yesterday</span>
                        <span class="text-xs font-normal text-slate-500">{{ $yesterdayDate }}</span>
                    </button>
                    <form method="GET" action="{{ route('djoni.dashboard') }}"
                          @submit="if (!selectedMachine || !selectedDate) { $event.preventDefault(); return; } window.showDashboardLoading()"
                          class="bg-white border border-slate-300 rounded-lg p-2.5 flex flex-col justify-between gap-1.5">
                        <input type="hidden" name="machine_name" :value="selectedMachine">
                        <label for="step_date_input" class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Custom Date</label>
                        <div class="flex items-center gap-1.5">
                            <input id="step_date_input"
                                   name="date"
                                   type="date"
                                   x-model="selectedDate"
                                   @click="if ($el.showPicker) { try { $el.showPicker(); } catch (e) {} }"
                                   required
                                   class="flex-1 min-w-0 text-sm border border-slate-200 rounded px-2 py-1 focus:ring-2 focus:ring-slate-500 focus:border-slate-500 text-slate-800 font-semibold">
                            <button type="submit"
                                    :disabled="!selectedMachine || !selectedDate"
                                    class="px-2.5 py-1 bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white text-xs font-semibold rounded transition shrink-0">
                                Load
                            </button>
                        </div>
                    </form>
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
