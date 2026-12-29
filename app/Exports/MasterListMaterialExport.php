<?php

namespace App\Exports;

use App\Models\MasterListMaterial;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class MasterListMaterialExport extends DefaultValueBinder implements FromQuery, WithColumnFormatting, WithColumnWidths, WithCustomValueBinder, WithHeadings, WithMapping, WithStrictNullComparison
{
    public function __construct(private Builder $materials) {}

    public function query(): Builder
    {
        return $this->materials;
    }

    public function headings(): array
    {
        return ['Item No.', 'Item Description', 'Item Group', 'Preferred Supplier', 'Purchasing UoM', 'Stok Gudang (KG)', 'Visibilitas'];
    }

    /** @param MasterListMaterial $material */
    public function map($material): array
    {
        return [
            $material->item_code,
            $material->item_description,
            $material->item_group,
            $material->preferred_supplier,
            $material->purchasing_uom,
            (float) $material->current_stock,
            $material->is_hidden ? 'Disembunyikan' : 'Tampil',
        ];
    }

    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function columnFormats(): array
    {
        return ['F' => '#,##0.00'];
    }

    public function columnWidths(): array
    {
        return ['A' => 24, 'B' => 55, 'C' => 14, 'D' => 24, 'E' => 19, 'F' => 22, 'G' => 19];
    }
}
