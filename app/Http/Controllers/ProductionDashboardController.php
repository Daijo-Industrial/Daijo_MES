<?php

namespace App\Http\Controllers;

use App\Models\AdjustMachineLog;
use App\Models\DailyItemCode;
use App\Models\Delivery\sapInventoryFg;
use App\Models\HourlyRemark;
use App\Models\Inspection\InspectionReport;
use App\Models\MachineJob;
use App\Models\MasterListItem;
use App\Models\MasterMachine;
use App\Models\MasterZone;
use App\Models\MouldChangeLog;
use App\Models\OperatorUser;
use App\Models\OtherDowntimeLog;
use App\Models\RepairMachineLog;
use App\Models\User;
use App\Models\WmsPalletFormDetail;
use App\Models\ZoneLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ProductionDashboardController extends Controller
{
    public function index(Request $request)
    {
        $selectedDate = $request->input('date', Carbon::now()->toDateString());
        $requestedMachine = trim((string) $request->input('machine_name', ''));
        $requestedPlant = strtoupper(trim((string) $request->input('plant', 'ALL'))) ?: 'ALL';

        $machines = $this->getActiveMachines();
        ['machinePlants' => $machinePlants, 'plants' => $plants, 'plantUserIds' => $plantUserIds] = $this->resolveMachinePlantContext($machines);

        $selectedPlant = ($requestedPlant !== 'ALL' && in_array($requestedPlant, $plants, true))
            ? $requestedPlant
            : 'ALL';

        $machineId = $requestedMachine !== '' ? User::where('name', $requestedMachine)->value('id') : null;
        $machineUserId = $machineId;

        // Lightweight alert counts for toolbar badges (full rows lazy-loaded only when clicked)
        $longMouldLogs = $this->completedMouldChangesForProductionDate($selectedDate)
            ->get(['user_id', 'created_at', 'end_time'])
            ->filter(fn ($mc) => Carbon::parse($mc->created_at)->diffInMinutes(Carbon::parse($mc->end_time)) > 20);

        $zeroActualRemarks = HourlyRemark::whereHas('dailyItemCode', function ($query) use ($selectedDate) {
            $query->where('schedule_date', $selectedDate);
        })
            ->where(function ($q) {
                $q->where('actual_production', 0)
                    ->orWhereNull('actual_production');
            })
            ->with('dailyItemCode:id,user_id')
            ->get(['id', 'dic_id']);

        $plantAlertCounts = [
            'ALL' => [
                'long_mould' => $longMouldLogs->count(),
                'zero_actual' => $zeroActualRemarks->count(),
            ],
        ];

        foreach ($plants as $plantName) {
            $uIds = $plantUserIds[$plantName] ?? [];
            $plantAlertCounts[$plantName] = [
                'long_mould' => $longMouldLogs->whereIn('user_id', $uIds)->count(),
                'zero_actual' => $zeroActualRemarks->filter(fn ($hr) => in_array($hr->dailyItemCode?->user_id, $uIds, true))->count(),
            ];
        }

        if ($machineId) {
            $longMouldCount = $longMouldLogs->where('user_id', $machineId)->count();
            $zeroActualCount = $zeroActualRemarks->filter(fn ($hr) => (int) $hr->dailyItemCode?->user_id === (int) $machineId)->count();
        } else {
            $longMouldCount = $plantAlertCounts[$selectedPlant]['long_mould'] ?? 0;
            $zeroActualCount = $plantAlertCounts[$selectedPlant]['zero_actual'] ?? 0;
        }

        $structuredData = [];

        // Only execute heavy production queries when a valid machine is selected
        if ($machineId) {
            MachineJob::firstOrCreate(['user_id' => $machineId]);

            // Shift range: from 07:30 Jakarta time of selectedDate to 07:30 Jakarta time of next day
            $startDateStr = Carbon::parse($selectedDate . ' 07:30:00', 'Asia/Jakarta')->setTimezone('UTC');
            $endDateStr = Carbon::parse($selectedDate . ' 07:30:00', 'Asia/Jakarta')->addDay()->setTimezone('UTC');
            $today = now()->startOfDay()->format('Y-m-d');
            $fiveDaysLater = now()->addDays(5)->endOfDay()->format('Y-m-d');

            $machineJobs = MachineJob::with([
                'user',
                'dailyItemCode' => function ($query) use ($selectedDate, $today, $fiveDaysLater) {
                    $query->where('schedule_date', $selectedDate)->with([
                        'scannedData',
                        'hourlyRemarks.ngDetails.ngType',
                        'masterItem',
                        'delsched' => function ($q) use ($today, $fiveDaysLater) {
                            $q->where(function ($sub) use ($today, $fiveDaysLater) {
                                $sub->whereBetween('delivery_date', [$today, $fiveDaysLater])
                                    ->orWhere(function ($openQ) use ($today) {
                                        $openQ->where('status', 'open')
                                            ->where('delivery_date', '<=', $today);
                                    });
                            })->orderBy('delivery_date', 'asc');
                        },
                    ]);
                },
                'mouldChangeLogs' => function ($query) use ($startDateStr, $endDateStr) {
                    $query->where('created_at', '>=', $startDateStr)->where('created_at', '<', $endDateStr);
                },
                'adjustMachineLogs' => function ($query) use ($startDateStr, $endDateStr) {
                    $query->with(['ngDetails.ngType', 'masterListItem'])
                        ->whereBetween('created_at', [$startDateStr, $endDateStr]);
                },
                'repairMachineLogs' => function ($query) use ($startDateStr, $endDateStr) {
                    $query->whereBetween('created_at', [$startDateStr, $endDateStr]);
                },
                'otherDowntimeLogs' => function ($query) use ($startDateStr, $endDateStr) {
                    $query->whereBetween('created_at', [$startDateStr, $endDateStr]);
                },
            ])
                ->where('user_id', $machineId)
                ->get();

            // Batch pre-fetch WmsPalletFormDetail
            $allScans = $machineJobs->flatMap(fn ($mj) => $mj->dailyItemCode->flatMap(fn ($dic) => $dic->scannedData));
            $spkCodes = $allScans->pluck('spk_code')->filter()->unique()->values()->all();
            $labels = $allScans->pluck('label')->filter()->unique()->values()->all();

            $palletDetailsMap = [];
            if (! empty($spkCodes) && ! empty($labels)) {
                $palletDetails = WmsPalletFormDetail::with(['header.position'])
                    ->whereIn('spk_no', $spkCodes)
                    ->whereIn('label', $labels)
                    ->whereNull('deleted_at')
                    ->latest('id')
                    ->get();

                foreach ($palletDetails as $pDetail) {
                    $spk = trim((string) $pDetail->spk_no);
                    $lbl = trim((string) $pDetail->label);
                    $part = trim((string) $pDetail->part_no);
                    $partClean = rtrim($part, '.');
                    $header = $pDetail->header;

                    $palletInfo = [
                        'pallet_id' => $header?->pallet_id ?? $pDetail->pallet_form_id,
                        'pallet_status' => $header?->status ?? null,
                        'position_code' => $header?->position?->position_code ?? null,
                        'assigned_at' => $header?->assigned_at ? $header->assigned_at->timezone('Asia/Jakarta')->format('Y-m-d H:i') : null,
                    ];

                    foreach ([$spk . '_' . $lbl . '_' . $part, $spk . '_' . $lbl . '_' . $partClean, $spk . '_' . $lbl] as $key) {
                        if (! isset($palletDetailsMap[$key])) {
                            $palletDetailsMap[$key] = $palletInfo;
                        }
                    }
                }
            }

            // Batch pre-fetch IPQC InspectionReports strictly by dic_id
            $dicIds = $machineJobs->flatMap(fn ($mj) => $mj->dailyItemCode->pluck('id'))->filter()->unique()->values()->all();
            $ipqcReportsByDic = collect();
            if (! empty($dicIds)) {
                $ipqcReportsByDic = InspectionReport::with([
                    'detailInspectionReports' => function ($query) {
                        $query->orderBy('period')->with(['firstInspections', 'judgementData']);
                    },
                ])
                    ->whereIn('dic_id', $dicIds)
                    ->orderBy('shift')
                    ->orderBy('id')
                    ->get()
                    ->groupBy('dic_id');
            }

            // Bulk preload MasterZone & ZoneLog
            $zoneIds = $machineJobs->map(fn ($mj) => $mj->user->zone_id ?? 'A')->unique()->values()->all();
            $zonesMap = MasterZone::whereIn('id', $zoneIds)->get()->keyBy('id');
            $zoneLogsByZoneShift = ZoneLog::whereIn('zone_id', $zoneIds)
                ->whereIn('shift', [1, 2, 3])
                ->whereDate('start_date', '<=', $selectedDate)
                ->whereDate('end_date', '>=', $selectedDate)
                ->orderByDesc('updated_at')
                ->get()
                ->groupBy(fn ($zl) => $zl->zone_id . '|' . $zl->shift);

            // Bulk preload MasterListItem & sapInventoryFg
            $allItemCodes = $machineJobs->flatMap(function ($mj) {
                return $mj->dailyItemCode->pluck('item_code')
                    ->merge($mj->adjustMachineLogs->pluck('item_code'));
            })->filter()->unique()->values()->all();

            $masterItemMap = ! empty($allItemCodes)
                ? MasterListItem::whereIn('item_code', $allItemCodes)->get()->keyBy('item_code')
                : collect();

            $missingTemporalItems = $machineJobs->flatMap(fn ($mj) => $mj->dailyItemCode)
                ->filter(fn ($dic) => empty($dic->temporal_cycle_time))
                ->pluck('item_code')
                ->filter()
                ->unique()
                ->values()
                ->all();
            $sapCycleMap = ! empty($missingTemporalItems)
                ? sapInventoryFg::whereIn('item_code', $missingTemporalItems)->pluck('cycle_time', 'item_code')
                : collect();

            // Bulk preload ALL OperatorUser profile pictures in one query
            $operatorNames = collect();
            foreach ($zoneLogsByZoneShift as $group) {
                $firstLog = $group->first();
                if ($firstLog && ! empty($firstLog->pengawas)) {
                    $operatorNames->push($firstLog->pengawas);
                }
            }
            foreach ($machineJobs as $mj) {
                $operatorNames = $operatorNames
                    ->merge($mj->mouldChangeLogs->pluck('pic'))
                    ->merge($mj->adjustMachineLogs->pluck('pic'))
                    ->merge($mj->repairMachineLogs->pluck('pic'))
                    ->merge($mj->otherDowntimeLogs->pluck('pic'));
                foreach ($mj->dailyItemCode as $dic) {
                    $operatorNames = $operatorNames
                        ->merge($dic->scannedData->pluck('user'))
                        ->merge($dic->hourlyRemarks->flatMap(fn ($hr) => [$hr->pic, $hr->pic_2, $hr->pic_3]));
                }
            }
            $uniqueOpNames = $operatorNames
                ->filter(fn ($p) => ! empty($p) && trim((string) $p) !== '-' && trim((string) $p) !== '0')
                ->unique()
                ->values()
                ->all();
            $operatorUsersMap = ! empty($uniqueOpNames)
                ? OperatorUser::whereIn('name', $uniqueOpNames)->get()->keyBy('name')
                : collect();

            $defaultProfile = asset('images/default_profile.jpg');
            $resolveProfile = function (?string $name) use ($operatorUsersMap, $defaultProfile): string {
                if (empty($name)) {
                    return $defaultProfile;
                }
                $op = $operatorUsersMap->get($name);

                return ($op && $op->profile_picture)
                    ? asset('storage/' . $op->profile_picture)
                    : $defaultProfile;
            };

            foreach ($machineJobs as $machineJob) {
                $userName = $machineJob->user->name ?? 'Unknown User';
                $zoneId = $machineJob->user->zone_id ?? 'A';
                $zoneData = $zonesMap->get($zoneId);

                $pengawas = [];
                for ($shift = 1; $shift <= 3; $shift++) {
                    $latestZoneLog = $zoneLogsByZoneShift->get($zoneId . '|' . $shift)?->first();
                    $pengawasName = $latestZoneLog->pengawas ?? 'Unknown';

                    $pengawas[$shift] = [
                        'name' => $pengawasName,
                        'profile_path' => $resolveProfile($pengawasName),
                        'zone_name' => $zoneData->zone_name ?? 'Unknown',
                    ];
                }

                if (! isset($structuredData[$userName])) {
                    $structuredData[$userName] = [
                        'pengawas' => $pengawas,
                        'mould_change_log' => [],
                        'adjust_machine_logs' => [],
                        'repair_machine_logs' => [],
                        'other_downtime_logs' => [],
                        'daily_item_code' => [],
                        'hourly_production' => [],
                        'hourly_remarks' => [],
                        'ipqc_reports' => [],
                    ];
                }

                foreach ($machineJob->mouldChangeLogs as $mouldChange) {
                    $setupTimeMinute = 20;
                    $startTime = Carbon::parse($mouldChange->created_at);
                    $endTime = Carbon::parse($mouldChange->end_time);
                    $actualTime = $startTime->diffInMinutes($endTime);

                    $structuredData[$userName]['mould_change_log'][] = [
                        'id' => $mouldChange->id,
                        'machine_name' => $userName,
                        'item_code' => $mouldChange->item_code,
                        'start_time' => $startTime->format('Y-m-d H:i:s'),
                        'end_time' => $endTime->format('Y-m-d H:i:s'),
                        'predicted_time' => $setupTimeMinute,
                        'actual_time' => $actualTime,
                        'pic' => $mouldChange->pic,
                        'pic_profile_path' => $resolveProfile($mouldChange->pic),
                        'status' => ($actualTime > $setupTimeMinute) ? 'problem' : 'safe',
                        'remark' => $mouldChange->remark,
                        'total_ng' => 0,
                        'ng_details' => [],
                    ];
                }

                foreach ($machineJob->adjustMachineLogs as $adjustLog) {
                    $setupTimeMinute = $adjustLog->masterListItem->setup_time_minute
                        ?? $masterItemMap->get($adjustLog->item_code)?->setup_time_minute
                        ?? 0;
                    $startTime = Carbon::parse($adjustLog->created_at);
                    $endTime = Carbon::parse($adjustLog->end_time);
                    $actualTime = $startTime->diffInMinutes($endTime);

                    $structuredData[$userName]['adjust_machine_logs'][] = [
                        'id' => $adjustLog->id,
                        'machine_name' => $userName,
                        'item_code' => $adjustLog->item_code,
                        'start_time' => $startTime->format('Y-m-d H:i:s'),
                        'end_time' => $endTime->format('Y-m-d H:i:s'),
                        'predicted_time' => $setupTimeMinute,
                        'actual_time' => $actualTime,
                        'pic' => $adjustLog->pic,
                        'pic_profile_path' => $resolveProfile($adjustLog->pic),
                        'status' => ($actualTime > $setupTimeMinute) ? 'problem' : 'safe',
                        'remark' => $adjustLog->remark,
                        'total_ng' => $adjustLog->total_ng,
                        'ng_details' => $adjustLog->ngDetails->map(fn ($ng) => [
                            'type' => $ng->ngType?->ng_type ?? 'Unknown',
                            'quantity' => $ng->ng_quantity,
                            'remark' => $ng->ng_remarks,
                        ])->toArray(),
                    ];
                }

                foreach ($machineJob->repairMachineLogs as $repairLog) {
                    $startTime = Carbon::parse($repairLog->created_at);
                    $endTime = $repairLog->finish_repair ? Carbon::parse($repairLog->finish_repair) : null;
                    $actualTime = $endTime ? $startTime->diffInMinutes($endTime) : $startTime->diffInMinutes(now());

                    $structuredData[$userName]['repair_machine_logs'][] = [
                        'id' => $repairLog->id,
                        'machine_name' => $userName,
                        'start_time' => $startTime->format('Y-m-d H:i:s'),
                        'end_time' => $endTime ? $endTime->format('Y-m-d H:i:s') : null,
                        'problem' => $repairLog->problem,
                        'remark' => $repairLog->remark,
                        'actual_time' => $actualTime,
                        'is_completed' => ! is_null($repairLog->finish_repair),
                        'pic' => $repairLog->pic,
                        'pic_profile_path' => $resolveProfile($repairLog->pic),
                        'status' => ($actualTime > 30) ? 'problem' : 'safe',
                    ];
                }

                foreach ($machineJob->otherDowntimeLogs as $otherLog) {
                    $startTime = Carbon::parse($otherLog->created_at);
                    $endTime = $otherLog->end_time ? Carbon::parse($otherLog->end_time) : null;
                    $actualTime = $endTime ? $startTime->diffInMinutes($endTime) : $startTime->diffInMinutes(now());

                    $structuredData[$userName]['other_downtime_logs'][] = [
                        'id' => $otherLog->id,
                        'machine_name' => $userName,
                        'item_code' => $otherLog->item_code,
                        'start_time' => $startTime->format('Y-m-d H:i:s'),
                        'end_time' => $endTime ? $endTime->format('Y-m-d H:i:s') : null,
                        'reason' => $otherLog->reason,
                        'remark' => $otherLog->remark,
                        'actual_time' => $actualTime,
                        'is_completed' => ! is_null($otherLog->end_time),
                        'pic' => $otherLog->pic,
                        'pic_profile_path' => $resolveProfile($otherLog->pic),
                        'status' => ($actualTime > 30) ? 'problem' : 'safe',
                    ];
                }

                foreach ($machineJob->dailyItemCode as $dailyItem) {
                    $totalScannedQuantity = $dailyItem->hourlyRemarks->sum(fn ($remark) => $remark->actual_production ?? 0);

                    if ($dailyItem->temporal_cycle_time) {
                        $cycleTimeInSeconds = $dailyItem->temporal_cycle_time;
                    } else {
                        $cycleTime = $sapCycleMap->get($dailyItem->item_code);
                        $cycleTimeInSeconds = $cycleTime ? $cycleTime * 60 : null;
                    }

                    $sapCycleTime = $masterItemMap->get($dailyItem->item_code)?->cycle_time;

                    $formattedDailyItem = [
                        'id' => $dailyItem->id,
                        'item_code' => $dailyItem->item_code,
                        'item_name' => $dailyItem->masterItem?->item_name ?? '',
                        'quantity' => $dailyItem->quantity,
                        'final_quantity' => $dailyItem->final_quantity,
                        'loss_package_quantity' => $dailyItem->loss_package_quantity,
                        'actual_quantity' => $dailyItem->actual_quantity,
                        'shift' => $dailyItem->shift,
                        'remark' => $dailyItem->remark,
                        'start_date' => Carbon::parse($dailyItem->start_date)->format('Y-m-d'),
                        'start_time' => Carbon::parse($dailyItem->start_time)->timezone('Asia/Jakarta')->format('H:i:s'),
                        'end_date' => Carbon::parse($dailyItem->end_date)->format('Y-m-d'),
                        'end_time' => Carbon::parse($dailyItem->end_time)->timezone('Asia/Jakarta')->format('H:i:s'),
                        'total_scanned_quantity' => $totalScannedQuantity,
                        'cycle_time_seconds' => $cycleTimeInSeconds,
                        'sap_cycle_time' => $sapCycleTime,
                        'scanned_data' => [],
                        'delsched' => $dailyItem->delsched,
                        'resin_usage' => $dailyItem->resin_usage,
                    ];

                    $hourlyProduction = [];
                    foreach ($dailyItem->scannedData as $scan) {
                        $hour = Carbon::parse($scan->created_at)->timezone('Asia/Jakarta')->format('H:00');
                        $scanUser = $scan->user ?? 'Unknown';
                        $scannedUserProfilePath = $resolveProfile($scanUser);
                        $itemCode = $dailyItem->item_code;

                        if (! isset($hourlyProduction[$hour][$itemCode][$scanUser])) {
                            $hourlyProduction[$hour][$itemCode][$scanUser] = [
                                'quantity' => 0,
                                'user_profile_path' => $scannedUserProfilePath,
                            ];
                        }
                        $hourlyProduction[$hour][$itemCode][$scanUser]['quantity'] += $scan->quantity;

                        $scanSpk = trim((string) $scan->spk_code);
                        $scanLbl = trim((string) $scan->label);
                        $scanItem = trim((string) $scan->item_code);
                        $scanItemClean = rtrim($scanItem, '.');

                        $palletInfo = $palletDetailsMap[$scanSpk . '_' . $scanLbl . '_' . $scanItem]
                            ?? $palletDetailsMap[$scanSpk . '_' . $scanLbl . '_' . $scanItemClean]
                            ?? $palletDetailsMap[$scanSpk . '_' . $scanLbl]
                            ?? null;

                        $formattedDailyItem['scanned_data'][] = [
                            'id' => $scan->id,
                            'spk_code' => $scan->spk_code,
                            'item_code' => $scan->item_code,
                            'warehouse' => $scan->warehouse,
                            'quantity' => $scan->quantity,
                            'label' => $scan->label,
                            'user' => $scanUser,
                            'user_profile_path' => $scannedUserProfilePath,
                            'scanned_at' => Carbon::parse($scan->created_at)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                            'pallet_id' => $palletInfo['pallet_id'] ?? null,
                            'pallet_status' => $palletInfo['pallet_status'] ?? null,
                            'rack_position' => $palletInfo['position_code'] ?? null,
                            'pallet_assigned_at' => $palletInfo['assigned_at'] ?? null,
                        ];
                    }

                    foreach ($hourlyProduction as $hour => $items) {
                        foreach ($items as $itemCode => $userData) {
                            $structuredData[$userName]['hourly_production'][] = [
                                'hour' => $hour,
                                'item_code' => $itemCode,
                                'users' => $userData,
                            ];
                        }
                    }

                    foreach ($dailyItem->hourlyRemarks->sortBy('start_time') as $hourlyRemark) {
                        $rawPics = array_values(array_filter([
                            $hourlyRemark->pic,
                            $hourlyRemark->pic_2,
                            $hourlyRemark->pic_3,
                        ], fn ($p) => ! empty($p) && trim((string) $p) !== '-' && trim((string) $p) !== '0'));

                        $picsList = [];
                        foreach ($rawPics as $pIdx => $pName) {
                            $picsList[] = [
                                'name' => $pName,
                                'profile_path' => $resolveProfile($pName),
                                'role' => 'PIC ' . ($pIdx + 1),
                            ];
                        }

                        if (empty($picsList)) {
                            $picsList[] = [
                                'name' => $hourlyRemark->pic ?: '-',
                                'profile_path' => $resolveProfile($hourlyRemark->pic),
                                'role' => 'PIC 1',
                            ];
                        }

                        $achievementPercentage = 0;
                        if ($hourlyRemark->target > 0) {
                            $achievementPercentage = round(
                                min(($hourlyRemark->actual_production / $hourlyRemark->target) * 100, 100),
                                2
                            );
                        }

                        $structuredData[$userName]['hourly_remarks'][] = [
                            'id' => $hourlyRemark->id,
                            'machine_name' => $userName,
                            'dic_id' => $dailyItem->id,
                            'item_code' => $dailyItem->item_code,
                            'start_time' => Carbon::parse($hourlyRemark->start_time)->format('H:i'),
                            'end_time' => Carbon::parse($hourlyRemark->end_time)->format('H:i'),
                            'time_range' => Carbon::parse($hourlyRemark->start_time)->format('H:i') . ' - ' . Carbon::parse($hourlyRemark->end_time)->format('H:i'),
                            'target' => $hourlyRemark->target,
                            'actual' => $hourlyRemark->actual,
                            'achievement_percentage' => $achievementPercentage,
                            'actual_production' => $hourlyRemark->actual_production,
                            'ng' => $hourlyRemark->NG,
                            'remark' => $hourlyRemark->remark ?: '-',
                            'is_achieve' => $hourlyRemark->is_achieve,
                            'status' => $hourlyRemark->is_achieve === 1 ? 'achieved' : 'Not Achieved',
                            'shift' => $dailyItem->shift,
                            'pic' => $picsList[0]['name'],
                            'pic_2' => $hourlyRemark->pic_2,
                            'pic_3' => $hourlyRemark->pic_3,
                            'pic_profile_path' => $picsList[0]['profile_path'],
                            'pics' => $picsList,
                            'pics_count' => count($picsList),
                            'created_at' => Carbon::parse($hourlyRemark->created_at)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                            'updated_at' => Carbon::parse($hourlyRemark->updated_at)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                            'ng_details' => $hourlyRemark->ngDetails->map(function ($ng) {
                                return [
                                    'id' => $ng->id,
                                    'ng_type_id' => $ng->ng_type_id,
                                    'ng_type' => $ng->ngType->ng_type ?? 'Unknown',
                                    'ng_quantity' => $ng->ng_quantity,
                                    'ng_remarks' => $ng->ng_remarks,
                                    'created_at' => $ng->created_at?->format('Y-m-d H:i:s'),
                                    'updated_at' => $ng->updated_at?->format('Y-m-d H:i:s'),
                                ];
                            }),
                        ];
                    }

                    $structuredData[$userName]['daily_item_code'][] = $formattedDailyItem;

                    foreach ($ipqcReportsByDic->get($dailyItem->id, collect()) as $ipqcReport) {
                        $periods = [];
                        foreach ($ipqcReport->detailInspectionReports as $detail) {
                            $first = $detail->firstInspections->first();
                            $periods[] = [
                                'period' => $detail->period,
                                'start_time' => $detail->start_datetime
                                    ? Carbon::parse($detail->start_datetime)->format('H:i')
                                    : '-',
                                'end_time' => $detail->end_datetime
                                    ? Carbon::parse($detail->end_datetime)->format('H:i')
                                    : '-',
                                'pass_qty' => (int) $detail->judgementData->sum('pass_quantity'),
                                'reject_qty' => (int) $detail->judgementData->sum('reject_quantity'),
                                'appearance' => $first?->appearance ?? '-',
                                'fitting_test' => $first?->fitting_test ?? '-',
                                'weight' => $first?->weight !== null ? rtrim(rtrim(number_format((float) $first->weight, 2), '0'), '.') : '-',
                                'weight_uom' => $first?->weight_uom ?? '',
                                'actual_cycle_time' => InspectionReport::formatCycleTime($first?->production_cycle_time),
                            ];
                        }

                        $structuredData[$userName]['ipqc_reports'][] = [
                            'id' => $ipqcReport->id,
                            'document_number' => $ipqcReport->document_number,
                            'shift' => $ipqcReport->shift,
                            'part_number' => $ipqcReport->part_number,
                            'part_name' => $ipqcReport->part_name,
                            'status' => $ipqcReport->status,
                            'inspector' => $ipqcReport->inspector ?? '-',
                            'std_cycle_time' => InspectionReport::formatCycleTime($ipqcReport->production_cycle_time),
                            'total_pass' => array_sum(array_column($periods, 'pass_qty')),
                            'total_reject' => array_sum(array_column($periods, 'reject_qty')),
                            'periods' => $periods,
                        ];
                    }
                }

                $structuredData[$userName]['ipqc_reports'] = collect($structuredData[$userName]['ipqc_reports'])
                    ->sortBy([['shift', 'asc'], ['id', 'asc']])
                    ->values()
                    ->all();

                $structuredData[$userName]['hourly_remarks'] = collect($structuredData[$userName]['hourly_remarks'])
                    ->sort(function ($a, $b) {
                        if ($a['shift'] !== $b['shift']) {
                            return $a['shift'] <=> $b['shift'];
                        }

                        $baseHour = match ((int) $a['shift']) {
                            2 => 15,
                            3 => 23,
                            default => 7,
                        };

                        $getMinutesFromBase = function ($timeStr, $bHour) {
                            $parts = explode(':', $timeStr);
                            $hour = intval($parts[0] ?? 0);
                            $minute = intval($parts[1] ?? 0);
                            $diff = ($hour * 60 + $minute) - ($bHour * 60);

                            return $diff < 0 ? $diff + 1440 : $diff;
                        };

                        $offsetA = $getMinutesFromBase($a['start_time'], $baseHour);
                        $offsetB = $getMinutesFromBase($b['start_time'], $baseHour);
                        if ($offsetA !== $offsetB) {
                            return $offsetA <=> $offsetB;
                        }

                        return Carbon::parse($a['created_at']) <=> Carbon::parse($b['created_at']);
                    })
                    ->values()
                    ->all();

                // Re-evaluate multi-item achievement using preloaded cycleTimeMap
                $groupedByTimeRange = collect($structuredData[$userName]['hourly_remarks'])->groupBy('time_range');
                foreach ($groupedByTimeRange as $timeRange => $remarksGroup) {
                    $totalProdSeconds = 0;
                    $singleItem = $remarksGroup->count() === 1;

                    foreach ($remarksGroup as $rItem) {
                        $cycleTimeSec = $masterItemMap->get($rItem['item_code'])?->cycle_time;
                        if ($cycleTimeSec && $cycleTimeSec > 0) {
                            $totalProdSeconds += $rItem['actual_production'] * $cycleTimeSec;
                        }
                    }

                    if ($singleItem) {
                        $firstRemark = $remarksGroup->first();
                        $combinedAchieved = ($firstRemark['actual_production'] ?? 0) >= $firstRemark['target'];
                    } elseif ($totalProdSeconds > 0) {
                        $combinedAchieved = $totalProdSeconds >= 3600;
                    } else {
                        $combinedAchieved = $remarksGroup->sum('actual_production') >= $remarksGroup->max('target');
                    }

                    foreach ($structuredData[$userName]['hourly_remarks'] as &$remarkRef) {
                        if ($remarkRef['time_range'] === $timeRange) {
                            $remarkRef['combined_actual_seconds'] = round($totalProdSeconds);
                            $remarkRef['combined_achieved'] = $combinedAchieved;
                            $remarkRef['is_multi_item'] = ! $singleItem;
                        }
                    }
                    unset($remarkRef);
                }

                // Compute machine efficiency & active time using preloaded maps
                $remarksCol = collect($structuredData[$userName]['hourly_remarks']);
                $temporalMap = collect($structuredData[$userName]['daily_item_code'])
                    ->pluck('cycle_time_seconds', 'id');

                $groupedByHour = $remarksCol->groupBy('time_range');
                $totalJamAktif = $groupedByHour->count();
                $totalProdDetik = 0;

                foreach ($groupedByHour as $hourRemarks) {
                    foreach ($hourRemarks as $rItem) {
                        $dicId = $rItem['dic_id'] ?? null;
                        $temporal = $dicId ? $temporalMap->get($dicId) : null;
                        $cycleTimeSec = ($temporal && $temporal > 0)
                            ? $temporal
                            : $masterItemMap->get($rItem['item_code'])?->cycle_time;

                        if ($cycleTimeSec && $cycleTimeSec > 0) {
                            $totalProdDetik += (($rItem['actual_production'] ?? 0) + ($rItem['ng'] ?? 0)) * $cycleTimeSec;
                        }
                    }
                }

                $activeShifts = $remarksCol->pluck('shift')->unique()->count();
                $patokanJam = $activeShifts * 8;
                $mouldChangeMinutes = collect($structuredData[$userName]['mould_change_log'])->sum('actual_time');
                $adjustMinutes = collect($structuredData[$userName]['adjust_machine_logs'])->sum('actual_time');
                $setupDowntimeSeconds = ($mouldChangeMinutes + $adjustMinutes) * 60;
                $maxDetik = max(($patokanJam * 3600) - $setupDowntimeSeconds, 0);
                $cappedProdDetik = min($totalProdDetik, $maxDetik);
                $efficiency = $maxDetik > 0 ? ($cappedProdDetik / $maxDetik) * 100 : 0;

                $structuredData[$userName]['machine_efficiency'] = round(min($efficiency, 100), 2);
                $structuredData[$userName]['total_jam_aktif'] = $totalJamAktif;
                $structuredData[$userName]['patokan_jam'] = $patokanJam;
                $structuredData[$userName]['total_prod_menit'] = round($cappedProdDetik / 60, 1);
                $structuredData[$userName]['total_downtime_menit'] = round(($maxDetik - $cappedProdDetik) / 60, 1);

                $average = $remarksCol->avg(fn ($r) => ($r['combined_achieved'] ?? $r['is_achieve']) ? 100 : ($r['achievement_percentage'] ?? 0));
                $structuredData[$userName]['average_achievement'] = round($average ?? 0, 2);
                $structuredData[$userName]['insights'] = $this->buildMachineInsights($structuredData[$userName]);
            }
        }

        return view('dashboards.dashboard-master-production', compact(
            'structuredData',
            'machines',
            'selectedDate',
            'selectedPlant',
            'plants',
            'machinePlants',
            'plantAlertCounts',
            'longMouldCount',
            'zeroActualCount',
            'machineUserId'
        ));
    }

    public function machineStatusScreen(Request $request)
    {
        $machines = $this->getActiveMachines();
        $userIds = $machines->keys();

        $plantsByName = $machines->isNotEmpty()
            ? MasterMachine::whereIn('name', $machines->values())
                ->pluck('plant', 'name')
            : collect();

        $jobsByUserId = $userIds->isNotEmpty()
            ? MachineJob::with('activeDailyItemCode')
                ->whereIn('user_id', $userIds)
                ->get()
                ->keyBy('user_id')
            : collect();

        $activeRepairsByUserId = $userIds->isNotEmpty()
            ? RepairMachineLog::whereIn('user_id', $userIds)
                ->whereNull('finish_repair')
                ->orderByDesc('id')
                ->get()
                ->unique('user_id')
                ->keyBy('user_id')
            : collect();

        $activeMouldChangesByUserId = $userIds->isNotEmpty()
            ? MouldChangeLog::whereIn('user_id', $userIds)
                ->whereNull('end_time')
                ->orderByDesc('id')
                ->get()
                ->unique('user_id')
                ->keyBy('user_id')
            : collect();

        $activeAdjustsByUserId = $userIds->isNotEmpty()
            ? AdjustMachineLog::whereIn('user_id', $userIds)
                ->whereNull('end_time')
                ->orderByDesc('id')
                ->get()
                ->unique('user_id')
                ->keyBy('user_id')
            : collect();

        $activeOthersByUserId = $userIds->isNotEmpty()
            ? OtherDowntimeLog::whereIn('user_id', $userIds)
                ->whereNull('end_time')
                ->orderByDesc('id')
                ->get()
                ->unique('user_id')
                ->keyBy('user_id')
            : collect();

        $now = now();

        $machineStatuses = $machines->map(function ($name, $userId) use (
            $jobsByUserId,
            $activeRepairsByUserId,
            $activeMouldChangesByUserId,
            $activeAdjustsByUserId,
            $activeOthersByUserId,
            $plantsByName,
            $now
        ) {
            $job = $jobsByUserId->get($userId);
            $jobPartNumber = $job?->item_code ?: $job?->activeDailyItemCode?->item_code;
            $isRunning = $job && (! empty($job->item_code) || ! empty($job->dic_id));

            $repair = $activeRepairsByUserId->get($userId);
            $mould = $activeMouldChangesByUserId->get($userId);
            $adjust = $activeAdjustsByUserId->get($userId);
            $other = $activeOthersByUserId->get($userId);

            $activeLog = null;
            if ($repair) {
                $status = 'repairing';
                $statusLabel = 'Repairing';
                $activeLog = $repair;
            } elseif ($mould) {
                $status = 'mould_change';
                $statusLabel = 'Mould Change';
                $activeLog = $mould;
            } elseif ($adjust) {
                $status = 'adjusting';
                $statusLabel = 'Adjusting';
                $activeLog = $adjust;
            } elseif ($other) {
                $status = 'other_downtime';
                $statusLabel = 'Other Downtime';
                $activeLog = $other;
            } elseif ($isRunning) {
                $status = 'running';
                $statusLabel = 'Running';
            } else {
                $status = 'idle';
                $statusLabel = 'Idle';
            }

            $partNumber = $activeLog?->item_code ?: $jobPartNumber;
            $elapsedMinutes = $activeLog?->created_at
                ? (int) Carbon::parse($activeLog->created_at)->diffInMinutes($now)
                : null;

            $rawPlant = $plantsByName->get($name);

            return [
                'machine_name' => $name,
                'plant' => $rawPlant ? strtoupper(trim((string) $rawPlant)) : null,
                'status' => $status,
                'status_label' => $statusLabel,
                'is_running' => $isRunning,
                'part_number' => $status !== 'idle' ? ($partNumber ?: 'Assigned') : null,
                'pic' => $activeLog?->pic ? trim((string) $activeLog->pic) : null,
                'elapsed_minutes' => $elapsedMinutes,

            ];
        })->values();

        if ($request->input('format') === 'json' || $request->wantsJson()) {
            return response()->json([
                'machines' => $machineStatuses,
                'updated_at' => now()->timezone('Asia/Jakarta')->format('H:i:s'),
            ]);
        }

        return view('dashboards.production.machine-status-screen', [
            'machineStatuses' => $machineStatuses,
            'todayDate' => now()->toDateString(),
        ]);
    }

    public function showIpqcReport(InspectionReport $report)
    {
        $report->load([
            'detailInspectionReports' => function ($q) {
                $q->orderBy('period');
            },
            'detailInspectionReports.firstInspections',
            'dimensionData',
            'detailInspectionReports.secondInspections',
            'detailInspectionReports.secondInspections.samplingData',
            'detailInspectionReports.secondInspections.packagingData',
            'detailInspectionReports.judgementData',
            'quantityData',
            'problemData',
        ]);

        return view('dashboards.production.ipqc-show', [
            'report' => $report,
        ]);
    }

    private function completedMouldChangesForProductionDate(string $date): \Illuminate\Database\Eloquent\Builder
    {
        $start = Carbon::parse($date, 'Asia/Jakarta')->setTime(7, 30);

        return MouldChangeLog::query()
            ->where('created_at', '>=', $start->copy()->utc())
            ->where('created_at', '<', $start->copy()->addDay()->utc())
            ->whereNotNull('end_time');
    }

    public function longMouldAlerts(Request $request)
    {
        $selectedDate = $request->input('date', Carbon::now()->toDateString());
        $filterUserIds = $this->resolveAlertFilterUserIds($request);

        $query = $this->completedMouldChangesForProductionDate($selectedDate)
            ->with(['user']);

        if ($filterUserIds !== null) {
            $query->whereIn('user_id', $filterUserIds);
        }

        $allMouldChanges = $query->get();

        $longRows = [];
        $picNames = [];
        foreach ($allMouldChanges as $mouldChange) {
            $startTime = Carbon::parse($mouldChange->created_at);
            $endTime = Carbon::parse($mouldChange->end_time);
            $actualTime = $startTime->diffInMinutes($endTime);
            if ($actualTime > 20) {
                $longRows[] = ['model' => $mouldChange, 'start' => $startTime, 'end' => $endTime, 'actual' => $actualTime];
                if (! empty($mouldChange->pic)) {
                    $picNames[] = $mouldChange->pic;
                }
            }
        }

        $opMap = ! empty($picNames)
            ? OperatorUser::whereIn('name', array_unique($picNames))->get()->keyBy('name')
            : collect();
        $defaultProfile = asset('images/default_profile.jpg');

        $longMouldChanges = collect($longRows)->map(function ($entry) use ($opMap, $defaultProfile) {
            $mouldChange = $entry['model'];
            $op = $opMap->get($mouldChange->pic);

            return [
                'id' => $mouldChange->id,
                'machine_name' => $mouldChange->user->name ?? 'Unknown',
                'item_code' => $mouldChange->item_code,
                'start_time' => $entry['start']->timezone('Asia/Jakarta')->format('Y-m-d H:i'),
                'end_time' => $entry['end']->timezone('Asia/Jakarta')->format('Y-m-d H:i'),
                'predicted_time' => 20,
                'actual_time' => $entry['actual'],
                'pic' => $mouldChange->pic,
                'pic_profile_path' => ($op && $op->profile_picture) ? asset('storage/' . $op->profile_picture) : $defaultProfile,
                'remark' => $mouldChange->remark ?: '-',
            ];
        })->sortByDesc('actual_time')->values();

        return response()->json($longMouldChanges);
    }

    public function zeroActualAlerts(Request $request)
    {
        $selectedDate = $request->input('date', Carbon::now()->toDateString());
        $filterUserIds = $this->resolveAlertFilterUserIds($request);

        $allHourlyRemarks = HourlyRemark::whereHas('dailyItemCode', function ($query) use ($selectedDate, $filterUserIds) {
            $query->where('schedule_date', $selectedDate);
            if ($filterUserIds !== null) {
                $query->whereIn('user_id', $filterUserIds);
            }
        })
            ->where(function ($q) {
                $q->where('actual_production', 0)
                    ->orWhereNull('actual_production');
            })
            ->with(['dailyItemCode.user', 'dailyItemCode.masterItem'])
            ->get();

        $allZeroPics = $allHourlyRemarks->flatMap(fn ($hr) => [$hr->pic, $hr->pic_2, $hr->pic_3])
            ->filter(fn ($p) => ! empty($p) && trim((string) $p) !== '-' && trim((string) $p) !== '0')
            ->unique()
            ->values()
            ->all();
        $zeroOpMap = ! empty($allZeroPics)
            ? OperatorUser::whereIn('name', $allZeroPics)->get()->keyBy('name')
            : collect();
        $defaultProfile = asset('images/default_profile.jpg');

        $zeroActualRemarks = $allHourlyRemarks->map(function ($remark) use ($zeroOpMap, $defaultProfile) {
            $rawZPics = array_values(array_filter([
                $remark->pic,
                $remark->pic_2,
                $remark->pic_3,
            ], fn ($p) => ! empty($p) && trim((string) $p) !== '-' && trim((string) $p) !== '0'));

            $zPicsList = [];
            foreach ($rawZPics as $zIdx => $zName) {
                $zUser = $zeroOpMap->get($zName);
                $zPicsList[] = [
                    'name' => $zName,
                    'profile_path' => ($zUser && $zUser->profile_picture)
                        ? asset('storage/' . $zUser->profile_picture)
                        : $defaultProfile,
                    'role' => 'PIC ' . ($zIdx + 1),
                ];
            }

            if (empty($zPicsList)) {
                $zPicsList[] = [
                    'name' => $remark->pic ?: '-',
                    'profile_path' => $defaultProfile,
                    'role' => 'PIC 1',
                ];
            }

            return [
                'id' => $remark->id,
                'machine_name' => $remark->dailyItemCode->user->name ?? 'Unknown',
                'item_code' => $remark->dailyItemCode->item_code ?? 'Unknown',
                'item_name' => $remark->dailyItemCode->masterItem->item_name ?? 'Unknown',
                'time_range' => Carbon::parse($remark->start_time)->format('H:i') . ' - ' . Carbon::parse($remark->end_time)->format('H:i'),
                'target' => $remark->target,
                'actual_production' => $remark->actual_production ?? 0,
                'ng' => $remark->NG ?? 0,
                'remark' => $remark->remark ?: '-',
                'pic' => $zPicsList[0]['name'],
                'pic_profile_path' => $zPicsList[0]['profile_path'],
                'pics' => $zPicsList,
                'pics_count' => count($zPicsList),
                'shift' => $remark->dailyItemCode->shift ?? '-',
            ];
        })->sort(function ($a, $b) {
            if ($a['shift'] !== $b['shift']) {
                return $a['shift'] <=> $b['shift'];
            }
            if ($a['machine_name'] !== $b['machine_name']) {
                return $a['machine_name'] <=> $b['machine_name'];
            }

            return $a['time_range'] <=> $b['time_range'];
        })->values();

        return response()->json($zeroActualRemarks);
    }

    private function getActiveMachines()
    {
        try {
            $machineNames = MasterMachine::where('is_active', true)
                ->orderBy('name')
                ->pluck('name')
                ->toArray();
        } catch (\Throwable $e) {
            $machineNames = [];
        }

        if (empty($machineNames) && MasterMachine::count() === 0) {
            $machineNames = User::whereHas('role', function ($q) {
                $q->where('name', 'OPERATOR');
            })->orderBy('name')->pluck('name')->toArray();
        }

        return User::distinct()
            ->whereIn('name', $machineNames)
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    /**
     * Resolve plant mapping for active machines.
     *
     * @return array{machinePlants: array<string, string|null>, plants: array<int, string>, plantUserIds: array<string, array<int, int>>}
     */
    private function resolveMachinePlantContext($machines): array
    {
        if ($machines->isEmpty()) {
            return [
                'machinePlants' => [],
                'plants' => [],
                'plantUserIds' => [],
            ];
        }

        $rawPlants = MasterMachine::whereIn('name', $machines->values())
            ->pluck('plant', 'name');

        $machinePlants = [];
        $plantUserIds = [];

        foreach ($machines as $userId => $machineName) {
            $rawPlant = $rawPlants->get($machineName);
            $plant = $rawPlant ? strtoupper(trim((string) $rawPlant)) : null;
            $machinePlants[$machineName] = $plant;

            if ($plant) {
                $plantUserIds[$plant][] = (int) $userId;
            }
        }

        $plants = array_keys($plantUserIds);
        sort($plants);

        return [
            'machinePlants' => $machinePlants,
            'plants' => $plants,
            'plantUserIds' => $plantUserIds,
        ];
    }

    /**
     * Resolve user IDs to filter alert endpoints by machine_name or plant.
     * Returns null when no machine/plant filter should be applied (All Plants / Date Only).
     *
     * @return array<int, int>|null
     */
    private function resolveAlertFilterUserIds(Request $request): ?array
    {
        $machineName = trim((string) $request->input('machine_name', ''));
        if ($machineName !== '') {
            return User::where('name', $machineName)->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $plant = strtoupper(trim((string) $request->input('plant', 'ALL')));
        if ($plant !== '' && $plant !== 'ALL') {
            $machineNames = MasterMachine::where('is_active', true)
                ->where('plant', $plant)
                ->pluck('name');

            if ($machineNames->isEmpty()) {
                return [];
            }

            return User::whereIn('name', $machineNames)->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        return null;
    }

    private function buildMachineInsights(array $machineData): array
    {
        $remarks = collect($machineData['hourly_remarks'] ?? []);
        $mouldLogs = collect($machineData['mould_change_log'] ?? []);
        $adjustLogs = collect($machineData['adjust_machine_logs'] ?? []);
        $repairLogs = collect($machineData['repair_machine_logs'] ?? []);
        $otherLogs = collect($machineData['other_downtime_logs'] ?? []);
        $dailyItems = collect($machineData['daily_item_code'] ?? []);
        $ipqcReports = collect($machineData['ipqc_reports'] ?? []);
        $pengawas = $machineData['pengawas'] ?? [];

        $totalTarget = (int) $remarks->sum('target');
        $totalActualProd = (int) $remarks->sum('actual_production');
        $totalActualScan = (int) $remarks->sum('actual');
        $totalNg = (int) $remarks->sum('ng');
        $totalShot = $totalActualProd + $totalNg;
        $ngRatePct = $totalShot > 0 ? round(($totalNg / $totalShot) * 100, 2) : 0;
        $achievementPct = $totalTarget > 0 ? round(($totalActualProd / $totalTarget) * 100, 1) : 0;

        $mouldChangeMinutes = (int) $mouldLogs->sum('actual_time');
        $adjustMinutes = (int) $adjustLogs->sum('actual_time');
        $repairMinutes = (int) $repairLogs->sum('actual_time');
        $otherMinutes = (int) $otherLogs->sum('actual_time');
        $ongoingRepairCount = $repairLogs->where('is_completed', false)->count();
        $unplannedLossMinutes = max((float) ($machineData['total_downtime_menit'] ?? 0) - $repairMinutes - $otherMinutes, 0);

        $totalPurgingKg = round((float) $dailyItems->sum(fn ($item) => (float) ($item['resin_usage'] ?? 0)), 2);

        $actualCtValues = $dailyItems->pluck('cycle_time_seconds')->filter(fn ($v) => is_numeric($v) && (float) $v > 0)->map(fn ($v) => (float) $v);
        $sapCtValues = $dailyItems->pluck('sap_cycle_time')->filter(fn ($v) => is_numeric($v) && (float) $v > 0)->map(fn ($v) => (float) $v);
        $avgActualCt = $actualCtValues->isNotEmpty() ? round($actualCtValues->avg(), 1) : null;
        $avgSapCt = $sapCtValues->isNotEmpty() ? round($sapCtValues->avg(), 1) : null;
        $ctDelta = ($avgActualCt !== null && $avgSapCt !== null) ? round($avgActualCt - $avgSapCt, 1) : null;

        // Top NG defect types aggregated across hourly remarks + adjust logs
        $defectTotals = [];
        foreach ($remarks as $r) {
            foreach ($r['ng_details'] ?? [] as $ng) {
                $type = $ng['ng_type'] ?? 'Unknown';
                $defectTotals[$type] = ($defectTotals[$type] ?? 0) + (int) ($ng['ng_quantity'] ?? 0);
            }
        }
        foreach ($adjustLogs as $a) {
            foreach ($a['ng_details'] ?? [] as $ng) {
                $type = $ng['type'] ?? 'Unknown';
                $defectTotals[$type] = ($defectTotals[$type] ?? 0) + (int) ($ng['quantity'] ?? 0);
            }
        }
        arsort($defectTotals);
        $topDefects = collect($defectTotals)->take(5)->map(fn ($qty, $type) => ['type' => $type, 'qty' => $qty])->values()->all();

        // Shift breakdown (1, 2, 3)
        $shifts = [];
        foreach ([1, 2, 3] as $shiftNum) {
            $shiftRemarks = $remarks->filter(fn ($r) => (int) ($r['shift'] ?? 0) === $shiftNum);
            $shiftItems = $dailyItems->filter(fn ($d) => (int) ($d['shift'] ?? 0) === $shiftNum);
            $sTarget = (int) $shiftRemarks->sum('target');
            $sProd = (int) $shiftRemarks->sum('actual_production');
            $sScan = (int) $shiftRemarks->sum('actual');
            $sNg = (int) $shiftRemarks->sum('ng');
            $sHours = $shiftRemarks->pluck('time_range')->unique()->count();
            $sPengawas = $pengawas[$shiftNum] ?? null;

            $shifts[$shiftNum] = [
                'shift' => $shiftNum,
                'has_data' => $shiftRemarks->isNotEmpty() || $shiftItems->isNotEmpty() || $sPengawas !== null,
                'target' => $sTarget,
                'actual_prod' => $sProd,
                'actual_scan' => $sScan,
                'ng' => $sNg,
                'achievement_pct' => $sTarget > 0 ? round(($sProd / $sTarget) * 100, 1) : 0,
                'hours_logged' => $sHours,
                'pengawas_name' => $sPengawas['name'] ?? null,
                'zone_name' => $sPengawas['zone_name'] ?? null,
            ];
        }

        // Chart series grouped by time_range + shift in chronological order
        $hourlyChart = $remarks->groupBy(fn ($r) => $r['shift'] . '|' . $r['time_range'])
            ->map(function ($group) {
                $first = $group->first();

                return [
                    'label' => 'S' . ($first['shift'] ?? '-') . ' ' . ($first['time_range'] ?? ''),
                    'shift' => (int) ($first['shift'] ?? 0),
                    'target' => (int) $group->sum('target'),
                    'actual_prod' => (int) $group->sum('actual_production'),
                    'ng' => (int) $group->sum('ng'),
                ];
            })
            ->values()
            ->all();

        return [
            'machine_efficiency' => $machineData['machine_efficiency'] ?? 0,
            'average_achievement' => $machineData['average_achievement'] ?? 0,
            'total_jam_aktif' => $machineData['total_jam_aktif'] ?? 0,
            'patokan_jam' => $machineData['patokan_jam'] ?? 0,
            'total_prod_menit' => $machineData['total_prod_menit'] ?? 0,
            'total_downtime_menit' => $machineData['total_downtime_menit'] ?? 0,
            'total_target' => $totalTarget,
            'total_actual_prod' => $totalActualProd,
            'total_actual_scan' => $totalActualScan,
            'total_ng' => $totalNg,
            'ng_rate_pct' => $ngRatePct,
            'achievement_pct' => $achievementPct,
            'mould_change_count' => $mouldLogs->count(),
            'mould_change_minutes' => $mouldChangeMinutes,
            'adjust_count' => $adjustLogs->count(),
            'adjust_minutes' => $adjustMinutes,
            'repair_count' => $repairLogs->count(),
            'repair_minutes' => $repairMinutes,
            'ongoing_repair_count' => $ongoingRepairCount,
            'unplanned_loss_minutes' => round($unplannedLossMinutes, 1),
            'total_purging_kg' => $totalPurgingKg,
            'avg_actual_ct' => $avgActualCt,
            'avg_sap_ct' => $avgSapCt,
            'ct_delta' => $ctDelta,
            'top_defects' => $topDefects,
            'ipqc_count' => $ipqcReports->count(),
            'ipqc_pass' => (int) $ipqcReports->sum('total_pass'),
            'ipqc_reject' => (int) $ipqcReports->sum('total_reject'),
            'ipqc_submitted' => $ipqcReports->filter(fn ($r) => strtolower((string) ($r['status'] ?? '')) === 'submitted')->count(),
            'shifts' => $shifts,
            'hourly_chart' => $hourlyChart,
        ];
    }

    public function searchItemCodes(Request $request)
    {
        $query = trim((string) $request->input('q', ''));

        $results = DailyItemCode::query()
            ->select('item_code')
            ->whereNotNull('item_code')
            ->where('item_code', '!=', '')
            ->when($query !== '', fn ($q) => $q->where('item_code', 'like', "%{$query}%"))
            ->distinct()
            ->orderBy('item_code')
            ->limit(20)
            ->pluck('item_code');

        return response()->json($results);
    }

    public function getMachinesByItem(Request $request)
    {
        $itemCode = $request->input('item_code');

        if (empty($itemCode)) {
            return response()->json([]);
        }

        $results = DailyItemCode::with('user')
            ->where('item_code', $itemCode)
            ->orderByDesc('schedule_date')
            ->get()
            ->map(function ($dic) {
                return [
                    'machine' => $dic->user->name ?? 'Unknown',
                    'date' => Carbon::parse($dic->schedule_date)->format('Y-m-d'),
                ];
            })
            ->unique(fn ($item) => $item['machine'] . '|' . $item['date'])
            ->take(15)
            ->values();

        return response()->json($results);
    }

    public function getMachineRecentSchedules(Request $request)
    {
        $machineName = trim((string) $request->input('machine_name', ''));
        if ($machineName === '') {
            return response()->json([]);
        }

        $machineId = User::where('name', $machineName)->value('id');
        if (! $machineId) {
            return response()->json([]);
        }

        $sinceDate = Carbon::now()->subDays(7)->toDateString();

        $schedules = DailyItemCode::with('masterItem')
            ->where('user_id', $machineId)
            ->whereDate('schedule_date', '>=', $sinceDate)
            ->orderByDesc('schedule_date')
            ->orderBy('shift')
            ->orderByDesc('id')
            ->get()
            ->map(function ($dic) {
                $dateStr = Carbon::parse($dic->schedule_date)->format('Y-m-d');

                return [
                    'id' => $dic->id,
                    'date' => $dateStr,
                    'display_date' => Carbon::parse($dic->schedule_date)->format('d M Y'),
                    'item_code' => $dic->item_code,
                    'item_name' => $dic->masterItem?->item_name ?? '',
                    'shift' => $dic->shift,
                    'quantity' => (int) ($dic->quantity ?? 0),
                ];
            })
            ->values();

        return response()->json($schedules);
    }

    public function adminView()
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $tomorrow = now()->addDay()->toDateString();
        $fourDaysAgo = now()->subDays(4)->toDateString();
        // dd($fourDaysAgo);

        $dailyItemCodes = DailyItemCode::with('user', 'hourlyRemarks', 'scannedData') // Load relasi user
            ->whereIn('start_date', [$yesterday, $today, $tomorrow, $fourDaysAgo])
            ->orderBy('start_date', 'desc')
            ->orderBy('start_time', 'desc')
            ->get();

        return view('admin.dailyitemcodesindex', compact('dailyItemCodes', 'today', 'yesterday', 'tomorrow', 'fourDaysAgo'));
    }

    public function setStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'nullable|in:1,null',
        ]);

        $code = DailyItemCode::findOrFail($id);
        $code->is_done = $request->status === 'null' ? null : 1;
        $code->save();

        return back()->with('status', 'Status updated successfully.');
    }

    public function destroyHourlyRemark($id)
    {
        $hr = HourlyRemark::findOrFail($id);
        $hr->delete();

        return back()->with('success', 'Hourly remark berhasil dihapus.');
    }
}
