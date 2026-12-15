<?php

namespace Tests\Feature\Assembly;

use App\Models\AssemblyDailyReport;
use App\Models\AssemblyJobMaterial;
use App\Models\AssemblyLineOperator;
use App\Models\AssemblyReportJob;
use App\Models\Permission;
use App\Models\SecondProcessDefectCatalog;
use Database\Seeders\AssemblyDefectCatalogSeeder;
use Database\Seeders\AssemblyLineOperatorSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssemblySchemaAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_are_idempotent_and_deduplicated(): void
    {
        $this->seed(AssemblyLineOperatorSeeder::class);
        $this->seed(AssemblyLineOperatorSeeder::class);

        $this->assertSame(76, AssemblyLineOperator::count());
        $this->assertSame(1, AssemblyLineOperator::where('nickname', 'IYAN')->count());
        $this->assertSame(1, AssemblyLineOperator::where('nickname', 'SYAMSUDIN')->count());

        $this->seed(AssemblyDefectCatalogSeeder::class);
        $this->seed(AssemblyDefectCatalogSeeder::class);

        $this->assertSame(57, SecondProcessDefectCatalog::count());
        $this->assertSame(1, SecondProcessDefectCatalog::where('name', 'BLACK DOT')->count());
        $this->assertSame(1, SecondProcessDefectCatalog::where('name', 'EXCESS')->count());
    }

    public function test_unique_constraint_blocks_duplicate_report_for_date_line_shift(): void
    {
        AssemblyDailyReport::create([
            'report_date' => '2026-11-28',
            'line_code' => 'A',
            'shift' => 1,
        ]);

        $this->expectException(QueryException::class);

        AssemblyDailyReport::create([
            'report_date' => '2026-11-28',
            'line_code' => 'A',
            'shift' => 1,
        ]);
    }

    public function test_lot_number_is_stored_strictly_as_string_preserving_zeros_and_long_digits(): void
    {
        $report = AssemblyDailyReport::create([
            'report_date' => '2026-11-28',
            'line_code' => 'A',
            'shift' => 1,
        ]);

        $job = AssemblyReportJob::create([
            'report_id' => $report->id,
            'seq_no' => 1,
            'part_no' => 'D0B33200',
            'part_name' => 'TOP CASE SH33 2016',
        ]);

        $material = AssemblyJobMaterial::create([
            'job_id' => $job->id,
            'component_part_no' => '351-200309',
            'component_part_name' => 'UPPER SPRING SH29',
            'lot_number' => '0015226051900',
            'issued_qty' => 200,
            'actual_usage' => 162,
        ]);

        $fresh = $material->fresh();
        $this->assertSame('0015226051900', $fresh->lot_number);
        $this->assertSame(38.0, $fresh->balance);
    }

    public function test_assembly_permissions_exist_after_migration(): void
    {
        $expected = [
            'assembly.reports.view',
            'assembly.reports.create',
            'assembly.reports.submit',
            'assembly.reports.approve',
            'assembly.operators.manage',
        ];

        foreach ($expected as $name) {
            $this->assertTrue(
                Permission::where('name', $name)->exists(),
                "Expected permission '{$name}' to exist."
            );
        }
    }
}
