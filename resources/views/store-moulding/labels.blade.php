<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Label Store Moulding IN-{{ $header->id }}</title>
    <style>
        @page { size: 30mm 20mm; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; font: 6.5px/1.15 Arial, sans-serif; }
        .label {
            width: 30mm; height: 20mm; padding: .5mm .6mm;
            display: grid; grid-template-columns: 13mm minmax(0, 1fr);
            grid-template-rows: 4mm 14.5mm; column-gap: .5mm;
            align-items: center; overflow: hidden; break-inside: avoid;
        }
        strong { grid-column: 1 / -1; text-align: center; font-size: 8px; }
        img { width: 13mm; height: 13mm; }
        p, strong { margin: 0; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
        .qty { font-weight: bold; white-space: normal; overflow-wrap: anywhere; }
        @media screen {
            body { padding: 16px; background: #eef2f6; text-align: center; }
            .label { margin: 12px auto; background: white; text-align: left; outline: 1px solid #cbd5e1; }
        }
        @media print { button { display: none; } .label + .label { break-before: page; } }
    </style>
</head>
<body>
    <button type="button" onclick="window.print()">Cetak Label 30 × 20 mm</button>
    @foreach($packages as $package)
        @php
            $qr = new \Endroid\QrCode\QrCode(data: 'SM-'.$package->label_id, size: 240, margin: 16);
            $image = base64_encode((new \Endroid\QrCode\Writer\SvgWriter())->write($qr)->getString());
        @endphp
        <section class="label">
            <strong>{{ $package->item_code }}</strong>
            <img src="data:image/svg+xml;base64,{{ $image }}" alt="QR Store Moulding">
            <div>
                <p>{{ $package->item_name }}</p>
                <p class="qty">Qty Awal {{ $package->received_qty / 1000 }} {{ $package->uom }}</p>
                <p>IN-{{ $header->id }}</p>
                <p>{{ $package->location }}</p>
                @if($package->lot_number)<p>Lot {{ $package->lot_number }}</p>@endif
            </div>
        </section>
    @endforeach
</body>
</html>
