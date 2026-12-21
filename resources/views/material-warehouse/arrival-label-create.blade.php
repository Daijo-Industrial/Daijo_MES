<x-app-layout>
    <div class="mx-auto max-w-2xl px-4 py-8">
        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-bold text-gray-900">Cetak Label Kedatangan Material</h1>
            <p class="mt-2 text-sm text-gray-600">Buat label QR untuk material yang akan datang tanpa mencatat penerimaan stok.</p>

            <form method="POST" action="{{ route('mwh.arrival-label.preview') }}" class="mt-6 space-y-5">
                @csrf
                <div>
                    <label for="material_name" class="block text-sm font-semibold text-gray-800">Nama Material</label>
                    <input type="text" id="material_name" name="material_name" value="{{ old('material_name') }}" maxlength="120" required
                        class="mt-1 w-full rounded-lg border-gray-300">
                    @error('material_name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="batch_lot" class="block text-sm font-semibold text-gray-800">No. Batch / Lot Material</label>
                    <input id="batch_lot" name="batch_lot" value="{{ old('batch_lot') }}" maxlength="64" required
                        class="mt-1 w-full rounded-lg border-gray-300">
                    @error('batch_lot') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="arrival_date" class="block text-sm font-semibold text-gray-800">Tanggal Kedatangan</label>
                    <input id="arrival_date" name="arrival_date" type="date" value="{{ old('arrival_date') }}" required
                        class="mt-1 w-full rounded-lg border-gray-300">
                    @error('arrival_date') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                    Buat Label
                </button>
            </form>
        </section>
    </div>
</x-app-layout>
