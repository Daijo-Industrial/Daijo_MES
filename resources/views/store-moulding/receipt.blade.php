<x-app-layout>
    @include('store-moulding.styles')
    <main class="mould-store mx-auto max-w-6xl space-y-4 px-4 py-6">
        <header class="ms-head flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('store-moulding.index', ['tab' => 'penerimaan']) }}" class="ms-back">← Riwayat Penerimaan</a>
                <h1 class="mt-2 text-2xl font-bold tracking-tight">Penerimaan IN-{{ $header->id }}</h1>
            </div>
            @if(!$header->confirmed_at)
                <a href="{{ route('store-moulding.create', ['draft' => $header->id]) }}" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">Lanjutkan Penerimaan</a>
            @elseif($packages->contains(fn ($package) => $package->received_qty > 0))
                <a target="_blank" rel="noopener" href="{{ route('store-moulding.labels', $header->id) }}" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">Cetak Semua Label</a>
            @endif
        </header>
        @include('store-moulding.form-status')
        <dl class="ms-panel ms-info">
            <div><dt>Surat Jalan</dt><dd>{{ $header->delivery_note }}</dd></div>
            <div><dt>Supplier</dt><dd>{{ $header->supplier }}</dd></div>
            <div><dt>Tanggal Kedatangan</dt><dd>{{ $header->arrival_date }}</dd></div>
            <div><dt>Diterima oleh</dt><dd>{{ $header->received_by }}</dd></div>
        </dl>
        <section @class(['rounded-2xl border p-4 sm:p-5', 'border-amber-200 bg-amber-50' => $header->confirmed_at && blank($header->grpo_number), 'border-emerald-200 bg-emerald-50' => filled($header->grpo_number), 'border-slate-200 bg-white' => !$header->confirmed_at])>
            @if(!$header->confirmed_at)
                <p class="font-semibold text-slate-700">Draft surat jalan · Menunggu konfirmasi fisik</p>
            @elseif(filled($header->grpo_number))
                <p class="font-semibold text-emerald-800">GRPO SAP {{ $header->grpo_number }} · Siap Keluar</p>
                <p class="text-sm text-slate-600">Dicatat oleh {{ $header->grpo_recorded_by }}</p>
            @else
                <p class="mb-2 font-semibold text-amber-800">GRPO Pending · Pengeluaran terkunci</p>
                <form method="POST" action="{{ route('store-moulding.grpo', $header->id) }}" class="flex flex-wrap items-end gap-2">
                    @csrf
                    <label class="grid gap-1 text-sm">No. GRPO SAP<input name="grpo_number" value="{{ old('grpo_number') }}" required maxlength="80" class="rounded-lg border-slate-300 text-sm"></label>
                    <button class="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white">Simpan GRPO</button>
                </form>
            @endif
        </section>
        <section class="overflow-x-auto rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h2 class="mb-3 font-bold">Rincian Barang dan Label</h2>
            <table class="w-full text-left text-sm [&_td]:p-2 [&_th]:p-2">
                <thead class="bg-slate-100"><tr><th>Item / Lot</th><th>No. PO</th><th>Lokasi</th><th>Surat Jalan</th><th>Diterima</th><th>Saldo</th><th>Catatan Selisih</th><th>Label</th></tr></thead>
                <tbody class="divide-y">
                    @foreach($packages as $package)
                        <tr>
                            <td><strong>{{ $package->item_code }}</strong><br>{{ $package->item_name }} @if($package->lot_number) · {{ $package->lot_number }} @endif</td>
                            <td>{{ $package->po_number }}</td><td>{{ $package->location }}</td>
                            <td>{{ $package->document_qty / 1000 }} {{ $package->uom }}</td><td>{{ $package->received_qty / 1000 }} {{ $package->uom }}</td>
                            <td>{{ $package->balance_qty / 1000 }} {{ $package->uom }}</td><td>{{ $package->discrepancy ?: '—' }}</td>
                            <td>@if($header->confirmed_at && $package->received_qty > 0)<a target="_blank" rel="noopener" class="text-blue-700 underline" href="{{ route('store-moulding.labels', [$header->id, 'label' => $package->label_id]) }}">Cetak Ulang</a>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
        @if(auth()->user()?->isSuperuser())
            <form method="POST" action="{{ route('store-moulding.destroy', $header->id) }}"
                onsubmit="return confirm('Hapus permanen penerimaan ini beserta label, baris bon keluar, dan retur terkait?')"
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-red-200 bg-red-50 p-4">
                @csrf
                @method('DELETE')
                <p class="text-sm text-red-900">Hapus penerimaan uji beserta label dan transaksi terkait.</p>
                <button class="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white">Hapus Penerimaan Uji</button>
            </form>
        @endif
    </main>
</x-app-layout>
