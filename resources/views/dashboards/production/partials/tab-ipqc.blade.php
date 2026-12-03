<div x-show="activeTab === 'all' || activeTab === 'ipqc'">
    <div class="border border-slate-200 rounded-lg p-4 bg-white">
        <div class="flex items-center justify-between mb-3">
            <h4 class="text-sm font-bold text-slate-800">IPQC Period Summary</h4>
            <span class="text-xs font-medium text-slate-500">
                {{ count($data['ipqc_reports'] ?? []) }} {{ count($data['ipqc_reports'] ?? []) === 1 ? 'Report' : 'Reports' }}
            </span>
        </div>

        @if (! empty($data['ipqc_reports']))
            <div class="space-y-4">
                @foreach ($data['ipqc_reports'] as $ipqc)
                    <div class="border border-slate-200 rounded-lg overflow-hidden bg-white">
                        <div class="bg-slate-50 px-4 py-2.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-sm">
                            <div class="flex flex-wrap items-center gap-3">
                                <a href="{{ route('inspection-reports.show', $ipqc['id']) }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="font-semibold text-blue-700 hover:text-blue-900 hover:underline">
                                    {{ $ipqc['document_number'] }}
                                </a>
                                <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-800 text-xs font-semibold">
                                    Shift {{ $ipqc['shift'] }}
                                </span>
                                <span class="text-slate-700 font-medium">
                                    {{ $ipqc['part_number'] }}
                                    @if (! empty($ipqc['part_name']))
                                        <span class="text-slate-500 font-normal">- {{ $ipqc['part_name'] }}</span>
                                    @endif
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 text-xs">
                                <span class="text-slate-600">
                                    Inspector: <span class="font-semibold text-slate-800">{{ $ipqc['inspector'] }}</span>
                                </span>
                                @if ($ipqc['std_cycle_time'] !== '-')
                                    <span class="text-slate-600">
                                        Std CT: <span class="font-semibold text-slate-800">{{ $ipqc['std_cycle_time'] }}s</span>
                                    </span>
                                @endif
                                <span class="text-emerald-700 font-semibold">Pass: {{ number_format($ipqc['total_pass']) }}</span>
                                <span class="text-rose-700 font-semibold">Reject: {{ number_format($ipqc['total_reject']) }}</span>
                                @if (strtolower((string) $ipqc['status']) === 'submitted')
                                    <span class="px-2 py-0.5 rounded border border-emerald-300 bg-emerald-50 text-emerald-800 font-semibold">
                                        Submitted
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded border border-amber-300 bg-amber-50 text-amber-800 font-semibold">
                                        Draft
                                    </span>
                                @endif
                            </div>
                        </div>

                        <table class="w-full table-fixed border-collapse text-xs">
                            <thead class="bg-slate-100 text-slate-700">
                                <tr>
                                    <th class="w-[8%] border-b border-slate-200 px-2 py-2 text-left font-semibold">Period</th>
                                    <th class="w-[14%] border-b border-slate-200 px-2 py-2 text-left font-semibold">Window</th>
                                    <th class="w-[10%] border-b border-slate-200 px-2 py-2 text-right font-semibold">Pass</th>
                                    <th class="w-[10%] border-b border-slate-200 px-2 py-2 text-right font-semibold">Reject</th>
                                    <th class="w-[16%] border-b border-slate-200 px-2 py-2 text-left font-semibold">Appearance</th>
                                    <th class="w-[14%] border-b border-slate-200 px-2 py-2 text-left font-semibold">Fitting</th>
                                    <th class="w-[14%] border-b border-slate-200 px-2 py-2 text-right font-semibold">Weight</th>
                                    <th class="w-[14%] border-b border-slate-200 px-2 py-2 text-right font-semibold">Actual CT</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @forelse ($ipqc['periods'] as $period)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-2 py-2 font-semibold text-slate-800">P{{ $period['period'] }}</td>
                                        <td class="px-2 py-2 text-slate-600">{{ $period['start_time'] }} - {{ $period['end_time'] }}</td>
                                        <td class="px-2 py-2 text-right font-semibold text-emerald-700">{{ number_format($period['pass_qty']) }}</td>
                                        <td class="px-2 py-2 text-right font-semibold {{ $period['reject_qty'] > 0 ? 'text-rose-700' : 'text-slate-600' }}">{{ number_format($period['reject_qty']) }}</td>
                                        <td class="px-2 py-2 text-slate-700 truncate" title="{{ $period['appearance'] }}">{{ $period['appearance'] }}</td>
                                        <td class="px-2 py-2 text-slate-700 truncate" title="{{ $period['fitting_test'] }}">{{ $period['fitting_test'] }}</td>
                                        <td class="px-2 py-2 text-right text-slate-700">
                                            {{ $period['weight'] !== '-' ? $period['weight'] . ($period['weight_uom'] ? ' ' . $period['weight_uom'] : '') : '-' }}
                                        </td>
                                        <td class="px-2 py-2 text-right text-slate-700">
                                            {{ $period['actual_cycle_time'] !== '-' ? $period['actual_cycle_time'] . 's' : '-' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-3 py-3 text-center text-slate-500">
                                            No period entries recorded yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>
        @else
            <div class="border border-slate-200 rounded-lg bg-slate-50 px-4 py-4 text-sm text-slate-500 text-center">
                No IPQC inspection reports linked to this machine's schedule for this date.
            </div>
        @endif
    </div>
</div>
