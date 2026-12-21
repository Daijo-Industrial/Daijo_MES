<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class MaterialArrivalLabelController extends Controller
{
    public function create(): View
    {
        return view('material-warehouse.arrival-label-create');
    }

    public function preview(Request $request): View
    {
        $materialName = $request->input('material_name');
        if (is_int($materialName) || is_float($materialName)) {
            $request->merge(['material_name' => (string) $materialName]);
        }

        $label = $request->validate([
            'material_name' => ['required', 'string', 'max:120', 'not_regex:/[\t\r\n]/'],
            'batch_lot' => ['required', 'string', 'max:64', 'not_regex:/[\t\r\n]/'],
            'arrival_date' => ['required', 'date_format:Y-m-d'],
        ]);

        $arrivalDate = CarbonImmutable::createFromFormat('Y-m-d', $label['arrival_date'])->format('d/m/Y');
        $payload = implode("\t", [$label['material_name'], $label['batch_lot'], $arrivalDate]);
        $qr = (new SvgWriter)->write(new QrCode(data: $payload, size: 240, margin: 16));

        return view('material-warehouse.arrival-label-print', [
            'label' => $label,
            'arrivalDate' => $arrivalDate,
            'qrUri' => $qr->getDataUri(),
        ]);
    }
}
