<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceCheckDetail;
use App\Models\MaintenanceCheckHeader;
use App\Models\MaintenanceCheckItem;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MaintenanceChecklistController extends Controller
{
    /**
     * Get active production date based on 07:30 AM daily reset.
     */
    private function getActiveProductionDate(): string
    {
        return Carbon::now('Asia/Jakarta')
            ->subHours(7)
            ->subMinutes(30)
            ->format('Y-m-d');
    }

    private function getScheduleRequirements(string $prodDate): array
    {
        $date = Carbon::parse($prodDate);

        return [
            'weekly_required' => $date->dayOfWeek === Carbon::MONDAY,
            'two_weeks_required' => in_array($date->day, [1, 15, 28], true),
        ];
    }

    /**
     * Get today's or selected date's checklist data for a specific machine.
     */
    public function getTodayData(Request $request, $machineId)
    {
        $prodDate = $request->query('date') ?: $this->getActiveProductionDate();
        $requirements = $this->getScheduleRequirements($prodDate);

        $items = MaintenanceCheckItem::orderBy('sort_order')->get();
        $header = MaintenanceCheckHeader::where('machine_id', $machineId)
            ->where('date', $prodDate)
            ->with('details')
            ->first();

        return response()->json([
            'success' => true,
            'production_date' => $prodDate,
            'display_date' => Carbon::parse($prodDate)->format('d-m-Y'),
            'weekly_required' => $requirements['weekly_required'],
            'two_weeks_required' => $requirements['two_weeks_required'],
            'is_filled' => $header !== null,
            'header' => $header,
            'items' => $items,
        ]);
    }

    /**
     * Store or update checklist submission.
     */
    public function store(Request $request)
    {
        $request->validate([
            'machine_id' => 'required|exists:users,id',
            'prepared_by' => 'required|string|max:100',
            'check_time' => 'nullable|string',
            'items' => 'required|array',
        ]);

        $prodDate = $this->getActiveProductionDate();
        $requirements = $this->getScheduleRequirements($prodDate);
        $now = Carbon::now('Asia/Jakarta');

        $checkItemsMap = MaintenanceCheckItem::whereIn('id', array_keys($request->items))
            ->get()
            ->keyBy('id');

        // Enforce mandatory Weekly (Monday) and Two weeks (1, 15, 28) schedules
        foreach ($request->items as $itemId => $itemInput) {
            $checkItem = $checkItemsMap->get($itemId);
            if (! $checkItem) {
                continue;
            }
            $value = is_array($itemInput) ? (string) ($itemInput['value'] ?? '') : (string) $itemInput;
            $valTrim = trim($value);

            if ($requirements['weekly_required'] && $checkItem->period === 'Weekly' && ($valTrim === '-' || $valTrim === '')) {
                return response()->json([
                    'success' => false,
                    'message' => "Item Weekly \"{$checkItem->item_name}\" wajib diisi setiap hari Senin (tidak boleh dilewati).",
                ], 422);
            }

            if ($requirements['two_weeks_required'] && $checkItem->period === 'Two weeks' && ($valTrim === '-' || $valTrim === '')) {
                return response()->json([
                    'success' => false,
                    'message' => "Item Two weeks \"{$checkItem->item_name}\" wajib diisi pada tanggal 1, 15, dan 28 (tidak boleh dilewati).",
                ], 422);
            }
        }

        // Automatically transform PIC to UPPERCASE (CAPS LOCK)
        $preparedBy = mb_strtoupper(trim($request->prepared_by), 'UTF-8');
        $checkTime = $request->check_time ?: $now->format('H:i');

        $header = MaintenanceCheckHeader::updateOrCreate(
            [
                'machine_id' => $request->machine_id,
                'date' => $prodDate,
            ],
            [
                'check_time' => $checkTime,
                'prepared_by' => $preparedBy,
                'approved_by' => null,
                'status' => 'COMPLETED',
            ]
        );

        foreach ($request->items as $itemId => $itemInput) {
            $value = is_array($itemInput) ? ($itemInput['value'] ?? 'OK') : (string) $itemInput;
            $remarks = is_array($itemInput) ? (isset($itemInput['remarks']) ? trim((string) $itemInput['remarks']) : null) : null;

            $checkItem = $checkItemsMap->get($itemId);
            if (! $checkItem) {
                continue;
            }

            $isNormal = true;
            $valTrim = trim($value);
            if ($checkItem->input_type === 'ok_ng') {
                if ($valTrim === '-') {
                    $isNormal = true; // Lewati / Skip is NORMAL
                } else {
                    $isNormal = (strtoupper($valTrim) === 'OK');
                }
            } elseif ($checkItem->input_type === 'numeric') {
                if (is_numeric($valTrim)) {
                    $num = (float) $valTrim;
                    if (str_contains(strtolower($checkItem->item_name), 'temp')) {
                        $isNormal = ($num < 60);
                    } elseif (str_contains(strtolower($checkItem->item_name), 'pump')) {
                        $isNormal = ($num >= 100 && $num <= 200);
                    }
                } else {
                    $isNormal = false;
                }
            }

            MaintenanceCheckDetail::updateOrCreate(
                [
                    'header_id' => $header->id,
                    'item_id' => $itemId,
                ],
                [
                    'value' => $value,
                    'is_normal' => $isNormal,
                    'remarks' => $remarks,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Checklist Maintenance berhasil disimpan!',
            'header' => $header->load('details'),
        ]);
    }
}
