<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PpicDailyNgSheet implements FromArray, WithColumnWidths, WithStrictNullComparison, WithStyles, WithTitle
{
    public function __construct(private Collection $plans, private string $date)
    {
    }

    public function title(): string
    {
        return 'Ringkasan NG';
    }

    public function array(): array
    {
        $totalsByType = [];
        $totalRecorded = 0;

        foreach ($this->plans as $plan) {
            foreach ($plan->hourlyRemarks as $remark) {
                $recorded = (int) $remark->NG;
                $totalRecorded += $recorded;
                $classified = 0;

                foreach ($remark->ngDetails as $detail) {
                    $quantity = (int) $detail->ng_quantity;
                    if ($quantity <= 0) {
                        continue;
                    }

                    $type = $detail->ngType?->ng_type ?: 'Jenis tidak tercatat';
                    $totalsByType[$type] = ($totalsByType[$type] ?? 0) + $quantity;
                    $classified += $quantity;
                }

                if ($recorded > $classified) {
                    $totalsByType['Jenis tidak tercatat'] =
                        ($totalsByType['Jenis tidak tercatat'] ?? 0) + ($recorded - $classified);
                }
            }
        }

        arsort($totalsByType);
        $rows = [
            ['RINGKASAN NG PRODUKSI'],
            ['Tanggal produksi', Carbon::parse($this->date)->format('d-m-Y')],
            ['TOTAL NG PRODUKSI', $totalRecorded],
        ];

        if (array_sum($totalsByType) !== $totalRecorded) {
            $rows[] = ['Total rincian (berbeda dari total produksi)', array_sum($totalsByType)];
        }

        $rows[] = ['Jenis NG', 'Jumlah (pcs)'];

        foreach ($totalsByType as $type => $quantity) {
            $rows[] = [$type, $quantity];
        }

        return $totalsByType === [] ? [...$rows, ['Tidak ada data NG']] : $rows;
    }

    public function columnWidths(): array
    {
        return ['A' => 48, 'B' => 18];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->mergeCells('A1:B1');
        $headerRow = $sheet->getCell('A4')->getValue() === 'Jenis NG' ? 4 : 5;
        foreach ($sheet->getRowIterator(3) as $row) {
            $cell = $sheet->getCell('B'.$row->getRowIndex());
            if (is_numeric($cell->getValue())) {
                $cell->setValueExplicit((int) $cell->getValue(), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
            }
        }
        $sheet->freezePane('A'.($headerRow + 1));
        $sheet->getStyle('A'.$headerRow.':B'.$headerRow)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1E3A5F']],
        ]);

        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            3 => ['font' => ['bold' => true, 'color' => ['rgb' => 'B91C1C']]],
        ];
    }
}
