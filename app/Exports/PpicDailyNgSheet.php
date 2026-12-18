<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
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
        $schedules = [];
        $totalsByType = [];

        foreach ($this->plans as $plan) {
            $byType = [];
            $totalRecorded = 0;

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
                    $byType[$type] = ($byType[$type] ?? 0) + $quantity;
                    $classified += $quantity;
                }

                if ($recorded > $classified) {
                    $byType['Jenis tidak tercatat'] =
                        ($byType['Jenis tidak tercatat'] ?? 0) + $recorded - $classified;
                }
            }

            foreach ($byType as $type => $quantity) {
                $totalsByType[$type] = ($totalsByType[$type] ?? 0) + $quantity;
            }

            $item = $plan->masterItem;
            $schedules[] = [
                'identity' => [
                    Carbon::parse($plan->schedule_date)->format('d-M-y'),
                    strtoupper($item?->customer?->customer_name ?? $item?->customer_code ?? '-'),
                    $plan->user?->name ?? 'MC-UNK',
                    $item?->part_no ?? $plan->item_code,
                    $item?->part_name ?? $item?->item_name ?? '-',
                    $plan->shift ?? 1,
                    $plan->id,
                ],
                'byType' => $byType,
                'total' => $totalRecorded,
            ];
        }

        ksort($totalsByType, SORT_NATURAL | SORT_FLAG_CASE);
        $types = array_keys($totalsByType);
        $rows = [
            ['RINCIAN NG PER SCHEDULE'],
            ['TANGGAL PRODUKSI: '.Carbon::parse($this->date)->format('d-M-Y')],
            ['DATE', "CUST’M", 'MC', 'PART NO.', 'PART NAME', 'SHIFT', 'ID SCHEDULE', ...$types, 'TOTAL NG (PCS)'],
        ];

        foreach ($schedules as $schedule) {
            $quantities = array_map(fn ($type) => $schedule['byType'][$type] ?? 0, $types);
            $rows[] = [...$schedule['identity'], ...$quantities, $schedule['total']];
        }

        $rows[] = [
            'TOTAL',
            null, null, null, null, null, null,
            ...array_values($totalsByType),
            array_sum(array_column($schedules, 'total')),
        ];

        return $rows;
    }

    public function columnWidths(): array
    {
        return ['A' => 16, 'B' => 30, 'C' => 14, 'D' => 24, 'E' => 48, 'F' => 10, 'G' => 16];
    }

    public function styles(Worksheet $sheet): array
    {
        $lastColumn = $sheet->getHighestColumn();
        $lastRow = $sheet->getHighestRow();
        $lastColumnIndex = Coordinate::columnIndexFromString($lastColumn);

        for ($column = 8; $column <= $lastColumnIndex; $column++) {
            $letter = Coordinate::stringFromColumnIndex($column);
            $sheet->getColumnDimension($letter)->setWidth(19);
            for ($row = 4; $row <= $lastRow; $row++) {
                $cell = $sheet->getCell($letter.$row);
                $cell->setValueExplicit((int) $cell->getValue(), DataType::TYPE_NUMERIC);
            }
        }

        $sheet->freezePane('F4');
        $sheet->getRowDimension(3)->setRowHeight(32);
        $sheet->getStyle('A3:'.$lastColumn.'3')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1E3A5F']],
            'alignment' => ['wrapText' => true, 'vertical' => 'center'],
        ]);
        $sheet->getStyle($lastColumn.'4:'.$lastColumn.$lastRow)->getFont()->setBold(true);

        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            $lastRow => [
                'font' => ['bold' => true],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'DBEAFE']],
            ],
        ];
    }
}
