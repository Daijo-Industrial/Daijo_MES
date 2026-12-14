<?php

namespace Tests\Feature\Assembly;

use App\Models\AssemblyDailyReport;
use App\Models\AssemblyJobDowntime;
use App\Models\AssemblyJobMaterial;
use App\Models\AssemblyLineOperator;
use App\Models\AssemblyReportJob;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssemblyOverviewAndPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_lists_all_14_lines_and_computes_kpis(): void
    {
        $role = Role::firstOrCreate(['name' => 'SUPER-ADMIN']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $editor = AssemblyLineOperator::create(['nickname' => 'IYAN', 'full_name' => 'SUPRIYANTO']);
        $qc = AssemblyLineOperator::create(['nickname' => 'EKA', 'full_name' => 'EKA']);

        $report = AssemblyDailyReport::create([
            'report_date' => '2026-11-28',
            'line_code' => 'A',
            'shift' => 1,
            'editor_id' => $editor->id,
            'qc_id' => $qc->id,
            'status' => AssemblyDailyReport::STATUS_SUBMITTED,
        ]);

        $job = AssemblyReportJob::create([
            'report_id' => $report->id,
            'seq_no' => 1,
            'part_no' => '76911C021P',
            'output_qty' => 120,
            'ok_qty' => 114,
            'ng_qty' => 6,
        ]);

        AssemblyJobDowntime::create([
            'job_id' => $job->id,
            'category' => 'material',
            'minutes' => 15,
            'reason' => 'Delay',
        ]);

        $this->actingAs($user)
            ->get(route('assembly.reports.index', ['date' => '2026-11-28', 'shift' => 1]))
            ->assertOk()
            ->assertSee('Line A')
            ->assertSee('Line Packing & Buffing')
            ->assertSee('120')
            ->assertSee('5.00%')
            ->assertSee('1 / 14')
            ->assertSee('Missing');
    }

    public function test_iso_print_view_renders_headers_and_verbatim_lot_number(): void
    {
        $role = Role::firstOrCreate(['name' => 'SUPER-ADMIN']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $editor = AssemblyLineOperator::create(['nickname' => 'IYAN', 'full_name' => 'SUPRIYANTO']);
        $qc = AssemblyLineOperator::create(['nickname' => 'EKA', 'full_name' => 'EKA']);

        $report = AssemblyDailyReport::create([
            'report_date' => '2026-11-28',
            'line_code' => 'A',
            'shift' => 1,
            'editor_id' => $editor->id,
            'qc_id' => $qc->id,
        ]);

        $job = AssemblyReportJob::create([
            'report_id' => $report->id,
            'seq_no' => 1,
            'part_no' => 'D0B33200',
            'part_name' => 'TOP CASE SH33 2016',
            'output_qty' => 162,
            'ok_qty' => 162,
            'ng_qty' => 0,
        ]);

        AssemblyJobMaterial::create([
            'job_id' => $job->id,
            'component_part_no' => '351-200309',
            'component_part_name' => 'UPPER SPRING SH29',
            'lot_number' => '0015226051900',
            'issued_qty' => 200,
            'actual_usage' => 162,
        ]);

        $this->actingAs($user)
            ->get(route('assembly.reports.print', $report))
            ->assertOk()
            ->assertSee('DI-F-P/PR/07/ASSY-018')
            ->assertSee('D0B33200')
            ->assertSee('0015226051900');
    }
}
