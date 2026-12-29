<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Label Pallet FG - {{ $palletForm->pallet_id }}</title>
    @include('components.print.pallet-label-styles')
    <style>
        @page { size: 100mm 150mm; margin: 0; }
        .details-table { table-layout: fixed; }
        .detail-value { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .barcode-linear { border-left: 1.5px dashed #cbd5e1; }
        .barcode-linear .barcode-image { display: block; width: 34mm; height: 12mm; margin: 4px auto; }
        .qr-box .scanner-qr { width: 22mm; height: 22mm; }
        .print-button { position: fixed; top: 12px; right: 12px; padding: 10px 18px; background: #059669; color: white; border: 0; border-radius: 8px; cursor: pointer; font-weight: bold; }
    </style>
</head>
<body>
    <button type="button" class="no-print print-button" onclick="window.print()">Cetak Label 100 × 150 mm</button>

    @php
        $palletId = $palletForm->pallet_id;
        $qr = new \Endroid\QrCode\QrCode(data: $palletId, size: 240, margin: 16);
        $qrImage = base64_encode((new \Endroid\QrCode\Writer\SvgWriter())->write($qr)->getString());
        $linearBarcode = base64_encode(DNS1D::getBarcodeSVG($palletId, 'C128', 2, 55, 'black', false));
        $warehouse = $palletForm->position?->rack?->warehouse;
    @endphp

    <div class="page-wrapper">
        <div class="label-card">
            <div class="fifo-sticker-zone"></div>
            <div class="header">
                <h2>DAIJO MES — FINISHED GOODS PALLET LABEL</h2>
                <p>PT. DAIJO INDUSTRIAL — FINISHED GOODS WAREHOUSE</p>
            </div>
            <div class="pallet-banner">
                <div class="lbl">UNIT PALLET ID</div>
                <div class="val">{{ $palletId }}</div>
            </div>

            <table class="details-table">
                <tr><td class="lbl">Branch / Gudang</td><td class="val"><span class="detail-value">{{ $warehouse?->whse_name ?? $palletForm->plant }}</span></td></tr>
                <tr><td class="lbl">Part No.</td><td class="val val-code"><span class="detail-value">{{ $palletForm->part_no ?: '—' }}</span></td></tr>
                <tr><td class="lbl">Model</td><td class="val"><span class="detail-value">{{ $palletForm->model_name ?: '—' }}</span></td></tr>
                <tr><td class="lbl">Current Qty</td><td class="val">{{ number_format($palletForm->total_pallet_qty) }} PCS · {{ number_format($palletForm->box_qty) }} BOX</td></tr>
                <tr><td class="lbl">Slot Rak</td><td class="val val-slot"><span class="detail-value">{{ $palletForm->position?->position_code ?? 'UNASSIGNED' }}</span></td></tr>
                <tr><td class="lbl">Lot / MO</td><td class="val"><span class="detail-value">{{ $palletForm->lot_no ?: '—' }}</span></td></tr>
                <tr><td class="lbl">Delivery / Shift</td><td class="val"><span class="detail-value">{{ $palletForm->delivery_name ?: '—' }} / {{ $palletForm->delivery_shift ?: '—' }}</span></td></tr>
            </table>

            <div class="qr-section">
                <div class="qr-box">
                    <div class="qr-title">QR Pallet</div>
                    <img class="scanner-qr" src="data:image/svg+xml;base64,{{ $qrImage }}" alt="QR Pallet">
                </div>
                <div class="qr-box barcode-linear">
                    <div class="qr-title">Barcode Pallet</div>
                    <img class="barcode-image" src="data:image/svg+xml;base64,{{ $linearBarcode }}" alt="Barcode Pallet">
                    <div class="qr-sub">{{ $palletId }}</div>
                </div>
            </div>

            <div class="footer">
                <span>Tgl Produksi {{ $palletForm->prod_date ?: '—' }}</span>
                <span>Daijo MES WMS</span>
            </div>
        </div>
    </div>
</body>
</html>
