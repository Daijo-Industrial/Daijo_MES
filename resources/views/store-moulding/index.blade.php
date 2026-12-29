<x-app-layout>
    @php
        $tabs = ['saldo' => 'Saldo Item', 'label' => 'Saldo Label', 'penerimaan' => 'Penerimaan', 'kartu-stok' => 'Kartu Stok'];
        $requested = request()->query('tab');
        $tab = is_string($requested) && isset($tabs[$requested]) ? $requested : ($pendingOnly ? 'penerimaan' : 'saldo');
    @endphp
    <main class="mx-auto max-w-7xl space-y-5 px-4 py-6 sm:px-6">
        <header class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-slate-900 px-5 py-6 text-white sm:px-7">
            <div>
                <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Store Moulding</h1>
                <p class="mt-1 text-sm text-slate-300">Penerimaan, kesiapan GRPO, dan pergerakan stok.</p>
            </div>
            <nav aria-label="Aksi Store Moulding" class="flex flex-wrap gap-2 text-sm font-semibold">
                <a href="{{ route('mwh.master-list.index') }}" class="rounded-lg border border-slate-600 px-4 py-2 hover:bg-slate-800">Master Item</a>
                <a href="{{ route('store-moulding.create') }}" class="rounded-lg bg-white px-4 py-2 text-slate-900 hover:bg-slate-100">+ Terima Barang</a>
                <a href="{{ route('store-moulding.outgoing') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-500">Scan Bon Keluar</a>
            </nav>
        </header>
        @include('store-moulding.form-status')
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <nav aria-label="Tampilan Store Moulding" class="flex flex-wrap gap-x-2 border-b border-slate-200 px-4">
                @foreach($tabs as $key => $label)
                    <a href="{{ route('store-moulding.index', ['tab' => $key, 'search' => $search !== '' ? $search : null, 'receipt_status' => $pendingOnly ? 'pending' : null]) }}"
                        @if($tab === $key) aria-current="page" @endif
                        @class(['border-b-2 px-3 py-3 text-sm font-semibold', 'border-blue-600 text-blue-700' => $tab === $key, 'border-transparent text-slate-600 hover:text-slate-900' => $tab !== $key])>{{ $label }}</a>
                @endforeach
            </nav>
            @if($tab !== 'penerimaan')
                <form class="flex flex-wrap items-center gap-2 p-4">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    @if($pendingOnly)<input type="hidden" name="receipt_status" value="pending">@endif
                    <input type="search" name="search" aria-label="Cari kode item" value="{{ $search }}" maxlength="100" placeholder="Cari kode item" class="rounded-lg border-slate-300 text-sm">
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Cari</button>
                    @if($search !== '')<a class="px-2 py-2 text-sm font-semibold text-blue-700" href="{{ route('store-moulding.index', ['tab' => $tab]) }}">Reset</a>@endif
                </form>
            @endif
        </div>

        @if($tab === 'saldo')
        <section class="overflow-x-auto rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h2 class="mb-3 font-bold">Saldo per Item dan Lokasi</h2>
            <table class="w-full text-left text-sm [&_td]:px-3 [&_td]:py-3 [&_th]:px-3 [&_th]:py-2.5">
                <thead class="bg-slate-50 text-xs font-semibold text-slate-700"><tr><th>Item</th><th>Lokasi</th><th>Saldo Fisik</th><th>Siap Keluar</th><th>Menunggu GRPO</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($balances as $row)
                        <tr><td>{{ $row->item_code }}</td><td>{{ $row->location }}</td><td>{{ $row->physical / 1000 }} {{ $row->uom }}</td><td class="font-semibold text-emerald-800">{{ $row->ready / 1000 }} {{ $row->uom }}</td><td class="font-semibold text-amber-800">{{ ($row->physical - $row->ready) / 1000 }} {{ $row->uom }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="text-slate-600">Tidak ada saldo yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $balances->appends('tab', 'saldo')->links() }}
        </section>
        @endif

        @if($tab === 'label')
        <section class="overflow-x-auto rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h2 class="mb-3 font-bold">Saldo per Label</h2>
            <table class="w-full text-left text-sm [&_td]:px-3 [&_td]:py-3 [&_th]:px-3 [&_th]:py-2.5">
                <thead class="bg-slate-50 text-xs font-semibold text-slate-700"><tr><th>Item</th><th>Label / Penerimaan</th><th>Lokasi</th><th>Saldo Fisik</th><th>Siap Keluar</th><th>GRPO</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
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
            {{ $stock->appends('tab', 'label')->links() }}
        </section>
        @endif

        @if($tab === 'penerimaan')
        <section class="overflow-x-auto rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-bold">Riwayat Penerimaan</h2>
                <a class="text-sm font-semibold text-blue-700 underline"
                    href="{{ route('store-moulding.index', array_filter(['tab' => 'penerimaan', 'search' => $search, 'receipt_status' => $pendingOnly ? null : 'pending'])) }}">
                    {{ $pendingOnly ? 'Semua Penerimaan' : 'Lihat GRPO Pending' }}
                </a>
            </div>
            <table class="w-full text-left text-sm [&_td]:px-3 [&_td]:py-3 [&_th]:px-3 [&_th]:py-2.5">
                <thead class="bg-slate-50 text-xs font-semibold text-slate-700"><tr><th>Penerimaan</th><th>Tanggal</th><th>Surat Jalan</th><th>Supplier</th><th>Diterima Oleh</th><th>No. GRPO</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($receipts as $receipt)
                        <tr><td><a class="text-blue-700 underline" href="{{ route('store-moulding.receipt', $receipt->id) }}">IN-{{ $receipt->id }}</a></td><td>{{ $receipt->arrival_date }}</td><td>{{ $receipt->delivery_note }}</td><td>{{ $receipt->supplier }}</td><td>{{ $receipt->received_by }}</td><td><span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-slate-100 text-slate-700' => !$receipt->confirmed_at, 'bg-amber-100 text-amber-900' => $receipt->confirmed_at && blank($receipt->grpo_number), 'bg-emerald-100 text-emerald-800' => filled($receipt->grpo_number)])>{{ $receipt->confirmed_at ? ($receipt->grpo_number ?? 'Pending') : 'Draft' }}</span></td></tr>
                    @empty
                        <tr><td colspan="6" class="text-slate-600">Belum ada penerimaan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $receipts->appends('tab', 'penerimaan')->links() }}
        </section>
        @endif

        @if($tab === 'kartu-stok')
        <section class="overflow-x-auto rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h2 class="mb-3 font-bold">Kartu Stok</h2>
            <table class="w-full text-left text-sm [&_td]:px-3 [&_td]:py-3 [&_th]:px-3 [&_th]:py-2.5">
                <thead class="bg-slate-50 text-xs font-semibold text-slate-700"><tr><th>Waktu WIB</th><th>Dokumen</th><th>Item / Penerimaan</th><th>Qty / Saldo</th><th>Tujuan</th><th>Supplier / Penerima / Pengembali</th><th>Petugas</th><th>Aksi</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($moves as $row)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($row->created_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                            <td><span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-amber-100 text-amber-900' => $row->type === 'OUT', 'bg-emerald-100 text-emerald-800' => $row->type === 'IN', 'bg-blue-100 text-blue-800' => $row->type === 'RETURN'])>{{ $row->type }}-{{ $row->document_id }}</span> @if($row->outgoing_id)<a class="block text-xs text-blue-700 underline" href="{{ route('store-moulding.return-form', $row->outgoing_id) }}">Referensi Bon Keluar</a>@endif</td>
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
            {{ $moves->appends('tab', 'kartu-stok')->links() }}
        </section>
        @endif
    </main>
</x-app-layout>
