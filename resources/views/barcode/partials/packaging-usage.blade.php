<div class="space-y-1">
    <div class="font-semibold tabular-nums text-slate-900"
        x-text="{{ $box }}.usage_count + ({{ $box }}.usage_limit == null ? ' kali' : ' / ' + {{ $box }}.usage_limit + ' kali')"></div>
    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
        :class="{
            'bg-red-100 text-red-800': {{ $box }}.usage_status === 'over',
            'bg-amber-100 text-amber-800': {{ $box }}.usage_status === 'at_limit',
            'bg-emerald-100 text-emerald-800': {{ $box }}.usage_status === 'within_limit',
            'bg-slate-100 text-slate-700': {{ $box }}.usage_status === 'unset',
        }" x-text="usageLabels[{{ $box }}.usage_status]"></span>
</div>
