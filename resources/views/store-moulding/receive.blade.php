<x-app-layout>
    @include('store-moulding.styles')
    <main class="mould-store mx-auto max-w-6xl space-y-4 px-4 py-6">
        <header class="ms-head">
            <a href="{{ route('store-moulding.index') }}" class="ms-back">← Store Moulding</a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight">Penerimaan Barang Moulding</h1>
            <p class="mt-1 text-sm text-slate-300">Setelah konfirmasi, label bisa langsung dicetak. Isi GRPO di detail penerimaan sebelum barang keluar.</p>
        </header>
        @include('store-moulding.form-status')
        <form method="POST" action="{{ route('store-moulding.receive') }}" class="space-y-4" x-data="{
            rows: @js(array_values(old('packages', $lines))),
            add() { this.rows.push({ label_mode: 'package' }); },
            async find(row) {
                const term = (row.item_code || '').trim();
                if (term.length < 2) { row.results = []; return; }
                try {
                    const response = await fetch(@js(route('store-moulding.items')) + '?q=' + encodeURIComponent(term), {headers:{Accept:'application/json'}});
                    if (!response.ok) throw new Error();
                    const results = await response.json();
                    if (term === (row.item_code || '').trim()) row.results = results;
                } catch { row.results = []; }
            }
        }">
            @csrf
            <input type="hidden" name="request_key" value="{{ old('request_key', $draft?->request_key ?? (string) \Illuminate\Support\Str::uuid()) }}">
            <div class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 sm:grid-cols-3">
                <h2 class="font-bold sm:col-span-3">Dokumen Penerimaan</h2>
                <label class="grid gap-1 text-sm">Surat Jalan<input name="delivery_note" value="{{ old('delivery_note', $draft?->delivery_note) }}" required maxlength="80" class="rounded-lg border-slate-300"></label>
                <label class="grid gap-1 text-sm">Supplier<input name="supplier" value="{{ old('supplier', $draft?->supplier) }}" required maxlength="120" class="rounded-lg border-slate-300"></label>
                <label class="grid gap-1 text-sm">Tanggal Kedatangan<input type="date" name="arrival_date" value="{{ old('arrival_date', $draft?->arrival_date ?? now('Asia/Jakarta')->toDateString()) }}" required class="rounded-lg border-slate-300"></label>
            </div>
            <p class="text-sm text-slate-600"><strong>Rincian barang</strong> · Per unit membuat satu QR untuk setiap unit layak terima. Per kemasan membuat satu QR untuk seluruh isi kemasan.</p>
            <template x-for="(row, index) in rows">
                <section class="ms-line space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex justify-between gap-4">
                        <h2 class="font-semibold" x-text="'Barang ' + (index + 1)"></h2>
                        <button type="button" x-show="rows.length > 1" @click="rows.splice(index, 1)" class="text-sm font-semibold text-red-700">Hapus baris</button>
                    </div>
                    <div class="ms-fields">
                        <div class="relative ms-wide">
                            <label class="grid gap-1 text-sm">Item SAP
                                <input :name="'packages['+index+'][item_code]'" x-model="row.item_code" @input="row.uom = null; row.itemName = null" @input.debounce.250ms="find(row)" @keydown.escape="row.results = []" autocomplete="off" required maxlength="100" placeholder="Cari kode atau nama item" class="rounded-lg border-slate-300">
                            </label>
                            <div x-show="row.results && row.results.length" @click.outside="row.results = []" class="absolute z-10 max-h-56 w-full overflow-auto rounded-lg border bg-white shadow-lg">
                                <template x-for="item in row.results || []" :key="item.item_code">
                                    <button type="button" @click="row.item_code = item.item_code; row.itemName = item.item_description; row.uom = item.purchasing_uom; row.results = []" class="block w-full border-b px-3 py-2 text-left text-xs hover:bg-blue-50">
                                        <strong x-text="item.item_code"></strong> <span x-text="item.item_description"></span>
                                        <span class="block text-slate-600" x-text="[item.item_group, item.purchasing_uom].filter(Boolean).join(' · ')"></span>
                                    </button>
                                </template>
                            </div>
                            <p x-text="row.itemName" class="text-xs text-slate-600"></p>

                        </div>
                        <label class="grid gap-1 text-sm">No. PO SAP<input :name="'packages['+index+'][po_number]'" x-model="row.po_number" required maxlength="80" class="rounded-lg border-slate-300"></label>
                        <label class="grid gap-1 text-sm">Lokasi Simpan<input :name="'packages['+index+'][location]'" x-model="row.location" required maxlength="80" class="rounded-lg border-slate-300"></label>
                        <label class="grid gap-1 text-sm">Jenis Label<select :name="'packages['+index+'][label_mode]'" x-model="row.label_mode" class="rounded-lg border-slate-300"><option value="package">Per kemasan</option><option value="unit">Per unit</option></select><small x-show="row.label_mode === 'unit'">Jumlah bulat, maksimal 1.000 label per penerimaan</small></label>
                        <label class="grid gap-1 text-sm">Satuan (UoM)
                            <input :name="'packages['+index+'][uom]'" x-model="row.uom" maxlength="50" placeholder="Pilih item atau isi manual" class="rounded-lg border-slate-300">
                        </label>
                        <label class="grid gap-1 text-sm">Qty Surat Jalan<input type="number" min="0.001" step="0.001" :name="'packages['+index+'][document_qty]'" x-model="row.document_qty" required class="rounded-lg border-slate-300"></label>
                        <label class="grid gap-1 text-sm">Qty Layak Terima<input type="number" min="0" step="0.001" :name="'packages['+index+'][received_qty]'" x-model="row.received_qty" class="rounded-lg border-slate-300"></label>
                        <label class="grid gap-1 text-sm">Lot / Serial<input :name="'packages['+index+'][lot_number]'" x-model="row.lot_number" maxlength="80" class="rounded-lg border-slate-300"></label>
                        <label class="grid gap-1 text-sm ms-wide">Alasan Selisih / Barang Rusak<input :name="'packages['+index+'][discrepancy]'" x-model="row.discrepancy" maxlength="255" class="rounded-lg border-slate-300"></label>
                    </div>
                </section>
            </template>
            <div class="ms-panel ms-actions">
                <button type="button" @click="add()" :disabled="rows.length >= 100" class="rounded-lg border bg-white px-4 py-2 text-sm font-semibold">+ Tambah Baris</button>
                <button name="action" value="draft" class="rounded-lg border bg-white px-4 py-2 text-sm font-semibold">Simpan Draft</button>
                <button name="action" value="confirm" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Konfirmasi Penerimaan</button>
            </div>
        </form>
    </main>
</x-app-layout>
