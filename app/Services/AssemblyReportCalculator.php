<?php

namespace App\Services;

use App\Models\MasterBom;

class AssemblyReportCalculator
{
    /**
     * Calculate net run minutes between start and end time (HH:MM or HH:MM:SS),
     * handling Shift 3 overnight wrap (modulo 1440 minutes).
     */
    public function calculateRunMinutes(?string $startTime, ?string $endTime, int $breakMinutes = 0): int
    {
        $start = $this->parseTimeToMinutes($startTime);
        $end = $this->parseTimeToMinutes($endTime);

        if ($start === null || $end === null) {
            return 0;
        }

        $gross = ($end - $start + 1440) % 1440;
        if ($gross === 0 && $end !== $start) {
            $gross = 1440;
        }

        return max(0, $gross - max(0, $breakMinutes));
    }

    /**
     * Return hourly rows sorted by hour_no with cumulative acc_qty attached.
     *
     * @param  array<int, array{hour_no: int, prod_qty: int}>  $rows
     * @return array<int, array{hour_no: int, prod_qty: int, acc_qty: int}>
     */
    public function calculateHourlyAccumulation(array $rows): array
    {
        usort($rows, fn ($a, $b) => ((int) $a['hour_no']) <=> ((int) $b['hour_no']));

        $acc = 0;
        $result = [];

        foreach ($rows as $row) {
            $prod = max(0, (int) ($row['prod_qty'] ?? 0));
            $acc += $prod;
            $result[] = [
                'hour_no' => (int) $row['hour_no'],
                'prod_qty' => $prod,
                'acc_qty' => $acc,
            ];
        }

        return $result;
    }

    /**
     * Compute job totals (output, ok, ng, ng_rate %).
     *
     * @param  array<int, array{prod_qty?: int}>  $hourlyRows
     * @param  array<int, array{qty?: int}>  $ngDetails
     * @return array{output_qty: int, ok_qty: int, ng_qty: int, ng_rate: float}
     */
    public function calculateJobTotals(array $hourlyRows, array $ngDetails, ?int $manualOutput = null): array
    {
        $hourlyTotal = 0;
        foreach ($hourlyRows as $row) {
            $hourlyTotal += max(0, (int) ($row['prod_qty'] ?? 0));
        }

        $output = $manualOutput !== null ? max(0, $manualOutput) : $hourlyTotal;

        $ng = 0;
        foreach ($ngDetails as $detail) {
            $ng += max(0, (int) ($detail['qty'] ?? 0));
        }

        $ok = max(0, $output - $ng);
        $ngRate = $output > 0 ? round(($ng / $output) * 100, 2) : 0.0;

        return [
            'output_qty' => $output,
            'ok_qty' => $ok,
            'ng_qty' => $ng,
            'ng_rate' => $ngRate,
        ];
    }

    /**
     * Compute material balance (issued - actual usage).
     */
    public function calculateMaterialBalance(float $issuedQty, float $actualUsage): float
    {
        return round($issuedQty - $actualUsage, 3);
    }

    /**
     * Map MasterBom flattened summary into Ten-by-Ten material rows.
     *
     * @return array<int, array{component_part_no: string, component_part_name: string, usage_per_unit: float, plan_qty: float}>
     */
    public function mapBomToMaterials(string $parentPartNo, ?float $planQty = null): array
    {
        $parentPartNo = trim($parentPartNo);
        if ($parentPartNo === '') {
            return [];
        }

        $summary = MasterBom::getFlattenedSummary($parentPartNo, 1.0);
        $multiplier = ($planQty !== null && $planQty > 0) ? $planQty : 0.0;
        $rows = [];

        foreach ($summary['materials'] as $material) {
            $usagePerUnit = (float) ($material['total_qty'] ?? 0);
            $rows[] = [
                'component_part_no' => (string) $material['item_code'],
                'component_part_name' => (string) ($material['description'] ?? ''),
                'usage_per_unit' => round($usagePerUnit, 4),
                'plan_qty' => round($usagePerUnit * $multiplier, 3),
            ];
        }

        return $rows;
    }

    private function parseTimeToMinutes(?string $time): ?int
    {
        if ($time === null || trim($time) === '') {
            return null;
        }

        $parts = explode(':', trim($time));
        if (count($parts) < 2) {
            return null;
        }

        $hours = (int) $parts[0];
        $minutes = (int) $parts[1];

        if ($hours < 0 || $hours > 23 || $minutes < 0 || $minutes > 59) {
            return null;
        }

        return $hours * 60 + $minutes;
    }
}
