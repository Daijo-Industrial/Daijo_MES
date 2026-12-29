<x-app-layout>
    @include('store-moulding.styles')
    @php
        $tabs = ['saldo' => 'Saldo Item', 'label' => 'Saldo Label', 'penerimaan' => 'Penerimaan', 'kartu-stok' => 'Kartu Stok'];
        $requested = request()->query('tab');
        $tab = is_string($requested) && isset($tabs[$requested]) ? $requested : ($pendingOnly ? 'penerimaan' : 'saldo');
    @endphp
    <main class="mould-store mx-auto max-w-7xl space-y-5 px-4 py-6 sm:px-6">
        <header class="ms-head flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Store Moulding</h1>
                <p class="mt-1 text-sm text-slate-300">Pantau saldo dan buka penerimaan untuk melengkapi GRPO.</p>
            </div>
            <nav aria-label="Aksi Store Moulding" class="flex flex-wrap gap-2 text-sm font-semibold">
                <a href="{{ route('mwh.master-list.index') }}" class="ms-btn ms-light">Master Item</a>
                <a href="{{ route('store-moulding.create') }}" class="ms-btn ms-primary">+ Terima Barang</a>
                <a href="{{ route('store-moulding.outgoing') }}" class="ms-btn ms-blue"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 8V3h5m8 0h5v5M3 16v5h5m8 0h5v-5M2 12h20"/></svg>Scan Bon Keluar</a>
            </nav>
        </header>
        @include('store-moulding.form-status')
        @php
            $totals = ['saldo' => $balances->total(), 'label' => $stock->total(), 'penerimaan' => $receipts->total(), 'kartu-stok' => $moves->total()];
            $units = ['saldo' => 'item / lokasi', 'label' => 'label', 'penerimaan' => 'dokumen', 'kartu-stok' => 'mutasi'];
            $icons = [
                'saldo' => 'M3 7l9-5 9 5v10l-9 5-9-5z M3 7l9 5 9-5 M12 12v10 M7.5 4.5l9 5',
                'label' => 'M3 3h9l10 10-9 9L3 12z M8 8h.1',
                'penerimaan' => 'M4 14v6h16v-6 M12 3v12 M7 10l5 5 5-5',
                'kartu-stok' => 'M4 3h16v18H4z M8 8h8 M8 12h8 M8 16h4',
            ];
        @endphp
        <nav aria-label="Tampilan Store Moulding" class="ms-tabs">
            @foreach($tabs as $key => $label)
                <a href="{{ route('store-moulding.index', ['tab' => $key, 'search' => $search !== '' ? $search : null, 'receipt_status' => $pendingOnly ? 'pending' : null]) }}"
                   @if($tab === $key) aria-current="page" @endif>
                    <span>{{ $key === 'penerimaan' && $pendingOnly ? 'GRPO Pending' : $label }}</span>
                    <strong>{{ number_format($totals[$key], 0, ',', '.') }} <small class="text-xs font-normal">{{ $units[$key] }}</small></strong>
                    <svg viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" fill="none" aria-hidden="true"><path d="{{ $icons[$key] }}"/></svg>
                </a>
            @endforeach
        </nav>
        <section class="ms-panel">
            <div class="ms-tools">
                <h2>{{ ['saldo' => 'Saldo per Item dan Lokasi', 'label' => 'Saldo per Label', 'penerimaan' => 'Riwayat Penerimaan', 'kartu-stok' => 'Kartu Stok'][$tab] }}</h2>
                @if($tab !== 'penerimaan')
                <form class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    @if($pendingOnly)<input type="hidden" name="receipt_status" value="pending">@endif
                    <input type="search" name="search" aria-label="Cari kode item" value="{{ $search }}" maxlength="100" placeholder="Cari kode item" class="rounded-lg border-slate-300 text-sm">
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Cari</button>
                    @if($search !== '')<a class="px-2 py-2 text-sm font-semibold text-blue-700" href="{{ route('store-moulding.index', ['tab' => $tab]) }}">Reset</a>@endif
                </form>
                @else
                <a class="text-sm font-semibold text-blue-700 underline"
                    href="{{ route('store-moulding.index', array_filter(['tab' => 'penerimaan', 'search' => $search, 'receipt_status' => $pendingOnly ? null : 'pending'])) }}">
                    {{ $pendingOnly ? 'Semua Penerimaan' : 'Lihat GRPO Pending' }}
                </a>
                @endif
            </div>
            <div class="ms-scroll">
        @if($tab === 'saldo')
            <table class="ms-balance w-full text-left text-sm [&_td]:px-3 [&_td]:py-3 [&_th]:px-3 [&_th]:py-2.5">
                <thead class="bg-slate-50 text-xs font-semibold text-slate-700"><tr><th>Item</th><th>Lokasi</th><th>Saldo Fisik</th><th>Siap Keluar</th><th>Menunggu GRPO</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($balances as $row)
                        <tr><td><a class="text-blue-700 hover:underline" href="{{ route('store-moulding.index', ['tab' => 'label', 'search' => $row->item_code]) }}">{{ $row->item_code }}</a></td><td>{{ $row->location }}</td><td>{{ $row->physical / 1000 }} {{ $row->uom }}</td><td class="font-semibold text-emerald-800">{{ $row->ready / 1000 }} {{ $row->uom }}</td><td class="font-semibold text-amber-800">{{ ($row->physical - $row->ready) / 1000 }} {{ $row->uom }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="text-slate-600">Tidak ada saldo yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>

        @elseif($tab === 'label')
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

        @elseif($tab === 'penerimaan')
            <table class="w-full text-left text-sm [&_td]:px-3 [&_td]:py-3 [&_th]:px-3 [&_th]:py-2.5">
                <thead class="bg-slate-50 text-xs font-semibold text-slate-700"><tr><th>Penerimaan</th><th>Tanggal</th><th>Surat Jalan</th><th>Supplier</th><th>Diterima Oleh</th><th>No. GRPO</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($receipts as $receipt)
                        <tr><td><a class="text-blue-700 underline" href="{{ route('store-moulding.receipt', $receipt->id) }}">IN-{{ $receipt->id }}</a></td><td>{{ $receipt->arrival_date }}</td><td>{{ $receipt->delivery_note }}</td><td>{{ $receipt->supplier }}</td><td>{{ $receipt->received_by }}</td><td><span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-slate-100 text-slate-700' => !$receipt->confirmed_at, 'bg-amber-100 text-amber-900' => $receipt->confirmed_at && blank($receipt->grpo_number), 'bg-emerald-100 text-emerald-800' => filled($receipt->grpo_number)])>{{ $receipt->confirmed_at ? ($receipt->grpo_number ?? 'Pending') : 'Draft' }}</span>
                            @if(blank($receipt->grpo_number))
                                <a class="ml-2 text-sm font-semibold text-blue-700" href="{{ route('store-moulding.receipt', $receipt->id) }}">{{ $receipt->confirmed_at ? 'Isi GRPO' : 'Buka draft' }} →</a>
                            @endif
                        </td></tr>
                    @empty
                        <tr><td colspan="6" class="text-slate-600">Belum ada penerimaan.</td></tr>
                    @endforelse
                </tbody>
            </table>

        @elseif($tab === 'kartu-stok')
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

        @endif
            </div>
            {{ ['saldo' => $balances, 'label' => $stock, 'penerimaan' => $receipts, 'kartu-stok' => $moves][$tab]->appends('tab', $tab)->links() }}
        </section>
    </main>
</x-app-layout>
