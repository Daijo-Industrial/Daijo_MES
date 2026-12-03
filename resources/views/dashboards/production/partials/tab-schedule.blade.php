<div x-show="activeTab === 'all' || activeTab === 'schedule'" class="space-y-4">
    <!-- Daily Item Code -->
    <div class="border border-slate-200 rounded-lg bg-white overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h4 class="text-sm font-bold text-slate-800">Daily Item Code &amp; Cycle Time</h4>
            <span class="text-xs text-slate-500">Total Purging: <strong class="text-slate-800">{{ $ins['total_purging_kg'] ?? 0 }} KG</strong></span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs sm:text-sm text-left text-slate-600 border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase text-xs tracking-wider">
                    <tr>
                        <th class="px-3 py-2.5">Item Code</th>
                        <th class="px-3 py-2.5">Item Name</th>
                        <th class="px-3 py-2.5 text-center">Shift</th>
                        <th class="px-3 py-2.5 text-right">Planned</th>
                        <th class="px-3 py-2.5 text-right">Produksi</th>
                        <th class="px-3 py-2.5 text-right">Cycle Time</th>
                        <th class="px-3 py-2.5 text-right">SAP CT</th>
                        <th class="px-3 py-2.5">Start Time</th>
                        <th class="px-3 py-2.5">End Time</th>
                        <th class="px-3 py-2.5 text-center">Berat Purging</th>
                        <th class="px-3 py-2.5 text-center">Delivery Schedule</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($data['daily_item_code'] ?? [] as $dailyItem)
                        @php
                            $metPlan = $dailyItem['total_scanned_quantity'] >= $dailyItem['quantity'];
                            $actCt = is_numeric($dailyItem['cycle_time_seconds']) ? (float) $dailyItem['cycle_time_seconds'] : null;
                            $sapCt = is_numeric($dailyItem['sap_cycle_time']) ? (float) $dailyItem['sap_cycle_time'] : null;
                            $ctDiff = ($actCt !== null && $sapCt !== null) ? round($actCt - $sapCt, 1) : null;
                        @endphp
                        <tr class="hover:bg-slate-50 border-l-4 {{ $metPlan ? 'border-l-emerald-500' : 'border-l-rose-500' }}">
                            <td class="px-3 py-2.5 font-mono font-semibold text-slate-800">{{ $dailyItem['item_code'] }}</td>
                            <td class="px-3 py-2.5 text-slate-700">{{ $dailyItem['item_name'] }}</td>
                            <td class="px-3 py-2.5 text-center">{{ $dailyItem['shift'] }}</td>
                            <td class="px-3 py-2.5 text-right font-mono">{{ number_format($dailyItem['quantity']) }}</td>
                            <td class="px-3 py-2.5 text-right font-mono font-bold {{ $metPlan ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ number_format($dailyItem['total_scanned_quantity']) }}
                            </td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                {{ $dailyItem['cycle_time_seconds'] }} Detik
                                @if($ctDiff !== null && $ctDiff != 0)
                                    <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $ctDiff > 0 ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $ctDiff > 0 ? '+' . $ctDiff : $ctDiff }}s
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap">{{ $dailyItem['sap_cycle_time'] }} Detik</td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                {{ $dailyItem['start_date'] }} {{ \Carbon\Carbon::parse($dailyItem['start_time'])->subHours(7)->format('H:i') }}
                            </td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                {{ $dailyItem['end_date'] }} {{ \Carbon\Carbon::parse($dailyItem['end_time'])->subHours(7)->format('H:i') }}
                            </td>
                            <td class="px-3 py-2.5 text-center font-semibold text-amber-700 whitespace-nowrap">
                                {{ !is_null($dailyItem['resin_usage']) ? $dailyItem['resin_usage'] . ' KG' : '-' }}
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <button
                                    type="button"
                                    class="btn-delivery-schedule bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold py-1.5 px-3 rounded-md transition"
                                    data-item-code="{{ $dailyItem['item_code'] }}"
                                    data-item-name="{{ $dailyItem['item_name'] }}"
                                    data-delsched='@json($dailyItem['delsched'] ?? [])'>
                                    Schedule
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-4 py-5 text-center text-xs text-slate-500">No Daily Item Code scheduled for this date.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Scanned Data & Pallet Traceability -->
    <div class="border border-slate-200 rounded-lg bg-white overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h4 class="text-sm font-bold text-slate-800">Scanned Data &amp; Pallet Traceability</h4>
            <span class="text-xs text-slate-500">{{ count($spkSummary) }} SPK {{ count($spkSummary) === 1 ? 'Group' : 'Groups' }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs sm:text-sm text-left text-slate-600 border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase text-xs tracking-wider">
                    <tr>
                        <th class="px-4 py-2.5">Item Code</th>
                        <th class="px-4 py-2.5">SPK Code</th>
                        <th class="px-4 py-2.5 text-right">Accumulated Quantity</th>
                        <th class="px-4 py-2.5 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($spkSummary as $spkKey => $summary)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono font-semibold text-slate-800">{{ $summary['item_code'] }}</td>
                            <td class="px-4 py-2.5 font-mono font-semibold text-slate-800">{{ $summary['spk_code'] }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold text-slate-900">{{ number_format($summary['accumulated_quantity']) }}</td>
                            <td class="px-4 py-2.5 text-center">
                                <button type="button" class="toggle-details bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold px-3 py-1 rounded-md transition" data-spk="{{ $spkKey }}">
                                    View Details
                                </button>
                            </td>
                        </tr>
                        <tr class="spk-details hidden bg-slate-50/70" id="details-{{ $spkKey }}">
                            <td colspan="4" class="p-3">
                                <table class="w-full border border-slate-200 rounded bg-white text-xs">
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
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                                            Belum Dikirim
                                                        </span>
                                                    @elseif (! empty($detail['rack_position']))
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-300">
                                                            Di Rak {{ $detail['rack_position'] }}
                                                        </span>
                                                    @elseif ($detail['pallet_status'] === 'TEMPORARY')
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                                            Temporary (Transit)
                                                        </span>
                                                    @elseif ($detail['pallet_status'] === 'OUT')
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-rose-50 text-rose-800 border border-rose-300">
                                                            OUT
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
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
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-5 text-center text-xs text-slate-500">No Scanned Data recorded for this date.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
