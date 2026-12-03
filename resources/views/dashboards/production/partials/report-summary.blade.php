@php
    $achPct = $ins['achievement_pct'] ?? 0;
    $effPct = $data['machine_efficiency'] ?? 0;
    $ngRate = $ins['ng_rate_pct'] ?? 0;
@endphp

<!-- 4-Metric Editorial Summary Strip + Inline Shift Filter + Visual Breakdown -->
<section id="section-summary" class="scroll-mt-16 xl:scroll-mt-6 space-y-5">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-px bg-slate-200 border border-slate-200 rounded-xl overflow-hidden shadow-sm">
        <div class="bg-white px-5 py-4">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Output vs Target</span>
                <span class="text-xs font-semibold {{ $achPct >= 100 ? 'text-emerald-700' : ($achPct >= 80 ? 'text-amber-700' : 'text-rose-700') }}">
                    {{ $achPct }}%
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold tracking-tight text-slate-900 font-mono">{{ number_format($ins['total_actual_prod'] ?? 0) }}</span>
                <span class="text-xs font-medium text-slate-500">/ {{ number_format($ins['total_target'] ?? 0) }} pcs</span>
            </div>
            <p class="mt-1.5 text-xs text-slate-500">
                Actual Scan: <span class="font-semibold text-slate-700">{{ number_format($ins['total_actual_scan'] ?? 0) }}</span> pcs
            </p>
        </div>

        <div class="bg-white px-5 py-4">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Machine Efficiency</span>
                <span class="text-xs font-medium text-slate-500">{{ $data['total_prod_menit'] ?? 0 }} min</span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold tracking-tight font-mono {{ $effPct >= 80 ? 'text-emerald-700' : ($effPct >= 50 ? 'text-amber-700' : 'text-rose-700') }}">
                    {{ $effPct }}%
                </span>
            </div>
            <p class="mt-1.5 text-xs text-slate-500">
                Jam Aktif: <span class="font-semibold text-slate-700">{{ $data['total_jam_aktif'] ?? 0 }}</span> jam &middot; Std {{ $data['patokan_jam'] ?? 0 }} jam
            </p>
        </div>

        <div class="bg-white px-5 py-4">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Scrap / NG Rate</span>
                <span class="text-xs font-semibold {{ $ngRate > 2 ? 'text-rose-700' : 'text-slate-600' }}">{{ $ngRate }}%</span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold tracking-tight font-mono {{ ($ins['total_ng'] ?? 0) > 0 ? 'text-rose-700' : 'text-slate-900' }}">
                    {{ number_format($ins['total_ng'] ?? 0) }}
                </span>
                <span class="text-xs font-medium text-slate-500">pcs</span>
            </div>
            <p class="mt-1.5 text-xs text-slate-500 truncate">
                @if(!empty($topDefects))
                    Top: <span class="font-semibold text-slate-700">{{ $topDefects[0]['type'] }} ({{ number_format($topDefects[0]['qty']) }})</span>
                @else
                    No defects logged
                @endif
            </p>
        </div>

        <div class="bg-white px-5 py-4">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Setup &amp; Repair</span>
                <span class="text-xs font-medium text-slate-500">{{ $ins['mould_change_count'] ?? 0 }} Mould</span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold tracking-tight font-mono text-slate-900">{{ $mouldMin + $adjustMin + $repairMin }}</span>
                <span class="text-xs font-medium text-slate-500">min</span>
            </div>
            <p class="mt-1.5 text-xs text-slate-500">
                Mould {{ $mouldMin }}m &middot; Adjust {{ $adjustMin }}m &middot; Repair {{ $repairMin }}m
            </p>
        </div>
    </div>

    <!-- Visual Breakdown (Always Shown) -->
    @if(!empty($hourlyChart))
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <div class="lg:col-span-8 2xl:col-span-9 border border-slate-200 rounded-xl p-5 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <h4 class="text-sm font-bold text-slate-900">Hourly Output vs Target &amp; NG</h4>
                    <span class="text-xs text-slate-500">Bars: Actual Production &amp; NG &middot; Line: Hourly Target</span>
                </div>
                <div class="h-64">
                    <canvas id="{{ $chartId }}" class="js-hourly-chart" data-chart='@json($hourlyChart)'></canvas>
                </div>
            </div>

            <div class="lg:col-span-4 2xl:col-span-3 border border-slate-200 rounded-xl p-5 bg-white shadow-sm flex flex-col justify-between">
                <div>
                    <h4 class="text-sm font-bold text-slate-900 mb-3">Top NG Defects</h4>
                    @if(!empty($topDefects))
                        <div class="space-y-3">
                            @php $maxDefectQty = max(array_column($topDefects, 'qty')); @endphp
                            @foreach($topDefects as $def)
                                <div>
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <span class="font-medium text-slate-700 truncate pr-2">{{ $def['type'] }}</span>
                                        <span class="font-mono font-semibold text-rose-700">{{ number_format($def['qty']) }}</span>
                                    </div>
                                    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full bg-rose-600 rounded-full" style="width: {{ $maxDefectQty > 0 ? round(($def['qty'] / $maxDefectQty) * 100) : 0 }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-slate-400">No NG defects recorded for this date.</p>
                    @endif
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 text-xs text-slate-500 flex items-center justify-between">
                    <span>Total NG</span>
                    <span class="font-mono font-bold text-slate-900">{{ number_format($ins['total_ng'] ?? 0) }} pcs ({{ $ngRate }}%)</span>
                </div>
            </div>
        </div>
    @endif

    <div class="border border-slate-200 rounded-xl p-5 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h4 class="text-sm font-bold text-slate-900">Time Utilization &amp; Downtime Split</h4>
            <span class="text-xs text-slate-500">
                Total Mould Changes: <strong class="text-slate-900">{{ count($data['mould_change_log'] ?? []) }}</strong>
                &middot; Setup Downtime: <strong class="text-slate-900">{{ $mouldMin + $adjustMin }} min</strong>
            </span>
        </div>
        <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden flex">
            <div class="bg-emerald-600 h-full" style="width: {{ round(($prodMin / $barTotalMin) * 100, 1) }}%" title="Productive: {{ $prodMin }} min"></div>
            <div class="bg-amber-500 h-full" style="width: {{ round(($mouldMin / $barTotalMin) * 100, 1) }}%" title="Mould Change: {{ $mouldMin }} min"></div>
            <div class="bg-orange-500 h-full" style="width: {{ round(($adjustMin / $barTotalMin) * 100, 1) }}%" title="Adjusting: {{ $adjustMin }} min"></div>
            <div class="bg-rose-600 h-full" style="width: {{ round(($repairMin / $barTotalMin) * 100, 1) }}%" title="Repair: {{ $repairMin }} min"></div>
            <div class="bg-slate-400 h-full" style="width: {{ round(($lossMin / $barTotalMin) * 100, 1) }}%" title="Unaccounted Loss: {{ $lossMin }} min"></div>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-slate-600">
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-600"></span> Productive ({{ $prodMin }}m)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-amber-500"></span> Mould Change ({{ $mouldMin }}m)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-orange-500"></span> Adjusting ({{ $adjustMin }}m)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-rose-600"></span> Repair ({{ $repairMin }}m)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-slate-400"></span> Unaccounted Loss ({{ $lossMin }}m)</span>
        </div>
    </div>
</section>
