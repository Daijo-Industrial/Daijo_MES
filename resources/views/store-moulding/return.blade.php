<x-app-layout>
    <main class="mx-auto max-w-3xl space-y-4 px-4 py-6">
        <a href="{{ route('store-moulding.index') }}" class="text-sm font-semibold text-blue-700">← Store Moulding</a>
        <h1 class="text-2xl font-bold">Retur OUT-{{ $outgoing->document_id }}</h1>
        @include('store-moulding.form-status')
        <form method="POST" action="{{ route('store-moulding.return', $outgoing->id) }}" class="space-y-3 rounded-xl border bg-white p-4">
            @csrf
            <input type="hidden" name="request_key" value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">
            <p class="font-semibold">{{ $outgoing->item_code }} · {{ $outgoing->location }}</p>
            <p class="text-sm text-slate-600">Sisa yang dapat dikembalikan {{ ($outgoing->quantity - $returned) / 1000 }} {{ $outgoing->uom }}. Hanya barang layak pakai yang masuk kembali ke saldo.</p>
            <label class="grid gap-1 text-sm">Dikembalikan oleh<input name="recipient" required maxlength="120" value="{{ old('recipient') }}" class="rounded-lg border-slate-300"></label>
            @if($outgoing->quantity > $returned)
                <label class="grid gap-1 text-sm">Qty Retur<input type="number" name="qty" required min="0.001" max="{{ ($outgoing->quantity - $returned) / 1000 }}" step="0.001" value="{{ old('qty') }}" class="rounded-lg border-slate-300"></label>
                <label class="grid gap-1 text-sm">Catatan Kondisi<input name="remark" maxlength="255" value="{{ old('remark') }}" class="rounded-lg border-slate-300"></label>
                <button class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">Konfirmasi Retur</button>
            @endif
        </form>
    </main>
</x-app-layout>
