@php
    $mouldList = ($mouldChangeLogs ?? collect())->map(function ($log) {
        return [
            'type' => 'mould',
            'type_label' => 'Mould Change',
            'badge_class' => 'bg-amber-50 text-amber-800 border-amber-200',
            'id' => $log->id,
            'sort_ts' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->timestamp : 0,
            'start_raw' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') : '',
            'end_raw' => $log->end_time ? \Carbon\Carbon::parse($log->end_time)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') : '',
            'start_fmt' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->timezone('Asia/Jakarta')->format('d-m H:i') : '-',
            'end_fmt' => $log->end_time ? \Carbon\Carbon::parse($log->end_time)->timezone('Asia/Jakarta')->format('d-m H:i') : 'Ongoing',
            'is_ongoing' => is_null($log->end_time),
            'duration' => $log->total_pengerjaan,
            'primary' => $log->item_code ?: '-',
            'secondary' => null,
            'pic' => $log->pic ?: '-',
            'remark' => $log->remark ?: '',
            'ng_total' => 0,
            'ng_details' => [],
        ];
    });

    $adjustList = ($adjustMachineLogs ?? collect())->map(function ($log) {
        return [
            'type' => 'adjust',
            'type_label' => 'Adjusting',
            'badge_class' => 'bg-sky-50 text-sky-800 border-sky-200',
            'id' => $log->id,
            'sort_ts' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->timestamp : 0,
            'start_raw' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') : '',
            'end_raw' => $log->end_time ? \Carbon\Carbon::parse($log->end_time)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') : '',
            'start_fmt' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->timezone('Asia/Jakarta')->format('d-m H:i') : '-',
            'end_fmt' => $log->end_time ? \Carbon\Carbon::parse($log->end_time)->timezone('Asia/Jakarta')->format('d-m H:i') : 'Ongoing',
            'is_ongoing' => is_null($log->end_time),
            'duration' => $log->total_pengerjaan,
            'primary' => $log->item_code ?: '-',
            'secondary' => null,
            'pic' => $log->pic ?: '-',
            'remark' => $log->remark ?: '',
            'ng_total' => (int) ($log->total_ng ?? 0),
            'ng_details' => $log->ngDetails ? $log->ngDetails->map(fn ($ng) => ($ng->ngType?->ng_type ?? 'NG') . ': ' . $ng->ng_quantity)->values()->all() : [],
        ];
    });

    $repairList = ($repairMachineLogs ?? collect())->map(function ($log) {
        return [
            'type' => 'repair',
            'type_label' => 'Repairing',
            'badge_class' => 'bg-rose-50 text-rose-800 border-rose-200',
            'id' => $log->id,
            'sort_ts' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->timestamp : 0,
            'start_raw' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') : '',
            'end_raw' => $log->finish_repair ? \Carbon\Carbon::parse($log->finish_repair)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') : '',
            'start_fmt' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->timezone('Asia/Jakarta')->format('d-m H:i') : '-',
            'end_fmt' => $log->finish_repair ? \Carbon\Carbon::parse($log->finish_repair)->timezone('Asia/Jakarta')->format('d-m H:i') : 'Ongoing',
            'is_ongoing' => is_null($log->finish_repair),
            'duration' => $log->total_pengerjaan,
            'primary' => $log->problem ?: '-',
            'secondary' => $log->item_code ?: null,
            'pic' => $log->pic ?: '-',
            'remark' => $log->remark ?: '',
            'ng_total' => 0,
            'ng_details' => [],
        ];
    });

    $otherList = ($otherDowntimeLogs ?? collect())->map(function ($log) {
        return [
            'type' => 'other',
            'type_label' => 'Other',
            'badge_class' => 'bg-slate-100 text-slate-800 border-slate-300',
            'id' => $log->id,
            'sort_ts' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->timestamp : 0,
            'start_raw' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') : '',
            'end_raw' => $log->end_time ? \Carbon\Carbon::parse($log->end_time)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') : '',
            'start_fmt' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->timezone('Asia/Jakarta')->format('d-m H:i') : '-',
            'end_fmt' => $log->end_time ? \Carbon\Carbon::parse($log->end_time)->timezone('Asia/Jakarta')->format('d-m H:i') : 'Ongoing',
            'is_ongoing' => is_null($log->end_time),
            'duration' => $log->total_pengerjaan,
            'primary' => $log->reason ?: '-',
            'secondary' => $log->item_code ?: null,
            'pic' => $log->pic ?: '-',
            'remark' => $log->remark ?: '',
            'ng_total' => 0,
            'ng_details' => [],
        ];
    });

    $allDowntimeLogs = $mouldList
        ->concat($adjustList)
        ->concat($repairList)
        ->concat($otherList)
        ->sortByDesc('sort_ts')
        ->values();

    $countAll = $allDowntimeLogs->count();
    $countMould = $mouldList->count();
    $countAdjust = $adjustList->count();
    $countRepair = $repairList->count();
    $countOther = $otherList->count();
    $allowEdit = $allowEdit ?? true;
@endphp

<div id="logsContainer" class="w-full" x-data="{ logTab: 'all' }">
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <!-- Header & Segmented Filter Tabs -->
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <h2 class="text-sm font-bold text-slate-900">Today's Downtime Logs</h2>
                <span class="px-2 py-0.5 text-[11px] font-semibold bg-slate-200 text-slate-700 rounded">
                    {{ $countAll }} entries
                </span>
            </div>

            <div class="inline-flex flex-wrap items-center gap-1 bg-slate-200/70 p-1 rounded-lg" role="tablist" aria-label="Filter downtime logs">
                <button type="button" @click="logTab = 'all'" role="tab"
                    :class="logTab === 'all' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="px-2.5 py-1.5 text-xs font-semibold rounded-md transition">
                    All ({{ $countAll }})
                </button>
                <button type="button" @click="logTab = 'mould'" role="tab"
                    :class="logTab === 'mould' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="px-2.5 py-1.5 text-xs font-semibold rounded-md transition">
                    Mould ({{ $countMould }})
                </button>
                <button type="button" @click="logTab = 'adjust'" role="tab"
                    :class="logTab === 'adjust' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="px-2.5 py-1.5 text-xs font-semibold rounded-md transition">
                    Adjust ({{ $countAdjust }})
                </button>
                <button type="button" @click="logTab = 'repair'" role="tab"
                    :class="logTab === 'repair' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="px-2.5 py-1.5 text-xs font-semibold rounded-md transition">
                    Repair ({{ $countRepair }})
                </button>
                <button type="button" @click="logTab = 'other'" role="tab"
                    :class="logTab === 'other' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="px-2.5 py-1.5 text-xs font-semibold rounded-md transition">
                    Other ({{ $countOther }})
                </button>
            </div>
        </div>

        @if($allDowntimeLogs->isEmpty())
            <div class="px-4 py-8 text-center text-xs text-slate-500">
                No downtime logs recorded for this shift.
            </div>
        @else
            <div class="overflow-x-auto max-h-[380px] overflow-y-auto">
                <table class="w-full table-fixed text-xs text-left border-collapse">
                    <thead class="sticky top-0 bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[10px] tracking-wider font-semibold z-10">
                        <tr>
                            <th class="w-[12%] px-3 py-2.5">Type</th>
                            <th class="w-[18%] px-2 py-2.5">Start / End</th>
                            <th class="w-[10%] px-2 py-2.5">Duration</th>
                            <th class="w-[20%] px-2 py-2.5">Item / Reason</th>
                            <th class="w-[14%] px-2 py-2.5">PIC</th>
                            <th class="w-[18%] px-2 py-2.5">Remark / NG</th>
                            <th class="w-[8%] px-2 py-2.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($allDowntimeLogs as $row)
                            <tr x-show="logTab === 'all' || logTab === '{{ $row['type'] }}'"
                                class="hover:bg-slate-50/80 transition-colors {{ $row['is_ongoing'] ? 'bg-amber-50/40' : '' }}">
                                <td class="px-3 py-2.5 align-top">
                                    <span class="inline-block px-2 py-0.5 rounded border text-[11px] font-semibold leading-tight {{ $row['badge_class'] }}">
                                        {{ $row['type_label'] }}
                                    </span>
                                </td>
                                <td class="px-2 py-2.5 align-top text-slate-700 leading-snug">
                                    <div class="font-medium">{{ $row['start_fmt'] }}</div>
                                    <div class="text-[11px] {{ $row['is_ongoing'] ? 'text-amber-700 font-semibold' : 'text-slate-500' }}">
                                        {{ $row['end_fmt'] }}
                                    </div>
                                </td>
                                <td class="px-2 py-2.5 align-top font-semibold text-slate-900 whitespace-nowrap">
                                    @if(!is_null($row['duration']))
                                        {{ $row['duration'] }} min
                                    @else
                                        <span class="text-slate-400 font-normal">-</span>
                                    @endif
                                </td>
                                <td class="px-2 py-2.5 align-top">
                                    <div class="font-semibold text-slate-900 break-words">{{ $row['primary'] }}</div>
                                    @if(!empty($row['secondary']))
                                        <div class="text-[11px] text-slate-500 truncate">{{ $row['secondary'] }}</div>
                                    @endif
                                </td>
                                <td class="px-2 py-2.5 align-top text-slate-700 break-words">
                                    {{ $row['pic'] }}
                                </td>
                                <td class="px-2 py-2.5 align-top text-slate-600">
                                    @if($row['remark'] !== '')
                                        <div class="break-words">{{ $row['remark'] }}</div>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                    @if($row['ng_total'] > 0)
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-800 border border-rose-200 text-[10px] font-semibold">
                                                NG: {{ $row['ng_total'] }} pcs
                                            </span>
                                            @foreach($row['ng_details'] as $ngText)
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px]">
                                                    {{ $ngText }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="px-2 py-2.5 align-top text-right">
                                    @if($allowEdit)
                                        <button type="button"
                                            onclick="openEditLogModal('{{ $row['type'] }}', {{ $row['id'] }}, '{{ $row['start_raw'] }}', '{{ $row['end_raw'] }}', @js($row['remark']))"
                                            class="px-2.5 py-1 text-[11px] font-semibold text-slate-700 bg-white border border-slate-300 rounded-md hover:bg-slate-100 transition">
                                            Edit
                                        </button>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
