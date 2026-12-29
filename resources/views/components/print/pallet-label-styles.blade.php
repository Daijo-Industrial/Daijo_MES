    <style>
        @page {
            size: portrait;
            margin: 0;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        html, body {
            margin: 0;
            padding: 0;
            background: #fff;
            font-family: Arial, Helvetica, sans-serif;
            color: #000;
            width: 100%;
        }

        .page-wrapper {
            width: 96mm;
            max-width: 96mm;
            margin: 0 auto;
            padding: 2mm 0;
            background: #fff;
            box-sizing: border-box;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        .label-card {
            border: 2.5px solid #000;
            border-radius: 8px;
            padding: 8px 10px;
            width: 100%;
            background: #fff;
            box-sizing: border-box;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 4px;
            margin-bottom: 5px;
        }
        .header h2 {
            font-size: 11px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header p {
            font-size: 7.5px;
            font-weight: bold;
            color: #333;
            margin-top: 1px;
        }

        /* Area Kosong Khusus Tempel Stiker FIFO */
        .fifo-sticker-zone {
            border: 1.5px dashed #475569;
            border-radius: 6px;
            height: 17mm;
            margin-bottom: 5px;
            background: #fff;
        }

        .pallet-banner {
            background: #f1f5f9;
            border: 1.5px solid #000;
            border-radius: 6px;
            text-align: center;
            padding: 4px;
            margin-bottom: 5px;
        }
        .pallet-banner .lbl {
            font-size: 7px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #475569;
        }
        .pallet-banner .val {
            font-size: 15px;
            font-weight: 900;
            font-family: 'Courier New', Courier, monospace;
            color: #0f172a;
        }

        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
        }
        .details-table td {
            padding: 3px 2px;
            vertical-align: top;
            border-bottom: 1px dashed #cbd5e1;
        }
        .details-table tr:last-child td {
            border-bottom: none;
        }
        .details-table .lbl {
            font-size: 8px;
            font-weight: 900;
            text-transform: uppercase;
            color: #334155;
            width: 32%;
        }
        .details-table .val {
            font-size: 10px;
            font-weight: 900;
            color: #000;
        }
        .details-table .val-code {
            font-family: 'Courier New', Courier, monospace;
            font-size: 11px;
        }
        .details-table .val-slot {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            font-weight: 900;
            text-decoration: underline;
        }

        .qr-section {
            display: flex;
            justify-content: space-around;
            align-items: center;
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
            padding: 5px 0;
            margin-bottom: 4px;
            background: #fafafa;
        }
        .qr-box {
            text-align: center;
            width: 48%;
        }
        .qr-box img {
            width: 72px;
            height: 72px;
            display: block;
            margin: 2px auto;
        }
        .qr-title {
            font-size: 7px;
            font-weight: 900;
            text-transform: uppercase;
        }
        .qr-sub {
            font-size: 6.5px;
            font-weight: bold;
            font-family: monospace;
            word-break: break-all;
        }

        .footer {
            padding-top: 3px;
            font-size: 7.5px;
            font-weight: bold;
            display: flex;
            justify-content: space-between;
            color: #334155;
        }

        @media print {
            .no-print {
                display: none !important;
            }
            html, body {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                background: #fff !important;
                overflow: visible !important;
            }
            .page-wrapper {
                padding: 2mm 0 !important;
                width: 96mm !important;
                max-width: 96mm !important;
                margin: 0 auto !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .label-card {
                width: 100% !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
        }
    </style>
