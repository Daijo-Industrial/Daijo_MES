<x-app-layout>
    <main class="mx-auto max-w-6xl space-y-5 px-4 py-6 sm:px-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Customer Packaging</h1>
                <p class="mt-1 text-sm text-gray-600">Kelola pilihan customer asal dan tujuan di Scan In/Out Box.</p>
            </div>
            <nav aria-label="Packaging" class="flex flex-wrap gap-2">
                <a href="{{ route('summaryDashboard') }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100">Dashboard Saldo</a>
                <a href="{{ route('inandout.index') }}" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Scan In/Out Box</a>
            </nav>
        </header>

        @if(session('success'))
            <p role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</p>
        @endif

        <div class="grid gap-5 lg:grid-cols-3 lg:items-start">
            <section class="rounded-xl border border-gray-200 bg-white p-5">
                <h2 class="mb-4 font-semibold text-gray-900">Tambah Customer</h2>
                <form action="{{ route('customer.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <label for="name" class="block text-sm font-medium text-gray-700">Nama Customer</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" maxlength="255" required class="w-full rounded-lg border-gray-300 text-sm">
                    @error('name')<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
                    <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Tambah Customer</button>
                </form>
            </section>

            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white lg:col-span-2">
                <div class="flex flex-wrap items-end justify-between gap-3 border-b border-gray-200 p-4">
                    <h2 class="font-semibold text-gray-900">Daftar Customer <span class="ml-1 text-sm font-normal text-gray-600">({{ $customers->total() }})</span></h2>
                    <form method="GET" action="{{ route('customer.add') }}" class="flex flex-wrap items-center gap-2">
                        <input type="search" name="search" aria-label="Cari nama customer" placeholder="Cari nama customer" value="{{ $search }}" maxlength="255" class="rounded-lg border-gray-300 text-sm">
                        <button type="submit" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold hover:bg-gray-100">Cari</button>
                        @if($search !== '')<a href="{{ route('customer.add') }}" class="text-sm font-semibold text-blue-700">Reset</a>@endif
                    </form>
                    @error('search')<p role="alert" class="w-full text-sm text-red-700">{{ $message }}</p>@enderror
                </div>

                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-gray-700">
                        <tr>
                            <th scope="col" class="px-4 py-3">Nama Customer</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($customers as $customer)
                            <tr class="hover:bg-gray-50">
                                <td class="break-words px-4 py-3 font-medium text-gray-900">{{ $customer->name }}</td>
                                <td class="px-4 py-3 text-right">
                                    <form action="{{ route('customer.destroy', $customer->id) }}" method="POST" onsubmit="return confirm('Hapus customer ini dari pilihan Scan In/Out?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Hapus {{ $customer->name }}" class="rounded-lg border border-red-200 px-3 py-1.5 font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="px-4 py-8 text-center text-gray-600">{{ $search === '' ? 'Belum ada customer.' : 'Customer tidak ditemukan.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($customers->hasPages())
                    <div class="border-t border-gray-200 p-4">{{ $customers->links() }}</div>
                @endif
            </section>
        </div>
    </main>
</x-app-layout>
