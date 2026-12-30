@php
    $stateMeta = match ($activeState) {
        'MOULD_CHANGE' => [
            'title' => 'Mould Change in Progress',
            'badge' => 'MOULD CHANGE',
            'top_border' => 'border-t-amber-500',
            'badge_class' => 'bg-amber-50 text-amber-800 border-amber-300',
            'btn_class' => 'bg-emerald-600 hover:bg-emerald-700 text-white',
            'end_id' => 'endMouldChange',
            'end_label' => 'Finish Mould Change',
        ],
        'ADJUSTING' => [
            'title' => 'Machine Adjustment in Progress',
            'badge' => 'ADJUSTING',
            'top_border' => 'border-t-sky-600',
            'badge_class' => 'bg-sky-50 text-sky-800 border-sky-300',
            'btn_class' => 'bg-emerald-600 hover:bg-emerald-700 text-white',
            'end_id' => 'endAdjustMachine',
            'end_label' => 'Finish Adjustment',
        ],
        'REPAIRING' => [
            'title' => 'Machine Repair in Progress',
            'badge' => 'REPAIRING',
            'top_border' => 'border-t-rose-600',
            'badge_class' => 'bg-rose-50 text-rose-800 border-rose-300',
            'btn_class' => 'bg-emerald-600 hover:bg-emerald-700 text-white',
            'end_id' => 'endRepairMachine',
            'end_label' => 'Finish Repair',
        ],
        default => [
            'title' => 'Other Downtime in Progress',
            'badge' => 'OTHER DOWNTIME',
            'top_border' => 'border-t-slate-800',
            'badge_class' => 'bg-slate-100 text-slate-800 border-slate-300',
            'btn_class' => 'bg-emerald-600 hover:bg-emerald-700 text-white',
            'end_id' => 'endOtherDowntime',
            'end_label' => 'Finish Downtime',
        ],
    };
    $isCompact = (bool) ($isCollabEmbed ?? false);
@endphp

<div id="operatorPausedView" class="min-h-[calc(100vh-4rem)] bg-slate-100 px-4 py-6">
    <div class="{{ $isCompact ? 'max-w-xl' : 'max-w-6xl' }} mx-auto space-y-5">

        <!-- Zone 1: Status Header (ISA-101 Neutral Surface + Semantic Top Accent) -->
        <div id="machineStatusContainer" class="bg-white border border-slate-200 border-t-4 {{ $stateMeta['top_border'] }} rounded-xl shadow-sm overflow-hidden">
            <div class="p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="space-y-1.5 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider border rounded {{ $stateMeta['badge_class'] }}">
                            {{ $stateMeta['badge'] }}
                        </span>
                        <span class="px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200 rounded">
                            Production Paused
                        </span>
                        @if(!empty($user?->name))
                            <span class="text-xs font-semibold text-slate-500">
                                Machine: <strong class="text-slate-800">{{ $user->name }}</strong>
                            </span>
                        @endif
                        @if(!empty($itemCode))
                            <span class="text-xs font-semibold text-slate-500">
                                Item: <strong class="text-slate-800">{{ $itemCode }}</strong>
                            </span>
                        @endif
                    </div>

                    <h1 class="text-xl font-bold text-slate-900 tracking-tight">{{ $stateMeta['title'] }}</h1>

                    <div class="flex flex-wrap items-center gap-4 pt-1 text-xs text-slate-600">
                        @if(!empty($activeOperatorName))
                            <div class="flex items-center gap-2">
                                @if(!empty($activeOperatorProfile))
                                    <img src="{{ $activeOperatorProfile }}" alt="{{ $activeOperatorName }}" class="w-7 h-7 rounded-full object-cover border border-slate-300">
                                @endif
                                <span>Started by: <strong class="text-slate-900 font-semibold">{{ $activeOperatorName }}</strong></span>
                            </div>
                        @endif
                        @if(!empty($activeDowntimeReason))
                            <span>Reason: <strong class="text-slate-900 font-semibold">{{ $activeDowntimeReason }}</strong></span>
                        @endif
                    </div>
                </div>

                <!-- Prominent Elapsed Timer -->
                <div class="shrink-0 bg-slate-900 text-white rounded-xl px-5 py-3 text-center min-w-[160px]">
                    <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-300">Elapsed Time</span>
                    <span id="activityTimer" class="block font-mono text-2xl font-bold tracking-wider mt-0.5" data-start="{{ $activeStateStartTime }}">00:00:00</span>
                </div>
            </div>

            <!-- Zone 2: Action & Input Panel -->
            @if($isCompact)
                <div class="px-5 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-3">
                    <span class="text-xs text-slate-600">Finish this downtime from the machine's primary screen.</span>
                    <button type="button" onclick="window.location.reload()"
                        class="min-h-[44px] px-4 py-2 bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 text-xs font-semibold rounded-lg transition">
                        Refresh
                    </button>
                </div>
            @else
                <div class="px-5 py-4 bg-slate-50 border-t border-slate-200 space-y-4">
                    @if($activeState === 'MOULD_CHANGE')
                        <div>
                            <label for="mouldRemarks" class="block text-xs font-semibold text-slate-700 mb-1">
                                Mould Change Remarks (Optional)
                            </label>
                            <textarea id="mouldRemarks" rows="2"
                                class="block w-full rounded-lg border-slate-300 shadow-sm focus:ring-slate-500 focus:border-slate-500 text-sm font-normal"
                                placeholder="Enter remarks if any..."></textarea>
                        </div>
                    @elseif($activeState === 'ADJUSTING')
                        <div class="space-y-3">
                            <div>
                                <label for="adjustRemarks" class="block text-xs font-semibold text-slate-700 mb-1">
                                    Adjustment Remarks (Optional)
                                </label>
                                <textarea id="adjustRemarks" rows="2"
                                    class="block w-full rounded-lg border-slate-300 shadow-sm focus:ring-slate-500 focus:border-slate-500 text-sm font-normal"
                                    placeholder="Enter remarks if any..."></textarea>
                            </div>

                            <div class="pt-3 border-t border-slate-200">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <label class="text-xs font-semibold text-slate-700">
                                        Setting / Trial NG Details <span class="font-normal text-slate-500">(optional)</span>
                                    </label>
                                    <button type="button" id="addActiveAdjustNgRow"
                                        class="px-3 py-1.5 bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 text-xs font-semibold rounded-lg transition">
                                        Add NG Row
                                    </button>
                                </div>

                                <div id="activeAdjustNgRowsList" class="space-y-2">
                                    @if(isset($activeAdjust) && $activeAdjust && $activeAdjust->ngDetails && $activeAdjust->ngDetails->count() > 0)
                                        @foreach($activeAdjust->ngDetails as $detail)
                                            <div class="active-adjust-ng-row bg-white border border-slate-200 rounded-lg p-2.5 text-xs space-y-2">
                                                <div class="flex items-center gap-2">
                                                    <select class="active-adjust-ng-type border border-slate-300 rounded-md p-2 flex-1 text-xs focus:ring-slate-500 focus:border-slate-500">
                                                        <option value="">-- Select NG Type --</option>
                                                        @foreach($ngData as $ng)
                                                            <option value="{{ $ng->id }}" {{ $ng->id == $detail->ng_type_id ? 'selected' : '' }}>{{ $ng->ng_type }}</option>
                                                        @endforeach
                                                    </select>
                                                    <input type="number" min="1" value="{{ $detail->ng_quantity }}" placeholder="Qty"
                                                        class="active-adjust-ng-qty border border-slate-300 rounded-md p-2 w-24 text-xs text-right focus:ring-slate-500 focus:border-slate-500">
                                                    <button type="button" class="remove-active-adjust-ng-row px-2 py-1 text-rose-600 hover:bg-rose-50 rounded font-semibold text-xs" title="Remove">
                                                        Remove
                                                    </button>
                                                </div>
                                                <input type="text" value="{{ $detail->ng_remarks }}" placeholder="NG remark (optional)"
                                                    class="active-adjust-ng-remark border border-slate-300 rounded-md p-2 w-full text-xs focus:ring-slate-500 focus:border-slate-500">
                                            </div>
                                        @endforeach
                                    @endif
                                </div>
                            </div>
                        </div>
                    @elseif($activeState === 'REPAIRING')
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="repairProblem" class="block text-xs font-semibold text-slate-700 mb-1">
                                    Problem Description <span class="text-rose-600">*</span>
                                </label>
                                <input type="text" id="repairProblem" value="{{ $activeRepair->problem ?? '' }}"
                                    class="block w-full rounded-lg border-slate-300 shadow-sm focus:ring-slate-500 focus:border-slate-500 text-sm font-normal"
                                    placeholder="Describe the machine issue...">
                            </div>
                            <div>
                                <label for="repairRemarks" class="block text-xs font-semibold text-slate-700 mb-1">
                                    Repair Remarks (Optional)
                                </label>
                                <textarea id="repairRemarks" rows="2"
                                    class="block w-full rounded-lg border-slate-300 shadow-sm focus:ring-slate-500 focus:border-slate-500 text-sm font-normal"
                                    placeholder="Enter repair notes..."></textarea>
                            </div>
                        </div>
                    @elseif($activeState === 'OTHER')
                        <div>
                            <label for="otherRemarks" class="block text-xs font-semibold text-slate-700 mb-1">
                                Remarks (Optional)
                            </label>
                            <textarea id="otherRemarks" rows="2"
                                class="block w-full rounded-lg border-slate-300 shadow-sm focus:ring-slate-500 focus:border-slate-500 text-sm font-normal"
                                placeholder="Enter downtime notes...">{{ $activeOther->remark ?? '' }}</textarea>
                        </div>
                    @endif

                    <!-- Touch-friendly Action Bar -->
                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
                        <p class="text-xs text-slate-500">
                            Production controls are locked until this downtime is finished.
                        </p>
                        <div class="flex items-center gap-2.5">
                            <button type="button" id="reloadButton"
                                class="min-h-[44px] px-4 py-2 bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 text-xs font-semibold rounded-lg transition">
                                Refresh
                            </button>
                            <button type="button" id="{{ $stateMeta['end_id'] }}"
                                class="min-h-[44px] px-6 py-2 {{ $stateMeta['btn_class'] }} text-sm font-semibold rounded-lg shadow-sm transition">
                                {{ $stateMeta['end_label'] }}
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Zone 3: Today's Chronological Downtime Logs -->
        @unless($isCompact)
            @include('dashboards.partials.operator-downtime-logs', ['allowEdit' => true])
        @endunless

    </div>
</div>
