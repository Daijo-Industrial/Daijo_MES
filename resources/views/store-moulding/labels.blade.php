<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Label Store Moulding IN-{{ $header->id }}</title>
    <style>
        @page { size: 50mm 30mm; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; font: 8px Arial, sans-serif; }
        .label { width: 49mm; height: 29mm; padding: 1mm; display: grid; grid-template-columns: 18mm minmax(0,1fr); gap: 1mm; align-items: center; overflow: hidden; }
        img { width: 18mm; height: 18mm; }
        p { margin: 1px 0; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
        strong { font-size: 10px; }
        @media print { button { display: none; } .label + .label { break-before: page; } }
    </style>
</head>
<body>
    <button type="button" onclick="window.print()">Cetak Label 50 × 30 mm</button>
    @foreach($packages as $package)
        @php
            $qr = new \Endroid\QrCode\QrCode(data: 'SM-'.$package->label_id, size: 240, margin: 16);
            $image = base64_encode((new \Endroid\QrCode\Writer\SvgWriter())->write($qr)->getString());
        @endphp
        <section class="label">
            <img src="data:image/svg+xml;base64,{{ $image }}" alt="QR Store Moulding">
            <div>
                <p><strong>{{ $package->item_code }}</strong></p>
                <p>{{ $package->item_name }}</p>
                <p>Qty Awal {{ $package->received_qty / 1000 }} {{ $package->uom }}</p>
                <p>IN-{{ $header->id }} · {{ $package->location }}</p>
                @if($package->lot_number)<p>Lot {{ $package->lot_number }}</p>@endif
            </div>
        </section>
    @endforeach
</body>
</html>
