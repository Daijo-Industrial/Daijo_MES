<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Print Label QR Pallet - {{ $pallet->pallet_id }}</title>
    @include('components.print.pallet-label-styles')
</head>
<body>

    <div class="no-print" style="position: fixed; top: 12px; right: 12px; z-index: 9999;">
        <button onclick="window.print()" style="padding: 10px 18px; background: #059669; color: white; border: none; border-radius: 8px; font-weight: bold; font-size: 12px; cursor: pointer; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
            🖨️ Cetak Label (Standar 100x150mm)
        </button>
    </div>

    <div class="page-wrapper">
        <div class="label-card">
            <!-- Area Kosong (Blank Space) Tempat Tempel Stiker FIFO di Paling Atas -->
            <div class="fifo-sticker-zone"></div>

            <div class="header">
                <h2>DAIJO MES — MATERIAL PALLET LABEL</h2>
                <p>PT. DAIJO INDUSTRIAL — MATERIAL WAREHOUSE</p>
            </div>

            <div class="pallet-banner">
                <div class="lbl">UNIT PALLET ID</div>
                <div class="val">{{ $pallet->pallet_id }}</div>
            </div>

            @php
                $writer = new \Endroid\QrCode\Writer\PngWriter();

                $qrText = new \Endroid\QrCode\QrCode(
                    data: $pallet->pallet_id,
                    errorCorrectionLevel: \Endroid\QrCode\ErrorCorrectionLevel::Low,
                    size: 100,
                    margin: 0
                );
                $qrTextBase64 = base64_encode($writer->write($qrText)->getString());

                $qrUrl = \Illuminate\Support\Facades\URL::signedRoute('mwh.public-pallet-lookup', ['palletId' => $pallet->pallet_id]);
                $qrUrlObj = new \Endroid\QrCode\QrCode(
                    data: $qrUrl,
                    errorCorrectionLevel: \Endroid\QrCode\ErrorCorrectionLevel::Low,
                    size: 100,
                    margin: 0
                );
                $qrUrlBase64 = base64_encode($writer->write($qrUrlObj)->getString());
            @endphp

            <table class="details-table">
                <tr>
                    <td class="lbl">BRANCH / GUDANG:</td>
                    <td class="val" style="font-weight: 900;">{{ $pallet->warehouse?->whse_name ?? ($pallet->position?->rack?->warehouse?->whse_name ?? 'GUDANG MATERIAL KBN') }}</td>
                </tr>
                <tr>
                    <td class="lbl">PART CODE:</td>
                    <td class="val val-code">{{ $pallet->item_code }}</td>
                </tr>
                <tr>
                    <td class="lbl">DESKRIPSI:</td>
                    <td class="val" style="font-size: 8.5px;">{{ $pallet->material ? $pallet->material->item_description : '-' }}</td>
                </tr>
                <tr>
                    <td class="lbl">CURRENT QTY:</td>
                    <td class="val">{{ number_format($pallet->current_qty, 2) }} KG</td>
                </tr>
                <tr>
                    <td class="lbl">SLOT RAK:</td>
                    <td class="val val-slot">{{ $pallet->position ? $pallet->position->position_code : ($pallet->initialPosition ? $pallet->initialPosition->position_code : ($pallet->outgoings?->first()?->position?->position_code ?: 'UNASSIGNED')) }}</td>
                </tr>
                <tr>
                    <td class="lbl">LOT / BATCH:</td>
                    <td class="val" style="font-size: 8.5px;">{{ $pallet->lot_no ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="lbl">SUPPLIER:</td>
                    <td class="val" style="font-size: 8px;">{{ $pallet->incomingHeader ? ($pallet->incomingHeader->supplier_name ?: '-') : '-' }}</td>
                </tr>
                <tr>
                    <td class="lbl">NO. PO:</td>
                    <td class="val" style="font-size: 8px;">{{ $pallet->incomingHeader ? ($pallet->incomingHeader->po_number ?: '-') : '-' }}</td>
                </tr>
            </table>

            <div class="qr-section">
                <div class="qr-box">
                    <div class="qr-title" style="color: #000;">OUTGOING / SCANNER</div>
                    <img src="data:image/png;base64,{{ $qrTextBase64 }}" alt="QR Outgoing">
                    <div class="qr-sub">{{ $pallet->pallet_id }}</div>
                </div>

                <div class="qr-box" style="border-left: 1.5px dashed #cbd5e1;">
                    <div class="qr-title" style="color: #059669;">LIVE CHECK (HP)</div>
                    <img src="data:image/png;base64,{{ $qrUrlBase64 }}" alt="QR Live">
                    <div class="qr-sub" style="color: #059669;">SCAN VIA HP</div>
                </div>
            </div>

            <div class="footer">
                <span>Tgl Kedatangan: {{ $pallet->incomingHeader && $pallet->incomingHeader->arrival_date ? $pallet->incomingHeader->arrival_date->format('d M Y') : ($pallet->created_at ? $pallet->created_at->timezone('Asia/Jakarta')->format('d M Y') : now()->timezone('Asia/Jakarta')->format('d M Y')) }}</span>
                <span>Daijo MES WMS</span>
            </div>
        </div>
    </div>

</body>
</html>
