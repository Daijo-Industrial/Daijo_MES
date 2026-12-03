<div x-show="activeTab === 'all' || activeTab === 'downtime'" class="space-y-4">
    <!-- Time & Downtime Composition Bar -->
    <div class="border border-slate-200 rounded-lg p-4 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
            <h4 class="text-sm font-bold text-slate-800">Time Utilization &amp; Downtime Split</h4>
            <span class="text-xs text-slate-500">Total Mould Changes: <strong class="text-slate-800">{{ count($data['mould_change_log'] ?? []) }}</strong> &middot; Setup Downtime: <strong class="text-slate-800">{{ $mouldMin + $adjustMin }} min</strong></span>
        </div>
        <div class="w-full h-3 rounded-full bg-slate-100 overflow-hidden flex">
            <div class="bg-emerald-600 h-full" style="width: {{ round(($prodMin / $barTotalMin) * 100, 1) }}%" title="Productive: {{ $prodMin }} min"></div>
            <div class="bg-amber-500 h-full" style="width: {{ round(($mouldMin / $barTotalMin) * 100, 1) }}%" title="Mould Change: {{ $mouldMin }} min"></div>
            <div class="bg-orange-500 h-full" style="width: {{ round(($adjustMin / $barTotalMin) * 100, 1) }}%" title="Adjusting: {{ $adjustMin }} min"></div>
            <div class="bg-rose-600 h-full" style="width: {{ round(($repairMin / $barTotalMin) * 100, 1) }}%" title="Repair: {{ $repairMin }} min"></div>
            <div class="bg-slate-400 h-full" style="width: {{ round(($lossMin / $barTotalMin) * 100, 1) }}%" title="Unaccounted Loss: {{ $lossMin }} min"></div>
        </div>
        <div class="mt-2.5 flex flex-wrap items-center gap-4 text-xs text-slate-600">
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-600"></span> Productive ({{ $prodMin }}m)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-amber-500"></span> Mould Change ({{ $mouldMin }}m)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-orange-500"></span> Adjusting ({{ $adjustMin }}m)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-rose-600"></span> Repair ({{ $repairMin }}m)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-slate-400"></span> Unaccounted Loss ({{ $lossMin }}m)</span>
        </div>
    </div>

    <!-- Mould Change & Adjusting Machine Logs -->
    <div class="border border-slate-200 rounded-lg bg-white overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h4 class="text-sm font-bold text-slate-800">Mould Change &amp; Adjusting Logs ({{ count($combinedMouldAdjustLogs) }})</h4>
            <button type="button" id="showDetails"
                    class="px-3 py-1 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-md transition">
                Open Fullscreen Modal
            </button>
        </div>
        @if(count($combinedMouldAdjustLogs) > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left text-slate-600 border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase tracking-wider">
                        <tr>
                            <th class="px-3 py-2.5">Type</th>
                            <th class="px-3 py-2.5">Item Code</th>
                            <th class="px-3 py-2.5">Start Time</th>
                            <th class="px-3 py-2.5">End Time</th>
                            <th class="px-3 py-2.5 text-center">Predicted</th>
                            <th class="px-3 py-2.5 text-center">Actual</th>
                            <th class="px-3 py-2.5">PIC</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-3 py-2.5">NG Adjuster</th>
                            <th class="px-3 py-2.5">Remark</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($combinedMouldAdjustLogs as $log)
                            @php $isProblem = ($log['status'] ?? '') === 'problem'; @endphp
                            <tr class="hover:bg-slate-50 border-l-4 {{ $isProblem ? 'border-l-rose-500' : 'border-l-emerald-500' }}">
                                <td class="px-3 py-2.5 font-semibold text-slate-800 whitespace-nowrap">
                                    {{ in_array($log, $data['mould_change_log'] ?? [], true) ? 'Mould Change' : 'Adjusting Machine' }}
                                </td>
                                <td class="px-3 py-2.5 font-mono font-semibold text-slate-800">{{ $log['item_code'] }}</td>
                                <td class="px-3 py-2.5 whitespace-nowrap">{{ \Carbon\Carbon::parse($log['start_time'])->setTimezone('Asia/Jakarta')->format('Y-m-d H:i') }}</td>
                                <td class="px-3 py-2.5 whitespace-nowrap">{{ \Carbon\Carbon::parse($log['end_time'])->setTimezone('Asia/Jakarta')->format('Y-m-d H:i') }}</td>
                                <td class="px-3 py-2.5 text-center text-slate-500">{{ $log['predicted_time'] }}m</td>
                                <td class="px-3 py-2.5 text-center font-bold {{ $isProblem ? 'text-rose-700' : 'text-slate-800' }}">{{ $log['actual_time'] }}m</td>
                                <td class="px-3 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <img src="{{ asset($log['pic_profile_path']) }}" alt="{{ $log['pic'] }}" class="w-6 h-6 rounded-full object-cover border border-slate-200">
                                        <span class="font-medium text-slate-800">{{ $log['pic'] }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $isProblem ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200' }}">
                                        {{ ucfirst($log['status'] ?? 'N/A') }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5">
                                    @if(($log['total_ng'] ?? 0) > 0)
                                        <span class="inline-block bg-rose-100 text-rose-800 font-semibold px-2 py-0.5 rounded">{{ $log['total_ng'] }} pcs</span>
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
                                <td class="px-3 py-2.5 text-slate-600 italic">{{ $log['remark'] ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-xs text-slate-500 px-4 py-5 text-center">No Mould Change or Adjusting logs recorded for this date.</p>
        @endif
    </div>

    <!-- Repair Machine Logs -->
    <div class="border border-slate-200 rounded-lg bg-white overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h4 class="text-sm font-bold text-slate-800">Repair Machine Logs</h4>
            <span class="bg-slate-200 text-slate-700 text-xs px-2 py-0.5 rounded font-semibold">{{ count($filteredRepairLogs) }} Data</span>
        </div>
        @if(count($filteredRepairLogs) > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-bold text-slate-500 uppercase tracking-wider">Operator &amp; Machine</th>
                            <th class="px-4 py-3 text-left font-bold text-slate-500 uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3 text-left font-bold text-slate-500 uppercase tracking-wider">Start Time</th>
                            <th class="px-4 py-3 text-left font-bold text-slate-500 uppercase tracking-wider">End Time</th>
                            <th class="px-4 py-3 text-left font-bold text-slate-500 uppercase tracking-wider">Duration</th>
                            <th class="px-4 py-3 text-left font-bold text-slate-500 uppercase tracking-wider">Problem</th>
                            <th class="px-4 py-3 text-left font-bold text-slate-500 uppercase tracking-wider">Remark</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($filteredRepairLogs as $repairLog)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="flex items-center space-x-2.5">
                                        <img src="{{ $repairLog['pic_profile_path'] }}" alt="{{ $repairLog['pic'] }}" class="w-8 h-8 rounded-full border border-slate-200 object-cover">
                                        <div>
                                            <div class="font-bold text-slate-800">{{ $repairLog['pic'] }}</div>
                                            <div class="text-[10px] text-slate-500 font-semibold uppercase">Machine: {{ $repairLog['machine_name'] }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if(!$repairLog['is_completed'])
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                                            Ongoing
                                        </span>
                                    @elseif(($repairLog['status'] ?? '') === 'problem')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-rose-100 text-rose-800 border border-rose-200">
                                            Problem (&gt;30m)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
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
                                        <span class="text-amber-700 font-medium">{{ $repairLog['actual_time'] }} min (elapsed)</span>
                                    @else
                                        <span class="{{ ($repairLog['status'] ?? '') === 'problem' ? 'text-rose-700' : 'text-slate-700' }}">{{ $repairLog['actual_time'] }} min</span>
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
        @else
            <p class="p-4 text-center text-slate-500 text-xs">
                No Repair Machine Logs Available for {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}
            </p>
        @endif
    </div>
</div>
