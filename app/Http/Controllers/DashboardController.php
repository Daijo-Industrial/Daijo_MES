<?php

namespace App\Http\Controllers;

use App\Models\AdjustMachineLog;
use App\Models\AdjustMachineNgDetail;
use App\Models\ApiLog;
use App\Models\CustomBarcodeLog;
use App\Models\DailyItemCode;
use App\Models\Delivery\sapInventoryFg;
use App\Models\DicAccessoryLot;
use App\Models\File;
use App\Models\HourlyRemark;
use App\Models\MachineJob;
use App\Models\MasterListItem;
use App\Models\MouldChangeLog;
use App\Models\OperatorUser;
use App\Models\OtherDowntimeLog;
use App\Models\ProductionNgDetail;
use App\Models\ProductionNgType;
use App\Models\ProductionOutputLog;
use App\Models\ProductionReport;
use App\Models\ProductionScannedData;
use App\Models\QcTransferLog;
use App\Models\RepairMachineLog;
use App\Models\SpkMaster;
use App\Models\User;
use App\Models\WmsPalletFormDetail;
use App\Services\MachineDowntimeService;
use Carbon\Carbon;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Label\Label;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Milon\Barcode\DNS1D;

class DashboardController extends Controller
{
    protected function resolveTargetMachineUser(Request $request): User
    {
        $loggedIn = auth()->user();
        $targetId = $request->input('target_user_id') ?? $request->query('collab_machine_id');

        if ($targetId && (int) $targetId !== (int) $loggedIn->id && $loggedIn->hasRole('OPERATOR')) {
            $target = User::find((int) $targetId);
            if ($target && $target->hasRole('OPERATOR')) {
                return $target;
            }
        }

        return $loggedIn;
    }

    protected function guardNotPaused(Request $request, ?int $targetUserId = null)
    {
        $userId = $targetUserId ?? $this->resolveTargetMachineUser($request)->id;

        return app(MachineDowntimeService::class)->guardNotPaused($request, $userId);
    }

    protected function resolvePausedStartGuard(int $userId)
    {
        $active = app(MachineDowntimeService::class)->getActiveDowntime($userId);
        if (! $active) {
            return null;
        }

        $message = "Mesin sedang pause ({$active['state']} - {$active['label']}). Selesaikan downtime terlebih dahulu sebelum memulai downtime baru.";

        return response()->json([
            'error' => $message,
            'message' => $message,
            'machine_state' => $active['state'],
            'paused' => true,
        ], 423);
    }

    public function index(Request $request)
    {
        $loggedInMachineUser = auth()->user();

        // ── Early returns untuk role non-OPERATOR ────────────────────────────
        if ($loggedInMachineUser->hasRole('WORKSHOP')) {
            return view('dashboards.dashboard-workshop', ['user' => $loggedInMachineUser]);
        }
        if (! $loggedInMachineUser->hasRole('OPERATOR')) {
            $menuGroups = app(\App\Services\NavigationService::class)->getMenuGroups($loggedInMachineUser, true);

            return view('dashboard', ['user' => $loggedInMachineUser, 'menuGroups' => $menuGroups]);
        }

        // ════════════════════════════════════════════════════════════════════
        // OPERATOR
        // ════════════════════════════════════════════════════════════════════

        $isCollabEmbed = $request->boolean('collab_embed');
        $user = $this->resolveTargetMachineUser($request);
        $userId = $user->id;
        $targetUserId = $userId;

        $collabMachines = $isCollabEmbed
            ? collect()
            : User::whereHas('role', fn ($q) => $q->where('name', 'OPERATOR'))
                ->where('id', '!=', $loggedInMachineUser->id)
                ->with('jobs')
                ->orderBy('name', 'asc')
                ->get()
                ->sortByDesc(fn ($m) => ! empty($m->jobs?->item_code))
                ->values();
        $now = Carbon::now('Asia/Jakarta');
        $today = Carbon::today('Asia/Jakarta');
        $itemCode = $user->jobs->item_code ?? null;

        // ── 1. MACHINE JOB ───────────────────────────────────────────────────
        $machineJob = MachineJob::where('user_id', $userId)->first();
        $machinejobid = $machineJob;
        $machineJobShift = $machineJob->shift ?? 1;

        // ── 2. SHIFT DATE BOUNDARY ───────────────────────────────────────────
        //
        // PENTING: Batas waktu shift 3 → shift 1 TIDAK ditentukan oleh jam.
        // Yang menentukan adalah submit/selesai oleh operator.
        //
        // Namun kita tetap butuh window tanggal untuk query DIC shift 3
        // yang mungkin punya schedule_date = kemarin (misal shift 3 mulai
        // 23:00 kemarin dan selesai 07:00 hari ini).
        //
        // Aturan window:
        //   - Kalau jam 00:00–07:29 → kita anggap "still in overnight window",
        //     artinya DIC shift 3 dengan schedule_date KEMARIN masih relevan.
        //     Tapi kita TIDAK auto-ganti shift / tampilan berdasarkan jam.
        //   - Kalau jam 07:30+ → window normal (hari ini & besok).
        //
        $isOvernightWindow = $now->hour < 7 || ($now->hour === 7 && $now->minute < 30);

        // shiftDateA = tanggal jadwal aktif:
        //   - Sebelum 07:30 → kemarin (shift 3 kemarin masih berjalan)
        //   - Mulai 07:30   → hari ini (jadwal baru dimulai)
        $shiftDateA = $isOvernightWindow
            ? Carbon::yesterday('Asia/Jakarta')->toDateString()
            : $today->toDateString();

        // ── 3. DAILY ITEM CODES ──────────────────────────────────────────────
        // Hanya tampilkan DIC untuk tanggal jadwal aktif ($shiftDateA).
        // Sebelum 07:30 → tampilkan semua shift (1,2,3) dari hari kemarin.
        // Mulai 07:30   → switch ke jadwal hari ini.
        // TIDAK menarik DIC dari tanggal lain meskipun belum selesai.
        $datas = DailyItemCode::where('user_id', $userId)
            ->whereDate('schedule_date', $shiftDateA)
            ->with(['masterItem', 'scannedData', 'masterFg', 'hourlyRemarks.ngDetails.ngType'])
            ->get()
            ->sortBy([['shift', 'asc'], ['item_code', 'asc']]);

        // ── 4. AUTO-EXPIRE JADWAL LAMA ───────────────────────────────────────
        //
        // Expire DIC yang:
        //   a) belum selesai (is_done = null)
        //   b) tidak punya hourlyRemarks sama sekali
        //   c) end_time sudah lewat lebih dari 1 jam
        //
        // TIDAK expire hanya karena jam melewati batas shift — harus lewat
        // end_time + 1 jam DAN tidak ada aktivitas.
        //
        $expiredIds = $datas
            ->whereNull('is_done')
            ->filter(
                fn ($dic) => $dic->hourlyRemarks->isEmpty()
                && Carbon::parse($dic->end_date . ' ' . $dic->end_time)
                    ->addHour()
                    ->lt($now)
            )
            ->pluck('id');

        if ($expiredIds->isNotEmpty()) {
            DailyItemCode::whereIn('id', $expiredIds)->update(['is_done' => 99]);
            // Update in-memory supaya langkah berikutnya tidak pakai data stale
            $datas->each(function ($d) use ($expiredIds) {
                if ($expiredIds->contains($d->id)) {
                    $d->is_done = 99;
                }
            });
        }

        // ── 5. UPDATE TARGET & IS_ACHIEVE ────────────────────────────────────
        $todayRemarks = HourlyRemark::whereHas(
            'dailyItemCode',
            fn ($q) => $q->where('user_id', $userId)
                ->whereIn('schedule_date', [
                    $shiftDateA,
                    Carbon::yesterday('Asia/Jakarta')->toDateString(),
                    Carbon::today('Asia/Jakarta')->toDateString(),
                ])
        )
            ->with(['dailyItemCode.masterItem', 'dailyItemCode.masterFg'])
            ->get();

        foreach ($todayRemarks as $remark) {
            $dic = $remark->dailyItemCode;
            $temporal = $dic->temporal_cycle_time ?? null;

            if (! is_null($temporal) && is_numeric($temporal) && $temporal != 0) {
                $remark->target = (int) (floor(3600 / $temporal) * $dic->effective_cavity);
            }

            $remark->is_achieve = (! is_null($remark->actual_production)
                && $remark->target > 0
                && $remark->actual_production >= $remark->target) ? 1 : 0;

            if ($remark->isDirty()) {
                $remark->save();
            }
        }

        // ── 6. ACTIVE DIC ────────────────────────────────────────────────────
        //
        // Prioritas:
        //   1) dic_id dari machine_job (terpilih aktif oleh operator)
        //   2) previousDIC  – DIC sebelum shiftDateA yang belum selesai
        //   3) todayDIC     – DIC dalam window (shiftDateA / shiftDateB) yang belum selesai
        //
        $activeDIC = null;
        if ($machineJob && $machineJob->dic_id) {
            $activeDIC = DailyItemCode::where('id', $machineJob->dic_id)
                ->where('user_id', $userId)
                ->with(['masterItem', 'scannedData', 'masterFg', 'hourlyRemarks.ngDetails.ngType'])
                ->first();

            // Self-healing: Jika DIC dihapus PPIC tapi dic_id masih tertinggal di machine_jobs, reset machine job
            if (! $activeDIC) {
                $machineJob->update([
                    'item_code' => null,
                    'shift' => null,
                    'dic_id' => null,
                ]);
                $itemCode = null;
                $machineJobShift = 1;
            }
        }

        if (! $activeDIC) {
            $previousDIC = DailyItemCode::where('user_id', $userId)
                ->where('item_code', $itemCode)
                ->where('schedule_date', '<', $shiftDateA)
                ->with(['masterItem', 'scannedData', 'masterFg', 'hourlyRemarks.ngDetails.ngType'])
                ->whereNull('is_done')
                ->orderByDesc('schedule_date')
                ->first();

            // Ambil dari $datas (sudah dalam window)
            $todayDIC = $datas
                ->where('item_code', $itemCode)
                ->whereNull('is_done')
                ->sortBy('shift')
                ->first();

            $activeDIC = $previousDIC ?? $todayDIC;

            if (! $activeDIC) {
                $activeDIC = DailyItemCode::where('user_id', $userId)
                    ->where('item_code', $itemCode)
                    ->with(['masterItem', 'scannedData', 'masterFg', 'hourlyRemarks.ngDetails.ngType'])
                    ->whereNull('is_done')
                    ->first();
            }
        }

        $activeID = $activeDIC?->id;

        // ── 7. SCANNED DATA & HOURLY REMARKS ACTIVE DIC ──────────────────────
        $hourlyRemarksActiveDIC = null;
        $totalScannedQuantity = 0;
        $scannedCount = 0;

        if ($activeDIC) {
            $totalScannedQuantity = $activeDIC->scannedData->sum('quantity');
            $scannedCount = $activeDIC->scannedData->count();

            $hourlyRemarksActiveDIC = HourlyRemark::with('ngDetails.ngType')
                ->where('dic_id', $activeID)
                ->orderBy('start_time')
                ->get();

            foreach ($hourlyRemarksActiveDIC as $remark) {
                if (! is_null($remark->actual_production)
                    && $remark->actual_production >= $remark->target
                ) {
                    $remark->is_achieve = 1;
                    if ($remark->isDirty()) {
                        $remark->save();
                    }
                }
            }
        }

        // ── 8. HOURLY REMARKS WINDOW SHIFT ───────────────────────────────────
        // Jika ada active DIC, tampilkan hourly remarks khusus untuk active DIC tersebut.
        // Ini memastikan operator yang masih di shift 3 (kemarin) tetap melihat hourly remarks job-nya
        // meskipun waktu sudah melewati jam 07:30.
        if ($activeDIC) {
            $hourlyRemarks = HourlyRemark::with('ngDetails.ngType')
                ->where('dic_id', $activeID)
                ->orderBy('start_time')
                ->get();
        } else {
            $hourlyRemarks = HourlyRemark::with('ngDetails.ngType')
                ->whereHas(
                    'dailyItemCode',
                    fn ($q) => $q->where('user_id', $userId)
                        ->whereDate('schedule_date', $shiftDateA)
                )
                ->orderBy('start_time')
                ->get();
        }

        // ── 9. LOGS ───────────────────────────────────────────────────────────
        //
        // FIX: Log change mould & adjust machine & repair machine pakai activeShiftDate (shift-aware),
        // bukan Carbon::today() murni atau shiftDateA statis.
        //
        // Jika active DIC terjadwal kemarin (shift 3), maka activeShiftDate = kemarin.
        // Sehingga log shift 3 kemarin tetap muncul selama operator belum submit.
        //
        $activeShiftDate = $activeDIC ? $activeDIC->schedule_date : $shiftDateA;

        $calcDuration = function ($log, string $endField = 'end_time') {
            $log->total_pengerjaan = ($log->created_at && $log->{$endField})
                ? Carbon::parse($log->{$endField})->diffInMinutes(Carbon::parse($log->created_at))
                : null;
        };

        $logStart = Carbon::parse($activeShiftDate, 'Asia/Jakarta')->setTime(7, 30, 0)->utc();
        $logEnd = $logStart->copy()->addDay();

        $mouldChangeLogs = MouldChangeLog::where('user_id', $userId)
            ->where('created_at', '>=', $logStart)
            ->where('created_at', '<', $logEnd)
            ->get();

        $adjustMachineLogs = AdjustMachineLog::with(['ngDetails.ngType'])
            ->where('user_id', $userId)
            ->where('created_at', '>=', $logStart)
            ->where('created_at', '<', $logEnd)
            ->get();

        $repairMachineLogs = RepairMachineLog::where('user_id', $userId)
            ->where('created_at', '>=', $logStart)
            ->where('created_at', '<', $logEnd)
            ->get();

        $otherDowntimeLogs = OtherDowntimeLog::where('user_id', $userId)
            ->where('created_at', '>=', $logStart)
            ->where('created_at', '<', $logEnd)
            ->get();

        $mouldChangeLogs->each(fn ($log) => $calcDuration($log, 'end_time'));
        $adjustMachineLogs->each(fn ($log) => $calcDuration($log, 'end_time'));
        $repairMachineLogs->each(fn ($log) => $calcDuration($log, 'finish_repair'));
        $otherDowntimeLogs->each(fn ($log) => $calcDuration($log, 'end_time'));

        // ── 10. FILES & TOTAL QUANTITIES ─────────────────────────────────────
        $files = [];
        $totalQuantities = [];
        $itemCollections = [];
        $uniquedata = collect();   // dipertahankan agar view tidak error
        $dataWithSpkNo = null;

        $allItemCodes = $datas->pluck('item_code')->unique()->filter()->values();
        $allFiles = File::whereIn('item_code', $allItemCodes)
            ->where('is_active', true)
            ->get()
            ->groupBy('item_code');

        foreach ($datas as $data) {
            $ic = $data->item_code;
            $mainCode = $ic ?? ($data->masterItem->pair ?? $ic);

            $totalQuantities[$mainCode] = ($totalQuantities[$mainCode] ?? 0) + $data->quantity;
            $files[$mainCode] = $allFiles->get($ic, collect());
        }

        // ── 11. ZONE / PENGAWAS ───────────────────────────────────────────────
        $zone = $user->zone;

        $zonePengawas = $zone?->zoneData()
            ->where('shift', $machineJobShift)
            ->whereDate('start_date', '<=', $now)
            ->whereDate('end_date', '>=', $now)
            ->latest('updated_at')
            ->first();

        $pengawasName = $zonePengawas?->pengawas;
        $pengawasUser = $pengawasName
            ? \App\Models\OperatorUser::where('name', $pengawasName)->first()
            : null;
        $pengawasProfile = $pengawasUser?->profile_picture;

        // ── 12. MISC ──────────────────────────────────────────────────────────
        $spkData = ProductionScannedData::where('dic_id', $activeID)->with('summary')->get();

        // todayitems: DIC yang masih aktif dalam window shift
        // (dari $datas yang sudah shift-aware, tanpa query baru)
        $todayitems = $datas->whereNull('is_done')->sortBy('shift')->values();

        // Calculate default next item code for Change Mould and Adjust Machine actions
        $currentItemCode = $itemCode;
        $dailyItemsForNext = DailyItemCode::where('user_id', $userId)
            ->where('schedule_date', $today->toDateString())
            ->orderBy('start_time', 'asc')
            ->pluck('item_code')
            ->toArray();

        $defaultNextItemCode = null;
        $currentIndex = array_search($currentItemCode, $dailyItemsForNext);

        if ($currentIndex !== false && isset($dailyItemsForNext[$currentIndex + 1])) {
            $defaultNextItemCode = $dailyItemsForNext[$currentIndex + 1];
        } else {
            if ($currentIndex === false) {
                $defaultNextItemCode = $dailyItemsForNext[0] ?? null;
            }

            if (! $defaultNextItemCode) {
                $nextDay = Carbon::tomorrow()->format('Y-m-d');
                $defaultNextItemCode = DailyItemCode::where('user_id', $userId)
                    ->where('schedule_date', $nextDay)
                    ->orderBy('start_time', 'asc')
                    ->value('item_code');
            }

            if (! $defaultNextItemCode) {
                $defaultNextItemCode = DailyItemCode::where('user_id', $userId)
                    ->whereNull('is_done')
                    ->orderBy('start_time', 'asc')
                    ->value('item_code');
            }
        }

        $ngData = ProductionNgType::all();
        $outputLogs = $activeDIC
            ? ProductionOutputLog::where('dic_id', $activeID)
                ->orderByDesc('logged_at')
                ->get()
            : collect();

        $setupMolders = OperatorUser::where('position', 'Setup Mold')->get();

        $karawangAdjusters = [
            'Haerul Anwar',
            'Rudi Siswanto',
            'Rodi Khayrudin',
            'Agung Setyawan',
        ];

        $machineName = strtoupper(trim($user->name ?? ''));
        $isKarawangMachine = str_starts_with($machineName, 'K');

        if ($isKarawangMachine) {
            $adjusters = OperatorUser::whereIn('name', $karawangAdjusters)
                ->orderBy('name', 'asc')
                ->get();
        } else {
            $adjusters = OperatorUser::where('position', 'Adjuster')
                ->whereNotIn('name', $karawangAdjusters)
                ->orderBy('name', 'asc')
                ->get();
        }

        $maintenanceOperators = OperatorUser::where('position', 'Maintenance')
            ->orderBy('name', 'asc')
            ->get();

        $allOperators = OperatorUser::orderBy('name', 'asc')->get();

        $assignedOperators = [];
        if ($machineJob && ! empty($machineJob->employee_name)) {
            $assignedOperators = array_values(array_filter(array_map('trim', explode(',', $machineJob->employee_name))));
        }

        $downtimeService = app(MachineDowntimeService::class);
        $activeDowntime = $downtimeService->getActiveDowntime($userId);

        $activeAdjust = $activeDowntime && $activeDowntime['state'] === 'ADJUSTING' ? $activeDowntime['model'] : null;
        $activeRepair = $activeDowntime && $activeDowntime['state'] === 'REPAIRING' ? $activeDowntime['model'] : null;
        $activeOther = $activeDowntime && $activeDowntime['state'] === 'OTHER' ? $activeDowntime['model'] : null;

        $activeState = $activeDowntime ? $activeDowntime['state'] : 'RUNNING';
        $activeOperatorName = $activeDowntime ? $activeDowntime['pic'] : null;
        $activeDowntimeReason = $activeDowntime ? $activeDowntime['reason'] : null;
        $activeStateStartTime = $activeDowntime ? $activeDowntime['start_time'] : null;
        $activeOperatorProfile = null;

        if ($activeDowntime && $activeOperatorName) {
            $opUser = OperatorUser::where('name', $activeOperatorName)->first();
            $activeOperatorProfile = $opUser && $opUser->profile_picture
                ? asset('storage/' . $opUser->profile_picture)
                : asset('images/default_profile.jpg');
        }

        $otherDowntimeReasons = MachineDowntimeService::otherReasons();

        $checklistProdDate = \Carbon\Carbon::now('Asia/Jakarta')->subHours(7)->subMinutes(30)->format('Y-m-d');
        $hasMaintenanceChecklistToday = \App\Models\MaintenanceCheckHeader::where('machine_id', $userId)->where('date', $checklistProdDate)->exists();

        return view('dashboards.dashboard-operator', compact(
            'hasMaintenanceChecklistToday',
            'files',
            'datas',
            'itemCode',
            'uniquedata',
            'machineJobShift',
            'dataWithSpkNo',
            'machinejobid',
            'itemCollections',
            'mouldChangeLogs',
            'adjustMachineLogs',
            'repairMachineLogs',
            'otherDowntimeLogs',
            'otherDowntimeReasons',
            'zone',
            'pengawasName',
            'pengawasProfile',
            'activeDIC',
            'totalScannedQuantity',
            'scannedCount',
            'hourlyRemarksActiveDIC',
            'hourlyRemarks',
            'spkData',
            'todayitems',
            'ngData',
            'outputLogs',
            'activeState',
            'activeAdjust',
            'activeRepair',
            'activeOther',
            'activeDowntimeReason',
            'activeOperatorName',
            'activeOperatorProfile',
            'activeStateStartTime',
            'defaultNextItemCode',
            'setupMolders',
            'adjusters',
            'maintenanceOperators',
            'allOperators',
            'assignedOperators',
            'user',
            'targetUserId',
            'isCollabEmbed',
            'collabMachines',
            'loggedInMachineUser'
        ));
    }

    /**
     * Dedicated Moulding BOM Progress Dashboard (previously dashboard-admin).
     */
    public function mouldingBomDashboard()
    {
        return view('dashboards.dashboard-admin');
    }

    // function untuk add NG (operator)
    public function addNg(Request $request, $id)
    {
        if ($guard = $this->guardNotPaused($request)) {
            return $guard;
        }

        $request->validate([
            'ng_quantity' => 'required|integer|min:1',
            'ng_type_id' => 'required|integer',
            'ng_remarks' => 'nullable|string',
        ]);

        ProductionNgDetail::create([
            'hourly_remark_id' => $id,
            'ng_type_id' => $request->ng_type_id,
            'ng_quantity' => $request->ng_quantity,
            'ng_remarks' => $request->ng_remarks,
        ]);

        // Hitung ulang total NG
        $totalNg = ProductionNgDetail::where('hourly_remark_id', $id)
            ->sum('ng_quantity');

        // Update kolom NG di hourly remarks
        HourlyRemark::where('id', $id)
            ->update(['NG' => $totalNg]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'NG added successfully!',
                'total_ng' => $totalNg,
            ]);
        }

        return back()->with('success', 'NG added successfully!');
    }

    // function untuk show ng detail (operator)
    public function showNgDetail($id)
    {
        try {
            $ng = ProductionNgDetail::with('ngType')->findOrFail($id);

            return response()->json($ng);
        } catch (\Exception $e) {
            return response()->json(['error' => 'NG not found'], 404);
        }
    }

    // function untuk update ng detail (operator)
    public function updateNgDetail(Request $request, $id)
    {
        if ($guard = $this->guardNotPaused($request)) {
            return $guard;
        }

        $request->validate([
            'ng_quantity' => 'required|integer|min:1',
            'ng_type_id' => 'required|integer',
            'ng_remarks' => 'nullable|string',
        ]);

        try {
            $ng = ProductionNgDetail::findOrFail($id);

            $ng->update([
                'ng_type_id' => $request->ng_type_id,
                'ng_quantity' => $request->ng_quantity,
                'ng_remarks' => $request->ng_remarks,
            ]);

            // Update total NG di hourly remark
            $totalNg = 0;
            if ($ng->hourlyRemark) {
                $totalNg = (int) $ng->hourlyRemark->ngDetails()->sum('ng_quantity');
                $ng->hourlyRemark->update([
                    'NG' => $totalNg,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'NG updated successfully',
                'total_ng' => $totalNg,
                'hourly_remark_id' => $ng->hourly_remark_id,
                'ng_detail' => $ng->fresh(['ngType']),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update NG: ' . $e->getMessage(),
            ], 500);
        }
    }

    // function untuk delete ng detail (operator)
    public function destroyNgDetail($id)
    {
        if ($guard = $this->guardNotPaused(request())) {
            return $guard;
        }

        try {
            $ng = ProductionNgDetail::findOrFail($id);
            $hourly = $ng->hourlyRemark;
            $hourlyRemarkId = $ng->hourly_remark_id;

            $ng->delete();

            // Update total
            $totalNg = 0;
            if ($hourly) {
                $totalNg = (int) $hourly->ngDetails()->sum('ng_quantity');
                $hourly->update([
                    'NG' => $totalNg,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'NG deleted successfully',
                'total_ng' => $totalNg,
                'hourly_remark_id' => $hourlyRemarkId,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete NG: ' . $e->getMessage(),
            ], 500);
        }
    }

    // function untuk get ng details of an hourly remark (JSON)
    public function getHourlyRemarkNgDetails($id)
    {
        $remark = HourlyRemark::with('ngDetails.ngType')->findOrFail($id);

        return response()->json([
            'success' => true,
            'hourly_remark_id' => $remark->id,
            'total_ng' => (int) ($remark->NG ?? 0),
            'ng_details' => $remark->ngDetails->map(function ($detail) {
                return [
                    'id' => $detail->id,
                    'hourly_remark_id' => $detail->hourly_remark_id,
                    'ng_type_id' => $detail->ng_type_id,
                    'ng_type_name' => $detail->ngType?->ng_type ?? 'Unknown',
                    'ng_quantity' => (int) $detail->ng_quantity,
                    'ng_remarks' => $detail->ng_remarks ?? '',
                ];
            }),
        ]);
    }

    // function untuk update remark & operator pic & actual (operator)
    public function updateRemark(Request $request, $id)
    {
        if ($guard = $this->guardNotPaused($request)) {
            return $guard;
        }

        $request->validate([
            'remark' => 'nullable|string',
            'actual_production' => 'nullable|integer|min:0',
            'target' => 'nullable|integer|min:0',
            'pic' => 'nullable|string',
            'pic_2' => 'nullable|string',
            'pic_3' => 'nullable|string',
        ]);

        $remark = HourlyRemark::findOrFail($id);
        if ($request->has('remark')) {
            $remark->remark = $request->remark;
        }
        if ($request->has('actual_production')) {
            $remark->actual_production = $request->actual_production;
        }
        if ($request->has('target') && is_numeric($request->target)) {
            $remark->target = (int) $request->target;
        }
        if ($request->has('pic')) {
            $remark->pic = $request->pic;
        }
        if ($request->has('pic_2')) {
            $remark->pic_2 = $request->pic_2;
        }
        if ($request->has('pic_3')) {
            $remark->pic_3 = $request->pic_3;
        }

        if (! is_null($remark->actual_production)) {
            $remark->is_achieve = ($remark->target > 0 && $remark->actual_production >= $remark->target) ? 1 : 0;
        }

        $remark->save();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Remark updated successfully']);
        }

        return back()->with('success', 'Remark updated successfully');
    }

    // function untuk update employee name di table machine job (operator)
    public function updateEmployeeName(Request $request)
    {
        $loggedInUserId = $this->resolveTargetMachineUser($request)->id;
        if ($guard = $this->guardNotPaused($request, $loggedInUserId)) {
            return $guard;
        }
        $machineJob = MachineJob::where('user_id', $loggedInUserId)->first();
        if (! $machineJob) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['message' => 'Machine job not found'], 404);
            }

            return redirect()->back()->with('error', 'Machine job not found.');
        }

        // Update the employee_name (support JSON, array of operators, and single string)
        if ($request->has('operators_json')) {
            $decoded = json_decode((string) $request->input('operators_json'), true);
            $operators = is_array($decoded) ? $decoded : [];
            $machineJob->employee_name = implode(', ', array_values(array_filter(array_map('trim', $operators))));
        } elseif ($request->has('operators')) {
            $operators = (array) $request->input('operators');
            $machineJob->employee_name = implode(', ', array_values(array_filter(array_map('trim', $operators))));
        } elseif ($request->has('employee_name')) {
            $machineJob->employee_name = $request->input('employee_name');
        }
        $machineJob->save();

        // Backfill active DIC's hourly remarks if pic_2 or pic_3 are currently missing
        if ($machineJob->dic_id && ! empty($machineJob->employee_name)) {
            $ops = array_values(array_filter(array_map('trim', explode(',', $machineJob->employee_name))));
            $p2 = $ops[1] ?? null;
            $p3 = $ops[2] ?? null;
            if ($p2 || $p3) {
                $remarksToUpdate = HourlyRemark::where('dic_id', $machineJob->dic_id)->get();
                foreach ($remarksToUpdate as $r) {
                    $changed = false;
                    if ($p2 && (empty($r->pic_2) || $r->pic_2 === '-')) {
                        $r->pic_2 = $p2;
                        $changed = true;
                    }
                    if ($p3 && (empty($r->pic_3) || $r->pic_3 === '-')) {
                        $r->pic_3 = $p3;
                        $changed = true;
                    }
                    if ($changed) {
                        $r->save();
                    }
                }
            }
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Employee name updated successfully.',
                'employee_name' => $machineJob->employee_name,
            ]);
        }

        // Redirect back or wherever needed
        return redirect()->back()->with('success', 'Employee name updated successfully.');
    }

    // function untuk update item code di table machine job (operator)
    public function updateMachineJob(Request $request)
    {
        if ($guard = $this->guardNotPaused($request)) {
            return $guard;
        }

        // Validate the input
        $request->validate([
            'dic_id' => 'required|integer',
        ]);

        // Get the authenticated user
        $user = auth()->user();

        // Get the DailyItemCode ID from the form input
        $dicId = $request->input('dic_id');

        // Find the specific DailyItemCode for the user
        $targetDIC = DailyItemCode::where('id', $dicId)
            ->where('user_id', $user->id)
            ->whereNull('is_done')
            ->first();

        if ($targetDIC) {
            // Find the machine job record related to the user
            $machineJob = MachineJob::where('user_id', $user->id)->first();

            if ($machineJob) {
                // Update the machine job with the new item_code, dic_id, and shift
                $machineJob->item_code = $targetDIC->item_code;
                $machineJob->dic_id = $targetDIC->id;
                $machineJob->shift = $targetDIC->shift;
                $machineJob->save();

                return redirect()->back()->with('success', 'Machine job updated successfully.');
            } else {
                return redirect()->back()->with('error', 'Machine job record not found.');
            }
        } else {
            return redirect()
                ->back()
                ->withErrors(['dic_id' => 'Jadwal kerja tidak ditemukan atau sudah selesai.'])
                ->withInput()
                ->with('error', 'Jadwal kerja tidak ditemukan atau sudah selesai.');
        }
    }

    // UNUSED | function untuk generate barcode berdasarkan spk dan item code yang ada (UNSTABLE)
    public function itemCodeBarcode($item_code, $quantity)
    {
        try {
            // Fetch SPK data for the given item code
            $datas = SpkMaster::where('item_code', $item_code) // atau 'created_at', tergantung nama kolomnya
                ->get();

            if ($datas->isEmpty()) {
                return redirect()->back()->with('error', 'No SPK data found for the given item code.');
            }

            // Fetch master item data
            $masteritem = MasterListItem::where('item_code', $item_code)->first();

            if (! $masteritem) {
                return redirect()->back()->with('error', 'No master item found for the given item code.');
            }

            // Get the standard packaging list value
            $perpack = $masteritem->standart_packaging_list;

            if (! $perpack || $perpack == 0) {
                return redirect()->back()->with('error', 'Standard packaging list (per pack) is invalid or zero.');
            }

            // Calculate the number of labels needed
            $label = (int) ceil($quantity / $perpack);
            $uniquedata = [];
            $previous_spk = null; // Variable to track the previous SPK
            $start_label = null; // Variable to store start_label for each SPK

            $labels = []; // Initialize labels array

            foreach ($datas as $data) {
                $available_quantity = $data->planned_quantity - $data->completed_quantity;

                // Check if the available quantity is sufficient
                if ($available_quantity <= 0) {
                    continue; // Skip this SPK as there's no available quantity
                }

                if ($quantity <= $available_quantity) {
                    $available_quantity = $quantity;
                }

                $deficit = 0;
                if ($data->completed_quantity === 0) {
                    $labelstart = 0;
                } else {
                    $labelstart = ceil($data->completed_quantity / $perpack);
                }

                if ($deficit != 0) {
                    $available_quantity -= $deficit;
                    $deficit = 0;
                }

                while ($available_quantity > 0 && $quantity > 0) {
                    if ($available_quantity >= $perpack && $quantity >= $perpack) {
                        // Assign a full label to this SPK
                        $labelstart++;
                        $labels[] = [
                            'spk' => $data->spk_number,
                            'item_code' => $data->item_code,
                            'item_name' => $masteritem->item_name,
                            'warehouse' => 'FG',
                            'quantity' => $perpack,
                            'label' => $labelstart,
                        ];

                        // Check if SPK has changed
                        if ($previous_spk !== $data->spk_number) {
                            // If SPK has changed, set start_label and reset end_label
                            $start_label = $labelstart;
                            $previous_spk = $data->spk_number;
                        }

                        $key = $data->spk_number . '|' . $data->item_code;
                        if (isset($uniquedata[$key])) {
                            $uniquedata[$key]['count']++;
                            $uniquedata[$key]['end_label'] = $labelstart; // Update end_label as it progresses
                        } else {
                            $uniquedata[$key] = [
                                'spk' => $data->spk_number,
                                'item_code' => $data->item_code,
                                'item_name' => $masteritem->item_name,
                                'count' => 1,
                                'start_label' => $start_label, // Set start_label for this SPK
                                'end_label' => $labelstart, // Initially, end_label is the same as start_label
                            ];
                        }

                        $available_quantity -= $perpack;
                        $quantity -= $perpack;
                    } else {
                        // Assign a partial label to this SPK and move to the next
                        $labelstart++;
                        $labels[] = [
                            'spk' => $data->spk_number,
                            'item_code' => $data->item_code,
                            'item_name' => $masteritem->item_name,
                            'warehouse' => 'FG',
                            'quantity' => $available_quantity, // Use remaining available quantity
                            'label' => $labelstart,
                        ];

                        $key = $data->spk_number . '|' . $data->item_code;
                        if (isset($uniquedata[$key])) {
                            $uniquedata[$key]['count']++;
                            $uniquedata[$key]['end_label'] = $labelstart; // Update end_label for partial labels
                        } else {
                            $uniquedata[$key] = [
                                'spk' => $data->spk_number,
                                'item_code' => $data->item_code,
                                'item_name' => $masteritem->item_name,
                                'count' => 1,
                                'start_label' => $start_label,
                                'end_label' => $labelstart,
                            ];
                        }
                        $deficit = $available_quantity;
                        $quantity -= $available_quantity;
                        $available_quantity = 0;
                    }
                }

                if ($quantity <= 0) {
                    break; // Exit the loop if the required quantity has been processed
                }
            }

            if (empty($labels)) {
                return redirect()->back()->with('error', 'No labels were generated. Please check the available quantity and try again.');
            }

            // Convert uniquedata to array format
            $uniquedata = array_values($uniquedata);

            // Generate barcodes
            $barcodeGenerator = new DNS1D;
            $qrCodeWriter = new PngWriter;
            $barcodes = [];
            $qrcodes = [];
            foreach ($labels as $labelData) {
                // First barcode with all data
                $barcodeData1 = implode("\t", [$labelData['spk'], $labelData['item_code'], $labelData['warehouse'], $labelData['quantity'], $labelData['label']]);

                // Second barcode with subset of data
                $barcodeData2 = implode("\t", [$labelData['item_code'], $labelData['warehouse'], $labelData['quantity'], $labelData['label']]);

                //BARCODE SIZE IS 1 , 25

                $barcodes[] = [
                    'first' => $barcodeGenerator->getBarcodeHTML($barcodeData1, 'C128', 1, 50),
                    'second' => $barcodeGenerator->getBarcodeHTML($barcodeData2, 'C128', 1, 55),
                ];
                $qrCodeData = implode("\t", [$labelData['spk'], $labelData['quantity'], $labelData['warehouse'], $labelData['label']]);
                // dd($qrCodeData);
                $qrCode = new QrCode(
                    data: $qrCodeData,
                    errorCorrectionLevel: ErrorCorrectionLevel::Medium,
                    size: 70,
                    margin: 5
                );

                // Create the QR code image with PngWriter
                $writer = new PngWriter;
                $qrCodeResult = $writer->write($qrCode);

                // Get the PNG image as a string
                $qrCodeImage = $qrCodeResult->getString();

                // Base64 encode the image to embed in HTML
                $qrcodes[] = base64_encode($qrCodeImage);

            }

            return view('barcodeMachineJob', compact('labels', 'barcodes', 'qrcodes'));
        } catch (\Exception $e) {
            // Optionally log the error
            // Log::error('Error generating barcodes: ' . $e->getMessage());

            // Return error message to the user
            return redirect()
                ->back()
                ->with('error', 'An unexpected error occurred: ' . $e->getMessage());
        }
    }

    // function untuk proses barcode produk per box (operator)
    public function procesProductionBarcodes(Request $request)
    {
        if ($guard = $this->guardNotPaused($request)) {
            return $guard;
        }

        $datas = json_decode($request->input('datas'), true);
        $uniquedata = json_decode($request->input('uniqueData'));
        $activeDIC = json_decode($request->input('activedic'));
        // dd($activeDIC);

        $spk_code = $request->input('spk_code_auto');
        $quantity = $request->input('quantity_auto');
        $warehouse = $request->input('warehouse_auto');
        $label = $request->input('label_auto');
        $user = $request->input('nik') ?? session('verifiedNIK');
        $now = Carbon::now('Asia/Jakarta');

        $targetMachineUser = $this->resolveTargetMachineUser($request);
        $loggedInUserId = $targetMachineUser->id;

        // Ambil MachineJob aktif milik user/mesin yang sedang login
        $machineJob = MachineJob::where('user_id', $loggedInUserId)->first();
        $activeDicId = $machineJob?->dic_id ?? null;

        // Cari DailyItemCode berdasarkan dic_id tersebut
        $resolvedDIC = null;
        if ($activeDicId) {
            $resolvedDIC = DailyItemCode::where('id', $activeDicId)
                ->where('user_id', $loggedInUserId)
                ->first();
        }

        // Jika tidak ditemukan dic_id di machine_job (misal operator belum meng-assign job tapi langsung scan),
        // maka fallback mencari DIC aktif yang belum selesai hari ini
        if (! $resolvedDIC) {
            $isOvernightWindow = $now->hour < 7 || ($now->hour === 7 && $now->minute < 30);
            $shiftDateA = $isOvernightWindow
                ? Carbon::yesterday('Asia/Jakarta')->toDateString()
                : Carbon::today('Asia/Jakarta')->toDateString();
            $shiftDateB = Carbon::parse($shiftDateA)->addDay()->toDateString();

            $resolvedDIC = DailyItemCode::where('user_id', $loggedInUserId)
                ->whereIn('schedule_date', [$shiftDateA, $shiftDateB])
                ->whereNull('is_done')
                ->first();
        }

        if ($resolvedDIC) {
            $activeDIC = $resolvedDIC;
        } else {
            $errorMessage = 'Error: Tidak ada jadwal produksi (DailyItemCode) aktif yang ditugaskan ke mesin Anda (' . $targetMachineUser->name . '). Harap pilih Pekerjaan terlebih dahulu di Dashboard.';
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                ], 422);
            }

            return redirect()->back()->withErrors(['error' => $errorMessage]);
        }

        // ✅ Perbaikan logika slot waktu
        if ($now->lt(Carbon::createFromTime(7, 30, 0, 'Asia/Jakarta'))) {
            $base = Carbon::yesterday('Asia/Jakarta')->setTime(7, 30, 0);
        } else {
            $base = Carbon::today('Asia/Jakarta')->setTime(7, 30, 0);
        }

        $diffMinutes = $base->diffInMinutes($now);
        $slotIndex = floor($diffMinutes / 60);
        $startTime = $base->copy()->addMinutes($slotIndex * 60)->format('H:i:s');
        $endTime = $base->copy()->addMinutes(($slotIndex + 1) * 60)->format('H:i:s');

        $cycletime = 0;
        if (! empty($activeDIC->temporal_cycle_time)) {
            $cycletime = $activeDIC->temporal_cycle_time; // sudah dalam detik
        } elseif (! empty($activeDIC->master_fg?->cycle_time)) {
            $cycletime = $activeDIC->master_fg->cycle_time * 60; // dari menit ke detik
        }

        if ($cycletime > 0) {
            $target = floor(3600 / $cycletime); // 1 jam = 3600 detik
        } else {
            $target = 0;
        }

        $target *= $activeDIC->effective_cavity;

        // Validasi dasar inputan
        $request->validate([
            'spk_code_auto' => 'required|string',
            'warehouse_auto' => 'required|string',
            'quantity_auto' => 'required|integer|min:1',
            'label_auto' => 'required|string',
        ]);

        $rawLabel = trim((string) $request->input('label_auto'));
        $spkCodeClean = trim((string) $request->input('spk_code_auto'));
        $originalRawLabel = $rawLabel;
        $wasRecovered = false;

        // 1. Auto-recovery: Jika nomor label tertempel dengan kode SPK di belakangnya (misal '30026026744' dari label 300 + SPK 26026744 karena scan terlalu cepat)
        if (! empty($spkCodeClean) && str_ends_with($rawLabel, $spkCodeClean) && strlen($rawLabel) > strlen($spkCodeClean)) {
            $candidateLabel = substr($rawLabel, 0, -strlen($spkCodeClean));
            if (is_numeric($candidateLabel) && (int) $candidateLabel > 0) {
                $rawLabel = (string) (int) $candidateLabel;
                $wasRecovered = true;
            }
        }

        // 2. Proteksi Stutter / Repetisi: Jika ada pengulangan digit >= 5 kali (misal '36666666666666666')
        if (preg_match('/(\d)\1{4,}/', $rawLabel)) {
            $errMsg = "Nomor label '{$rawLabel}' tidak valid karena scanner mengalami stutter / tombol macet. Harap periksa scanner dan scan ulang.";
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'status' => 'stutter',
                    'label' => $rawLabel,
                    'message' => $errMsg,
                ], 422);
            }

            return redirect()->back()->withErrors(['error' => $errMsg]);
        }

        // 3. Validasi batas wajar: nomor urut label box harus berupa angka 1 s/d 6 digit (1 - 999999)
        if (! preg_match('/^[1-9]\d{0,5}$/', $rawLabel)) {
            $errMsg = "Format nomor label '{$rawLabel}' tidak valid. Nomor label harus berupa 1 s/d 6 digit angka.";
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'status' => 'invalid_format',
                    'label' => $rawLabel,
                    'message' => $errMsg,
                ], 422);
            }

            return redirect()->back()->withErrors(['error' => $errMsg]);
        }

        $label = $rawLabel;

        $dicId = $activeDIC->id;

        $hourlyRemark = HourlyRemark::where('dic_id', $dicId)
            ->where('start_time', $startTime)
            ->where('end_time', $endTime)
            ->first();

        $existingSpk = SpkMaster::where('spk_number', $spk_code)->first();

        if (! $existingSpk) {
            $errMsg = "Kode SPK '{$spk_code}' (Label #{$label}) tidak ditemukan dalam master SPK.";
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'status' => 'spk_not_found',
                    'label' => $label,
                    'spk_code' => $spk_code,
                    'message' => $errMsg,
                ], 422);
            }

            return redirect()->back()->withErrors(['error' => $errMsg]);
        }

        $warehouse = strtoupper(trim($warehouse));

        // Legacy labels may use defaults from the print forms. Custom warehouses
        // are accepted when the SPK or the matching print range authorizes them.
        $knownWarehouse = in_array($warehouse, ['FFI', 'KRFFI', 'WFI', 'FG', 'RM'], true)
            || $warehouse === strtoupper(trim((string) $existingSpk->warehouse))
            || CustomBarcodeLog::where('spk_number', $spk_code)
                ->where('warehouse', $warehouse)
                ->where('start_label', '<=', (int) $label)
                ->where('end_label', '>=', (int) $label)
                ->exists();

        if (! $knownWarehouse) {
            $message = "Warehouse '{$warehouse}' tidak valid untuk SPK ini. Harap scan ulang.";
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'status' => 'invalid_warehouse',
                    'label' => $label,
                    'spk_code' => $spk_code,
                    'message' => $message,
                ], 422);
            }

            return back()->withErrors(['error' => $message]);
        }

        try {
            DB::beginTransaction();

            $existingScan = ProductionScannedData::where('spk_code', $spk_code)
                ->where('label', $label)
                ->lockForUpdate()
                ->first();

            if ($existingScan) {
                DB::rollBack();
                $errMsg = "Label #{$label} pada SPK {$spk_code} sudah pernah discan sebelumnya!";
                if ($request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'status' => 'duplicate',
                        'label' => $label,
                        'spk_code' => $spk_code,
                        'message' => $errMsg,
                    ], 422);
                }

                return redirect()->back()->withErrors(['error' => $errMsg]);
            }

            $trueItemcode = SpkMaster::where('spk_number', $spk_code)->first()?->item_code ?? $activeDIC->item_code;

            ProductionScannedData::create([
                'spk_code' => $spk_code,
                'dic_id' => $dicId,
                'item_code' => $trueItemcode,
                'quantity' => $quantity,
                'warehouse' => $warehouse,
                'label' => $label,
                'user' => $user,
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'label' => $label,
                    'message' => 'Gagal memproses scan barcode: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->withErrors(['error' => 'Gagal memproses scan barcode: ' . $e->getMessage()]);
        }

        // ✅ PERBAIKAN: Hitung total actual dengan datetime range yang tepat
        $slotStart = $base->copy()->addMinutes($slotIndex * 60);
        $slotEnd = $base->copy()->addMinutes(($slotIndex + 1) * 60);

        // Jika endTime lebih kecil dari startTime, berarti slot melewati midnight
        $timeTz = $this->timeConvertTzSql();
        if ($endTime < $startTime) {
            // Contoh: startTime = 23:30:00, endTime = 00:30:00
            // Query split jadi 2 bagian: 23:30-23:59 dan 00:00-00:30
            $totalActual = ProductionScannedData::where('dic_id', $dicId)
                ->where(function ($query) use ($startTime, $timeTz) {
                    $query->whereRaw("{$timeTz} >= ?", [$startTime])
                        ->whereRaw("{$timeTz} <= '23:59:59'");
                })
                ->orWhere(function ($query) use ($dicId, $endTime, $timeTz) {
                    $query->where('dic_id', $dicId)
                        ->whereRaw("{$timeTz} >= '00:00:00'")
                        ->whereRaw("{$timeTz} < ?", [$endTime]);
                })
                ->sum('quantity');
        } else {
            // Slot normal dalam satu hari
            $totalActual = ProductionScannedData::where('dic_id', $dicId)
                ->whereRaw("{$timeTz} >= ?", [$startTime])
                ->whereRaw("{$timeTz} < ?", [$endTime])
                ->sum('quantity');
        }

        $pic2 = $request->input('pic_2');
        $pic3 = $request->input('pic_3');

        // Fallback ke MachineJob assigned operators jika belum terisi dari request
        if (empty($pic2) || empty($pic3)) {
            $machineJobOps = array_values(array_filter(array_map('trim', explode(',', $machineJob?->employee_name ?? ''))));
            if (empty($pic2) && isset($machineJobOps[1])) {
                $pic2 = $machineJobOps[1];
            }
            if (empty($pic3) && isset($machineJobOps[2])) {
                $pic3 = $machineJobOps[2];
            }
        }

        $isAchieve = 0;

        if ($hourlyRemark) {
            $updateData = [
                'actual' => $totalActual,
                'is_achieve' => $isAchieve,
                'updated_at' => now(),
            ];
            if (! empty($pic2)) {
                $updateData['pic_2'] = $pic2;
            }
            if (! empty($pic3)) {
                $updateData['pic_3'] = $pic3;
            }
            $hourlyRemark->update($updateData);
        } else {
            HourlyRemark::create([
                'dic_id' => $dicId,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'target' => $target,
                'actual' => $totalActual,
                'is_achieve' => $isAchieve,
                'pic' => $user,
                'pic_2' => ! empty($pic2) ? $pic2 : null,
                'pic_3' => ! empty($pic3) ? $pic3 : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $successMsg = $wasRecovered
            ? "Label #{$label} berhasil dicatat (Otomatis dikoreksi dari '{$originalRawLabel}')."
            : "Label #{$label} berhasil dicatat.";

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'status' => $wasRecovered ? 'recovered' : 'success',
                'was_recovered' => $wasRecovered,
                'original_label' => $originalRawLabel,
                'label' => $label,
                'spk_code' => $spk_code,
                'quantity' => $quantity,
                'item_code' => $trueItemcode,
                'time' => now('Asia/Jakarta')->format('H:i:s'),
                'message' => $successMsg,
            ]);
        }

        return redirect()->route('dashboard')->with('deactivateScanMode', false);
    }

    // function untuk submit spk jika shift sudah selesai (operator)
    public function submitSPK(Request $request)
    {
        $all = $request->all(); // atau dd($request->all());
        $datas = json_decode($request->input('datas'), true);
        $uniquedata = json_decode($request->input('uniqueData'));
        $dic = json_decode($request->input('activedic'));
        $targetMachineUser = $this->resolveTargetMachineUser($request);
        $loggedInUserId = $targetMachineUser->id;

        // Validasi: pastikan DIC yang disubmit adalah milik mesin yang sedang login (auth()->user()) dan belum selesai (is_done is null)
        if (! $dic || $dic->user_id != $loggedInUserId || ! is_null($dic->is_done)) {
            $now = Carbon::now('Asia/Jakarta');
            $isOvernightWindow = $now->hour < 7 || ($now->hour === 7 && $now->minute < 30);
            $shiftDateA = $isOvernightWindow
                ? Carbon::yesterday('Asia/Jakarta')->toDateString()
                : Carbon::today('Asia/Jakarta')->toDateString();
            $shiftDateB = Carbon::parse($shiftDateA)->addDay()->toDateString();

            // Cari DIC aktif milik user yang login untuk mengamankan data (hanya pada rentang tanggal jadwal hari ini/besok)
            $resolvedDIC = DailyItemCode::where('user_id', $loggedInUserId)
                ->whereIn('schedule_date', [$shiftDateA, $shiftDateB])
                ->whereNull('is_done')
                ->first();

            if (! $resolvedDIC) {
                $resolvedDIC = DailyItemCode::where('user_id', $loggedInUserId)
                    ->whereIn('schedule_date', [$shiftDateA, $shiftDateB])
                    ->orderBy('schedule_date', 'desc')
                    ->first();
            }

            if ($resolvedDIC) {
                $dic = $resolvedDIC;
            } else {
                return redirect()->back()->withErrors(['error' => 'Error: Jadwal aktif untuk mesin Anda (' . auth()->user()->name . ') pada tanggal hari ini tidak ditemukan. Tidak dapat melakukan submit.']);
            }
        }
        $dicId = $dic->id;

        // Catatan: completed_quantity di spk_masters tidak di-increment manual di sini,
        // melainkan tersinkronisasi murni dari SAP (Receipt Production / SAP Production Order Sync).

        // Safety net: close any unclosed downtime sessions across all 4 tables
        // (normally unreachable because the machine screen & endpoints are locked while paused)
        app(MachineDowntimeService::class)->closeAllOpen($loggedInUserId, '[Auto-closed on SPK submit]');

        // Update status DIC jadi done
        DailyItemCode::where('id', $dicId)->update(['is_done' => 1]);

        $machineJob = MachineJob::where('user_id', $loggedInUserId)->first();
        if ($machineJob) {
            $machineJob->update([
                'item_code' => null,
                'shift' => null,
                'dic_id' => null,
            ]);
        }

        return redirect()->back()->with('success', 'Shift SPK berhasil diselesaikan.');
    }

    // function untuk reset jobs manual (operator)
    public function resetJobs(Request $request)
    {
        if ($guard = $this->guardNotPaused($request)) {
            return $guard;
        }

        $uniquedata = json_decode($request->input('uniqueData'), true);
        $datas = json_decode($request->input('datas'));

        $reportUpdated = false;
        $updatedSpkNo = null;

        if (! empty($uniquedata)) {
            foreach ($uniquedata as $uniquedatum) {
                $targetQuantity = $uniquedatum['count'] ?? 0;
                $actualProductionQuantity = $uniquedatum['scannedData'] ?? 0;

                if ($actualProductionQuantity < $targetQuantity) {
                    $dataSendToPpic = [
                        'machine_id' => auth()->user()->id,
                        'spk_no' => $uniquedatum['spk'],
                        'target' => $targetQuantity,
                        'scanned' => $actualProductionQuantity,
                        'outstanding' => $targetQuantity - $actualProductionQuantity,
                    ];

                    $dataWithSpkNo = ProductionReport::where('spk_no', $uniquedatum['spk'])->first();
                    if ($dataWithSpkNo) {
                        $dataWithSpkNo->update($dataSendToPpic);
                        $reportUpdated = true;
                        $updatedSpkNo = $dataWithSpkNo->spk_no;
                    } else {
                        ProductionReport::create($dataSendToPpic);
                        // Send mail notification
                        $ppicUser = User::where('name', 'budiman')->first();
                        if ($ppicUser) {
                            $ppicUser->notify(new \App\Notifications\ProductionReportCreated($dataSendToPpic));
                        }
                    }
                }
            }
        }

        // Reset the machine job
        $machineJob = MachineJob::where('user_id', $loggedInUserId)->first();
        if ($machineJob) {
            $machineJob->update([
                'item_code' => null,
                'shift' => null,
                'dic_id' => null,
            ]);
        }

        if ($reportUpdated) {
            return redirect()
                ->back()
                ->with([
                    'success' => 'Successfully updating spk number ' . $updatedSpkNo,
                    'deactivateScanMode' => true,
                ]);
        }

        return redirect()
            ->back()
            ->with([
                'success' => 'Data sent to PPIC!',
                'deactivateScanMode' => true, // Add this flag
            ]);

        // Find all jobs related to the user
        $jobs = MachineJob::where('user_id', auth()->user()->id)->get();

        // Loop through the jobs and reset the item_code (or other relevant fields)
        foreach ($jobs as $job) {
            $job->item_code = null; // Or any default value you'd like
            $job->save(); // Save the changes to the database
        }

        // Optionally return a message or redirect the user
        return redirect()->back()->with('success', 'Jobs have been reset successfully.');
    }

    public function dashboardPlastic()
    {
        $datas = DailyItemCode::with('machinerelation', 'user', 'scannedData')->get();
        //    dd($datas);

        return view('dashboard_plasticinjection', compact('datas'));
    }

    public function startMouldChange(Request $request)
    {
        $userId = Auth::id();
        $today = Carbon::now()->format('Y-m-d');

        $request->validate([
            'pic_name' => 'required|string|max:255',
            'item_code' => 'nullable|string|max:255',
        ]);

        $currentItemCode = MachineJob::where('user_id', $userId)->value('item_code');
        $operatorUser = OperatorUser::where('name', $request->pic_name)->first();

        $nextItemCode = $request->item_code;

        if (! $nextItemCode) {
            // Ambil semua item hari ini (pakai schedule_date karena beda field)
            $dailyItems = DailyItemCode::where('user_id', $userId)
                ->whereDate('schedule_date', $today)
                ->orderBy('start_time', 'asc')
                ->pluck('item_code')
                ->toArray();

            $currentIndex = array_search($currentItemCode, $dailyItems);

            if ($currentIndex !== false && isset($dailyItems[$currentIndex + 1])) {
                // Masih ada item berikutnya hari ini
                $nextItemCode = $dailyItems[$currentIndex + 1];
            } else {
                // Kalau current item gak ada di hari ini atau sudah di akhir
                if ($currentIndex === false) {
                    // Coba ambil item pertama hari ini
                    $nextItemCode = $dailyItems[0] ?? null;
                }

                // Kalau tetap null, coba ambil item pertama besok
                if (! $nextItemCode) {
                    $nextDay = Carbon::tomorrow()->format('Y-m-d');
                    $nextDayItem = DailyItemCode::where('user_id', $userId)
                        ->whereDate('schedule_date', $nextDay)
                        ->orderBy('start_time', 'asc')
                        ->value('item_code');
                    $nextItemCode = $nextDayItem ?? null;
                }

                // 🔥 Fallback terakhir: cari item yang belum selesai (is_done = null)
                if (! $nextItemCode) {
                    $undoneItem = DailyItemCode::where('user_id', $userId)
                        ->whereNull('is_done')
                        ->orderBy('start_time', 'asc')
                        ->value('item_code');
                    $nextItemCode = $undoneItem ?? null;
                }
            }
        }

        // Kalau tetap gak ada, berarti belum ada job yang bisa diassign
        if (! $nextItemCode) {
            return response()->json(['message' => 'Belum ada item yang diassign atau belum ada item yang belum selesai.']);
        }

        // Guard: cek apakah ada downtime apapun yang masih aktif (cross-table, HTTP 423)
        if ($guard = $this->resolvePausedStartGuard($userId)) {
            return $guard;
        }

        // Buat log mould change baru
        $mouldChange = MouldChangeLog::create([
            'user_id' => $userId,
            'pic' => $request->pic_name,
            'item_code' => $nextItemCode,
            'created_at' => Carbon::now(),
        ]);

        return response()->json(['message' => 'Mould change started', 'log_id' => $mouldChange->id, 'operator' => [
            'name' => $operatorUser->name,
            'profile_path' => $operatorUser->profile_picture
                ? asset('storage/' . $operatorUser->profile_picture)
                : asset('images/default_profile.jpg'),
        ]]);
    }

    public function startAdjustMachine(Request $request)
    {
        $userId = Auth::id();
        $today = Carbon::now()->format('Y-m-d');

        $request->validate([
            'pic_name' => 'required|string|max:255',
            'item_code' => 'nullable|string|max:255',
        ]);

        $karawangAdjusters = [
            'Haerul Anwar',
            'Rudi Siswanto',
            'Rodi Khayrudin',
            'Agung Setyawan',
        ];

        $user = Auth::user();
        $machineName = strtoupper(trim($user->name ?? ''));
        $isKarawangMachine = str_starts_with($machineName, 'K');

        if ($isKarawangMachine && ! in_array($request->pic_name, $karawangAdjusters)) {
            return response()->json([
                'error' => 'Mesin Karawang (' . ($user->name ?? 'K') . ') hanya boleh di-adjust oleh adjuster Karawang: ' . implode(', ', $karawangAdjusters) . '.',
            ], 422);
        }

        if (! $isKarawangMachine && in_array($request->pic_name, $karawangAdjusters)) {
            return response()->json([
                'error' => 'Adjuster Karawang (' . $request->pic_name . ') tidak diizinkan melakukan adjust pada mesin KBN (' . ($user->name ?? 'KBN') . ').',
            ], 422);
        }

        $currentItemCode = MachineJob::where('user_id', $userId)->value('item_code');
        $operatorUser = OperatorUser::where('name', $request->pic_name)->first();

        $nextItemCode = $request->item_code;

        if (! $nextItemCode) {
            if ($currentItemCode) {
                $nextItemCode = $currentItemCode;
            } else {
                // Ambil daftar item hari ini
                $dailyItems = DailyItemCode::where('user_id', $userId)
                    ->whereDate('start_date', $today)
                    ->orderBy('start_time', 'asc')
                    ->pluck('item_code')
                    ->toArray();

                $currentIndex = array_search($currentItemCode, $dailyItems);

                if ($currentIndex !== false && isset($dailyItems[$currentIndex + 1])) {
                    // Masih ada item berikutnya di hari ini
                    $nextItemCode = $dailyItems[$currentIndex + 1];
                } else {
                    // Kalau current item gak ada di hari ini atau sudah di akhir
                    if ($currentIndex === false) {
                        // Coba ambil item pertama hari ini
                        $nextItemCode = $dailyItems[0] ?? null;
                    }

                    // Kalau tetap null, ambil item pertama besok
                    if (! $nextItemCode) {
                        $nextDay = Carbon::tomorrow()->format('Y-m-d');
                        $nextDayItem = DailyItemCode::where('user_id', $userId)
                            ->whereDate('start_date', $nextDay)
                            ->orderBy('start_time', 'asc')
                            ->value('item_code');
                        $nextItemCode = $nextDayItem ?? null;
                    }

                    // 🔥 Fallback terakhir: ambil item_code yang belum selesai (is_done null)
                    if (! $nextItemCode) {
                        $undoneItem = DailyItemCode::where('user_id', $userId)
                            ->whereNull('is_done')
                            ->orderBy('start_time', 'asc')
                            ->value('item_code');

                        $nextItemCode = $undoneItem ?? null;
                    }
                }
            }
        }

        if (! $nextItemCode) {
            return response()->json(['message' => 'Belum ada item yang diassign atau belum ada item yang belum selesai.']);
        }

        // Guard: cek apakah ada downtime apapun yang masih aktif (cross-table, HTTP 423)
        if ($guard = $this->resolvePausedStartGuard($userId)) {
            return $guard;
        }

        // Simpan log
        $adjustMachine = AdjustMachineLog::create([
            'user_id' => $userId,
            'pic' => $request->pic_name,
            'item_code' => $nextItemCode,
            'created_at' => Carbon::now(),
        ]);

        // Simpan rincian NG Adjuster jika ada
        $ngItems = $request->input('ng_items');
        if (is_string($ngItems)) {
            $ngItems = json_decode($ngItems, true);
        }
        if (! empty($ngItems) && is_array($ngItems)) {
            foreach ($ngItems as $item) {
                $ngTypeId = $item['ng_type_id'] ?? null;
                $qty = (int) ($item['ng_quantity'] ?? 0);
                $remarks = isset($item['ng_remarks']) ? trim((string) $item['ng_remarks']) : null;
                if ($ngTypeId && $qty > 0) {
                    AdjustMachineNgDetail::create([
                        'adjust_machine_log_id' => $adjustMachine->id,
                        'ng_type_id' => $ngTypeId,
                        'ng_quantity' => $qty,
                        'ng_remarks' => $remarks,
                    ]);
                }
            }
        }

        return response()->json(['message' => 'Adjust Machine started', 'log_id' => $adjustMachine->id, 'operator' => [
            'name' => $operatorUser->name,
            'profile_path' => $operatorUser->profile_picture
                ? asset('storage/' . $operatorUser->profile_picture)
                : asset('images/default_profile.jpg'),
        ]]);
    }

    public function startRepairMachine(Request $request)
    {
        $userId = Auth::id();
        $today = Carbon::now()->format('Y-m-d');

        $request->validate([
            'pic_name' => 'required|string|max:255',
            'item_code' => 'nullable|string|max:255',
            'problem' => 'nullable|string|max:500',
        ]);

        $currentItemCode = MachineJob::where('user_id', $userId)->value('item_code');
        $operatorUser = OperatorUser::where('name', $request->pic_name)->first();

        $nextItemCode = $request->item_code ? trim((string) $request->item_code) : null;

        if ($nextItemCode !== 'NON-SCHEDULE' && ! $nextItemCode) {
            if ($currentItemCode) {
                $nextItemCode = $currentItemCode;
            } else {
                // Ambil daftar item hari ini
                $dailyItems = DailyItemCode::where('user_id', $userId)
                    ->whereDate('start_date', $today)
                    ->orderBy('start_time', 'asc')
                    ->pluck('item_code')
                    ->toArray();

                $currentIndex = array_search($currentItemCode, $dailyItems);

                if ($currentIndex !== false && isset($dailyItems[$currentIndex + 1])) {
                    $nextItemCode = $dailyItems[$currentIndex + 1];
                } else {
                    if ($currentIndex === false) {
                        $nextItemCode = $dailyItems[0] ?? null;
                    }

                    if (! $nextItemCode) {
                        $nextDay = Carbon::tomorrow()->format('Y-m-d');
                        $nextDayItem = DailyItemCode::where('user_id', $userId)
                            ->whereDate('start_date', $nextDay)
                            ->orderBy('start_time', 'asc')
                            ->value('item_code');
                        $nextItemCode = $nextDayItem ?? null;
                    }

                    if (! $nextItemCode) {
                        $undoneItem = DailyItemCode::where('user_id', $userId)
                            ->whereNull('is_done')
                            ->orderBy('start_time', 'asc')
                            ->value('item_code');

                        $nextItemCode = $undoneItem ?? 'NON-SCHEDULE';
                    }
                }
            }
        }

        // Guard: cek apakah ada downtime apapun yang masih aktif (cross-table, HTTP 423)
        if ($guard = $this->resolvePausedStartGuard($userId)) {
            return $guard;
        }

        // Create a new repair machine log entry
        $logData = [
            'user_id' => $userId,
            'pic' => $request->pic_name,
            'created_at' => Carbon::now(), // Start time
        ];

        if (\Illuminate\Support\Facades\Schema::hasColumn('repair_machine_logs', 'item_code')) {
            $logData['item_code'] = $nextItemCode;
        }
        if ($request->filled('problem') && \Illuminate\Support\Facades\Schema::hasColumn('repair_machine_logs', 'problem')) {
            $logData['problem'] = trim((string) $request->problem);
        }

        $repairmachine = RepairMachineLog::create($logData);

        return response()->json([
            'message' => 'Repair Machine started',
            'repair_id' => $repairmachine->id,
            'log_id' => $repairmachine->id,
            'operator' => [
                'name' => $operatorUser ? $operatorUser->name : $request->pic_name,
                'profile_path' => $operatorUser && $operatorUser->profile_picture
                    ? asset('storage/' . $operatorUser->profile_picture)
                    : asset('images/default_profile.jpg'),
            ],
        ]);
    }

    public function endMouldChange(Request $request)
    {
        $request->validate([
            'remarks' => 'nullable|string|max:500',
        ]);

        $userId = Auth::id();

        // Update the last mould change log where user_id matches
        $mouldChange = MouldChangeLog::where('user_id', $userId)
            ->whereNull('end_time') // Find an ongoing mould change
            ->latest()
            ->first();

        if ($mouldChange) {
            $mouldChange->update(['end_time' => Carbon::now(),
                'remark' => $request->remarks, ]);

            return response()->json(['message' => 'Mould change completed']);
        }

        return response()->json(['error' => 'No active mould change found'], 400);
    }

    private function resetUserJob($userId)
    {
        // Shift hanya bisa berubah lewat manual submit oleh operator (updateMachineJob)
        MachineJob::where('user_id', $userId)->update([
            'item_code' => null,
            'shift' => null,
            'dic_id' => null,
        ]);
    }

    public function resetJob()
    {
        if ($guard = $this->guardNotPaused(request())) {
            return $guard;
        }

        $this->resetUserJob(auth()->id());

        return redirect()->back()->with('success', 'Job has been resetted!');
    }

    public function endAdjustMachine(Request $request)
    {
        $request->validate([
            'remarks' => 'nullable|string|max:500',
        ]);

        $userId = Auth::id();

        // Update the last adjust machine log where user_id matches
        $AdjustMachine = AdjustMachineLog::where('user_id', $userId)
            ->whereNull('end_time')
            ->latest()
            ->first();

        if ($AdjustMachine) {
            $AdjustMachine->update([
                'end_time' => Carbon::now(),
                'remark' => $request->remarks,
            ]);

            // Simpan rincian NG Adjuster saat selesai adjust
            if ($request->has('ng_items')) {
                $ngItems = $request->input('ng_items');
                if (is_string($ngItems)) {
                    $ngItems = json_decode($ngItems, true);
                }
                if (is_array($ngItems)) {
                    $AdjustMachine->ngDetails()->delete();
                    foreach ($ngItems as $item) {
                        $ngTypeId = $item['ng_type_id'] ?? null;
                        $qty = (int) ($item['ng_quantity'] ?? 0);
                        $remarks = isset($item['ng_remarks']) ? trim((string) $item['ng_remarks']) : null;
                        if ($ngTypeId && $qty > 0) {
                            AdjustMachineNgDetail::create([
                                'adjust_machine_log_id' => $AdjustMachine->id,
                                'ng_type_id' => $ngTypeId,
                                'ng_quantity' => $qty,
                                'ng_remarks' => $remarks,
                            ]);
                        }
                    }
                }
            }

            return response()->json(['message' => 'Adjust Machine completed']);
        }

        return response()->json(['error' => 'No active adjust machine found'], 400);
    }

    public function endRepairMachine(Request $request)
    {
        $request->validate([
            'problem' => 'required|string|max:255',
            'remarks' => 'nullable|string|max:500',
        ]);

        $userId = Auth::id();

        $repairLog = RepairMachineLog::where('user_id', $userId)
            ->whereNull('finish_repair')
            ->latest()
            ->first();

        if ($repairLog) {
            $repairLog->update([
                'finish_repair' => Carbon::now(),
                'problem' => $request->problem,
                'remark' => $request->remarks,
            ]);

            return response()->json(['message' => 'Repair Machine completed']);
        }

        return response()->json(['error' => 'No active repair process found'], 400);
    }

    //verify untuk login operator
    public function verifyNIKPassword(Request $request)
    {
        $credentials = $request->validate([
            'nik' => 'required|string',
            'password' => 'required|string',
            'department' => 'nullable|in:390,351',
        ]);
        $department = $credentials['department'] ?? null;
        $matches = OperatorUser::where('name', $credentials['nik'])
            ->when($department, fn ($query) => $query->where('department', $department))
            ->get()
            ->filter(fn (OperatorUser $account) => $account->password === $credentials['password']);

        if ($matches->count() > 1) {
            $message = $department === null && $matches->pluck('department')->unique()->count() > 1
                ? 'Ada beberapa akun dengan nama dan password yang sama di department berbeda. Hubungi admin.'
                : 'Ada beberapa akun dengan nama, password, dan department yang sama. Hubungi admin.';

            return response()->json(['success' => false, 'message' => $message], 422);
        }

        if ($operatorUser = $matches->first()) {
            $profilePicture = $operatorUser->profile_picture ? asset('storage/' . $operatorUser->profile_picture) : asset('default-avatar.png');

            // If user exists and password matches, return success
            return response()->json(['success' => true, 'message' => 'NIK and password are verified', 'profile_picture' => $profilePicture,
                'operator_name' => $operatorUser->name, ]);
        }

        // If the NIK or password doesn't match, return an error
        return response()->json(['success' => false, 'message' => 'Invalid NIK or Password'], 400);
    }

    ////verify untuk adjuster, dan change moulder saat scan id card
    public function verifyNik(Request $request)
    {
        $request->validate([
            'nik' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = OperatorUser::where('name', $request->nik)->first();

        if (! $user || $user->password !== $request->password) { // Direct string check
            return response()->json(['error' => 'Invalid NIK or password'], 401);
        }

        return response()->json([
            'message' => 'NIK Verified Successfully',
            'user' => [
                'id' => $user->id,
                'name' => $user->name, // Pass the username
                'profile_path' => $user->profile_path, // Include profile picture
            ],
        ]);
    }

    // Update Mould Change Log
    public function updateMouldChangeLog(Request $request, $id)
    {
        $request->validate([
            'created_at' => 'required|date',
            'end_time' => 'required|date',
            'remark' => 'nullable|string',
        ]);

        $log = MouldChangeLog::findOrFail($id);
        $log->created_at = Carbon::parse($request->created_at, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $log->end_time = Carbon::parse($request->end_time, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $log->remark = $request->remark;
        $log->save();

        return response()->json(['success' => true, 'message' => 'Mould Change Log updated successfully']);
    }

    // Get Adjust Machine Log Details (including NG details)
    public function getAdjustMachineLogDetails($id)
    {
        $log = AdjustMachineLog::with(['ngDetails.ngType'])->findOrFail($id);

        $payload = [
            'id' => $log->id,
            'created_at' => $log->created_at ? Carbon::parse($log->created_at)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') : '',
            'end_time' => $log->end_time ? Carbon::parse($log->end_time)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') : '',
            'remark' => $log->remark,
            'pic' => $log->pic,
            'item_code' => $log->item_code,
            'total_ng' => $log->total_ng,
            'ng_details' => $log->ngDetails->map(fn ($ng) => [
                'id' => $ng->id,
                'ng_type_id' => $ng->ng_type_id,
                'ng_type_name' => $ng->ngType?->ng_type ?? 'Unknown',
                'ng_quantity' => $ng->ng_quantity,
                'ng_remarks' => $ng->ng_remarks,
            ])->values(),
        ];

        return response()->json(array_merge([
            'status' => 'success',
            'data' => $payload,
        ], $payload));
    }

    // Update Adjust Machine Log
    public function updateAdjustMachineLog(Request $request, $id)
    {
        $request->validate([
            'created_at' => 'required|date',
            'end_time' => 'required|date',
            'remark' => 'nullable|string',
        ]);

        $log = AdjustMachineLog::findOrFail($id);
        $log->created_at = Carbon::parse($request->created_at, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $log->end_time = Carbon::parse($request->end_time, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $log->remark = $request->remark;
        $log->save();

        // Update NG items jika disertakan dalam request
        if ($request->has('ng_items')) {
            $ngItems = $request->input('ng_items');
            if (is_string($ngItems)) {
                $ngItems = json_decode($ngItems, true);
            }
            if (is_array($ngItems)) {
                $log->ngDetails()->delete();
                foreach ($ngItems as $item) {
                    $ngTypeId = $item['ng_type_id'] ?? null;
                    $qty = (int) ($item['ng_quantity'] ?? 0);
                    $remarks = isset($item['ng_remarks']) ? trim((string) $item['ng_remarks']) : null;
                    if ($ngTypeId && $qty > 0) {
                        AdjustMachineNgDetail::create([
                            'adjust_machine_log_id' => $log->id,
                            'ng_type_id' => $ngTypeId,
                            'ng_quantity' => $qty,
                            'ng_remarks' => $remarks,
                        ]);
                    }
                }
            }
        }

        return response()->json(['success' => true, 'message' => 'Adjust Machine Log updated successfully']);
    }

    // Update Repair Machine Log
    public function updateRepairMachineLog(Request $request, $id)
    {
        $request->validate([
            'created_at' => 'required|date',
            'finish_repair' => 'required|date',
            'remark' => 'nullable|string',
        ]);

        $log = RepairMachineLog::findOrFail($id);
        $log->created_at = Carbon::parse($request->created_at, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $log->finish_repair = Carbon::parse($request->finish_repair, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $log->remark = $request->remark;
        $log->save();

        return response()->json(['success' => true, 'message' => 'Repair Machine Log updated successfully']);
    }

    public function startOtherDowntime(Request $request)
    {
        $userId = Auth::id();

        $request->validate([
            'pic_name' => 'required|string|max:255',
            'reason' => 'required|string|max:255',
            'remark' => 'nullable|string|max:500',
            'item_code' => 'nullable|string|max:255',
            'nik' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:255',
        ]);

        if ($guard = $this->resolvePausedStartGuard($userId)) {
            return $guard;
        }

        // If credentials supplied, verify server-side
        if ($request->filled('nik') || $request->filled('password')) {
            $verified = app(MachineDowntimeService::class)->verifyOperator(
                $request->input('nik') ?: $request->input('pic_name'),
                $request->input('password')
            );
            if (! $verified) {
                return response()->json(['error' => 'Invalid NIK or password'], 401);
            }
        }

        $operatorUser = OperatorUser::where('name', $request->pic_name)->first();
        $itemCode = $request->item_code ?: MachineJob::where('user_id', $userId)->value('item_code');

        $log = OtherDowntimeLog::create([
            'user_id' => $userId,
            'item_code' => $itemCode ?: 'NON-SCHEDULE',
            'reason' => trim((string) $request->reason),
            'pic' => $request->pic_name,
            'remark' => $request->remark ? trim((string) $request->remark) : null,
            'created_at' => Carbon::now(),
        ]);

        return response()->json([
            'message' => 'Other downtime started',
            'log_id' => $log->id,
            'operator' => [
                'name' => $operatorUser ? $operatorUser->name : $request->pic_name,
                'profile_path' => $operatorUser && $operatorUser->profile_picture
                    ? asset('storage/' . $operatorUser->profile_picture)
                    : asset('images/default_profile.jpg'),
            ],
        ]);
    }

    public function endOtherDowntime(Request $request)
    {
        $request->validate([
            'remarks' => 'nullable|string|max:500',
            'reason' => 'nullable|string|max:255',
        ]);

        $userId = Auth::id();

        $otherLog = OtherDowntimeLog::where('user_id', $userId)
            ->whereNull('end_time')
            ->latest()
            ->first();

        if (! $otherLog) {
            return response()->json(['error' => 'No active other downtime found'], 400);
        }

        $updateData = [
            'end_time' => Carbon::now(),
            'remark' => $request->remarks,
        ];
        if ($request->filled('reason')) {
            $updateData['reason'] = trim((string) $request->reason);
        }

        $otherLog->update($updateData);

        return response()->json(['message' => 'Other downtime completed']);
    }

    public function updateOtherDowntimeLog(Request $request, $id)
    {
        $request->validate([
            'created_at' => 'required|date',
            'end_time' => 'required|date',
            'reason' => 'nullable|string|max:255',
            'remark' => 'nullable|string',
        ]);

        $log = OtherDowntimeLog::findOrFail($id);
        $log->created_at = Carbon::parse($request->created_at, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $log->end_time = Carbon::parse($request->end_time, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        if ($request->filled('reason')) {
            $log->reason = trim((string) $request->reason);
        }
        $log->remark = $request->remark;
        $log->save();

        return response()->json(['success' => true, 'message' => 'Other Downtime Log updated successfully']);
    }

    public function updateScanData(Request $request, int $scan)
    {
        abort_unless($request->user()->hasRole('OPERATOR'), 403);
        $machine = $this->resolveTargetMachineUser($request);
        if ($guard = $this->guardNotPaused($request, $machine->id)) {
            return $guard;
        }
        $data = $request->validateWithBag('scanEdit', [
            'label' => ['required_without:quantity', 'regex:/^[1-9][0-9]{0,5}$/'],
            'quantity' => ['required_without:label', 'integer', 'min:1', 'max:2147483647'],
        ]);

        try {
            $changes = DB::transaction(function () use ($scan, $machine, $data) {
                $record = ProductionScannedData::whereHas('dailyItemCode', fn ($query) => $query->where('user_id', $machine->id))
                    ->lockForUpdate()
                    ->findOrFail($scan);

                $newQuantity = (int) ($data['quantity'] ?? $record->quantity);
                $newLabel = (string) ($data['label'] ?? $record->label);
                $quantityChanged = $newQuantity !== $record->quantity;
                if (! $quantityChanged && $newLabel === (string) $record->label) {
                    return [];
                }

                if ($quantityChanged && ($record->processed || $record->summary_id !== null)) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Quantity sudah masuk ringkasan produksi. Koreksi quantity harus direkonsiliasi lewat alur SAP.',
                    ]);
                }

                if (! $record->is_pending
                    || QcTransferLog::where('scanned_data_id', $record->id)->exists()
                    || WmsPalletFormDetail::where('spk_no', $record->spk_code)->where('label', $record->label)->exists()) {
                    throw ValidationException::withMessages([
                        'label' => 'Box sudah dipakai di proses QC, Store, atau pallet. Koreksi dari proses terkait.',
                    ]);
                }

                if ($newLabel !== (string) $record->label
                    && ProductionScannedData::where('spk_code', $record->spk_code)->where('label', $newLabel)->exists()) {
                    throw ValidationException::withMessages(['label' => 'Label ini sudah dipakai pada SPK yang sama.']);
                }

                $before = $record->only(['label', 'quantity']);
                $record->update(['label' => $newLabel, 'quantity' => $newQuantity]);

                if ($quantityChanged) {
                    $this->refreshCorrectedScanHourlyActual($record);
                }

                return ['before' => $before, 'after' => $record->only(['label', 'quantity'])];
            }, 3);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors(), 'scanEdit');
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['label' => 'Label ini sudah dipakai pada SPK yang sama.'], 'scanEdit');
        }

        if ($changes !== []) {
            logger()->info('Production scan corrected', [
                'scan_id' => $scan,
                'user_id' => $request->user()->id,
                ...$changes,
            ]);
        }

        return back()->with('scan_edit_success', $changes === [] ? 'Tidak ada perubahan.' : 'Data scan diperbarui.');
    }

    private function refreshCorrectedScanHourlyActual(ProductionScannedData $scan): void
    {
        $time = $scan->created_at->copy()->timezone('Asia/Jakarta');
        $clock = $time->format('H:i:s');
        $hourly = HourlyRemark::where('dic_id', $scan->dic_id)
            ->where(function ($query) use ($clock) {
                $query->where(fn ($slot) => $slot->whereColumn('end_time', '>', 'start_time')
                    ->where('start_time', '<=', $clock)->where('end_time', '>', $clock))
                    ->orWhere(fn ($slot) => $slot->whereColumn('end_time', '<', 'start_time')
                        ->where(fn ($range) => $range->where('start_time', '<=', $clock)->orWhere('end_time', '>', $clock)));
            })
            ->lockForUpdate()
            ->first();

        if (! $hourly) {
            return;
        }

        $start = $time->copy()->setTimeFromTimeString($hourly->start_time);
        if ($start->gt($time)) {
            $start->subDay();
        }

        $end = $start->copy()->setTimeFromTimeString($hourly->end_time);
        if ($end->lte($start)) {
            $end->addDay();
        }

        $localDateTime = $this->convertTzSql();
        $actual = (int) ProductionScannedData::where('dic_id', $scan->dic_id)
            ->whereRaw("{$localDateTime} >= ?", [$start->toDateTimeString()])
            ->whereRaw("{$localDateTime} < ?", [$end->toDateTimeString()])
            ->sum('quantity');

        $hourly->update([
            'actual' => $actual,
            'is_achieve' => $hourly->target > 0 && ($hourly->actual_production ?? $actual) >= $hourly->target,
        ]);
    }

    //route untuk delete scan data operator
    public function deleteScanData($id)
    {
        if ($guard = $this->guardNotPaused(request())) {
            return $guard;
        }

        $scan = ProductionScannedData::find($id);
        if (! $scan) {
            return back()->with('error', 'Data scan tidak ditemukan');
        }

        if ($scan->processed) {
            return back()->with('error', 'Data scan tidak bisa dihapus karena sudah diproses ke Summary / SAP.');
        }

        DB::beginTransaction();

        try {
            // Ambil informasi dasar
            $dicId = $scan->dic_id;
            $scanTime = Carbon::parse($scan->created_at)->timezone('Asia/Jakarta');
            $scanHour = $scanTime->format('H:i:s');
            $userId = $scan->user;

            // Cari entri hourly yang cocok
            $hourly = HourlyRemark::where('dic_id', $dicId)
                ->where('pic', $userId)
                ->where('start_time', '<=', $scanHour)
                ->where('end_time', '>', $scanHour)
                ->first();

            if ($hourly) {
                $hourly->actual = max(0, $hourly->actual - $scan->quantity); // hindari negatif
                // Update is_achieve jika perlu
                if ($hourly->actual < $hourly->target) {
                    $hourly->is_achieve = 0;
                }
                $hourly->save();
            }

            $scan->delete();

            DB::commit();

            return back()->with('success', 'Scan berhasil dihapus dan actual diperbarui');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Gagal menghapus data: ' . $e->getMessage());
        }
    }

    public function showROPData()
    {
        $today = Carbon::today(); // ambil tanggal hari ini tanpa jam

        $data = ProductionScannedData::whereDate('created_at', $today)
            ->select('spk_code', 'item_code', 'warehouse', 'quantity', 'label')
            ->get();

        return response()->json($data);
    }

    //function untuk update cycletime per shift ( per item code)
    public function updateCycleTime(Request $request, $id)
    {
        if ($guard = $this->guardNotPaused($request)) {
            return $guard;
        }

        $request->validate([
            'temporal_cycle_time' => 'required|string|max:255',
        ]);

        $record = DailyItemCode::with(['masterItem', 'masterFg', 'hourlyRemarks'])->findOrFail($id);
        $record->temporal_cycle_time = $request->temporal_cycle_time;
        $record->save();

        $this->recalculateRemarksTargetForDaily($record);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Temporal cycle time updated successfully.',
            ]);
        }

        return back()->with('success', 'Temporal cycle time updated successfully.');
    }

    // function untuk update lot material per shift (per item code)
    public function updateMaterialLot(Request $request, $id)
    {
        if ($guard = $this->guardNotPaused($request)) {
            return $guard;
        }

        $request->validate([
            'material_lot' => 'nullable|string|max:255',
        ]);

        $record = DailyItemCode::findOrFail($id);
        $record->material_lot = $request->material_lot ? strtoupper(trim($request->material_lot)) : null;
        $record->save();

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Lot Material updated successfully.',
                'material_lot' => $record->material_lot,
            ]);
        }

        return back()->with('success', 'Lot Material updated successfully.');
    }

    // Get accessory lots for a DIC
    public function getAccessoryLots($dicId)
    {
        $lots = DicAccessoryLot::where('dic_id', $dicId)->orderBy('created_at', 'asc')->get();

        return response()->json([
            'success' => true,
            'accessory_lots' => $lots,
        ]);
    }

    // Store accessory lot for a DIC
    public function storeAccessoryLot(Request $request, $dicId)
    {
        if ($guard = $this->guardNotPaused($request)) {
            return $guard;
        }

        $request->validate([
            'accessory_name' => 'required|string|max:255',
            'accessory_lot' => 'required|string|max:255',
        ]);

        $dic = DailyItemCode::findOrFail($dicId);

        $lot = DicAccessoryLot::create([
            'dic_id' => $dic->id,
            'accessory_name' => trim($request->accessory_name),
            'accessory_lot' => trim($request->accessory_lot),
        ]);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Lot Accessories berhasil ditambahkan.',
                'accessory_lot' => $lot,
            ]);
        }

        return back()->with('success', 'Lot Accessories berhasil ditambahkan.');
    }

    // Delete accessory lot
    public function deleteAccessoryLot($id)
    {
        if ($guard = $this->guardNotPaused(request())) {
            return $guard;
        }

        $lot = DicAccessoryLot::findOrFail($id);
        $lot->delete();

        return response()->json([
            'success' => true,
            'message' => 'Lot Accessories berhasil dihapus.',
        ]);
    }

    // function untuk update actual produksi yang didapat operator perjam
    public function updateActualProduction(Request $request, $id)
    {
        if ($guard = $this->guardNotPaused($request)) {
            return $guard;
        }

        $request->validate([
            'actual_production' => 'required|integer|min:0',
        ]);

        $slot = HourlyRemark::findOrFail($id);
        $slot->actual_production = $request->actual_production;
        $slot->is_achieve = ($slot->target > 0 && $slot->actual_production >= $slot->target) ? 1 : 0;
        $slot->save();

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Actual Production updated successfully.',
            ]);
        }

        return back()->with('success', 'Actual Production updated successfully.');
    }

    // function untuk update ng produksi yang didapat operator perjam
    public function updateNgProduction(Request $request, $id)
    {
        if ($guard = $this->guardNotPaused($request)) {
            return $guard;
        }

        // dd($request->all());
        $request->validate([
            'NG' => 'required|integer|min:0',
        ]);

        $slot = HourlyRemark::findOrFail($id);
        $slot->NG = $request->NG;
        $slot->save();

        return back()->with('success', 'NG updated successfully.');
    }

    // function untuk update remark dic perjam
    public function updateRemarkDIC(Request $request, $id)
    {
        if ($guard = $this->guardNotPaused($request)) {
            return $guard;
        }

        $validated = $request->validate([
            'remark' => 'nullable|string|max:255',
        ]);

        $item = DailyItemCode::findOrFail($id);
        $item->remark = $validated['remark'];
        $item->save();

        return response()->json(['message' => 'Remark updated']);
    }

    // function untuk store hourly remark perjam
    public function storeHourlyRemark(Request $request)
    {
        if ($guard = $this->guardNotPaused($request)) {
            return $guard;
        }

        $activedic = $request->activedic ? json_decode($request->activedic, true) : null;
        $dicId = $request->input('dic_id') ?: ($activedic['id'] ?? null);

        if (! $dicId) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Daily Item Code tidak ditemukan.'], 422);
            }

            return back()->with('error', 'Daily Item Code tidak ditemukan.');
        }

        $daily = DailyItemCode::findOrFail($dicId);
        $itemCode = $daily->item_code ?: ($activedic['item_code'] ?? null);

        $startTime = Carbon::parse($request->start_time);
        $endTime = $request->has('end_time') && ! empty($request->end_time)
            ? Carbon::parse($request->end_time)
            : (clone $startTime)->addHour(); // 1 jam interval

        // Target calculation or manual target override
        if ($request->has('target') && is_numeric($request->target) && $request->target > 0) {
            $target = (int) $request->target;
        } else {
            // Priority 1: Get from daily_item_codes.temporal_cycle_time
            $temporal = $daily->temporal_cycle_time;
            if ($temporal && is_numeric($temporal) && $temporal > 0) {
                $target = floor(3600 / $temporal);
            } else {
                // Priority 2: Get from sap_inventory_fg
                $sap = sapInventoryFg::where('item_code', $itemCode)->first();
                $cycle = $sap?->cycle_time;

                if ($cycle && is_numeric($cycle) && $cycle > 0) {
                    $target = floor(3600 / ($cycle * 60));
                } else {
                    $target = 0; // fallback jika semua kosong
                }
            }

            // Apply cavity multiplier (consistent with scan() & index())
            $target *= $daily->effective_cavity;
        }

        $exists = HourlyRemark::where('dic_id', $dicId)
            ->where('start_time', $startTime->format('H:i:s'))
            ->exists();

        if ($exists) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data dengan jam tersebut sudah ada untuk DIC yang sama.',
                ], 422);
            }

            return back()->with('error', 'Data dengan jam tersebut sudah ada untuk DIC yang sama.');
        }

        // Resolve PICs with fallback to MachineJob assigned operators
        $machineJob = MachineJob::where('user_id', $daily->user_id)->first();
        $assignedOps = [];
        if ($machineJob && ! empty($machineJob->employee_name)) {
            $assignedOps = array_values(array_filter(array_map('trim', explode(',', $machineJob->employee_name))));
        }

        $pic1 = $request->input('pic') ?: $request->input('nik') ?: ($assignedOps[0] ?? null) ?: ($daily->user?->name ?? auth()->user()->name);
        $pic2 = $request->has('pic_2') ? ($request->input('pic_2') ?: null) : ($assignedOps[1] ?? null);
        $pic3 = $request->has('pic_3') ? ($request->input('pic_3') ?: null) : ($assignedOps[2] ?? null);

        // Hitung total scan actual jika sudah ada scan pada rentang jam tersebut
        $timeTz = $this->timeConvertTzSql();
        $totalActual = ProductionScannedData::where('dic_id', $dicId)
            ->whereRaw("{$timeTz} >= ?", [$startTime->format('H:i:s')])
            ->whereRaw("{$timeTz} < ?", [$endTime->format('H:i:s')])
            ->sum('quantity');

        $actualProduction = $request->has('actual_production') && $request->actual_production !== null && $request->actual_production !== ''
            ? (int) $request->actual_production
            : null;

        $effectiveQty = $actualProduction !== null ? $actualProduction : (int) $totalActual;
        $isAchieve = ($target > 0 && $effectiveQty >= $target) ? 1 : 0;

        // Tanggal dan timestamp sesuai jadwal DIC & shift
        $slotDate = Carbon::parse($daily->start_date ?: now());
        if ($daily->shift == 3 && $startTime->format('H:i') < '23:30') {
            $slotDate->addDay();
        }
        $slotDateTime = $slotDate->copy()->setTimeFromTimeString($startTime->format('H:i:s'));

        // Insert hourly remark
        $createdRemark = HourlyRemark::create([
            'dic_id' => $dicId,
            'start_time' => $startTime->format('H:i:s'),
            'end_time' => $endTime->format('H:i:s'),
            'target' => $target,
            'actual' => (int) $totalActual,
            'actual_production' => $actualProduction,
            'NG' => $request->has('NG') && $request->NG !== null && $request->NG !== '' ? (int) $request->NG : null,
            'remark' => $request->input('remark'),
            'is_achieve' => $isAchieve,
            'pic' => $pic1,
            'pic_2' => ! empty($pic2) ? $pic2 : null,
            'pic_3' => ! empty($pic3) ? $pic3 : null,
            'created_at' => $slotDateTime,
            'updated_at' => $slotDateTime,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Hourly Remark berhasil ditambahkan!',
                'data' => $createdRemark,
            ]);
        }

        return back()->with('message', 'Hourly Remark berhasil ditambahkan!');
    }

    // view untuk lihat log api yang berjalan di website
    public function apiLog()
    {
        $logs = ApiLog::latest()->take(150)->get();

        return view('Log.api_logs', compact('logs'));
    }

    // function untuk melihat semua operator
    public function operatoradmin()
    {
        $user = auth()->user();

        $isAdmin = $user->isSuperuser() || $user->can('view-production-links');

        if (! $user->hasRole('OPERATOR') && ! $isAdmin) {
            return redirect()->back()->with('error', 'Akses ditolak: hanya operator atau admin yang bisa membuka halaman ini.');
        }

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $tomorrow = now()->addDay()->toDateString();

        $targetUserId = ($isAdmin && request('user_id'))
            ? request('user_id')
            : ($user->hasRole('OPERATOR') ? $user->id : (User::whereHas('role', fn ($q) => $q->where('name', 'OPERATOR'))->value('id') ?? $user->id));

        $targetUser = User::find($targetUserId) ?? $user;

        $datas = DailyItemCode::where('user_id', $targetUserId)
            ->whereIn('start_date', [$yesterday, $today, $tomorrow])
            ->with(['hourlyRemarks.ngDetails.ngType', 'scannedData'])
            ->orderBy('start_date', 'desc')
            ->orderBy('start_time', 'desc')
            ->get();

        $operators = OperatorUser::orderBy('name', 'asc')->get();
        $ngTypes = Schema::hasTable('production_ng_types') ? ProductionNgType::orderBy('ng_type', 'asc')->get() : collect();
        $machineUsers = $isAdmin ? User::whereHas('role', fn ($q) => $q->where('name', 'OPERATOR'))->orderBy('name', 'asc')->get() : collect();

        return view('dashboards.adminoperator', compact('datas', 'operators', 'ngTypes', 'targetUser', 'machineUsers', 'isAdmin'));
    }

    // function untuk membuat data operator baru
    public function createFromAdmin(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'item_code' => 'required|string|max:255',
            'shift' => 'required|integer|in:1,2,3',
            'start_schedule_date' => 'required|date',
            'end_schedule_date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'quantity' => 'required|integer|min:0',
            'temporal_cycle_time' => 'nullable|numeric|min:0.1',
            'temporal_cavity' => 'nullable|integer|min:1',
            'pic' => 'nullable|string|max:255',
            'auto_generate_slots' => 'nullable|boolean',
        ]);

        $masterItem = MasterListItem::where('item_code', $validated['item_code'])->first();
        $sapFg = sapInventoryFg::where('item_code', $validated['item_code'])->first();

        // Masukin ke tabel DailyItemCode
        $daily = new DailyItemCode;
        $daily->user_id = $validated['user_id'];
        $daily->item_code = $validated['item_code'];
        $daily->quantity = $validated['quantity'];
        $daily->final_quantity = null;
        $daily->loss_package_quantity = null;
        $daily->actual_quantity = 0;
        $daily->shift = $validated['shift'];
        $daily->start_date = $validated['start_schedule_date'];
        $daily->start_time = $validated['start_time'];
        $daily->end_date = $validated['end_schedule_date'];
        $daily->end_time = $validated['end_time'];
        $daily->schedule_date = $validated['start_schedule_date'];
        $daily->is_done = null;
        $daily->remark = null;

        // Auto-assign cycle time & cavity if provided or fallback to master data
        if ($request->filled('temporal_cycle_time')) {
            $daily->temporal_cycle_time = $request->input('temporal_cycle_time');
        } elseif (! empty($masterItem?->cycle_time)) {
            $daily->temporal_cycle_time = $masterItem->cycle_time;
        } elseif (! empty($sapFg?->cycle_time)) {
            $daily->temporal_cycle_time = $sapFg->cycle_time * 60;
        } else {
            $daily->temporal_cycle_time = null;
        }

        if ($request->filled('temporal_cavity')) {
            $daily->temporal_cavity = (int) $request->input('temporal_cavity');
        } elseif (! empty($masterItem?->cavity)) {
            $daily->temporal_cavity = (int) $masterItem->cavity;
        } elseif (! empty($sapFg?->cavity)) {
            $daily->temporal_cavity = (int) $sapFg->cavity;
        } else {
            $daily->temporal_cavity = 1;
        }

        $daily->save();

        // Otomatis buat 8 slot jam shift jika dicentang dan operator dipilih
        if ($request->boolean('auto_generate_slots') && ! empty($request->pic)) {
            $this->createShiftSlotsForDaily(
                $daily,
                $request->pic,
                $request->pic_2 ?? null,
                $request->pic_3 ?? null,
                $request->input('actual_production', 0),
                $request->input('remark')
            );
        }

        return redirect()->back()->with('message', 'Daily Item Code berhasil ditambahkan!');
    }

    // function untuk generate otomatis 8 slot jam pada shift tertentu (misal Shift 3) tanpa perlu scan
    public function generateShiftHourlyRemarks(Request $request)
    {
        $validated = $request->validate([
            'dic_id' => 'required|exists:daily_item_codes,id',
            'pic' => 'required|string|max:255',
            'pic_2' => 'nullable|string|max:255',
            'pic_3' => 'nullable|string|max:255',
            'actual_production' => 'nullable|integer|min:0',
            'remark' => 'nullable|string',
        ]);

        $daily = DailyItemCode::findOrFail($validated['dic_id']);
        $createdCount = $this->createShiftSlotsForDaily(
            $daily,
            $validated['pic'],
            $validated['pic_2'] ?? null,
            $validated['pic_3'] ?? null,
            $validated['actual_production'] ?? 0,
            $validated['remark'] ?? null
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "{$createdCount} slot jam untuk Shift {$daily->shift} berhasil dibuat.",
                'created_count' => $createdCount,
            ]);
        }

        return redirect()->back()->with('message', "{$createdCount} slot jam untuk Shift {$daily->shift} berhasil dibuat.");
    }

    /**
     * Helper to generate 8 hourly slots for a DailyItemCode shift
     */
    protected function createShiftSlotsForDaily(DailyItemCode $daily, string $pic1, ?string $pic2 = null, ?string $pic3 = null, ?int $actualProd = 0, ?string $remark = null): int
    {
        $shift = (int) $daily->shift;

        // Hitung target per jam dari cycle time
        $itemCode = $daily->item_code;
        $temporal = $daily->temporal_cycle_time;
        if ($temporal && is_numeric($temporal) && $temporal > 0) {
            $target = (int) floor(3600 / $temporal);
        } else {
            $sap = sapInventoryFg::where('item_code', $itemCode)->first();
            $cycle = $sap?->cycle_time;
            if ($cycle && is_numeric($cycle) && $cycle > 0) {
                $target = (int) floor(3600 / ($cycle * 60));
            } else {
                $target = 0;
            }
        }

        // Apply cavity multiplier
        $target *= $daily->effective_cavity;

        $slots = match ($shift) {
            1 => [
                ['start' => '07:30:00', 'end' => '08:30:00'],
                ['start' => '08:30:00', 'end' => '09:30:00'],
                ['start' => '09:30:00', 'end' => '10:30:00'],
                ['start' => '10:30:00', 'end' => '11:30:00'],
                ['start' => '11:30:00', 'end' => '12:30:00'],
                ['start' => '12:30:00', 'end' => '13:30:00'],
                ['start' => '13:30:00', 'end' => '14:30:00'],
                ['start' => '14:30:00', 'end' => '15:30:00'],
            ],
            2 => [
                ['start' => '15:30:00', 'end' => '16:30:00'],
                ['start' => '16:30:00', 'end' => '17:30:00'],
                ['start' => '17:30:00', 'end' => '18:30:00'],
                ['start' => '18:30:00', 'end' => '19:30:00'],
                ['start' => '19:30:00', 'end' => '20:30:00'],
                ['start' => '20:30:00', 'end' => '21:30:00'],
                ['start' => '21:30:00', 'end' => '22:30:00'],
                ['start' => '22:30:00', 'end' => '23:30:00'],
            ],
            3 => [
                ['start' => '23:30:00', 'end' => '00:30:00'],
                ['start' => '00:30:00', 'end' => '01:30:00'],
                ['start' => '01:30:00', 'end' => '02:30:00'],
                ['start' => '02:30:00', 'end' => '03:30:00'],
                ['start' => '03:30:00', 'end' => '04:30:00'],
                ['start' => '04:30:00', 'end' => '05:30:00'],
                ['start' => '05:30:00', 'end' => '06:30:00'],
                ['start' => '06:30:00', 'end' => '07:30:00'],
            ],
            default => [],
        };

        $createdCount = 0;
        $baseDate = Carbon::parse($daily->start_date ?: now());
        $effectiveProd = $actualProd ?? 0;

        foreach ($slots as $slot) {
            $exists = HourlyRemark::where('dic_id', $daily->id)
                ->where('start_time', $slot['start'])
                ->exists();

            if (! $exists) {
                $slotDate = $baseDate->copy();
                if ($shift === 3 && $slot['start'] < '23:30:00') {
                    $slotDate->addDay();
                }
                $timestamp = $slotDate->setTimeFromTimeString($slot['start']);

                HourlyRemark::create([
                    'dic_id' => $daily->id,
                    'start_time' => $slot['start'],
                    'end_time' => $slot['end'],
                    'target' => $target,
                    'actual' => 0,
                    'actual_production' => $effectiveProd,
                    'pic' => $pic1,
                    'pic_2' => $pic2,
                    'pic_3' => $pic3,
                    'remark' => $remark,
                    'is_achieve' => ($target > 0 && $effectiveProd >= $target) ? 1 : 0,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
                $createdCount++;
            }
        }

        return $createdCount;
    }

    // function untuk menghapus remark dic
    public function deleteremark($id)
    {
        //works

        $remark = HourlyRemark::findOrFail($id);

        // Ambil range waktu
        $start = Carbon::parse($remark->start_time);
        $end = Carbon::parse($remark->end_time);

        // Cek apakah sudah ada yang diproses
        $tz = $this->convertTzSql();
        $hasProcessed = ProductionScannedData::where('dic_id', $remark->dic_id)
            ->whereRaw("{$tz} BETWEEN ? AND ?", [$start, $end])
            ->where('processed', true)
            ->exists();

        if ($hasProcessed) {
            return redirect()->back()->with('error', 'Hourly Remark tidak bisa dihapus karena sebagian/seluruh data scan di jam ini sudah diproses ke Summary / SAP.');
        }

        // Hapus scanned data dalam rentang waktu itu
        $test = ProductionScannedData::where('dic_id', $remark->dic_id)
            ->whereRaw("{$tz} BETWEEN ? AND ?", [$start, $end])
            // ->get();
            ->delete();
        // dd($test);

        // Hapus hourly remark
        $remark->delete();

        return redirect()->back()->with('message', 'Hourly Remark dan data terkait berhasil dihapus.');
    }

    // function untuk menghapus daily item code oleh operator
    public function deletedic($id)
    {
        $item = DailyItemCode::findOrFail($id);

        $hasProcessed = $item->scannedData()->where('processed', true)->exists();
        if ($hasProcessed) {
            return redirect()->back()->with('error', 'Daily Item Code tidak bisa dihapus karena sudah ada data scan yang diproses ke Summary / SAP.');
        }

        // Hapus juga relasi kalau ada
        $item->hourlyRemarks()->delete();
        $item->scannedData()->delete();

        $item->delete();

        return redirect()->back()->with('message', 'Daily Item Code dan data terkait berhasil dihapus.');
    }

    // function untuk update temporal cavity oleh operator per shift per itemcode
    public function updateTemporalCavity(Request $request, $id)
    {
        if ($guard = $this->guardNotPaused($request)) {
            return $guard;
        }

        // Validasi input
        $validated = $request->validate([
            'temporal_cavity' => 'nullable|integer|min:0',
        ]);

        // Ambil record
        $dailyItemCode = DailyItemCode::with(['masterItem', 'masterFg', 'hourlyRemarks'])->findOrFail($id);

        // Update field temporal_cavity
        $dailyItemCode->temporal_cavity = $validated['temporal_cavity'];
        $dailyItemCode->save();

        $this->recalculateRemarksTargetForDaily($dailyItemCode);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Temporal cavity berhasil diperbarui.',
            ]);
        }

        return redirect()->back()->with('success', 'Temporal cavity berhasil diperbarui.');
    }

    // function untuk update cycle time dan cavity sekaligus dari admin operator
    public function updateCycleTimeAndCavity(Request $request, $id)
    {
        if ($guard = $this->guardNotPaused($request)) {
            return $guard;
        }

        $validated = $request->validate([
            'temporal_cycle_time' => 'required|numeric|min:0.1',
            'temporal_cavity' => 'nullable|integer|min:1',
        ]);

        $daily = DailyItemCode::with(['masterItem', 'masterFg', 'hourlyRemarks'])->findOrFail($id);
        $daily->temporal_cycle_time = $validated['temporal_cycle_time'];
        $daily->temporal_cavity = $validated['temporal_cavity'] ?? 1;
        $daily->save();

        $this->recalculateRemarksTargetForDaily($daily);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Cycle time dan cavity berhasil diperbarui. Target jam otomatis disesuaikan.',
                'temporal_cycle_time' => $daily->temporal_cycle_time,
                'temporal_cavity' => $daily->temporal_cavity,
            ]);
        }

        return redirect()->back()->with('message', 'Cycle time dan cavity berhasil diperbarui. Target jam otomatis disesuaikan.');
    }

    /**
     * Update item code for DailyItemCode from Admin Operator
     */
    public function updateItemCode(Request $request, $id)
    {
        $user = auth()->user();
        $isAdmin = $user->isSuperuser() || $user->can('view-production-links');

        if (! $user->hasRole('OPERATOR') && ! $isAdmin) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak: hanya operator atau admin yang bisa mengubah Item Code.'], 403);
            }

            return redirect()->back()->with('error', 'Akses ditolak: hanya operator atau admin yang bisa mengubah Item Code.');
        }

        $validated = $request->validate([
            'item_code' => 'required|string|max:255',
            'shift' => 'sometimes|required|integer|in:1,2,3',
            'temporal_cycle_time' => 'nullable|numeric|min:0.1',
            'temporal_cavity' => 'nullable|integer|min:1',
            'sync_cycle_time' => 'nullable|boolean',
        ]);

        $daily = DailyItemCode::with(['scannedData', 'hourlyRemarks'])->findOrFail($id);

        if (! $isAdmin && (int) $daily->user_id !== (int) $user->id) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak: Anda hanya dapat mengubah jadwal mesin Anda sendiri.'], 403);
            }

            return redirect()->back()->with('error', 'Akses ditolak: Anda hanya dapat mengubah jadwal mesin Anda sendiri.');
        }

        $oldItemCode = $daily->item_code;
        $newItemCode = trim($validated['item_code']);

        $masterItem = MasterListItem::where('item_code', $newItemCode)->first();
        $sapFg = sapInventoryFg::where('item_code', $newItemCode)->first();

        $daily->item_code = $newItemCode;
        $newShift = (int) ($validated['shift'] ?? $daily->shift);
        $shiftChanged = $newShift !== (int) $daily->shift;
        if ($shiftChanged) {
            [$startTime, $endTime] = match ($newShift) {
                1 => ['07:30:00', '15:30:00'],
                2 => ['15:30:00', '23:30:00'],
                3 => ['23:30:00', '07:30:00'],
            };

            $productionDate = Carbon::parse($daily->schedule_date ?? $daily->start_date);
            $daily->shift = $newShift;
            $daily->start_date = $productionDate->toDateString();
            $daily->end_date = $productionDate->copy()->addDays($newShift === 3 ? 1 : 0)->toDateString();
            $daily->start_time = $startTime;
            $daily->end_time = $endTime;
        }

        // Auto-assign / keep cycle time & cavity
        if ($request->filled('temporal_cycle_time')) {
            $daily->temporal_cycle_time = $request->input('temporal_cycle_time');
        } elseif ($request->boolean('sync_cycle_time', true)) {
            if (! empty($masterItem?->cycle_time)) {
                $daily->temporal_cycle_time = $masterItem->cycle_time;
            } elseif (! empty($sapFg?->cycle_time)) {
                $daily->temporal_cycle_time = $sapFg->cycle_time * 60;
            }
        }

        if ($request->filled('temporal_cavity')) {
            $daily->temporal_cavity = (int) $request->input('temporal_cavity');
        } elseif ($request->boolean('sync_cycle_time', true)) {
            if (! empty($masterItem?->cavity)) {
                $daily->temporal_cavity = (int) $masterItem->cavity;
            } elseif (! empty($sapFg?->cavity)) {
                $daily->temporal_cavity = (int) $sapFg->cavity;
            } else {
                $daily->temporal_cavity = 1;
            }
        }

        DB::transaction(function () use ($daily, $newItemCode, $oldItemCode, $shiftChanged) {
            $daily->save();

            if ($shiftChanged) {
                MachineJob::where('user_id', $daily->user_id)
                    ->where('dic_id', $daily->id)
                    ->update(['shift' => $daily->shift, 'item_code' => $newItemCode]);
            }

            if ($oldItemCode !== $newItemCode) {
                $daily->scannedData()
                    ->where('processed', false)
                    ->whereNull('summary_id')
                    ->update(['item_code' => $newItemCode]);
            }

            $this->recalculateRemarksTargetForDaily($daily);
        });

        $msg = $shiftChanged
            ? "Jadwal berhasil disimpan pada Shift {$newShift}."
            : "Item Code berhasil diubah dari {$oldItemCode} ke {$newItemCode}.";

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'item_code' => $newItemCode,
                'shift' => $daily->shift,
                'temporal_cycle_time' => $daily->temporal_cycle_time,
                'temporal_cavity' => $daily->temporal_cavity,
            ]);
        }

        return redirect()->back()->with('message', $msg);
    }

    /**
     * Helper to recalculate hourly remark targets for a DailyItemCode
     */
    protected function recalculateRemarksTargetForDaily(DailyItemCode $daily): void
    {
        $temporal = (float) ($daily->temporal_cycle_time ?? 0);
        if ($temporal <= 0) {
            return;
        }

        $newTarget = (int) (floor(3600 / $temporal) * $daily->effective_cavity);

        foreach ($daily->hourlyRemarks as $remark) {
            $remark->target = $newTarget;
            if (! is_null($remark->actual_production)) {
                $remark->is_achieve = ($newTarget > 0 && $remark->actual_production >= $newTarget) ? 1 : 0;
            }
            $remark->save();
        }
    }

    // function untuk update resin usage oleh operator per shift per itemcode
    public function updateResinUsage(Request $request, $id)
    {
        if ($guard = $this->guardNotPaused($request)) {
            return $guard;
        }

        // Validasi input
        $validated = $request->validate([
            'resin_usage' => 'nullable|numeric|min:0',
        ]);

        // Ambil record
        $dailyItemCode = DailyItemCode::findOrFail($id);

        // Update field resin_usage
        $dailyItemCode->resin_usage = $validated['resin_usage'];
        $dailyItemCode->save();

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Resin usage berhasil diperbarui.',
            ]);
        }

        return redirect()->back()->with('success', 'Resin usage berhasil diperbarui.');
    }

    public function storeOutputLog(Request $request)
    {
        $user = $this->resolveTargetMachineUser($request);
        if ($guard = $this->guardNotPaused($request, $user->id)) {
            return $guard;
        }

        $itemCode = $user->jobs->item_code ?? null;

        $todayDIC = DailyItemCode::where('user_id', $user->id)
            ->whereDate('schedule_date', Carbon::today())
            ->where('item_code', $itemCode)
            ->with('masterItem')
            ->whereNull('is_done')
            ->orderBy('shift')
            ->first();

        $previousDIC = DailyItemCode::where('user_id', $user->id)
            ->where('schedule_date', '<', Carbon::today())
            ->where('item_code', $itemCode)
            ->with('masterItem')
            ->whereNull('is_done')
            ->orderByDesc('schedule_date')
            ->first();

        $activeDIC = $previousDIC ?? $todayDIC;

        if (! $activeDIC) {
            $activeDIC = DailyItemCode::where('user_id', $user->id)
                ->where('item_code', $itemCode)
                ->with('masterItem')
                ->whereNull('is_done')
                ->first();
        }

        if (! $activeDIC) {
            return redirect()->back()->with('error', 'Tidak ada Daily Item Code aktif untuk mesin/user ini.');
        }

        $quantity = 1;
        if (! empty($activeDIC->temporal_cavity) && $activeDIC->temporal_cavity > 0) {
            $quantity = $activeDIC->temporal_cavity;
        } elseif ($activeDIC->masterItem && ! empty($activeDIC->masterItem->cavity) && $activeDIC->masterItem->cavity > 0) {
            $quantity = $activeDIC->masterItem->cavity;
        }

        $operatorName = $request->input('operator_name') ?: (session('verifiedNIK') ?: 'Unknown Operator');

        $log = ProductionOutputLog::create([
            'dic_id' => $activeDIC->id,
            'operator_name' => strtoupper($operatorName),
            'quantity' => $quantity,
            'logged_at' => Carbon::now('Asia/Jakarta'),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Log output berhasil ditambahkan.',
                'log_id' => $log->id,
                'log' => [
                    'id' => $log->id,
                    'time' => $log->logged_at->format('H:i:s'),
                    'operator_name' => $log->operator_name,
                    'quantity' => $log->quantity,
                ],
            ]);
        }

        return redirect()->back()
            ->with('success', 'Log output berhasil ditambahkan.')
            ->with('print_log_id', $log->id);
    }

    public function printOutputLog($id)
    {
        $totalStart = microtime(true);

        // =========================
        // QUERY
        // =========================
        $queryStart = microtime(true);

        $log = ProductionOutputLog::with(
            'dailyItemCode.masterItem'
        )->findOrFail($id);

        $masterItem = $log->dailyItemCode->masterItem;
        $temporalCavity = $log->dailyItemCode->temporal_cavity ?? 1;
        $materialLot = trim((string) $log->dailyItemCode->material_lot);

        // =========================
        // BUILD ITEM CODE
        // =========================
        $buildStart = microtime(true);

        $itemCodes = [];

        $pair = trim((string) ($masterItem->pair ?? ''));

        $hasPair = (
            $pair !== '' &&
            $pair !== '0'
        );

        if ($hasPair) {

            $itemCodes[] = $log->dailyItemCode->item_code;
            $itemCodes[] = $pair;

        } else {

            $cavity = (int) $temporalCavity;

            if ($cavity < 1) {
                $cavity = 1;
            }

            if ($cavity > 2) {
                $cavity = 2;
            }

            for ($i = 0; $i < $cavity; $i++) {
                $itemCodes[] = $log->dailyItemCode->item_code;
            }
        }

        // =========================
        // QR GENERATION
        // =========================
        $qrStart = microtime(true);

        $barcodes = [];
        $writer = new SvgWriter;

        foreach ($itemCodes as $itemCode) {

            $singleQrStart = microtime(true);

            $qrData = implode("\t", [
                $itemCode,
                $log->operator_name,
                $log->logged_at->format('Y-m-d H:i:s'),
                $materialLot,
            ]);

            $qrCode = new QrCode(
                data: $qrData,
                errorCorrectionLevel: ErrorCorrectionLevel::Low,
                size: 320,
                margin: 24
            );

            $result = $writer->write($qrCode);

            $barcodes[] = [
                'item_code' => $itemCode,
                'qrCodeUri' => $result->getDataUri(),
            ];

        }

        // =========================
        // TOTAL
        // =========================

        return view(
            'dashboards.print_output_log',
            compact(
                'log',
                'barcodes',
                'materialLot'
            )
        );
    }

    private function timeConvertTzSql(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "TIME(datetime(created_at, '+7 hours'))"
            : "TIME(CONVERT_TZ(created_at, '+00:00', '+07:00'))";
    }

    private function convertTzSql(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "datetime(created_at, '+7 hours')"
            : "CONVERT_TZ(created_at, '+00:00', '+07:00')";
    }
}
