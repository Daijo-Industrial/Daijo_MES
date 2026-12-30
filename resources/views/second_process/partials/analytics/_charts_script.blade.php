{{-- Centralized industrial Chart.js palette + lazy-init tab registry --}}
<script>
    function showAnalyticsLoadingState() {
        const overlay = document.getElementById('analytics-loading-overlay');
        if (overlay) overlay.classList.remove('hidden');
        const btn = document.getElementById('analytics-submit-btn');
        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-75', 'cursor-not-allowed');
        }
    }

    function selectAnalyticsPreset(preset) {
        const presetInput = document.getElementById('analytics-preset-input');
        const customDates = document.getElementById('analytics-custom-dates');
        const fromInput = document.getElementById('analytics-date-from');
        const toInput = document.getElementById('analytics-date-to');

        if (presetInput) presetInput.value = preset;

        const activeClasses = ['bg-blue-600', 'text-white', 'border-blue-600', 'shadow-sm'];
        const inactiveClasses = ['bg-slate-50', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-100'];

        document.querySelectorAll('[data-preset]').forEach((btn) => {
            const isActive = btn.getAttribute('data-preset') === preset;
            btn.classList.remove(...(isActive ? inactiveClasses : activeClasses));
            btn.classList.add(...(isActive ? activeClasses : inactiveClasses));
        });

        if (customDates) {
            if (preset === 'custom') {
                customDates.classList.remove('hidden');
                customDates.classList.add('flex');
                if (fromInput && !fromInput.value) fromInput.focus();
            } else {
                customDates.classList.add('hidden');
                customDates.classList.remove('flex');
                if (fromInput) fromInput.value = '';
                if (toInput) toInput.value = '';
            }
        }
    }

    (function () {
        const PALETTE = {
            slateDark: '#334155',
            slate: '#64748b',
            slateLight: '#94a3b8',
            emerald: '#059669',
            rose: '#e11d48',
            roseSoft: 'rgba(225, 29, 72, 0.08)',
            amber: '#d97706',
        };

        const DATA = {
            dailyTrend: @json($dailyTrend),
            byLineGroup: @json($byLineGroup),
            byLine: @json($byLine),
            topNg: @json($topNg),
            paretoByCategory: @json($paretoByCategory),
            byShift: @json($byShift),
            downtime: @json($downtime),
            targetNgRate: {{ $targetNgRate }},
        };

        const registry = {};

        function makeChart(id, config) {
            if (registry[id] || typeof window.Chart === 'undefined') return;
            const canvas = document.getElementById(id);
            if (!canvas) return;
            registry[id] = new window.Chart(canvas, config);
        }

        function initOverviewCharts() {
            makeChart('chartDailyTrend', {
                type: 'bar',
                data: {
                    labels: DATA.dailyTrend.labels,
                    datasets: [
                        { label: 'OK Qty', data: DATA.dailyTrend.ok, backgroundColor: PALETTE.emerald, borderRadius: 2 },
                        { label: 'NG Qty', data: DATA.dailyTrend.ng, backgroundColor: PALETTE.rose, borderRadius: 2 },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } },
                    plugins: { legend: { position: 'top', align: 'end' } },
                },
            });

            makeChart('chartDailyNgRate', {
                type: 'line',
                data: {
                    labels: DATA.dailyTrend.labels,
                    datasets: [
                        {
                            label: 'NG Rate (%)',
                            data: DATA.dailyTrend.ng_rate,
                            borderColor: PALETTE.rose,
                            backgroundColor: PALETTE.roseSoft,
                            fill: true,
                            tension: 0.25,
                            pointRadius: 3,
                            pointBackgroundColor: PALETTE.rose,
                        },
                        {
                            label: 'Target (' + DATA.targetNgRate + '%)',
                            data: new Array(DATA.dailyTrend.labels.length).fill(DATA.targetNgRate),
                            borderColor: PALETTE.amber,
                            borderDash: [5, 5],
                            pointRadius: 0,
                            fill: false,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, ticks: { callback: (v) => v + '%' } } },
                    plugins: { legend: { position: 'top', align: 'end' } },
                },
            });

            makeChart('chartByLineGroup', {
                type: 'bar',
                data: {
                    labels: DATA.byLineGroup.labels.length ? DATA.byLineGroup.labels : ['No Data'],
                    datasets: [
                        {
                            type: 'line',
                            label: 'NG Rate (%)',
                            data: DATA.byLineGroup.ng_rate.length ? DATA.byLineGroup.ng_rate : [0],
                            borderColor: PALETTE.amber,
                            backgroundColor: 'transparent',
                            yAxisID: 'y1',
                            tension: 0.2,
                            pointRadius: 4,
                            pointBackgroundColor: PALETTE.amber,
                            order: 0,
                        },
                        {
                            type: 'bar',
                            label: 'OK Qty',
                            data: DATA.byLineGroup.ok.length ? DATA.byLineGroup.ok : [0],
                            backgroundColor: PALETTE.emerald,
                            borderRadius: 2,
                            stack: 'lineGroupQty',
                            yAxisID: 'y',
                            order: 1,
                        },
                        {
                            type: 'bar',
                            label: 'NG Qty',
                            data: DATA.byLineGroup.ng.length ? DATA.byLineGroup.ng : [0],
                            backgroundColor: PALETTE.rose,
                            borderRadius: 2,
                            stack: 'lineGroupQty',
                            yAxisID: 'y',
                            order: 1,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { stacked: true },
                        y: { type: 'linear', position: 'left', stacked: true, beginAtZero: true },
                        y1: {
                            type: 'linear',
                            position: 'right',
                            beginAtZero: true,
                            grid: { drawOnChartArea: false },
                            ticks: { callback: (v) => v + '%' },
                        },
                    },
                    plugins: { legend: { position: 'top', align: 'end' } },
                },
            });

            makeChart('chartByLine', {
                type: 'bar',
                data: {
                    labels: DATA.byLine.labels,
                    datasets: [
                        { label: 'OK Qty', data: DATA.byLine.ok, backgroundColor: PALETTE.emerald, borderRadius: 2 },
                        { label: 'NG Qty', data: DATA.byLine.ng, backgroundColor: PALETTE.rose, borderRadius: 2 },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } },
                    plugins: { legend: { position: 'top', align: 'end' } },
                },
            });

            makeChart('chartByShift', {
                type: 'bar',
                data: {
                    labels: DATA.byShift.labels.length ? DATA.byShift.labels : ['Shift 1', 'Shift 2'],
                    datasets: [
                        { label: 'OK Qty', data: DATA.byShift.ok.length ? DATA.byShift.ok : [0, 0], backgroundColor: PALETTE.emerald, borderRadius: 2 },
                        { label: 'NG Qty', data: DATA.byShift.ng.length ? DATA.byShift.ng : [0, 0], backgroundColor: PALETTE.rose, borderRadius: 2 },
                    ],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { x: { stacked: true, beginAtZero: true }, y: { stacked: true } },
                    plugins: { legend: { position: 'top', align: 'end' } },
                },
            });
        }

        function initQualityCharts() {
            makeChart('chartTopNg', {
                type: 'bar',
                data: {
                    labels: DATA.topNg.labels.length ? DATA.topNg.labels : ['No Defects'],
                    datasets: [
                        {
                            type: 'line',
                            label: 'Cumulative %',
                            data: DATA.topNg.cumulative_pct.length ? DATA.topNg.cumulative_pct : [0],
                            borderColor: PALETTE.amber,
                            backgroundColor: 'transparent',
                            yAxisID: 'y1',
                            tension: 0.2,
                            pointRadius: 3,
                            pointBackgroundColor: PALETTE.amber,
                            order: 0,
                        },
                        {
                            type: 'bar',
                            label: 'Defect Qty',
                            data: DATA.topNg.values.length ? DATA.topNg.values : [0],
                            backgroundColor: PALETTE.slateDark,
                            borderRadius: 2,
                            yAxisID: 'y',
                            order: 1,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { type: 'linear', position: 'left', beginAtZero: true },
                        y1: {
                            type: 'linear',
                            position: 'right',
                            beginAtZero: true,
                            max: 100,
                            grid: { drawOnChartArea: false },
                            ticks: { callback: (v) => v + '%' },
                        },
                    },
                    plugins: { legend: { position: 'top', align: 'end' } },
                },
            });
        }

        function initDowntimeCharts() {
            makeChart('chartDowntime', {
                type: 'bar',
                data: {
                    labels: DATA.downtime.labels.length ? DATA.downtime.labels : ['No Downtime'],
                    datasets: [
                        {
                            label: 'Minutes',
                            data: DATA.downtime.minutes.length ? DATA.downtime.minutes : [0],
                            backgroundColor: PALETTE.slate,
                            borderRadius: 2,
                        },
                    ],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { x: { beginAtZero: true } },
                    plugins: { legend: { display: false } },
                },
            });
        }

        window.selectNgCategory = function (category) {
            const key = category || '';
            const slice = DATA.paretoByCategory[key] || { labels: [], values: [], cumulative_pct: [] };

            // Update pill button classes deterministically
            const activeClasses = ['bg-slate-800', 'text-white', 'border-slate-800'];
            const inactiveClasses = ['bg-slate-50', 'hover:bg-slate-100', 'text-slate-700', 'border-slate-200'];
            document.querySelectorAll('[data-ng-category]').forEach((btn) => {
                const isActive = (btn.getAttribute('data-ng-category') || '') === key;
                btn.classList.remove(...(isActive ? inactiveClasses : activeClasses));
                btn.classList.add(...(isActive ? activeClasses : inactiveClasses));
            });

            // Sync hidden ng_category input so drawer filter submits stay consistent
            const catInput = document.querySelector('#analytics-filter-form input[name="ng_category"]');
            if (catInput) catInput.value = key;

            // Update subtitle text
            const subtitle = document.getElementById('pareto-category-subtitle');
            if (subtitle) {
                subtitle.textContent = key ? 'Filtered by category: ' + key : 'All defect categories combined';
            }

            // Swap Pareto chart datasets in place (no reload, no tab reset)
            const chart = registry['chartTopNg'];
            if (chart) {
                chart.data.labels = slice.labels.length ? slice.labels : ['No Defects'];
                chart.data.datasets[0].data = slice.cumulative_pct.length ? slice.cumulative_pct : [0];
                chart.data.datasets[1].data = slice.values.length ? slice.values : [0];
                chart.update();
            }
        };

        window.ensureAnalyticsTabCharts = function (tab) {
            if (tab === 'overview') initOverviewCharts();
            if (tab === 'quality') initQualityCharts();
            if (tab === 'downtime') initDowntimeCharts();
            requestAnimationFrame(() => {
                Object.values(registry).forEach((chart) => {
                    if (chart && typeof chart.resize === 'function') chart.resize();
                });
            });
        };

        document.addEventListener('DOMContentLoaded', function () {
            const initialTab = @json(!empty($selectedNgCategory) ? 'quality' : 'overview');
            window.ensureAnalyticsTabCharts(initialTab);
        });

        window.addEventListener('beforeprint', function () {
            initOverviewCharts();
            initQualityCharts();
            initDowntimeCharts();
            Object.values(registry).forEach((chart) => {
                if (chart && typeof chart.resize === 'function') chart.resize();
            });
        });
    })();
</script>
