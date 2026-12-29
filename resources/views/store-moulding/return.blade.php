<x-app-layout>
    @include('store-moulding.styles')
    <main class="mould-store mx-auto max-w-3xl space-y-4 px-4 py-6">
        <header class="ms-head">
            <a href="{{ route('store-moulding.index') }}" class="ms-back">← Store Moulding</a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight">Retur OUT-{{ $outgoing->document_id }}</h1>
            <p class="mt-1 text-sm text-slate-300">Catat barang layak pakai yang kembali ke lokasi asal.</p>
        </header>
        @include('store-moulding.form-status')
        <form method="POST" action="{{ route('store-moulding.return', $outgoing->id) }}" class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            @csrf
            <input type="hidden" name="request_key" value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">
            <p class="font-semibold">{{ $outgoing->item_code }} · {{ $outgoing->location }}</p>
            <p class="text-sm text-slate-600">Sisa yang dapat dikembalikan {{ ($outgoing->quantity - $returned) / 1000 }} {{ $outgoing->uom }}. Hanya barang layak pakai yang masuk kembali ke saldo.</p>
            @if($outgoing->quantity > $returned)
            <label class="grid gap-1 text-sm">Dikembalikan oleh<input name="recipient" required maxlength="120" value="{{ old('recipient') }}" class="rounded-lg border-slate-300"></label>
                <label class="grid gap-1 text-sm">Qty Retur<input type="number" name="qty" required min="0.001" max="{{ ($outgoing->quantity - $returned) / 1000 }}" step="0.001" value="{{ old('qty') }}" class="rounded-lg border-slate-300"></label>
                <label class="grid gap-1 text-sm">Catatan Kondisi<input name="remark" maxlength="255" value="{{ old('remark') }}" class="rounded-lg border-slate-300"></label>
                <button class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">Konfirmasi Retur</button>
            @else
                <p class="text-emerald-700">Seluruh barang sudah dikembalikan.</p>
            @endif
        </form>
    </main>
</x-app-layout>
