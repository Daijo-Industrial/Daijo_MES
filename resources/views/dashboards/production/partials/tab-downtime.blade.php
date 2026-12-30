<section id="section-downtime" class="pt-8 scroll-mt-16 xl:scroll-mt-6 border-t border-slate-200 space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <div class="text-[11px] font-mono font-semibold uppercase tracking-widest text-slate-400">03 / Downtime &amp; Maintenance</div>
            <h3 class="text-lg font-bold tracking-tight text-slate-900">Mould Change, Adjusting, Repair &amp; Other Downtime Logs</h3>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
            <span>Mould/Adjust: <strong class="font-semibold text-slate-900">{{ count($combinedMouldAdjustLogs) }}</strong> ({{ $mouldMin + $adjustMin }}m)</span>
            <span class="text-slate-300">&middot;</span>
            <span>Repair: <strong class="font-semibold text-slate-900">{{ count($filteredRepairLogs) }}</strong> ({{ $repairMin }}m)</span>
            <span class="text-slate-300">&middot;</span>
            <span>Other: <strong class="font-semibold text-slate-900">{{ count($filteredOtherLogs ?? []) }}</strong> ({{ $otherMin ?? 0 }}m)</span>
            @if(count($combinedMouldAdjustLogs) > 0)
                <button type="button" id="showDetails"
                        class="ml-1 px-2.5 py-1 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-md transition">
                    Open Fullscreen Modal
                </button>
            @endif
        </div>
    </div>

    <!-- Mould Change & Adjusting Machine Logs -->
    <div class="space-y-2">
        <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Mould Change &amp; Adjusting Logs</h4>

        @if(count($combinedMouldAdjustLogs) > 0)
            <div class="border border-slate-200 rounded-xl bg-white shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left text-slate-600 border-collapse">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold uppercase text-[11px] tracking-wider">
                            <tr>
                                <th class="px-2.5 py-2.5">Type</th>
                                <th class="px-2.5 py-2.5">Item Code</th>
                                <th class="px-2.5 py-2.5">Start Time</th>
                                <th class="px-2.5 py-2.5">End Time</th>
                                <th class="px-2.5 py-2.5 text-center">Predicted</th>
                                <th class="px-2.5 py-2.5 text-center">Actual</th>
                                <th class="px-2.5 py-2.5">PIC</th>
                                <th class="px-2.5 py-2.5">Status</th>
                                <th class="px-2.5 py-2.5">NG Adjuster</th>
                                <th class="px-2.5 py-2.5">Remark</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($combinedMouldAdjustLogs as $log)
                                @php $isProblem = ($log['status'] ?? '') === 'problem'; @endphp
                                <tr class="hover:bg-slate-50 border-l-4 {{ $isProblem ? 'border-l-rose-500' : 'border-l-emerald-500' }}">
                                    <td class="px-1.5 py-2.5 font-semibold text-slate-800">
                                        {{ in_array($log, $data['mould_change_log'] ?? [], true) ? 'Mould Change' : 'Adjusting Machine' }}
                                    </td>
                                    <td class="px-1.5 py-2.5 font-mono font-semibold text-slate-800 break-all">{{ $log['item_code'] }}</td>
                                    @php
                                        $mcStart = \Carbon\Carbon::parse($log['start_time'])->setTimezone('Asia/Jakarta');
                                        $mcEnd = \Carbon\Carbon::parse($log['end_time'])->setTimezone('Asia/Jakarta');
                                    @endphp
                                    <td class="px-1.5 py-2.5">
                                        <div class="text-[10px] text-slate-400 leading-tight">{{ $mcStart->format('Y-m-d') }}</div>
                                        <div class="font-mono font-semibold text-slate-700">{{ $mcStart->format('H:i') }}</div>
                                    </td>
                                    <td class="px-1.5 py-2.5">
                                        <div class="text-[10px] text-slate-400 leading-tight">{{ $mcEnd->format('Y-m-d') }}</div>
                                        <div class="font-mono font-semibold text-slate-700">{{ $mcEnd->format('H:i') }}</div>
                                    </td>
                                    <td class="px-1.5 py-2.5 text-center text-slate-500">{{ $log['predicted_time'] }}m</td>
                                    <td class="px-1.5 py-2.5 text-center font-bold {{ $isProblem ? 'text-rose-700' : 'text-slate-800' }}">{{ $log['actual_time'] }}m</td>
                                    <td class="px-1.5 py-2.5">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <img src="{{ asset($log['pic_profile_path']) }}" alt="{{ $log['pic'] }}" class="w-6 h-6 rounded-full object-cover border border-slate-200 shrink-0">
                                            <span class="font-medium text-slate-800 truncate">{{ $log['pic'] }}</span>
                                        </div>
                                    </td>
                                    <td class="px-1.5 py-2.5">
                                        <span class="px-1.5 py-0.5 rounded text-[11px] font-semibold {{ $isProblem ? 'bg-rose-50 text-rose-800 border border-rose-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200' }}">
                                            {{ ucfirst($log['status'] ?? 'N/A') }}
                                        </span>
                                    </td>
                                    <td class="px-1.5 py-2.5">
                                        @if(($log['total_ng'] ?? 0) > 0)
                                            <span class="inline-block bg-rose-50 text-rose-800 border border-rose-200 font-semibold px-2 py-0.5 rounded">{{ $log['total_ng'] }} pcs</span>
                                            @if(!empty($log['ng_details']))
                                                <div class="text-[10px] text-slate-600 mt-1 space-y-0.5">
                                                    @foreach($log['ng_details'] as $ng)
                                                        <div>{{ $ng['type'] }}: <strong>{{ $ng['quantity'] }}</strong></div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-2 py-2.5 text-slate-600 italic break-words">{{ $log['remark'] ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="px-4 py-3 bg-white border border-slate-200 rounded-xl text-xs text-slate-500">
                No Mould Change or Adjusting logs recorded for this date.
            </div>
        @endif
    </div>

    <!-- Repair Machine Logs -->
    <div class="space-y-2">
        <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Repair Machine Logs</h4>

        @if(count($filteredRepairLogs) > 0)
            <div class="border border-slate-200 rounded-xl bg-white shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full divide-y divide-slate-100 text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold uppercase text-[11px] tracking-wider">
                            <tr>
                                <th class="px-3 py-2.5 text-left">Operator &amp; Machine</th>
                                <th class="px-3 py-2.5 text-left">Status</th>
                                <th class="px-3 py-2.5 text-left">Start Time</th>
                                <th class="px-3 py-2.5 text-left">End Time</th>
                                <th class="px-3 py-2.5 text-left">Duration</th>
                                <th class="px-3 py-2.5 text-left">Problem</th>
                                <th class="px-3 py-2.5 text-left">Remark</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($filteredRepairLogs as $repairLog)
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="px-3 py-2.5">
                                        <div class="flex items-center space-x-2 min-w-0">
                                            <img src="{{ $repairLog['pic_profile_path'] }}" alt="{{ $repairLog['pic'] }}" class="w-7 h-7 rounded-full border border-slate-200 object-cover shrink-0">
                                            <div class="min-w-0">
                                                <div class="font-bold text-slate-800 truncate">{{ $repairLog['pic'] }}</div>
                                                <div class="text-[10px] text-slate-500 font-semibold uppercase">{{ $repairLog['machine_name'] }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                        @if(!$repairLog['is_completed'])
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                Ongoing
                                            </span>
                                        @elseif(($repairLog['status'] ?? '') === 'problem')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-rose-50 text-rose-800 border border-rose-200">
                                                Problem (&gt;30m)
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                Safe (&le;30m)
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-600 font-medium whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($repairLog['start_time'])->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-600 font-medium whitespace-nowrap">
                                        @if($repairLog['end_time'])
                                            {{ \Carbon\Carbon::parse($repairLog['end_time'])->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}
                                        @else
                                            <span class="text-slate-400 italic font-normal">-</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 font-semibold text-slate-800 whitespace-nowrap">
                                        @if(!$repairLog['is_completed'])
                                            <span class="text-amber-700 font-medium">{{ $repairLog['actual_time'] }} min (elapsed)</span>
                                        @else
                                            <span class="{{ ($repairLog['status'] ?? '') === 'problem' ? 'text-rose-700' : 'text-slate-700' }}">{{ $repairLog['actual_time'] }} min</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-700 font-medium truncate" title="{{ $repairLog['problem'] }}">
                                        {{ $repairLog['problem'] }}
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-600 italic truncate" title="{{ $repairLog['remark'] ?: 'No remark' }}">
                                        {{ $repairLog['remark'] ?: '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="px-4 py-3 bg-white border border-slate-200 rounded-xl text-xs text-slate-500">
                No Repair Machine Logs Available for {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}.
            </div>
        @endif
    </div>

    <!-- Other Downtime Logs -->
    <div class="space-y-2">
        <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Other Downtime Logs</h4>

        @if(count($filteredOtherLogs ?? []) > 0)
            <div class="border border-slate-200 rounded-xl bg-white shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full divide-y divide-slate-100 text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold uppercase text-[11px] tracking-wider">
                            <tr>
                                <th class="px-3 py-2.5 text-left">Operator &amp; Machine</th>
                                <th class="px-3 py-2.5 text-left">Status</th>
                                <th class="px-3 py-2.5 text-left">Start Time</th>
                                <th class="px-3 py-2.5 text-left">End Time</th>
                                <th class="px-3 py-2.5 text-left">Duration</th>
                                <th class="px-3 py-2.5 text-left">Reason</th>
                                <th class="px-3 py-2.5 text-left">Remark</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($filteredOtherLogs as $otherLog)
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="px-3 py-2.5">
                                        <div class="flex items-center space-x-2 min-w-0">
                                            <img src="{{ $otherLog['pic_profile_path'] }}" alt="{{ $otherLog['pic'] }}" class="w-7 h-7 rounded-full border border-slate-200 object-cover shrink-0">
                                            <div class="min-w-0">
                                                <div class="font-bold text-slate-800 truncate">{{ $otherLog['pic'] }}</div>
                                                <div class="text-[10px] text-slate-500 font-semibold uppercase">{{ $otherLog['machine_name'] }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                        @if(!$otherLog['is_completed'])
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                Ongoing
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                                Completed
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-600 font-medium whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($otherLog['start_time'])->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-600 font-medium whitespace-nowrap">
                                        @if($otherLog['end_time'])
                                            {{ \Carbon\Carbon::parse($otherLog['end_time'])->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}
                                        @else
                                            <span class="text-slate-400 italic font-normal">-</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 font-semibold text-slate-800 whitespace-nowrap">
                                        @if(!$otherLog['is_completed'])
                                            <span class="text-amber-700 font-medium">{{ $otherLog['actual_time'] }} min (elapsed)</span>
                                        @else
                                            <span class="text-slate-700">{{ $otherLog['actual_time'] }} min</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-700 font-medium truncate" title="{{ $otherLog['reason'] }}">
                                        {{ $otherLog['reason'] }}
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-600 italic truncate" title="{{ $otherLog['remark'] ?: 'No remark' }}">
                                        {{ $otherLog['remark'] ?: '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="px-4 py-3 bg-white border border-slate-200 rounded-xl text-xs text-slate-500">
                No Other Downtime Logs Available for {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}.
            </div>
        @endif
    </div>
</section>
