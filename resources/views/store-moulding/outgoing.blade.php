<x-app-layout>
    <main class="mx-auto max-w-5xl space-y-4 px-4 py-6">
        <header class="rounded-2xl bg-slate-900 px-5 py-5 text-white sm:px-7">
            <a href="{{ route('store-moulding.index') }}" class="text-sm font-semibold text-slate-300 hover:text-white">← Store Moulding</a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight">Scan Bon Keluar</h1>
            <p class="mt-1 text-sm text-slate-300">Scan label untuk cek saldo dan GRPO sebelum mengeluarkan barang.</p>
        </header>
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
            <div class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 sm:grid-cols-2">
                <h2 class="font-bold sm:col-span-2">Tujuan Pengeluaran</h2>
                <label class="grid gap-1 text-sm">Mesin / Work Order / Tujuan<input name="destination" value="{{ old('destination') }}" required maxlength="120" class="rounded-lg border-slate-300"></label>
                <label class="grid gap-1 text-sm">Penerima<input name="recipient" value="{{ old('recipient') }}" required maxlength="120" class="rounded-lg border-slate-300"></label>
            </div>
            <template x-for="(row, index) in rows">
                <section class="space-y-2 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex flex-wrap items-end gap-2">
                        <label class="grid flex-1 gap-1 text-sm">Scan QR Store Moulding
                            <input :name="'lines['+index+'][label]'" x-model="row.label" @input="row.info = null; row.message = ''" @keydown.enter.prevent="check(row)" autocomplete="off" maxlength="39" required placeholder="Arahkan scanner ke QR" class="rounded-lg border-blue-300 bg-blue-50 font-mono text-sm">
                        </label>
                        <button type="button" @click="check(row)" class="rounded-lg border px-3 py-2 text-sm font-semibold">Cek Label</button>
                        <label class="grid gap-1 text-sm">Qty Keluar<input type="number" min="0.001" step="0.001" :name="'lines['+index+'][qty]'" x-model="row.qty" required class="w-32 rounded-lg border-slate-300"></label>
                        <button type="button" x-show="rows.length > 1" @click="rows.splice(index, 1)" class="px-2 py-2 text-sm font-semibold text-red-700">Hapus</button>
                    </div>
                    <p class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold" x-show="row.info" x-text="row.info ? row.info.item_code + ' · ' + (row.info.item_name || '') + ' · ' + row.info.location + ' · Saldo ' + row.info.balance_qty / 1000 + ' ' + row.info.uom + ' · GRPO ' + (row.info.grpo_number || 'Pending') : ''"></p>
                    <p role="status" class="rounded-lg bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-900" x-show="row.message" x-text="row.message"></p>
                </section>
            </template>
            <div class="flex flex-wrap justify-between gap-2">
                <button type="button" @click="add()" :disabled="rows.length >= 100" class="rounded-lg border bg-white px-4 py-2 text-sm font-semibold">Tambah Label</button>
                <button class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">Konfirmasi Bon Keluar</button>
            </div>
        </form>
    </main>
</x-app-layout>
