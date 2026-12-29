<x-app-layout>
    <main class="mx-auto max-w-7xl space-y-5 px-4 py-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold">Store Moulding</h1>
            <nav aria-label="Store Moulding" class="flex flex-wrap gap-2 text-sm font-semibold">
                <a href="{{ route('mwh.master-list.index') }}" class="rounded-lg border bg-white px-4 py-2">Master Item</a>
                <a href="{{ route('store-moulding.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-white">Terima Barang</a>
                <a href="{{ route('store-moulding.outgoing') }}" class="rounded-lg bg-blue-700 px-4 py-2 text-white">Scan Bon Keluar</a>
            </nav>
        </header>
        @include('store-moulding.form-status')
        <form class="flex flex-wrap items-end gap-2 rounded-xl border bg-white p-4">
            @if($pendingOnly)<input type="hidden" name="receipt_status" value="pending">@endif
            <label class="grid gap-1 text-sm">Filter saldo dan kartu stok
                <input type="search" name="search" value="{{ $search }}" maxlength="100" placeholder="Cari kode item" class="rounded-lg border-slate-300 text-sm">
            </label>
            <button class="rounded-lg border px-3 py-2 text-sm font-semibold">Cari</button>
            @if($search !== '')<a class="px-2 py-2 text-sm text-blue-700" href="{{ route('store-moulding.index') }}">Reset</a>@endif
        </form>

        <section class="overflow-x-auto rounded-xl border bg-white p-4">
            <h2 class="mb-3 font-bold">Saldo per Item dan Lokasi</h2>
            <table class="w-full text-left text-sm [&_td]:p-2 [&_th]:p-2">
                <thead class="bg-slate-100"><tr><th>Item</th><th>Lokasi</th><th>Saldo Fisik</th><th>Siap Keluar</th><th>Menunggu GRPO</th></tr></thead>
                <tbody class="divide-y">
                    @forelse($balances as $row)
                        <tr><td>{{ $row->item_code }}</td><td>{{ $row->location }}</td><td>{{ $row->physical / 1000 }} {{ $row->uom }}</td><td>{{ $row->ready / 1000 }} {{ $row->uom }}</td><td>{{ ($row->physical - $row->ready) / 1000 }} {{ $row->uom }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="text-slate-600">Tidak ada saldo yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $balances->links() }}
        </section>

        <section class="overflow-x-auto rounded-xl border bg-white p-4">
            <h2 class="mb-3 font-bold">Saldo per Label</h2>
            <table class="w-full text-left text-sm [&_td]:p-2 [&_th]:p-2">
                <thead class="bg-slate-100"><tr><th>Item</th><th>Label / Penerimaan</th><th>Lokasi</th><th>Saldo Fisik</th><th>Siap Keluar</th><th>GRPO</th></tr></thead>
                <tbody class="divide-y">
                    @forelse($stock as $row)
                        <tr>
                            <td><strong>{{ $row->item_code }}</strong><br>{{ $row->item_name }}</td>
                            <td><a class="text-blue-700 underline" href="{{ route('store-moulding.receipt', $row->receipt_id) }}">IN-{{ $row->receipt_id }}</a><br><span class="font-mono text-xs">{{ $row->label_id }}</span></td>
                            <td>{{ $row->location }}</td><td>{{ $row->balance_qty / 1000 }} {{ $row->uom }}</td>
                            <td>{{ filled($row->grpo_number) ? $row->balance_qty / 1000 : 0 }} {{ $row->uom }}</td>
                            <td><span @class(['rounded px-2 py-1 text-xs font-semibold','bg-amber-100 text-amber-900' => blank($row->grpo_number),'bg-emerald-100 text-emerald-900' => filled($row->grpo_number)])>{{ $row->grpo_number ?? 'Pending' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-slate-600">Tidak ada saldo yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $stock->links() }}
        </section>

        <section class="overflow-x-auto rounded-xl border bg-white p-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-bold">Riwayat Penerimaan</h2>
                <a class="text-sm font-semibold text-blue-700 underline"
                    href="{{ route('store-moulding.index', array_filter(['search' => $search, 'receipt_status' => $pendingOnly ? null : 'pending'])) }}">
                    {{ $pendingOnly ? 'Semua Penerimaan' : 'Lihat GRPO Pending' }}
                </a>
            </div>
            <table class="w-full text-left text-sm [&_td]:p-2 [&_th]:p-2">
                <thead class="bg-slate-100"><tr><th>Penerimaan</th><th>Tanggal</th><th>Surat Jalan</th><th>Supplier</th><th>Diterima Oleh</th><th>No. GRPO</th></tr></thead>
                <tbody class="divide-y">
                    @forelse($receipts as $receipt)
                        <tr><td><a class="text-blue-700 underline" href="{{ route('store-moulding.receipt', $receipt->id) }}">IN-{{ $receipt->id }}</a></td><td>{{ $receipt->arrival_date }}</td><td>{{ $receipt->delivery_note }}</td><td>{{ $receipt->supplier }}</td><td>{{ $receipt->received_by }}</td><td>{{ $receipt->confirmed_at ? ($receipt->grpo_number ?? 'Pending') : 'Draft' }}</td></tr>
                    @empty
                        <tr><td colspan="6" class="text-slate-600">Belum ada penerimaan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $receipts->links() }}
        </section>

        <section class="overflow-x-auto rounded-xl border bg-white p-4">
            <h2 class="mb-3 font-bold">Kartu Stok</h2>
            <table class="w-full text-left text-sm [&_td]:p-2 [&_th]:p-2">
                <thead class="bg-slate-100"><tr><th>Waktu WIB</th><th>Dokumen</th><th>Item / Penerimaan</th><th>Qty / Saldo</th><th>Tujuan</th><th>Supplier / Penerima / Pengembali</th><th>Petugas</th><th>Aksi</th></tr></thead>
                <tbody class="divide-y">
                    @forelse($moves as $row)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($row->created_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                            <td>{{ $row->type }}-{{ $row->document_id }} @if($row->outgoing_id)<a class="block text-xs text-blue-700 underline" href="{{ route('store-moulding.return-form', $row->outgoing_id) }}">Referensi Bon Keluar</a>@endif</td>
                            <td>{{ $row->item_code }}<br><a class="text-blue-700 underline" href="{{ route('store-moulding.receipt', $row->receipt_id) }}">{{ $row->delivery_note }}</a></td>
                            <td>{{ $row->quantity / 1000 }} / {{ $row->balance_after / 1000 }} {{ $row->uom }}</td>
                            <td>{{ $row->destination }} @if($row->remark)<div class="text-xs text-slate-600">{{ $row->remark }}</div>@endif</td><td>{{ $row->recipient }}</td><td>{{ $row->recorded_by }}</td>
                            <td>@if($row->type === 'OUT')<a class="text-blue-700 underline" href="{{ route('store-moulding.return-form', $row->id) }}">Retur</a>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-slate-600">Belum ada transaksi yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $moves->links() }}
        </section>
    </main>
</x-app-layout>
