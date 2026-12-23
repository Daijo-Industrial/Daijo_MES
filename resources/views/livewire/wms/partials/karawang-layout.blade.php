<section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-base font-bold text-slate-900">Denah Gudang Karawang</h2>
        <button type="button" wire:click="openEditWarehouseModal"
            class="rounded-lg bg-blue-700 px-3 py-2 text-xs font-bold text-white hover:bg-blue-800">
            {{ $warehouse->layout_image ? 'Ganti Gambar Denah' : 'Upload Gambar Denah' }}
        </button>
    </div>

    @if ($warehouse->layout_image)
        <a href="{{ asset('storage/'.$warehouse->layout_image) }}" target="_blank" rel="noopener" class="block rounded-lg border border-slate-200 bg-slate-50">
            <img src="{{ asset('storage/'.$warehouse->layout_image) }}" alt="Denah {{ $warehouse->whse_name }}"
                class="mx-auto max-h-[70vh] max-w-full object-contain">
        </a>
    @else
        <p class="rounded-lg border border-dashed border-slate-300 p-4 text-sm text-slate-600">Belum ada gambar denah untuk gudang ini.</p>
    @endif

    <div class="grid grid-cols-1 gap-3 xl:grid-cols-2">
        @forelse ($racks as $rack)
            <div wire:key="karawang-layout-rack-{{ $rack->id }}">
                @include('livewire.wms.partials.rack-strip', [
                    'rack' => $rack,
                    'code' => $rack->rack_code,
                    'activeLevel' => 'ALL',
                ])
            </div>
        @empty
            <p class="text-sm text-slate-600">Belum ada rak. Gunakan Add Rack untuk menambahkan rak Karawang.</p>
        @endforelse
    </div>
</section>
