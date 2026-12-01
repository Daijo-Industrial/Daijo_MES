<div class="bg-white rounded-xl border border-zinc-200 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 bg-zinc-50 border-b border-zinc-200 flex items-center justify-between">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full {{ $isSaved ? 'bg-emerald-500' : 'bg-amber-400' }}"></span>
            <h3 class="text-sm font-bold text-zinc-900">1. First Piece Inspection</h3>
            <span class="text-xs text-zinc-400 font-mono">({{ $periodKey }})</span>
        </div>
        @if ($isSaved)
            <span class="inline-flex items-center text-[11px] font-semibold text-emerald-800 bg-emerald-50 px-2.5 py-0.5 rounded border border-emerald-200">
                Tersimpan
            </span>
        @endif
    </div>

    <div class="p-5">
        {{-- Balanced 2-Column Grid (Pairs Appearance + Weight, Fitting + Remarks) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 max-w-2xl">
            {{-- Appearance --}}
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1.5">
                    Appearance <span class="text-rose-600">*</span>
                </label>
                <div class="inline-flex rounded-lg border border-zinc-300 p-1 bg-zinc-100 shadow-sm w-full min-h-[48px]">
                    <button type="button"
                            wire:click="$set('appearance', 'OK')"
                            class="flex-1 py-2.5 text-sm font-bold rounded-md transition flex items-center justify-center gap-1.5 {{ $appearance === 'OK' ? 'bg-emerald-600 text-white shadow-sm' : 'text-zinc-600 hover:text-zinc-900' }}">
                        <span>OK</span>
                    </button>
                    <button type="button"
                            wire:click="$set('appearance', 'NG')"
                            class="flex-1 py-2.5 text-sm font-bold rounded-md transition flex items-center justify-center gap-1.5 {{ $appearance === 'NG' ? 'bg-rose-600 text-white shadow-sm' : 'text-zinc-600 hover:text-zinc-900' }}">
                        <span>NG</span>
                    </button>
                </div>
                @error('appearance')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Weight --}}
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1.5">
                    Weight <span class="text-rose-600">*</span>
                </label>
                <div class="flex rounded-lg shadow-sm min-h-[48px]">
                    <input type="number"
                           step="any"
                           wire:model.blur="weight"
                           placeholder="0.00"
                           class="flex-1 rounded-none rounded-l-lg border-zinc-300 font-mono text-base font-bold text-zinc-900 focus:border-zinc-900 focus:ring-zinc-900 min-h-[48px] @error('weight') border-rose-300 bg-rose-50/50 @enderror">
                    <span class="inline-flex items-center rounded-none rounded-r-lg border border-l-0 border-zinc-300 bg-zinc-100 text-zinc-700 text-xs px-3.5 font-bold">
                        {{ $weight_uom }}
                    </span>
                </div>
                @error('weight')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Production Cycle Time --}}
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-semibold text-zinc-700">
                        Production Cycle Time <span class="text-zinc-400 font-normal">(Opsional)</span>
                    </label>
                    @if ($headerCycleTime !== null)
                        <span class="text-[11px] font-mono text-zinc-500">
                            Std: {{ \App\Models\Inspection\InspectionReport::formatCycleTime($headerCycleTime) }} detik
                        </span>
                    @endif
                </div>
                <div class="flex rounded-lg shadow-sm min-h-[48px]">
                    <input type="number"
                           step="any"
                           min="0.1"
                           wire:model.blur="production_cycle_time"
                           placeholder="Contoh: 30"
                           class="flex-1 rounded-none rounded-l-lg border-zinc-300 font-mono text-base font-bold text-zinc-900 focus:border-zinc-900 focus:ring-zinc-900 min-h-[48px] @error('production_cycle_time') border-rose-300 bg-rose-50/50 @enderror">
                    <span class="inline-flex items-center rounded-none rounded-r-lg border border-l-0 border-zinc-300 bg-zinc-100 text-zinc-700 text-xs px-3.5 font-bold">
                        detik
                    </span>
                </div>
                @error('production_cycle_time')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Fitting Test --}}
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1.5">
                    Fitting Test (Optional)
                </label>
                <input type="text"
                       wire:model.blur="fitting_test"
                       placeholder="Hasil fitting..."
                       class="w-full rounded-lg border-zinc-300 text-sm focus:border-zinc-900 focus:ring-zinc-900 min-h-[48px]">
                @error('fitting_test')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Remarks --}}
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-zinc-700 mb-1.5">
                    Remarks @if($appearance === 'NG')<span class="text-rose-600">* (Wajib jika NG)</span>@endif
                </label>
                <input type="text"
                       wire:model.blur="remarks"
                       placeholder="Catatan defect / remark..."
                       class="w-full rounded-lg border-zinc-300 text-sm focus:border-zinc-900 focus:ring-zinc-900 min-h-[48px] @error('remarks') border-rose-300 bg-rose-50/50 @enderror">
                @error('remarks')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>
</div>
