<div class="mx-auto max-w-7xl space-y-4 px-4 py-6 sm:px-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-slate-900">Prepare Pengiriman</h1>
        <span class="text-sm font-medium text-slate-600">FIFO · Tanggal produksi terlama di atas</span>
    </div>

    @if(session('success') || session('error'))
        <p role="status" class="rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm">
            {{ session('error') ?? session('success') }}
        </p>
    @endif

    <div class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
        <nav aria-label="Tahap prepare" class="flex w-full flex-wrap gap-2 border-b border-slate-200 pb-3">
            @foreach(['ready' => 'Siap Dipicking', 'preparing' => 'Area Prepare', 'history' => 'Riwayat Dokumen'] as $value => $label)
                <button type="button" wire:click="$set('stage', '{{ $value }}')" aria-pressed="{{ $stage === $value ? 'true' : 'false' }}"
                    @class(['rounded-lg px-4 py-2 text-sm font-semibold', 'bg-blue-700 text-white' => $stage === $value, 'bg-slate-100 text-slate-700' => $stage !== $value])>
                    {{ $label }}
                </button>
            @endforeach
        </nav>
        <label class="grid gap-1 text-sm font-medium">
            Gudang
            <select wire:model.live="warehouseId" class="rounded-lg border-slate-300 text-sm">
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}">{{ $warehouse->whse_code }} — {{ $warehouse->whse_name }}</option>
                @endforeach
                <option value="0">Data lama · Gudang belum tercatat</option>
            </select>
        </label>
        @if(!$history)
        <label class="grid gap-1 text-sm font-medium">
            Item Code
            <input type="search" wire:model.live.debounce.350ms="item" placeholder="Cari item, termasuk isi pallet mixed" class="rounded-lg border-slate-300 text-sm">
        </label>
        <label class="grid gap-1 text-sm font-medium">
            Pallet ID
            <input type="search" wire:model.live.debounce.350ms="pallet" placeholder="Cari Pallet ID" class="rounded-lg border-slate-300 text-sm">
        </label>
        <label class="grid gap-1 text-sm font-medium">
            Urutkan
            <select wire:model.live="sort" class="rounded-lg border-slate-300 text-sm">
                <option value="fifo">FIFO</option>
                <option value="item">Per Item · FIFO</option>
            </select>
        </label>
        @endif
    </div>

    @error('draft')<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
    @if($draft)
        <form wire:submit="savePrepareDocument" class="space-y-3 rounded-xl border border-blue-200 bg-white p-4">
            <h2 class="font-bold">Checklist Prepare · {{ $warehouses->firstWhere('id', reset($draft)['warehouse_id'])?->whse_code }} · {{ count($draft) }} pallet</h2>
            @foreach($draft as $id => $selection)
                <div wire:key="draft-{{ $id }}" class="flex flex-wrap items-center justify-between gap-2 border-b py-2 text-sm">
                    <div>
                        <strong>{{ $id }}</strong> · {{ $selection['mode'] === 'FULL' ? 'Penuh' : 'Sebagian' }}
                        @foreach($selection['items'] as $line)
                            <div>{{ $line['item'] }} · {{ $line['boxes'] }} box · {{ number_format($line['qty']) }} pcs</div>
                        @endforeach
                    </div>
                    <button type="button" wire:click="removeDraftPallet(@js($id))" class="rounded border px-3 py-1 text-red-700">Hapus dari checklist</button>
                </div>
            @endforeach
            <div class="flex flex-wrap items-end gap-3">
                <label class="grid gap-1 text-sm">No. DO (opsional)
                    <input wire:model="doReference" maxlength="100" class="rounded-lg border-slate-300 text-sm">
                </label>
                <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">Simpan Dokumen Prepare</button>
            </div>
            @error('doReference')<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
        </form>
    @endif

    @if($history)
        <section class="space-y-2 rounded-xl border border-slate-200 bg-white p-4">
            <h2 class="font-bold">Riwayat Dokumen Prepare</h2>
            @forelse($history as $document)
                <details wire:key="prepare-doc-{{ $document->id }}" class="rounded-lg border border-slate-200 p-3 text-sm">
                    <summary class="cursor-pointer">
                        <strong>PREP-{{ $document->id }}</strong> · {{ $document->created_at->format('d/m/Y H:i') }}
                        · {{ count($document->picking_lines) }} pallet
                        · {{ $document->active_pallets_count ? 'Dalam Prepare' : (collect($document->picking_lines)->every(fn ($line) => isset($line['cancelled_at'])) ? 'Dibatalkan' : 'Selesai') }}
                        @if($document->do_reference) · DO {{ $document->do_reference }} @endif
                    </summary>
                    @foreach($document->picking_lines as $line)
                        <div class="mt-3 border-t pt-2">
                            <strong>{{ $line['pallet'] }}</strong> · {{ $line['mode'] === 'FULL' ? 'Penuh' : 'Sebagian' }} · Slot asal {{ $line['slot'] ?? '—' }}
                            @if(isset($line['cancelled_at'])) <span class="font-semibold text-red-700">· Dibatalkan</span> @endif
                            @foreach($line['items'] as $detail)
                                <div>{{ $detail['item'] }} · {{ $detail['boxes'] }} box · {{ number_format($detail['qty']) }} pcs
                                    @if($detail['labels']) · Label {{ implode(', ', $detail['labels']) }} @endif
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </details>
            @empty
                <p class="text-sm text-slate-600">Belum ada dokumen Prepare.</p>
            @endforelse
            {{ $history->links() }}
        </section>
    @else
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-700">
                <tr>
                    <th class="px-4 py-3">Tanggal FIFO</th>
                    <th class="px-4 py-3">Pallet ID / Slot</th>
                    <th class="px-4 py-3">Isi Pallet</th>
                    <th class="px-4 py-3">Total Stok</th>
                    <th class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($stage === 'preparing' ? $pallets->getCollection()->groupBy('prepare_document_id') : collect([$pallets])->filter(fn ($rows) => $rows->isNotEmpty()) as $documentId => $rows)
                    @if($stage === 'preparing')
                        <tr wire:key="prepare-group-{{ $documentId }}" class="bg-blue-50">
                            <th colspan="5" scope="colgroup" class="px-4 py-3">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <div class="text-base font-bold text-slate-900">{{ $documentId ? 'PREP-'.$documentId : 'Prepare tanpa dokumen' }}</div>
                                        @if($rows->first()->prepareDocument?->do_reference)
                                            <div class="text-xs font-normal text-slate-600">DO {{ $rows->first()->prepareDocument->do_reference }}</div>
                                        @endif
                                    </div>
                                    @if($documentId)
                                        <button type="button" wire:click="cancelPrepareDocument({{ $documentId }})"
                                            wire:confirm="Batalkan semua pallet yang masih aktif di dokumen ini, termasuk yang di luar filter?"
                                            wire:loading.attr="disabled" class="rounded-lg border border-red-300 bg-white px-3 py-2 text-xs font-semibold text-red-700">Batalkan Dokumen</button>
                                    @endif
                                </div>
                            </th>
                        </tr>
                    @endif
                    @foreach($rows as $entry)
                    <tr wire:key="prepare-{{ $entry->pallet_id }}">
                        <td class="whitespace-nowrap px-4 py-3">{{ $entry->prod_date ?: $entry->created_at?->toDateString() }}</td>
                        <td class="px-4 py-3">
                            <span class="font-semibold">{{ $entry->pallet_id }}</span>
                            <div class="text-xs text-slate-600">{{ $entry->position?->rack?->warehouse?->whse_code ? $entry->position->rack->warehouse->whse_code.' / ' : '' }}{{ $entry->position?->position_code ?? 'Area Prepare' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            @foreach($entry->details->where('qty', '>', 0)->groupBy('part_no') as $code => $boxes)
                                <div class="text-xs">{{ $code }} · {{ $boxes->count() }} box · {{ number_format($boxes->sum('qty')) }} pcs</div>
                                @if ($entry->prepare_mode === 'PARTIAL' && $entry->prepared_box_ids !== null)
                                    @php($preparedBoxes = $boxes->whereIn('id', $entry->prepared_box_ids))
                                    <div class="mb-2 text-xs text-slate-600">
                                        <strong class="text-amber-900">{{ $preparedBoxes->count() }} box disiapkan</strong>
                                        · {{ $boxes->count() - $preparedBoxes->count() }} box di slot asal
                                        @if($preparedBoxes->isNotEmpty())
                                            <div>Label Prepare: {{ $preparedBoxes->map(fn ($box) => $box->label ?: 'Tanpa label')->implode(', ') }}</div>
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">{{ number_format($entry->total_pallet_qty) }} pcs</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-2">
                                @if($entry->prepare_mode)
                                    <span class="rounded bg-amber-50 px-2 py-1.5 text-xs font-semibold text-amber-900">Prepare {{ $entry->prepare_mode === 'FULL' ? 'Penuh' : 'Sebagian' }}</span>
                                    <button type="button" wire:click="finishPrepare(@js($entry->pallet_id))" wire:loading.attr="disabled" class="rounded border border-slate-300 px-2 py-1.5 text-xs font-semibold">Selesai Prepare</button>
                                    <button type="button" wire:click="cancelPrepare(@js($entry->pallet_id))"
                                        wire:confirm="Batalkan prepare untuk pallet ini?" wire:loading.attr="disabled"
                                        class="rounded border border-red-200 px-2 py-1.5 text-xs font-semibold text-red-700">Batalkan Pallet</button>
                                @else
                                    <button type="button" wire:click="queueFullPrepare(@js($entry->pallet_id))" wire:loading.attr="disabled" class="rounded bg-blue-700 px-2 py-1.5 text-xs font-semibold text-white">Prepare Penuh</button>
                                    <button type="button" wire:click="openPartialPrepare(@js($entry->pallet_id))" wire:loading.attr="disabled" class="rounded border border-amber-200 bg-amber-50 px-2 py-1.5 text-xs font-semibold text-amber-900">Prepare Sebagian</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-600">Tidak ada pallet yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($partialPallet)
        <div class="fixed inset-0 z-50 grid place-items-center bg-slate-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="partial-prepare-title">
            <form wire:submit="savePartialPrepare" class="max-h-[85vh] w-full max-w-xl space-y-4 overflow-y-auto rounded-xl bg-white p-5 shadow-xl">
                <div>
                    <h2 id="partial-prepare-title" class="text-lg font-bold text-slate-900">Prepare Sebagian</h2>
                    <p class="text-sm text-slate-600">{{ $partialPallet->pallet_id }} · Slot asal {{ $partialPallet->position?->position_code ?? '—' }}</p>
                </div>
                @foreach($partialGroups as $groupId => $boxes)
                    <div wire:key="partial-boxes-{{ $groupId }}" class="grid grid-cols-[minmax(0,1fr)_7rem] items-center gap-3 rounded-lg border border-slate-200 p-3">
                        <div>
                            <label class="flex items-center gap-2 font-semibold">
                                <input type="checkbox" wire:model.live="checkedGroups" value="{{ $groupId }}">
                                {{ $boxes->first()->part_no }}
                            </label>
                            <p class="text-xs text-slate-600">{{ $boxes->count() }} box tersedia · {{ max(0, $boxes->count() - (int) ($partialBoxCounts[$groupId] ?? 0)) }} tetap di slot</p>
                        </div>
                        <input id="prepare-count-{{ $groupId }}" type="number" aria-label="Jumlah box {{ $boxes->first()->part_no }}" @disabled(!in_array($groupId, $checkedGroups)) min="1" max="{{ $boxes->count() }}" step="1"
                            wire:model="partialBoxCounts.{{ $groupId }}" placeholder="0 box" class="rounded-lg border-slate-300 text-sm">
                        @error('partialBoxCounts.'.$groupId)<p class="col-span-2 text-xs text-red-700">{{ $message }}</p>@enderror
                    </div>
                @endforeach
                @error('checkedGroups')<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
                @error('partialBoxCounts')<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
                @if(session('error'))<p role="alert" class="text-sm text-red-700">{{ session('error') }}</p>@endif
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="closePartialPrepare" class="rounded-lg border px-4 py-2 text-sm">Batal</button>
                    <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Tambah ke Checklist</button>
                </div>
            </form>
        </div>
    @endif

    {{ $pallets->links() }}
    @endif
</div>
