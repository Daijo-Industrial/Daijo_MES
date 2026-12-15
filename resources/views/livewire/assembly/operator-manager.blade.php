<div class="max-w-5xl mx-auto px-4 py-6 sm:px-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Assembly Line Operators</h1>
            <p class="text-sm text-slate-600">Daftar operator, editor, dan QC khusus laporan harian Assembly.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('assembly.reports.index') }}"
                class="rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Kembali ke Overview
            </a>
            <button type="button" wire:click="openCreate"
                class="rounded-md bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                Tambah Operator
            </button>
        </div>
    </div>

    @if ($showForm)
        <div class="rounded-lg border border-slate-300 bg-white p-4 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">{{ $editingId ? 'Edit Operator' : 'Tambah Operator Baru' }}</h2>
                <button type="button" wire:click="$set('showForm', false)" class="text-xs text-slate-500 hover:text-slate-800">Batal</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Panggilan *</label>
                    <input type="text" wire:model="nickname" class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-xs" />
                    @error('nickname') <p class="mt-0.5 text-[11px] text-rose-700">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text" wire:model="fullName" class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-xs" />
                    @error('fullName') <p class="mt-0.5 text-[11px] text-rose-700">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Gender</label>
                    <select wire:model="gender" class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-xs">
                        <option value="">-- Pilih --</option>
                        <option value="M">M</option>
                        <option value="F">F</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Line Default</label>
                    <select wire:model="defaultLine" class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-xs">
                        <option value="">-- Semua Line --</option>
                        @foreach ($lines as $code => $line)
                            <option value="{{ $code }}">{{ $line['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Role</label>
                    <select wire:model="roleType" class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-xs">
                        <option value="operator">Operator</option>
                        <option value="editor">Editor</option>
                        <option value="qc">QC</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" wire:click="save"
                    class="rounded-md bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                    Simpan
                </button>
            </div>
        </div>
    @endif

    <div class="rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="p-3 border-b border-slate-200">
            <input type="text" wire:model.live.debounce.300ms="search"
                placeholder="Cari nama panggilan atau nama lengkap..."
                class="w-full sm:w-80 rounded-md border border-slate-300 px-3 py-2 text-xs" />
        </div>

        <div class="overflow-x-auto">
            <table class="w-full table-fixed text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="w-[20%] px-3 py-2.5 font-semibold">Nickname</th>
                        <th class="w-[34%] px-3 py-2.5 font-semibold">Full Name</th>
                        <th class="w-[10%] px-2 py-2.5 font-semibold">Role</th>
                        <th class="w-[12%] px-2 py-2.5 font-semibold">Line</th>
                        <th class="w-[10%] px-2 py-2.5 font-semibold">Status</th>
                        <th class="w-[14%] px-3 py-2.5 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($operators as $op)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2.5 font-semibold text-slate-900 truncate">{{ $op->nickname }}</td>
                            <td class="px-3 py-2.5 text-slate-700 truncate">{{ $op->full_name }}</td>
                            <td class="px-2 py-2.5 uppercase text-[11px] text-slate-600">{{ $op->role_type }}</td>
                            <td class="px-2 py-2.5 text-slate-600">{{ $op->default_line ?: '-' }}</td>
                            <td class="px-2 py-2.5">
                                <span class="rounded border px-1.5 py-0.5 text-[10px] font-semibold uppercase
                                    {{ $op->is_active ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-slate-300 bg-slate-100 text-slate-600' }}">
                                    {{ $op->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-right space-x-2">
                                <button type="button" wire:click="openEdit({{ $op->id }})" class="font-semibold text-slate-700 hover:underline">Edit</button>
                                <button type="button" wire:click="toggleActive({{ $op->id }})" class="font-semibold {{ $op->is_active ? 'text-rose-700' : 'text-emerald-700' }} hover:underline">
                                    {{ $op->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-6 text-center text-slate-500">Tidak ada operator ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
