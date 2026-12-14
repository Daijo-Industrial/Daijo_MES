<?php

namespace Tests\Unit\Assembly;

use App\Services\AssemblyReportCalculator;
use Tests\TestCase;

class AssemblyReportCalculatorTest extends TestCase
{
    private AssemblyReportCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new AssemblyReportCalculator;
    }

    public function test_calculates_normal_shift_run_minutes_with_break(): void
    {
        $this->assertSame(72, $this->calculator->calculateRunMinutes('07:30', '08:42', 0));
        $this->assertSame(420, $this->calculator->calculateRunMinutes('07:30', '15:30', 60));
    }

    public function test_calculates_shift_3_overnight_rollover(): void
    {
        $this->assertSame(90, $this->calculator->calculateRunMinutes('23:30', '01:00', 0));
        $this->assertSame(450, $this->calculator->calculateRunMinutes('23:30', '07:30', 30));
    }

    public function test_handles_missing_or_invalid_times_and_excess_break(): void
    {
        $this->assertSame(0, $this->calculator->calculateRunMinutes(null, '08:00', 0));
        $this->assertSame(0, $this->calculator->calculateRunMinutes('07:30', '25:99', 0));
        $this->assertSame(0, $this->calculator->calculateRunMinutes('07:30', '08:00', 120));
    }

    public function test_calculates_hourly_accumulation_in_order(): void
    {
        $rows = [
            ['hour_no' => 3, 'prod_qty' => 20],
            ['hour_no' => 1, 'prod_qty' => 88],
            ['hour_no' => 2, 'prod_qty' => 32],
        ];

        $result = $this->calculator->calculateHourlyAccumulation($rows);

        $this->assertSame([
            ['hour_no' => 1, 'prod_qty' => 88, 'acc_qty' => 88],
            ['hour_no' => 2, 'prod_qty' => 32, 'acc_qty' => 120],
            ['hour_no' => 3, 'prod_qty' => 20, 'acc_qty' => 140],
        ], $result);
    }

    public function test_calculates_job_totals_and_ng_rate_with_zero_division_safety(): void
    {
        $totals = $this->calculator->calculateJobTotals(
            [['prod_qty' => 88], ['prod_qty' => 32]],
            [['qty' => 3], ['qty' => 1]]
        );

        $this->assertSame([
            'output_qty' => 120,
            'ok_qty' => 116,
            'ng_qty' => 4,
            'ng_rate' => 3.33,
        ], $totals);

        $emptyTotals = $this->calculator->calculateJobTotals([], []);
        $this->assertSame(0.0, $emptyTotals['ng_rate']);
        $this->assertSame(0, $emptyTotals['ok_qty']);
    }

    public function test_calculates_material_balance(): void
    {
        $this->assertSame(38.0, $this->calculator->calculateMaterialBalance(200, 162));
        $this->assertSame(-2.5, $this->calculator->calculateMaterialBalance(10, 12.5));
    }
}
