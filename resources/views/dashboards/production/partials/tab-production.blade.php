<div x-show="activeTab === 'all' || activeTab === 'production'" class="space-y-4">
    @if(!empty($hourlyChart))
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
            <div class="xl:col-span-9 border border-slate-200 rounded-lg p-4 bg-white">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <h4 class="text-sm font-bold text-slate-800">Hourly Output vs Target &amp; NG</h4>
                    <span class="text-xs text-slate-500">Bars: Actual Production &amp; NG &middot; Line: Hourly Target</span>
                </div>
                <div class="h-64">
                    <canvas id="{{ $chartId }}" class="js-hourly-chart" data-chart='@json($hourlyChart)'></canvas>
                </div>
            </div>

            <div class="xl:col-span-3 border border-slate-200 rounded-lg p-4 bg-white flex flex-col justify-between">
                <div>
                    <h4 class="text-sm font-bold text-slate-800 mb-3">Top NG Defects</h4>
                    @if(!empty($topDefects))
                        <div class="space-y-2.5">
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
                    <span class="font-mono font-bold text-slate-800">{{ number_format($ins['total_ng'] ?? 0) }} pcs ({{ $ngRate }}%)</span>
                </div>
            </div>
        </div>
    @endif

    @if ($remarksNotes->isNotEmpty())
        <div class="p-4 bg-amber-50 border border-amber-200 border-l-4 border-l-amber-500 text-amber-950 rounded-lg">
            <h4 class="text-sm font-bold mb-2">Catatan Penting</h4>
            <ul class="list-disc list-inside space-y-1.5 text-xs sm:text-sm">
                @foreach ($remarksNotes as $dic)
                    <li>
                        <strong>Shift {{ $dic['shift'] }} - {{ $dic['item_code'] }}:</strong>
                        {!! nl2br(e($dic['remark'])) !!}
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-500">
            <span class="font-semibold text-slate-700">Catatan Penting:</span> Tidak ada remark hari ini.
        </div>
    @endif

    <div class="border border-slate-200 rounded-lg bg-white overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h4 class="text-sm font-bold text-slate-800">Hourly Remarks</h4>
            <span class="text-xs text-slate-500" x-text="shiftFilter === 'all' ? 'Showing all shifts' : 'Filtered to Shift ' + shiftFilter"></span>
        </div>

        @if(count($data['hourly_remarks'] ?? []) > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-slate-600 border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase text-xs tracking-wider">
                        <tr>
                            <th class="px-3 py-3">PIC</th>
                            <th class="px-3 py-3">Item Code</th>
                            <th class="px-3 py-3">Dibuat Jam</th>
                            <th class="px-3 py-3 text-center">Time Range</th>
                            <th class="px-3 py-3 text-center">Shift</th>
                            <th class="px-3 py-3 text-right">Target</th>
                            <th class="px-3 py-3 text-right">Actual Scan</th>
                            <th class="px-3 py-3 text-right">Actual Prod</th>
                            <th class="px-3 py-3 text-right">NG</th>
                            <th class="px-3 py-3 text-center">Status</th>
                            <th class="px-3 py-3">Remark</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @php
                            $currentShift = null;
                            $totalActual = 0;
                            $totalShiftNg = 0;
                            $totalShiftTarget = 0;
                        @endphp

                        @foreach ($data['hourly_remarks'] as $index => $remark)
                            @php
                                $pct = 0;
                                $actualProd = $remark['actual_production'] ?? 0;
                                if ($remark['target'] > 0) {
                                    $pct = round(($actualProd / $remark['target']) * 100, 1);
                                }

                                if ($pct >= 100) {
                                    $borderIndicator = 'border-l-4 border-l-emerald-500';
                                    $badgeClass = 'bg-emerald-100 text-emerald-800 border border-emerald-200';
                                    $statusText = 'Achieved';
                                } elseif ($pct >= 50) {
                                    $borderIndicator = 'border-l-4 border-l-amber-500';
                                    $badgeClass = 'bg-amber-100 text-amber-800 border border-amber-200';
                                    $statusText = 'Not Achieved';
                                } else {
                                    $borderIndicator = 'border-l-4 border-l-rose-500';
                                    $badgeClass = 'bg-rose-100 text-rose-800 border border-rose-200';
                                    $statusText = 'Not Achieved';
                                }

                                if ($currentShift !== $remark['shift']) {
                                    $currentShift = $remark['shift'];
                                    $totalActual = 0;
                                    $totalShiftNg = 0;
                                    $totalShiftTarget = 0;
                                }

                                $totalActual += $actualProd;
                                $totalShiftNg += ($remark['ng'] ?? 0);
                                $totalShiftTarget += ($remark['target'] ?? 0);
                            @endphp

                            <tr x-show="shiftFilter === 'all' || shiftFilter === '{{ $remark['shift'] }}'"
                                class="hover:bg-slate-50/70 transition-colors {{ $borderIndicator }}">
                                <td class="px-3 py-3 relative">
                                    @if(($remark['pics_count'] ?? 1) > 1)
                                        <div class="relative inline-block pic-dropdown-container">
                                            <button type="button"
                                                    class="pic-dropdown-btn flex items-center space-x-2 text-left p-1 -m-1 rounded-md hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-300 transition cursor-pointer group"
                                                    title="Klik untuk melihat {{ $remark['pics_count'] }} PIC">
                                                <div class="flex -space-x-2 overflow-hidden flex-shrink-0">
                                                    @foreach(array_slice($remark['pics'], 0, 2) as $p)
                                                        <img src="{{ $p['profile_path'] }}" alt="{{ $p['name'] }}" class="inline-block w-7 h-7 rounded-full ring-2 ring-white object-cover">
                                                    @endforeach
                                                </div>
                                                <div class="flex items-center space-x-1.5">
                                                    <span class="font-semibold text-slate-800 text-xs sm:text-sm">{{ $remark['pic'] }}</span>
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-200 text-slate-700 border border-slate-300">
                                                        +{{ count($remark['pics']) - 1 }}
                                                        <svg class="w-3 h-3 ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                                        </svg>
                                                    </span>
                                                </div>
                                            </button>

                                            <div class="pic-dropdown-menu hidden absolute left-0 {{ $loop->remaining < 2 && count($data['hourly_remarks']) > 2 ? 'bottom-full mb-2' : 'top-full mt-2' }} z-50 w-64 bg-white rounded-lg shadow-xl border border-slate-200 p-2.5">
                                                <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-100 px-1">
                                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Daftar PIC ({{ $remark['pics_count'] }})</span>
                                                    <span class="text-[10px] text-slate-400 font-medium">Shift {{ $remark['shift'] }}</span>
                                                </div>
                                                <div class="space-y-1.5">
                                                    @foreach($remark['pics'] as $p)
                                                        <div class="flex items-center space-x-2.5 p-1.5 rounded-md hover:bg-slate-50">
                                                            <img src="{{ $p['profile_path'] }}" alt="{{ $p['name'] }}" class="w-8 h-8 rounded-full object-cover border border-slate-200 flex-shrink-0">
                                                            <div class="min-w-0 flex-1">
                                                                <div class="text-xs font-bold text-slate-800 truncate">{{ $p['name'] }}</div>
                                                                <div class="text-[10px] font-semibold text-slate-500">{{ $p['role'] }}</div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <div class="flex items-center space-x-2.5">
                                            <img src="{{ $remark['pic_profile_path'] }}" alt="PIC Profile" class="w-7 h-7 rounded-full object-cover border border-slate-200 flex-shrink-0">
                                            <span class="font-medium text-slate-800 text-xs sm:text-sm">{{ $remark['pic'] }}</span>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-3 py-3 font-mono text-xs font-semibold text-slate-800">{{ $remark['item_code'] }}</td>
                                <td class="px-3 py-3 text-xs text-slate-500 whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($remark['updated_at'])->format('d M, H:i') }}
                                </td>
                                <td class="px-3 py-3 text-center font-medium text-slate-700 whitespace-nowrap">{{ $remark['time_range'] }}</td>
                                <td class="px-3 py-3 text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-800">
                                        {{ $remark['shift'] }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-right font-mono text-slate-500">{{ $remark['target'] }}</td>
                                <td class="px-3 py-3 text-right font-semibold font-mono text-slate-700">{{ $remark['actual'] }}</td>
                                <td class="px-3 py-3 text-right font-bold font-mono text-slate-900">{{ $remark['actual_production'] ?? 0 }}</td>
                                <td class="px-3 py-3 text-right">
                                    <div class="inline-flex items-center space-x-1.5">
                                        <span class="font-bold font-mono {{ ($remark['ng'] ?? 0) > 0 ? 'text-rose-700' : 'text-slate-400' }}">
                                            {{ $remark['ng'] ?? 0 }}
                                        </span>
                                        @if(($remark['ng'] ?? 0) > 0)
                                            <button
                                                type="button"
                                                class="bg-rose-50 hover:bg-rose-100 text-rose-700 text-[10px] px-1.5 py-0.5 rounded font-semibold border border-rose-200 transition"
                                                onclick='showNgDetails(@json($remark["ng_details"]))'
                                            >
                                                Details
                                            </button>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold {{ $badgeClass }}">
                                        {{ $statusText }} ({{ $pct }}%)
                                    </span>
                                    @if(!empty($remark['is_multi_item']))
                                        <div class="text-[10px] text-slate-400 mt-0.5">
                                            combined: {{ min(round($remark['combined_actual_seconds'] / 60, 1), 60) }}m / 60m
                                        </div>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-slate-600 italic whitespace-normal break-words min-w-[180px]">{{ $remark['remark'] }}</td>
                            </tr>

                            @php
                                $nextShift = $data['hourly_remarks'][$index + 1]['shift'] ?? null;
                                $isLastInShift = $nextShift !== $currentShift;
                            @endphp

                            @if ($isLastInShift)
                                <tr x-show="shiftFilter === 'all' || shiftFilter === '{{ $currentShift }}'"
                                    class="bg-slate-100/80 text-slate-900 font-bold text-xs sm:text-sm">
                                    <td colspan="5" class="px-3 py-2.5 text-right">Shift {{ $currentShift }} Totals</td>
                                    <td class="px-3 py-2.5 text-right font-mono text-slate-600">{{ number_format($totalShiftTarget) }}</td>
                                    <td class="px-3 py-2.5"></td>
                                    <td class="px-3 py-2.5 text-right font-mono text-slate-900">{{ number_format($totalActual) }}</td>
                                    <td class="px-3 py-2.5 text-right font-mono text-rose-700">{{ number_format($totalShiftNg) }}</td>
                                    <td colspan="2" class="px-3 py-2.5"></td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-sm text-slate-500 px-4 py-6 text-center">No Hourly Remarks Available</p>
        @endif
    </div>
</div>
