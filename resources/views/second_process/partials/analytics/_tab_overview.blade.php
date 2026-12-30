{{-- Tab 1: Overview — Daily Trends, Line Group Rollup, Line & Shift Comparison --}}
<div class="space-y-5">
    {{-- Row 1: Daily Volume & Daily NG Rate --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm break-inside-avoid">
            <h3 class="text-sm font-bold text-slate-800 mb-4">Daily Output (OK vs NG)</h3>
            <div class="relative h-64">
                <canvas id="chartDailyTrend"></canvas>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm break-inside-avoid">
            <div class="flex items-baseline justify-between gap-2 mb-4">
                <h3 class="text-sm font-bold text-slate-800">Daily NG Rate (%)</h3>
                <span class="text-xs text-slate-500 tabular-nums">Target limit {{ $targetNgRate }}%</span>
            </div>
            <div class="relative h-64">
                <canvas id="chartDailyNgRate"></canvas>
            </div>
        </div>
    </div>

    {{-- Row 2: Line Group Macro View --}}
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm break-inside-avoid">
        <div class="flex flex-col sm:flex-row sm:items-baseline sm:justify-between gap-1 mb-4">
            <h3 class="text-sm font-bold text-slate-800">Output &amp; Quality by Line Group</h3>
            <span class="text-xs text-slate-500">Painting, Buffing, Packing, Assembly, Amplas</span>
        </div>
        <div class="relative h-64">
            <canvas id="chartByLineGroup"></canvas>
        </div>
    </div>

    {{-- Row 3: Output by Line & Shift Breakdown --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 bg-white p-5 rounded-xl border border-slate-200 shadow-sm break-inside-avoid">
            <h3 class="text-sm font-bold text-slate-800 mb-4">Output &amp; Quality by Line</h3>
            <div class="relative h-64">
                <canvas id="chartByLine"></canvas>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm break-inside-avoid">
            <h3 class="text-sm font-bold text-slate-800 mb-4">Output by Shift</h3>
            <div class="relative h-64">
                <canvas id="chartByShift"></canvas>
            </div>
        </div>
    </div>
</div>
