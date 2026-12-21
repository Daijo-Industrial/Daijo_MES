<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Label Kedatangan Material</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 24px; color: #111827; font: 15px Arial, sans-serif; }
        main { width: 50mm; margin: auto; }
        nav { display: flex; align-items: center; gap: 8px; margin-bottom: 16px; font-size: 13px; }
        a { color: #1d4ed8; }
        button { padding: 6px 8px; cursor: pointer; }
        .label {
            display: grid;
            grid-template-columns: 20mm minmax(0, 1fr);
            align-items: center;
            gap: 1mm;
            width: 50mm;
            height: 30mm;
            padding: 1mm;
            color: #000;
        }
        .details { margin: 0; }
        .details dt { margin-top: 0.6mm; font-size: 5.5pt; line-height: 1; }
        .details dt:first-child { margin-top: 0; }
        .details dd { margin: 0.25mm 0 0; font-size: 7pt; font-weight: bold; line-height: 1.05; overflow-wrap: anywhere; }
        .details--compact dd { font-size: 5.5pt; }
        .label img { display: block; width: 20mm; height: 20mm; }
        @media screen {
            .label { outline: 1px solid #9ca3af; }
        }
        @media print {
            @page { size: 50mm 30mm; margin: 0; }
            html, body { width: 50mm; height: 30mm; margin: 0; }
            main { margin: 0; }
            nav { display: none; }
            .label { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <main>
        <nav aria-label="Aksi label">
            <a href="{{ route('mwh.arrival-label.create') }}">Buat label lain</a>
            <button type="button" onclick="window.print()">Cetak Label</button>
        </nav>
        <article class="label">
            <img src="{{ $qrUri }}" alt="QR data kedatangan material" width="240" height="240">
            <dl @class(['details', 'details--compact' => mb_strlen($label['material_name']) > 42 || mb_strlen($label['batch_lot']) > 24])>
                <dt>Part Number</dt>
                <dd>{{ $label['material_name'] }}</dd>
                <dt>Lot Number</dt>
                <dd>{{ $label['batch_lot'] }}</dd>
                <dt>Incoming Date</dt>
                <dd>{{ $arrivalDate }}</dd>
            </dl>
        </article>
    </main>
</body>
</html>
