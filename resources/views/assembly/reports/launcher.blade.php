<x-app-layout>
    <div class="max-w-3xl mx-auto px-4 py-6 sm:px-6">
        <div class="mb-6 flex items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Laporan Harian Assembly</h1>
                <p class="text-sm text-slate-600">Pilih tanggal, shift, dan line untuk membuka atau membuat draft.</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-md border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('assembly.reports.open') }}"
            class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm space-y-5"
            x-data="{ shift: {{ (int) old('shift', $defaultShift) }}, line: '{{ old('line_code', $defaultLine) }}' }">
            @csrf

            <div>
                <label for="report_date" class="block text-sm font-semibold text-slate-800 mb-1.5">Tanggal Produksi</label>
                <input id="report_date" name="report_date" type="date" required
                    value="{{ old('report_date', $defaultDate) }}"
                    class="w-full rounded-md border border-slate-300 px-3 py-2.5 text-sm text-slate-900 focus:border-slate-700 focus:ring-slate-700" />
            </div>

            <div>
                <span class="block text-sm font-semibold text-slate-800 mb-1.5">Shift (3 Shift / Hari)</span>
                <input type="hidden" name="shift" :value="shift">
                <div class="grid grid-cols-3 gap-2">
                    @foreach ($shifts as $key => $shiftItem)
                        <button type="button"
                            @click="shift = {{ $key }}"
                            class="rounded-md border px-3 py-2.5 text-center transition"
                            :class="shift === {{ $key }}
                                ? 'border-slate-900 bg-slate-900 text-white font-semibold'
                                : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'">
                            <div class="text-sm">{{ $shiftItem['label'] }}</div>
                            <div class="text-xs opacity-80">{{ $shiftItem['start'] }} - {{ $shiftItem['end'] }}</div>
                        </button>
                    @endforeach
                </div>
            </div>

            <div>
                <label for="line_code" class="block text-sm font-semibold text-slate-800 mb-1.5">Line Assembly</label>
                <select id="line_code" name="line_code" x-model="line" required
                    class="w-full rounded-md border border-slate-300 px-3 py-2.5 text-sm text-slate-900 focus:border-slate-700 focus:ring-slate-700">
                    @foreach ($lines as $code => $lineItem)
                        <option value="{{ $code }}" {{ old('line_code', $defaultLine) === $code ? 'selected' : '' }}>
                            {{ $lineItem['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit"
                class="w-full rounded-md bg-slate-900 px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-700">
                Buka / Buat Laporan
            </button>
        </form>

        @if ($recentReports->isNotEmpty())
            <div class="mt-8">
                <h2 class="text-sm font-semibold text-slate-700 mb-3">Laporan Terakhir</h2>
                <div class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white shadow-sm">
                    @foreach ($recentReports as $item)
                        <a href="{{ route('assembly.reports.edit', $item) }}"
                            class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50 transition">
                            <div>
                                <div class="text-sm font-semibold text-slate-900">
                                    {{ $item->line_label }} — {{ $item->shift_label }}
                                </div>
                                <div class="text-xs text-slate-600">
                                    {{ $item->report_date->format('d M Y') }} · {{ $item->jobs_count }} Job
                                </div>
                            </div>
                            <span class="rounded border px-2 py-0.5 text-xs font-semibold uppercase
                                {{ $item->status === 'approved' ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : '' }}
                                {{ $item->status === 'submitted' ? 'border-slate-400 bg-slate-100 text-slate-800' : '' }}
                                {{ $item->status === 'draft' ? 'border-amber-300 bg-amber-50 text-amber-800' : '' }}">
                                {{ $item->status }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
