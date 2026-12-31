<x-app-layout>
    <main class="mx-auto max-w-5xl space-y-5 px-4 py-6 sm:px-6">
        <header>
            <a href="{{ route('admin.access-management') }}" class="text-sm font-semibold text-blue-700" wire:navigate>← Access Management</a>
            <h1 class="mt-2 text-2xl font-bold text-slate-900">Akses Sidebar</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $user->name }} · {{ $user->email }}</p>
        </header>

        @if(session('status'))
            <p role="status" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
        @endif
        @if($errors->any())
            <p role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</p>
        @endif

        <form method="POST" action="{{ route('admin.user-sidebar.update', $user) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <fieldset class="rounded-xl border border-slate-200 bg-white px-4 pb-4">
                <legend class="px-2 text-sm font-bold text-slate-800">Tambah Menu Sidebar</legend>
                <p class="mb-3 text-sm text-slate-700">Pilih menu untuk ditambahkan. Menu dengan pilihan izin bisa diatur ke Lihat saja atau Akses penuh.</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach(collect($sidebarOptions)->groupBy('group') as $groupName => $menus)
                        <section class="space-y-2 rounded-lg border border-slate-200 p-3">
                            <h3 class="text-sm font-semibold text-slate-900">{{ $groupName }}</h3>
                            @foreach($menus as $menu)
                                <label class="flex items-center gap-3 text-sm text-slate-700">
                                    <input type="checkbox" name="extra[]" value="{{ $menu['name'] }}"
                                        class="rounded border-slate-300 text-blue-700"
                                        @checked(in_array($menu['name'], (array) old('extra', $user->extra_sidebar_routes ?? []), true))>
                                    {{ $menu['label'] }}
                                </label>
                                @if($menu['name'] === 'store-moulding.index')
                                    <label class="ml-6 flex items-center gap-2 text-sm text-slate-700">
                                        Izin Store Moulding
                                        <select name="store_moulding_mode" class="rounded border-slate-300 text-sm">
                                            <option value="view">Lihat saja</option>
                                            <option value="full" @selected(old('store_moulding_mode', $user->store_moulding_full_access ? 'full' : 'view') === 'full')>Akses penuh</option>
                                        </select>
                                    </label>
                                @elseif(array_key_exists($menu['name'], config('sidebar-feature-access')))
                                    @php($mode = old('feature_modes', $user->sidebar_feature_modes ?? [])[$menu['name']] ?? 'view')
                                    <label class="ml-6 flex items-center gap-2 text-sm text-slate-700">
                                        Izin {{ $menu['label'] }}
                                        <select name="feature_modes[{{ $menu['name'] }}]" class="rounded border-slate-300 text-sm">
                                            <option value="view" @selected($mode === 'view')>Lihat saja</option>
                                            <option value="full" @selected($mode === 'full')>Akses penuh</option>
                                        </select>
                                    </label>
                                @endif
                            @endforeach
                        </section>
                    @endforeach
                </div>
            </fieldset>
            <h2 class="font-bold text-slate-900">Batasi Menu dari Role</h2>
            <p class="text-sm text-slate-700">Centang menu yang ingin dibatasi. Pilihan mengikuti akses role dan permission group pengguna.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                @forelse($groups as $group)
                    <fieldset class="rounded-xl border border-slate-200 bg-white px-4 pb-4">
                        <legend class="px-2 text-sm font-bold text-slate-800">{{ $group['label'] }}</legend>
                        @foreach($group['children'] as $menu)
                            <label class="flex items-center gap-3 rounded-lg px-2 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <input type="checkbox" name="blocked[]" value="{{ $menu['name'] }}"
                                    class="rounded border-slate-300 text-blue-700"
                                    @checked(in_array($menu['name'], (array) old('blocked', $user->blocked_sidebar_routes ?? []), true))>
                                {{ $menu['label'] }}
                            </label>
                        @endforeach
                    </fieldset>
                @empty
                    <p class="text-sm text-slate-600">Belum ada menu yang dapat diatur untuk pengguna ini.</p>
                @endforelse
            </div>
            <button class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Simpan Akses Sidebar</button>
        </form>
    </main>
</x-app-layout>
