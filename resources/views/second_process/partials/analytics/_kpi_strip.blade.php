{{-- Calm, read-only 5-KPI summary strip (no icon boxes, no inline links) --}}
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden break-inside-avoid">
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 divide-y sm:divide-y-0 lg:divide-x divide-slate-200">
        {{-- 1. Output vs Target --}}
        <div class="p-4 sm:p-5">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Output</div>
            <div class="mt-1.5 flex items-baseline gap-2 flex-wrap">
                <span class="text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($summary->total_output) }}</span>
                @if($targetAchievementRate !== null)
                    <span class="text-xs font-semibold px-1.5 py-0.5 rounded {{ $targetAchievementRate >= 100 ? 'bg-emerald-50 text-emerald-700' : ($targetAchievementRate >= 85 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">
                        {{ $targetAchievementRate }}%
                    </span>
                @endif
            </div>
            <div class="text-xs text-slate-500 mt-1 tabular-nums">
                @if($summary->total_target > 0)
                    Target {{ number_format($summary->total_target) }} pcs
                @else
                    No target set
                @endif
            </div>
        </div>

        {{-- 2. OK / Yield --}}
        <div class="p-4 sm:p-5">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">OK / Yield</div>
            <div class="mt-1.5 flex items-baseline gap-2 flex-wrap">
                <span class="text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($summary->total_ok) }}</span>
                <span class="text-xs font-semibold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700">
                    {{ $yieldRate }}%
                </span>
            </div>
            <div class="text-xs text-slate-500 mt-1 tabular-nums">
                Input {{ number_format($totalInput) }} pcs
            </div>
        </div>

        {{-- 3. NG / Rate --}}
        <div class="p-4 sm:p-5">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">NG / Rate</div>
            <div class="mt-1.5 flex items-baseline gap-2 flex-wrap">
                <span class="text-2xl font-bold text-rose-700 tabular-nums">{{ number_format($summary->total_ng) }}</span>
                <span class="text-xs font-semibold px-1.5 py-0.5 rounded {{ $avgNgRate > $targetNgRate ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">
                    {{ $avgNgRate }}%
                </span>
            </div>
            <div class="text-xs text-slate-500 mt-1 tabular-nums">
                Limit {{ $targetNgRate }}%
            </div>
        </div>

        {{-- 4. Open WIP Balance --}}
        <div class="p-4 sm:p-5">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">WIP Balance</div>
            <div class="mt-1.5 flex items-baseline gap-2 flex-wrap">
                @if($wipVariance === 0)
                    <span class="text-2xl font-bold text-emerald-700 tabular-nums">0</span>
                    <span class="text-xs font-semibold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700">Balanced</span>
                @elseif($wipVariance > 0)
                    <span class="text-2xl font-bold text-amber-700 tabular-nums">+{{ number_format($wipVariance) }}</span>
                    <span class="text-xs font-semibold px-1.5 py-0.5 rounded bg-amber-50 text-amber-700">Open</span>
                @else
                    <span class="text-2xl font-bold text-rose-700 tabular-nums">{{ number_format($wipVariance) }}</span>
                    <span class="text-xs font-semibold px-1.5 py-0.5 rounded bg-rose-50 text-rose-700">Deficit</span>
                @endif
            </div>
            <div class="text-xs text-slate-500 mt-1 tabular-nums">
                @if(($reconciledSisaTotal ?? 0) > 0)
                    Reconciled {{ number_format($reconciledSisaTotal) }} pcs
                @else
                    Unclosed remainder
                @endif
            </div>
        </div>

        {{-- 5. Downtime --}}
        <div class="p-4 sm:p-5 col-span-2 sm:col-span-1">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Downtime</div>
            <div class="mt-1.5 flex items-baseline gap-2 flex-wrap">
                <span class="text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($totalDowntimeMinutes) }}</span>
                <span class="text-xs font-medium text-slate-500">min</span>
            </div>
            <div class="text-xs text-slate-500 mt-1 tabular-nums">
                {{ $totalDowntimeHours }} hrs total loss
            </div>
        </div>
    </div>

    {{-- Quiet supporting context line --}}
    <div class="px-4 sm:px-5 py-2 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center gap-x-5 gap-y-1 text-xs text-slate-600 tabular-nums">
        <span>Reports: <strong class="font-semibold text-slate-800">{{ number_format($summary->total_reports) }}</strong></span>
        <span>WIP Input: <strong class="font-semibold text-slate-800">{{ number_format($summary->total_input_wip) }}</strong> pcs</span>
        <span>Rework Input: <strong class="font-semibold text-slate-800">{{ number_format($summary->total_repairan) }}</strong> pcs</span>
        <span>Scrap: <strong class="font-semibold text-slate-800">{{ number_format($summary->total_scrap) }}</strong> pcs ({{ $scrapRate }}%)</span>
    </div>
</div>
