<?php

namespace Tests\Unit\Assembly;

use App\Models\AssemblyDailyReport;
use App\Models\AssemblyLineOperator;
use App\Models\AssemblyReportJob;
use App\Services\AssemblyReportValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssemblyReportValidatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_blocks_submission_when_editor_qc_or_jobs_missing(): void
    {
        $report = AssemblyDailyReport::create([
            'report_date' => '2026-11-28',
            'line_code' => 'A',
            'shift' => 1,
        ]);

        $validator = new AssemblyReportValidator;
        $result = $validator->validateForSubmission($report);

        $this->assertFalse($result['can_submit']);
        $this->assertCount(3, $result['errors']);
    }

    public function test_blocks_ng_exceeding_output_and_emits_soft_warnings(): void
    {
        $editor = AssemblyLineOperator::create(['nickname' => 'IYAN', 'full_name' => 'SUPRIYANTO']);
        $qc = AssemblyLineOperator::create(['nickname' => 'EKA', 'full_name' => 'EKA']);

        $report = AssemblyDailyReport::create([
            'report_date' => '2026-11-28',
            'line_code' => 'A',
            'shift' => 1,
            'editor_id' => $editor->id,
            'qc_id' => $qc->id,
        ]);

        AssemblyReportJob::create([
            'report_id' => $report->id,
            'seq_no' => 1,
            'part_no' => 'D0B33200',
            'output_qty' => 10,
            'ng_qty' => 15,
            'plan_qty' => null,
        ]);

        $validator = new AssemblyReportValidator;
        $result = $validator->validateForSubmission($report);

        $this->assertFalse($result['can_submit']);
        $this->assertNotEmpty($result['errors']);
        $this->assertCount(3, $result['warnings']); // plan_qty, materials, setupChecks
    }
}
