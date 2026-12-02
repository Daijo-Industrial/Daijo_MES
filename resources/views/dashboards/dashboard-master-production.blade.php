<x-dashboard-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-bold text-lg text-slate-800 leading-tight">
                Production Dashboard
            </h2>
            <span class="text-xs font-medium text-slate-500">
                Daily Production &middot; {{ $selectedDate }}
            </span>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="w-full px-3 sm:px-5 lg:px-6">
            <div class="bg-white shadow-sm border border-slate-200 rounded-lg p-4 sm:p-5 space-y-4">
                @php
                    $todayDate = now()->toDateString();
                    $yesterdayDate = now()->subDay()->toDateString();
                    $machineList = $machines->values()->toArray();
                @endphp

                <!-- Top Action & Alert Toolbar -->
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-200">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('master-machine.index') }}" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-md transition"
                           title="Kelola daftar mesin yang ditampilkan di dashboard">
                            <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Manage Machines</span>
                        </a>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if(isset($longMouldChanges) && count($longMouldChanges) > 0)
                            <button type="button" id="showLongMouldModal" class="bg-rose-600 hover:bg-rose-700 text-white px-3.5 py-1.5 rounded-md flex items-center gap-2 text-xs font-semibold shadow-sm transition">
                                <span>Mould Change &gt; 20m</span>
                                <span class="bg-white text-rose-700 px-1.5 py-0.5 rounded-full text-[11px] font-bold">{{ count($longMouldChanges) }}</span>
                            </button>
                        @else
                            <button type="button" disabled class="bg-slate-200 text-slate-500 px-3.5 py-1.5 rounded-md flex items-center gap-2 text-xs font-medium cursor-not-allowed">
                                <span>Mould Change &gt; 20m</span>
                                <span class="bg-slate-300 text-slate-600 px-1.5 py-0.5 rounded-full text-[11px] font-semibold">0</span>
                            </button>
                        @endif

                        @if(isset($zeroActualRemarks) && count($zeroActualRemarks) > 0)
                            <button type="button" id="showZeroActualModal" class="bg-amber-600 hover:bg-amber-700 text-white px-3.5 py-1.5 rounded-md flex items-center gap-2 text-xs font-semibold shadow-sm transition">
                                <span>Actual Produksi 0</span>
                                <span class="bg-white text-amber-700 px-1.5 py-0.5 rounded-full text-[11px] font-bold">{{ count($zeroActualRemarks) }}</span>
                            </button>
                        @else
                            <button type="button" disabled class="bg-slate-200 text-slate-500 px-3.5 py-1.5 rounded-md flex items-center gap-2 text-xs font-medium cursor-not-allowed">
                                <span>Actual Produksi 0</span>
                                <span class="bg-slate-300 text-slate-600 px-1.5 py-0.5 rounded-full text-[11px] font-semibold">0</span>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Unified Wide-Screen Filter & Item Lookup Bar -->
                <div class="bg-slate-50 border border-slate-200 rounded-lg p-3.5 sm:p-4"
                     x-data="itemCodeLookup('{{ route('production-dashboard.search-item-codes') }}', '/get-machines-by-item', '{{ route('djoni.dashboard') }}')"
                     @click.outside="dropdownOpen = false">
                    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-end">
                        <!-- Primary Filter Form (Machine + Date) -->
                        <form method="GET" action="{{ route('djoni.dashboard') }}" class="xl:col-span-8 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                            <!-- Searchable Machine Combobox -->
                            <div class="md:col-span-4 relative"
                                 x-data="machineCombobox(@js($machineList), @js(request('machine_name', '')))"
                                 @click.outside="open = false">
                                <label for="machine_search" class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">
                                    Machine
                                </label>
                                <input type="hidden" name="machine_name" :value="selected">
                                <datalist id="machine_options">
                                    @foreach ($machines as $machine)
                                        <option value="{{ $machine }}">{{ $machine }}</option>
                                    @endforeach
                                </datalist>
                                <div class="relative">
                                    <input
                                        id="machine_search"
                                        type="text"
                                        x-model="search"
                                        @focus="open = true; highlightedIndex = 0"
                                        @input="onInput()"
                                        @keydown.arrow-down.prevent="moveDown()"
                                        @keydown.arrow-up.prevent="moveUp()"
                                        @keydown.enter.prevent="if (open && filtered.length > 0) { select(filtered[highlightedIndex] ?? filtered[0]); } else { $el.closest('form').submit(); }"
                                        @keydown.escape="open = false"
                                        placeholder="Type machine name (e.g. 0450F)..."
                                        autocomplete="off"
                                        class="w-full pl-3 pr-14 py-2 text-sm bg-white border border-slate-300 rounded-md shadow-xs focus:outline-none focus:ring-2 focus:ring-slate-500 focus:border-slate-500"
                                    >
                                    <button
                                        type="button"
                                        x-show="search !== '' || selected !== ''"
                                        @click="clear()"
                                        title="Clear machine"
                                        class="absolute inset-y-0 right-7 flex items-center px-1.5 text-slate-400 hover:text-slate-700"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        aria-label="Toggle machine list"
                                        class="absolute inset-y-0 right-0 flex items-center px-2 text-slate-400 hover:text-slate-700"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                </div>

                                <!-- Dropdown List -->
                                <div
                                    x-show="open"
                                    x-cloak
                                    class="absolute z-30 mt-1 w-full max-h-60 overflow-y-auto bg-white border border-slate-300 rounded-md shadow-lg py-1"
                                >
                                    <template x-if="filtered.length === 0">
                                        <div class="px-3 py-2 text-xs text-slate-500">No matching machine found.</div>
                                    </template>
                                    <template x-for="(machine, idx) in filtered" :key="machine">
                                        <button
                                            type="button"
                                            @click="select(machine)"
                                            @mouseenter="highlightedIndex = idx"
                                            :class="{
                                                'bg-slate-800 text-white': idx === highlightedIndex,
                                                'bg-slate-100 font-semibold text-slate-900': idx !== highlightedIndex && selected === machine,
                                                'text-slate-700': idx !== highlightedIndex && selected !== machine
                                            }"
                                            class="w-full text-left px-3 py-1.5 text-sm flex items-center justify-between transition-colors"
                                        >
                                            <span x-text="machine"></span>
                                            <span x-show="selected === machine" class="text-[11px] uppercase tracking-wider opacity-80">Selected</span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <!-- Date Input + Steppers + Quick Presets -->
                            <div class="md:col-span-5"
                                 x-data="dateFilterControl(@js($selectedDate), @js($todayDate), @js($yesterdayDate))">
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="date" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Date
                                    </label>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" @click="setDate(today)"
                                                :class="dateValue === today ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-100'"
                                                class="px-2 py-0.5 text-[11px] font-semibold border rounded transition">
                                            Today
                                        </button>
                                        <button type="button" @click="setDate(yesterday)"
                                                :class="dateValue === yesterday ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-100'"
                                                class="px-2 py-0.5 text-[11px] font-semibold border rounded transition">
                                            Yesterday
                                        </button>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="step(-1)" title="Previous day"
                                            class="px-2.5 py-2 bg-white border border-slate-300 rounded-md text-slate-600 hover:bg-slate-100 text-sm font-semibold">
                                        &lsaquo;
                                    </button>
                                    <input type="date" id="date" name="date" value="{{ $selectedDate }}" x-model="dateValue"
                                           class="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-md shadow-xs focus:outline-none focus:ring-2 focus:ring-slate-500 focus:border-slate-500">
                                    <button type="button" @click="step(1)" title="Next day"
                                            class="px-2.5 py-2 bg-white border border-slate-300 rounded-md text-slate-600 hover:bg-slate-100 text-sm font-semibold">
                                        &rsaquo;
                                    </button>
                                </div>
                            </div>

                            <!-- Apply & Reset Buttons -->
                            <div class="md:col-span-3 flex items-center gap-2">
                                <button type="submit"
                                        class="flex-1 bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold px-4 py-2 rounded-md shadow-xs transition">
                                    Apply Filter
                                </button>
                                <a href="{{ route('djoni.dashboard') }}"
                                   class="px-3.5 py-2 text-sm font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-md transition">
                                    Reset
                                </a>
                            </div>
                        </form>

                        <!-- Item Code Lookup Input (Side-by-side on xl+) -->
                        <div class="xl:col-span-4 xl:border-l xl:border-slate-200 xl:pl-4 relative">
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="item_code_search" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                    Find by Item Code
                                </label>
                                <span x-show="selectedItem" x-cloak class="text-[11px] font-mono font-semibold text-slate-700" x-text="selectedItem"></span>
                            </div>
                            <div class="relative">
                                <input
                                    id="item_code_search"
                                    type="text"
                                    x-model="query"
                                    @input.debounce.250ms="fetchSuggestions()"
                                    @focus="if (suggestions.length > 0) dropdownOpen = true"
                                    @keydown.escape="dropdownOpen = false"
                                    placeholder="Search any item code across schedules..."
                                    autocomplete="off"
                                    class="w-full pl-3 pr-8 py-2 text-sm bg-white border border-slate-300 rounded-md shadow-xs focus:outline-none focus:ring-2 focus:ring-slate-500 focus:border-slate-500"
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

                                <!-- Item Code Suggestions -->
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
                        </div>
                    </div>

                    <!-- Dedicated Machine + Date Cards Panel (Full width underneath) -->
                    <div x-show="selectedItem !== ''" x-cloak class="mt-3 pt-3 border-t border-slate-200">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-600">
                                Latest runs for <span class="font-mono font-semibold text-slate-900" x-text="selectedItem"></span>
                            </span>
                            <button type="button" @click="clear()" class="text-xs font-semibold text-slate-500 hover:text-slate-800">
                                Clear
                            </button>
                        </div>
                        <template x-if="loadingMachines">
                            <p class="text-xs text-slate-500">Loading machine runs...</p>
                        </template>
                        <template x-if="!loadingMachines && machineRuns.length === 0">
                            <p class="text-xs text-slate-500">No machines found for this item code.</p>
                        </template>
                        <div x-show="!loadingMachines && machineRuns.length > 0" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 xl:grid-cols-6 2xl:grid-cols-8 gap-2.5">
                            <template x-for="run in machineRuns" :key="run.machine + '|' + run.date">
                                <a :href="buildUrl(run.machine, run.date)"
                                   class="block bg-white hover:bg-slate-100 border border-slate-200 rounded-md p-2.5 transition">
                                    <div class="text-sm font-semibold text-slate-800" x-text="run.machine"></div>
                                    <div class="text-xs text-slate-500 mt-0.5">Date: <span class="font-medium text-slate-700" x-text="run.date"></span></div>
                                </a>
                            </template>
                        </div>
                    </div>
                </div>

                @if (!request('machine_name'))
                    <!-- Live Machine Status Overview (from MachineJob) -->
                    @php
                        $totalMachinesCount = $machineStatuses->count();
                        $runningCount = $machineStatuses->where('is_running', true)->count();
                        $idleCount = $machineStatuses->where('is_running', false)->count();
                    @endphp
                    <div class="border border-slate-200 rounded-lg p-4 bg-white" x-data="{ statusFilter: 'all' }">
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                            <div>
                                <h3 class="text-base font-bold text-slate-800">Machine Status Overview</h3>
                                <p class="text-xs text-slate-500">Select a machine below to open its daily production breakdown for {{ $selectedDate }}.</p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button type="button" @click="statusFilter = 'all'"
                                        :class="statusFilter === 'all' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'"
                                        class="px-3 py-1 text-xs font-semibold border rounded-md transition">
                                    All ({{ $totalMachinesCount }})
                                </button>
                                <button type="button" @click="statusFilter = 'running'"
                                        :class="statusFilter === 'running' ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'"
                                        class="px-3 py-1 text-xs font-semibold border rounded-md transition">
                                    Running ({{ $runningCount }})
                                </button>
                                <button type="button" @click="statusFilter = 'idle'"
                                        :class="statusFilter === 'idle' ? 'bg-slate-700 text-white border-slate-700' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'"
                                        class="px-3 py-1 text-xs font-semibold border rounded-md transition">
                                    Idle ({{ $idleCount }})
                                </button>
                            </div>
                        </div>

                        @if($machineStatuses->isEmpty())
                            <p class="text-sm text-slate-500 py-4 text-center">No active machines configured.</p>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-3">
                                @foreach($machineStatuses as $ms)
                                    <a href="{{ route('djoni.dashboard', ['machine_name' => $ms['machine_name'], 'date' => $selectedDate]) }}"
                                       x-show="statusFilter === 'all' || (statusFilter === 'running' && {{ $ms['is_running'] ? 'true' : 'false' }}) || (statusFilter === 'idle' && {{ $ms['is_running'] ? 'false' : 'true' }})"
                                       class="block border rounded-lg p-3.5 transition hover:shadow-sm {{ $ms['is_running'] ? 'border-emerald-200 bg-emerald-50/40 hover:bg-emerald-50' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100' }}">
                                        <div class="flex items-center justify-between gap-2 mb-2">
                                            <span class="text-sm font-bold text-slate-800">{{ $ms['machine_name'] }}</span>
                                            @if($ms['is_running'])
                                                <span class="px-2 py-0.5 text-[11px] font-semibold rounded bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                    Running
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 text-[11px] font-semibold rounded bg-slate-200 text-slate-600 border border-slate-300">
                                                    Idle
                                                </span>
                                            @endif
                                        </div>

                                        @if($ms['is_running'])
                                            <div class="text-xs text-slate-700 space-y-0.5">
                                                <div class="font-mono font-semibold text-slate-900 truncate">
                                                    {{ $ms['item_code'] ?: ('DIC #' . $ms['dic_id']) }}
                                                </div>
                                                <div class="text-slate-500 flex items-center justify-between gap-2">
                                                    <span>{{ $ms['shift'] ? 'Shift ' . $ms['shift'] : '' }}</span>
                                                    <span class="truncate">{{ $ms['employee_name'] ?? '' }}</span>
                                                </div>
                                            </div>
                                        @else
                                            <div class="text-xs text-slate-400">No active job</div>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                @if (request('machine_name')) <!-- Only show tables if a machine is selected -->
                
                @foreach($structuredData as $machineName => $data)
                    @php
                        $zoneName = collect($data['pengawas'])->pluck('zone_name')->first();
                        $machineUser = \App\Models\User::where('name', $machineName)->first();
                    @endphp
                    <div class="border p-4 rounded-xl mb-6 shadow-md bg-white">
                        <div class="flex items-center justify-between mb-4 flex-wrap gap-2">
                            <h2 class="text-xl font-bold">
                                Machine: {{ $machineName }} 
                                @if($zoneName)
                                    || ZONA {{ $zoneName }}
                                @endif
                            </h2>

                            @if($machineUser)
                                <button
                                    type="button"
                                    onclick="openMasterMaintChecklistModal({{ $machineUser->id }}, '{{ $machineName }}', '{{ $selectedDate }}')"
                                    class="px-3.5 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-md shadow-xs transition-all flex items-center gap-1.5"
                                >
                                    <span>Cek Maintenance Checklist</span>
                                </button>
                            @endif
                        </div>
                         <h1>
                            <!-- Daily Percentage : {{ $data['average_achievement'] ?? 0 }} % -->
                            Efficiency: {{ $data['machine_efficiency'] ?? 0 }}%
    |                       Jam Aktif: {{ $data['total_jam_aktif'] ?? 0 }} jam
    |                       Prod: {{ $data['total_prod_menit'] ?? 0 }} menit
                        </h1>

                        <!-- @if(isset($data['pengawas']))
                            <div class="grid md:grid-cols-3 gap-4">
                                @foreach($data['pengawas'] as $shift => $pengawasData)
                                    <div class="flex items-center space-x-3 border p-3 rounded-lg shadow-sm">
                                        <img src="{{ $pengawasData['profile_path'] }}" alt="Pengawas Profile" class="w-12 h-12 rounded-full border">
                                        <div>
                                            <p class="text-xs text-gray-400">Shift {{ $shift }} - Zona {{ $pengawasData['zone_name'] }}</p>
                                            <p class="font-semibold text-sm">{{ $pengawasData['name'] }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Optional: You can show logs or other data next --}} -->
                    </div>
                @endforeach


                    @foreach ($structuredData as $userName => $data)
                        <div class="mb-8 border-b pb-4">
                            <!-- <h3 class="text-2xl font-bold text-gray-700">{{ $userName }}</h3> -->


                        <!-- Repair Machine Logs -->
                        @php
                            $selectedDate = request('date', now()->toDateString());
                            $selectedMachine = request('machine_name');
                            $allLogs = $data['repair_machine_logs'] ?? [];
                            
                            // Filter berdasarkan mesin saja, karena tanggal/shift sudah difilter di controller secara presisi
                            $filteredRepairLogs = collect($allLogs)->filter(function ($log) use ($selectedMachine) {
                                return !$selectedMachine || $log['machine_name'] === $selectedMachine;
                            });
                        @endphp

                        @if(isset($filteredRepairLogs) && count($filteredRepairLogs) > 0)
                            <div class="mt-8 mb-6">
                                <h4 class="text-md font-bold text-slate-700 mb-3 flex items-center space-x-2">
                                    <span>🔧 Repair Machine Logs</span>
                                    <span class="bg-slate-100 text-slate-700 text-xs px-2.5 py-0.5 rounded-full font-semibold">{{ count($filteredRepairLogs) }} Data</span>
                                </h4>
                                <div class="overflow-hidden border border-slate-100 rounded-xl shadow-sm bg-white">
                                    <table class="min-w-full divide-y divide-slate-100 text-xs">
                                        <thead class="bg-slate-50">
                                            <tr>
                                                <th scope="col" class="px-4 py-3 text-left font-bold text-slate-500 uppercase tracking-wider">Operator & Machine</th>
                                                <th scope="col" class="px-4 py-3 text-left font-bold text-slate-500 uppercase tracking-wider">Status</th>
                                                <th scope="col" class="px-4 py-3 text-left font-bold text-slate-500 uppercase tracking-wider">Start Time</th>
                                                <th scope="col" class="px-4 py-3 text-left font-bold text-slate-500 uppercase tracking-wider">End Time</th>
                                                <th scope="col" class="px-4 py-3 text-left font-bold text-slate-500 uppercase tracking-wider">Duration</th>
                                                <th scope="col" class="px-4 py-3 text-left font-bold text-slate-500 uppercase tracking-wider">Problem</th>
                                                <th scope="col" class="px-4 py-3 text-left font-bold text-slate-500 uppercase tracking-wider">Remark</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach ($filteredRepairLogs as $repairLog)
                                                <tr class="hover:bg-slate-50/50 transition-colors">
                                                    <td class="px-4 py-3">
                                                        <div class="flex items-center space-x-2.5">
                                                            <img src="{{ $repairLog['pic_profile_path'] }}" alt="{{ $repairLog['pic'] }}" class="w-8 h-8 rounded-full border border-slate-200 object-cover shadow-sm">
                                                            <div>
                                                                <div class="font-bold text-slate-800">{{ $repairLog['pic'] }}</div>
                                                                <div class="text-[10px] text-indigo-600 font-semibold uppercase">Machine: {{ $repairLog['machine_name'] }}</div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-3 whitespace-nowrap">
                                                        @if(!$repairLog['is_completed'])
                                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                                <span class="w-1.5 h-1.5 mr-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                                Ongoing
                                                            </span>
                                                        @elseif(($repairLog['status'] ?? '') === 'problem')
                                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                                <span class="w-1.5 h-1.5 mr-1.5 rounded-full bg-rose-500"></span>
                                                                Problem (&gt;30m)
                                                            </span>
                                                        @else
                                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                                <span class="w-1.5 h-1.5 mr-1.5 rounded-full bg-emerald-500"></span>
                                                                Safe (&le;30m)
                                                            </span>
                                                        @endif
                                                    </td>
                                                    <td class="px-4 py-3 text-slate-600 font-medium whitespace-nowrap">
                                                        {{ \Carbon\Carbon::parse($repairLog['start_time'])->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}
                                                    </td>
                                                    <td class="px-4 py-3 text-slate-600 font-medium whitespace-nowrap">
                                                        @if($repairLog['end_time'])
                                                            {{ \Carbon\Carbon::parse($repairLog['end_time'])->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}
                                                        @else
                                                            <span class="text-slate-400 italic font-normal">-</span>
                                                        @endif
                                                    </td>
                                                    <td class="px-4 py-3 font-semibold text-slate-800 whitespace-nowrap">
                                                        @if(!$repairLog['is_completed'])
                                                            <span class="text-amber-600 font-medium">{{ $repairLog['actual_time'] }} min (elapsed)</span>
                                                        @else
                                                            <span class="{{ ($repairLog['status'] ?? '') === 'problem' ? 'text-rose-600' : 'text-slate-700' }}">{{ $repairLog['actual_time'] }} min</span>
                                                        @endif
                                                    </td>
                                                    <td class="px-4 py-3 text-slate-700 font-medium max-w-[200px] truncate" title="{{ $repairLog['problem'] }}">
                                                        {{ $repairLog['problem'] }}
                                                    </td>
                                                    <td class="px-4 py-3 text-slate-600 italic max-w-[200px] truncate" title="{{ $repairLog['remark'] ?: 'No remark' }}">
                                                        {{ $repairLog['remark'] ?: '-' }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @else
                            <div class="mt-8 mb-6 p-4 border border-dashed border-slate-200 rounded-xl bg-slate-50/50 text-center text-slate-400 text-xs italic">
                                No Repair Machine Logs Available for {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}
                            </div>
                        @endif

                            <!-- Mould Change Log -->
                            <h4 class="text-lg font-semibold mt-4">Mould Change Summary</h4>
                            <div class="grid grid-cols-3 gap-4">
                                <div class="bg-blue-200 p-4 rounded-lg">
                                    <p class="text-xl font-semibold">{{ count($data['mould_change_log']) }}</p>
                                    <p>Total Mould Changes</p>
                                </div>
                                @php
                                    $totalDowntime = array_sum(array_column(array_merge($data['mould_change_log'], $data['adjust_machine_logs']), 'actual_time'));
                                @endphp

                                <div class="bg-green-200 p-4 rounded-lg">
                                    <p class="text-xl font-semibold">{{ $totalDowntime }} min</p>
                                    <p>Total Downtime</p>
                                </div>
                            
                            </div>

                           <!-- Button to show details -->
                            <button id="showDetails"
                                class="mt-4 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                                View Details
                            </button>

                            <!-- Modal -->
                            <div id="detailModal"
                                class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900 bg-opacity-50 hidden">

                                <!-- Modal Box -->
                                <div class="bg-white rounded-lg shadow-lg w-11/12 md:w-3/4 max-h-[90vh] flex flex-col">

                                    <!-- Header -->
                                    <div class="p-6 border-b">
                                        <h2 class="text-lg font-bold">
                                            Mould Change & Adjusting Machine Details
                                        </h2>
                                    </div>

                                    <!-- Scrollable Content -->
                                    <div class="p-6 overflow-y-auto flex-1">
                                        <div class="overflow-x-auto">
                                            <table class="w-full border-collapse border border-gray-300 text-sm">
                                                <thead class="bg-gray-200 sticky top-0 z-10">
                                                    <tr>
                                                        <th class="border px-4 py-2">Machine</th>
                                                        <th class="border px-4 py-2">Item Code</th>
                                                        <th class="border px-4 py-2">Start Time</th>
                                                        <th class="border px-4 py-2">End Time</th>
                                                        <th class="border px-4 py-2">Predicted Time (min)</th>
                                                        <th class="border px-4 py-2">Actual Time (min)</th>
                                                        <th class="border px-4 py-2">PIC</th>
                                                        <th class="border px-4 py-2">Remark</th>
                                                        <th class="border px-4 py-2">Status</th>
                                                        <th class="border px-4 py-2">Type</th>
                                                        <th class="border px-4 py-2">NG Adjuster</th>
                                                        <th class="border px-4 py-2">Foto</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @php
                                                        $combinedLogs = array_merge(
                                                            $data['mould_change_log'],
                                                            $data['adjust_machine_logs']
                                                        );

                                                        usort($combinedLogs, fn ($a, $b) =>
                                                            strcmp($a['item_code'], $b['item_code'])
                                                        );
                                                    @endphp

                                                    @foreach ($combinedLogs as $log)
                                                        <tr class="{{ ($log['status'] ?? '') === 'problem'
                                                            ? 'bg-red-200'
                                                            : 'bg-green-200' }}">
                                                            <td class="border px-4 py-2">{{ $log['machine_name'] }}</td>
                                                            <td class="border px-4 py-2">{{ $log['item_code'] }}</td>
                                                            <td class="border px-4 py-2">
                                                                {{ \Carbon\Carbon::parse($log['start_time'])
                                                                    ->setTimezone('Asia/Jakarta')
                                                                    ->format('Y-m-d H:i') }}
                                                            </td>
                                                            <td class="border px-4 py-2">
                                                                {{ \Carbon\Carbon::parse($log['end_time'])
                                                                    ->setTimezone('Asia/Jakarta')
                                                                    ->format('Y-m-d H:i') }}
                                                            </td>
                                                            <td class="border px-4 py-2">
                                                                {{ $log['predicted_time'] }} Min
                                                            </td>
                                                            <td class="border px-4 py-2">
                                                                {{ $log['actual_time'] }} Min
                                                            </td>
                                                            <td class="border px-4 py-2">{{ $log['pic'] }}</td>
                                                            <td class="border px-4 py-2">{{ $log['remark'] }}</td>
                                                            <td class="border px-4 py-2 font-bold">
                                                                {{ ucfirst($log['status'] ?? 'N/A') }}
                                                            </td>
                                                            <td class="border px-4 py-2 font-bold">
                                                                {{ in_array($log, $data['mould_change_log'], true)
                                                                    ? 'Mould Change'
                                                                    : 'Adjusting Machine' }}
                                                            </td>
                                                            <td class="border px-4 py-2 text-center">
                                                                @if(($log['total_ng'] ?? 0) > 0)
                                                                    <span class="inline-block bg-red-100 text-red-700 font-bold px-2 py-0.5 rounded text-xs">
                                                                        {{ $log['total_ng'] }} pcs
                                                                    </span>
                                                                    @if(!empty($log['ng_details']))
                                                                        <div class="text-[10px] text-gray-700 mt-1 text-left space-y-0.5 bg-white/70 p-1 rounded border border-red-200">
                                                                            @foreach($log['ng_details'] as $ng)
                                                                                <div>• {{ $ng['type'] }}: <strong>{{ $ng['quantity'] }}</strong></div>
                                                                            @endforeach
                                                                        </div>
                                                                    @endif
                                                                @else
                                                                    <span class="text-gray-400">-</span>
                                                                @endif
                                                            </td>
                                                            <td class="border px-4 py-2">
                                                                <img src="{{ asset($log['pic_profile_path']) }}"
                                                                    alt="{{ $log['pic'] }}"
                                                                    class="w-8 h-8 rounded-full object-cover">
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <!-- Footer -->
                                    <div class="p-4 border-t flex justify-end">
                                        <button id="closeModal"
                                            class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                                            Close
                                        </button>
                                    </div>

                                </div>
                            </div>



                            

                            <div id="photoModal" class="fixed inset-0 flex items-center justify-center bg-gray-900 bg-opacity-50 hidden">
                                <div class="bg-white p-6 rounded-lg shadow-lg relative">
                                    <!-- Close Button -->
                                    <button id="closePhotoModal" class="absolute top-2 right-2 bg-red-500 text-white px-3 py-1 rounded-full">
                                        &times;
                                    </button>
                                    
                                    <!-- Image -->
                                    <img id="modalPhoto" src="" alt="Mould Change Photo" class="max-w-full max-h-screen cursor-pointer transition-transform transform hover:scale-125">
                                </div>
                            </div>

                            <div class="p-4 bg-yellow-100 border-l-4 border-yellow-500 text-yellow-900 rounded shadow-sm mb-4">
                                <h3 class="text-lg font-bold mb-2">📝 Catatan Penting</h3>

                                @php
                                    $remarks = collect($data['daily_item_code'])->filter(fn($dic) => !empty($dic['remark']));
                                @endphp

                                @if ($remarks->isNotEmpty())
                                    <ul class="list-disc list-inside space-y-2 text-sm">
                                        @foreach ($remarks as $dic)
                                            <li>
                                                <strong>Shift {{ $dic['shift'] }} - {{ $dic['item_code'] }}:</strong><br>
                                                {!! nl2br(e($dic['remark'])) !!}
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="italic text-sm text-gray-600">Tidak ada remark hari ini.</p>
                                @endif
                            </div>

                            <!-- Hourly Remarks -->
                            @if(count($data['hourly_remarks']) > 0)
                                <h4 class="text-lg font-bold text-slate-800 mt-8 mb-4 flex items-center space-x-2">
                                    <span class="w-2.5 h-5 bg-indigo-600 rounded-sm"></span>
                                    <span>Hourly Remarks</span>
                                </h4>
                                <div class="rounded-2xl border border-slate-200 shadow-sm bg-white mt-2 relative">
                                    <table class="w-full text-sm text-left text-slate-600 border-collapse">
                                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase text-xs tracking-wider rounded-t-2xl">
                                            <tr>
                                                <th class="px-4 py-3.5">PIC</th>
                                                <th class="px-4 py-3.5">Item Code</th>
                                                <th class="px-4 py-3.5">Dibuat Jam</th>
                                                <th class="px-4 py-3.5 text-center">Time Range</th>
                                                <th class="px-4 py-3.5 text-center">Shift</th>
                                                <th class="px-4 py-3.5 text-center">Target</th>
                                                <th class="px-4 py-3.5 text-center">Actual Scan</th>
                                                <th class="px-4 py-3.5 text-center">Actual Production</th>
                                                <th class="px-4 py-3.5 text-center">NG</th>
                                                <th class="px-4 py-3.5 text-center">Status</th>
                                                <th class="px-4 py-3.5">Remark</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                        @php
                                            $currentShift = null;
                                            $totalActual = 0;
                                        @endphp

                                        @foreach ($data['hourly_remarks'] as $index => $remark)
                                            @php
                                                $pct = 0;
                                                $actualProd = $remark['actual_production'] ?? 0;
                                                if ($remark['target'] > 0) {
                                                    $pct = round(($actualProd / $remark['target']) * 100, 1);
                                                }

                                                // Penentuan warna status dinamis
                                                if ($pct >= 100) {
                                                    $borderIndicator = 'border-l-4 border-l-emerald-500';
                                                    $badgeClass = 'bg-emerald-100 text-emerald-800 border border-emerald-200';
                                                    $textClass = 'text-emerald-600';
                                                    $statusText = '✓ Achieved';
                                                } elseif ($pct >= 50) {
                                                    $borderIndicator = 'border-l-4 border-l-amber-500';
                                                    $badgeClass = 'bg-amber-100 text-amber-800 border border-amber-200';
                                                    $textClass = 'text-amber-600';
                                                    $statusText = '✗ Not Achieved';
                                                } else {
                                                    $borderIndicator = 'border-l-4 border-l-rose-500';
                                                    $badgeClass = 'bg-rose-100 text-rose-800 border border-rose-200';
                                                    $textClass = 'text-rose-600';
                                                    $statusText = '✗ Not Achieved';
                                                }

                                                // Cek jika ganti shift
                                                if ($currentShift !== $remark['shift']) {
                                                    $currentShift = $remark['shift'];
                                                    $totalActual = 0;
                                                }

                                                $totalActual += $actualProd;
                                            @endphp

                                            <tr class="hover:bg-slate-50/70 transition-colors {{ $borderIndicator }}">
                                                <td class="px-4 py-3.5 relative">
                                                    @if(($remark['pics_count'] ?? 1) > 1)
                                                        <div class="relative inline-block pic-dropdown-container">
                                                            <button type="button" 
                                                                class="pic-dropdown-btn flex items-center space-x-2 text-left p-1 -m-1 rounded-lg hover:bg-indigo-50/80 focus:outline-none focus:ring-2 focus:ring-indigo-300 transition-all cursor-pointer group"
                                                                title="Klik untuk melihat {{ $remark['pics_count'] }} PIC">
                                                                
                                                                <!-- Avatar Stack -->
                                                                <div class="flex -space-x-2 overflow-hidden flex-shrink-0">
                                                                    @foreach(array_slice($remark['pics'], 0, 2) as $p)
                                                                        <img src="{{ $p['profile_path'] }}" alt="{{ $p['name'] }}" class="inline-block w-7 h-7 rounded-full ring-2 ring-white object-cover shadow-xs">
                                                                    @endforeach
                                                                </div>

                                                                <!-- Primary Name & Badge -->
                                                                <div class="flex items-center space-x-1.5">
                                                                    <span class="font-semibold text-slate-800 text-xs sm:text-sm group-hover:text-indigo-700 transition-colors">{{ $remark['pic'] }}</span>
                                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-100 text-indigo-700 border border-indigo-200 group-hover:bg-indigo-200 transition-colors shadow-2xs">
                                                                        +{{ count($remark['pics']) - 1 }}
                                                                        <svg class="w-3 h-3 ml-0.5 transform transition-transform group-hover:translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                                                        </svg>
                                                                    </span>
                                                                </div>
                                                            </button>

                                                            <!-- Dropdown Menu -->
                                                            <div class="pic-dropdown-menu hidden absolute left-0 {{ $loop->remaining < 2 && count($data['hourly_remarks']) > 2 ? 'bottom-full mb-2' : 'top-full mt-2' }} z-50 w-64 bg-white rounded-xl shadow-2xl border border-slate-200 p-2.5 transition-all transform origin-top-left">
                                                                <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-100 px-1">
                                                                    <div class="flex items-center space-x-1.5">
                                                                        <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                                                                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Daftar PIC ({{ $remark['pics_count'] }})</span>
                                                                    </div>
                                                                    <span class="text-[10px] text-slate-400 font-medium">Shift {{ $remark['shift'] }}</span>
                                                                </div>
                                                                <div class="space-y-1.5">
                                                                    @foreach($remark['pics'] as $p)
                                                                        <div class="flex items-center space-x-2.5 p-1.5 rounded-lg hover:bg-slate-50 transition-colors border border-transparent hover:border-slate-100">
                                                                            <img src="{{ $p['profile_path'] }}" alt="{{ $p['name'] }}" class="w-8 h-8 rounded-full object-cover border border-slate-200 shadow-xs flex-shrink-0">
                                                                            <div class="min-w-0 flex-1">
                                                                                <div class="text-xs font-bold text-slate-800 truncate">{{ $p['name'] }}</div>
                                                                                <div class="text-[10px] font-semibold text-indigo-600">{{ $p['role'] }}</div>
                                                                            </div>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @else
                                                        <div class="flex items-center space-x-2.5">
                                                            <img src="{{ $remark['pic_profile_path'] }}" alt="PIC Profile" class="w-8 h-8 rounded-full object-cover border border-slate-200 shadow-sm flex-shrink-0">
                                                            <span class="font-medium text-slate-800 text-xs sm:text-sm">{{ $remark['pic'] }}</span>
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3.5 font-mono text-xs font-semibold text-slate-700">{{ $remark['item_code'] }}</td>
                                                <td class="px-4 py-3.5 text-xs text-slate-500">
                                                    {{ \Carbon\Carbon::parse($remark['updated_at'])->format('d M, H:i') }}
                                                </td>
                                                <td class="px-4 py-3.5 text-center font-medium text-slate-700">{{ $remark['time_range'] }}</td>
                                                <td class="px-4 py-3.5 text-center">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-800">
                                                        {{ $remark['shift'] }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3.5 text-center font-mono text-slate-500">{{ $remark['target'] }}</td>
                                                <td class="px-4 py-3.5 text-center font-bold font-mono text-slate-700">{{ $remark['actual'] }}</td>
                                                <td class="px-4 py-3.5 text-center font-extrabold font-mono text-indigo-600">{{ $remark['actual_production'] ?? 0 }}</td>
                                                <td class="px-4 py-3.5 text-center">
                                                    <div class="inline-flex items-center space-x-1.5">
                                                        <span class="font-bold font-mono {{ ($remark['ng'] ?? 0) > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                                            {{ $remark['ng'] ?? 0 }}
                                                        </span>
                                                        @if(($remark['ng'] ?? 0) > 0)
                                                            <button 
                                                                class="bg-rose-50 hover:bg-rose-100 text-rose-700 text-[10px] px-1.5 py-0.5 rounded font-semibold border border-rose-200 transition"
                                                                onclick='showNgDetails(@json($remark["ng_details"]))'
                                                            >
                                                                Details
                                                            </button>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="px-4 py-3.5 text-center">
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold shadow-sm {{ $badgeClass }}">
                                                        {{ $statusText }}
                                                    </span>

                                                    <div class="text-[11px] font-bold mt-1.5 {{ $textClass }}">
                                                        {{ $pct }}%
                                                    </div>

                                                    @if(!empty($remark['is_multi_item']))
                                                    <div style="font-size:9px;" class="text-slate-400 mt-1">
                                                        combined: {{ min(round($remark['combined_actual_seconds'] / 60, 1), 60) }}m / 60m
                                                    </div>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3.5 text-slate-600 italic whitespace-normal break-words min-w-[200px]">{{ $remark['remark'] }}</td>
                                            </tr>

                                            <div id="ngDetailModal" class="fixed inset-0 hidden bg-black/40 justify-center items-center z-[100]">
                                                <div class="bg-white p-6 rounded-2xl shadow-xl w-96 max-w-full mx-4 border border-slate-100">
                                                    <h2 class="text-lg font-bold text-slate-800 mb-3 flex items-center space-x-2">
                                                        <span class="text-rose-500">⚠️</span>
                                                        <span>NG Details</span>
                                                    </h2>
                                                    <div id="ngDetailList" class="space-y-2 max-h-64 overflow-y-auto pr-1"></div>
                                                    <div class="mt-5 text-right">
                                                        <button onclick="closeNgDetailModal()" class="px-5 py-1.5 bg-slate-600 hover:bg-slate-700 text-white rounded-xl text-sm font-semibold transition">
                                                            Close
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>

                                            @php
                                                $nextShift = $data['hourly_remarks'][$index + 1]['shift'] ?? null;
                                                $isLastInShift = $nextShift !== $currentShift;
                                            @endphp

                                            @if ($isLastInShift)
                                                <tr class="bg-indigo-50/50 text-indigo-950 font-bold text-sm">
                                                    <td colspan="7" class="px-4 py-3 text-right">Total Actual (Shift {{ $currentShift }})</td>
                                                    <td class="px-4 py-3 text-center text-indigo-700 font-extrabold font-mono">{{ $totalActual }}</td>
                                                    <td colspan="3" class="px-4 py-3"></td>
                                                </tr>
                                            @endif
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <h4 class="text-lg font-semibold mt-6 mb-4">Hourly Remarks</h4>
                                <p class="text-gray-500">No Hourly Remarks Available</p>
                            @endif
                            
                            <!-- Hourly Production -->
                            <!-- <h4 class="text-lg font-semibold mt-6">Hourly Production</h4>
                                <div class="overflow-x-auto">
                                    <table class="w-full border-collapse border border-gray-300 mt-2">
                                        <thead class="bg-gray-200">
                                            <tr>
                                                <th class="border px-4 py-2">Hour</th>
                                                <th class="border px-4 py-2">Item Code</th>
                                                <th class="border px-4 py-2">Total Quantity</th>
                                                <th class="border px-4 py-2">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        @php
                                            $groupedHourly = [];
                                        @endphp

                                        @foreach ($data['hourly_production'] as $record)
                                            @php
                                                $hour = $record['hour'];
                                                $itemCode = $record['item_code'];
                                                $users = $record['users'];
                                                $totalQuantity = array_sum(array_column($users, 'quantity'));

                                                $groupedHourly[$hour][$itemCode] = [
                                                    'total_quantity' => $totalQuantity,
                                                    'users' => $users
                                                ];
                                            @endphp
                                        @endforeach

                                        @foreach ($groupedHourly as $hour => $itemGroups)
                                            @foreach ($itemGroups as $itemCode => $dataSet)
                                                <tr>
                                                    <td class="border px-4 py-2 font-bold">{{ $hour }}</td>
                                                    <td class="border px-4 py-2">{{ $itemCode }}</td>
                                                    <td class="border px-4 py-2 font-bold">{{ $dataSet['total_quantity'] }}</td>
                                                    <td class="border px-4 py-2 text-center">
                                                        <button class="toggle-hourly-details bg-blue-500 text-white px-3 py-1 rounded-md" data-hour="{{ $hour }}" data-item="{{ $itemCode }}">
                                                            View Details
                                                        </button>
                                                    </td>
                                                </tr>
                                                <tr class="hourly-details hidden" id="details-{{ $hour }}-{{ $itemCode }}">
                                                    <td colspan="4">
                                                        <table class="w-full border-collapse border border-gray-300 mt-2">
                                                            <thead class="bg-gray-100">
                                                                <tr>
                                                                    <th class="border px-4 py-2">User</th>
                                                                    <th class="border px-4 py-2">Quantity</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach ($dataSet['users'] as $user => $userData)
                                                                    <tr>
                                                                        <td class="border px-4 py-2 flex items-center">
                                                                            <img src="{{ $userData['user_profile_path'] }}" alt="{{ $user }}" class="w-10 h-10 rounded-full mr-2">
                                                                            {{ $user }}
                                                                        </td>
                                                                        <td class="border px-4 py-2">{{ $userData['quantity'] }}</td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div> -->

                            <!-- Daily Item Code -->
                            <h4 class="text-lg font-semibold mt-6">Daily Item Code</h4>
                                <div class="overflow-x-auto">
                                    <table class="w-full border-collapse border border-gray-300 mt-2">
                                        <thead class="bg-gray-200">
                                            <tr>
                                                <th class="border px-4 py-2">Item Code</th>
                                                <th class="border px-4 py-2">Item Name</th>
                                                <th class="border px-4 py-2">Shift</th>
                                                <th class="border px-4 py-2">Planned Quantity</th>
                                                <th class="border px-4 py-2">Quantity Produksi</th>
                                                <th class="border px-4 py-2">Cycle Time</th>
                                                <th class="border px-4 py-2">SAP Cycle Time</th>
                                                <th class="border px-4 py-2">Start Time</th>
                                                <th class="border px-4 py-2">End Time</th>
                                                <th class="border px-4 py-2">Berat Purging</th>
                                                <th class="border px-4 py-2">Delivery Schedule</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($data['daily_item_code'] as $dailyItem)
                                                @php
                                                    $rowColor = ($dailyItem['total_scanned_quantity'] < $dailyItem['quantity']) 
                                                        ? 'bg-red-300' 
                                                        : 'bg-green-300';
                                                @endphp
                                                <tr class="{{ $rowColor }}">
                                                    <td class="border px-4 py-2">{{ $dailyItem['item_code'] }}</td>
                                                    <td class="border px-4 py-2">{{ $dailyItem['item_name'] }}</td>
                                                    <td class="border px-4 py-2">{{ $dailyItem['shift'] }}</td>
                                                    <td class="border px-4 py-2">{{ $dailyItem['quantity'] }}</td>
                                                    <td class="border px-4 py-2">{{ $dailyItem['total_scanned_quantity'] }}</td>
                                                    <td class="border px-4 py-2">{{ $dailyItem['cycle_time_seconds'] }} Detik </td>
                                                    <td class="border px-4 py-2">{{ $dailyItem['sap_cycle_time'] }} Detik </td>
                                                    <td class="border px-4 py-2">
                                                    {{ $dailyItem['start_date'] }} {{ \Carbon\Carbon::parse($dailyItem['start_time'])->subHours(7)->format('H:i') }}
                                                    </td>
                                                    <td class="border px-4 py-2">
                                                    {{ $dailyItem['end_date'] }} {{ \Carbon\Carbon::parse($dailyItem['end_time'])->subHours(7)->format('H:i') }}
                                                    </td>
                                                    <td class="border px-4 py-2 text-center font-semibold text-orange-600">
                                                        {{ !is_null($dailyItem['resin_usage']) ? $dailyItem['resin_usage'] . ' KG' : '-' }}
                                                    </td>
                                                   <td class="border px-4 py-2 text-center">
                                                        <button 
                                                            class="btn-delivery-schedule bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded"
                                                            data-item-code="{{ $dailyItem['item_code'] }}"
                                                            data-item-name="{{ $dailyItem['item_name'] }}"
                                                            data-delsched="{{ json_encode($dailyItem['delsched'] ?? []) }}">
                                                            <i class="fas fa-calendar-alt mr-1"></i> Schedule
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>


                                <div id="deliveryScheduleModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
                                    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white">
                                        <div class="flex justify-between items-center mb-4 border-b pb-3">
                                            <h3 class="text-xl font-semibold text-gray-800">
                                                <i class="fas fa-truck mr-2"></i>Delivery Schedule - <span id="modalItemCode"></span>
                                            </h3>
                                            <button 
                                                id="closeDeliverySchedule" 
                                                class="text-gray-600 hover:text-gray-800 text-2xl font-bold leading-none">
                                                &times;
                                            </button>
                                        </div>
                                        
                                        <div class="overflow-x-auto">
                                            <table class="w-full border-collapse border border-gray-300">
                                                <thead class="bg-gray-200">
                                                    <tr>
                                                        <th class="border px-4 py-2">Delivery Date</th>
                                                        <th class="border px-4 py-2">Item Code</th>
                                                        <th class="border px-4 py-2">Item Name</th>
                                                        <th class="border px-4 py-2">Outstanding</th>
                                                        <th class="border px-4 py-2">Packaging Code</th>
                                                        <th class="border px-4 py-2">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="deliveryScheduleBody">
                                                    <!-- Data will be populated by JavaScript -->
                                                </tbody>
                                            </table>
                                        </div>

                                        <div class="mt-4 text-right border-t pt-3">
                                            <button 
                                                id="closeDeliveryScheduleBtn" 
                                                class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-6 rounded">
                                                <i class="fas fa-times mr-1"></i> Close
                                            </button>
                                        </div>
                                    </div>
                                </div>

                            <!-- Scanned Data -->
                            <h4 class="text-lg font-semibold mt-6">Scanned Data</h4>
                                <div class="overflow-x-auto">
                                    <table class="w-full border-collapse border border-gray-300 mt-2">
                                        <thead class="bg-gray-200">
                                            <tr>
                                                <th class="border px-4 py-2">Item Code</th>
                                                <th class="border px-4 py-2">SPK Code</th>
                                                <th class="border px-4 py-2">Accumulated Quantity</th>
                                                <th class="border px-4 py-2">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        @php
                                            $spkSummary = []; // Store accumulated quantity per item_code and spk_code
                                            $spkDetails = []; // Store details per item_code and spk_code
                                        @endphp

                                        @foreach ($data['daily_item_code'] as $dailyItem)
                                            @foreach ($dailyItem['scanned_data'] as $scan)
                                                @php
                                                    // Gunakan item_code dari scanned_data, bukan dari dailyItem
                                                    $itemCode = $scan['item_code'];
                                                    $spkCode = $scan['spk_code'];
                                                    $spkKey = $itemCode . '-' . $spkCode; // Unique key per item + SPK

                                                    // Inisialisasi jika belum ada
                                                    if (!isset($spkSummary[$spkKey])) {
                                                        $spkSummary[$spkKey] = [
                                                            'item_code' => $itemCode,
                                                            'spk_code' => $spkCode,
                                                            'accumulated_quantity' => 0,
                                                        ];
                                                        $spkDetails[$spkKey] = [];
                                                    }

                                                    // Tambah kuantitas
                                                    $spkSummary[$spkKey]['accumulated_quantity'] += $scan['quantity'];

                                                    // Simpan detail
                                                    $spkDetails[$spkKey][] = [
                                                        'warehouse'   => $scan['warehouse'],
                                                        'quantity'    => $scan['quantity'],
                                                        'label'       => $scan['label'],
                                                        'user'        => $scan['user'],
                                                        'scanned_at'  => $scan['scanned_at'],
                                                        'pallet_id'   => $scan['pallet_id'] ?? null,
                                                        'pallet_status' => $scan['pallet_status'] ?? null,
                                                        'rack_position' => $scan['rack_position'] ?? null,
                                                        'pallet_assigned_at' => $scan['pallet_assigned_at'] ?? null,
                                                    ];
                                                @endphp
                                            @endforeach
                                        @endforeach


                                            @foreach ($spkSummary as $spkKey => $summary)
                                                <tr>
                                                    <td class="border px-4 py-2 font-bold">{{ $summary['item_code'] }}</td>
                                                    <td class="border px-4 py-2 font-bold">{{ $summary['spk_code'] }}</td>
                                                    <td class="border px-4 py-2 font-bold">{{ $summary['accumulated_quantity'] }}</td>
                                                    <td class="border px-4 py-2 text-center">
                                                        <button class="toggle-details bg-blue-500 text-white px-3 py-1 rounded-md" data-spk="{{ $spkKey }}">
                                                            View Details
                                                        </button>
                                                    </td>
                                                </tr>
                                                <tr class="spk-details hidden" id="details-{{ $spkKey }}">
                                                    <td colspan="4">
                                                        <table class="w-full border-collapse border border-gray-300 mt-2">
                                                            <thead class="bg-gray-100">
                                                                <tr>
                                                                    <th class="border px-4 py-2">Warehouse</th>
                                                                    <th class="border px-4 py-2">Quantity</th>
                                                                    <th class="border px-4 py-2">Label</th>
                                                                    <th class="border px-4 py-2">Pallet ID</th>
                                                                    <th class="border px-4 py-2">Status Store</th>
                                                                    <th class="border px-4 py-2">User</th>
                                                                    <th class="border px-4 py-2">Scanned At</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach ($spkDetails[$spkKey] as $detail)
                                                                    <tr>
                                                                        <td class="border px-4 py-2">{{ $detail['warehouse'] }}</td>
                                                                        <td class="border px-4 py-2">{{ $detail['quantity'] }}</td>
                                                                        <td class="border px-4 py-2 font-mono font-semibold">{{ $detail['label'] }}</td>
                                                                        <td class="border px-4 py-2 font-mono text-xs">
                                                                            @if (! empty($detail['pallet_id']))
                                                                                <span class="inline-flex items-center font-bold text-gray-800 bg-gray-100 border border-gray-300 px-2 py-0.5 rounded select-all">
                                                                                    {{ $detail['pallet_id'] }}
                                                                                </span>
                                                                            @else
                                                                                <span class="text-gray-400 italic text-xs">Belum di-Pallet</span>
                                                                            @endif
                                                                        </td>
                                                                        <td class="border px-4 py-2 text-xs">
                                                                            @if (empty($detail['pallet_id']))
                                                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-gray-100 text-gray-600 border border-gray-200">
                                                                                    Belum Dikirim
                                                                                </span>
                                                                            @elseif (! empty($detail['rack_position']))
                                                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-300">
                                                                                    Di Rak {{ $detail['rack_position'] }}
                                                                                </span>
                                                                            @elseif ($detail['pallet_status'] === 'TEMPORARY')
                                                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                                                                    Temporary (Transit)
                                                                                </span>
                                                                            @elseif ($detail['pallet_status'] === 'OUT')
                                                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-rose-50 text-rose-800 border border-rose-300">
                                                                                    OUT
                                                                                </span>
                                                                            @else
                                                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                                                                    Terkirim (Menunggu Rak)
                                                                                </span>
                                                                            @endif
                                                                        </td>
                                                                        <td class="border px-4 py-2">{{ $detail['user'] }}</td>
                                                                        <td class="border px-4 py-2">{{ $detail['scanned_at'] }}</td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                            <!-- IPQC Period Summary -->
                            <div class="mt-8">
                                <div class="flex items-center justify-between mb-3">
                                    <h4 class="text-lg font-semibold text-slate-800">IPQC Period Summary</h4>
                                    <span class="text-xs font-medium text-slate-500">
                                        {{ count($data['ipqc_reports'] ?? []) }} {{ count($data['ipqc_reports'] ?? []) === 1 ? 'Report' : 'Reports' }}
                                    </span>
                                </div>

                                @if (! empty($data['ipqc_reports']))
                                    <div class="space-y-4">
                                        @foreach ($data['ipqc_reports'] as $ipqc)
                                            <div class="border border-slate-200 rounded-lg overflow-hidden bg-white">
                                                <div class="bg-slate-50 px-4 py-2.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-sm">
                                                    <div class="flex flex-wrap items-center gap-3">
                                                        <a href="{{ route('inspection-reports.show', $ipqc['id']) }}"
                                                           target="_blank"
                                                           rel="noopener noreferrer"
                                                           class="font-semibold text-blue-700 hover:text-blue-900 hover:underline">
                                                            {{ $ipqc['document_number'] }}
                                                        </a>
                                                        <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-800 text-xs font-semibold">
                                                            Shift {{ $ipqc['shift'] }}
                                                        </span>
                                                        <span class="text-slate-700 font-medium">
                                                            {{ $ipqc['part_number'] }}
                                                            @if (! empty($ipqc['part_name']))
                                                                <span class="text-slate-500 font-normal">- {{ $ipqc['part_name'] }}</span>
                                                            @endif
                                                        </span>
                                                    </div>
                                                    <div class="flex flex-wrap items-center gap-3 text-xs">
                                                        <span class="text-slate-600">
                                                            Inspector: <span class="font-semibold text-slate-800">{{ $ipqc['inspector'] }}</span>
                                                        </span>
                                                        @if ($ipqc['std_cycle_time'] !== '-')
                                                            <span class="text-slate-600">
                                                                Std CT: <span class="font-semibold text-slate-800">{{ $ipqc['std_cycle_time'] }}s</span>
                                                            </span>
                                                        @endif
                                                        <span class="text-emerald-700 font-semibold">Pass: {{ number_format($ipqc['total_pass']) }}</span>
                                                        <span class="text-rose-700 font-semibold">Reject: {{ number_format($ipqc['total_reject']) }}</span>
                                                        @if (strtolower((string) $ipqc['status']) === 'submitted')
                                                            <span class="px-2 py-0.5 rounded border border-emerald-300 bg-emerald-50 text-emerald-800 font-semibold">
                                                                Submitted
                                                            </span>
                                                        @else
                                                            <span class="px-2 py-0.5 rounded border border-amber-300 bg-amber-50 text-amber-800 font-semibold">
                                                                Draft
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>

                                                <table class="w-full table-fixed border-collapse text-xs">
                                                    <thead class="bg-slate-100 text-slate-700">
                                                        <tr>
                                                            <th class="w-[8%] border-b border-slate-200 px-2 py-2 text-left font-semibold">Period</th>
                                                            <th class="w-[14%] border-b border-slate-200 px-2 py-2 text-left font-semibold">Window</th>
                                                            <th class="w-[10%] border-b border-slate-200 px-2 py-2 text-right font-semibold">Pass</th>
                                                            <th class="w-[10%] border-b border-slate-200 px-2 py-2 text-right font-semibold">Reject</th>
                                                            <th class="w-[16%] border-b border-slate-200 px-2 py-2 text-left font-semibold">Appearance</th>
                                                            <th class="w-[14%] border-b border-slate-200 px-2 py-2 text-left font-semibold">Fitting</th>
                                                            <th class="w-[14%] border-b border-slate-200 px-2 py-2 text-right font-semibold">Weight</th>
                                                            <th class="w-[14%] border-b border-slate-200 px-2 py-2 text-right font-semibold">Actual CT</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-slate-200">
                                                        @forelse ($ipqc['periods'] as $period)
                                                            <tr class="hover:bg-slate-50">
                                                                <td class="px-2 py-2 font-semibold text-slate-800">P{{ $period['period'] }}</td>
                                                                <td class="px-2 py-2 text-slate-600">{{ $period['start_time'] }} - {{ $period['end_time'] }}</td>
                                                                <td class="px-2 py-2 text-right font-semibold text-emerald-700">{{ number_format($period['pass_qty']) }}</td>
                                                                <td class="px-2 py-2 text-right font-semibold {{ $period['reject_qty'] > 0 ? 'text-rose-700' : 'text-slate-600' }}">{{ number_format($period['reject_qty']) }}</td>
                                                                <td class="px-2 py-2 text-slate-700 truncate" title="{{ $period['appearance'] }}">{{ $period['appearance'] }}</td>
                                                                <td class="px-2 py-2 text-slate-700 truncate" title="{{ $period['fitting_test'] }}">{{ $period['fitting_test'] }}</td>
                                                                <td class="px-2 py-2 text-right text-slate-700">
                                                                    {{ $period['weight'] !== '-' ? $period['weight'] . ($period['weight_uom'] ? ' ' . $period['weight_uom'] : '') : '-' }}
                                                                </td>
                                                                <td class="px-2 py-2 text-right text-slate-700">
                                                                    {{ $period['actual_cycle_time'] !== '-' ? $period['actual_cycle_time'] . 's' : '-' }}
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="8" class="px-3 py-3 text-center text-slate-500">
                                                                    No period entries recorded yet.
                                                                </td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="border border-slate-200 rounded-lg bg-slate-50 px-4 py-4 text-sm text-slate-500 text-center">
                                        No IPQC inspection reports linked to this machine's schedule for this date.
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endif

            </div>
        </div>
    </div>

    <!-- Modal for long mould changes (>20m) -->
    <div id="longMouldModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900 bg-opacity-50 hidden">

        <!-- Modal Box -->
        <div class="bg-white rounded-lg shadow-lg w-11/12 md:w-3/4 max-h-[90vh] flex flex-col">

            <!-- Header -->
            <div class="p-6 border-b bg-gradient-to-r from-red-600 to-rose-700 text-white rounded-t-lg">
                <h2 class="text-lg font-bold flex items-center space-x-2">
                    <span>⚠️ Mould Changes Exceeding 20 Minutes ({{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }})</span>
                </h2>
            </div>

            <!-- Scrollable Content -->
            <div class="p-6 overflow-y-auto flex-1">
                @if(isset($longMouldChanges) && count($longMouldChanges) > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse border border-gray-300 text-sm">
                            <thead class="bg-gray-100 sticky top-0 z-10">
                                <tr>
                                    <th class="border px-4 py-2 text-left">Machine</th>
                                    <th class="border px-4 py-2 text-left">Item Code</th>
                                    <th class="border px-4 py-2 text-left">Start Time</th>
                                    <th class="border px-4 py-2 text-left">End Time</th>
                                    <th class="border px-4 py-2 text-center">Predicted (min)</th>
                                    <th class="border px-4 py-2 text-center">Actual (min)</th>
                                    <th class="border px-4 py-2 text-left">PIC</th>
                                    <th class="border px-4 py-2 text-left">Remark</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($longMouldChanges as $log)
                                    <tr class="bg-red-50 hover:bg-red-100 transition-colors">
                                        <td class="border px-4 py-2 font-semibold text-slate-800">{{ $log['machine_name'] }}</td>
                                        <td class="border px-4 py-2 font-mono text-xs">{{ $log['item_code'] }}</td>
                                        <td class="border px-4 py-2 text-slate-600">
                                            {{ \Carbon\Carbon::parse($log['start_time'])
                                                ->setTimezone('Asia/Jakarta')
                                                ->format('Y-m-d H:i') }}
                                        </td>
                                        <td class="border px-4 py-2 text-slate-600">
                                            {{ \Carbon\Carbon::parse($log['end_time'])
                                                ->setTimezone('Asia/Jakarta')
                                                ->format('Y-m-d H:i') }}
                                        </td>
                                        <td class="border px-4 py-2 text-center text-slate-500">
                                            {{ $log['predicted_time'] }} Min
                                        </td>
                                        <td class="border px-4 py-2 text-center font-bold text-red-600">
                                            {{ $log['actual_time'] }} Min
                                        </td>
                                        <td class="border px-4 py-2">
                                            <div class="flex items-center space-x-2">
                                                <img src="{{ asset($log['pic_profile_path']) }}"
                                                     alt="{{ $log['pic'] }}"
                                                     class="w-6 h-6 rounded-full object-cover">
                                                <span>{{ $log['pic'] }}</span>
                                            </div>
                                        </td>
                                        <td class="border px-4 py-2 text-slate-700 italic">{{ $log['remark'] ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-center text-gray-500 py-8">No mould changes exceeding 20 minutes found for this day.</p>
                @endif
            </div>

            <!-- Footer -->
            <div class="p-4 border-t flex justify-end">
                <button id="closeLongMouldModal"
                    class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                    Close
                </button>
            </div>

        </div>
    </div>

    <!-- Modal for Zero Actual Production Hourly Remarks -->
    <div id="zeroActualModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900 bg-opacity-50 hidden">

        <!-- Modal Box -->
        <div class="bg-white rounded-2xl shadow-2xl w-11/12 md:w-3/4 max-h-[90vh] flex flex-col border border-gray-100 overflow-hidden transform transition-all duration-300 scale-100">

            <!-- Header -->
            <div class="p-6 border-b bg-gradient-to-r from-amber-500 to-orange-600 text-white flex justify-between items-center">
                <div>
                    <h2 class="text-xl font-bold flex items-center space-x-2">
                        <span>📉 Hourly Remarks (Actual Produksi = 0)</span>
                    </h2>
                    <p class="text-amber-100 text-xs mt-1">Jadwal Tanggal: {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}</p>
                </div>
                <button id="closeZeroActualBtnTop" class="text-white hover:text-amber-200 transition-colors text-2xl font-semibold">&times;</button>
            </div>

            <!-- Scrollable Content -->
            <div class="p-6 overflow-y-auto flex-1 bg-slate-50">
                @if(isset($zeroActualRemarks) && count($zeroActualRemarks) > 0)
                    <div class="overflow-hidden rounded-xl border border-gray-200 shadow-sm bg-white">
                        <table class="w-full text-sm text-gray-700">
                            <thead class="bg-slate-100 border-b border-gray-200 text-slate-700 font-semibold uppercase text-xs tracking-wider sticky top-0 z-10">
                                <tr>
                                    <th class="px-5 py-3 text-center">Shift</th>
                                    <th class="px-5 py-3 text-left">Machine</th>
                                    <th class="px-5 py-3 text-left">Item Code</th>
                                    <th class="px-5 py-3 text-left">Item Name</th>
                                    <th class="px-5 py-3 text-center">Time Range</th>
                                    <th class="px-5 py-3 text-center">Target</th>
                                    <th class="px-5 py-3 text-center">Actual Production</th>
                                    <th class="px-5 py-3 text-center">NG</th>
                                    <th class="px-5 py-3 text-left">PIC</th>
                                    <th class="px-5 py-3 text-left">Remark</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($zeroActualRemarks as $remark)
                                    <tr class="hover:bg-amber-50/40 transition-colors">
                                        <td class="px-5 py-4 text-center">
                                            <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                                                Shift {{ $remark['shift'] }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-4 font-semibold text-slate-800">{{ $remark['machine_name'] }}</td>
                                        <td class="px-5 py-4 font-mono text-xs text-indigo-600 font-semibold">{{ $remark['item_code'] }}</td>
                                        <td class="px-5 py-4 text-slate-600 max-w-xs truncate" title="{{ $remark['item_name'] }}">{{ $remark['item_name'] }}</td>
                                        <td class="px-5 py-4 text-center font-medium text-slate-600 bg-slate-50/50">{{ $remark['time_range'] }}</td>
                                        <td class="px-5 py-4 text-center text-slate-500 font-mono">{{ $remark['target'] }}</td>
                                        <td class="px-5 py-4 text-center font-bold text-slate-700 font-mono">{{ $remark['actual_production'] }}</td>
                                        <td class="px-5 py-4 text-center font-bold text-rose-600 font-mono">{{ $remark['ng'] }}</td>
                                        <td class="px-5 py-4 relative">
                                            @if(($remark['pics_count'] ?? 1) > 1)
                                                <div class="relative inline-block pic-dropdown-container">
                                                    <button type="button" 
                                                        class="pic-dropdown-btn flex items-center space-x-2 text-left p-1 -m-1 rounded-lg hover:bg-indigo-50/80 focus:outline-none focus:ring-2 focus:ring-indigo-300 transition-all cursor-pointer group"
                                                        title="Klik untuk melihat {{ $remark['pics_count'] }} PIC">
                                                        <div class="flex -space-x-2 overflow-hidden flex-shrink-0">
                                                            @foreach(array_slice($remark['pics'], 0, 2) as $p)
                                                                <img src="{{ asset($p['profile_path']) }}" alt="{{ $p['name'] }}" class="inline-block w-6 h-6 rounded-full ring-2 ring-white object-cover shadow-xs">
                                                            @endforeach
                                                        </div>
                                                        <div class="flex items-center space-x-1.5">
                                                            <span class="font-medium text-slate-700 text-xs group-hover:text-indigo-700 transition-colors">{{ $remark['pic'] }}</span>
                                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-100 text-indigo-700 border border-indigo-200 group-hover:bg-indigo-200 transition-colors shadow-2xs">
                                                                +{{ count($remark['pics']) - 1 }}
                                                                <svg class="w-3 h-3 ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                                                </svg>
                                                            </span>
                                                        </div>
                                                    </button>
                                                    <div class="pic-dropdown-menu hidden absolute left-0 top-full mt-2 z-50 w-60 bg-white rounded-xl shadow-2xl border border-slate-200 p-2.5 transition-all">
                                                        <div class="flex items-center justify-between pb-1.5 mb-1.5 border-b border-slate-100 px-1">
                                                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Daftar PIC ({{ $remark['pics_count'] }})</span>
                                                        </div>
                                                        <div class="space-y-1">
                                                            @foreach($remark['pics'] as $p)
                                                                <div class="flex items-center space-x-2 p-1 rounded-lg hover:bg-slate-50">
                                                                    <img src="{{ asset($p['profile_path']) }}" alt="{{ $p['name'] }}" class="w-7 h-7 rounded-full object-cover border border-slate-200">
                                                                    <div class="min-w-0 flex-1">
                                                                        <div class="text-xs font-bold text-slate-800 truncate">{{ $p['name'] }}</div>
                                                                        <div class="text-[10px] text-indigo-600 font-semibold">{{ $p['role'] }}</div>
                                                                    </div>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </div>
                                            @else
                                                <div class="flex items-center space-x-2">
                                                    <img src="{{ asset($remark['pic_profile_path']) }}"
                                                         alt="{{ $remark['pic'] }}"
                                                         class="w-7 h-7 rounded-full object-cover border border-gray-200 shadow-sm">
                                                    <span class="font-medium text-slate-700 text-xs">{{ $remark['pic'] }}</span>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-5 py-4 text-slate-600 italic whitespace-normal break-words min-w-[200px]">{{ $remark['remark'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-12 bg-white rounded-xl border border-dashed border-gray-300">
                        <span class="text-4xl">🎉</span>
                        <p class="text-gray-500 font-medium mt-2">Tidak ada hourly remark dengan actual produksi 0 pada hari ini.</p>
                    </div>
                @endif
            </div>

            <!-- Footer -->
            <div class="p-4 border-t bg-slate-50 flex justify-end">
                <button id="closeZeroActualModal"
                    class="bg-slate-600 hover:bg-slate-700 text-white px-5 py-2 rounded-xl text-sm font-semibold shadow-sm transition-all">
                    Close
                </button>
            </div>

        </div>
    </div>


    <script type="module">
    $(document).ready(function() {
        // Handle delivery schedule button click
        $('.btn-delivery-schedule').click(function() {
            const itemCode = $(this).data('item-code');
            const itemName = $(this).data('item-name');
            const delSched = $(this).data('delsched');
            
            // Set modal title
            $('#modalItemCode').text(itemCode);
            
            // Populate table
            const tbody = $('#deliveryScheduleBody');
            tbody.empty();
            
            if (delSched && delSched.length > 0) {
                delSched.forEach(function(sched) {
                    const statusClass = sched.status === 'completed' ? 'bg-green-200 text-green-800' : 'bg-yellow-200 text-yellow-800';
                    const row = `
                        <tr class="hover:bg-gray-50">
                            <td class="border px-4 py-2">${sched.delivery_date || '-'}</td>
                            <td class="border px-4 py-2">${sched.item_code || '-'}</td>
                            <td class="border px-4 py-2">${sched.item_name || '-'}</td>
                            <td class="border px-4 py-2 text-right">${sched.outstanding || '-'}</td>
                            <td class="border px-4 py-2">${sched.packaging_code || '-'}</td>
                            <td class="border px-4 py-2">
                                <span class="px-3 py-1 rounded-full text-sm font-medium ${statusClass}">
                                    ${sched.status || '-'}
                                </span>
                            </td>
                        </tr>
                    `;
                    tbody.append(row);
                });
            } else {
                tbody.html(`
                    <tr>
                        <td colspan="6" class="border px-4 py-8 text-center text-gray-500">
                            <i class="fas fa-inbox text-4xl mb-2"></i>
                            <p>No delivery schedule available</p>
                        </td>
                    </tr>
                `);
            }
            
            // Show modal
            $('#deliveryScheduleModal').removeClass('hidden');
        });
        
        // Close modal handlers
        $('#closeDeliverySchedule, #closeDeliveryScheduleBtn').click(function() {
            $('#deliveryScheduleModal').addClass('hidden');
        });
        
        // Close when clicking outside modal
        $('#deliveryScheduleModal').click(function(e) {
            if (e.target.id === 'deliveryScheduleModal') {
                $(this).addClass('hidden');
            }
        });
        
        // Close on ESC key
        $(document).keydown(function(e) {
            if (e.key === 'Escape') {
                $('#deliveryScheduleModal').addClass('hidden');
            }
        });
    });
</script>


    <!-- <script type=module>
        $(document).ready(function() {
        $('#showDetails').click(function() {
            $('#detailModal').removeClass('hidden'); // Show modal
        });

        $('#closeModal').click(function() {
            $('#detailModal').addClass('hidden'); // Hide modal
        });
    }); -->



    <!-- JS -->
<script>
    const showBtn = document.getElementById('showDetails');
    const modal = document.getElementById('detailModal');
    const closeBtn = document.getElementById('closeModal');

    if (showBtn) {
        showBtn.addEventListener('click', () => {
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden'); // lock background scroll
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        });
    }

    if (modal) {
        // Click backdrop to close
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        });
    }

    // Long Mould Changes Modal JS
    const showLongMouldBtn = document.getElementById('showLongMouldModal');
    const longMouldModal = document.getElementById('longMouldModal');
    const closeLongMouldBtn = document.getElementById('closeLongMouldModal');

    if (showLongMouldBtn && longMouldModal) {
        showLongMouldBtn.addEventListener('click', () => {
            longMouldModal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        });

        if (closeLongMouldBtn) {
            closeLongMouldBtn.addEventListener('click', () => {
                longMouldModal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            });
        }

        longMouldModal.addEventListener('click', (e) => {
            if (e.target === longMouldModal) {
                longMouldModal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        });
    }

    // Zero Actual Production Modal JS
    const showZeroActualBtn = document.getElementById('showZeroActualModal');
    const zeroActualModal = document.getElementById('zeroActualModal');
    const closeZeroActualBtn = document.getElementById('closeZeroActualModal');
    const closeZeroActualBtnTop = document.getElementById('closeZeroActualBtnTop');

    if (showZeroActualBtn && zeroActualModal) {
        showZeroActualBtn.addEventListener('click', () => {
            zeroActualModal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        });

        const closeZeroActual = () => {
            zeroActualModal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        };

        if (closeZeroActualBtn) {
            closeZeroActualBtn.addEventListener('click', closeZeroActual);
        }
        if (closeZeroActualBtnTop) {
            closeZeroActualBtnTop.addEventListener('click', closeZeroActual);
        }

        zeroActualModal.addEventListener('click', (e) => {
            if (e.target === zeroActualModal) {
                closeZeroActual();
            }
        });
    }

    // ESC to close all modals
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (modal) modal.classList.add('hidden');
            if (longMouldModal) longMouldModal.classList.add('hidden');
            if (zeroActualModal) zeroActualModal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    });
</script>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll(".toggle-details").forEach(button => {
            button.addEventListener("click", function () {
                let spkCode = this.getAttribute("data-spk");
                let detailsRow = document.getElementById("details-" + spkCode);
                detailsRow.classList.toggle("hidden");
            });
        });
    });

    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll(".toggle-hourly-details").forEach(button => {
            button.addEventListener("click", function () {
                let hour = this.getAttribute("data-hour");
                let detailsRow = document.getElementById("details-" + hour);
                detailsRow.classList.toggle("hidden");
            });
        });
    });


    document.addEventListener("DOMContentLoaded", function () {
        const photoModal = document.getElementById("photoModal");
        const modalPhoto = document.getElementById("modalPhoto");
        const closePhotoModal = document.getElementById("closePhotoModal");

        if (!photoModal || !modalPhoto || !closePhotoModal) {
            return;
        }

        document.querySelectorAll(".show-photo").forEach(button => {
            button.addEventListener("click", function () {
                let photoUrl = this.getAttribute("data-photo");
                if (photoUrl) {
                    modalPhoto.src = photoUrl;
                    photoModal.classList.remove("hidden");
                }
            });
        });

        // Close when clicking the close button
        closePhotoModal.addEventListener("click", function () {
            photoModal.classList.add("hidden");
        });

        // Close when clicking outside the modal
        photoModal.addEventListener("click", function (event) {
            if (event.target === photoModal) {
                photoModal.classList.add("hidden");
            }
        });

        // Clicking the image zooms in
        modalPhoto.addEventListener("click", function () {
            this.classList.toggle("scale-150");
        });
    });


    document.querySelectorAll('.toggle-hourly-details').forEach(button => {
        button.addEventListener('click', () => {
            const hour = button.dataset.hour;
            const item = button.dataset.item;
            const row = document.getElementById(`details-${hour}-${item}`);
            if (row) {
                row.classList.toggle('hidden');
            }
        });
    });


    window.machineCombobox = function(machines, initialSelected) {
        return {
            machines: machines || [],
            selected: initialSelected || '',
            search: initialSelected || '',
            open: false,
            highlightedIndex: 0,
            get filtered() {
                const q = this.search.trim().toLowerCase();
                if (!q || q === this.selected.toLowerCase()) {
                    return this.machines;
                }
                return this.machines.filter(m => m.toLowerCase().includes(q));
            },
            onInput() {
                this.open = true;
                this.highlightedIndex = 0;
                const q = this.search.trim().toLowerCase();
                const exact = this.machines.find(m => m.toLowerCase() === q);
                this.selected = exact || '';
            },
            select(machine) {
                this.selected = machine;
                this.search = machine;
                this.open = false;
            },
            clear() {
                this.selected = '';
                this.search = '';
                this.highlightedIndex = 0;
                this.open = true;
            },
            moveDown() {
                if (!this.open) {
                    this.open = true;
                    return;
                }
                if (this.highlightedIndex < this.filtered.length - 1) {
                    this.highlightedIndex++;
                }
            },
            moveUp() {
                if (this.highlightedIndex > 0) {
                    this.highlightedIndex--;
                }
            }
        };
    };

    window.dateFilterControl = function(initialDate, today, yesterday) {
        return {
            dateValue: initialDate || today,
            today: today,
            yesterday: yesterday,
            setDate(val) {
                this.dateValue = val;
            },
            step(deltaDays) {
                const base = this.dateValue ? new Date(this.dateValue + 'T00:00:00') : new Date(this.today + 'T00:00:00');
                base.setDate(base.getDate() + deltaDays);
                const y = base.getFullYear();
                const m = String(base.getMonth() + 1).padStart(2, '0');
                const d = String(base.getDate()).padStart(2, '0');
                this.dateValue = `${y}-${m}-${d}`;
            }
        };
    };

    window.itemCodeLookup = function(searchUrl, machinesUrl, dashboardUrl) {
        return {
            query: '',
            suggestions: [],
            dropdownOpen: false,
            loadingSuggestions: false,
            selectedItem: '',
            machineRuns: [],
            loadingMachines: false,
            async fetchSuggestions() {
                const q = this.query.trim();
                if (!q) {
                    this.suggestions = [];
                    this.dropdownOpen = false;
                    return;
                }
                this.loadingSuggestions = true;
                this.dropdownOpen = true;
                try {
                    const res = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`);
                    this.suggestions = await res.json();
                } catch (e) {
                    this.suggestions = [];
                } finally {
                    this.loadingSuggestions = false;
                }
            },
            async selectItem(code) {
                this.selectedItem = code;
                this.query = code;
                this.dropdownOpen = false;
                this.loadingMachines = true;
                try {
                    const res = await fetch(`${machinesUrl}?item_code=${encodeURIComponent(code)}`);
                    this.machineRuns = await res.json();
                } catch (e) {
                    this.machineRuns = [];
                } finally {
                    this.loadingMachines = false;
                }
            },
            clear() {
                this.query = '';
                this.suggestions = [];
                this.dropdownOpen = false;
                this.selectedItem = '';
                this.machineRuns = [];
            },
            buildUrl(machine, date) {
                const url = new URL(dashboardUrl, window.location.origin);
                url.searchParams.set('machine_name', machine);
                url.searchParams.set('date', date);
                return url.toString();
            }
        };
    };


    function showNgDetails(ngDetails) {
        let container = document.getElementById("ngDetailList");
        let html = "";

        if (!ngDetails || ngDetails.length === 0) {
            html = `<p class="text-gray-500">No NG recorded.</p>`;
        } else {
            ngDetails.forEach(ng => {
                html += `
                    <div class="border p-2 rounded bg-gray-100">
                        <div class="font-semibold text-sm">${ng.ng_type}</div>
                        <div class="text-xs">Qty: ${ng.ng_quantity}</div>
                        <div class="text-xs text-gray-600">${ng.ng_remarks ?? ''}</div>
                    </div>
                `;
            });
        }

        container.innerHTML = html;

        document.getElementById("ngDetailModal").classList.remove("hidden");
        document.getElementById("ngDetailModal").classList.add("flex");
    }

    function closeNgDetailModal() {
        document.getElementById("ngDetailModal").classList.remove("flex");
        document.getElementById("ngDetailModal").classList.add("hidden");
    }

</script>

<!-- Modal Maintenance Checklist for Master Production Dashboard -->
<div id="masterMaintChecklistModal" class="fixed inset-0 z-50 overflow-y-auto hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div id="masterMaintBackdrop" onclick="closeMasterMaintChecklistModal()" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full border border-gray-100">
            <!-- Header Modal -->
            <div class="bg-slate-900 text-white px-6 py-5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-indigo-500/20 border border-indigo-400/30 flex items-center justify-center text-xl">
                        🛠️
                    </div>
                    <div>
                        <h3 class="text-base font-black tracking-tight uppercase italic text-white flex items-center gap-2">
                            Checklist Predictive Maintenance
                        </h3>
                        <p class="text-xs text-slate-400 font-medium">
                            Mesin: <span id="masterMaintMachineName" class="text-white font-bold">-</span> | Tanggal Laporan: <span id="masterMaintDisplayDate" class="text-indigo-300 font-bold">-</span>
                        </p>
                    </div>
                </div>
                <button type="button" onclick="closeMasterMaintChecklistModal()" class="text-slate-400 hover:text-white transition-colors p-2 rounded-xl hover:bg-slate-800">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Body Modal -->
            <div id="masterMaintModalBody" class="p-6 space-y-6 max-h-[70vh] overflow-y-auto">
                <div class="py-12 text-center text-gray-400 font-bold text-xs flex flex-col items-center gap-2">
                    <svg class="animate-spin h-6 w-6 text-indigo-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span>Mengambil data checklist...</span>
                </div>
            </div>

            <!-- Footer Modal -->
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex items-center justify-end">
                <button type="button" onclick="closeMasterMaintChecklistModal()" class="px-5 py-2.5 bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold text-xs rounded-xl transition-colors">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function openMasterMaintChecklistModal(machineId, machineName, selectedDate) {
    const modal = document.getElementById('masterMaintChecklistModal');
    const machineNameEl = document.getElementById('masterMaintMachineName');
    const displayDateEl = document.getElementById('masterMaintDisplayDate');
    const bodyEl = document.getElementById('masterMaintModalBody');

    machineNameEl.textContent = machineName;
    displayDateEl.textContent = selectedDate;
    modal.classList.remove('hidden');

    bodyEl.innerHTML = `
        <div class="py-12 text-center text-gray-400 font-bold text-xs flex flex-col items-center gap-2">
            <svg class="animate-spin h-6 w-6 text-indigo-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
            <span>Mengambil data checklist Predictive Maintenance...</span>
        </div>
    `;

    fetch(`/maintenance-checklist/today/${machineId}?date=${selectedDate}`)
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                bodyEl.innerHTML = `<div class="p-4 text-red-600 text-xs font-bold text-center">Gagal memuat data checklist.</div>`;
                return;
            }

            displayDateEl.textContent = data.display_date;

            if (!data.is_filled || !data.header) {
                bodyEl.innerHTML = `
                    <div class="py-12 px-6 text-center bg-amber-50 rounded-2xl border border-amber-200 space-y-2">
                        <div class="text-3xl">⏳</div>
                        <h4 class="text-sm font-black text-amber-800 uppercase">Belum Ada Data Checklist</h4>
                        <p class="text-xs text-amber-700 font-medium max-w-md mx-auto">
                            Checklist Predictive Maintenance untuk mesin <span class="font-bold text-amber-900">${machineName}</span> pada tanggal <span class="font-bold text-amber-900">${data.display_date}</span> belum diisi oleh tim Maintenance.
                        </p>
                    </div>
                `;
                return;
            }

            const header = data.header;
            const detailsMap = {};
            if (header.details) {
                header.details.forEach(d => { detailsMap[d.item_id] = d; });
            }

            let html = `
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-gray-50 p-4 rounded-2xl border border-gray-200/80 mb-4">
                    <div>
                        <span class="text-[10px] font-black uppercase text-gray-400 block mb-0.5">Prepared BY (PIC Maintenance)</span>
                        <span class="font-black text-gray-900 uppercase text-sm block">${header.prepared_by || '-'}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-black uppercase text-gray-400 block mb-0.5">Approved BY (Atasan)</span>
                        <span class="font-black text-slate-800 uppercase text-sm block">${header.approved_by || '-'}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-black uppercase text-gray-400 block mb-0.5">Jam Pengecekan</span>
                        <span class="font-black text-indigo-600 text-sm block">${header.check_time || '-'}</span>
                    </div>
                </div>
            `;

            const periods = ['Daily', 'Weekly', 'Two weeks'];
            const periodBadges = {
                'Daily': 'bg-blue-100 text-blue-800 border-blue-200',
                'Weekly': 'bg-purple-100 text-purple-800 border-purple-200',
                'Two weeks': 'bg-orange-100 text-orange-800 border-orange-200',
            };

            periods.forEach(p => {
                const groupItems = data.items.filter(i => i.period === p);
                if (groupItems.length === 0) return;

                html += `
                    <div class="border border-gray-200 rounded-2xl overflow-hidden bg-white shadow-2xs mb-4">
                        <div class="bg-gray-100/80 px-4 py-2.5 border-b border-gray-200 flex items-center justify-between">
                            <span class="text-xs font-black uppercase tracking-wider text-gray-700 flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black border ${periodBadges[p] || 'bg-gray-100'}">${p}</span>
                                <span>Pengecekan ${p} (${groupItems.length} Item)</span>
                            </span>
                        </div>
                        <div class="divide-y divide-gray-100 text-xs">
                `;

                groupItems.forEach(item => {
                    const d = detailsMap[item.id];
                    const val = d ? d.value : '-';
                    const isNormal = d ? d.is_normal : true;

                    let badgeHtml = '';
                    if (val === 'OK') {
                        badgeHtml = `<span class="px-3.5 py-1 rounded-xl bg-emerald-600 text-white font-black text-xs inline-block">✓ OK</span>`;
                    } else if (val === '-') {
                        badgeHtml = `<span class="px-3.5 py-1 rounded-xl bg-slate-100 text-slate-600 font-bold text-xs inline-block border border-slate-200">- Lewati</span>`;
                    } else if (!isNormal || val === 'NG') {
                        badgeHtml = `<span class="px-3.5 py-1 rounded-xl bg-red-600 text-white font-black text-xs inline-block animate-pulse shadow-sm">⚠️ ${val} ${item.unit || ''} (ABNORMAL)</span>`;
                    } else {
                        badgeHtml = `<span class="px-3.5 py-1 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-300 font-black text-xs inline-block">✓ ${val} ${item.unit || ''} (Normal)</span>`;
                    }

                    html += `
                        <div class="p-3 flex flex-col md:flex-row md:items-center justify-between gap-3 hover:bg-gray-50/50 transition-colors ${val !== '-' && (!isNormal || val === 'NG') ? 'bg-red-50/50' : ''}">
                            <div class="flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="font-black text-gray-400 text-[10px] w-5">${item.sort_order}.</span>
                                    <span class="font-bold text-gray-800 text-xs">${item.item_name}</span>
                                </div>
                                <div class="ml-7 text-[10px] text-gray-400 font-medium">
                                    Standar: <span class="text-gray-600 font-semibold">${item.standard}</span> | Kriteria: <span class="text-gray-600 font-semibold">${item.kriteria}</span>
                                </div>
                            </div>
                            <div class="ml-7 md:ml-0">
                                ${badgeHtml}
                            </div>
                        </div>
                    `;
                });

                html += `
                        </div>
                    </div>
                `;
            });

            bodyEl.innerHTML = html;
        })
        .catch(err => {
            console.error(err);
            bodyEl.innerHTML = `<div class="p-4 text-red-600 text-xs font-bold text-center">Terjadi kesalahan server saat mengambil data.</div>`;
        });
}

function closeMasterMaintChecklistModal() {
    const modal = document.getElementById('masterMaintChecklistModal');
    if (modal) modal.classList.add('hidden');
}

// Global click handler to toggle PIC dropdowns in Hourly Remarks
document.addEventListener('click', function (e) {
    const toggleBtn = e.target.closest('.pic-dropdown-btn');
    const container = e.target.closest('.pic-dropdown-container');

    if (toggleBtn) {
        e.preventDefault();
        e.stopPropagation();
        const parent = toggleBtn.closest('.pic-dropdown-container');
        const menu = parent ? parent.querySelector('.pic-dropdown-menu') : null;
        if (!menu) return;

        const isOpen = !menu.classList.contains('hidden');

        // Close all open dropdowns first
        document.querySelectorAll('.pic-dropdown-menu').forEach(m => m.classList.add('hidden'));

        // Toggle current dropdown
        if (!isOpen) {
            menu.classList.remove('hidden');
        }
    } else if (!container) {
        // Clicked outside any PIC dropdown container, close all
        document.querySelectorAll('.pic-dropdown-menu').forEach(m => m.classList.add('hidden'));
    }
});
</script>
</x-dashboard-layout>
