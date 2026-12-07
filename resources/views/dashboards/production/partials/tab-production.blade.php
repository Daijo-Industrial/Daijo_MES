<section id="section-production" class="pt-2 scroll-mt-16 xl:scroll-mt-6 space-y-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <div class="text-[11px] font-mono font-semibold uppercase tracking-widest text-slate-400">01 / Production</div>
            <h3 class="text-lg font-bold tracking-tight text-slate-900">Hourly Production &amp; Remarks</h3>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
            <span>{{ count($data['hourly_remarks'] ?? []) }} hourly {{ count($data['hourly_remarks'] ?? []) === 1 ? 'entry' : 'entries' }}</span>
            <div class="inline-flex flex-wrap items-center gap-1 bg-white border border-slate-200 rounded-lg p-1 shadow-sm"
                 role="group"
                 aria-label="Shift filter">
                <button type="button" @click="shiftFilter = 'all'"
                        :class="shiftFilter === 'all' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                        class="px-2.5 py-1 rounded-md text-xs font-semibold transition">
                    All Shifts
                </button>
                @foreach([1, 2, 3] as $sNum)
                    @php $sHasData = $shiftsMap[$sNum]['has_data'] ?? false; @endphp
                    <button type="button" @click="shiftFilter = '{{ $sNum }}'"
                            :class="shiftFilter === '{{ $sNum }}' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                            class="px-2.5 py-1 rounded-md text-xs font-semibold transition {{ !$sHasData ? 'opacity-55' : '' }}">
                        Shift {{ $sNum }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    @if ($remarksNotes->isNotEmpty())
        <div class="px-4 py-3.5 bg-amber-50/90 border border-amber-200 border-l-4 border-l-amber-500 text-amber-950 rounded-xl">
            <h4 class="text-xs font-bold uppercase tracking-wider text-amber-900 mb-1.5">Catatan Penting</h4>
            <ul class="list-disc list-inside space-y-1 text-xs sm:text-sm">
                @foreach ($remarksNotes as $dic)
                    <li>
                        <strong>Shift {{ $dic['shift'] }} - {{ $dic['item_code'] }}:</strong>
                        {!! nl2br(e($dic['remark'])) !!}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(count($data['hourly_remarks'] ?? []) > 0)
        <div class="border border-slate-200 rounded-xl bg-white shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left text-slate-600 border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold uppercase text-[11px] tracking-wider">
                        <tr>
                            <th class="px-2.5 py-3">PIC</th>
                            <th class="px-2.5 py-3">Item Code</th>
                            <th class="px-2.5 py-3">Terakhir update</th>
                            <th class="px-2.5 py-3 text-center">Time Range</th>
                            <th class="px-2 py-3 text-center">Shift</th>
                            <th class="px-2.5 py-3 text-right">Target</th>
                            <th class="px-2.5 py-3 text-right">Actual Scan</th>
                            <th class="px-2.5 py-3 text-right">Actual Prod</th>
                            <th class="px-2.5 py-3 text-right">NG</th>
                            <th class="px-2.5 py-3 text-center">Status</th>
                            <th class="px-2.5 py-3">Remark</th>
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
                                    $badgeClass = 'bg-emerald-50 text-emerald-800 border border-emerald-200';
                                    $statusText = 'Achieved';
                                } elseif ($pct >= 50) {
                                    $borderIndicator = 'border-l-4 border-l-amber-500';
                                    $badgeClass = 'bg-amber-50 text-amber-800 border border-amber-200';
                                    $statusText = 'Not Achieved';
                                } else {
                                    $borderIndicator = 'border-l-4 border-l-rose-500';
                                    $badgeClass = 'bg-rose-50 text-rose-800 border border-rose-200';
                                    $statusText = 'Not Achieved';
                                }

                                $isFirstInShift = $currentShift !== $remark['shift'];
                                if ($isFirstInShift) {
                                    $currentShift = $remark['shift'];
                                    $totalActual = 0;
                                    $totalShiftNg = 0;
                                    $totalShiftTarget = 0;
                                }

                                $totalActual += $actualProd;
                                $totalShiftNg += ($remark['ng'] ?? 0);
                                $totalShiftTarget += ($remark['target'] ?? 0);

                                $shiftInfo = $shiftsMap[(int) $currentShift] ?? null;
                                $shiftSupervisor = !empty($shiftInfo['pengawas_name']) && $shiftInfo['pengawas_name'] !== 'Unknown'
                                    ? $shiftInfo['pengawas_name']
                                    : null;
                            @endphp

                            @if ($isFirstInShift)
                                <tr x-show="shiftFilter === 'all' || shiftFilter === '{{ $currentShift }}'"
                                    class="bg-slate-50/90 border-y border-slate-200">
                                    <td colspan="11" class="px-3 py-2">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="px-2 py-0.5 rounded bg-slate-900 text-white text-[11px] font-semibold">
                                                    Shift {{ $currentShift }}
                                                </span>
                                                @if ($shiftSupervisor)
                                                    <span class="text-xs font-medium text-slate-600">
                                                        Supervisor: <strong class="font-semibold text-slate-800">{{ $shiftSupervisor }}</strong>
                                                    </span>
                                                @endif
                                            </div>
                                            @if ($shiftInfo)
                                                <div class="text-xs text-slate-500 font-mono">
                                                    {{ number_format($shiftInfo['actual_prod']) }} / {{ number_format($shiftInfo['target']) }} pcs
                                                    <span class="ml-1 font-semibold text-slate-700">({{ $shiftInfo['achievement_pct'] }}%)</span>
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endif

                            <tr x-show="shiftFilter === 'all' || shiftFilter === '{{ $remark['shift'] }}'"
                                class="hover:bg-slate-50/70 transition-colors {{ $borderIndicator }}">
                                <td class="px-1.5 py-2.5 relative">
                                    @if(($remark['pics_count'] ?? 1) > 1)
                                        <div class="relative inline-block pic-dropdown-container">
                                            <button type="button"
                                                    class="pic-dropdown-btn flex items-center space-x-1.5 text-left p-1 -m-1 rounded-md hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-300 transition cursor-pointer group"
                                                    title="Klik untuk melihat {{ $remark['pics_count'] }} PIC">
                                                <div class="flex -space-x-2 overflow-hidden flex-shrink-0">
                                                    @foreach(array_slice($remark['pics'], 0, 2) as $p)
                                                        <img src="{{ $p['profile_path'] }}" alt="{{ $p['name'] }}" class="inline-block w-6 h-6 rounded-full ring-2 ring-white object-cover">
                                                    @endforeach
                                                </div>
                                                <div class="flex items-center space-x-1 min-w-0">
                                                    <span class="font-semibold text-slate-800 text-xs truncate">{{ $remark['pic'] }}</span>
                                                    <span class="inline-flex items-center px-1 py-0.5 rounded text-[10px] font-semibold bg-slate-200 text-slate-700 border border-slate-300 shrink-0">
                                                        +{{ count($remark['pics']) - 1 }}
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
                                                            <img src="{{ $p['profile_path'] }}" alt="{{ $p['name'] }}" class="w-7 h-7 rounded-full object-cover border border-slate-200 flex-shrink-0">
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
                                        <div class="flex items-center space-x-2 min-w-0">
                                            <img src="{{ $remark['pic_profile_path'] }}" alt="PIC Profile" class="w-6 h-6 rounded-full object-cover border border-slate-200 flex-shrink-0">
                                            <span class="font-medium text-slate-800 text-xs truncate" title="{{ $remark['pic'] }}">{{ $remark['pic'] }}</span>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-1.5 py-2.5 font-mono text-xs font-semibold text-slate-800 break-all">{{ $remark['item_code'] }}</td>
                                <td class="px-1.5 py-2.5 text-[11px] text-slate-500 whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($remark['updated_at'])->timezone('Asia/Jakarta')->format('d M, H:i') }}
                                </td>
                                <td class="px-1.5 py-2.5 text-center font-medium text-[11px] text-slate-700 whitespace-nowrap">{{ $remark['time_range'] }}</td>
                                <td class="px-1 py-2.5 text-center">
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-700">
                                        {{ $remark['shift'] }}
                                    </span>
                                </td>
                                <td class="px-1.5 py-2.5 text-right font-mono text-slate-500">{{ number_format($remark['target']) }}</td>
                                <td class="px-1.5 py-2.5 text-right font-semibold font-mono text-slate-700">{{ number_format($remark['actual']) }}</td>
                                <td class="px-1.5 py-2.5 text-right font-bold font-mono text-slate-900">{{ number_format($remark['actual_production'] ?? 0) }}</td>
                                <td class="px-1.5 py-2.5 text-right">
                                    <div class="inline-flex items-center space-x-1">
                                        <span class="font-bold font-mono {{ ($remark['ng'] ?? 0) > 0 ? 'text-rose-700' : 'text-slate-400' }}">
                                            {{ $remark['ng'] ?? 0 }}
                                        </span>
                                        @if(($remark['ng'] ?? 0) > 0)
                                            <button type="button"
                                                    class="bg-rose-50 hover:bg-rose-100 text-rose-700 text-[10px] px-1.5 py-0.5 rounded font-semibold border border-rose-200 transition"
                                                    onclick='showNgDetails(@json($remark["ng_details"]))'>
                                                Details
                                            </button>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-1.5 py-2.5 text-center">
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-semibold leading-tight {{ $badgeClass }}">
                                        {{ $statusText }}
                                    </span>
                                    <div class="text-[10px] font-mono text-slate-500 mt-0.5">{{ $pct }}%</div>
                                    @if(!empty($remark['is_multi_item']))
                                        <div class="text-[10px] text-slate-400 mt-0.5">
                                            {{ min(round($remark['combined_actual_seconds'] / 60, 1), 60) }}m / 60m
                                        </div>
                                    @endif
                                </td>
                                <td class="px-2 py-2.5 text-slate-600 italic whitespace-normal break-words min-w-[160px]">{{ $remark['remark'] }}</td>
                            </tr>

                            @php
                                $nextShift = $data['hourly_remarks'][$index + 1]['shift'] ?? null;
                                $isLastInShift = $nextShift !== $currentShift;
                            @endphp

                            @if ($isLastInShift)
                                <tr x-show="shiftFilter === 'all' || shiftFilter === '{{ $currentShift }}'"
                                    class="bg-slate-100/70 text-slate-900 font-bold text-xs">
                                    <td colspan="5" class="px-2.5 py-2 text-right uppercase tracking-wide text-[11px] text-slate-600">Shift {{ $currentShift }} Totals</td>
                                    <td class="px-2.5 py-2 text-right font-mono text-slate-600">{{ number_format($totalShiftTarget) }}</td>
                                    <td class="px-2.5 py-2"></td>
                                    <td class="px-2.5 py-2 text-right font-mono text-slate-900">{{ number_format($totalActual) }}</td>
                                    <td class="px-2.5 py-2 text-right font-mono text-rose-700">{{ number_format($totalShiftNg) }}</td>
                                    <td colspan="2" class="px-2.5 py-2"></td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="px-4 py-3 bg-white border border-slate-200 rounded-xl text-xs text-slate-500">
            No hourly remarks recorded for {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}.
        </div>
    @endif
</section>
