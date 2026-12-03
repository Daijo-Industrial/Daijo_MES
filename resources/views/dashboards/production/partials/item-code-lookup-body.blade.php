<div class="flex flex-col sm:flex-row sm:items-center gap-3">
    <label for="item_code_search" class="text-xs font-semibold uppercase tracking-wide text-slate-600 shrink-0">
        Find by Item Code
    </label>
    <div class="relative flex-1 max-w-md">
        <input
            id="item_code_search"
            type="text"
            x-model="query"
            @input.debounce.250ms="fetchSuggestions()"
            @focus="if (suggestions.length > 0) dropdownOpen = true"
            @keydown.escape="dropdownOpen = false"
            placeholder="Search any item code across schedules..."
            autocomplete="off"
            class="w-full pl-3 pr-8 py-1.5 text-sm bg-white border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-slate-500"
        >
        <button
            type="button"
            x-show="query !== '' || selectedItem !== ''"
            @click="clear()"
            title="Clear item search"
            class="absolute inset-y-0 right-0 flex items-center px-2 text-slate-400 hover:text-slate-700"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <div x-show="dropdownOpen" x-cloak
             class="absolute z-30 mt-1 w-full max-h-56 overflow-y-auto bg-white border border-slate-300 rounded-md shadow-lg py-1">
            <template x-if="loadingSuggestions">
                <div class="px-3 py-2 text-xs text-slate-500">Searching...</div>
            </template>
            <template x-if="!loadingSuggestions && suggestions.length === 0 && query.trim() !== ''">
                <div class="px-3 py-2 text-xs text-slate-500">No matching item codes found.</div>
            </template>
            <template x-for="code in suggestions" :key="code">
                <button
                    type="button"
                    @click="selectItem(code)"
                    class="w-full text-left px-3 py-1.5 text-sm font-mono text-slate-700 hover:bg-slate-100"
                    x-text="code"
                ></button>
            </template>
        </div>
    </div>
    <span x-show="selectedItem" x-cloak class="text-xs text-slate-500">
        Latest runs for <span class="font-mono font-semibold text-slate-900" x-text="selectedItem"></span>
    </span>
</div>

<div x-show="selectedItem !== ''" x-cloak class="mt-3 pt-3 border-t border-slate-200">
    <template x-if="loadingMachines">
        <div class="flex items-center gap-2 text-xs text-slate-500 py-2">
            <svg class="animate-spin h-4 w-4 text-slate-600" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <span>Loading machine runs...</span>
        </div>
    </template>
    <template x-if="!loadingMachines && machineRuns.length === 0">
        <p class="text-xs text-slate-500">No machines found for this item code.</p>
    </template>
    <div x-show="!loadingMachines && machineRuns.length > 0" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 xl:grid-cols-6 2xl:grid-cols-8 gap-2.5">
        <template x-for="run in machineRuns" :key="run.machine + '|' + run.date">
            <a :href="buildUrl(run.machine, run.date)"
               onclick="window.showDashboardLoading()"
               class="block bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-md p-2.5 transition">
                <div class="text-sm font-semibold text-slate-800" x-text="run.machine"></div>
                <div class="text-xs text-slate-500 mt-0.5">Date: <span class="font-medium text-slate-700" x-text="run.date"></span></div>
            </a>
        </template>
    </div>
</div>
