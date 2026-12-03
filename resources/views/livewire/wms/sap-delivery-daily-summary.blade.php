<div style="background:#F5F3EF; min-height:100vh; padding:24px 20px; font-family:inherit; color:#1C1917;">

    {{-- Top Navigation & Header --}}
    <div style="max-width:1400px; margin:0 auto 20px auto; display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:16px;" class="no-print">
        <div>
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:6px;">
                <a href="{{ route('wms.sap-sync-monitor-delivery') }}"
                   style="font-size:12px; font-weight:600; color:#57534E; text-decoration:none; padding:4px 10px; background:#fff; border:1px solid #D6D3CD; border-radius:4px; display:inline-flex; align-items:center; gap:4px;">
                    Kembali ke SAP Sync Monitor
                </a>
                <span style="font-size:11px; color:#78716C; font-weight:600; text-transform:uppercase; letter-spacing:0.06em;">INVENTORY TRANSFER SUMMARY</span>
            </div>
            <h1 style="font-size:24px; font-weight:700; color:#0F172A; margin:0; letter-spacing:-0.02em;">
                Daily Delivery Summary ke SAP
            </h1>
            <p style="font-size:13px; color:#64748B; margin:4px 0 0 0;">
                Rekapitulasi kuantitas harian Inventory Transfer untuk verifikasi data di SAP Business One —
                <strong>{{ \Carbon\Carbon::parse($summaryData['target_date'])->translatedFormat('l, d F Y') }}</strong>
            </p>
        </div>

        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <div style="display:flex; align-items:center; background:#fff; border:1px solid #CBD5E1; border-radius:6px; padding:4px 10px; gap:8px;">
                <label for="summary-date-picker" style="font-size:11px; font-weight:700; color:#64748B; text-transform:uppercase;">Tanggal:</label>
                <input id="summary-date-picker"
                       type="date"
                       wire:model.live="date"
                       style="border:none; outline:none; font-size:13px; font-weight:600; color:#0F172A; background:transparent; cursor:pointer;">
            </div>

            <button type="button"
                    onclick="window.print()"
                    style="background:#fff; color:#1E293B; border:1px solid #CBD5E1; padding:8px 16px; border-radius:6px; font-size:13px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px; box-shadow:0 1px 2px rgba(0,0,0,0.04);">
                <svg style="width:16px; height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Print Summary
            </button>
        </div>
    </div>

    {{-- Print-only Header --}}
    <div class="print-only" style="display:none; margin-bottom:16px; border-bottom:2px solid #0F172A; padding-bottom:10px;">
        <h2 style="margin:0; font-size:18px; font-weight:700;">PT DAIJO INDUSTRIAL — DAILY DELIVERY SUMMARY KE SAP</h2>
        <p style="margin:4px 0 0 0; font-size:12px;">Tanggal: <strong>{{ \Carbon\Carbon::parse($summaryData['target_date'])->translatedFormat('l, d F Y') }}</strong> | Dicetak pada: {{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
    </div>

    {{-- KPI Summary Strip --}}
    <div style="max-width:1400px; margin:0 auto 20px auto; display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
        <div style="background:#fff; border:1px solid #E2E8F0; border-radius:8px; padding:14px 18px;">
            <div style="font-size:11px; font-weight:700; color:#64748B; text-transform:uppercase; letter-spacing:0.05em;">Total Pallet</div>
            <div style="font-size:24px; font-weight:700; color:#0F172A; margin-top:4px;">
                {{ number_format($summaryData['stats']['total_pallets']) }}
                <span style="font-size:12px; font-weight:600; color:#64748B;">({{ number_format($summaryData['stats']['total_boxes']) }} baris)</span>
            </div>
        </div>
        <div style="background:#fff; border:1px solid #E2E8F0; border-radius:8px; padding:14px 18px;">
            <div style="font-size:11px; font-weight:700; color:#64748B; text-transform:uppercase; letter-spacing:0.05em;">Total Quantity</div>
            <div style="font-size:24px; font-weight:700; color:#0F172A; margin-top:4px;">
                {{ number_format($summaryData['stats']['total_qty']) }} <span style="font-size:13px; font-weight:600; color:#64748B;">pcs</span>
            </div>
        </div>
        <div style="background:#fff; border:1px solid #E2E8F0; border-left:4px solid #10B981; border-radius:8px; padding:14px 18px;">
            <div style="font-size:11px; font-weight:700; color:#047857; text-transform:uppercase; letter-spacing:0.05em;">Terkirim ke SAP</div>
            <div style="font-size:24px; font-weight:700; color:#065F46; margin-top:4px;">
                {{ number_format($summaryData['stats']['sent_qty']) }} <span style="font-size:13px; font-weight:600;">pcs</span>
            </div>
        </div>
        <div style="background:#fff; border:1px solid #E2E8F0; border-left:4px solid #F59E0B; border-radius:8px; padding:14px 18px;">
            <div style="font-size:11px; font-weight:700; color:#B45309; text-transform:uppercase; letter-spacing:0.05em;">Belum Terkirim / Gagal</div>
            <div style="font-size:24px; font-weight:700; color:#B45309; margin-top:4px;">
                {{ number_format($summaryData['stats']['pending_qty']) }} <span style="font-size:13px; font-weight:600;">pcs</span>
            </div>
        </div>
    </div>

    {{-- Toolbar: View Mode Toggle + Filters --}}
    <div style="max-width:1400px; margin:0 auto 16px auto; background:#fff; border:1px solid #E2E8F0; border-radius:8px; padding:12px 16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;" class="no-print">
        <div style="display:inline-flex; background:#F1F5F9; padding:3px; border-radius:6px; border:1px solid #CBD5E1; flex-wrap:wrap; gap:2px;">
            <button type="button"
                    wire:click="$set('viewMode', 'pallet')"
                    style="font-size:12px; font-weight:700; padding:6px 14px; border:none; border-radius:4px; cursor:pointer; {{ $viewMode === 'pallet' ? 'background:#fff; color:#0F172A; box-shadow:0 1px 2px rgba(0,0,0,0.06);' : 'background:transparent; color:#64748B;' }}">
                Rekap per Pallet
            </button>
            <button type="button"
                    wire:click="$set('viewMode', 'item')"
                    style="font-size:12px; font-weight:700; padding:6px 14px; border:none; border-radius:4px; cursor:pointer; {{ $viewMode === 'item' ? 'background:#fff; color:#0F172A; box-shadow:0 1px 2px rgba(0,0,0,0.06);' : 'background:transparent; color:#64748B;' }}">
                Rekap per Item
            </button>
            <button type="button"
                    wire:click="$set('viewMode', 'detail')"
                    style="font-size:12px; font-weight:700; padding:6px 14px; border:none; border-radius:4px; cursor:pointer; {{ $viewMode === 'detail' ? 'background:#fff; color:#0F172A; box-shadow:0 1px 2px rgba(0,0,0,0.06);' : 'background:transparent; color:#64748B;' }}">
                Semua Baris (Detail)
            </button>
            <button type="button"
                    wire:click="$set('viewMode', 'verify')"
                    style="font-size:12px; font-weight:700; padding:6px 14px; border:none; border-radius:4px; cursor:pointer; {{ $viewMode === 'verify' ? 'background:#0F172A; color:#fff; box-shadow:0 1px 2px rgba(0,0,0,0.06);' : 'background:transparent; color:#64748B;' }}">
                Verifikasi SAP
            </button>
        </div>

        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <input type="text"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Cari Pallet ID / Item / SPK..."
                   style="font-size:12px; padding:7px 12px; border:1px solid #CBD5E1; border-radius:6px; width:220px; outline:none;">

            <select wire:model.live="warehouse"
                    style="font-size:12px; font-weight:600; padding:7px 10px; border:1px solid #CBD5E1; border-radius:6px; background:#fff; color:#1E293B; outline:none;">
                <option value="">Semua Gudang</option>
                <option value="FG">FG (FFI → FG)</option>
                <option value="KRFG">KRFG (KRFFI → KRFG)</option>
            </select>

            <select wire:model.live="status"
                    style="font-size:12px; font-weight:600; padding:7px 10px; border:1px solid #CBD5E1; border-radius:6px; background:#fff; color:#1E293B; outline:none;">
                <option value="">Semua Status</option>
                <option value="sent">Terkirim</option>
                <option value="pending">Belum Terkirim</option>
                <option value="failed">Gagal</option>
                <option value="ignored">Diabaikan</option>
            </select>
        </div>
    </div>

    {{-- Main Data Table / Verification Panel --}}
    <div style="max-width:1400px; margin:0 auto; background:#fff; border:1px solid #E2E8F0; border-radius:8px; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
        @if($viewMode === 'pallet')
            {{-- Mode: Rekap per Pallet --}}
            <table style="width:100%; border-collapse:collapse; font-size:12px; text-align:left;" class="table-fixed">
                <thead>
                    <tr style="background:#0F172A; color:#F8FAFC; text-transform:uppercase; font-size:10px; font-weight:700; letter-spacing:0.05em;">
                        <th style="padding:10px 10px; width:4%; text-align:center;">No</th>
                        <th style="padding:10px 10px; width:15%;">Pallet ID</th>
                        <th style="padding:10px 10px; width:20%;">Item Code</th>
                        <th style="padding:10px 10px; width:8%; text-align:center;">Gudang</th>
                        <th style="padding:10px 10px; width:10%; text-align:right;">Total Qty</th>
                        <th style="padding:10px 10px; width:15%;">SPK Terkait</th>
                        <th style="padding:10px 10px; width:12%; text-align:center;">Status SAP</th>
                        <th style="padding:10px 10px; width:9%;">Waktu Sync</th>
                        <th style="padding:10px 10px; width:7%; text-align:center;" class="no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($summaryData['by_pallet'] as $index => $row)
                        <tr style="border-bottom:1px solid #F1F5F9;" class="hover:bg-slate-50 transition-colors">
                            <td style="padding:10px 10px; text-align:center; color:#94A3B8; font-weight:600;">{{ $index + 1 }}</td>
                            <td style="padding:10px 10px; font-family:monospace; font-weight:700; color:#0F172A;">
                                <a href="{{ route('wms.sap-sync-monitor-delivery', ['search' => $row['pallet_id']]) }}"
                                   target="_blank"
                                   style="color:#1D4ED8; text-decoration:underline; text-underline-offset:2px;"
                                   title="Cek di SAP Sync Monitor">
                                    {{ $row['pallet_id'] }}
                                </a>
                            </td>
                            <td style="padding:10px 10px; font-weight:600; color:#334155; word-break:break-word;">{{ $row['items_str'] }}</td>
                            <td style="padding:10px 10px; text-align:center;">
                                <span style="background:#F1F5F9; color:#334155; padding:2px 8px; border-radius:4px; font-weight:700; font-size:11px;">
                                    {{ $row['warehouse'] }}
                                </span>
                            </td>
                            <td style="padding:10px 10px; text-align:right; font-weight:700; font-size:13px; color:#0F172A;">
                                {{ number_format($row['total_quantity']) }} <span style="font-size:10px; font-weight:600; color:#94A3B8;">pcs</span>
                            </td>
                            <td style="padding:10px 10px; font-family:monospace; font-size:11px; color:#475569; word-break:break-word;">
                                {{ $row['spk_list_str'] }}
                                <span style="display:inline-block; background:#F1F5F9; color:#334155; font-family:sans-serif; font-weight:700; font-size:10px; padding:1px 6px; border-radius:4px; margin-left:4px;">
                                    {{ $row['box_count'] }} baris
                                </span>
                            </td>
                            <td style="padding:10px 10px; text-align:center;">
                                <span class="{{ $row['status_class'] }}"
                                      style="display:inline-block; padding:3px 10px; border-radius:4px; font-size:11px; font-weight:700; border-width:1px; border-style:solid;">
                                    {{ $row['status_label'] }}
                                </span>
                            </td>
                            <td style="padding:10px 10px; font-size:11px; color:#64748B;">{{ $row['times_str'] }}</td>
                            <td style="padding:10px 10px; text-align:center;" class="no-print">
                                <button type="button"
                                        wire:click="toggleExpand('{{ $row['pallet_id'] }}')"
                                        style="font-size:11px; font-weight:600; color:#2563EB; background:transparent; border:none; cursor:pointer; text-decoration:underline;">
                                    {{ $expandedPallet === $row['pallet_id'] ? 'Tutup' : 'Rincian' }}
                                </button>
                            </td>
                        </tr>

                        @if($expandedPallet === $row['pallet_id'])
                            <tr style="background:#F8FAFC; border-bottom:1px solid #CBD5E1;" class="no-print">
                                <td colspan="9" style="padding:10px 20px;">
                                    <div style="background:#fff; border:1px solid #E2E8F0; border-radius:6px; padding:10px;">
                                        <table style="width:100%; border-collapse:collapse; font-size:11px;">
                                            <thead>
                                                <tr style="border-bottom:1px solid #E2E8F0; color:#64748B; text-transform:uppercase; font-size:10px;">
                                                    <th style="padding:5px 8px; text-align:left;">No. SPK</th>
                                                    <th style="padding:5px 8px; text-align:left;">Item Code</th>
                                                    <th style="padding:5px 8px; text-align:right;">Quantity</th>
                                                    <th style="padding:5px 8px; text-align:center;">Status SAP</th>
                                                    <th style="padding:5px 8px; text-align:left;">Waktu Sync</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($row['batches'] as $batch)
                                                    <tr style="border-bottom:1px solid #F8FAFC;">
                                                        <td style="padding:4px 8px; font-family:monospace; font-weight:700; color:#0F172A;">{{ $batch->spk_no ?: '-' }}</td>
                                                        <td style="padding:4px 8px; font-weight:600; color:#334155;">{{ $batch->item_code ?: '-' }}</td>
                                                        <td style="padding:4px 8px; text-align:right; font-weight:700; color:#0F172A;">{{ number_format($batch->qty) }} pcs</td>
                                                        <td style="padding:4px 8px; text-align:center;">
                                                            <span class="{{ $batch->status_class }}"
                                                                  style="display:inline-block; padding:1px 6px; border-radius:3px; font-size:10px; font-weight:700; border-width:1px; border-style:solid;">
                                                                {{ $batch->status_label }}
                                                            </span>
                                                        </td>
                                                        <td style="padding:4px 8px; font-size:11px; color:#475569;">{{ $batch->time_formatted }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="9" style="padding:40px; text-align:center; color:#64748B; font-weight:600;">
                                Tidak ada data delivery pallet untuk tanggal {{ \Carbon\Carbon::parse($summaryData['target_date'])->format('d/m/Y') }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @elseif($viewMode === 'item')
            {{-- Mode: Rekap per Item --}}
            <table style="width:100%; border-collapse:collapse; font-size:12px; text-align:left;" class="table-fixed">
                <thead>
                    <tr style="background:#0F172A; color:#F8FAFC; text-transform:uppercase; font-size:10px; font-weight:700; letter-spacing:0.05em;">
                        <th style="padding:10px 10px; width:5%; text-align:center;">No</th>
                        <th style="padding:10px 10px; width:22%;">Item Code</th>
                        <th style="padding:10px 10px; width:9%; text-align:center;">Gudang</th>
                        <th style="padding:10px 10px; width:12%; text-align:right;">Total Qty</th>
                        <th style="padding:10px 10px; width:28%;">Pallet Terkait</th>
                        <th style="padding:10px 10px; width:10%; text-align:center;">Baris</th>
                        <th style="padding:10px 10px; width:14%; text-align:center;">Status SAP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($summaryData['by_item'] as $index => $row)
                        <tr style="border-bottom:1px solid #F1F5F9;" class="hover:bg-slate-50 transition-colors">
                            <td style="padding:10px 10px; text-align:center; color:#94A3B8; font-weight:600;">{{ $index + 1 }}</td>
                            <td style="padding:10px 10px; font-weight:700; color:#0F172A; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="{{ $row['item_code'] }}">
                                {{ $row['item_code'] }}
                            </td>
                            <td style="padding:10px 10px; text-align:center;">
                                <span style="background:#F1F5F9; color:#334155; padding:2px 8px; border-radius:4px; font-weight:700; font-size:11px;">
                                    {{ $row['warehouse'] }}
                                </span>
                            </td>
                            <td style="padding:10px 10px; text-align:right; font-weight:700; font-size:13px; color:#0F172A;">
                                {{ number_format($row['total_quantity']) }} <span style="font-size:10px; font-weight:600; color:#94A3B8;">pcs</span>
                            </td>
                            <td style="padding:10px 10px; font-family:monospace; font-size:11px; color:#475569; word-break:break-word;">
                                {{ $row['pallet_list_str'] }}
                                <span style="display:inline-block; background:#F1F5F9; color:#334155; font-family:sans-serif; font-weight:700; font-size:10px; padding:1px 6px; border-radius:4px; margin-left:4px;">
                                    {{ $row['pallet_count'] }} pallet
                                </span>
                            </td>
                            <td style="padding:10px 10px; text-align:center; font-weight:600; color:#475569;">
                                {{ $row['box_count'] }} baris
                            </td>
                            <td style="padding:10px 10px; text-align:center;">
                                <span class="{{ $row['status_class'] }}"
                                      style="display:inline-block; padding:3px 10px; border-radius:4px; font-size:11px; font-weight:700; border-width:1px; border-style:solid;">
                                    {{ $row['status_label'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding:40px; text-align:center; color:#64748B; font-weight:600;">
                                Tidak ada data item untuk tanggal {{ \Carbon\Carbon::parse($summaryData['target_date'])->format('d/m/Y') }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @elseif($viewMode === 'detail')
            {{-- Mode: Semua Baris (Detail) --}}
            <table style="width:100%; border-collapse:collapse; font-size:12px; text-align:left;" class="table-fixed">
                <thead>
                    <tr style="background:#0F172A; color:#F8FAFC; text-transform:uppercase; font-size:10px; font-weight:700; letter-spacing:0.05em;">
                        <th style="padding:10px 10px; width:5%; text-align:center;">No</th>
                        <th style="padding:10px 10px; width:18%;">Pallet ID</th>
                        <th style="padding:10px 10px; width:14%;">No. SPK</th>
                        <th style="padding:10px 10px; width:23%;">Item Code</th>
                        <th style="padding:10px 10px; width:9%; text-align:center;">Gudang</th>
                        <th style="padding:10px 10px; width:11%; text-align:right;">Quantity</th>
                        <th style="padding:10px 10px; width:11%; text-align:center;">Status SAP</th>
                        <th style="padding:10px 10px; width:9%;">Waktu Sync</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($summaryData['by_detail'] as $index => $row)
                        <tr style="border-bottom:1px solid #F1F5F9;" class="hover:bg-slate-50 transition-colors">
                            <td style="padding:10px 10px; text-align:center; color:#94A3B8; font-weight:600;">{{ $index + 1 }}</td>
                            <td style="padding:10px 10px; font-family:monospace; font-weight:700; color:#0F172A;">
                                <a href="{{ route('wms.sap-sync-monitor-delivery', ['search' => $row->pallet_id]) }}"
                                   target="_blank"
                                   style="color:#1D4ED8; text-decoration:underline; text-underline-offset:2px;"
                                   title="Cek di SAP Sync Monitor">
                                    {{ $row->pallet_id }}
                                </a>
                            </td>
                            <td style="padding:10px 10px; font-family:monospace; font-weight:600; color:#334155;">{{ $row->spk_no ?: '-' }}</td>
                            <td style="padding:10px 10px; font-weight:600; color:#334155;">{{ $row->item_code ?: '-' }}</td>
                            <td style="padding:10px 10px; text-align:center;">
                                <span style="background:#F1F5F9; color:#334155; padding:2px 8px; border-radius:4px; font-weight:700; font-size:11px;">
                                    {{ $row->warehouse_norm }}
                                </span>
                            </td>
                            <td style="padding:10px 10px; text-align:right; font-weight:700; color:#0F172A;">{{ number_format($row->qty) }} pcs</td>
                            <td style="padding:10px 10px; text-align:center;">
                                <span class="{{ $row->status_class }}"
                                      style="display:inline-block; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:700; border-width:1px; border-style:solid;">
                                    {{ $row->status_label }}
                                </span>
                            </td>
                            <td style="padding:10px 10px; font-size:11px; color:#64748B;">{{ $row->time_formatted }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="padding:40px; text-align:center; color:#64748B; font-weight:600;">
                                Tidak ada data detail untuk tanggal {{ \Carbon\Carbon::parse($summaryData['target_date'])->format('d/m/Y') }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @elseif($viewMode === 'verify')
            {{-- Mode: Verifikasi SAP --}}
            <div style="padding:18px; border-bottom:1px solid #E2E8F0; background:#F8FAFC;" class="no-print">
                <div style="display:grid; grid-template-columns:1fr 320px; gap:16px; align-items:start;">
                    <div>
                        <label for="sap-raw-paste" style="display:block; font-size:11px; font-weight:700; text-transform:uppercase; color:#475569; margin-bottom:6px;">
                            Paste Data dari SAP / Excel (Summary Item atau Detail Pallet PLT-...)
                        </label>
                        <textarea id="sap-raw-paste"
                                  wire:model="sapRawText"
                                  rows="4"
                                  placeholder="Mendukung format Summary (# | Posting Date | Item Code | Description | Total QTY | Filter | Warehouse Code) maupun Detail (# | Document Number | Posting Date | Remarks PLT-... | Item Code | Description | Quantity | Filter | Warehouse Code)"
                                  style="width:100%; font-family:monospace; font-size:11px; padding:10px; border:1px solid #CBD5E1; border-radius:6px; background:#fff; outline:none; resize:vertical;"></textarea>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:10px; background:#fff; border:1px solid #E2E8F0; border-radius:6px; padding:12px;">
                        <div>
                            <label for="sap-file-upload" style="display:block; font-size:11px; font-weight:700; text-transform:uppercase; color:#475569; margin-bottom:6px;">
                                Upload File Excel / CSV SAP
                            </label>
                            <input id="sap-file-upload"
                                   type="file"
                                   wire:model="sapFile"
                                   accept=".xlsx,.xls,.csv,.txt,.tsv"
                                   style="font-size:11px; width:100%;">
                            <div wire:loading wire:target="sapFile" style="font-size:11px; color:#2563EB; font-weight:600; margin-top:4px;">
                                Membaca file SAP...
                            </div>
                        </div>

                        <div style="display:flex; gap:8px; margin-top:4px;">
                            <button type="button"
                                    wire:click="runSapVerification"
                                    wire:loading.attr="disabled"
                                    style="flex:1; background:#0F172A; color:#fff; border:none; padding:8px 12px; border-radius:6px; font-size:12px; font-weight:700; cursor:pointer;">
                                Verifikasi Qty
                            </button>
                            @if($hasVerified || $sapRawText !== '')
                                <button type="button"
                                        wire:click="clearSapVerification"
                                        style="background:#fff; color:#475569; border:1px solid #CBD5E1; padding:8px 12px; border-radius:6px; font-size:12px; font-weight:700; cursor:pointer;">
                                    Reset
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

                @if($verifyError)
                    <div style="margin-top:10px; padding:10px 12px; background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; border-radius:6px; font-size:12px; font-weight:600;">
                        {{ $verifyError }}
                    </div>
                @endif
            </div>

            @if($hasVerified)
                @php
                    $vStats = $verificationResult['stats'];
                    $vRows = $verificationResult['rows'];
                @endphp
                <div style="padding:14px 16px; border-bottom:1px solid #E2E8F0; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; background:#fff;">
                    <div style="display:flex; gap:18px; flex-wrap:wrap; align-items:center; font-size:12px;">
                        <div>
                            <span style="display:inline-block; padding:3px 8px; border-radius:4px; font-size:11px; font-weight:700; background:#F1F5F9; color:#0F172A; border:1px solid #CBD5E1;">
                                Mode: {{ $verificationResult['match_mode'] === 'pallet' ? 'Per Pallet + Item' : 'Per Item Code' }}
                            </span>
                        </div>
                        <div>
                            <span style="color:#64748B;">Total Qty MES:</span>
                            <strong style="color:#0F172A; font-size:14px;">{{ number_format($vStats['mes_total_qty']) }} pcs</strong>
                        </div>
                        <div>
                            <span style="color:#64748B;">Total Qty SAP:</span>
                            <strong style="color:#2563EB; font-size:14px;">{{ number_format($vStats['sap_total_qty']) }} pcs</strong>
                        </div>
                        <div>
                            <span style="color:#64748B;">Selisih Total:</span>
                            <strong style="font-size:14px; color:{{ abs($vStats['diff_total_qty']) < 0.0001 ? '#15803D' : '#B91C1C' }};">
                                {{ $vStats['diff_total_qty'] > 0 ? '+' : '' }}{{ number_format($vStats['diff_total_qty']) }} pcs
                            </strong>
                        </div>
                    </div>

                    <div style="display:flex; gap:6px; flex-wrap:wrap;" class="no-print">
                        @php
                            $vTabs = [
                                'all' => 'Semua (' . ($vStats['match_count'] + $vStats['mismatch_count'] + $vStats['only_mes_count'] + $vStats['only_sap_count']) . ')',
                                'issues' => 'Bermasalah (' . ($vStats['mismatch_count'] + $vStats['only_mes_count'] + $vStats['only_sap_count']) . ')',
                                'match' => 'Cocok (' . $vStats['match_count'] . ')',
                                'mismatch' => 'Selisih Qty (' . $vStats['mismatch_count'] . ')',
                                'only_mes' => 'Hanya di MES (' . $vStats['only_mes_count'] . ')',
                                'only_sap' => 'Hanya di SAP (' . $vStats['only_sap_count'] . ')',
                            ];
                        @endphp
                        @foreach($vTabs as $tabKey => $tabLabel)
                            <button type="button"
                                    wire:click="$set('verifyFilter', '{{ $tabKey }}')"
                                    style="font-size:11px; font-weight:700; padding:5px 10px; border-radius:5px; cursor:pointer; border:1px solid {{ $verifyFilter === $tabKey ? '#0F172A' : '#CBD5E1' }}; background:{{ $verifyFilter === $tabKey ? '#0F172A' : '#fff' }}; color:{{ $verifyFilter === $tabKey ? '#fff' : '#334155' }};">
                                {{ $tabLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <table style="width:100%; border-collapse:collapse; font-size:12px; text-align:left;" class="table-fixed">
                    <thead>
                        <tr style="background:#0F172A; color:#F8FAFC; text-transform:uppercase; font-size:10px; font-weight:700; letter-spacing:0.05em;">
                            <th style="padding:10px 10px; width:4%; text-align:center;">No</th>
                            <th style="padding:10px 10px; width:15%;">{{ $verificationResult['match_mode'] === 'pallet' ? 'Pallet ID' : 'Jml Pallet' }}</th>
                            <th style="padding:10px 10px; width:18%;">Item Code</th>
                            <th style="padding:10px 10px; width:8%; text-align:center;">Gudang</th>
                            <th style="padding:10px 10px; width:12%;">Doc SAP</th>
                            <th style="padding:10px 10px; width:10%; text-align:right;">Qty MES</th>
                            <th style="padding:10px 10px; width:10%; text-align:right;">Qty SAP</th>
                            <th style="padding:10px 10px; width:9%; text-align:right;">Selisih</th>
                            <th style="padding:10px 10px; width:14%;">Status Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vRows as $index => $vRow)
                            @php
                                $badgeBg = match($vRow['status']) {
                                    'match' => 'background:#ECFDF5; color:#065F46; border:1px solid #A7F3D0;',
                                    'mismatch' => 'background:#FEF2F2; color:#991B1B; border:1px solid #FECACA;',
                                    'only_mes' => 'background:#FFFBEB; color:#92400E; border:1px solid #FDE68A;',
                                    default => 'background:#F1F5F9; color:#334155; border:1px solid #CBD5E1;',
                                };
                            @endphp
                            <tr style="border-bottom:1px solid #F1F5F9;" class="hover:bg-slate-50 transition-colors">
                                <td style="padding:9px 10px; text-align:center; color:#94A3B8; font-weight:600;">{{ $index + 1 }}</td>
                                <td style="padding:9px 10px; font-family:monospace; font-weight:700; color:#0F172A;">
                                    @if($verificationResult['match_mode'] === 'pallet')
                                        <a href="{{ route('wms.sap-sync-monitor-delivery', ['search' => $vRow['pallet_id']]) }}"
                                           target="_blank"
                                           style="color:#1D4ED8; text-decoration:underline; text-underline-offset:2px;"
                                           title="Cek di SAP Sync Monitor">
                                            {{ $vRow['pallet_id'] }}
                                        </a>
                                    @else
                                        {{ $vRow['pallet_id'] }}
                                    @endif
                                </td>
                                <td style="padding:9px 10px; font-weight:600; color:#334155; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="{{ $vRow['item_code'] }}">{{ $vRow['item_code'] }}</td>
                                <td style="padding:9px 10px; text-align:center; font-weight:700; font-size:11px; color:#475569;">{{ $vRow['warehouse'] }}</td>
                                <td style="padding:9px 10px; font-family:monospace; font-size:11px; color:#475569;">{{ $vRow['doc_nums_str'] }}</td>
                                <td style="padding:9px 10px; text-align:right; font-weight:700; color:#0F172A;">
                                    {{ $vRow['mes_qty'] !== null ? number_format($vRow['mes_qty']) : '—' }}
                                </td>
                                <td style="padding:9px 10px; text-align:right; font-weight:700; color:#2563EB;">
                                    {{ $vRow['sap_qty'] !== null ? number_format($vRow['sap_qty']) : '—' }}
                                </td>
                                <td style="padding:9px 10px; text-align:right; font-weight:700; color:{{ abs($vRow['diff']) < 0.0001 ? '#15803D' : '#B91C1C' }};">
                                    {{ $vRow['diff'] > 0 ? '+' : '' }}{{ number_format($vRow['diff']) }}
                                </td>
                                <td style="padding:9px 10px;">
                                    <span style="display:inline-block; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:700; {{ $badgeBg }}">
                                        {{ $vRow['status_label'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" style="padding:36px; text-align:center; color:#64748B; font-weight:600;">
                                    Tidak ada baris hasil verifikasi untuk filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <div style="padding:40px; text-align:center; color:#64748B; font-size:13px;">
                    Paste tabel dari SAP Business One atau upload file Excel/CSV di atas lalu klik <strong>Verifikasi Qty</strong> untuk mencocokkan data delivery MES tanggal <strong>{{ \Carbon\Carbon::parse($summaryData['target_date'])->format('d/m/Y') }}</strong>.
                </div>
            @endif
        @endif

        {{-- Footer Stats Bar --}}
        @php
            $footerDisplayCount = match ($viewMode) {
                'pallet' => count($summaryData['by_pallet']),
                'item' => count($summaryData['by_item']),
                'verify' => $hasVerified ? count($verificationResult['rows']) : 0,
                default => count($summaryData['by_detail']),
            };
        @endphp
        <div style="background:#F8FAFC; border-top:1px solid #E8E4DC; padding:10px 16px; display:flex; justify-content:space-between; align-items:center; font-size:12px; color:#64748B;">
            <div>
                Menampilkan <strong>{{ $footerDisplayCount }}</strong> data |
                Total: <strong>{{ number_format($summaryData['stats']['total_pallets']) }} Pallet</strong> /
                <strong>{{ number_format($summaryData['stats']['total_qty']) }} pcs</strong>
            </div>
            <div style="font-weight:600;">
                Terkirim: <span style="color:#15803D;">{{ number_format($summaryData['stats']['sent_qty']) }} pcs</span>
                @if($summaryData['stats']['pending_qty'] > 0)
                    | Belum Terkirim: <span style="color:#C2410C;">{{ number_format($summaryData['stats']['pending_qty']) }} pcs</span>
                @endif
            </div>
        </div>
    </div>

    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            .print-only {
                display: block !important;
            }
            body {
                background: #fff !important;
                padding: 0 !important;
            }
            table {
                font-size: 10px !important;
            }
            th, td {
                padding: 4px 6px !important;
            }
        }
    </style>
</div>
