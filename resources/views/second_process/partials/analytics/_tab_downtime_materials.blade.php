{{-- Tab 3: Downtime & Materials --}}
<div class="space-y-5">
    {{-- Downtime Chart --}}
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm break-inside-avoid">
        <div class="flex items-baseline justify-between gap-2 mb-4">
            <h3 class="text-sm font-bold text-slate-800">Downtime by Category</h3>
            <span class="text-xs text-slate-500 tabular-nums">Total {{ number_format($totalDowntimeMinutes) }} min ({{ $totalDowntimeHours }} hrs)</span>
        </div>
        <div class="relative h-64">
            <canvas id="chartDowntime"></canvas>
        </div>
    </div>

    {{-- Downtime Incidents Table --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden break-inside-avoid">
        <div class="p-4 sm:px-5 border-b border-slate-200 flex items-center justify-between gap-2">
            <h3 class="text-sm font-bold text-slate-800">Top Downtime Incidents</h3>
            <span class="text-xs text-slate-500 tabular-nums">{{ count($topTroubles) }} shown</span>
        </div>
        <table class="w-full table-fixed divide-y divide-slate-200 text-xs">
            <thead class="bg-slate-50">
                <tr>
                    <th class="w-[4%] px-2 py-2.5 text-left font-semibold text-slate-500 uppercase">#</th>
                    <th class="w-[14%] px-2 py-2.5 text-left font-semibold text-slate-500 uppercase">Date / Line</th>
                    <th class="w-[18%] px-2 py-2.5 text-left font-semibold text-slate-500 uppercase">Part</th>
                    <th class="w-[10%] px-2 py-2.5 text-left font-semibold text-slate-500 uppercase">Category</th>
                    <th class="w-[22%] px-2 py-2.5 text-left font-semibold text-slate-500 uppercase">Problem</th>
                    <th class="w-[9%] px-2 py-2.5 text-right font-semibold text-slate-500 uppercase">Loss</th>
                    <th class="w-[23%] px-2 py-2.5 text-left font-semibold text-slate-500 uppercase">Countermeasure</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse($topTroubles as $idx => $trouble)
                    @php
                        $cat = $trouble->category ?: ($trouble->penyebab ?: 'Other');
                    @endphp
                    <tr class="hover:bg-slate-50 align-top">
                        <td class="px-2 py-2.5 text-slate-400 tabular-nums">{{ $idx + 1 }}</td>
                        <td class="px-2 py-2.5 text-slate-700">
                            @if($trouble->report)
                                <div class="font-semibold text-slate-800">{{ \Carbon\Carbon::parse($trouble->report->date)->format('d M Y') }}</div>
                                <div class="text-[11px] text-slate-500 truncate">{{ $trouble->report->unit_line }} / S{{ $trouble->report->shift }}</div>
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-2 py-2.5">
                            @if($trouble->report)
                                <div class="font-semibold text-slate-800 truncate" title="{{ $trouble->report->part_number }}">{{ $trouble->report->part_number }}</div>
                                <div class="text-[11px] text-slate-500 truncate" title="{{ $trouble->report->part_name }}">{{ $trouble->report->part_name }}</div>
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-2 py-2.5">
                            <span class="inline-block px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 font-semibold">
                                {{ $cat }}
                            </span>
                        </td>
                        <td class="px-2 py-2.5 text-slate-800 break-words">{{ $trouble->masalah ?: ($trouble->penyebab ?: '-') }}</td>
                        <td class="px-2 py-2.5 text-right font-semibold text-rose-700 tabular-nums whitespace-nowrap">{{ $trouble->loss_time_minutes ?? 0 }} min</td>
                        <td class="px-2 py-2.5 text-slate-600 break-words">{{ $trouble->penanganan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-400">No downtime incidents recorded for this range.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Materials Consumption (Paint & WIP Parts) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Paint & Chemicals --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden break-inside-avoid">
            <div class="p-4 sm:px-5 border-b border-slate-200 flex items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-slate-800">Paint &amp; Chemicals</h3>
                <a href="{{ request()->fullUrlWithQuery(['export' => 'materials', 'material_type' => 'paint']) }}"
                    class="text-xs font-semibold text-slate-700 hover:text-slate-900 px-2.5 py-1 rounded border border-slate-300 bg-slate-50 hover:bg-slate-100 transition no-print">
                    Export CSV
                </a>
            </div>
            <div class="grid grid-cols-2 divide-x divide-slate-200 border-b border-slate-200 bg-slate-50/70">
                <div class="px-4 py-3">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase">Total Used</div>
                    <div class="text-lg font-bold text-slate-900 tabular-nums mt-0.5">{{ number_format($totalPaintQty, 2) }}</div>
                </div>
                <div class="px-4 py-3">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase">Per 1,000 OK pcs</div>
                    <div class="text-lg font-bold text-slate-900 tabular-nums mt-0.5">{{ $paintIndexPer1000 > 0 ? number_format($paintIndexPer1000, 2) : '-' }}</div>
                </div>
            </div>
            <table class="w-full table-fixed divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="w-[48%] px-3 py-2 text-left font-semibold text-slate-500 uppercase">Item</th>
                        <th class="w-[14%] px-2 py-2 text-center font-semibold text-slate-500 uppercase">UOM</th>
                        <th class="w-[16%] px-2 py-2 text-right font-semibold text-slate-500 uppercase">Batches</th>
                        <th class="w-[22%] px-3 py-2 text-right font-semibold text-slate-500 uppercase">Qty</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($topPaints as $paint)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2 font-medium text-slate-800 truncate" title="{{ $paint->item_name }}">{{ $paint->item_name }}</td>
                            <td class="px-2 py-2 text-center text-slate-500">{{ $paint->uom ?: '-' }}</td>
                            <td class="px-2 py-2 text-right text-slate-600 tabular-nums">{{ $paint->reports_count }}</td>
                            <td class="px-3 py-2 text-right font-semibold text-slate-900 tabular-nums">{{ number_format($paint->total_qty, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-6 text-center text-slate-400">No paint materials recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Component Parts / WIP --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden break-inside-avoid">
            <div class="p-4 sm:px-5 border-b border-slate-200 flex items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-slate-800">Parts / WIP Materials</h3>
                <a href="{{ request()->fullUrlWithQuery(['export' => 'materials', 'material_type' => 'part']) }}"
                    class="text-xs font-semibold text-slate-700 hover:text-slate-900 px-2.5 py-1 rounded border border-slate-300 bg-slate-50 hover:bg-slate-100 transition no-print">
                    Export CSV
                </a>
            </div>
            <div class="grid grid-cols-2 divide-x divide-slate-200 border-b border-slate-200 bg-slate-50/70">
                <div class="px-4 py-3">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase">Yield Rate</div>
                    <div class="text-lg font-bold text-slate-900 tabular-nums mt-0.5">{{ $yieldRate }}%</div>
                </div>
                <div class="px-4 py-3">
                    <div class="text-[11px] font-semibold text-slate-500 uppercase">WIP Variance</div>
                    <div class="text-lg font-bold tabular-nums mt-0.5 {{ $wipVariance === 0 ? 'text-emerald-700' : ($wipVariance > 0 ? 'text-amber-700' : 'text-rose-700') }}">
                        {{ $wipVariance > 0 ? '+' . number_format($wipVariance) : number_format($wipVariance) }}
                    </div>
                </div>
            </div>
            <table class="w-full table-fixed divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="w-[48%] px-3 py-2 text-left font-semibold text-slate-500 uppercase">Item</th>
                        <th class="w-[14%] px-2 py-2 text-center font-semibold text-slate-500 uppercase">UOM</th>
                        <th class="w-[16%] px-2 py-2 text-right font-semibold text-slate-500 uppercase">Reports</th>
                        <th class="w-[22%] px-3 py-2 text-right font-semibold text-slate-500 uppercase">Qty</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($topParts as $part)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2 font-medium text-slate-800 truncate" title="{{ $part->item_name }}">{{ $part->item_name }}</td>
                            <td class="px-2 py-2 text-center text-slate-500">{{ $part->uom ?: 'Pcs' }}</td>
                            <td class="px-2 py-2 text-right text-slate-600 tabular-nums">{{ $part->reports_count }}</td>
                            <td class="px-3 py-2 text-right font-semibold text-slate-900 tabular-nums">{{ number_format($part->total_qty) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-6 text-center text-slate-400">No part materials recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
