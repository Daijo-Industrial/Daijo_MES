<?php

namespace Database\Seeders;

use App\Models\AssemblyLineOperator;
use Illuminate\Database\Seeder;

class AssemblyLineOperatorSeeder extends Seeder
{
    public function run(): void
    {
        $operators = [
            ['MARLINA', 'MARLINA', 'F'],
            ['WAGIARSIH', 'WAGIARSIH', 'F'],
            ['MUD IM', 'MUD IM', 'M'],
            ['DJOKO', 'DJOKO DWI AKDIYANTO', 'M'],
            ['TRIYONO', 'TRIYONO', 'M'],
            ['DARTA', 'DARTA', 'M'],
            ['SUHERMAN', 'SUHERMAN', 'M'],
            ['SUHARJA', 'SUHARJA', 'M'],
            ['SYAIFUL', 'SYAIFUL HADI', 'M'],
            ['SURANTO', 'SURANTO', 'M'],
            ['IYAN', 'SUPRIYANTO', 'M'],
            ['YANI', 'AHMAD YANI', 'M'],
            ['HERRY', 'HERIYANTO KURNIAWAN', 'M'],
            ['HARNO', 'HARNO TRIHANDOYO', 'M'],
            ['NURHADI', 'NURHADI', 'M'],
            ['ILYAS', 'ILYAS', 'M'],
            ['MARULI', 'MARULI HALOHO', 'M'],
            ['SODIQ', 'MUHAMMAD SODIQ', 'M'],
            ['SYAMSUDIN', 'SYAMSUDIN', 'M'],
            ['TARA', 'HITARAWATI TUALEKA', 'F'],
            ['SUSI', 'SUSI SAPITRI', 'F'],
            ['NANANG', 'NANANG KOSIM', 'M'],
            ['ENDANG', 'ENDANG RACHMAN', 'M'],
            ['ANDRI', 'FITRI ANDRIANI', 'F'],
            ['RINI', 'RINI PUJIASTUTI', 'F'],
            ['RAHMA', 'RAHMAWATI', 'F'],
            ['ROHANA', 'ROHANA FITRIYANI', 'F'],
            ['DIAN', 'DIAN PRAVITASARI', 'F'],
            ['SRI', 'SRI ROHMAYANI', 'F'],
            ['ARIS', 'ARIS SARYOKO', 'M'],
            ['HASAN', 'HASANUDIN', 'M'],
            ['JUANDA', 'AHMAD JUANDA', 'M'],
            ['SITI', 'SITI SULIMAH', 'F'],
            ['LUKMAN', 'LUKMAN NUL HAKIM', 'M'],
            ['IQBAL', 'IQBAL FADULLOH', 'M'],
            ['SYAFEI', 'NUR SYAFEI', 'M'],
            ['LUSI', 'LUSIAWATI', 'F'],
            ['AGUNG', 'AGUNG DWI LAKSONO', 'M'],
            ['FAJAR', 'FAJAR EKO PRASETIAWAN', 'M'],
            ['SHIHAB', 'SHIBABUDDIN', 'M'],
            ['ALLEAN', 'ALLEAN MELANIA', 'F'],
            ['AINUN', 'AINUM RACHIM', 'F'],
            ['WINDA', 'WINDA OKTAVIYANI', 'F'],
            ['SHELA', 'SHELA YUNITA', 'F'],
            ['INDAH', 'INDAH AYU KARTINI', 'F'],
            ['ARIF', 'M ARIF ZAINUDIN', 'M'],
            ['GUGUN', 'AA GUGUN WIRAGUNA', 'M'],
            ['PUTRA', 'PUTRA ARDI PRATAMA', 'M'],
            ['IPNU', 'IPNU SETYO', 'M'],
            ['IRVAN', 'IRVAN HARDIANSYAH', 'M'],
            ['BERTHA', 'BERTHA LIFIA SUMAYKU', 'F'],
            ['ALFIN', 'ALFIN HIDAYATULLOH', 'M'],
            ['AYU', 'RAHAYU UTAMI', 'F'],
            ['GALIH', 'GALIH SUKMA', 'M'],
            ['JAZIL', 'JAZIL ANWAR KHUZAIMI', 'M'],
            ['KAUTSAR', 'KAUTSAR NAUFALDI', 'M'],
            ['AHMAD', 'AHMAD RIYADI', 'M'],
            ['ALDI', 'ALDI HERMAWAN', 'M'],
            ['AKBAR', 'AKBAR RINALDO', 'M'],
            ['DADAN', 'DADAN RAMDANI', 'M'],
            ['IKHWAL', 'MOH IKWAL', 'M'],
            ['ZAHRA', 'NURUL ZAHRA', 'M'],
            ['ALIF', 'ALIF', null],
            ['IRPAN', 'IRPAN', null],
            ['RAMDHAN', 'RAMDHAN', null],
            ['RAFI', 'RAFI', null],
            ['RAMDAN', 'RAMDAN', null],
            ['BILLION', 'BILLION', null],
            ['JOSHUA', 'JOSHUA', null],
            ['ANDRE', 'ANDRE', null],
            ['CINTA', 'CINTA', null],
            ['FLO', 'FLO', null],
            ['ZAKY', 'ZAKY', null],
            ['NISA', 'NISA', null],
            ['ELZA', 'ELZA', null],
            ['REYNALDI', 'REYNALDI', null],
        ];

        foreach ($operators as [$nickname, $fullName, $gender]) {
            AssemblyLineOperator::updateOrCreate(
                ['nickname' => $nickname, 'full_name' => $fullName],
                [
                    'gender' => $gender,
                    'role_type' => 'operator',
                    'is_active' => true,
                ]
            );
        }
    }
}
