@php
    $hourlyCount = count($data['hourly_remarks'] ?? []);
    $scheduleCount = count($data['daily_item_code'] ?? []);
    $downtimeCount = count($combinedMouldAdjustLogs) + count($filteredRepairLogs) + count($filteredOtherLogs ?? []);
    $ipqcCount = count($data['ipqc_reports'] ?? []);
@endphp

<!-- Desktop Left-Column Sticky TOC Rail (2 Columns) -->
<aside aria-label="On this page" class="hidden xl:block xl:col-span-2 sticky top-4 space-y-5">
    <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm space-y-4">
        <div>
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2.5">On This Page</div>
            <nav aria-label="Report sections" class="border-l border-slate-200 space-y-0.5">
                <a href="#section-summary"
                   @click.prevent="jumpTo('section-summary')"
                   :class="activeSection === 'section-summary' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                   class="-ml-px border-l-2 pl-3 py-1.5 flex items-center justify-between gap-2 text-xs transition">
                    <span class="truncate">Summary &amp; Charts</span>
                </a>
                <a href="#section-production"
                   @click.prevent="jumpTo('section-production')"
                   :class="activeSection === 'section-production' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                   class="-ml-px border-l-2 pl-3 py-1.5 flex items-center justify-between gap-2 text-xs transition">
                    <span class="truncate">01 Hourly Log</span>
                    <span class="font-mono text-[11px] text-slate-400 shrink-0">{{ $hourlyCount }}</span>
                </a>
                <a href="#section-schedule"
                   @click.prevent="jumpTo('section-schedule')"
                   :class="activeSection === 'section-schedule' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                   class="-ml-px border-l-2 pl-3 py-1.5 flex items-center justify-between gap-2 text-xs transition">
                    <span class="truncate">02 Schedule</span>
                    <span class="font-mono text-[11px] text-slate-400 shrink-0">{{ $scheduleCount }}</span>
                </a>
                <a href="#section-downtime"
                   @click.prevent="jumpTo('section-downtime')"
                   :class="activeSection === 'section-downtime' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                   class="-ml-px border-l-2 pl-3 py-1.5 flex items-center justify-between gap-2 text-xs transition">
                    <span class="truncate">03 Downtime</span>
                    <span class="font-mono text-[11px] text-slate-400 shrink-0">{{ $downtimeCount }}</span>
                </a>
                <a href="#section-ipqc"
                   @click.prevent="jumpTo('section-ipqc')"
                   :class="activeSection === 'section-ipqc' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                   class="-ml-px border-l-2 pl-3 py-1.5 flex items-center justify-between gap-2 text-xs transition">
                    <span class="truncate">04 IPQC</span>
                    <span class="font-mono text-[11px] text-slate-400 shrink-0">{{ $ipqcCount }}</span>
                </a>
            </nav>
        </div>

        <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
            <span class="font-mono font-semibold text-slate-500 truncate">{{ $machineName }}</span>
            <a href="#report-top"
               @click.prevent="scrollToTop()"
               class="text-slate-600 hover:text-slate-900 font-semibold transition shrink-0">
                Back to top
            </a>
        </div>
    </div>
</aside>
