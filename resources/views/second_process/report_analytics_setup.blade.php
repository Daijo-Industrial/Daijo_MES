<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="font-bold text-2xl text-slate-800 leading-tight">
                    {{ __('Second Process Analytics') }}
                </h2>
                <p class="text-xs text-slate-500 mt-1">
                    Select filters to generate the full-screen analytics report
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('second-process-reports.index') }}" class="bg-slate-200 hover:bg-slate-300 text-slate-800 font-semibold py-2 px-3.5 rounded-lg text-xs transition inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    <span>Reports List</span>
                </a>
                <a href="{{ route('second-process.dashboard') }}" class="bg-slate-700 hover:bg-slate-800 text-white font-semibold py-2 px-3.5 rounded-lg text-xs transition inline-flex items-center gap-1.5">
                    <span>Floor Live Dashboard</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <form id="analytics-setup-form" method="GET" action="{{ route('second-process.report-analytics') }}"
                class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/70">
                    <h3 class="text-sm font-bold text-slate-800">Report Filters</h3>
                </div>

                <div class="p-6">
                    @include('second_process.partials._analytics_filter_fields', ['layout' => 'grid'])
                </div>

                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <a href="{{ route('second-process.report-analytics') }}"
                        class="text-xs font-semibold text-slate-600 hover:text-slate-900 px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 transition text-center">
                        Reset
                    </a>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm px-6 py-2.5 rounded-lg shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                        <span>View Report</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function selectAnalyticsPreset(preset) {
            const presetInput = document.getElementById('analytics-preset-input');
            const customDates = document.getElementById('analytics-custom-dates');
            const fromInput = document.getElementById('analytics-date-from');
            const toInput = document.getElementById('analytics-date-to');

            if (presetInput) {
                presetInput.value = preset;
            }

            const activeClasses = ['bg-blue-600', 'text-white', 'border-blue-600', 'shadow-sm'];
            const inactiveClasses = ['bg-slate-50', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-100'];

            document.querySelectorAll('[data-preset]').forEach((btn) => {
                const isActive = btn.getAttribute('data-preset') === preset;
                if (isActive) {
                    btn.classList.remove(...inactiveClasses);
                    btn.classList.add(...activeClasses);
                } else {
                    btn.classList.remove(...activeClasses);
                    btn.classList.add(...inactiveClasses);
                }
            });

            if (customDates) {
                if (preset === 'custom') {
                    customDates.classList.remove('hidden');
                    customDates.classList.add('flex');
                    if (fromInput && !fromInput.value) {
                        fromInput.focus();
                    }
                } else {
                    customDates.classList.add('hidden');
                    customDates.classList.remove('flex');
                    if (fromInput) fromInput.value = '';
                    if (toInput) toInput.value = '';
                }
            }
        }
    </script>
</x-app-layout>
