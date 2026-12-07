<x-dashboard-layout>
    <div class="h-screen overflow-hidden flex flex-col bg-slate-100 p-3 sm:p-4 gap-3"
         x-data="machineStatusWallboard(@js($machineStatuses), @js(route('djoni.dashboard.machine-status', ['format' => 'json'])), @js(route('djoni.dashboard')), @js($todayDate))">

        <!-- Compact Header Bar -->
        <header class="shrink-0 bg-white border border-slate-200 rounded-lg px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-3">
                <a href="{{ route('djoni.dashboard') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-md transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Dashboard</span>
                </a>
                <h1 class="text-base sm:text-lg font-bold text-slate-900">Machine Status</h1>
                <button type="button" @click="toggleLive()"
                        :class="live ? 'bg-emerald-50 text-emerald-800 border-emerald-300' : 'bg-slate-100 text-slate-600 border-slate-300'"
                        class="px-2 py-0.5 text-xs font-semibold border rounded transition"
                        title="Toggle 1-second live updates">
                    <span x-text="live ? 'Live' : 'Paused'">Live</span>
                </button>
                <select x-model="plantFilter"
                        aria-label="Filter by plant"
                        class="text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-md px-2.5 py-1 focus:border-slate-800 focus:ring-slate-800">
                    <option value="ALL">All Plants</option>
                    <template x-for="plant in availablePlants" :key="plant">
                        <option :value="plant" x-text="plant"></option>
                    </template>
                </select>
            </div>

            <!-- Status Filter Pills -->
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" @click="filter = 'all'"
                        :class="filter === 'all' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'"
                        class="px-3 py-1 text-xs font-semibold border rounded-md transition">
                    All (<span x-text="plantScopedMachines.length">{{ $machineStatuses->count() }}</span>)
                </button>
                <button type="button" @click="filter = 'active'"
                        :class="filter === 'active' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'"
                        class="px-3 py-1 text-xs font-semibold border rounded-md transition">
                    Active (<span x-text="activeCount">{{ $machineStatuses->where('status', '!=', 'idle')->count() }}</span>)
                </button>
                <button type="button" @click="filter = 'running'"
                        :class="filter === 'running' ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'"
                        class="px-3 py-1 text-xs font-semibold border rounded-md transition">
                    Running (<span x-text="countByStatus('running')">{{ $machineStatuses->where('status', 'running')->count() }}</span>)
                </button>
                <button type="button" @click="filter = 'mould_change'"
                        :class="filter === 'mould_change' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'"
                        class="px-3 py-1 text-xs font-semibold border rounded-md transition">
                    Mould Change (<span x-text="countByStatus('mould_change')">{{ $machineStatuses->where('status', 'mould_change')->count() }}</span>)
                </button>
                <button type="button" @click="filter = 'adjusting'"
                        :class="filter === 'adjusting' ? 'bg-sky-700 text-white border-sky-700' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'"
                        class="px-3 py-1 text-xs font-semibold border rounded-md transition">
                    Adjusting (<span x-text="countByStatus('adjusting')">{{ $machineStatuses->where('status', 'adjusting')->count() }}</span>)
                </button>
                <button type="button" @click="filter = 'repairing'"
                        :class="filter === 'repairing' ? 'bg-rose-700 text-white border-rose-700' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'"
                        class="px-3 py-1 text-xs font-semibold border rounded-md transition">
                    Repairing (<span x-text="countByStatus('repairing')">{{ $machineStatuses->where('status', 'repairing')->count() }}</span>)
                </button>
                <button type="button" @click="filter = 'idle'"
                        :class="filter === 'idle' ? 'bg-slate-700 text-white border-slate-700' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'"
                        class="px-3 py-1 text-xs font-semibold border rounded-md transition">
                    Idle (<span x-text="countByStatus('idle')">{{ $machineStatuses->where('status', 'idle')->count() }}</span>)
                </button>
            </div>

            <!-- Live Clock & Auto-refresh Controls -->
            <div class="flex items-center gap-3 text-xs text-slate-500">
                <span>Time <strong class="font-mono text-slate-900 text-sm" x-text="liveTime">{{ now()->timezone('Asia/Jakarta')->format('H:i:s') }}</strong></span>
                <span class="text-slate-300">|</span>
                <span>Synced <strong class="font-mono text-slate-700" x-text="updatedAt">{{ now()->timezone('Asia/Jakarta')->format('H:i:s') }}</strong></span>
                <button type="button" @click="refresh(true)"
                        :disabled="manualLoading"
                        class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-md font-semibold transition disabled:opacity-50">
                    <span x-text="manualLoading ? 'Refreshing...' : 'Refresh'">Refresh</span>
                </button>
            </div>
        </header>

        <!-- Wallboard Grid -->
        <div class="flex-1 min-h-0 overflow-y-auto">
            @if($machineStatuses->isEmpty())
                <div class="h-full bg-white border border-slate-200 rounded-lg flex items-center justify-center text-sm text-slate-500">
                    No active machines configured.
                </div>
            @else
                <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6 xl:grid-cols-7 2xl:grid-cols-8 content-start auto-rows-max gap-2.5">
                    <template x-for="m in filteredMachines" :key="m.machine_name">
                        <a :href="drilldownUrl(m.machine_name)"
                           :class="cardClass(m.status)"
                           class="border rounded-lg p-3 flex flex-col justify-between transition shadow-sm min-h-0 overflow-hidden">
                            <div class="flex items-center justify-between gap-1.5">
                                <span class="text-sm sm:text-base font-bold text-slate-900 truncate" x-text="m.machine_name"></span>
                                <span :class="badgeClass(m.status)"
                                      class="px-2 py-0.5 text-[11px] font-semibold border rounded shrink-0"
                                      x-text="m.status_label || (m.is_running ? 'Running' : 'Idle')"></span>
                            </div>

                            <div class="mt-2 pt-2 border-t border-slate-200/70">
                                <template x-if="m.status !== 'idle'">
                                    <div>
                                        <div class="font-mono text-xs sm:text-sm font-bold text-slate-900 truncate" x-text="m.part_number"></div>
                                        <template x-if="m.status !== 'running' && (m.pic || m.elapsed_minutes !== null)">
                                            <div class="text-[11px] font-medium text-slate-600 truncate mt-0.5" x-text="formatMeta(m)"></div>
                                        </template>
                                    </div>
                                </template>
                                <template x-if="m.status === 'idle'">
                                    <div class="text-xs font-medium text-slate-400">Idle</div>
                                </template>
                            </div>
                        </a>
                    </template>
                </div>
            @endif
        </div>
    </div>

    <script>
        window.machineStatusWallboard = function (initialMachines, feedUrl, dashboardUrl, todayDate) {
            const jakartaFormatter = new Intl.DateTimeFormat('en-GB', {
                timeZone: 'Asia/Jakarta',
                hour12: false,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
            });

            return {
                machines: initialMachines || [],
                filter: 'active',
                plantFilter: 'ALL',
                live: true,
                inFlight: false,
                manualLoading: false,
                liveTime: '{{ now()->timezone("Asia/Jakarta")->format("H:i:s") }}',
                updatedAt: '{{ now()->timezone("Asia/Jakarta")->format("H:i:s") }}',
                clockTimer: null,
                pollTimer: null,
                init() {
                    this.tickClock();
                    this.clockTimer = setInterval(() => this.tickClock(), 1000);
                    this.pollTimer = setInterval(() => {
                        if (this.live && !document.hidden) {
                            this.refresh(false);
                        }
                    }, 1000);
                },
                tickClock() {
                    this.liveTime = jakartaFormatter.format(new Date());
                },
                toggleLive() {
                    this.live = !this.live;
                    if (this.live) {
                        this.refresh(false);
                    }
                },
                get availablePlants() {
                    return [...new Set(this.machines.map(m => m.plant).filter(Boolean))].sort();
                },
                get plantScopedMachines() {
                    if (this.plantFilter === 'ALL') return this.machines;
                    return this.machines.filter(m => m.plant === this.plantFilter);
                },
                get activeCount() {
                    return this.plantScopedMachines.filter(m => m.status !== 'idle').length;
                },
                countByStatus(status) {
                    return this.plantScopedMachines.filter(m => m.status === status).length;
                },
                get filteredMachines() {
                    if (this.filter === 'all') return this.plantScopedMachines;
                    if (this.filter === 'active') return this.plantScopedMachines.filter(m => m.status !== 'idle');
                    return this.plantScopedMachines.filter(m => m.status === this.filter);
                },
                cardClass(status) {
                    switch (status) {
                        case 'repairing':
                            return 'border-rose-300 bg-rose-50/80 hover:bg-rose-100/80';
                        case 'mould_change':
                            return 'border-amber-300 bg-amber-50/80 hover:bg-amber-100/80';
                        case 'adjusting':
                            return 'border-sky-300 bg-sky-50/80 hover:bg-sky-100/80';
                        case 'running':
                            return 'border-emerald-300 bg-emerald-50/70 hover:bg-emerald-100/70';
                        default:
                            return 'border-slate-200 bg-white hover:bg-slate-50';
                    }
                },
                badgeClass(status) {
                    switch (status) {
                        case 'repairing':
                            return 'bg-rose-100 text-rose-800 border-rose-300';
                        case 'mould_change':
                            return 'bg-amber-100 text-amber-800 border-amber-300';
                        case 'adjusting':
                            return 'bg-sky-100 text-sky-800 border-sky-300';
                        case 'running':
                            return 'bg-emerald-100 text-emerald-800 border-emerald-300';
                        default:
                            return 'bg-slate-100 text-slate-600 border-slate-300';
                    }
                },
                formatMeta(m) {
                    const parts = [];
                    if (m.pic) parts.push(m.pic);
                    if (m.elapsed_minutes !== null && m.elapsed_minutes !== undefined) {
                        parts.push(`${m.elapsed_minutes}m`);
                    }
                    return parts.join(' · ');
                },
                async refresh(isManual = false) {
                    if (this.inFlight) return;
                    this.inFlight = true;
                    if (isManual) this.manualLoading = true;
                    try {
                        const res = await fetch(feedUrl, { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        if (Array.isArray(data.machines)) {
                            this.machines = data.machines;
                        }
                        if (data.updated_at) {
                            this.updatedAt = data.updated_at;
                        }
                    } catch (e) {
                        // Keep existing state on transient network error
                    } finally {
                        this.inFlight = false;
                        if (isManual) this.manualLoading = false;
                    }
                },
                drilldownUrl(machineName) {
                    const url = new URL(dashboardUrl, window.location.origin);
                    url.searchParams.set('machine_name', machineName);
                    url.searchParams.set('date', todayDate);
                    return url.toString();
                }
            };
        };
    </script>
</x-dashboard-layout>
