<!-- Machine Identity & Quick Navigation Bar -->
<div class="border border-slate-200 rounded-lg p-4 bg-white">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('djoni.dashboard', ['date' => $selectedDate]) }}"
               data-loading-link
               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-md transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Change Machine</span>
            </a>

            <h2 class="text-xl font-bold text-slate-900">
                Machine: {{ $machineName }}
                @if($zoneName)
                    <span class="text-slate-400 font-normal mx-1">|</span>
                    <span class="text-sm font-semibold text-slate-600">ZONA {{ $zoneName }}</span>
                @endif
            </h2>

            @if(($ins['ongoing_repair_count'] ?? 0) > 0)
                <span class="px-2 py-0.5 text-xs font-semibold rounded bg-rose-100 text-rose-800 border border-rose-200">
                    Ongoing Repair ({{ $ins['ongoing_repair_count'] }})
                </span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex items-center rounded-md border border-slate-300 bg-white overflow-hidden">
                @if($prevMachine)
                    <a href="{{ route('djoni.dashboard', ['machine_name' => $prevMachine, 'date' => $selectedDate]) }}"
                       data-loading-link
                       class="px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 border-r border-slate-300 transition"
                       title="Previous machine: {{ $prevMachine }}">
                        &lsaquo; {{ $prevMachine }}
                    </a>
                @else
                    <span class="px-2.5 py-1.5 text-xs font-medium text-slate-300 border-r border-slate-200 cursor-not-allowed">&lsaquo; Prev</span>
                @endif

                @if($nextMachine)
                    <a href="{{ route('djoni.dashboard', ['machine_name' => $nextMachine, 'date' => $selectedDate]) }}"
                       data-loading-link
                       class="px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition"
                       title="Next machine: {{ $nextMachine }}">
                        {{ $nextMachine }} &rsaquo;
                    </a>
                @else
                    <span class="px-2.5 py-1.5 text-xs font-medium text-slate-300 cursor-not-allowed">Next &rsaquo;</span>
                @endif
            </div>

            @if($machineUserId)
                <button
                    type="button"
                    onclick="openMasterMaintChecklistModal({{ $machineUserId }}, '{{ $machineName }}', '{{ $selectedDate }}')"
                    class="px-3.5 py-1.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-md shadow-xs transition"
                >
                    Cek Maintenance Checklist
                </button>
            @endif
        </div>
    </div>

    @if(!empty($data['pengawas']))
        <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2 text-xs">
            <span class="font-semibold text-slate-500 uppercase tracking-wide mr-1">Supervisors:</span>
            @foreach($data['pengawas'] as $shift => $pengawasData)
                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md bg-slate-50 border border-slate-200">
                    <img src="{{ $pengawasData['profile_path'] }}" alt="{{ $pengawasData['name'] }}" class="w-5 h-5 rounded-full object-cover border border-slate-300">
                    <span class="font-semibold text-slate-700">S{{ $shift }}: {{ $pengawasData['name'] }}</span>
                    @if(!empty($pengawasData['zone_name']))
                        <span class="text-slate-400">({{ $pengawasData['zone_name'] }})</span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>

<!-- 6-Card Plastic Injection KPI Strip -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3">
    @php $achPct = $ins['achievement_pct'] ?? 0; @endphp
    <div class="border border-slate-200 rounded-lg p-3.5 bg-white">
        <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Output vs Target</div>
        <div class="mt-1 flex items-baseline justify-between gap-2">
            <span class="text-xl font-bold text-slate-900">{{ number_format($ins['total_actual_prod'] ?? 0) }}</span>
            <span class="text-xs font-semibold {{ $achPct >= 100 ? 'text-emerald-700' : ($achPct >= 80 ? 'text-amber-700' : 'text-rose-700') }}">{{ $achPct }}%</span>
        </div>
        <div class="mt-1 text-xs text-slate-500 flex items-center justify-between">
            <span>Target: {{ number_format($ins['total_target'] ?? 0) }}</span>
            <span>Scan: {{ number_format($ins['total_actual_scan'] ?? 0) }}</span>
        </div>
    </div>

    @php $effPct = $data['machine_efficiency'] ?? 0; @endphp
    <div class="border border-slate-200 rounded-lg p-3.5 bg-white">
        <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Machine Efficiency</div>
        <div class="mt-1 flex items-baseline justify-between gap-2">
            <span class="text-xl font-bold {{ $effPct >= 80 ? 'text-emerald-700' : ($effPct >= 50 ? 'text-amber-700' : 'text-rose-700') }}">{{ $effPct }}%</span>
            <span class="text-xs font-semibold text-slate-600">{{ $data['total_prod_menit'] ?? 0 }} min</span>
        </div>
        <div class="mt-1 text-xs text-slate-500 flex items-center justify-between">
            <span>Jam Aktif: {{ $data['total_jam_aktif'] ?? 0 }} jam</span>
            <span>Std: {{ $data['patokan_jam'] ?? 0 }} jam</span>
        </div>
    </div>

    @php $ngRate = $ins['ng_rate_pct'] ?? 0; @endphp
    <div class="border border-slate-200 rounded-lg p-3.5 bg-white">
        <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Scrap / NG Rate</div>
        <div class="mt-1 flex items-baseline justify-between gap-2">
            <span class="text-xl font-bold {{ ($ins['total_ng'] ?? 0) > 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ number_format($ins['total_ng'] ?? 0) }} pcs</span>
            <span class="text-xs font-semibold {{ $ngRate > 2 ? 'text-rose-700' : 'text-slate-600' }}">{{ $ngRate }}%</span>
        </div>
        <div class="mt-1 text-xs text-slate-500 truncate">
            @if(!empty($topDefects))
                Top: <span class="font-semibold text-slate-700">{{ $topDefects[0]['type'] }} ({{ $topDefects[0]['qty'] }})</span>
            @else
                No defects logged
            @endif
        </div>
    </div>

    <div class="border border-slate-200 rounded-lg p-3.5 bg-white">
        <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Setup &amp; Repair</div>
        <div class="mt-1 flex items-baseline justify-between gap-2">
            <span class="text-xl font-bold text-slate-900">{{ $mouldMin + $adjustMin + $repairMin }} min</span>
            <span class="text-xs font-semibold text-slate-600">{{ $ins['mould_change_count'] ?? 0 }} Mould</span>
        </div>
        <div class="mt-1 text-xs text-slate-500 flex items-center justify-between">
            <span>MC: {{ $mouldMin }}m &middot; Adj: {{ $adjustMin }}m</span>
            <span>Rep: {{ $repairMin }}m</span>
        </div>
    </div>

    <div class="border border-slate-200 rounded-lg p-3.5 bg-white">
        <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Cycle &amp; Purging</div>
        <div class="mt-1 flex items-baseline justify-between gap-2">
            <span class="text-xl font-bold text-slate-900">
                {{ isset($ins['avg_actual_ct']) && $ins['avg_actual_ct'] !== null ? $ins['avg_actual_ct'] . 's' : '-' }}
            </span>
            @if(isset($ins['ct_delta']) && $ins['ct_delta'] !== null)
                <span class="text-xs font-semibold {{ $ins['ct_delta'] > 0 ? 'text-rose-700' : ($ins['ct_delta'] < 0 ? 'text-emerald-700' : 'text-slate-600') }}">
                    {{ $ins['ct_delta'] > 0 ? '+' . $ins['ct_delta'] : $ins['ct_delta'] }}s vs SAP
                </span>
            @endif
        </div>
        <div class="mt-1 text-xs text-slate-500 flex items-center justify-between">
            <span>SAP CT: {{ isset($ins['avg_sap_ct']) && $ins['avg_sap_ct'] !== null ? $ins['avg_sap_ct'] . 's' : '-' }}</span>
            <span>Purging: <strong class="text-slate-700">{{ $ins['total_purging_kg'] ?? 0 }} KG</strong></span>
        </div>
    </div>

    <div class="border border-slate-200 rounded-lg p-3.5 bg-white">
        <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Quality (IPQC)</div>
        <div class="mt-1 flex items-baseline justify-between gap-2">
            <span class="text-xl font-bold text-slate-900">{{ $ins['ipqc_count'] ?? 0 }} {{ ($ins['ipqc_count'] ?? 0) === 1 ? 'Report' : 'Reports' }}</span>
            <span class="text-xs font-semibold text-emerald-700">{{ $ins['ipqc_submitted'] ?? 0 }} Submitted</span>
        </div>
        <div class="mt-1 text-xs text-slate-500 flex items-center justify-between">
            <span class="text-emerald-700 font-semibold">Pass: {{ number_format($ins['ipqc_pass'] ?? 0) }}</span>
            <span class="{{ ($ins['ipqc_reject'] ?? 0) > 0 ? 'text-rose-700 font-semibold' : '' }}">Reject: {{ number_format($ins['ipqc_reject'] ?? 0) }}</span>
        </div>
    </div>
</div>

<!-- Shift Comparison Strip + Interactive Shift Filter -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
    <button type="button" @click="shiftFilter = 'all'"
            :class="shiftFilter === 'all' ? 'border-slate-800 bg-slate-800 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
            class="text-left border rounded-lg p-3 transition">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wide">All Shifts</span>
            <span class="text-xs font-semibold">{{ $achPct }}%</span>
        </div>
        <div class="mt-1 text-sm font-bold">{{ number_format($ins['total_actual_prod'] ?? 0) }} / {{ number_format($ins['total_target'] ?? 0) }}</div>
        <div class="text-[11px] opacity-80 mt-0.5">NG: {{ number_format($ins['total_ng'] ?? 0) }} &middot; {{ $data['total_jam_aktif'] ?? 0 }} hrs</div>
    </button>

    @foreach([1, 2, 3] as $sNum)
        @php $sData = $shiftsMap[$sNum] ?? ['has_data' => false, 'target' => 0, 'actual_prod' => 0, 'ng' => 0, 'achievement_pct' => 0, 'hours_logged' => 0, 'pengawas_name' => null]; @endphp
        <button type="button" @click="shiftFilter = '{{ $sNum }}'"
                :class="shiftFilter === '{{ $sNum }}' ? 'border-slate-800 bg-slate-800 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                class="text-left border rounded-lg p-3 transition {{ ! $sData['has_data'] ? 'opacity-65' : '' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide">Shift {{ $sNum }}</span>
                <span class="text-xs font-semibold">{{ $sData['achievement_pct'] }}%</span>
            </div>
            <div class="mt-1 text-sm font-bold">{{ number_format($sData['actual_prod']) }} / {{ number_format($sData['target']) }}</div>
            <div class="text-[11px] opacity-80 mt-0.5 flex items-center justify-between gap-2">
                <span>NG: {{ number_format($sData['ng']) }} &middot; {{ $sData['hours_logged'] }}h</span>
                @if(!empty($sData['pengawas_name']))
                    <span class="truncate">{{ $sData['pengawas_name'] }}</span>
                @endif
            </div>
        </button>
    @endforeach
</div>

<!-- Segmented Navigation Tabs -->
<div class="flex flex-wrap items-center gap-1.5 border-b border-slate-200 pb-3">
    <button type="button" @click="activeTab = 'all'"
            :class="activeTab === 'all' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'"
            class="px-3.5 py-1.5 text-xs font-semibold border rounded-md transition">
        All Sections
    </button>
    <button type="button" @click="activeTab = 'production'"
            :class="activeTab === 'production' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'"
            class="px-3.5 py-1.5 text-xs font-semibold border rounded-md transition">
        Production &amp; Hourly ({{ count($data['hourly_remarks'] ?? []) }})
    </button>
    <button type="button" @click="activeTab = 'downtime'"
            :class="activeTab === 'downtime' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'"
            class="px-3.5 py-1.5 text-xs font-semibold border rounded-md transition">
        Downtime, Mould &amp; Repair ({{ count($combinedMouldAdjustLogs) + count($filteredRepairLogs) }})
    </button>
    <button type="button" @click="activeTab = 'schedule'"
            :class="activeTab === 'schedule' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'"
            class="px-3.5 py-1.5 text-xs font-semibold border rounded-md transition">
        Schedule &amp; Pallets ({{ count($data['daily_item_code'] ?? []) }})
    </button>
    <button type="button" @click="activeTab = 'ipqc'"
            :class="activeTab === 'ipqc' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'"
            class="px-3.5 py-1.5 text-xs font-semibold border rounded-md transition">
        Quality / IPQC ({{ count($data['ipqc_reports'] ?? []) }})
    </button>
</div>
