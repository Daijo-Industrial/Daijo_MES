<x-app-layout>
    <main class="mx-auto max-w-7xl space-y-5 px-4 py-6 sm:px-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Transaksi Harian Packaging</h1>
                <p class="mt-1 text-sm text-gray-600">
                    {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }} WIB
                    @if($cutoffDate) · Cutoff label {{ \Carbon\Carbon::parse($cutoffDate)->format('d/m/Y') }} @endif
                </p>
            </div>
            <a href="{{ route('summaryDashboard') }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold">Dashboard Saldo</a>
        </header>

        <form method="GET" action="{{ route('barcode.transactions.daily') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 bg-white p-4">
            <label class="grid gap-1 text-sm font-medium">
                Tanggal scan
                <input type="date" name="date" value="{{ old('date', $date) }}" required class="rounded-lg border-gray-300 text-sm">
            </label>
            <label class="grid gap-1 text-sm font-medium">
                Part No.
                <input type="search" name="part_no" maxlength="255" value="{{ old('part_no', $filters['part_no'] ?? '') }}" placeholder="Cari Part No. box" class="rounded-lg border-gray-300 text-sm">
            </label>
            <label class="grid gap-1 text-sm font-medium">
                Tipe
                <select name="type" class="rounded-lg border-gray-300 text-sm">
                    <option value="">Semua tipe</option>
                    <option value="in" @selected(($filters['type'] ?? null) === 'in')>IN · Masuk</option>
                    <option value="out" @selected(($filters['type'] ?? null) === 'out')>OUT · Keluar</option>
                </select>
            </label>
            <label class="grid gap-1 text-sm font-medium">
                Lokasi
                <select name="location" class="rounded-lg border-gray-300 text-sm">
                    <option value="">Semua lokasi</option>
                    <option value="jakarta" @selected(($filters['location'] ?? null) === 'jakarta')>Jakarta</option>
                    <option value="karawang" @selected(($filters['location'] ?? null) === 'karawang')>Karawang</option>
                </select>
            </label>
            <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">Tampilkan</button>
            <a href="{{ route('barcode.transactions.daily') }}" class="px-2 py-2 text-sm font-semibold text-gray-600">Reset</a>
            @if($errors->any())
                <p role="alert" class="w-full text-sm text-red-700">{{ $errors->first() }}</p>
            @endif
        </form>

        <div class="grid gap-3 sm:grid-cols-2">
            @foreach(['in' => 'IN · Box Masuk', 'out' => 'OUT · Box Keluar'] as $direction => $title)
                <section @class(['rounded-xl border p-4', 'border-emerald-200 bg-emerald-50' => $direction === 'in', 'border-amber-200 bg-amber-50' => $direction === 'out'])>
                    <h2 class="text-sm font-semibold text-gray-800">{{ $title }}</h2>
                    <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($counts->get($direction)?->boxes ?? 0) }} <span class="text-sm font-medium">box</span></p>
                    <p class="text-sm text-gray-600">{{ number_format($counts->get($direction)?->documents ?? 0) }} dokumen</p>
                </section>
            @endforeach
        </div>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white">
            <h2 class="border-b border-gray-200 px-4 py-3 font-semibold text-gray-900">Detail Scan Box</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-gray-700">
                        <tr>
                            <th scope="col" class="px-4 py-3">Jam (WIB)</th>
                            <th scope="col" class="px-4 py-3">Tipe</th>
                            <th scope="col" class="px-4 py-3">Part No. / Nama Box</th>
                            <th scope="col" class="px-4 py-3">Label</th>
                            <th scope="col" class="px-4 py-3">Lokasi / Posisi Scan</th>
                            <th scope="col" class="px-4 py-3">Customer</th>
                            <th scope="col" class="px-4 py-3">Dokumen / SO</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($transactions as $row)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3">{{ \Carbon\Carbon::parse($row->scantime, filled($row->so_number) ? config('app.timezone') : 'Asia/Jakarta')->timezone('Asia/Jakarta')->format('H:i:s') }}</td>
                                <td class="px-4 py-3"><span @class(['rounded px-2 py-1 text-xs font-bold', 'bg-emerald-100 text-emerald-800' => $row->direction === 'in', 'bg-amber-100 text-amber-900' => $row->direction === 'out'])>{{ strtoupper($row->direction) }}</span></td>
                                <td class="px-4 py-3"><strong>{{ $row->partNo }}</strong><div class="text-xs text-gray-600">{{ $boxNames->get($row->partNo) }}</div></td>
                                <td class="px-4 py-3 font-mono">#{{ $row->label }}</td>
                                <td class="px-4 py-3">{{ ucfirst($row->location ?? '') ?: '—' }}<div class="text-xs text-gray-600">{{ $row->position }}</div></td>
                                <td class="px-4 py-3">{{ $row->customer ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $row->noDokumen ?: '—' }} @if($row->so_number)<div class="text-xs text-gray-600">SO {{ $row->so_number }}</div>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-gray-600">Tidak ada transaksi Packaging untuk filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transactions->hasPages())
                <div class="border-t border-gray-200 p-4">{{ $transactions->links() }}</div>
            @endif
        </section>
    </main>
</x-app-layout>
