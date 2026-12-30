{{-- Tab 2: Quality & Parts — Defect Pareto & Top Parts Ranking --}}
<div class="space-y-5">
    {{-- Defect Pareto --}}
    <div id="top-ng-card" class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm break-inside-avoid">
        <div class="mb-3">
            <h3 class="text-sm font-bold text-slate-800">Top NG Defects (Pareto)</h3>
            <p id="pareto-category-subtitle" class="text-xs text-slate-500 mt-0.5">
                @if(!empty($selectedNgCategory))
                    Filtered by category: {{ $selectedNgCategory }}
                @else
                    All defect categories combined
                @endif
            </p>
        </div>

        @if(!empty($categoryBreakdown))
            <div class="flex flex-wrap items-center gap-1.5 mb-4 no-print">
                <button type="button"
                    data-ng-category=""
                    onclick="selectNgCategory('')"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-semibold border transition {{ empty($selectedNgCategory) ? 'bg-slate-800 text-white border-slate-800' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200' }}">
                    <span>All</span>
                    <span class="tabular-nums opacity-80">{{ number_format(array_sum(array_column($categoryBreakdown, 'qty'))) }}</span>
                </button>
                @foreach($categoryBreakdown as $catName => $catData)
                    <button type="button"
                        data-ng-category="{{ $catName }}"
                        onclick="selectNgCategory('{{ $catName }}')"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-semibold border transition {{ $selectedNgCategory == $catName ? 'bg-slate-800 text-white border-slate-800' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200' }}">
                        <span>{{ $catName }}</span>
                        <span class="tabular-nums">{{ number_format($catData['qty']) }}</span>
                        <span class="tabular-nums opacity-70">({{ $catData['percentage'] }}%)</span>
                    </button>
                @endforeach
            </div>
        @endif

        <div class="relative h-72">
            <canvas id="chartTopNg"></canvas>
        </div>
    </div>

    {{-- Top Parts Table (Volume vs Highest NG) --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden break-inside-avoid" x-data="{ rankingTab: 'volume' }">
        <div class="p-4 sm:px-5 border-b border-slate-200 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-800" x-text="rankingTab === 'volume' ? 'Top Parts by Output Volume' : 'Top Parts by NG Quantity'"></h3>
            </div>
            <div class="inline-flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200 no-print">
                <button type="button" @click="rankingTab = 'volume'"
                    :class="rankingTab === 'volume' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3 py-1 rounded-md text-xs font-semibold transition">
                    Top Volume
                </button>
                <button type="button" @click="rankingTab = 'defects'"
                    :class="rankingTab === 'defects' ? 'bg-white text-rose-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3 py-1 rounded-md text-xs font-semibold transition">
                    Highest NG
                </button>
            </div>
        </div>

        {{-- Table 1: Volume --}}
        <div x-show="rankingTab === 'volume'">
            <table class="w-full table-fixed divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="w-[5%] px-2 py-2.5 text-left font-semibold text-slate-500 uppercase">#</th>
                        <th class="w-[20%] px-2 py-2.5 text-left font-semibold text-slate-500 uppercase">Part Number</th>
                        <th class="w-[27%] px-2 py-2.5 text-left font-semibold text-slate-500 uppercase">Part Name</th>
                        <th class="w-[18%] px-2 py-2.5 text-left font-semibold text-slate-500 uppercase">Customer</th>
                        <th class="w-[8%] px-2 py-2.5 text-right font-semibold text-slate-500 uppercase">Output</th>
                        <th class="w-[8%] px-2 py-2.5 text-right font-semibold text-slate-500 uppercase">OK</th>
                        <th class="w-[7%] px-2 py-2.5 text-right font-semibold text-slate-500 uppercase">NG</th>
                        <th class="w-[7%] px-2 py-2.5 text-right font-semibold text-slate-500 uppercase">NG %</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($topProductsRaw as $idx => $prod)
                        @php
                            $ngRate = $prod->total_output > 0 ? round(($prod->total_ng / $prod->total_output) * 100, 2) : 0;
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-2 py-2.5 text-slate-400 tabular-nums">{{ $idx + 1 }}</td>
                            <td class="px-2 py-2.5 font-semibold text-slate-800 truncate" title="{{ $prod->part_number }}">
                                <a href="{{ route('second-process-reports.index', array_filter([
                                    'preset' => $activePreset ?? request('preset'),
                                    'date_from' => $dateFrom ?? request('date_from'),
                                    'date_to' => $dateTo ?? request('date_to'),
                                    'unit_line' => request('unit_line'),
                                    'shift' => request('shift'),
                                    'process_prod' => request('process_prod'),
                                    'industry' => $selectedIndustry ?? request('industry'),
                                    'customer' => request('customer'),
                                    'part_number' => $prod->part_number,
                                ], fn($v) => !is_null($v) && $v !== '')) }}" class="hover:underline">
                                    {{ $prod->part_number }}
                                </a>
                            </td>
                            <td class="px-2 py-2.5 text-slate-700 truncate" title="{{ $prod->part_name }}">{{ $prod->part_name }}</td>
                            <td class="px-2 py-2.5 text-slate-500 truncate" title="{{ $prod->customer }}">{{ $prod->customer }}</td>
                            <td class="px-2 py-2.5 text-right font-semibold text-slate-900 tabular-nums">{{ number_format($prod->total_output) }}</td>
                            <td class="px-2 py-2.5 text-right text-emerald-700 tabular-nums">{{ number_format($prod->total_ok) }}</td>
                            <td class="px-2 py-2.5 text-right text-rose-700 tabular-nums">{{ number_format($prod->total_ng) }}</td>
                            <td class="px-2 py-2.5 text-right font-semibold tabular-nums {{ $ngRate > $targetNgRate ? 'text-rose-700' : 'text-emerald-700' }}">{{ $ngRate }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-slate-400">No production records found for this range.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Table 2: Defects --}}
        <div x-show="rankingTab === 'defects'" x-cloak>
            <table class="w-full table-fixed divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="w-[5%] px-2 py-2.5 text-left font-semibold text-slate-500 uppercase">#</th>
                        <th class="w-[18%] px-2 py-2.5 text-left font-semibold text-slate-500 uppercase">Part Number</th>
                        <th class="w-[26%] px-2 py-2.5 text-left font-semibold text-slate-500 uppercase">Part Name</th>
                        <th class="w-[16%] px-2 py-2.5 text-left font-semibold text-slate-500 uppercase">Customer</th>
                        <th class="w-[9%] px-2 py-2.5 text-right font-semibold text-slate-500 uppercase">Output</th>
                        <th class="w-[9%] px-2 py-2.5 text-right font-semibold text-slate-500 uppercase">NG</th>
                        <th class="w-[9%] px-2 py-2.5 text-right font-semibold text-slate-500 uppercase">Scrap</th>
                        <th class="w-[8%] px-2 py-2.5 text-right font-semibold text-slate-500 uppercase">NG %</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($topDefectProductsRaw as $idx => $prod)
                        @php
                            $ngRate = $prod->total_output > 0 ? round(($prod->total_ng / $prod->total_output) * 100, 2) : 0;
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-2 py-2.5 text-slate-400 tabular-nums">{{ $idx + 1 }}</td>
                            <td class="px-2 py-2.5 font-semibold text-slate-800 truncate" title="{{ $prod->part_number }}">
                                <a href="{{ route('second-process-reports.index', array_filter([
                                    'preset' => $activePreset ?? request('preset'),
                                    'date_from' => $dateFrom ?? request('date_from'),
                                    'date_to' => $dateTo ?? request('date_to'),
                                    'unit_line' => request('unit_line'),
                                    'shift' => request('shift'),
                                    'process_prod' => request('process_prod'),
                                    'industry' => $selectedIndustry ?? request('industry'),
                                    'customer' => request('customer'),
                                    'part_number' => $prod->part_number,
                                ], fn($v) => !is_null($v) && $v !== '')) }}" class="hover:underline">
                                    {{ $prod->part_number }}
                                </a>
                            </td>
                            <td class="px-2 py-2.5 text-slate-700 truncate" title="{{ $prod->part_name }}">{{ $prod->part_name }}</td>
                            <td class="px-2 py-2.5 text-slate-500 truncate" title="{{ $prod->customer }}">{{ $prod->customer }}</td>
                            <td class="px-2 py-2.5 text-right text-slate-700 tabular-nums">{{ number_format($prod->total_output) }}</td>
                            <td class="px-2 py-2.5 text-right font-semibold text-rose-700 tabular-nums">{{ number_format($prod->total_ng) }}</td>
                            <td class="px-2 py-2.5 text-right text-slate-600 tabular-nums">{{ number_format($prod->total_scrap) }}</td>
                            <td class="px-2 py-2.5 text-right font-semibold tabular-nums {{ $ngRate > $targetNgRate ? 'text-rose-700' : 'text-amber-700' }}">{{ $ngRate }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-slate-400">No NG defects recorded for this range.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
