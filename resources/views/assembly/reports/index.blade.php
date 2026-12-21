<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 py-6 sm:px-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Assembly Daily Reports Overview</h1>
                <p class="text-sm text-slate-600">Pantau status pengisian seluruh line assembly per tanggal dan shift.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('assembly.plans.index', ['date' => $date]) }}"
                    class="rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Production Plan
                </a>
                <a href="{{ route('assembly.operators.index') }}"
                    class="rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Kelola Operator
                </a>
                <a href="{{ route('assembly.reports.launcher') }}"
                    class="rounded-md bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                    Buka Form Mobile
                </a>
            </div>
        </div>

        {{-- Filter Toolbar (Explicit Submit) --}}
        <form method="GET" action="{{ route('assembly.reports.index') }}"
            class="flex flex-wrap items-end gap-3 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
            <div>
                <label for="filter-date" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal</label>
                <input id="filter-date" type="date" name="date" value="{{ $date }}"
                    class="rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-900" />
            </div>
            <div>
                <label for="filter-shift" class="block text-xs font-semibold text-slate-700 mb-1">Shift</label>
                <select id="filter-shift" name="shift" class="rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-900">
                    @foreach ($shifts as $key => $shiftItem)
                        <option value="{{ $key }}" {{ (int) $shift === (int) $key ? 'selected' : '' }}>
                            {{ $shiftItem['label'] }} ({{ $shiftItem['start'] }}-{{ $shiftItem['end'] }})
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit"
                class="rounded-md bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                Tampilkan
            </button>
        </form>

        {{-- KPI Summary Strip (data only, no redundant action links) --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                <div class="text-xs font-semibold text-slate-500">Total Output</div>
                <div class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($kpis['total_output']) }}</div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                <div class="text-xs font-semibold text-slate-500">Total NG / Rate</div>
                <div class="mt-1 text-2xl font-bold text-rose-700">
                    {{ number_format($kpis['total_ng']) }}
                    <span class="text-sm font-semibold text-slate-500">({{ number_format($kpis['ng_rate'], 2) }}%)</span>
                </div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                <div class="text-xs font-semibold text-slate-500">Total Downtime</div>
                <div class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($kpis['total_downtime']) }} <span class="text-sm font-semibold text-slate-500">min</span></div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                <div class="text-xs font-semibold text-slate-500">Line Submitted</div>
                <div class="mt-1 text-2xl font-bold text-emerald-700">{{ $kpis['submitted_count'] }} / {{ $kpis['total_lines'] }}</div>
            </div>
        </div>

        {{-- 14-Line Table (Zero Horizontal Scroll on Desktop) --}}
        <div class="rounded-lg border border-slate-200 bg-white shadow-sm overflow-hidden">
            <table class="w-full table-fixed text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="w-[18%] px-2 py-3 font-semibold">Line</th>
                        <th class="w-[14%] px-2 py-3 font-semibold">Status</th>
                        <th class="w-[8%] px-1.5 py-3 font-semibold text-right">Jobs</th>
                        <th class="w-[10%] px-1.5 py-3 font-semibold text-right">Output</th>
                        <th class="w-[8%] px-1.5 py-3 font-semibold text-right">NG</th>
                        <th class="w-[10%] px-1.5 py-3 font-semibold text-right">DT (m)</th>
                        <th class="w-[16%] px-2 py-3 font-semibold">Editor / QC</th>
                        <th class="w-[16%] px-2 py-3 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($rows as $row)
                        <tr class="hover:bg-slate-50">
                            <td class="px-2 py-3 font-semibold text-slate-900 truncate">{{ $row['label'] }}</td>
                            <td class="px-2 py-3">
                                @if ($row['status'] === 'approved')
                                    <span class="rounded border border-emerald-300 bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-emerald-800">Approved</span>
                                @elseif ($row['status'] === 'submitted')
                                    <span class="rounded border border-slate-400 bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-slate-800">Submitted</span>
                                @elseif ($row['status'] === 'draft')
                                    <span class="rounded border border-amber-300 bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-amber-800">Draft</span>
                                @else
                                    <span class="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-slate-500">Missing</span>
                                @endif
                            </td>
                            <td class="px-1.5 py-3 text-right text-slate-700">{{ $row['jobs_count'] }}</td>
                            <td class="px-1.5 py-3 text-right font-semibold text-slate-900">{{ number_format($row['output_qty']) }}</td>
                            <td class="px-1.5 py-3 text-right {{ $row['ng_qty'] > 0 ? 'font-semibold text-rose-700' : 'text-slate-600' }}">{{ number_format($row['ng_qty']) }}</td>
                            <td class="px-1.5 py-3 text-right text-slate-700">{{ number_format($row['downtime_minutes']) }}</td>
                            <td class="px-2 py-3 text-slate-600 truncate">
                                @if ($row['report'])
                                    {{ $row['report']->editor?->nickname ?? '-' }} / {{ $row['report']->qc?->nickname ?? '-' }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-2 py-3 text-right space-x-2 whitespace-nowrap">
                                @if ($row['report'])
                                    <a href="{{ route('assembly.reports.edit', $row['report']) }}" class="font-semibold text-slate-900 hover:underline">Buka</a>
                                    <a href="{{ route('assembly.reports.print', $row['report']) }}" target="_blank" class="font-semibold text-slate-600 hover:underline">Print</a>
                                    @if ($row['status'] === 'draft' && auth()->user()?->can('assembly.reports.create'))
                                        <form method="POST" action="{{ route('assembly.reports.destroy', $row['report']) }}" class="inline"
                                            onsubmit="return confirm('Hapus draft laporan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-semibold text-rose-700 hover:underline">Hapus</button>
                                        </form>
                                    @endif
                                @else
                                    <form method="POST" action="{{ route('assembly.reports.open') }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="report_date" value="{{ $date }}">
                                        <input type="hidden" name="shift" value="{{ $shift }}">
                                        <input type="hidden" name="line_code" value="{{ $row['code'] }}">
                                        <button type="submit" class="font-semibold text-emerald-700 hover:underline">Buat</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
