<?php

namespace Database\Seeders;

use App\Models\SecondProcessDefectCatalog;
use Illuminate\Database\Seeder;

class AssemblyDefectCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $defects = [
            'ABSORB',
            'AMPLASAN',
            'BENDING',
            'BLISTER',
            'BUBBLE',
            'BURRY',
            'CORROSIVE',
            'CRACKING',
            'DENTED',
            'DIRTY',
            'DISCOLOR',
            'BLACK DOT',
            'DUST SPRAY',
            'EMBOLESS',
            'FINGER',
            'FLASHING',
            'FLOW',
            'GERIGI',
            'GAS MARK',
            'HAIRMARK',
            'KUSAM',
            'KONTAMINASI',
            'LEMBAB',
            'OIL',
            'ORANGE SKIN',
            'OVER CUT',
            'OVER GLOSS',
            'OVER SPRAY',
            'PARTING LINE',
            'PEEL OFF',
            'PIN MARK',
            'POPPING',
            'SAGGING',
            'SANDING',
            'SCRATCH',
            'SINK MARK',
            'SPRAY KERING',
            'UNDER SPRAY',
            'WELD LINE',
            'PRINTING',
            'OVER PRIMER',
            'EXCESS',
            'OVERWEIGHT',
            'BOR NO CENTER',
            'TAPE OVER',
            'OVER MELTING',
            'GAP',
            'OVER BUFFING',
            'PLANTING',
            'SHORT MOLD',
            'DIRTY INK',
            'OVER GRINDING',
            'SMEAR',
            'WHITE MARK',
            'PATAH PIN',
            'BUFFING ULANG',
            'SHINING',
        ];

        foreach ($defects as $name) {
            SecondProcessDefectCatalog::firstOrCreate(
                ['name' => strtoupper(trim($name))],
                ['is_active' => true]
            );
        }
    }
}
