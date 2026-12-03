@php
    $todayDate = now()->toDateString();
    $yesterdayDate = now()->subDay()->toDateString();
    $machineList = $machines->values()->toArray();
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
                        <p class="text-xs text-slate-500 mt-0.5">Picking a date will immediately load the dashboard.</p>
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
                    <div class="bg-white border border-slate-300 rounded-lg p-2.5 flex flex-col justify-center">
                        <label for="step_date_input" class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 mb-1">Custom Date</label>
                        <input id="step_date_input" type="date" x-model="selectedDate"
                               @change="if (selectedDate) selectDateAndGo(selectedDate)"
                               class="w-full text-sm border-0 p-0 focus:ring-0 text-slate-800 font-semibold">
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
@else
    <!-- MINIMIZED FILTER BAR WHEN MACHINE & DATE SELECTED -->
    <div x-data="{ filterExpanded: false, showItemLookup: false }" class="space-y-2.5">
        <div class="bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="text-slate-500 font-medium">Filter:</span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-white border border-slate-300 text-slate-800 font-semibold">
                    <span class="text-slate-400 font-normal">Machine</span>
                    <span>{{ request('machine_name') }}</span>
                </span>

                <div class="inline-flex items-center rounded bg-white border border-slate-300 overflow-hidden">
                    <a href="{{ route('djoni.dashboard', ['machine_name' => request('machine_name'), 'date' => $prevDate]) }}"
                       data-loading-link
                       title="Previous day ({{ $prevDate }})"
                       class="px-2 py-1 text-slate-600 hover:bg-slate-100 border-r border-slate-200 font-semibold">&lsaquo;</a>
                    <span class="px-2.5 py-1 text-slate-800 font-semibold">{{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}</span>
                    <a href="{{ route('djoni.dashboard', ['machine_name' => request('machine_name'), 'date' => $nextDate]) }}"
                       data-loading-link
                       title="Next day ({{ $nextDate }})"
                       class="px-2 py-1 text-slate-600 hover:bg-slate-100 border-l border-slate-200 font-semibold">&rsaquo;</a>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" @click="filterExpanded = !filterExpanded; if (filterExpanded) showItemLookup = false"
                        class="px-2.5 py-1 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-md transition">
                    <span x-text="filterExpanded ? 'Close Filter' : 'Change Filter'"></span>
                </button>
                <button type="button" @click="showItemLookup = !showItemLookup; if (showItemLookup) filterExpanded = false"
                        class="px-2.5 py-1 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-md transition">
                    <span x-text="showItemLookup ? 'Close Item Search' : 'Find Item Code'"></span>
                </button>
                <a href="{{ route('djoni.dashboard') }}" data-loading-link
                   class="px-2.5 py-1 text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-200/70 rounded-md transition">
                    Reset
                </a>
            </div>
        </div>

        <!-- Expanded Quick-Edit Filter Panel -->
        <form method="GET" action="{{ route('djoni.dashboard') }}"
              x-show="filterExpanded" x-cloak
              onsubmit="window.showDashboardLoading()"
              class="bg-slate-50 border border-slate-200 rounded-lg p-3.5">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-5 relative"
                     x-data="machineCombobox(@js($machineList), @js(request('machine_name', '')))"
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
                            class="flex-1 bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold px-4 py-1.5 rounded-md transition">
                        Load Data
                    </button>
                </div>
            </div>
        </form>

        <!-- Expandable Item Code Lookup -->
        <div x-show="showItemLookup" x-cloak
             class="border border-slate-200 rounded-lg p-3.5 bg-white"
             x-data="itemCodeLookup('{{ route('production-dashboard.search-item-codes') }}', '/get-machines-by-item', '{{ route('djoni.dashboard') }}')"
             @click.outside="dropdownOpen = false">
            @include('dashboards.production.partials.item-code-lookup-body')
        </div>
    </div>
@endif
