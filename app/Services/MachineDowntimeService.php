<?php

namespace App\Services;

use App\Models\AdjustMachineLog;
use App\Models\MouldChangeLog;
use App\Models\OperatorUser;
use App\Models\OtherDowntimeLog;
use App\Models\RepairMachineLog;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MachineDowntimeService
{
    /**
     * Return the currently active (unclosed) downtime for a machine user, if any.
     *
     * @return array{state: string, label: string, model: mixed, pic: string|null, reason: string|null, start_time: string|null}|null
     */
    public function getActiveDowntime(int $userId): ?array
    {
        $activeMould = MouldChangeLog::where('user_id', $userId)
            ->whereNull('end_time')
            ->latest()
            ->first();

        if ($activeMould) {
            return [
                'state' => 'MOULD_CHANGE',
                'label' => 'Sedang Ganti Mould',
                'model' => $activeMould,
                'pic' => $activeMould->pic,
                'reason' => $activeMould->item_code ? ('Item: ' . $activeMould->item_code) : null,
                'start_time' => $activeMould->created_at ? Carbon::parse($activeMould->created_at)->toIso8601String() : null,
            ];
        }

        $activeAdjust = AdjustMachineLog::with('ngDetails.ngType')
            ->where('user_id', $userId)
            ->whereNull('end_time')
            ->latest()
            ->first();

        if ($activeAdjust) {
            return [
                'state' => 'ADJUSTING',
                'label' => 'Sedang Adjust Mesin',
                'model' => $activeAdjust,
                'pic' => $activeAdjust->pic,
                'reason' => $activeAdjust->item_code ? ('Item: ' . $activeAdjust->item_code) : null,
                'start_time' => $activeAdjust->created_at ? Carbon::parse($activeAdjust->created_at)->toIso8601String() : null,
            ];
        }

        $activeRepair = RepairMachineLog::where('user_id', $userId)
            ->whereNull('finish_repair')
            ->latest()
            ->first();

        if ($activeRepair) {
            return [
                'state' => 'REPAIRING',
                'label' => 'Perbaikan Mesin (Repairing)',
                'model' => $activeRepair,
                'pic' => $activeRepair->pic,
                'reason' => $activeRepair->problem ?: ($activeRepair->item_code ? ('Item: ' . $activeRepair->item_code) : null),
                'start_time' => $activeRepair->created_at ? Carbon::parse($activeRepair->created_at)->toIso8601String() : null,
            ];
        }

        $activeOther = OtherDowntimeLog::where('user_id', $userId)
            ->whereNull('end_time')
            ->latest()
            ->first();

        if ($activeOther) {
            return [
                'state' => 'OTHER',
                'label' => 'Downtime Lainnya (Other)',
                'model' => $activeOther,
                'pic' => $activeOther->pic,
                'reason' => $activeOther->reason,
                'start_time' => $activeOther->created_at ? Carbon::parse($activeOther->created_at)->toIso8601String() : null,
            ];
        }

        return null;
    }

    /**
     * Block a request with HTTP 423 Locked when the machine has any active downtime.
     */
    public function guardNotPaused(Request $request, int $userId): JsonResponse|RedirectResponse|null
    {
        $active = $this->getActiveDowntime($userId);
        if (! $active) {
            return null;
        }

        $message = "Mesin sedang pause ({$active['state']} - {$active['label']}). Selesaikan downtime terlebih dahulu sebelum melanjutkan aktivitas produksi.";

        if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
            return response()->json([
                'error' => $message,
                'message' => $message,
                'machine_state' => $active['state'],
                'paused' => true,
            ], 423);
        }

        return redirect()->back()->with('error', $message)->withErrors(['error' => $message]);
    }

    /**
     * Verify operator credentials (NIK / name + password).
     */
    public function verifyOperator(?string $nik, ?string $password): ?OperatorUser
    {
        if (empty($nik) || empty($password)) {
            return null;
        }

        $operator = OperatorUser::where('name', $nik)->first();

        if (! $operator || $operator->password !== $password) {
            return null;
        }

        return $operator;
    }

    /**
     * Safety net: close all unclosed downtime logs across all 4 tables.
     */
    public function closeAllOpen(int $userId, string $note = '[Auto-closed on SPK submit]'): int
    {
        $now = Carbon::now();
        $closed = 0;

        $moulds = MouldChangeLog::where('user_id', $userId)->whereNull('end_time')->get();
        foreach ($moulds as $log) {
            $log->update([
                'end_time' => $now,
                'remark' => trim(($log->remark ? $log->remark . ' ' : '') . $note),
            ]);
            $closed++;
        }

        $adjusts = AdjustMachineLog::where('user_id', $userId)->whereNull('end_time')->get();
        foreach ($adjusts as $log) {
            $log->update([
                'end_time' => $now,
                'remark' => trim(($log->remark ? $log->remark . ' ' : '') . $note),
            ]);
            $closed++;
        }

        $repairs = RepairMachineLog::where('user_id', $userId)->whereNull('finish_repair')->get();
        foreach ($repairs as $log) {
            $log->update([
                'finish_repair' => $now,
                'problem' => $log->problem ?: 'Auto-closed on SPK submit',
                'remark' => trim(($log->remark ? $log->remark . ' ' : '') . $note),
            ]);
            $closed++;
        }

        $others = OtherDowntimeLog::where('user_id', $userId)->whereNull('end_time')->get();
        foreach ($others as $log) {
            $log->update([
                'end_time' => $now,
                'remark' => trim(($log->remark ? $log->remark . ' ' : '') . $note),
            ]);
            $closed++;
        }

        return $closed;
    }

    /**
     * Preset categories for OTHER downtime.
     *
     * @return array<int, string>
     */
    public static function otherReasons(): array
    {
        return [
            'Material Habis',
            'Tunggu QC / First Piece',
            'Tunggu Leader / Pengawas',
            'Listrik / Utilitas',
            'Meeting / Briefing',
            'Cleaning / 5S',
            'Lainnya',
        ];
    }
}
