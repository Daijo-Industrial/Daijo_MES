<section id="section-schedule" class="pt-8 scroll-mt-16 xl:scroll-mt-6 border-t border-slate-200 space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <div class="text-[11px] font-mono font-semibold uppercase tracking-widest text-slate-400">02 / Schedule &amp; Traceability</div>
            <h3 class="text-lg font-bold tracking-tight text-slate-900">Daily Item Code &amp; Pallet Traceability</h3>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
            <span>{{ count($data['daily_item_code'] ?? []) }} Planned</span>
            <span class="text-slate-300">&middot;</span>
            <span>{{ count($spkSummary) }} SPK {{ count($spkSummary) === 1 ? 'Group' : 'Groups' }}</span>
            <span class="text-slate-300">&middot;</span>
            <span>Total Purging: <strong class="font-semibold text-slate-900">{{ $ins['total_purging_kg'] ?? 0 }} KG</strong></span>
        </div>
    </div>

    <!-- Daily Item Code -->
    <div class="space-y-2">
        <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Daily Item Code &amp; Cycle Time</h4>

        @if(count($data['daily_item_code'] ?? []) > 0)
            <div class="border border-slate-200 rounded-xl bg-white shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left text-slate-600 border-collapse">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold uppercase text-[11px] tracking-wider">
                            <tr>
                                <th class="px-2.5 py-2.5">Item Code</th>
                                <th class="px-2.5 py-2.5">Item Name</th>
                                <th class="px-2 py-2.5 text-center">Shift</th>
                                <th class="px-2.5 py-2.5 text-right">Planned</th>
                                <th class="px-2.5 py-2.5 text-right">Produksi</th>
                                <th class="px-2.5 py-2.5 text-right">Cycle Time</th>
                                <th class="px-2.5 py-2.5 text-right">SAP CT</th>
                                <th class="px-2.5 py-2.5">Start Time</th>
                                <th class="px-2.5 py-2.5">End Time</th>
                                <th class="px-2.5 py-2.5 text-center">Berat Purging</th>
                                <th class="px-2.5 py-2.5 text-center">Delivery</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($data['daily_item_code'] as $dailyItem)
                                @php
                                    $metPlan = $dailyItem['total_scanned_quantity'] >= $dailyItem['quantity'];
                                    $actCt = is_numeric($dailyItem['cycle_time_seconds']) ? (float) $dailyItem['cycle_time_seconds'] : null;
                                    $sapCt = is_numeric($dailyItem['sap_cycle_time']) ? (float) $dailyItem['sap_cycle_time'] : null;
                                    $ctDiff = ($actCt !== null && $sapCt !== null) ? round($actCt - $sapCt, 1) : null;
                                @endphp
                                <tr class="hover:bg-slate-50 border-l-4 {{ $metPlan ? 'border-l-emerald-500' : 'border-l-rose-500' }}">
                                    <td class="px-1.5 py-2.5 font-mono font-semibold text-slate-800 break-all">{{ $dailyItem['item_code'] }}</td>
                                    <td class="px-1.5 py-2.5 text-slate-700 truncate" title="{{ $dailyItem['item_name'] }}">{{ $dailyItem['item_name'] }}</td>
                                    <td class="px-1 py-2.5 text-center">{{ $dailyItem['shift'] }}</td>
                                    <td class="px-1.5 py-2.5 text-right font-mono">{{ number_format($dailyItem['quantity']) }}</td>
                                    <td class="px-1.5 py-2.5 text-right font-mono font-bold {{ $metPlan ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ number_format($dailyItem['total_scanned_quantity']) }}
                                    </td>
                                    <td class="px-1.5 py-2.5 text-right">
                                        <span class="whitespace-nowrap">{{ $dailyItem['cycle_time_seconds'] }} Detik</span>
                                        @if($ctDiff !== null && $ctDiff != 0)
                                            <div class="mt-0.5">
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $ctDiff > 0 ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                                                    {{ $ctDiff > 0 ? '+' . $ctDiff : $ctDiff }}s
                                                </span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-1.5 py-2.5 text-right whitespace-nowrap">{{ $dailyItem['sap_cycle_time'] }} Detik</td>
                                    <td class="px-1.5 py-2.5">
                                        <div class="text-[10px] text-slate-400 leading-tight">{{ $dailyItem['start_date'] }}</div>
                                        <div class="font-mono font-semibold text-slate-700">{{ \Carbon\Carbon::parse($dailyItem['start_time'])->subHours(7)->format('H:i') }}</div>
                                    </td>
                                    <td class="px-1.5 py-2.5">
                                        <div class="text-[10px] text-slate-400 leading-tight">{{ $dailyItem['end_date'] }}</div>
                                        <div class="font-mono font-semibold text-slate-700">{{ \Carbon\Carbon::parse($dailyItem['end_time'])->subHours(7)->format('H:i') }}</div>
                                    </td>
                                    <td class="px-1.5 py-2.5 text-center font-semibold text-amber-700 whitespace-nowrap">
                                        {{ !is_null($dailyItem['resin_usage']) ? $dailyItem['resin_usage'] . ' KG' : '-' }}
                                    </td>
                                    <td class="px-1.5 py-2.5 text-center">
                                        <button type="button"
                                                class="btn-delivery-schedule bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold py-1 px-2.5 rounded-md transition"
                                                data-item-code="{{ $dailyItem['item_code'] }}"
                                                data-item-name="{{ $dailyItem['item_name'] }}"
                                                data-delsched='@json($dailyItem['delsched'] ?? [])'>
                                            Schedule
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="px-4 py-3 bg-white border border-slate-200 rounded-xl text-xs text-slate-500">
                No Daily Item Code scheduled for this date.
            </div>
        @endif
    </div>

    <!-- Scanned Data & Pallet Traceability -->
    <div class="space-y-2">
        <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Scanned Data &amp; Pallet Traceability</h4>

        @if(count($spkSummary) > 0)
            <div class="border border-slate-200 rounded-xl bg-white shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left text-slate-600 border-collapse">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold uppercase text-[11px] tracking-wider">
                            <tr>
                                <th class="px-4 py-2.5">Item Code</th>
                                <th class="px-4 py-2.5">SPK Code</th>
                                <th class="px-4 py-2.5 text-right">Accumulated Quantity</th>
                                <th class="px-4 py-2.5 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($spkSummary as $spkKey => $summary)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-2.5 font-mono font-semibold text-slate-800">{{ $summary['item_code'] }}</td>
                                    <td class="px-4 py-2.5 font-mono font-semibold text-slate-800">{{ $summary['spk_code'] }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono font-bold text-slate-900">{{ number_format($summary['accumulated_quantity']) }}</td>
                                    <td class="px-4 py-2.5 text-center">
                                        <button type="button" class="toggle-details bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-3 py-1 rounded-md transition" data-spk="{{ $spkKey }}">
                                            View Details
                                        </button>
                                    </td>
                                </tr>
                                <tr class="spk-details hidden bg-slate-50/70" id="details-{{ $spkKey }}">
                                    <td colspan="4" class="p-3">
                                        <table class="w-full border border-slate-200 rounded-lg bg-white text-xs">
                                            <thead class="bg-slate-100 text-slate-700">
                                                <tr>
                                                    <th class="px-3 py-2 text-left">Warehouse</th>
                                                    <th class="px-3 py-2 text-right">Quantity</th>
                                                    <th class="px-3 py-2 text-left">Label</th>
                                                    <th class="px-3 py-2 text-left">Pallet ID</th>
                                                    <th class="px-3 py-2 text-left">Status Store</th>
                                                    <th class="px-3 py-2 text-left">User</th>
                                                    <th class="px-3 py-2 text-left">Scanned At</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                @foreach ($spkDetails[$spkKey] as $detail)
                                                    <tr>
                                                        <td class="px-3 py-2">{{ $detail['warehouse'] }}</td>
                                                        <td class="px-3 py-2 text-right font-mono">{{ $detail['quantity'] }}</td>
                                                        <td class="px-3 py-2 font-mono font-semibold">{{ $detail['label'] }}</td>
                                                        <td class="px-3 py-2 font-mono text-xs">
                                                            @if (! empty($detail['pallet_id']))
                                                                <span class="inline-flex items-center font-bold text-slate-800 bg-slate-100 border border-slate-300 px-2 py-0.5 rounded select-all">
                                                                    {{ $detail['pallet_id'] }}
                                                                </span>
                                                            @else
                                                                <span class="text-slate-400 italic text-xs">Belum di-Pallet</span>
                                                            @endif
                                                        </td>
                                                        <td class="px-3 py-2 text-xs">
                                                            @if (empty($detail['pallet_id']))
                                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                                                    Belum Dikirim
                                                                </span>
                                                            @elseif (! empty($detail['rack_position']))
                                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-300">
                                                                    Di Rak {{ $detail['rack_position'] }}
                                                                </span>
                                                            @elseif ($detail['pallet_status'] === 'TEMPORARY')
                                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-300">
                                                                    Temporary (Transit)
                                                                </span>
                                                            @elseif ($detail['pallet_status'] === 'OUT')
                                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-rose-50 text-rose-800 border border-rose-300">
                                                                    OUT
                                                                </span>
                                                            @else
                                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-sky-50 text-sky-800 border border-sky-200">
                                                                    Terkirim (Menunggu Rak)
                                                                </span>
                                                            @endif
                                                        </td>
                                                        <td class="px-3 py-2">{{ $detail['user'] }}</td>
                                                        <td class="px-3 py-2">{{ $detail['scanned_at'] }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="px-4 py-3 bg-white border border-slate-200 rounded-xl text-xs text-slate-500">
                No Scanned Data recorded for this date.
            </div>
        @endif
    </div>
</section>
