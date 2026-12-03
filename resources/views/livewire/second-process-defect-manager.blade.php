<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">

    <!-- Top Alert Notification -->
    @if($statusMessage)
        <div wire:key="status-alert-{{ $statusCounter }}"
            x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
            class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl border shadow-sm transition-all
            {{ $statusType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : ($statusType === 'error' ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-blue-50 border-blue-200 text-blue-800') }}"
            role="alert">
            <div class="flex items-center gap-2.5 min-w-0">
                @if($statusType === 'success')
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                @elseif($statusType === 'error')
                    <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                @else
                    <svg class="w-5 h-5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                @endif
                <span class="text-xs sm:text-sm font-semibold">{{ $statusMessage }}</span>
            </div>
            <button type="button" @click="show = false" aria-label="Tutup notifikasi"
                class="text-slate-400 hover:text-slate-600 font-semibold text-base leading-none shrink-0 cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-xl shadow-sm border border-slate-200">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">
                <span>Second Process</span>
                <span>/</span>
                <span>Master Data</span>
                <span>/</span>
                <span class="text-blue-700">Katalog Defect &amp; Alias</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                Master Katalog Defect (NG) &amp; Alias
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Kelola daftar nama defect standar Second Process, petakan variasi penulisan operator, dan gabungkan katalog duplikat.
            </p>
            <div class="flex flex-wrap items-center gap-1.5 mt-2 text-xs text-slate-500">
                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="font-medium text-slate-500">Terakhir disinkronkan:</span>
                @if($lastSyncedAt)
                    @php
                        $localLastSynced = $lastSyncedAt->copy()->timezone(config('mes.timezone', 'Asia/Jakarta'));
                    @endphp
                    <span class="font-semibold text-slate-700 tabular-nums">
                        {{ $localLastSynced->format('d M Y, H:i') }} WIB
                    </span>
                    <span class="text-[11px] text-slate-400">
                        ({{ $localLastSynced->diffForHumans() }})
                    </span>
                @else
                    <span class="font-semibold text-slate-400">Belum pernah disinkronkan</span>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button"
                wire:click="exportCsv"
                wire:loading.attr="disabled"
                wire:target="exportCsv"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 font-semibold text-xs sm:text-sm shadow-sm transition cursor-pointer disabled:opacity-50">
                <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span wire:loading.remove wire:target="exportCsv">Export CSV</span>
                <span wire:loading wire:target="exportCsv">Menyiapkan CSV...</span>
            </button>

            <button type="button"
                wire:click="standardizeBacklog"
                wire:loading.attr="disabled"
                wire:target="standardizeBacklog"
                wire:confirm="Yakin ingin mengeksekusi standarisasi seluruh record NG di database berdasarkan alias yang terdaftar?"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs sm:text-sm shadow-sm transition cursor-pointer disabled:opacity-50">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span wire:loading.remove wire:target="standardizeBacklog">Standarisasi Backlog DB</span>
                <span wire:loading wire:target="standardizeBacklog">Memproses...</span>
            </button>
        </div>
    </div>

    <!-- SECTION 1: UNMAPPED DEFECTS TRIAGE QUEUE -->
    @if($totalUnmappedCount > 0)
        <div class="bg-amber-50/70 border border-amber-200 rounded-xl p-5 shadow-sm space-y-3.5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-amber-200/80 pb-3">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-amber-950">
                            Triage: {{ $totalUnmappedCount }} Variasi Defect Belum Terpetakan
                        </h2>
                        <p class="text-xs text-amber-800 mt-0.5">
                            Variasi berikut ditemukan pada record produksi dan belum terhubung ke katalog standar.
                        </p>
                    </div>
                </div>
                <div class="w-full sm:w-64 shrink-0">
                    <input type="text"
                        wire:model.live.debounce.300ms="unmappedSearch"
                        placeholder="Cari variasi belum terpetakan..."
                        class="w-full text-xs font-normal px-3 py-1.5 rounded-lg border-amber-300 bg-white text-slate-900 placeholder:text-slate-400 focus:ring-amber-500 focus:border-amber-500">
                </div>
            </div>

            @if(count($unmappedList) > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 max-h-80 overflow-y-auto pr-1">
                    @foreach($unmappedList as $item)
                        <div wire:key="unmapped-{{ md5((string) $item['raw_name']) }}"
                            class="bg-white p-3.5 rounded-lg border border-amber-200 shadow-sm flex flex-col justify-between gap-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="font-bold text-xs sm:text-sm text-slate-900 uppercase tracking-wide break-words block">
                                        {{ $item['raw_name'] }}
                                    </span>
                                    <span class="block text-[11px] font-semibold text-slate-500 mt-0.5 tabular-nums">
                                        {{ number_format($item['count']) }} record di DB
                                    </span>
                                </div>
                                <button type="button"
                                    wire:click="promoteUnmappedToCatalog({{ \Illuminate\Support\Js::from($item['raw_name']) }})"
                                    wire:confirm="Promosikan '{{ $item['raw_name'] }}' menjadi defect standar baru?"
                                    class="inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1 rounded-md bg-amber-100 text-amber-900 hover:bg-amber-200 transition cursor-pointer shrink-0">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                    </svg>
                                    <span>Standar Baru</span>
                                </button>
                            </div>

                            <!-- 1-Click Assign Dropdown -->
                            <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
                                <label class="text-[11px] font-semibold text-slate-500 shrink-0">Petakan:</label>
                                <select
                                    data-raw-name="{{ $item['raw_name'] }}"
                                    x-on:change="if ($el.value) { $wire.assignUnmappedToCatalog($el.dataset.rawName, $el.value); $el.value = ''; }"
                                    class="w-full text-xs font-normal py-1 px-2 rounded-md border-slate-300 bg-slate-50 focus:bg-white focus:ring-blue-500 focus:border-blue-500 cursor-pointer">
                                    <option value="">-- Pilih Defect Standar --</option>
                                    @foreach($allCatalogs as $cat)
                                        <option wire:key="unmapped-target-{{ $cat->id }}" value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-white/80 border border-amber-200 rounded-lg py-4 px-3 text-center text-xs text-amber-900">
                    Tidak ada variasi belum terpetakan yang cocok dengan kata kunci "{{ $unmappedSearch }}".
                </div>
            @endif
        </div>
    @endif

    <!-- SECTION 2: CANONICAL DEFECT CATALOG & ALIASES -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">

        <!-- Controls Bar -->
        <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/60 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <!-- Search -->
                <div class="relative w-full lg:w-80">
                    <input type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari defect standar, deskripsi, atau alias..."
                        class="w-full text-xs sm:text-sm font-normal pl-9 pr-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-900 placeholder:text-slate-400 focus:ring-blue-500 focus:border-blue-500">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>

                <!-- Quick Add Catalog Form -->
                <form wire:submit.prevent="createCatalog" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full lg:w-auto">
                    <input type="text"
                        wire:model="newCatalogName"
                        placeholder="Nama Defect Baru (mis. DENTED)"
                        class="text-xs sm:text-sm uppercase font-normal px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-900 placeholder:text-slate-400 placeholder:normal-case focus:ring-blue-500 focus:border-blue-500 sm:w-56">
                    <input type="text"
                        wire:model="newCatalogDescription"
                        placeholder="Deskripsi singkat (opsional)"
                        class="text-xs sm:text-sm font-normal px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-900 placeholder:text-slate-400 focus:ring-blue-500 focus:border-blue-500 sm:w-64">
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs sm:text-sm rounded-lg shadow-sm transition cursor-pointer shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Tambah Katalog</span>
                    </button>
                </form>
            </div>

            @error('newCatalogName')
                <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
            @enderror
            @error('newCatalogDescription')
                <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Catalogs & Aliases Table -->
        <div class="overflow-x-auto">
            <table class="w-full lg:table-fixed text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-slate-600 uppercase text-[11px] font-semibold tracking-wider">
                        <th class="py-3 px-3 w-[10%] text-center">Status</th>
                        <th class="py-3 px-3 w-[22%]">Nama Standar</th>
                        <th class="py-3 px-3 w-[40%]">Alias / Variasi Penulisan</th>
                        <th class="py-3 px-3 w-[10%] text-center">Record DB</th>
                        <th class="py-3 px-3 w-[18%] text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($catalogs as $cat)
                        <tr wire:key="catalog-row-{{ $cat->id }}" class="hover:bg-slate-50/80 transition">
                            <!-- Status -->
                            <td class="py-3 px-3 text-center align-top">
                                <button type="button"
                                    wire:click="toggleCatalogActive({{ $cat->id }})"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded text-[11px] font-semibold border cursor-pointer transition
                                    {{ $cat->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}">
                                    {{ $cat->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </td>

                            <!-- Canonical Name & Desc -->
                            <td class="py-3 px-3 align-top break-words">
                                <span class="font-bold text-slate-900 block tracking-wide">
                                    {{ $cat->name }}
                                </span>
                                @if($cat->description)
                                    <span class="text-xs text-slate-500 font-normal block mt-0.5 leading-snug">
                                        {{ $cat->description }}
                                    </span>
                                @endif
                            </td>

                            <!-- Aliases Chips -->
                            <td class="py-3 px-3 align-top">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @forelse($cat->aliases as $alias)
                                        <span wire:key="alias-chip-{{ $alias->id }}"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-semibold bg-slate-100 text-slate-800 border border-slate-200 max-w-full">
                                            <span class="break-all">{{ $alias->alias }}</span>
                                            <button type="button"
                                                wire:click="removeAlias({{ $alias->id }})"
                                                wire:confirm="Hapus alias '{{ $alias->alias }}'?"
                                                class="text-slate-400 hover:text-rose-600 transition font-semibold ml-0.5 text-xs leading-none cursor-pointer"
                                                title="Hapus alias">&times;</button>
                                        </span>
                                    @empty
                                        <span class="text-xs text-slate-400">Belum ada alias</span>
                                    @endforelse

                                    <button type="button"
                                        wire:click="openAddAliasModal({{ $cat->id }})"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 transition cursor-pointer">
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                        </svg>
                                        <span>Alias</span>
                                    </button>
                                </div>
                            </td>

                            <!-- Record Count in DB -->
                            <td class="py-3 px-3 text-center align-top tabular-nums">
                                <span class="font-semibold text-xs {{ ($recordCounts[$cat->name] ?? 0) > 0 ? 'text-slate-800' : 'text-slate-300' }}">
                                    {{ number_format($recordCounts[$cat->name] ?? 0) }}
                                </span>
                            </td>

                            <!-- Actions -->
                            <td class="py-3 px-3 text-right align-top">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <button type="button"
                                        wire:click="openCombineModal({{ $cat->id }})"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 transition cursor-pointer"
                                        title="Gabungkan katalog ini dan aliasnya ke katalog lain">
                                        <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                        </svg>
                                        <span>Gabung</span>
                                    </button>
                                    <button type="button"
                                        wire:click="deleteCatalog({{ $cat->id }})"
                                        wire:confirm="Yakin ingin menghapus defect '{{ $cat->name }}'? Seluruh alias di bawahnya juga akan terhapus."
                                        class="px-2 py-1 rounded-md text-xs font-semibold text-rose-600 hover:text-rose-700 hover:bg-rose-50 transition cursor-pointer">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400 text-xs sm:text-sm font-medium">
                                Tidak ada data katalog defect yang cocok dengan pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($catalogs->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50/50">
                {{ $catalogs->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL: ADD ALIAS -->
    @if($selectedCatalogForAlias)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4"
            @keydown.escape.window="$wire.closeAddAliasModal()">
            <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6 space-y-4 border border-slate-200"
                @click.away="$wire.closeAddAliasModal()">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                    <h3 class="text-base font-bold text-slate-900">
                        Tambah Alias untuk "{{ $selectedCatalogForAlias->name }}"
                    </h3>
                    <button type="button" wire:click="closeAddAliasModal" aria-label="Tutup modal"
                        class="text-slate-400 hover:text-slate-600 font-semibold text-lg leading-none cursor-pointer">&times;</button>
                </div>

                <form wire:submit.prevent="addAlias" class="space-y-4">
                    <div>
                        <label for="newAliasInput" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                            Nama Alias / Variasi Penulisan
                        </label>
                        <input id="newAliasInput" type="text"
                            wire:model="newAliasInput"
                            placeholder="Contoh: SCRATH, AMPLASAN, SAGING"
                            class="w-full text-xs sm:text-sm uppercase font-normal py-2 px-3 rounded-lg border border-slate-300 text-slate-900 placeholder:text-slate-400 placeholder:normal-case focus:ring-blue-500 focus:border-blue-500">
                        @error('newAliasInput')
                            <p class="text-xs font-semibold text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <p class="text-xs text-slate-500 leading-relaxed">
                        Saat operator menginput variasi ini, sistem otomatis menstandarisasikannya menjadi "{{ $selectedCatalogForAlias->name }}".
                    </p>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" wire:click="closeAddAliasModal"
                            class="px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-100 border border-slate-200 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            wire:loading.attr="disabled"
                            wire:target="addAlias"
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-lg shadow-sm transition cursor-pointer disabled:opacity-50">
                            Simpan Alias
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL: COMBINE CATALOG -->
    @if($combineSourceCatalog || $combineCompletedSummary)
        @php
            $combineModalKey = $combineSourceCatalog?->id ?? ($combineCompletedSummary['sourceId'] ?? 'none');
            $sourceLabel = $combineSourceCatalog?->name ?? ($combineCompletedSummary['sourceName'] ?? '');
            $sourceIsActive = $combineSourceCatalog
                ? (bool) $combineSourceCatalog->is_active
                : (bool) ($combineCompletedSummary['sourceIsActive'] ?? true);
            $sourceAliasCount = $combineSourceCatalog
                ? $combineSourceCatalog->aliases->count()
                : (int) ($combineCompletedSummary['sourceAliasCount'] ?? 0);
            $sourceRecordCount = $combineSourceCatalog
                ? $combineSourceRecordCount
                : (int) ($combineCompletedSummary['sourceRecordCount'] ?? 0);

            $combineSteps = [
                1 => ['prefix' => 'Memindahkan seluruh alias dari ', 'highlight' => $sourceLabel, 'suffix' => ' ke katalog tujuan'],
                2 => ['prefix' => 'Mendaftarkan ', 'highlight' => $sourceLabel, 'suffix' => ' sebagai alias di katalog tujuan'],
                3 => ['prefix' => 'Memperbarui record NG historis ke nama katalog tujuan', 'highlight' => '', 'suffix' => ''],
                4 => ['prefix' => 'Menghapus katalog asal ', 'highlight' => $sourceLabel, 'suffix' => ''],
            ];
        @endphp

        <div wire:key="combine-modal-{{ $combineModalKey }}"
            x-data="{
                phase: 'idle',
                step: 0,
                sleep(ms) {
                    return new Promise((resolve) => setTimeout(resolve, ms));
                },
                async startCombine() {
                    if (this.phase !== 'idle') {
                        return;
                    }
                    if (!this.$wire.combineTargetId) {
                        await this.$wire.combineCatalogs(true);
                        return;
                    }

                    this.phase = 'running';
                    this.step = 1;
                    await this.sleep(280);

                    this.step = 2;
                    await this.sleep(280);

                    this.step = 3;
                    const [ok] = await Promise.all([
                        this.$wire.combineCatalogs(true),
                        this.sleep(320),
                    ]);

                    if (ok !== true) {
                        this.phase = 'idle';
                        this.step = 0;
                        return;
                    }

                    this.step = 4;
                    await this.sleep(280);

                    this.phase = 'done';
                    this.step = 5;
                    await this.sleep(450);

                    await this.$wire.closeCombineModal();
                }
            }"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4"
            @keydown.escape.window="if (phase === 'idle') { $wire.closeCombineModal(); }">
            <div class="bg-white rounded-xl shadow-xl max-w-lg w-full p-6 space-y-4 border border-slate-200"
                @click.away="if (phase === 'idle') { $wire.closeCombineModal(); }">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                    <h3 class="text-base font-bold text-slate-900">
                        Gabungkan Katalog Defect
                    </h3>
                    <button type="button"
                        @click="if (phase === 'idle') { $wire.closeCombineModal(); }"
                        :disabled="phase !== 'idle'"
                        aria-label="Tutup modal"
                        class="text-slate-400 hover:text-slate-600 font-semibold text-lg leading-none cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">&times;</button>
                </div>

                <div class="bg-slate-50 border border-slate-200 rounded-lg p-3.5 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Katalog Asal (Akan Dihapus)</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold border
                            {{ $sourceIsActive ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                            {{ $sourceIsActive ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="text-sm font-bold text-slate-900">{{ $sourceLabel }}</div>
                    <div class="text-xs text-slate-600">
                        {{ $sourceAliasCount }} alias terdaftar &middot; {{ number_format($sourceRecordCount) }} record NG di database
                    </div>
                </div>

                <form @submit.prevent="startCombine()" class="space-y-4">
                    <div>
                        <label for="combineTargetId" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                            Gabungkan Ke Katalog Tujuan
                        </label>
                        @if($combineCompletedSummary)
                            <div class="w-full text-xs sm:text-sm font-semibold py-2 px-3 rounded-lg border border-emerald-300 bg-emerald-50 text-emerald-900">
                                {{ $combineCompletedSummary['targetName'] }}
                            </div>
                        @else
                            <select id="combineTargetId"
                                wire:model="combineTargetId"
                                :disabled="phase !== 'idle'"
                                class="w-full text-xs sm:text-sm font-normal py-2 px-3 rounded-lg border border-slate-300 bg-white text-slate-900 focus:ring-blue-500 focus:border-blue-500 disabled:bg-slate-100 disabled:text-slate-500">
                                <option value="">-- Pilih Katalog Tujuan --</option>
                                @foreach($combineTargetOptions as $targetOption)
                                    <option wire:key="combine-target-{{ $targetOption->id }}" value="{{ $targetOption->id }}">
                                        {{ $targetOption->name }}{{ $targetOption->is_active ? '' : ' [Nonaktif]' }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                        @error('combineTargetId')
                            <p class="text-xs font-semibold text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                        @error('combineSourceId')
                            <p class="text-xs font-semibold text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="rounded-lg border p-3.5 text-xs space-y-2 transition-colors duration-200"
                        :class="phase === 'done' ? 'bg-emerald-50/80 border-emerald-200 text-emerald-900' : 'bg-blue-50/70 border-blue-200 text-blue-900'">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-semibold">Dampak penggabungan:</p>
                            <span x-show="phase === 'running'" x-cloak class="text-[11px] font-semibold text-blue-700">
                                Memproses...
                            </span>
                            <span x-show="phase === 'done'" x-cloak class="text-[11px] font-semibold text-emerald-700">
                                Selesai
                            </span>
                        </div>

                        <ul class="space-y-2">
                            @foreach($combineSteps as $stepIdx => $stepInfo)
                                <li class="flex items-start gap-2.5 transition-opacity duration-200"
                                    :class="phase === 'running' && step < {{ $stepIdx }} ? 'opacity-50' : 'opacity-100'">
                                    <span class="mt-0.5 shrink-0 w-4 h-4 flex items-center justify-center">
                                        <!-- Completed check -->
                                        <svg x-show="phase === 'done' || step > {{ $stepIdx }}" x-cloak
                                            class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <!-- Active spinner -->
                                        <svg x-show="phase === 'running' && step === {{ $stepIdx }}" x-cloak
                                            class="w-4 h-4 text-blue-600 animate-spin" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                                        </svg>
                                        <!-- Pending dot -->
                                        <span x-show="phase === 'idle' || (phase === 'running' && step < {{ $stepIdx }})"
                                            class="w-2 h-2 rounded-full border border-blue-400 bg-white"></span>
                                    </span>
                                    <span class="leading-relaxed transition-colors duration-200"
                                        :class="(phase === 'done' || step > {{ $stepIdx }}) ? 'text-emerald-900 font-medium' : ((phase === 'running' && step === {{ $stepIdx }}) ? 'text-blue-950 font-semibold' : 'text-blue-800')">
                                        {{ $stepInfo['prefix'] }}@if($stepInfo['highlight'] !== '')<strong class="font-semibold">{{ $stepInfo['highlight'] }}</strong>@endif{{ $stepInfo['suffix'] }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>

                        <p x-show="phase === 'done'" x-cloak class="pt-1 border-t border-emerald-200 text-[11px] font-semibold text-emerald-800">
                            Semua tahapan selesai. Menutup dialog...
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button"
                            @click="if (phase === 'idle') { $wire.closeCombineModal(); }"
                            :disabled="phase !== 'idle'"
                            class="px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-100 border border-slate-200 transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            Batal
                        </button>
                        <button type="submit"
                            :disabled="phase !== 'idle'"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-lg shadow-sm transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                            <svg x-show="phase === 'running'" x-cloak class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                            </svg>
                            <span x-show="phase === 'idle'">Gabungkan Katalog</span>
                            <span x-show="phase === 'running'" x-cloak>Memproses Penggabungan...</span>
                            <span x-show="phase === 'done'" x-cloak>Selesai</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

</div>
