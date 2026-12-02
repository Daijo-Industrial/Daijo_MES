<div class="p-3 sm:p-6 bg-[#F5F3EF] min-h-screen font-['IBM_Plex_Sans',sans-serif]">

    {{-- Floating Slow Network / In-Flight Request Indicator --}}
    <div wire:loading.delay class="fixed top-3 right-4 z-50 flex items-center gap-2 bg-slate-900/95 text-white px-3.5 py-2 rounded-full shadow-lg border border-slate-700 text-xs font-semibold backdrop-blur-xs transition">
        <svg class="animate-spin h-3.5 w-3.5 text-amber-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
        </svg>
        <span>Memproses data...</span>
    </div>

    {{-- Toast Notification --}}
    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.on('push-notification', (data) => {
                const payload = data[0] || data;
                const type = payload.status || 'info';
                const msg = payload.message || '';
                
                let bg = '#1F2937';
                if (type === 'success') {
                    bg = '#15803D';
                    for (let key in localStorage) {
                        if (key.startsWith('qc_draft_ng_')) {
                            localStorage.removeItem(key);
                        }
                    }
                }
                if (type === 'error') bg = '#B91C1C';
                if (type === 'warning') bg = '#C2410C';

                const toast = document.createElement('div');
                toast.style.cssText = `position:fixed; bottom:20px; right:20px; left:20px; max-width:400px; margin:0 auto; z-index:9999; background:${bg}; color:#fff; padding:12px 18px; border-radius:8px; font-weight:600; font-size:13px; shadow:0 10px 15px -3px rgba(0,0,0,0.3); transition:all 0.3s ease; text-align:center;`;
                toast.innerText = msg;
                document.body.appendChild(toast);
                setTimeout(() => { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 300); }, 4000);
            });
        });
    </script>

    {{-- Header --}}
    <div class="mb-4 sm:mb-6">
        <div class="flex items-center gap-2 mb-1">
            <span class="text-[10px] sm:text-xs font-bold tracking-widest text-[#9A9590] uppercase">Quality Control</span>
            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold {{ $plant === 'kbn' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800' }}">
                PLANT {{ strtoupper($plant) }}
            </span>
        </div>
        <h1 class="text-xl sm:text-2xl font-extrabold text-[#1A1816]">
            @if($plant === 'kbn')
                QC Stock Transfer - KBN (FFI → RJCT)
            @else
                QC Stock Transfer - Karawang (KRFFI → KRFG / KRRJCT)
            @endif
        </h1>
        @if($plant === 'kbn')
            <div class="mt-2.5 p-3 bg-amber-50/90 border-l-4 border-amber-500 text-amber-900 rounded-r-md text-xs font-medium flex items-center gap-2">
                <svg class="w-4 h-4 text-amber-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                <span><strong>Khusus KBN:</strong> Hanya barang <strong>Reject (NG)</strong> yang akan ditransfer ke gudang <strong>RJCT</strong> di SAP. Barang <strong>OK</strong> tidak akan diproses/ditransfer ke SAP.</span>
            </div>
        @else
            <div class="mt-2.5 p-3 bg-blue-50/90 border-l-4 border-blue-500 text-blue-900 rounded-r-md text-xs font-medium flex items-center gap-2">
                <svg class="w-4 h-4 text-blue-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                <span><strong>Khusus Karawang:</strong> Barang <strong>OK</strong> ditransfer ke <strong>KRFG</strong>, dan barang <strong>NG</strong> ditransfer ke <strong>KRRJCT</strong> di SAP.</span>
            </div>
        @endif
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3 mb-4 sm:mb-6">
        <div class="bg-white border border-[#E8E4DC] rounded-lg p-3 sm:p-4">
            <div class="text-[9px] sm:text-[10px] font-bold text-[#9A9590] tracking-wider uppercase mb-1">Total SPK Siap QC</div>
            <div class="text-lg sm:text-2xl font-extrabold text-[#1A1816]">{{ number_format($this->stats['total']) }}</div>
        </div>
        <div class="bg-white border border-[#E8E4DC] border-l-4 border-l-[#F97316] rounded-lg p-3 sm:p-4">
            <div class="text-[9px] sm:text-[10px] font-bold text-[#9A9590] tracking-wider uppercase mb-1">Belum Diinspeksi</div>
            <div class="text-lg sm:text-2xl font-extrabold text-[#C2410C]">{{ number_format($this->stats['uninspected']) }}</div>
        </div>
        <div class="bg-white border border-[#E8E4DC] border-l-4 border-l-[#F59E0B] rounded-lg p-3 sm:p-4">
            <div class="text-[9px] sm:text-[10px] font-bold text-[#9A9590] tracking-wider uppercase mb-1">Inspeksi Sebagian</div>
            <div class="text-lg sm:text-2xl font-extrabold text-[#B45309]">{{ number_format($this->stats['partial']) }}</div>
        </div>
        <div class="bg-white border border-[#E8E4DC] border-l-4 border-l-[#22C55E] rounded-lg p-3 sm:p-4">
            <div class="text-[9px] sm:text-[10px] font-bold text-[#9A9590] tracking-wider uppercase mb-1">Selesai QC</div>
            <div class="text-lg sm:text-2xl font-extrabold text-[#15803D]">{{ number_format($this->stats['completed']) }}</div>
        </div>
        <div class="bg-white border border-[#E8E4DC] rounded-lg p-3 sm:p-4 col-span-2 sm:col-span-1">
            <div class="text-[9px] sm:text-[10px] font-bold text-[#9A9590] tracking-wider uppercase mb-1">Total Qty Barang</div>
            <div class="text-lg sm:text-2xl font-extrabold text-[#1A1816]">{{ number_format($this->stats['total_qty']) }} <span class="text-xs font-semibold text-[#78716C]">PCS</span></div>
        </div>
    </div>

    {{-- Filters Bar --}}
    <div class="bg-white border border-[#E8E4DC] rounded-lg p-3 sm:p-4 mb-4 sm:mb-6 flex flex-col sm:flex-row gap-3 items-stretch sm:items-end flex-wrap relative">
        <div class="flex flex-col gap-1 flex-1 min-w-[130px]">
            <label class="text-[10px] font-bold text-[#78716C] uppercase flex items-center justify-between">
                <span>Tanggal Summary</span>
                @if($filterDate)
                    <button wire:click="$set('filterDate', '')" class="text-[10px] text-amber-600 hover:text-amber-800 font-bold bg-none border-none p-0 cursor-pointer">Reset</button>
                @endif
            </label>
            <input type="date" wire:model.live="filterDate" class="border border-[#D6D3D1] rounded px-2.5 py-2 text-xs sm:text-sm font-semibold w-full min-h-[38px] focus:ring-1 focus:ring-amber-500 focus:border-amber-500">
        </div>
        <div class="flex flex-col gap-1 flex-1 min-w-[130px]">
            <label class="text-[10px] font-bold text-[#78716C] uppercase flex items-center justify-between">
                <span>No SPK</span>
                @if($filterSpk)
                    <button wire:click="$set('filterSpk', '')" class="text-[10px] text-amber-600 hover:text-amber-800 font-bold bg-none border-none p-0 cursor-pointer">Reset</button>
                @endif
            </label>
            <input type="text" wire:model.live.debounce.500ms="filterSpk" placeholder="Cari SPK..." class="border border-[#D6D3D1] rounded px-2.5 py-2 text-xs sm:text-sm font-semibold w-full min-h-[38px] focus:ring-1 focus:ring-amber-500 focus:border-amber-500">
        </div>
        <div class="flex flex-col gap-1 flex-1 min-w-[130px]">
            <label class="text-[10px] font-bold text-[#78716C] uppercase flex items-center justify-between">
                <span>Label Box</span>
                @if($filterLabelBox)
                    <button wire:click="$set('filterLabelBox', '')" class="text-[10px] text-amber-600 hover:text-amber-800 font-bold bg-none border-none p-0 cursor-pointer">Reset</button>
                @endif
            </label>
            <input type="text" wire:model.live.debounce.500ms="filterLabelBox" placeholder="Cari Label Box (misal: 181)..." class="border border-[#D6D3D1] rounded px-2.5 py-2 text-xs sm:text-sm font-semibold w-full min-h-[38px] focus:ring-1 focus:ring-amber-500 focus:border-amber-500">
        </div>
        <div class="flex flex-col gap-1 flex-1 min-w-[130px]">
            <label class="text-[10px] font-bold text-[#78716C] uppercase flex items-center justify-between">
                <span>Item Code</span>
                @if($filterItemCode)
                    <button wire:click="$set('filterItemCode', '')" class="text-[10px] text-amber-600 hover:text-amber-800 font-bold bg-none border-none p-0 cursor-pointer">Reset</button>
                @endif
            </label>
            <input type="text" wire:model.live.debounce.500ms="filterItemCode" placeholder="Cari Item..." class="border border-[#D6D3D1] rounded px-2.5 py-2 text-xs sm:text-sm font-semibold w-full min-h-[38px] focus:ring-1 focus:ring-amber-500 focus:border-amber-500">
        </div>
        <div class="flex flex-col gap-1 flex-1 min-w-[130px]">
            <label class="text-[10px] font-bold text-[#78716C] uppercase">Gudang Asal</label>
            <div class="px-3 py-2 bg-gray-100 border border-gray-300 rounded text-xs sm:text-sm font-extrabold text-gray-800 min-h-[38px] flex items-center">
                {{ $plant === 'kbn' ? 'FFI (KBN)' : 'KRFFI (Karawang)' }}
            </div>
        </div>
        <div class="flex flex-col gap-1 flex-1 min-w-[140px]">
            <label class="text-[10px] font-bold text-[#78716C] uppercase">Status QC</label>
            <select wire:model.live="filterQcStatus" class="border border-[#D6D3D1] rounded px-2.5 py-2 text-xs sm:text-sm font-semibold w-full min-h-[38px] focus:ring-1 focus:ring-amber-500 focus:border-amber-500">
                <option value="pending">Perlu QC (Belum & Sebagian)</option>
                <option value="completed">Selesai QC</option>
                <option value="all">Semua Status</option>
            </select>
        </div>
    </div>

    {{-- Main Container (Cards on Mobile, Table on Desktop/Tablet) --}}
    <div class="bg-white border border-[#E8E4DC] rounded-lg overflow-hidden relative"
         wire:loading.class="opacity-60"
         wire:target="filterDate, filterSpk, filterLabelBox, filterItemCode, filterQcStatus, gotoPage, nextPage, previousPage">

        {{-- Desktop/Tablet Table View (md:block) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm border-collapse">
                <thead class="bg-[#F9F8F6] border-b border-[#E8E4DC] text-[10px] font-extrabold text-[#78716C] uppercase tracking-wider">
                    <tr>
                        <th class="p-3 w-10 text-center"></th>
                        <th class="p-3">SPK Code</th>
                        <th class="p-3">Item Code</th>
                        <th class="p-3 text-center">Label Box</th>
                        <th class="p-3 text-right">Total Qty</th>
                        <th class="p-3 text-center">Gudang Asal</th>
                        <th class="p-3 text-center">Progres QC</th>
                        <th class="p-3 text-center">Status QC</th>
                        <th class="p-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F3F0E9]">
                    @forelse($this->summaries as $item)
                        @php
                            $isExpanded = isset($expandedRows[$item->id]);
                            $qcStatus = $item->qc_status ?? 0;
                        @endphp
                        <tr class="hover:bg-amber-50/40 transition {{ $isExpanded ? 'bg-[#FEFCE8]' : 'bg-white' }}">
                            <td class="p-3 text-center">
                                <button wire:click="toggleDetail({{ $item->id }})" wire:loading.attr="disabled" class="bg-none border-none cursor-pointer text-sm font-bold text-[#78716C] p-1.5 touch-manipulation">
                                    {{ $isExpanded ? '▼' : '►' }}
                                </button>
                            </td>
                            <td class="p-3 whitespace-nowrap">
                                <div class="font-extrabold text-[#1A1816]">{{ $item->spk_code }}</div>
                                <div class="text-[11px] text-[#78716C] font-semibold mt-0.5 flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <span>{{ $item->created_date ? \Carbon\Carbon::parse($item->created_date)->format('d/m/Y') : '-' }}</span>
                                </div>
                            </td>
                            <td class="p-3 font-bold text-[#292524]">{{ $item->item_code }}</td>
                            <td class="p-3 text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-bold bg-amber-50 text-amber-900 border border-amber-200 shadow-2xs" title="{{ !empty($item->box_labels_all) ? 'Box: ' . implode(', ', $item->box_labels_all) : '' }}">
                                    <svg class="w-3.5 h-3.5 text-amber-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    <span>{{ $item->box_labels_summary }}</span>
                                </span>
                            </td>
                            <td class="p-3 text-right font-extrabold text-[#2563EB]">{{ number_format($item->total_quantity) }}</td>
                            <td class="p-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[11px] font-extrabold bg-[#E2E8F0] text-[#1E293B]">
                                    {{ $item->warehouse }}
                                </span>
                            </td>
                            <td class="p-3 text-center whitespace-nowrap">
                                <span class="font-bold text-xs">
                                    {{ $item->inspected_boxes }} / {{ $item->total_boxes }} Box
                                </span>
                            </td>
                            <td class="p-3 text-center">
                                @if($qcStatus == 1)
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-[#DCFCE7] text-[#15803D]">SELESAI</span>
                                @elseif($qcStatus == 2)
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-[#FEF3C7] text-[#B45309]">SEBAGIAN</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-[#FFEDD5] text-[#C2410C]">BELUM QC</span>
                                @endif
                            </td>
                            <td class="p-3 text-right whitespace-nowrap">
                                <button wire:click="toggleDetail({{ $item->id }})" wire:loading.attr="disabled" class="bg-[#1E293B] hover:bg-slate-700 active:scale-95 transition text-white border-none px-3.5 py-2 rounded text-xs font-bold cursor-pointer min-h-[36px] touch-manipulation">
                                    <span wire:loading.remove wire:target="toggleDetail({{ $item->id }})">
                                        {{ $isExpanded ? 'Tutup Box' : 'Inspeksi Box' }}
                                    </span>
                                    <span wire:loading wire:target="toggleDetail({{ $item->id }})" class="inline-flex items-center gap-1.5">
                                        <svg class="animate-spin h-3 w-3 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                                        <span>Memuat...</span>
                                    </span>
                                </button>
                            </td>
                        </tr>

                        {{-- Desktop/Tablet Expanded Box Details View --}}
                        @if($isExpanded)
                            <tr>
                                <td colspan="9" class="p-4 bg-[#FFFDF5] border-b-2 border-[#FDE68A]">
                                    @include('livewire.qc.partials.box-details', ['item' => $item, 'qcStatus' => $qcStatus, 'isMobile' => false])
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="9" class="p-8 text-center text-[#78716C] font-semibold">
                                Tidak ada data production summary yang memenuhi kriteria filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards View (md:hidden) --}}
        <div class="block md:hidden divide-y divide-[#E8E4DC]">
            @forelse($this->summaries as $item)
                @php
                    $isExpanded = isset($expandedRows[$item->id]);
                    $qcStatus = $item->qc_status ?? 0;
                @endphp
                <div class="p-3 sm:p-4 {{ $isExpanded ? 'bg-[#FEFCE8]' : 'bg-white' }}">
                    <div class="flex justify-between items-start mb-2">
                        <div>
                            <div class="text-xs font-extrabold text-[#1A1816]">{{ $item->spk_code }}</div>
                            <div class="text-xs font-bold text-[#292524]">{{ $item->item_code }}</div>
                            <div class="text-[11px] text-[#78716C] font-semibold mt-0.5 flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>{{ $item->created_date ? \Carbon\Carbon::parse($item->created_date)->format('d/m/Y') : '-' }}</span>
                            </div>
                            <div class="mt-1">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-900 border border-amber-200">
                                    <svg class="w-3 h-3 text-amber-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    <span>{{ $item->box_labels_summary }}</span>
                                </span>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-[#E2E8F0] text-[#1E293B]">
                            {{ $item->warehouse }}
                        </span>
                    </div>

                    <div class="flex justify-between items-center text-xs mb-3 bg-gray-50 p-2 rounded border border-gray-100">
                        <div>
                            <span class="text-[10px] text-gray-500 font-bold block">TOTAL QTY</span>
                            <span class="font-extrabold text-[#2563EB]">{{ number_format($item->total_quantity) }} PCS</span>
                        </div>
                        <div class="text-center">
                            <span class="text-[10px] text-gray-500 font-bold block">PROGRES QC</span>
                            <span class="font-bold text-gray-800">{{ $item->inspected_boxes }} / {{ $item->total_boxes }} Box</span>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] text-gray-500 font-bold block mb-0.5">STATUS</span>
                            @if($qcStatus == 1)
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-[#DCFCE7] text-[#15803D]">SELESAI</span>
                            @elseif($qcStatus == 2)
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-[#FEF3C7] text-[#B45309]">SEBAGIAN</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-[#FFEDD5] text-[#C2410C]">BELUM QC</span>
                            @endif
                        </div>
                    </div>

                    <button wire:click="toggleDetail({{ $item->id }})" wire:loading.attr="disabled" class="w-full bg-[#1E293B] hover:bg-slate-700 text-white border-none py-2.5 rounded text-xs font-bold cursor-pointer active:scale-98 transition min-h-[40px] touch-manipulation">
                        <span wire:loading.remove wire:target="toggleDetail({{ $item->id }})">
                            {{ $isExpanded ? '▲ Tutup Rincian Box' : '▼ Inspeksi Box (' . $item->box_labels_summary . ')' }}
                        </span>
                        <span wire:loading wire:target="toggleDetail({{ $item->id }})" class="inline-flex items-center gap-1.5 justify-center">
                            <svg class="animate-spin h-3.5 w-3.5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                            <span>Memuat Rincian Box...</span>
                        </span>
                    </button>

                    {{-- Mobile Expanded Box Details View --}}
                    @if($isExpanded)
                        <div class="mt-3 pt-3 border-t-2 border-[#FDE68A] bg-[#FFFDF5] -mx-3 -mb-3 p-3">
                            @include('livewire.qc.partials.box-details', ['item' => $item, 'qcStatus' => $qcStatus, 'isMobile' => true])
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-6 text-center text-[#78716C] font-semibold text-xs">
                    Tidak ada data production summary yang memenuhi kriteria filter.
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        <div class="p-3 border-t border-[#E8E4DC] bg-[#F9F8F6]">
            {{ $this->summaries->links() }}
        </div>
    </div>
</div>
