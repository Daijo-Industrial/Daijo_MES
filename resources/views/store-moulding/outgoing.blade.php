<x-app-layout>
    <main class="mx-auto max-w-5xl space-y-4 px-4 py-6">
        <a href="{{ route('store-moulding.index') }}" class="text-sm font-semibold text-blue-700">← Store Moulding</a>
        <h1 class="text-2xl font-bold">Scan Bon Keluar</h1>
        @include('store-moulding.form-status')
        <form method="POST" action="{{ route('store-moulding.issue') }}" class="space-y-4" x-data="{
            rows: @js(array_values(old('lines', [[]]))),
            add() { this.rows.push({}); },
            async check(row) {
                const scanned = (row.label || '').trim();
                row.info = null; row.message = '';
                if (!scanned) return;
                try {
                    const response = await fetch(@js(route('store-moulding.lookup')) + '?label=' + encodeURIComponent(scanned), {headers:{Accept:'application/json'}});
                    if (!response.ok) throw new Error(response.status === 404 ? 'QR Store Moulding tidak ditemukan.' : 'Gagal memeriksa label. Coba lagi.');
                    const info = await response.json();
                    if (scanned !== (row.label || '').trim()) return;
                    row.info = info;
                    if (!info.grpo_number) row.message = 'No. GRPO belum diisi. Barang belum bisa dikeluarkan.';
                    else if (!Number(info.balance_qty)) row.message = 'Saldo label habis.';
                    else if (info.label_mode === 'unit') row.qty = 1;
                } catch (error) {
                    if (scanned === (row.label || '').trim()) row.message = error.message;
                }
            }
        }">
            @csrf
            <input type="hidden" name="request_key" value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">
            <div class="grid gap-3 rounded-xl border bg-white p-4 sm:grid-cols-2">
                <label class="grid gap-1 text-sm">Mesin / Work Order / Tujuan<input name="destination" value="{{ old('destination') }}" required maxlength="120" class="rounded-lg border-slate-300"></label>
                <label class="grid gap-1 text-sm">Penerima<input name="recipient" value="{{ old('recipient') }}" required maxlength="120" class="rounded-lg border-slate-300"></label>
            </div>
            <template x-for="(row, index) in rows">
                <section class="space-y-2 rounded-xl border bg-white p-4">
                    <div class="flex flex-wrap items-end gap-2">
                        <label class="grid flex-1 gap-1 text-sm">Scan QR Store Moulding
                            <input :name="'lines['+index+'][label]'" x-model="row.label" @input="row.info = null; row.message = ''" @keydown.enter.prevent="check(row)" autocomplete="off" maxlength="39" required class="rounded-lg border-slate-300">
                        </label>
                        <button type="button" @click="check(row)" class="rounded-lg border px-3 py-2 text-sm font-semibold">Cek Label</button>
                        <label class="grid gap-1 text-sm">Qty Keluar<input type="number" min="0.001" step="0.001" :name="'lines['+index+'][qty]'" x-model="row.qty" required class="w-32 rounded-lg border-slate-300"></label>
                        <button type="button" x-show="rows.length > 1" @click="rows.splice(index, 1)" class="px-2 py-2 text-sm font-semibold text-red-700">Hapus</button>
                    </div>
                    <p class="text-sm" x-show="row.info" x-text="row.info ? row.info.item_code + ' · ' + (row.info.item_name || '') + ' · ' + row.info.location + ' · Saldo ' + row.info.balance_qty / 1000 + ' ' + row.info.uom + ' · GRPO ' + (row.info.grpo_number || 'Pending') : ''"></p>
                    <p role="status" class="text-sm font-semibold text-red-700" x-show="row.message" x-text="row.message"></p>
                </section>
            </template>
            <div class="flex flex-wrap justify-between gap-2">
                <button type="button" @click="add()" :disabled="rows.length >= 100" class="rounded-lg border bg-white px-4 py-2 text-sm font-semibold">Tambah Label</button>
                <button class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">Konfirmasi Bon Keluar</button>
            </div>
        </form>
    </main>
</x-app-layout>
