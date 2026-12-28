<div class="p-6 bg-gray-50 min-h-screen">
    <div class="max-w-7xl mx-auto space-y-6">
        
        <!-- Header Section -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center bg-white p-6 rounded-2xl shadow-sm border border-gray-100 gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Pallet Form History & Store Putaway</h1>
                <p class="text-gray-500">Scan barcode palet untuk verifikasi isi, rincian SPK, dan penempatan ke slot rak FG.</p>
            </div>
            <div class="flex space-x-3">
                <a href="{{ route('wms.pallet-form.lookup') }}" class="px-6 py-3 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-xl shadow-lg shadow-amber-100 transition-all flex items-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    PALLET LOOKUP
                </a>
                <a href="{{ route('wms.pallet-form.create-delivery') }}" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl shadow-lg shadow-blue-200 transition-all flex items-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    CREATE NEW PALLET
                </a>
            </div>
        </div>

        <!-- Flash Message Alerts -->
        @if (session()->has('success'))
            <div class="bg-emerald-500 text-white p-4 rounded-2xl shadow-md flex items-center justify-between animate-in fade-in duration-300">
                <div class="flex items-center gap-3">
                    <span class="text-2xl">✓</span>
                    <p class="text-sm font-bold tracking-wide">{{ session('success') }}</p>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-white/80 hover:text-white font-bold text-lg">&times;</button>
            </div>
        @endif

        @if (session()->has('error'))
            <div class="bg-rose-500 text-white p-4 rounded-2xl shadow-md flex items-center justify-between animate-in fade-in duration-300">
                <div class="flex items-center gap-3">
                    <span class="text-2xl">⚠️</span>
                    <p class="text-sm font-bold tracking-wide">{{ session('error') }}</p>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-white/80 hover:text-white font-bold text-lg">&times;</button>
            </div>
        @endif

        @if (session()->has('info'))
            <div class="bg-blue-600 text-white p-4 rounded-2xl shadow-md flex items-center justify-between animate-in fade-in duration-300">
                <div class="flex items-center gap-3">
                    <span class="text-2xl">ℹ️</span>
                    <p class="text-sm font-bold tracking-wide">{{ session('info') }}</p>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-white/80 hover:text-white font-bold text-lg">&times;</button>
            </div>
        @endif

        <!-- ================= STORE QUICK SCAN & PUTAWAY CARD ================= -->
        <div class="bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 text-white rounded-3xl p-6 sm:p-7 shadow-xl border border-slate-700/80 relative overflow-hidden space-y-6">
            
            <!-- Card Header & Scanner Strip -->
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 border-b border-slate-700/60 pb-5">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-blue-500/20 border border-blue-400/30 text-blue-400 flex items-center justify-center text-2xl shadow-inner shrink-0">
                        ⚡
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-lg font-black uppercase tracking-tight text-white">
                                Store Quick Scan & Verifikasi Putaway
                            </h2>
                            <span class="px-2.5 py-0.5 bg-blue-500/20 border border-blue-400/40 text-blue-300 text-[10px] font-black rounded-full uppercase tracking-wider">
                                Mode Store / FG
                            </span>
                        </div>
                        <p class="text-xs text-slate-300 mt-0.5">
                            Scan barcode ID Pallet untuk verifikasi isi, kuantitas box, SPK, dan langsung menempatkan ke slot rak tujuan.
                        </p>
                    </div>
                </div>

                <!-- Scanner Controls & Tablet Camera Button -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full lg:w-auto">
                    <!-- Tablet Camera Scanner Button -->
                    <button type="button" 
                            onclick="openTabletCameraScanner('pallet')"
                            class="px-4 py-3.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white rounded-2xl text-xs font-black transition flex items-center justify-center gap-2 shadow-lg shadow-emerald-950/50 cursor-pointer shrink-0 border border-emerald-400/40">
                        <span class="text-base">📷</span>
                        <span>Buka Kamera Tab</span>
                    </button>

                    <!-- Livewire Scanner Input Box -->
                    <div class="w-full sm:w-[380px] lg:w-[420px] relative" x-data>
                        <div class="relative flex items-center">
                            <span class="absolute left-4 text-slate-400 text-lg z-10">
                                ⚡
                            </span>
                            <input type="text" 
                                   wire:model.live.debounce.300ms="scanPalletId" 
                                   wire:keydown.enter="scanPallet"
                                   id="quick_scan_pallet_input"
                                   autofocus
                                   placeholder="Scan Barcode Pallet (PLT-...)"
                                   style="background-color: #ffffff !important; color: #0f172a !important;"
                                   class="w-full pl-11 pr-24 py-3.5 bg-white border-2 border-blue-400 focus:border-blue-600 rounded-2xl text-slate-900 font-mono font-black text-sm tracking-wide focus:ring-4 focus:ring-blue-100 outline-none transition placeholder:text-gray-400 shadow-sm">
                            
                            <div class="absolute right-2 flex items-center gap-1.5 z-10">
                                <div wire:loading wire:target="scanPalletId, scanPallet" class="pr-1">
                                    <div class="w-4 h-4 border-2 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                                </div>
                                @if(!empty($scanPalletId))
                                    <button type="button" wire:click="clearScannedPallet" class="p-1.5 text-gray-400 hover:text-rose-600 font-bold text-sm" title="Clear input">
                                        ✕
                                    </button>
                                @endif
                                <button type="button" wire:click="scanPallet" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-black transition shadow-xs cursor-pointer">
                                    CARI
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pallet Verification Panel (Active Scanned Pallet) -->
            @if($scannedPallet)
                <div class="bg-white text-slate-900 rounded-2xl p-5 sm:p-6 shadow-2xl border-2 border-blue-400 animate-in fade-in slide-in-from-top-4 duration-300 space-y-5">
                    
                    <!-- Panel Top Bar: Pallet ID, Badges, and Action Close -->
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 border-b border-gray-100 pb-4">
                        <div class="flex items-center gap-3 flex-wrap">
                            <span class="text-xs font-black uppercase text-gray-400 tracking-wider">Hasil Scan Verifikasi:</span>
                            <div class="text-xl font-black font-mono text-blue-600 bg-blue-50 px-3 py-1 rounded-xl border border-blue-200">
                                {{ $scannedPallet->pallet_id }}
                            </div>
                            @if($scannedPallet->status === 'OUT')
                                <span class="px-2.5 py-1 bg-red-100 text-red-800 text-xs font-black rounded-lg">OUT</span>
                            @elseif(!$scannedPallet->position_id)
                                <span class="px-2.5 py-1 bg-amber-100 text-amber-900 border border-amber-300 text-xs font-black rounded-lg animate-pulse">
                                    ⏳ UNASSIGNED (BELUM ADA TEMPAT)
                                </span>
                            @else
                                <span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 border border-emerald-300 text-xs font-black rounded-lg">
                                    ✓ STORED DI RAK {{ $scannedPallet->position?->position_code }}
                                </span>
                            @endif

                            @if($scannedPallet->is_overaged)
                                <span class="px-2.5 py-1 bg-rose-600 text-white text-[10px] font-black rounded-lg uppercase tracking-wider animate-pulse">
                                    ⚠️ {{ $scannedPallet->age_days }} HARI DI GUDANG
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <button wire:click="clearScannedPallet" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-xs font-bold transition flex items-center gap-1 cursor-pointer">
                                <span>✕ Tutup / Scan Pallet Lain</span>
                            </button>
                        </div>
                    </div>

                    <!-- 3-Column Verification & Placement Grid -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                        
                        <!-- Column 1: Item & Delivery Details (4 cols or 3 if mixed split) -->
                        <div class="{{ $isMixedPallet && $mixedAssignMode === 'SPLIT' ? 'lg:col-span-3' : 'lg:col-span-4' }} bg-slate-50 p-4 rounded-2xl border border-gray-200 space-y-3.5">
                            <div>
                                <span class="text-[10px] font-black uppercase text-gray-400 tracking-wider block mb-0.5">Item & Model</span>
                                <div class="text-base font-black text-gray-900 leading-tight">
                                    {{ $scannedPallet->part_no }}
                                </div>
                                <div class="text-xs text-gray-600 font-semibold mt-0.5">
                                    {{ $scannedPallet->model_name ?: 'No Model Description' }}
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-gray-200/80 text-xs">
                                <div>
                                    <span class="text-[10px] font-bold text-gray-400 block">Customer</span>
                                    @php
                                        $scannedCusts = $scannedPallet->details->map(fn($d) => $d->item?->customer)->filter()->unique('customer_code');
                                    @endphp
                                    @if($scannedCusts->isNotEmpty())
                                        @foreach($scannedCusts as $c)
                                            <span class="font-bold text-gray-800 block truncate" title="{{ $c->customer_name }}">{{ $c->customer_name }}</span>
                                        @endforeach
                                    @else
                                        <span class="font-bold text-gray-400 italic">N/A</span>
                                    @endif
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold text-gray-400 block">No. Lot</span>
                                    <span class="font-mono font-bold text-gray-800">#{{ $scannedPallet->lot_no ?: '-' }}</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-gray-200/80 text-xs">
                                <div>
                                    <span class="text-[10px] font-bold text-gray-400 block">Tanggal Prod</span>
                                    <span class="font-bold text-gray-700">{{ $scannedPallet->prod_date ? \Carbon\Carbon::parse($scannedPallet->prod_date)->format('d/m/Y') : '-' }}</span>
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold text-gray-400 block">Delivery / Shift</span>
                                    <span class="font-bold text-indigo-700 truncate block">{{ $scannedPallet->delivery_name ?: 'Delivery' }} (S{{ $scannedPallet->delivery_shift ?: '-' }})</span>
                                </div>
                            </div>
                        </div>

                        <!-- Column 2: Quantity & Lead Time Summary (3 cols) -->
                        <div class="lg:col-span-3 bg-blue-50/60 p-4 rounded-2xl border border-blue-200 space-y-3.5">
                            <span class="text-[10px] font-black uppercase text-blue-900 tracking-wider block">Kuantitas & Box</span>
                            
                            <div class="space-y-2">
                                <div class="flex justify-between items-baseline bg-white p-2.5 rounded-xl border border-blue-100 shadow-3xs">
                                    <span class="text-xs font-bold text-gray-500">Total Qty:</span>
                                    <span class="text-xl font-black text-blue-700 font-mono">{{ number_format($scannedPallet->total_pallet_qty, 0) }} <span class="text-xs font-bold text-gray-500">PCS</span></span>
                                </div>

                                <div class="flex justify-between items-baseline bg-white p-2.5 rounded-xl border border-blue-100 shadow-3xs">
                                    <span class="text-xs font-bold text-gray-500">Jumlah Box:</span>
                                    <span class="text-base font-black text-gray-800 font-mono">{{ $scannedPallet->box_qty }} <span class="text-xs font-bold text-gray-500">BOX</span></span>
                                </div>

                                <div class="flex justify-between items-baseline bg-indigo-50 p-2.5 rounded-xl border border-indigo-100 shadow-3xs text-xs">
                                    <span class="font-bold text-indigo-900">Lead Time:</span>
                                    <span class="font-black text-indigo-800 font-mono">⏱️ {{ $scannedPallet->putaway_lead_time }}</span>
                                </div>
                            </div>

                            <button type="button" wire:click="$toggle('showBoxDetails')" class="w-full py-2 bg-white hover:bg-blue-100 text-blue-700 border border-blue-300 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 shadow-3xs cursor-pointer">
                                <span>📦 {{ $showBoxDetails ? 'Sembunyikan Rincian Box' : 'Lihat Rincian Box (' . $scannedPallet->details->count() . ' Box)' }}</span>
                                <span>{{ $showBoxDetails ? '▲' : '▼' }}</span>
                            </button>
                        </div>

                        <!-- Column 3: Destination Placement & Smart Recommendation (5 cols or 6 if mixed split) -->
                        <div class="{{ $isMixedPallet && $mixedAssignMode === 'SPLIT' ? 'lg:col-span-6' : 'lg:col-span-5' }} bg-gradient-to-br from-gray-50 to-slate-100 p-4 rounded-2xl border-2 border-slate-300 space-y-3.5 shadow-2xs">
                            <div class="flex justify-between items-center pb-2 border-b border-gray-200">
                                <span class="text-xs font-black uppercase text-gray-900 tracking-tight flex items-center gap-1">
                                    <span>🎯</span>
                                    <span>Penempatan Slot Rak (Store)</span>
                                </span>
                                @if($scannedPallet->position)
                                    <span class="text-[10px] bg-emerald-100 text-emerald-800 font-black px-2 py-0.5 rounded-md border border-emerald-300">
                                        Saat ini: {{ $scannedPallet->position->position_code }}
                                    </span>
                                @else
                                    <span class="text-[10px] bg-amber-100 text-amber-900 font-black px-2 py-0.5 rounded-md border border-amber-300">
                                        Saat ini: Temporary
                                    </span>
                                @endif
                            </div>

                            @if($isMixedPallet)
                                <!-- Warning Banner for Mixed Pallet -->
                                <div class="p-3 bg-amber-50 border border-amber-300 rounded-xl text-xs text-amber-900 space-y-1">
                                    <div class="font-black text-amber-800 uppercase text-[11px] flex items-center gap-1.5">
                                        <span>Peringatan: Pallet Berisi Multi-Item (Mixed)</span>
                                    </div>
                                    <p class="text-[11px] text-amber-700 font-medium">
                                        Pallet ini memuat {{ count($mixedItemGroups) }} item berbeda. Normalnya disarankan untuk memisahkan item ke rak masing-masing agar pencatatan stok dan FIFO akurat.
                                    </p>
                                </div>

                                <!-- Mode Switch Tabs -->
                                <div class="flex items-center gap-2 border-b border-gray-200 pb-2">
                                    <button type="button" wire:click="$set('mixedAssignMode', 'SPLIT')" class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer {{ $mixedAssignMode === 'SPLIT' ? 'bg-blue-600 text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                                        Pisahkan Item (Rekomendasi)
                                    </button>
                                    <button type="button" wire:click="$set('mixedAssignMode', 'FORCE')" class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer {{ $mixedAssignMode === 'FORCE' ? 'bg-amber-600 text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                                        Tetap Assign 1 Rak (Bypass)
                                    </button>
                                </div>
                            @endif

                            @if($isMixedPallet && $mixedAssignMode === 'SPLIT')
                                <!-- Section: Split Mixed Items into Respective Racks (Quick Scan Panel) -->
                                <div class="space-y-3">
                                    <div class="flex justify-between items-center">
                                        <label class="text-[11px] font-bold text-gray-700 uppercase tracking-wider">
                                            Pemisahan Item ke Rak Masing-Masing:
                                        </label>
                                        <span class="text-[10px] text-gray-500 font-bold">
                                            {{ count($mixedItemGroups) }} Item Terdeteksi
                                        </span>
                                    </div>

                                    <div class="space-y-2.5 max-h-96 overflow-y-auto pr-1">
                                        @foreach($mixedItemGroups as $pNo => $grp)
                                            <div class="p-3 bg-white border border-gray-200 rounded-xl space-y-2 shadow-3xs">
                                                <div class="flex justify-between items-start gap-2">
                                                    <div>
                                                        <div class="font-bold text-xs text-gray-900">{{ $grp['part_no'] }}</div>
                                                        <div class="text-[10px] text-gray-500 truncate max-w-[220px]">{{ $grp['model_name'] }}</div>
                                                        <div class="text-[10px] text-gray-600 font-semibold mt-0.5"><strong>{{ $grp['box_qty'] }} Box</strong> ({{ number_format($grp['total_qty']) }} pcs)</div>
                                                    </div>
                                                    @if($grp['has_existing_rack'])
                                                        <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 border border-emerald-300 text-[10px] font-bold rounded shrink-0">
                                                            Ada di Rak Eksisting
                                                        </span>
                                                    @else
                                                        <span class="px-2 py-0.5 bg-gray-200 text-gray-700 text-[10px] font-bold rounded shrink-0">
                                                            Belum Ada di Rak
                                                        </span>
                                                    @endif
                                                </div>

                                                <div class="pt-1 space-y-1.5">
                                                    @if($grp['has_existing_rack'])
                                                        <label class="block text-[10px] font-bold text-gray-600 uppercase">
                                                            Pilih Rak Eksisting (Konsolidasi):
                                                        </label>
                                                        <div class="flex gap-2 items-center">
                                                            <select wire:model="splitItemActions.{{ $pNo }}.target_position_id" class="flex-1 p-2 bg-white border border-emerald-400 rounded-lg text-xs font-bold text-gray-900 min-w-0">
                                                                @foreach($grp['existing_racks'] as $exRack)
                                                                    <option value="{{ $exRack['id'] }}">
                                                                        Rak {{ $exRack['code'] }} [{{ $exRack['whse'] }}] (Pallet: {{ $exRack['target_pallet_id'] }})
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                            <button type="button" 
                                                                    wire:click="executeSplitSingleItem('{{ $pNo }}')"
                                                                    class="px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition shadow-xs whitespace-nowrap cursor-pointer shrink-0">
                                                                Gabungkan Item Ini
                                                            </button>
                                                        </div>
                                                        <p class="text-[9px] text-emerald-700 font-medium">Item ini akan digabungkan ke pallet yang sudah ada di rak tersebut.</p>
                                                    @else
                                                        <label class="block text-[10px] font-bold text-gray-600 uppercase">
                                                            Pilih Slot Rak Baru (Pallet Baru Otomatis):
                                                        </label>
                                                        <div class="flex gap-2 items-center">
                                                            <select wire:model="splitItemActions.{{ $pNo }}.target_position_id" class="flex-1 p-2 bg-white border border-indigo-400 rounded-lg text-xs font-bold text-gray-900 min-w-0">
                                                                <option value="">Pilih Slot Rak...</option>
                                                                @foreach($availablePositions as $pos)
                                                                    <option value="{{ $pos->id }}" @disabled($pos->status === 'FULL')>
                                                                        Rak {{ $pos->position_code }} [{{ $pos->rack?->warehouse?->whse_code ?? 'WMS' }}] ({{ $pos->status }})
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                            <button type="button" 
                                                                    wire:click="executeSplitSingleItem('{{ $pNo }}')"
                                                                    class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition shadow-xs whitespace-nowrap cursor-pointer shrink-0">
                                                                Simpan Item Ini
                                                            </button>
                                                        </div>
                                                        <p class="text-[9px] text-indigo-700 font-medium">Sistem akan membuat Pallet Baru untuk item ini dan menempatkannya di slot rak baru.</p>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-3 border-t border-gray-200">
                                        <span class="text-[10px] text-gray-400 font-medium italic">Item yang belum dipilih slot raknya akan tetap tersimpan di pallet asal.</span>
                                        <button wire:click="executeSplitAndAssign" type="button" class="w-full sm:w-auto px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs shadow-md cursor-pointer whitespace-nowrap">
                                            Eksekusi Semua yang Dipilih
                                        </button>
                                    </div>
                                </div>
                            @else
                                <!-- Standard Single Slot Assignment (or Force Assignment for Mixed) -->
                                @if($isMixedPallet && $mixedAssignMode === 'FORCE')
                                    <div class="p-2.5 bg-amber-50 border border-amber-200 rounded-xl text-[11px] text-amber-800 font-semibold">
                                        Catatan: Seluruh isi pallet mixed akan ditaruh di 1 slot rak berikut tanpa memisahkan item.
                                    </div>
                                @endif

                                <!-- Smart Recommendation Pill -->
                                @if(!$isMixedPallet && $recommendedPosition)
                                    <div class="p-3 bg-emerald-50 border border-emerald-300 rounded-xl flex items-center justify-between gap-2 shadow-3xs">
                                        <div class="text-xs text-emerald-950">
                                            <span class="font-black text-[11px] block text-emerald-800 uppercase flex items-center gap-1">
                                                <span>💡</span> Rekomendasi Sistem:
                                            </span>
                                            <span class="font-black font-mono text-sm text-emerald-900">{{ $recommendedPosition->position_code }}</span>
                                            <span class="text-[10px] text-emerald-700">({{ $recommendedPosition->rack?->warehouse?->whse_code ?? 'WMS' }} - Status: {{ $recommendedPosition->status }})</span>
                                        </div>
                                        <button type="button" wire:click="applyRecommendation" class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-black transition shadow-xs shrink-0 cursor-pointer">
                                            ⚡ Gunakan
                                        </button>
                                    </div>
                                @endif

                                <!-- Direct Barcode Scanner for Rack / Slot -->
                                <div class="space-y-1.5">
                                    <div class="flex justify-between items-center">
                                        <label class="text-[10px] font-bold text-gray-600 uppercase tracking-wider">Scan Barcode Rak (Opsional):</label>
                                        <span class="text-[9px] text-gray-400">Otomatis membaca</span>
                                    </div>
                                    <div class="flex gap-2">
                                        <input type="text" 
                                               wire:model.live.debounce.300ms="scanRackCode" 
                                               wire:keydown.enter="scanRackPosition"
                                               placeholder="Scan Barcode Rak (misal: GUB-F25-L1-01)..."
                                               style="background-color: #ffffff !important; color: #0f172a !important;"
                                               class="w-full px-3 py-2 bg-white border-2 border-gray-300 focus:border-blue-500 rounded-xl text-xs font-mono font-black text-slate-900 focus:ring-2 focus:ring-blue-100 outline-none shadow-3xs placeholder:text-gray-400">
                                        <button type="button" 
                                                onclick="openTabletCameraScanner('rack')"
                                                class="px-2.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shrink-0 cursor-pointer flex items-center gap-1"
                                                title="Buka Kamera untuk scan barcode slot rak">
                                            <span>📷</span>
                                        </button>
                                        <button type="button" wire:click="scanRackPosition" class="px-3 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-bold shrink-0 cursor-pointer">
                                            PILIH
                                        </button>
                                    </div>
                                </div>

                                <!-- Warehouse & Slot Selector Dropdown -->
                                <div class="space-y-2">
                                    <div>
                                        <div class="flex justify-between items-center mb-1">
                                            <label class="text-[10px] font-bold text-gray-600 uppercase tracking-wider flex items-center gap-1">
                                                <span>🏭</span>
                                                <span>Pilih Gudang:</span>
                                            </label>
                                            @php
                                                $quickWhse = $warehouses->firstWhere('id', $filterWarehouseId);
                                            @endphp
                                            <span class="text-[9px] font-bold text-blue-700 bg-blue-50 px-1.5 py-0.5 rounded border border-blue-200">
                                                {{ $quickWhse ? $quickWhse->whse_code : 'Semua Gudang' }}
                                            </span>
                                        </div>
                                        <div class="grid grid-cols-4 gap-1.5">
                                            @foreach($warehouses as $wh)
                                                <button type="button" 
                                                        wire:click="$set('filterWarehouseId', '{{ $wh->id }}')"
                                                        class="py-1 px-1.5 rounded-lg text-center font-mono text-xs font-black transition border cursor-pointer {{ (string)$filterWarehouseId === (string)$wh->id ? 'bg-blue-600 text-white border-blue-600 shadow-xs' : 'bg-white text-gray-700 hover:bg-gray-100 border-gray-300' }}">
                                                    {{ $wh->whse_code }}
                                                </button>
                                            @endforeach
                                            <button type="button" 
                                                    wire:click="$set('filterWarehouseId', '')"
                                                    class="py-1 px-1.5 rounded-lg text-center text-[10px] font-bold transition border cursor-pointer {{ empty($filterWarehouseId) ? 'bg-blue-600 text-white border-blue-600 shadow-xs' : 'bg-white text-gray-700 hover:bg-gray-100 border-gray-300' }}">
                                                SEMUA
                                            </button>
                                        </div>
                                    </div>

                                    <div class="space-y-1">
                                        <div class="flex justify-between items-center">
                                            <label class="text-[10px] font-bold text-gray-600 uppercase tracking-wider flex items-center gap-1">
                                                <span>🎯</span>
                                                <span>Pilih Slot Rak:</span>
                                            </label>
                                            <span class="text-[9px] text-gray-400 font-semibold">{{ $availablePositions->count() }} Slot</span>
                                        </div>
                                        <select wire:model="selectedPositionId" class="w-full p-2.5 bg-white border-2 border-blue-400 rounded-xl text-xs font-bold text-gray-900 focus:ring-2 focus:ring-blue-500 outline-none shadow-3xs">
                                            <option value="">⏳ TEMPORARY (Belum ada tempat / Unassigned)</option>
                                            @foreach ($availablePositions as $pos)
                                                @php
                                                    $isFull = $pos->status === 'FULL';
                                                    $statusIcon = $pos->status === 'EMPTY' ? '⚪ Kosong' : ($pos->status === 'PARTIAL' ? '🟡 Partial' : '⛔ FULL');
                                                @endphp
                                                <option value="{{ $pos->id }}" @disabled($isFull) class="{{ $isFull ? 'text-gray-400 bg-gray-50' : '' }}">
                                                    📍 {{ $pos->position_code }} [{{ $pos->rack?->warehouse?->whse_code ?? 'WMS' }}] &bull; {{ $statusIcon }} &bull; (Cust: {{ $pos->customer_code ?: 'ALL' }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <!-- Placement Action Buttons -->
                                <div class="flex items-center gap-2 pt-2 border-t border-gray-200">
                                    @if($isMixedPallet && $mixedAssignMode === 'FORCE')
                                        <button type="button" 
                                                wire:click="executeForceAssignMixed" 
                                                class="flex-1 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-black transition shadow-md flex items-center justify-center gap-1.5 cursor-pointer">
                                            <span>✓ TETAP ASSIGN 1 RAK</span>
                                        </button>
                                    @else
                                        <button type="button" 
                                                wire:click="saveAssignSlot" 
                                                class="flex-1 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black transition shadow-md flex items-center justify-center gap-1.5 cursor-pointer">
                                            <span>✓ SIMPAN & ASSIGN RAK</span>
                                        </button>
                                    @endif

                                    <button type="button" 
                                            wire:click="unassignScannedPallet" 
                                            class="px-3 py-2.5 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-black transition shadow-xs cursor-pointer"
                                            title="Set status pallet menjadi Temporary (Belum ada tempat)">
                                        <span>⏳ Temporary</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Collapsible Box Breakdown Table -->
                    @if($showBoxDetails)
                        <div class="pt-4 border-t border-gray-200 space-y-2 animate-in fade-in duration-200">
                            <div class="flex justify-between items-center">
                                <h4 class="text-xs font-black text-gray-800 uppercase tracking-tight flex items-center gap-1.5">
                                    <span>📋</span> Rincian Box & SPK ({{ $scannedPallet->details->count() }} Box)
                                </h4>
                                <span class="text-[10px] text-gray-400 font-semibold">Pastikan data barcode box fisik sesuai dengan rincian berikut:</span>
                            </div>

                            <div class="overflow-x-auto rounded-xl border border-gray-200 max-h-60 overflow-y-auto">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead class="bg-gray-100 text-gray-600 font-bold uppercase text-[10px] sticky top-0">
                                        <tr>
                                            <th class="px-3 py-2">No</th>
                                            <th class="px-3 py-2">Barcode Box / Label</th>
                                            <th class="px-3 py-2">Part No / Model</th>
                                            <th class="px-3 py-2">No. SPK</th>
                                            <th class="px-3 py-2 text-right">Qty (Pcs)</th>
                                            <th class="px-3 py-2">Gudang</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        @forelse($scannedPallet->details as $idx => $d)
                                            <tr class="hover:bg-blue-50/50">
                                                <td class="px-3 py-1.5 font-bold text-gray-400">{{ $idx + 1 }}</td>
                                                <td class="px-3 py-1.5 font-mono font-bold text-blue-700">{{ $d->label ?: ($d->is_no_label ? 'NO LABEL' : '-') }}</td>
                                                <td class="px-3 py-1.5 font-semibold text-gray-800">{{ $d->part_no }} <span class="text-gray-400">({{ $d->model_name }})</span></td>
                                                <td class="px-3 py-1.5 font-mono text-gray-600">{{ $d->spk_no ?: '-' }}</td>
                                                <td class="px-3 py-1.5 font-mono font-black text-right text-gray-900">{{ number_format($d->qty, 0) }}</td>
                                                <td class="px-3 py-1.5 text-gray-500 font-bold text-[10px]">{{ $d->warehouse ?: 'FG' }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="px-3 py-4 text-center text-gray-400 italic">Tidak ada rincian box.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                </div>
            @endif

        </div>

        <!-- Filter & Search Section -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 space-y-4">
            <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4">
                <div class="relative w-full lg:w-96">
                    <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-gray-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </span>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari ID Palet, Part No, atau Delivery..." 
                        class="w-full pl-11 pr-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none transition-all text-sm font-semibold">
                </div>

                <div class="flex flex-wrap items-center gap-3 w-full lg:w-auto justify-between lg:justify-end">
                    <div class="flex items-center space-x-2">
                        <label class="text-xs font-bold text-gray-500 uppercase tracking-wider whitespace-nowrap">Filter Slot:</label>
                        <select wire:model.live="filterSlot" class="py-2.5 px-4 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold focus:ring-2 focus:ring-blue-500 outline-none">
                            <option value="ALL">Semua Pallet</option>
                            <option value="UNASSIGNED">Belum Assign Slot (Delivery)</option>
                            <option value="PREPARE">Area Prepare</option>
                            <option value="ASSIGNED">Sudah Assign Slot</option>
                        </select>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pl-0 lg:pl-3 lg:border-l border-gray-200">
                        <label for="trial-cutoff-date" class="text-xs font-bold text-gray-500 uppercase tracking-wider whitespace-nowrap">Cutoff Date:</label>
                        <input id="trial-cutoff-date"
                               type="date"
                               wire:model="cutoffDate"
                               class="py-2 px-3 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-800 focus:bg-white focus:ring-2 focus:ring-slate-500 outline-none">
                        <button type="button"
                                wire:click="applyCutoff"
                                wire:confirm="Terapkan cutoff tanggal ini? Data palet sebelum tanggal cutoff akan disembunyikan dan posisi rak yang sudah ter-assign akan dikosongkan."
                                wire:loading.attr="disabled"
                                class="px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold transition-all cursor-pointer">
                            Cut Off
                        </button>
                        @if($activeCutoffDate)
                            <button type="button"
                                    wire:click="resetCutoff"
                                    wire:loading.attr="disabled"
                                    class="px-3 py-2.5 bg-white hover:bg-gray-100 text-gray-700 border border-gray-300 rounded-xl text-xs font-semibold transition-all cursor-pointer">
                                Reset Cutoff
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            @error('cutoffDate')
                <div class="text-xs font-semibold text-rose-600">{{ $message }}</div>
            @enderror

            @if($activeCutoffDate)
                <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-900">
                    <div>
                        <span class="font-bold">Mode Trial Cutoff Aktif:</span>
                        Menampilkan data mulai tanggal <span class="font-bold">{{ \Carbon\Carbon::parse($activeCutoffDate)->format('d/m/Y') }}</span>. Data sebelum tanggal tersebut disembunyikan dan lokasi raknya telah dikosongkan.
                    </div>
                </div>
            @endif
        </div>

        <!-- Table Section -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-50 text-gray-500 text-xs font-bold uppercase tracking-wider border-b border-gray-100">
                        <tr>
                            <th class="px-6 py-4">Pallet ID</th>
                            <th class="px-6 py-4">Delivery & Masuk Rak</th>
                            <th class="px-6 py-4">Part No / Model</th>
                            <th class="px-6 py-4">Customer</th>
                            <th class="px-6 py-4">Qty</th>
                            <th class="px-6 py-4">Putaway Lead Time</th>
                            <th class="px-6 py-4">Rack Position (Store)</th>
                            <th class="px-6 py-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse ($palletForms as $form)
                            <tr class="hover:bg-gray-50 transition-colors {{ $form->is_overaged ? 'bg-rose-50/40' : '' }}">
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-2">
                                        <div class="font-bold text-gray-800 font-mono">{{ $form->pallet_id }}</div>
                                        @if($form->status === 'OUT' || $form->total_pallet_qty <= 0)
                                            <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 border border-emerald-300 text-[10px] font-bold rounded">DIKIRIM</span>
                                        @elseif($form->is_overaged)
                                            <span class="px-2 py-0.5 bg-rose-600 text-white text-[10px] font-bold rounded uppercase tracking-wider animate-pulse" title="Tersimpan selama {{ $form->age_days }} Hari di Gudang">
                                                {{ $form->age_days }} HARI DI GUDANG
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 bg-green-100 text-green-800 text-[10px] font-bold rounded">STORED</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-gray-400">#{{ $form->lot_no ?: 'No Lot' }}</div>
                                </td>
                                <td class="px-6 py-4 text-xs text-gray-600 space-y-0.5">
                                    <div class="font-bold text-gray-800">Scan: {{ $form->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</div>
                                    <div class="text-[11px] text-indigo-700 font-semibold">
                                        Rak: {{ $form->assigned_at ? $form->assigned_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') : 'Belum Assign' }}
                                    </div>
                                    <div class="text-[10px] text-gray-400 font-mono">{{ $form->delivery_name ?: 'Delivery' }} (Shift {{ $form->delivery_shift ?: '-' }})</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gray-800">{{ $form->part_no }}</div>
                                    <div class="text-xs text-gray-500">{{ $form->model_name }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $customers = $form->details->map(fn($d) => $d->item?->customer)->filter()->unique('customer_code');
                                        $fallbackCustomer = $form->masterItem?->customer?->customer_name;
                                    @endphp
                                    @if($customers->isNotEmpty())
                                        <div class="flex flex-col gap-1">
                                            @foreach($customers as $cust)
                                                <div class="text-xs font-bold text-gray-800" title="{{ $cust->customer_code }}">
                                                    {{ $cust->customer_name }}
                                                </div>
                                            @endforeach
                                        </div>
                                    @elseif(!empty($fallbackCustomer))
                                        <div class="text-xs font-bold text-gray-800">
                                            {{ $fallbackCustomer }}
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400 italic">No Customer</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if($form->status === 'OUT' || $form->total_pallet_qty <= 0)
                                        <div class="font-bold text-slate-500">0 pcs <span class="text-[10px] font-semibold text-emerald-700">(Habis Terkirim)</span></div>
                                        <div class="text-xs text-gray-400">{{ $form->box_qty }} Boxes</div>
                                    @else
                                        <div class="font-bold text-blue-600">{{ number_format($form->total_pallet_qty, 0) }} pcs</div>
                                        <div class="text-xs text-gray-400">{{ $form->box_qty }} Boxes</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-xs font-mono">
                                    <span class="px-2.5 py-1 bg-indigo-50 text-indigo-800 font-bold rounded-lg inline-block border border-indigo-200">
                                        {{ $form->putaway_lead_time }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                     @if($form->total_pallet_qty > 0 && $form->status !== 'OUT')
                                         <div class="mb-2 flex flex-wrap justify-center gap-1.5">
                                             @if($form->prepare_mode)
                                                 <span class="rounded bg-amber-100 px-2 py-1 text-[10px] font-bold text-amber-900">Prepare {{ $form->prepare_mode === 'FULL' ? 'Penuh' : 'Sebagian' }}</span>
                                                 <button type="button" wire:click="finishPrepare(@js($form->pallet_id))" class="rounded border px-2 py-1 text-[10px] font-bold">Selesai Prepare</button>
                                             @elseif($form->position_id)
                                                 <button type="button" wire:click="preparePallet(@js($form->pallet_id), 'FULL')" wire:confirm="Pindahkan seluruh pallet ke area Prepare dan lepas slot asal?"
                                                     class="rounded bg-blue-50 px-2 py-1 text-[10px] font-bold text-blue-800">Prepare Penuh</button>
                                                 <button type="button" wire:click="preparePallet(@js($form->pallet_id), 'PARTIAL')" wire:confirm="Siapkan sebagian isi pallet. Slot asal tetap dipakai untuk sisa barang."
                                                     class="rounded bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-900">Prepare Sebagian</button>
                                             @endif
                                         </div>
                                     @endif
                                     @if($form->position && $form->total_pallet_qty > 0 && $form->status !== 'OUT')
                                         <div class="flex flex-col items-start gap-1">
                                             <div class="flex items-center space-x-2">
                                                 <span class="px-3 py-1 bg-gray-800 text-white text-xs font-bold rounded-lg uppercase tracking-tight">
                                                     {{ $form->position->position_code }}
                                                 </span>
                                                 <button wire:click="openAssignModal('{{ $form->pallet_id }}')" class="text-gray-400 hover:text-blue-600 p-1 cursor-pointer" title="Ubah Slot Rak">
                                                     <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                 </button>
                                             </div>
                                             @if($form->allDetails->contains(fn($d) => $d->trashed()))
                                                 <button wire:click="openSoModal('{{ $form->pallet_id }}')" class="inline-flex items-center gap-1 px-2 py-0.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-[10px] font-bold rounded-md transition cursor-pointer" title="Lihat barang yang sudah dikirim">
                                                     <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                     Terkirim Sebagian (SO)
                                                 </button>
                                             @endif
                                         </div>
                                     @elseif($form->total_pallet_qty > 0 && $form->status !== 'OUT')
                                         <div class="flex flex-col items-start gap-1">
                                             <div class="flex items-center space-x-2">
                                                 <span class="px-2.5 py-1 bg-amber-100 text-amber-900 border border-amber-300 text-[10px] font-bold rounded-lg uppercase tracking-tight">
                                                     TEMPORARY (BELUM ADA TEMPAT)
                                                 </span>
                                                 <button wire:click="openAssignModal('{{ $form->pallet_id }}')" class="px-2.5 py-1 bg-blue-600 hover:bg-blue-700 text-white text-[10px] font-bold rounded-lg shadow-sm transition-all cursor-pointer">
                                                     Assign Slot
                                                 </button>
                                             </div>
                                             @if($form->allDetails->contains(fn($d) => $d->trashed()))
                                                 <button wire:click="openSoModal('{{ $form->pallet_id }}')" class="inline-flex items-center gap-1 px-2 py-0.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-[10px] font-bold rounded-md transition cursor-pointer" title="Lihat barang yang sudah dikirim dari palet temporary ini">
                                                     <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                     Terkirim Sebagian (SO)
                                                 </button>
                                             @endif
                                         </div>
                                     @else
                                         <div class="flex flex-col items-start gap-1">
                                             <span class="px-2.5 py-0.5 bg-emerald-50 text-emerald-800 border border-emerald-300 text-[10px] font-bold rounded-md uppercase tracking-tight inline-flex items-center gap-1">
                                                 <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                 SELESAI DIKIRIM (0 QTY)
                                             </span>
                                             <button wire:click="openSoModal('{{ $form->pallet_id }}')" class="inline-flex items-center gap-1 px-2 py-0.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-semibold rounded-md transition cursor-pointer">
                                                 <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                 Detail SO
                                             </button>
                                         </div>
                                     @endif
                                </td>
                                <td class="px-6 py-4 text-right flex justify-end space-x-2">
                                    <button wire:click="openSoModal('{{ $form->pallet_id }}')"
                                        class="inline-flex items-center px-2.5 py-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-600 hover:text-white rounded-lg text-xs font-bold transition-all cursor-pointer" title="Lihat Status & Detail SO">
                                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        DETAIL SO
                                    </button>
                                    <a href="{{ route('wms.pallet-form.print', ['id' => $form->pallet_id]) }}" target="_blank"
                                        class="inline-flex items-center px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white rounded-lg text-xs font-bold transition-all">
                                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                        REPRINT
                                    </a>
                                    <button wire:click="deletePallet('{{ $form->pallet_id }}')" 
                                        wire:confirm="Apakah Anda yakin ingin menghapus pallet {{ $form->pallet_id }}? Data ini tidak bisa dikembalikan."
                                        class="inline-flex items-center px-3 py-1.5 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white rounded-lg text-xs font-bold transition-all cursor-pointer">
                                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        DELETE
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-20 text-center text-gray-400 italic">
                                    Belum ada data pallet form yang tersimpan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if($palletForms->hasPages())
                <div class="px-6 py-4 bg-gray-50 border-t border-gray-100">
                    {{ $palletForms->links() }}
                </div>
            @endif
        </div>

    </div>

    <!-- ============================================================== -->
    <!-- SALES ORDER (SO) & OUTBOUND DELIVERY DETAILS MODAL              -->
    <!-- ============================================================== -->
    @if ($showSoModal && !empty($soDeliveryData))
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-3xl p-6 max-w-4xl w-full shadow-2xl space-y-4 border border-gray-100 animate-in fade-in zoom-in-95 duration-200 max-h-[90vh] overflow-y-auto">
                <!-- Header -->
                <div class="flex justify-between items-start border-b border-gray-100 pb-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-bold text-gray-900">
                                Detail Pengiriman Barang ke Sales Order (SO)
                            </h3>
                            @if($soDeliveryData['is_fully_shipped'])
                                <span class="px-2.5 py-0.5 bg-emerald-100 text-emerald-800 border border-emerald-300 text-[10px] font-bold rounded-md">
                                    SELESAI DIKIRIM (OUT)
                                </span>
                            @elseif($soDeliveryData['shipped_qty'] > 0)
                                <span class="px-2.5 py-0.5 bg-blue-100 text-blue-800 border border-blue-300 text-[10px] font-bold rounded-md">
                                    TERKIRIM SEBAGIAN (SISA {{ number_format($soDeliveryData['current_qty'], 0) }} PCS)
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 bg-slate-100 text-slate-700 border border-slate-300 text-[10px] font-bold rounded-md">
                                    BELUM ADA PENGIRIMAN (READY {{ number_format($soDeliveryData['current_qty'], 0) }} PCS)
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5 font-mono">
                            Pallet ID: <strong class="text-gray-800">{{ $soDeliveryData['pallet_id'] }}</strong> | Part No: <strong class="text-gray-800">{{ $soDeliveryData['part_no'] }}</strong>
                        </p>
                    </div>
                    <button wire:click="closeSoModal" class="text-gray-400 hover:text-gray-600 font-bold text-2xl cursor-pointer">&times;</button>
                </div>

                <!-- Pallet & Part Summary Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                        <span class="text-[10px] uppercase font-semibold text-slate-500 block">Part No / Item</span>
                        <span class="text-xs font-bold text-slate-900 block truncate" title="{{ $soDeliveryData['part_no'] }}">{{ $soDeliveryData['part_no'] }}</span>
                        <span class="text-[11px] text-slate-600 block truncate" title="{{ $soDeliveryData['model_name'] }}">{{ $soDeliveryData['model_name'] ?: '-' }}</span>
                    </div>

                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                        <span class="text-[10px] uppercase font-semibold text-slate-500 block">Customer</span>
                        <span class="text-xs font-bold text-slate-900 block truncate" title="{{ $soDeliveryData['customer'] }}">{{ $soDeliveryData['customer'] }}</span>
                        <span class="text-[11px] text-slate-500 block">Tujuan Pengiriman</span>
                    </div>

                    <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl">
                        <span class="text-[10px] uppercase font-semibold text-emerald-700 block">Total Realisasi Terkirim</span>
                        <span class="text-sm font-bold text-emerald-800 font-mono block">
                            {{ number_format($soDeliveryData['shipped_qty'], 0) }} pcs
                        </span>
                        <span class="text-[11px] text-emerald-600 block">
                            Dari total {{ number_format($soDeliveryData['total_historical_qty'], 0) }} pcs ({{ $soDeliveryData['total_historical_boxes'] }} boxes)
                        </span>
                    </div>

                    <div class="p-3 bg-blue-50 border border-blue-200 rounded-xl">
                        <span class="text-[10px] uppercase font-semibold text-blue-700 block">Sisa Stok di Pallet</span>
                        <span class="text-sm font-bold text-blue-800 font-mono block">
                            {{ number_format($soDeliveryData['current_qty'], 0) }} pcs
                        </span>
                        <span class="text-[11px] text-blue-600 block">
                            {{ $soDeliveryData['current_boxes'] }} boxes tersisa
                        </span>
                    </div>
                </div>

                <!-- SO Groups Section -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider">
                            Daftar Pengiriman per Sales Order (Barang dari Pallet Ini)
                        </h4>
                        <span class="text-[11px] text-gray-500 font-medium">
                            {{ count($soDeliveryData['so_groups']) }} Sales Order terhubung
                        </span>
                    </div>

                    @if(!empty($soDeliveryData['so_groups']))
                        @foreach($soDeliveryData['so_groups'] as $soGroup)
                            <div class="border border-indigo-100 rounded-2xl overflow-hidden shadow-xs bg-white">
                                <!-- SO Header Bar -->
                                <div class="bg-indigo-50/70 p-3.5 border-b border-indigo-100 flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <div class="px-2.5 py-1 bg-indigo-600 text-white font-mono font-bold text-xs rounded-lg shadow-xs">
                                            SO: {{ $soGroup['doc_num'] }}
                                        </div>
                                        <div>
                                            <span class="text-xs font-bold text-indigo-950 block">{{ $soGroup['customer'] }}</span>
                                            <span class="text-[11px] text-indigo-700">Tanggal Posting: {{ $soGroup['posting_date'] }}</span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-3 text-xs font-mono">
                                        <div class="text-right">
                                            <span class="text-[10px] text-gray-500 block uppercase font-sans font-semibold">Terkirim dari Pallet Ini</span>
                                            <span class="font-bold text-emerald-700 text-sm">
                                                {{ number_format($soGroup['pallet_shipped_qty'], 0) }} pcs
                                                <span class="text-xs text-gray-500 font-normal">({{ $soGroup['pallet_shipped_boxes'] }} Box)</span>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Box Items Table -->
                                @if(!empty($soGroup['boxes']))
                                    <div class="overflow-x-auto max-h-56 overflow-y-auto">
                                        <table class="w-full text-left text-xs border-collapse">
                                            <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-100 sticky top-0">
                                                <tr>
                                                    <th class="px-3.5 py-2">Barcode Box / Label</th>
                                                    <th class="px-3.5 py-2">Part No</th>
                                                    <th class="px-3.5 py-2">No. SPK</th>
                                                    <th class="px-3.5 py-2">Qty (Pcs)</th>
                                                    <th class="px-3.5 py-2">Waktu Scan Out</th>
                                                    <th class="px-3.5 py-2">Gudang</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                                @foreach($soGroup['boxes'] as $box)
                                                    <tr class="hover:bg-slate-50/60 font-mono">
                                                        <td class="px-3.5 py-2 font-bold text-indigo-900">{{ $box['label'] }}</td>
                                                        <td class="px-3.5 py-2 text-slate-700 font-semibold">{{ $box['item_code'] }}</td>
                                                        <td class="px-3.5 py-2 text-slate-600">{{ $box['spk_code'] ?: '-' }}</td>
                                                        <td class="px-3.5 py-2 font-bold text-emerald-700">{{ number_format($box['quantity'], 0) }}</td>
                                                        <td class="px-3.5 py-2 text-slate-600">{{ $box['scanned_at'] }}</td>
                                                        <td class="px-3.5 py-2 text-slate-500">{{ $box['warehouse'] ?: '-' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @else
                        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-5 text-center">
                            @if($soDeliveryData['shipped_qty'] <= 0)
                                <p class="text-xs font-semibold text-slate-700">Belum ada barang yang dikirim dari palet ini.</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">Seluruh stok ({{ number_format($soDeliveryData['current_qty'], 0) }} pcs / {{ $soDeliveryData['current_boxes'] }} box) masih utuh dan tersimpan di palet.</p>
                            @else
                                <p class="text-xs font-semibold text-slate-700">Tidak ada data scan spesifik ke Sales Order.</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">Pallet ini berstatus OUT atau stok berkurang, kemungkinan dikeluarkan melalui relokasi atau penyesuaian manual.</p>
                            @endif
                        </div>
                    @endif

                    <!-- Unmatched / Soft-deleted boxes (if any) -->
                    @if(!empty($soDeliveryData['unmatched_deleted_boxes']))
                        <div class="border border-amber-200 rounded-2xl overflow-hidden bg-amber-50/30 p-3.5">
                            <h5 class="text-xs font-bold text-amber-900 uppercase tracking-tight mb-2">
                                Box Lain yang Dikeluarkan (Riwayat)
                            </h5>
                            <div class="overflow-x-auto max-h-40 overflow-y-auto">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead class="bg-amber-100/60 text-amber-900 font-semibold border-b border-amber-200">
                                        <tr>
                                            <th class="px-3 py-1.5">Barcode Box</th>
                                            <th class="px-3 py-1.5">Part No</th>
                                            <th class="px-3 py-1.5">No SPK</th>
                                            <th class="px-3 py-1.5">Qty</th>
                                            <th class="px-3 py-1.5">Waktu Keluar</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-amber-100 text-slate-700 font-mono text-[11px]">
                                        @foreach($soDeliveryData['unmatched_deleted_boxes'] as $ubox)
                                            <tr>
                                                <td class="px-3 py-1.5 font-bold">{{ $ubox['label'] }}</td>
                                                <td class="px-3 py-1.5">{{ $ubox['part_no'] }}</td>
                                                <td class="px-3 py-1.5">{{ $ubox['spk_no'] ?: '-' }}</td>
                                                <td class="px-3 py-1.5 font-bold text-amber-800">{{ number_format($ubox['qty'], 0) }}</td>
                                                <td class="px-3 py-1.5">{{ $ubox['deleted_at'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    <!-- Active Remaining Boxes (if any still on pallet) -->
                    @if(!empty($soDeliveryData['active_boxes']))
                        <div class="border border-blue-200 rounded-2xl overflow-hidden bg-blue-50/20 p-3.5">
                            <div class="flex items-center justify-between mb-2">
                                <h5 class="text-xs font-bold text-blue-950 uppercase tracking-tight">
                                    Sisa Box di Pallet (Belum Dikirim / Ready)
                                </h5>
                                <span class="text-[11px] font-mono font-bold text-blue-700 bg-blue-100 px-2 py-0.5 rounded">
                                    {{ count($soDeliveryData['active_boxes']) }} Box ({{ number_format(collect($soDeliveryData['active_boxes'])->sum('qty'), 0) }} pcs)
                                </span>
                            </div>
                            <div class="overflow-x-auto max-h-48 overflow-y-auto">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead class="bg-blue-100/60 text-blue-900 font-semibold border-b border-blue-200 sticky top-0">
                                        <tr>
                                            <th class="px-3 py-1.5">Barcode Box</th>
                                            <th class="px-3 py-1.5">Part No</th>
                                            <th class="px-3 py-1.5">No SPK</th>
                                            <th class="px-3 py-1.5">Qty</th>
                                            <th class="px-3 py-1.5">Gudang</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-blue-100 text-slate-700 font-mono text-[11px]">
                                        @foreach($soDeliveryData['active_boxes'] as $abox)
                                            <tr class="hover:bg-blue-50/50">
                                                <td class="px-3 py-1.5 font-bold text-blue-950">{{ $abox['label'] }}</td>
                                                <td class="px-3 py-1.5">{{ $abox['part_no'] }}</td>
                                                <td class="px-3 py-1.5">{{ $abox['spk_no'] ?: '-' }}</td>
                                                <td class="px-3 py-1.5 font-bold text-blue-800">{{ number_format($abox['qty'], 0) }}</td>
                                                <td class="px-3 py-1.5 text-slate-500">{{ $abox['warehouse'] ?: '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    <!-- Transaction Outbound Logs -->
                    @if(!empty($soDeliveryData['logs']))
                        <div class="border border-slate-200 rounded-2xl p-3.5 bg-slate-50/50">
                            <h5 class="text-xs font-bold text-slate-800 uppercase tracking-tight mb-2">
                                Log Transaksi Outbound
                            </h5>
                            <div class="space-y-1.5 max-h-36 overflow-y-auto">
                                @foreach($soDeliveryData['logs'] as $log)
                                    <div class="p-2 bg-white border border-slate-200 rounded-lg text-xs flex justify-between items-start gap-2">
                                        <div>
                                            <span class="font-bold text-slate-800 block">{{ $log['notes'] }}</span>
                                            <span class="text-[10px] text-slate-400">User: {{ $log['user'] }}</span>
                                        </div>
                                        <span class="text-[10px] font-mono text-slate-500 whitespace-nowrap">{{ $log['created_at'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Footer -->
                <div class="flex justify-end pt-3 border-t border-gray-100">
                    <button wire:click="closeSoModal" type="button" class="px-5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs cursor-pointer transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Store Assign Slot Modal (Fallback Modal & Mixed Resolver) -->
    @if ($showAssignModal && $scannedPallet)
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-3xl p-6 {{ $isMixedPallet && $mixedAssignMode === 'SPLIT' ? 'max-w-2xl' : 'max-w-lg' }} w-full shadow-2xl space-y-4 border border-gray-100 animate-in fade-in zoom-in-95 duration-200 max-h-[90vh] overflow-y-auto">
                <div class="flex justify-between items-center border-b border-gray-100 pb-3">
                    <h3 class="text-base font-black text-gray-900 uppercase tracking-tight flex items-center gap-1.5">
                        <span>Assign Slot Rak FG (Store)</span>
                    </h3>
                    <button wire:click="$set('showAssignModal', false)" class="text-gray-400 hover:text-gray-600 font-bold text-xl cursor-pointer">&times;</button>
                </div>
                
                <div class="space-y-4">
                    <div class="p-3.5 bg-blue-50 border border-blue-200 rounded-2xl text-xs text-blue-900 space-y-1">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500 font-bold">Pallet ID:</span>
                            <strong class="font-mono text-blue-950 font-black text-sm">{{ $scannedPallet->pallet_id }}</strong>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500 font-bold">Part No / Item:</span>
                            <strong class="text-gray-900 font-black">{{ $scannedPallet->part_no }} ({{ number_format($scannedPallet->total_pallet_qty) }} pcs / {{ $scannedPallet->box_qty }} Box)</strong>
                        </div>
                    </div>

                    @if($isMixedPallet)
                        <!-- Warning Banner for Mixed Pallet -->
                        <div class="p-3.5 bg-amber-50 border border-amber-300 rounded-2xl text-xs text-amber-900 space-y-1">
                            <div class="font-black text-amber-800 uppercase text-[11px] flex items-center gap-1.5">
                                <span>Peringatan: Pallet Berisi Multi-Item (Mixed)</span>
                            </div>
                            <p class="text-[11px] text-amber-700 font-medium">
                                Pallet ini memuat {{ count($mixedItemGroups) }} item berbeda. Normalnya disarankan untuk memisahkan item ke rak masing-masing agar pencatatan stok dan FIFO akurat.
                            </p>
                        </div>

                        <!-- Mode Switch Tabs -->
                        <div class="flex items-center gap-2 border-b border-gray-200 pb-2">
                            <button type="button" wire:click="$set('mixedAssignMode', 'SPLIT')" class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer {{ $mixedAssignMode === 'SPLIT' ? 'bg-blue-600 text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                                Pisahkan Item (Rekomendasi)
                            </button>
                            <button type="button" wire:click="$set('mixedAssignMode', 'FORCE')" class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer {{ $mixedAssignMode === 'FORCE' ? 'bg-amber-600 text-white shadow-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                                Tetap Assign 1 Rak (Bypass)
                            </button>
                        </div>
                    @endif

                    @if($isMixedPallet && $mixedAssignMode === 'SPLIT')
                        <!-- Section: Split Mixed Items into Respective Racks -->
                        <div class="space-y-3">
                            <div class="flex justify-between items-center">
                                <label class="text-xs font-bold text-gray-700 uppercase tracking-wider">
                                    Pemisahan Item ke Rak Masing-Masing:
                                </label>
                                <span class="text-[10px] text-gray-500 font-bold">
                                    {{ count($mixedItemGroups) }} Item Terdeteksi
                                </span>
                            </div>

                            <div class="space-y-2.5">
                                @foreach($mixedItemGroups as $pNo => $grp)
                                    <div class="p-3 bg-gray-50 border border-gray-200 rounded-xl space-y-2">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <div class="font-bold text-xs text-gray-900">{{ $grp['part_no'] }}</div>
                                                <div class="text-[10px] text-gray-500">{{ $grp['model_name'] }} &bull; <strong>{{ $grp['box_qty'] }} Box</strong> ({{ number_format($grp['total_qty']) }} pcs)</div>
                                            </div>
                                            @if($grp['has_existing_rack'])
                                                <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 border border-emerald-300 text-[10px] font-bold rounded">
                                                    Ada di Rak Eksisting
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 bg-gray-200 text-gray-700 text-[10px] font-bold rounded">
                                                    Belum Ada di Rak
                                                </span>
                                            @endif
                                        </div>

                                        <div class="pt-1 space-y-1.5">
                                            @if($grp['has_existing_rack'])
                                                <label class="block text-[10px] font-bold text-gray-600 uppercase">
                                                    Pilih Rak Eksisting (Konsolidasi):
                                                </label>
                                                <div class="flex gap-2 items-center">
                                                    <select wire:model="splitItemActions.{{ $pNo }}.target_position_id" class="flex-1 p-2 bg-white border border-emerald-400 rounded-lg text-xs font-bold text-gray-900">
                                                        @foreach($grp['existing_racks'] as $exRack)
                                                            <option value="{{ $exRack['id'] }}">
                                                                Rak {{ $exRack['code'] }} [{{ $exRack['whse'] }}] (Pallet: {{ $exRack['target_pallet_id'] }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <button type="button" 
                                                            wire:click="executeSplitSingleItem('{{ $pNo }}')"
                                                            class="px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition shadow-xs whitespace-nowrap cursor-pointer">
                                                        Gabungkan Item Ini
                                                    </button>
                                                </div>
                                                <p class="text-[9px] text-emerald-700 font-medium">Item ini akan digabungkan ke pallet yang sudah ada di rak tersebut.</p>
                                            @else
                                                <label class="block text-[10px] font-bold text-gray-600 uppercase">
                                                    Pilih Slot Rak Baru (Pallet Baru Otomatis):
                                                </label>
                                                <div class="flex gap-2 items-center">
                                                    <select wire:model="splitItemActions.{{ $pNo }}.target_position_id" class="flex-1 p-2 bg-white border border-indigo-400 rounded-lg text-xs font-bold text-gray-900">
                                                        <option value="">Pilih Slot Rak...</option>
                                                        @foreach($assignSlots as $pos)
                                                            <option value="{{ $pos->id }}" @disabled($pos->status === 'FULL')>
                                                                Rak {{ $pos->position_code }} [{{ $pos->rack?->warehouse?->whse_code ?? 'WMS' }}] ({{ $pos->status }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <button type="button" 
                                                            wire:click="executeSplitSingleItem('{{ $pNo }}')"
                                                            class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition shadow-xs whitespace-nowrap cursor-pointer">
                                                        Simpan Item Ini
                                                    </button>
                                                </div>
                                                <p class="text-[9px] text-indigo-700 font-medium">Sistem akan membuat Pallet Baru untuk item ini dan menempatkannya di slot rak baru.</p>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-3 border-t border-gray-100">
                            <span class="text-[10px] text-gray-400 font-medium italic">Item yang belum dipilih slot raknya akan tetap tersimpan di pallet asal.</span>
                            <div class="flex space-x-2">
                                <button wire:click="$set('showAssignModal', false)" type="button" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold rounded-xl text-xs cursor-pointer">Batal</button>
                                <button wire:click="executeSplitAndAssign" type="button" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs shadow-md cursor-pointer">
                                    Eksekusi Semua yang Dipilih
                                </button>
                            </div>
                        </div>
                    @else
                        <!-- Standard Single Slot Assignment (or Force Assignment for Mixed) -->
                        @if($isMixedPallet && $mixedAssignMode === 'FORCE')
                            <div class="p-2.5 bg-amber-50 border border-amber-200 rounded-xl text-[11px] text-amber-800 font-semibold">
                                Catatan: Seluruh isi pallet mixed akan ditaruh di 1 slot rak berikut tanpa memisahkan item.
                            </div>
                        @endif

                        <!-- 1. Pilihan Gudang -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider flex items-center justify-between">
                                <span class="flex items-center gap-1.5">
                                    <span>1. Pilih Gudang:</span>
                                </span>
                                @php
                                    $modalWhse = $warehouses->firstWhere('id', $filterWarehouseId);
                                @endphp
                                <span class="text-[10px] font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md border border-indigo-200">
                                    {{ $modalWhse ? $modalWhse->whse_code . ' - ' . $modalWhse->whse_name : 'Semua Gudang' }}
                                </span>
                            </label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                @foreach($warehouses as $wh)
                                    <button type="button" 
                                            wire:click="$set('filterWarehouseId', '{{ $wh->id }}')"
                                            class="px-2.5 py-2 rounded-xl text-xs font-black transition border text-left flex flex-col justify-between cursor-pointer {{ (string)$filterWarehouseId === (string)$wh->id ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm ring-2 ring-indigo-300' : 'bg-gray-50 text-gray-700 hover:bg-gray-100 border-gray-200' }}">
                                        <span class="font-mono text-xs leading-tight">{{ $wh->whse_code }}</span>
                                        <span class="text-[9px] truncate opacity-80 mt-0.5">{{ $wh->whse_name }}</span>
                                    </button>
                                @endforeach
                                <button type="button" 
                                        wire:click="$set('filterWarehouseId', '')"
                                        class="px-2.5 py-2 rounded-xl text-xs font-bold transition border text-left flex flex-col justify-between cursor-pointer {{ empty($filterWarehouseId) ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm ring-2 ring-indigo-300' : 'bg-gray-50 text-gray-700 hover:bg-gray-100 border-gray-200' }}">
                                    <span class="text-xs font-black leading-tight">SEMUA</span>
                                    <span class="text-[9px] truncate opacity-80 mt-0.5">Semua Gudang</span>
                                </button>
                            </div>
                        </div>

                        <!-- Rekomendasi Sistem (Opsional) -->
                        @if($recommendedPosition && ! $isMixedPallet)
                            <div class="p-3 bg-emerald-50 border border-emerald-300 rounded-xl flex items-center justify-between gap-2 shadow-xs">
                                <div class="text-xs">
                                    <span class="font-black text-emerald-800 text-[10px] block flex items-center gap-1">
                                        REKOMENDASI DI GUDANG INI:
                                    </span>
                                    <span class="font-black font-mono text-emerald-900 text-sm">{{ $recommendedPosition->position_code }}</span>
                                    <span class="text-[10px] text-emerald-700 font-semibold block">({{ $recommendedPosition->rack?->warehouse?->whse_code ?? 'WMS' }} - Status: {{ $recommendedPosition->status }})</span>
                                </div>
                                <button type="button" wire:click="applyRecommendation" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-black transition cursor-pointer shadow-xs">
                                    Pakai
                                </button>
                            </div>
                        @endif

                        <div class="space-y-1.5">
                            <label for="assign-rack" class="block text-xs font-bold text-gray-700">2. Pilih Rak</label>
                            <select id="assign-rack" wire:model.live="filterRackId" class="w-full rounded-xl border-gray-300 text-xs">
                                <option value="">Semua Rak</option>
                                @foreach ($assignRacks as $rack)
                                    <option value="{{ $rack->id }}">{{ $rack->rack_code }}{{ $filterWarehouseId === '' ? ' — '.$rack->warehouse?->whse_code : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <label for="assign-slot" class="flex justify-between text-xs font-bold text-gray-700">
                                <span>3. Pilih Slot Kosong</span><span>{{ $assignSlots->count() }} slot kosong</span>
                            </label>
                            <select id="assign-slot" wire:key="assign-slot-{{ $filterWarehouseId }}-{{ $filterRackId }}" wire:model="assignPositionId"
                                class="w-full rounded-xl border-indigo-400 text-xs font-bold">
                                <option value="">TEMPORARY (Belum ada tempat)</option>
                                @foreach ($assignSlots as $pos)
                                    <option value="{{ $pos->id }}">{{ $pos->position_code }} [{{ $pos->rack?->warehouse?->whse_code }}]</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex justify-end space-x-2 pt-3 border-t border-gray-100">
                            <button wire:click="$set('showAssignModal', false)" type="button" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold rounded-xl text-xs cursor-pointer">Batal</button>
                            @if($isMixedPallet && $mixedAssignMode === 'FORCE')
                                <button wire:click="executeForceAssignMixed" type="button" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl text-xs shadow-md cursor-pointer">
                                    Tetap Assign sebagai Mixed
                                </button>
                            @else
                                <button wire:click="saveAssignSlot" type="button" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs shadow-md cursor-pointer">
                                    Simpan Assignment
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Tablet Camera Scanner Modal Viewport -->
    <div id="tabCameraModal" wire:ignore class="hidden fixed inset-0 bg-slate-950/85 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="bg-slate-900 border-2 border-blue-500/80 rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl space-y-4 p-5 sm:p-6 text-white animate-in fade-in zoom-in-95 duration-200">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xl border border-emerald-400/30">
                        📷
                    </div>
                    <div>
                        <h3 class="text-sm font-black uppercase text-white tracking-wide" id="camModalTitle">Kamera Barcode / QR Scanner</h3>
                        <p class="text-[11px] text-slate-400">Arahkan kamera tablet ke barcode pada lembar palet atau rak</p>
                    </div>
                </div>
                <button type="button" onclick="closeTabletCameraScanner()" class="text-slate-400 hover:text-white font-bold text-2xl cursor-pointer p-1">&times;</button>
            </div>

            <!-- Video Viewport with Aiming Reticle & Animated Laser Sweep -->
            <div class="relative bg-black rounded-2xl overflow-hidden aspect-4/3 flex items-center justify-center border-2 border-slate-700 shadow-inner">
                <video id="tabCameraVideo" autoplay muted playsinline class="w-full h-full object-cover"></video>
                
                <!-- Aiming Reticle & Animated Laser Line Overlay -->
                <div class="absolute inset-0 pointer-events-none flex items-center justify-center">
                    <div class="w-4/5 h-4/5 border-2 border-emerald-400/70 rounded-2xl relative shadow-[0_0_20px_rgba(52,211,153,0.3)]">
                        <!-- Red Laser Scanning Beam -->
                        <div class="absolute inset-x-2 top-1/2 h-0.5 bg-rose-500 shadow-[0_0_12px_rgba(244,63,94,1)] animate-pulse"></div>
                        <!-- Corner Markers -->
                        <div class="absolute -top-1 -left-1 w-5 h-5 border-t-4 border-l-4 border-emerald-400 rounded-tl"></div>
                        <div class="absolute -top-1 -right-1 w-5 h-5 border-t-4 border-r-4 border-emerald-400 rounded-tr"></div>
                        <div class="absolute -bottom-1 -left-1 w-5 h-5 border-b-4 border-l-4 border-emerald-400 rounded-bl"></div>
                        <div class="absolute -bottom-1 -right-1 w-5 h-5 border-b-4 border-r-4 border-emerald-400 rounded-br"></div>
                    </div>
                </div>

                <!-- Camera Loading Spinner -->
                <div id="camLoadingIndicator" class="absolute inset-0 bg-slate-950/80 flex flex-col items-center justify-center space-y-2.5">
                    <div class="w-9 h-9 border-4 border-emerald-500 border-t-transparent rounded-full animate-spin"></div>
                    <span class="text-xs font-bold text-slate-300">Menghubungkan ke kamera tablet...</span>
                </div>
            </div>

            <!-- Bottom Camera Controls -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pt-2 border-t border-slate-800 text-xs">
                <span id="camStatusText" class="text-slate-300 font-bold truncate">🎥 Menunggu pembacaan barcode...</span>
                <div class="flex gap-2 shrink-0">
                    <button type="button" onclick="switchTabletCamera()" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl font-bold flex items-center justify-center gap-1.5 border border-slate-700 cursor-pointer">
                        <span>🔄 Ganti Kamera</span>
                    </button>
                    <button type="button" onclick="closeTabletCameraScanner()" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold cursor-pointer">
                        ✕ Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ZXing MultiFormat Barcode & QR Code Reader -->
    <script src="https://unpkg.com/@zxing/browser@latest"></script>

    <!-- Scanner & Camera Controller Script -->
    <script>
        let zxingReader = null;
        let zxingControls = null;
        let isScanHandling = false;
        let currentCameraTarget = 'pallet'; // 'pallet' or 'rack'
        let selectedCameraDeviceId = null;
        let availableVideoDevices = [];

        async function openTabletCameraScanner(target = 'pallet') {
            currentCameraTarget = target;
            isScanHandling = false;

            const modal = document.getElementById('tabCameraModal');
            const videoElem = document.getElementById('tabCameraVideo');
            const loadingElem = document.getElementById('camLoadingIndicator');
            const titleElem = document.getElementById('camModalTitle');
            const statusElem = document.getElementById('camStatusText');

            if (!modal || !videoElem) return;

            if (titleElem) {
                titleElem.innerText = target === 'pallet' 
                    ? 'Scan Barcode Pallet (Tablet Camera)' 
                    : 'Scan Barcode Slot Rak (Tablet Camera)';
            }

            modal.classList.remove('hidden');
            if (loadingElem) loadingElem.classList.remove('hidden');
            if (statusElem) statusElem.innerText = 'Mengakses kamera tablet...';

            // Clean up any stale scanner instance first
            closeTabletCameraScanner(false);

            try {
                if (typeof ZXingBrowser === 'undefined') {
                    alert('Library scanner sedang dimuat, silakan klik lagi dalam 2 detik.');
                    closeTabletCameraScanner();
                    return;
                }

                zxingReader = new ZXingBrowser.BrowserMultiFormatReader();
                
                // Get all video input devices (front/rear cameras)
                const videoDevices = await ZXingBrowser.BrowserCodeReader.listVideoInputDevices();
                availableVideoDevices = videoDevices || [];

                if (availableVideoDevices.length === 0) {
                    alert('Tidak ada kamera yang terdeteksi pada perangkat ini.');
                    closeTabletCameraScanner();
                    return;
                }

                // Prioritize back/rear camera for tablets & phones
                if (!selectedCameraDeviceId) {
                    const backCam = availableVideoDevices.find(d => 
                        d.label.toLowerCase().includes('back') || 
                        d.label.toLowerCase().includes('rear') || 
                        d.label.toLowerCase().includes('belakang') ||
                        d.label.toLowerCase().includes('environment')
                    );
                    selectedCameraDeviceId = backCam ? backCam.deviceId : availableVideoDevices[availableVideoDevices.length - 1].deviceId;
                }

                if (loadingElem) loadingElem.classList.add('hidden');
                if (statusElem) statusElem.innerText = 'Kamera aktif. Arahkan ke barcode...';

                zxingControls = await zxingReader.decodeFromVideoDevice(selectedCameraDeviceId, videoElem, (result, error, controls) => {
                    if (result && !isScanHandling) {
                        const text = result.getText().trim();
                        if (text) {
                            // Lock IMMEDIATELY to prevent continuous frame loop
                            isScanHandling = true;

                            if (statusElem) statusElem.innerText = 'Terbaca: ' + text;
                            
                            // Audio beep
                            window.dispatchEvent(new CustomEvent('scan-success'));

                            // Stop camera controls immediately
                            if (controls) {
                                try { controls.stop(); } catch(e) {}
                            }

                            // Close modal and stop hardware stream tracks
                            closeTabletCameraScanner();

                            // Single atomic call to Livewire (prevents duplicate requests & DOM morph loop)
                            if (currentCameraTarget === 'pallet') {
                                @this.call('scanPalletDirect', text);
                            } else {
                                @this.call('scanRackPositionDirect', text);
                            }
                        }
                    }
                });
            } catch(err) {
                if (statusElem) statusElem.innerText = 'Gagal mengakses kamera: ' + err.message;
                alert('Gagal membuka kamera: ' + err.message + '\nPastikan izin akses kamera di browser tablet sudah di-Allow.');
                closeTabletCameraScanner();
            }
        }

        function closeTabletCameraScanner(hideModal = true) {
            // 1. Stop ZXing controls
            if (zxingControls) {
                try {
                    zxingControls.stop();
                } catch(e) {}
                zxingControls = null;
            }

            // 2. Stop camera video stream tracks directly
            const videoElem = document.getElementById('tabCameraVideo');
            if (videoElem) {
                try {
                    if (videoElem.srcObject) {
                        const tracks = videoElem.srcObject.getTracks() || [];
                        tracks.forEach(track => {
                            track.stop();
                        });
                        videoElem.srcObject = null;
                    }
                } catch(e) {}
            }

            // 3. Reset zxingReader instance
            if (zxingReader) {
                try {
                    if (typeof zxingReader.reset === 'function') {
                        zxingReader.reset();
                    }
                } catch(e) {}
                zxingReader = null;
            }

            // 4. Hide modal
            if (hideModal) {
                const modal = document.getElementById('tabCameraModal');
                if (modal) modal.classList.add('hidden');
            }

            // 5. Cooldown lock
            setTimeout(() => {
                isScanHandling = false;
            }, 800);
        }

        async function switchTabletCamera() {
            if (availableVideoDevices.length <= 1) {
                alert('Hanya ada 1 kamera yang terdeteksi di perangkat ini.');
                return;
            }

            const currentIndex = availableVideoDevices.findIndex(d => d.deviceId === selectedCameraDeviceId);
            const nextIndex = (currentIndex + 1) % availableVideoDevices.length;
            selectedCameraDeviceId = availableVideoDevices[nextIndex].deviceId;

            closeTabletCameraScanner();
            setTimeout(() => {
                openTabletCameraScanner(currentCameraTarget);
            }, 200);
        }

        document.addEventListener('DOMContentLoaded', () => {
            const playSound = (freq, duration, type = 'sine') => {
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = type;
                    osc.frequency.value = freq;
                    gain.gain.setValueAtTime(0.15, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + duration);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + duration);
                } catch(e) {}
            };

            window.addEventListener('scan-success', () => {
                playSound(880, 0.12, 'sine'); // High pleasing beep
            });

            window.addEventListener('scan-error', () => {
                playSound(300, 0.15, 'sawtooth');
                setTimeout(() => playSound(220, 0.2, 'sawtooth'), 120); // Low error double beep
            });

            window.addEventListener('focus-scan-input', () => {
                setTimeout(() => {
                    const el = document.getElementById('quick_scan_pallet_input');
                    if (el) {
                        el.focus();
                        el.select();
                    }
                }, 100);
            });
        });
    </script>
</div>

