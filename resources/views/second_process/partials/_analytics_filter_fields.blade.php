{{-- Shared filter fields reused by Setup Screen and Full-Screen Slide-Over Drawer --}}
@php
    $currentPreset = $activePreset ?? request('preset', 'this_month');
    $currentPresetVal = $currentPreset === null ? 'all' : $currentPreset;
    $presetItems = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'this_week' => 'This Week',
        'this_month' => 'This Month',
        'last_month' => 'Last Month',
        'all' => 'All Dates',
    ];
    $presetActiveClass = 'bg-blue-600 text-white border-blue-600 shadow-sm';
    $presetInactiveClass = 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100';
@endphp

<input type="hidden" name="preset" id="analytics-preset-input" value="{{ $currentPresetVal }}">
<input type="hidden" name="ng_category" value="{{ $selectedNgCategory ?? request('ng_category') }}">

<div class="space-y-4">
    {{-- Quick Date Range Pills --}}
    <div class="space-y-2">
        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wide">Date Range</label>
        <div class="flex flex-wrap gap-1.5">
            @foreach($presetItems as $presetKey => $presetLabel)
                <button type="button"
                    data-preset="{{ $presetKey }}"
                    onclick="selectAnalyticsPreset('{{ $presetKey }}')"
                    class="px-3 py-1.5 text-xs rounded-lg font-semibold transition border {{ $currentPresetVal === $presetKey ? $presetActiveClass : $presetInactiveClass }}">
                    {{ $presetLabel }}
                </button>
            @endforeach
            <button type="button"
                data-preset="custom"
                onclick="selectAnalyticsPreset('custom')"
                class="px-3 py-1.5 text-xs rounded-lg font-semibold transition border {{ $currentPresetVal === 'custom' ? $presetActiveClass : $presetInactiveClass }}">
                Custom Range
            </button>
        </div>

        {{-- Custom Date Range Inputs (explicit Apply submit; no @change auto-submit) --}}
        <div id="analytics-custom-dates" class="pt-2 {{ $currentPresetVal === 'custom' ? 'flex' : 'hidden' }} flex-col sm:flex-row sm:items-center gap-2">
            <div class="flex-1">
                <label for="analytics-date-from" class="block text-[11px] font-medium text-slate-500 mb-1">From Date</label>
                <input type="date" name="date_from" id="analytics-date-from"
                    value="{{ $currentPresetVal === 'custom' ? ($dateFrom ?? request('date_from', '')) : '' }}"
                    class="w-full px-3 py-1.5 border border-slate-300 bg-white rounded-lg text-xs text-slate-800 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <span class="hidden sm:inline text-slate-400 pt-5">-</span>
            <div class="flex-1">
                <label for="analytics-date-to" class="block text-[11px] font-medium text-slate-500 mb-1">To Date</label>
                <input type="date" name="date_to" id="analytics-date-to"
                    value="{{ $currentPresetVal === 'custom' ? ($dateTo ?? request('date_to', '')) : '' }}"
                    class="w-full px-3 py-1.5 border border-slate-300 bg-white rounded-lg text-xs text-slate-800 focus:ring-blue-500 focus:border-blue-500">
            </div>
        </div>
    </div>

    {{-- Filter Dropdowns --}}
    <div class="grid grid-cols-1 {{ ($layout ?? 'grid') === 'drawer' ? 'sm:grid-cols-2' : 'sm:grid-cols-2 lg:grid-cols-4' }} gap-3 pt-2 border-t border-slate-100">
        {{-- Line Group --}}
        <div>
            <label for="filter-line-group" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">Line Group</label>
            <select id="filter-line-group" name="line_group" class="w-full border-slate-300 rounded-lg text-xs focus:ring-blue-500 focus:border-blue-500 py-2 bg-white">
                <option value="">All Line Groups</option>
                @foreach($lineGroups as $lg)
                    <option value="{{ $lg }}" {{ ($selectedLineGroup ?? request('line_group')) === $lg ? 'selected' : '' }}>{{ $lg }}</option>
                @endforeach
            </select>
        </div>

        {{-- Unit / Line --}}
        <div>
            <label for="filter-unit-line" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">Unit / Line</label>
            <select id="filter-unit-line" name="unit_line" class="w-full border-slate-300 rounded-lg text-xs focus:ring-blue-500 focus:border-blue-500 py-2 bg-white">
                <option value="">All Lines</option>
                @foreach($lines as $l)
                    <option value="{{ $l }}" {{ request('unit_line') == $l ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>

        {{-- Shift --}}
        <div>
            <label for="filter-shift" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">Shift</label>
            <select id="filter-shift" name="shift" class="w-full border-slate-300 rounded-lg text-xs focus:ring-blue-500 focus:border-blue-500 py-2 bg-white">
                <option value="">All Shifts</option>
                <option value="1" {{ request('shift') == '1' ? 'selected' : '' }}>Shift 1</option>
                <option value="2" {{ request('shift') == '2' ? 'selected' : '' }}>Shift 2</option>
                <option value="3" {{ request('shift') == '3' ? 'selected' : '' }}>Shift 3</option>
            </select>
        </div>

        {{-- Process --}}
        <div>
            <label for="filter-process-prod" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">Process</label>
            <select id="filter-process-prod" name="process_prod" class="w-full border-slate-300 rounded-lg text-xs focus:ring-blue-500 focus:border-blue-500 py-2 bg-white">
                <option value="">All Processes</option>
                @foreach($processes as $p)
                    <option value="{{ $p }}" {{ request('process_prod') == $p ? 'selected' : '' }}>{{ $p }}</option>
                @endforeach
            </select>
        </div>

        {{-- Customer --}}
        <div>
            <label for="filter-customer" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">Customer</label>
            <select id="filter-customer" name="customer" class="w-full border-slate-300 rounded-lg text-xs focus:ring-blue-500 focus:border-blue-500 py-2 bg-white">
                <option value="">All Customers</option>
                @foreach($customers as $c)
                    <option value="{{ $c }}" {{ request('customer') == $c ? 'selected' : '' }}>{{ $c }}</option>
                @endforeach
            </select>
        </div>

        {{-- Sector / Industry --}}
        <div>
            <label for="filter-industry" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">Industry</label>
            <select id="filter-industry" name="industry" class="w-full border-slate-300 rounded-lg text-xs focus:ring-blue-500 focus:border-blue-500 py-2 bg-white">
                <option value="">All Industries</option>
                @foreach($industries as $key => $label)
                    <option value="{{ $key }}" {{ ($selectedIndustry ?? request('industry')) == $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        {{-- Status --}}
        <div>
            <label for="filter-status" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">Status</label>
            <select id="filter-status" name="status" class="w-full border-slate-300 rounded-lg text-xs focus:ring-blue-500 focus:border-blue-500 py-2 bg-white">
                <option value="">All Statuses</option>
                @foreach(['draft', 'submitted', 'pqc_approved', 'leader_approved', 'acknowledged'] as $s)
                    <option value="{{ $s }}" {{ request('status') == $s ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $s)) }}</option>
                @endforeach
            </select>
        </div>

        {{-- WIP Balance --}}
        <div>
            <label for="filter-sisa" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">WIP Balance</label>
            <select id="filter-sisa" name="sisa_filter" class="w-full border-slate-300 rounded-lg text-xs focus:ring-blue-500 focus:border-blue-500 py-2 bg-white">
                <option value="">All Balances</option>
                <option value="open" {{ request('sisa_filter') === 'open' ? 'selected' : '' }}>Open Remainder</option>
                <option value="reconciled" {{ request('sisa_filter') === 'reconciled' ? 'selected' : '' }}>Reconciled</option>
                <option value="has_sisa" {{ request('sisa_filter') === 'has_sisa' ? 'selected' : '' }}>Has Remainder (&gt; 0)</option>
                <option value="ideal" {{ request('sisa_filter') === 'ideal' ? 'selected' : '' }}>Balanced (= 0)</option>
                <option value="deficit" {{ request('sisa_filter') === 'deficit' ? 'selected' : '' }}>Deficit (&lt; 0)</option>
            </select>
        </div>
    </div>
</div>
