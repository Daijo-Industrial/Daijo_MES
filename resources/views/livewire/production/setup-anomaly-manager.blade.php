<div class="p-4 sm:p-6 space-y-5 bg-slate-50 min-h-screen">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white border border-slate-200 rounded-xl p-5 shadow-xs">
        <div>
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Production &amp; Moulding</div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 mt-0.5">Log Anomali Adjust &amp; Change Mould</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Deteksi dan koreksi log adjust atau ganti mould dengan durasi ekstrem atau lupa klik selesai.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('production-dashboard') }}"
               class="px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition">
                Production Dashboard
            </a>
            <button type="button"
                    wire:click="resetFilters"
                    class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-semibold transition cursor-pointer">
                Reset Filter
            </button>
        </div>
    </div>

    {{-- Feedback Alerts --}}
    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    {{-- Summary KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-slate-500">Total Anomali</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($stats['total_count']) }}</div>
            <div class="text-xs text-slate-500 mt-1">Belum selesai: {{ number_format($stats['hanging_count']) }} log</div>
        </div>
        <div class="bg-white border border-slate-200 border-l-4 border-l-blue-600 rounded-xl p-4 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-slate-500">Anomali Adjust</div>
            <div class="text-2xl font-bold text-blue-700 mt-1">{{ number_format($stats['adjust_count']) }}</div>
            <div class="text-xs text-slate-500 mt-1">Akumulasi: {{ number_format($stats['adjust_hours'], 1) }} jam</div>
        </div>
        <div class="bg-white border border-slate-200 border-l-4 border-l-amber-500 rounded-xl p-4 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-slate-500">Anomali Change Mould</div>
            <div class="text-2xl font-bold text-amber-700 mt-1">{{ number_format($stats['mould_count']) }}</div>
            <div class="text-xs text-slate-500 mt-1">Akumulasi: {{ number_format($stats['mould_hours'], 1) }} jam</div>
        </div>
        <div class="bg-white border border-slate-200 border-l-4 border-l-rose-600 rounded-xl p-4 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-slate-500">Durasi Terlama</div>
            <div class="text-xl font-bold text-rose-700 mt-1 truncate">{{ $stats['max_duration_human'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Ambang batas: &ge; {{ $thresholdMinutes }} menit</div>
        </div>
    </div>

    {{-- Filters Bar --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        <div>
            <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">Tipe Aktivitas</label>
            <select wire:model.live="typeFilter" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs font-normal text-slate-800">
                <option value="all">Semua (Adjust &amp; Mould)</option>
                <option value="adjust">Adjust Machine</option>
                <option value="mould_change">Change Mould</option>
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">Status Anomali</label>
            <select wire:model.live="statusFilter" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs font-normal text-slate-800">
                <option value="all_anomalies">Semua Anomali</option>
                <option value="over_threshold">Durasi Berlebih</option>
                <option value="hanging">Belum Selesai (Hanging)</option>
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">Ambang Batas</label>
            <select wire:model.live="thresholdMinutes" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs font-normal text-slate-800">
                <option value="60">&ge; 60 menit (1 jam)</option>
                <option value="120">&ge; 120 menit (2 jam)</option>
                <option value="180">&ge; 180 menit (3 jam)</option>
                <option value="240">&ge; 240 menit (4 jam)</option>
                <option value="480">&ge; 480 menit (8 jam)</option>
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">Plant</label>
            <select wire:model.live="plant" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs font-normal text-slate-800">
                <option value="">Semua Plant</option>
                <option value="kbn">KBN</option>
                <option value="karawang">Karawang</option>
            </select>
        </div>

        <div class="grid grid-cols-2 gap-1.5">
            <div>
                <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">Dari Tgl</label>
                <input type="date" wire:model.live="startDate" class="w-full border border-slate-300 rounded-lg px-2 py-2 text-xs font-normal text-slate-800">
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">Sampai Tgl</label>
                <input type="date" wire:model.live="endDate" class="w-full border border-slate-300 rounded-lg px-2 py-2 text-xs font-normal text-slate-800">
            </div>
        </div>

        <div>
            <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">Cari Mesin / PIC / Item</label>
            <input type="text"
                   wire:model.live.debounce.350ms="search"
                   placeholder="Ketik mesin, PIC, item..."
                   class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs font-normal text-slate-800">
        </div>
    </div>

    {{-- Anomaly Table --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
        <div class="hidden md:block">
            <table class="w-full table-fixed text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase text-slate-500 tracking-wider">
                    <tr>
                        <th class="px-2 py-3 w-[11%]">Tipe</th>
                        <th class="px-2 py-3 w-[11%]">Mesin</th>
                        <th class="px-2 py-3 w-[14%]">Item Code</th>
                        <th class="px-2 py-3 w-[14%]">PIC</th>
                        <th class="px-2 py-3 w-[12%]">Mulai (WIB)</th>
                        <th class="px-2 py-3 w-[12%]">Selesai (WIB)</th>
                        <th class="px-2 py-3 w-[13%] text-right">Durasi</th>
                        <th class="px-2 py-3 w-[13%] text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($anomalies as $row)
                        <tr wire:key="anomaly-{{ $row['type'] }}-{{ $row['id'] }}" class="hover:bg-slate-50/80 transition">
                            <td class="px-2 py-3">
                                @if ($row['type'] === 'adjust')
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        Adjust
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                        Change Mould
                                    </span>
                                @endif
                            </td>
                            <td class="px-2 py-3">
                                <div class="font-bold text-slate-900 truncate">{{ $row['machine_name'] }}</div>
                                <div class="text-[10px] text-slate-500">{{ $row['plant_label'] }}</div>
                            </td>
                            <td class="px-2 py-3 font-mono text-slate-700 truncate" title="{{ $row['item_code'] }}">
                                {{ $row['item_code'] }}
                            </td>
                            <td class="px-2 py-3 font-semibold text-slate-800 truncate" title="{{ $row['pic'] }}">
                                {{ $row['pic'] }}
                            </td>
                            <td class="px-2 py-3 font-mono text-slate-700">{{ $row['start_wib'] }}</td>
                            <td class="px-2 py-3 font-mono">
                                @if ($row['is_hanging'])
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-100 text-rose-700">
                                        Belum Selesai
                                    </span>
                                @else
                                    <span class="text-slate-700">{{ $row['end_wib'] }}</span>
                                @endif
                            </td>
                            <td class="px-2 py-3 text-right">
                                <div class="font-mono font-bold text-rose-700">{{ number_format($row['duration_minutes'], 1) }} m</div>
                                <div class="text-[10px] text-slate-500">{{ $row['duration_human'] }}</div>
                            </td>
                            <td class="px-2 py-3 text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <button type="button"
                                            wire:click="openEditModal('{{ $row['type'] }}', {{ $row['id'] }})"
                                            class="px-2 py-1 bg-slate-900 hover:bg-slate-800 text-white rounded text-[11px] font-semibold transition cursor-pointer">
                                        Koreksi
                                    </button>
                                    <button type="button"
                                            wire:click="deleteLog('{{ $row['type'] }}', {{ $row['id'] }})"
                                            wire:confirm="Hapus permanen log {{ $row['type_label'] }} ini?"
                                            class="px-2 py-1 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 rounded text-[11px] font-semibold transition cursor-pointer">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-slate-500 font-medium">
                                Tidak ada data anomali pada periode dan ambang batas yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards --}}
        <div class="block md:hidden divide-y divide-slate-200">
            @forelse ($anomalies as $row)
                <div wire:key="anomaly-mob-{{ $row['type'] }}-{{ $row['id'] }}" class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $row['type'] === 'adjust' ? 'bg-blue-50 text-blue-700' : 'bg-amber-50 text-amber-800' }}">
                                {{ $row['type_label'] }}
                            </span>
                            <div class="font-bold text-sm text-slate-900 mt-1">{{ $row['machine_name'] }} ({{ $row['plant_label'] }})</div>
                            <div class="text-xs text-slate-600">{{ $row['pic'] }} &middot; <span class="font-mono">{{ $row['item_code'] }}</span></div>
                        </div>
                        <div class="text-right">
                            <div class="font-mono font-bold text-sm text-rose-700">{{ number_format($row['duration_minutes'], 1) }} m</div>
                            <div class="text-[11px] text-slate-500">{{ $row['duration_human'] }}</div>
                        </div>
                    </div>
                    <div class="text-xs text-slate-600 bg-slate-50 rounded p-2 flex justify-between">
                        <span>Mulai: {{ $row['start_wib'] }}</span>
                        <span>Selesai: {{ $row['end_wib'] ?? 'Belum Selesai' }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button"
                                wire:click="openEditModal('{{ $row['type'] }}', {{ $row['id'] }})"
                                class="flex-1 py-2 bg-slate-900 text-white rounded-lg text-xs font-semibold cursor-pointer">
                            Koreksi Jam Selesai
                        </button>
                        <button type="button"
                                wire:click="deleteLog('{{ $row['type'] }}', {{ $row['id'] }})"
                                wire:confirm="Hapus permanen log ini?"
                                class="px-3 py-2 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold cursor-pointer">
                            Hapus
                        </button>
                    </div>
                </div>
            @empty
                <div class="p-6 text-center text-xs text-slate-500">
                    Tidak ada data anomali pada periode dan ambang batas yang dipilih.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Edit End Time Modal --}}
    @if ($showEditModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white w-full max-w-md rounded-xl shadow-xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">Koreksi Jam Selesai</h2>
                    <button type="button" wire:click="closeEditModal" class="text-slate-400 hover:text-slate-600 text-sm font-bold cursor-pointer">
                        Tutup
                    </button>
                </div>

                <form wire:submit="saveEndTime" class="p-5 space-y-4">
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-3 text-xs space-y-1">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Mesin / Item:</span>
                            <span class="font-bold text-slate-800">{{ $editingMachine }} &middot; {{ $editingItemCode }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">PIC:</span>
                            <span class="font-semibold text-slate-800">{{ $editingPic }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Waktu Mulai (WIB):</span>
                            <span class="font-mono font-semibold text-slate-800">{{ str_replace('T', ' ', $editingStartWib) }}</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Preset Cepat dari Waktu Mulai</label>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ([15, 30, 45, 60, 90] as $mins)
                                <button type="button"
                                        wire:click="applyPresetDuration({{ $mins }})"
                                        class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded text-xs font-semibold transition cursor-pointer">
                                    +{{ $mins }} menit
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label for="editing-end-wib" class="block text-xs font-semibold text-slate-700 mb-1">Waktu Selesai Baru (WIB)</label>
                        <input id="editing-end-wib"
                               type="datetime-local"
                               wire:model="editingEndWib"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-normal text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @error('editingEndWib')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="editing-remark" class="block text-xs font-semibold text-slate-700 mb-1">Remark</label>
                        <textarea id="editing-remark"
                                  rows="2"
                                  wire:model="editingRemark"
                                  class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-normal text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                  placeholder="Catatan koreksi..."></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button"
                                wire:click="closeEditModal"
                                class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold cursor-pointer">
                            Simpan Koreksi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
