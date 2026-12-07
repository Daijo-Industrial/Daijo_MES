<script>
    window.showDashboardLoading = function () {
        const overlay = document.getElementById('dashboardLoadingOverlay');
        if (overlay) {
            overlay.classList.remove('hidden');
            overlay.classList.add('flex');
        }
    };

    window.hideDashboardLoading = function () {
        const overlay = document.getElementById('dashboardLoadingOverlay');
        if (overlay) {
            overlay.classList.add('hidden');
            overlay.classList.remove('flex');
        }
    };

    window.addEventListener('pageshow', function () {
        window.hideDashboardLoading();
    });

    window.stepFilterFlow = function (machines, initialDate, today, dashboardUrl, schedulesUrl, machinePlants, initialPlant) {
        return {
            machines: machines || [],
            machinePlants: machinePlants || {},
            selectedPlant: initialPlant || 'ALL',
            search: '',
            selectedMachine: '',
            selectedDate: initialDate || today,
            today: today,
            step: 1,
            dropdownOpen: false,
            highlightedIndex: 0,
            showSchedules: false,
            loadingSchedules: false,
            schedulesByMachine: {},
            get plantFilteredMachines() {
                if (!this.selectedPlant || this.selectedPlant === 'ALL') return this.machines;
                return this.machines.filter(m => this.machinePlants[m] === this.selectedPlant);
            },
            get filtered() {
                const q = this.search.trim().toLowerCase();
                if (!q) return this.plantFilteredMachines;
                return this.plantFilteredMachines.filter(m => m.toLowerCase().includes(q));
            },
            setPlant(plant) {
                this.selectedPlant = plant || 'ALL';
                this.highlightedIndex = 0;
                if (this.selectedMachine && this.selectedPlant !== 'ALL' && this.machinePlants[this.selectedMachine] !== this.selectedPlant) {
                    this.selectedMachine = '';
                    this.search = '';
                    this.step = 1;
                }
            },
            get machineSchedules() {
                return this.schedulesByMachine[this.selectedMachine] || [];
            },
            pickMachine(machine) {
                this.selectedMachine = machine;
                this.search = machine;
                this.dropdownOpen = false;
                this.showSchedules = false;
                this.step = 2;
            },
            backToMachine() {
                this.step = 1;
                this.showSchedules = false;
                this.dropdownOpen = true;
                this.$nextTick(() => {
                    const el = document.getElementById('step_machine_search');
                    if (el) el.focus();
                });
            },
            async toggleSchedules() {
                this.showSchedules = !this.showSchedules;
                if (!this.showSchedules || !this.selectedMachine || !schedulesUrl) return;
                if (Object.prototype.hasOwnProperty.call(this.schedulesByMachine, this.selectedMachine)) return;

                this.loadingSchedules = true;
                try {
                    const res = await fetch(`${schedulesUrl}?machine_name=${encodeURIComponent(this.selectedMachine)}`);
                    const rows = await res.json();
                    this.schedulesByMachine[this.selectedMachine] = Array.isArray(rows) ? rows : [];
                } catch (e) {
                    this.schedulesByMachine[this.selectedMachine] = [];
                } finally {
                    this.loadingSchedules = false;
                }
            },
            selectDateAndGo(dateVal) {
                if (!this.selectedMachine || !dateVal) return;
                window.showDashboardLoading();
                const url = new URL(dashboardUrl, window.location.origin);
                url.searchParams.set('machine_name', this.selectedMachine);
                url.searchParams.set('date', dateVal);
                if (this.selectedPlant && this.selectedPlant !== 'ALL') {
                    url.searchParams.set('plant', this.selectedPlant);
                }
                window.location.href = url.toString();
            },
            moveDown() {
                if (!this.dropdownOpen) {
                    this.dropdownOpen = true;
                    return;
                }
                if (this.highlightedIndex < this.filtered.length - 1) {
                    this.highlightedIndex++;
                }
            },
            moveUp() {
                if (this.highlightedIndex > 0) {
                    this.highlightedIndex--;
                }
            }
        };
    };

    window.machineSwitcher = function (machines, currentMachine, selectedDate, dashboardUrl) {
        return {
            machines: machines || [],
            currentMachine: currentMachine || '',
            selectedDate: selectedDate || '',
            search: '',
            dropdownOpen: true,
            highlightedIndex: 0,
            get filtered() {
                const q = this.search.trim().toLowerCase();
                if (!q) return this.machines;
                return this.machines.filter(m => m.toLowerCase().includes(q));
            },
            pickMachine(machine) {
                if (!machine) return;
                this.dropdownOpen = false;
                window.showDashboardLoading();
                const url = new URL(dashboardUrl, window.location.origin);
                url.searchParams.set('machine_name', machine);
                if (this.selectedDate) {
                    url.searchParams.set('date', this.selectedDate);
                }
                window.location.href = url.toString();
            },
            moveDown() {
                if (!this.dropdownOpen) {
                    this.dropdownOpen = true;
                    return;
                }
                if (this.highlightedIndex < this.filtered.length - 1) {
                    this.highlightedIndex++;
                }
            },
            moveUp() {
                if (this.highlightedIndex > 0) {
                    this.highlightedIndex--;
                }
            }
        };
    };

    window.itemCodeLookup = function (searchUrl, machinesUrl, dashboardUrl) {
        return {
            query: '',
            suggestions: [],
            dropdownOpen: false,
            loadingSuggestions: false,
            selectedItem: '',
            machineRuns: [],
            loadingMachines: false,
            async fetchSuggestions() {
                const q = this.query.trim();
                if (!q) {
                    this.suggestions = [];
                    this.dropdownOpen = false;
                    return;
                }
                this.loadingSuggestions = true;
                this.dropdownOpen = true;
                try {
                    const res = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`);
                    this.suggestions = await res.json();
                } catch (e) {
                    this.suggestions = [];
                } finally {
                    this.loadingSuggestions = false;
                }
            },
            async selectItem(code) {
                this.selectedItem = code;
                this.query = code;
                this.dropdownOpen = false;
                this.loadingMachines = true;
                try {
                    const res = await fetch(`${machinesUrl}?item_code=${encodeURIComponent(code)}`);
                    this.machineRuns = await res.json();
                } catch (e) {
                    this.machineRuns = [];
                } finally {
                    this.loadingMachines = false;
                }
            },
            clear() {
                this.query = '';
                this.suggestions = [];
                this.dropdownOpen = false;
                this.selectedItem = '';
                this.machineRuns = [];
            },
            buildUrl(machine, date) {
                const url = new URL(dashboardUrl, window.location.origin);
                url.searchParams.set('machine_name', machine);
                url.searchParams.set('date', date);
                return url.toString();
            }
        };
    };

    function escapeHtml(val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function showNgDetails(ngDetails) {
        const container = document.getElementById('ngDetailList');
        let html = '';

        if (!ngDetails || ngDetails.length === 0) {
            html = `<p class="text-slate-500 text-sm">No NG recorded.</p>`;
        } else {
            ngDetails.forEach(ng => {
                html += `
                    <div class="border border-slate-200 p-2.5 rounded bg-slate-50">
                        <div class="font-semibold text-sm text-slate-800">${escapeHtml(ng.ng_type)}</div>
                        <div class="text-xs text-slate-700 mt-0.5">Qty: ${escapeHtml(ng.ng_quantity)}</div>
                        <div class="text-xs text-slate-500">${escapeHtml(ng.ng_remarks ?? '')}</div>
                    </div>
                `;
            });
        }

        if (container) container.innerHTML = html;
        const modal = document.getElementById('ngDetailModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeNgDetailModal() {
        const modal = document.getElementById('ngDetailModal');
        if (modal) {
            modal.classList.remove('flex');
            modal.classList.add('hidden');
        }
    }

    function openMasterMaintChecklistModal(machineId, machineName, selectedDate) {
        const modal = document.getElementById('masterMaintChecklistModal');
        const machineNameEl = document.getElementById('masterMaintMachineName');
        const displayDateEl = document.getElementById('masterMaintDisplayDate');
        const bodyEl = document.getElementById('masterMaintModalBody');

        if (!modal || !bodyEl) return;
        if (machineNameEl) machineNameEl.textContent = machineName;
        if (displayDateEl) displayDateEl.textContent = selectedDate;
        modal.classList.remove('hidden');

        bodyEl.innerHTML = `
            <div class="py-12 text-center text-slate-400 font-semibold text-xs flex flex-col items-center gap-2">
                <svg class="animate-spin h-6 w-6 text-slate-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                <span>Mengambil data checklist Predictive Maintenance...</span>
            </div>
        `;

        fetch(`/maintenance-checklist/today/${machineId}?date=${encodeURIComponent(selectedDate)}`)
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    bodyEl.innerHTML = `<div class="p-4 text-rose-600 text-xs font-bold text-center">Gagal memuat data checklist.</div>`;
                    return;
                }

                if (displayDateEl) displayDateEl.textContent = data.display_date;

                if (!data.is_filled || !data.header) {
                    bodyEl.innerHTML = `
                        <div class="py-10 px-6 text-center bg-amber-50 rounded-lg border border-amber-200 space-y-2">
                            <h4 class="text-sm font-bold text-amber-800 uppercase">Belum Ada Data Checklist</h4>
                            <p class="text-xs text-amber-700 font-medium max-w-md mx-auto">
                                Checklist Predictive Maintenance untuk mesin <span class="font-bold text-amber-900">${escapeHtml(machineName)}</span> pada tanggal <span class="font-bold text-amber-900">${escapeHtml(data.display_date)}</span> belum diisi oleh tim Maintenance.
                            </p>
                        </div>
                    `;
                    return;
                }

                const header = data.header;
                const detailsMap = {};
                if (header.details) {
                    header.details.forEach(d => { detailsMap[d.item_id] = d; });
                }

                let html = `
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-slate-50 p-4 rounded-lg border border-slate-200 mb-4">
                        <div>
                            <span class="text-[10px] font-semibold uppercase text-slate-400 block mb-0.5">Prepared BY (PIC Maintenance)</span>
                            <span class="font-bold text-slate-900 uppercase text-sm block">${escapeHtml(header.prepared_by || '-')}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-semibold uppercase text-slate-400 block mb-0.5">Approved BY (Atasan)</span>
                            <span class="font-bold text-slate-800 uppercase text-sm block">${escapeHtml(header.approved_by || '-')}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-semibold uppercase text-slate-400 block mb-0.5">Jam Pengecekan</span>
                            <span class="font-bold text-slate-800 text-sm block">${escapeHtml(header.check_time || '-')}</span>
                        </div>
                    </div>
                `;

                const periods = ['Daily', 'Weekly', 'Two weeks'];
                const periodBadges = {
                    'Daily': 'bg-blue-100 text-blue-800 border-blue-200',
                    'Weekly': 'bg-slate-200 text-slate-800 border-slate-300',
                    'Two weeks': 'bg-amber-100 text-amber-800 border-amber-200',
                };

                periods.forEach(p => {
                    const groupItems = data.items.filter(i => i.period === p);
                    if (groupItems.length === 0) return;

                    html += `
                        <div class="border border-slate-200 rounded-lg overflow-hidden bg-white mb-4">
                            <div class="bg-slate-100 px-4 py-2.5 border-b border-slate-200 flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold border ${periodBadges[p] || 'bg-slate-100'}">${p}</span>
                                    <span>Pengecekan ${p} (${groupItems.length} Item)</span>
                                </span>
                            </div>
                            <div class="divide-y divide-slate-100 text-xs">
                    `;

                    groupItems.forEach(item => {
                        const d = detailsMap[item.id];
                        const val = d ? d.value : '-';
                        const isNormal = d ? d.is_normal : true;

                        let badgeHtml = '';
                        if (val === 'OK') {
                            badgeHtml = `<span class="px-3 py-1 rounded bg-emerald-600 text-white font-semibold text-xs inline-block">OK</span>`;
                        } else if (val === '-') {
                            badgeHtml = `<span class="px-3 py-1 rounded bg-slate-100 text-slate-600 font-semibold text-xs inline-block border border-slate-200">Lewati</span>`;
                        } else if (!isNormal || val === 'NG') {
                            badgeHtml = `<span class="px-3 py-1 rounded bg-rose-600 text-white font-semibold text-xs inline-block">${escapeHtml(val)} ${escapeHtml(item.unit || '')} (ABNORMAL)</span>`;
                        } else {
                            badgeHtml = `<span class="px-3 py-1 rounded bg-emerald-50 text-emerald-800 border border-emerald-300 font-semibold text-xs inline-block">${escapeHtml(val)} ${escapeHtml(item.unit || '')} (Normal)</span>`;
                        }

                        html += `
                            <div class="p-3 flex flex-col md:flex-row md:items-center justify-between gap-3 hover:bg-slate-50 transition-colors ${val !== '-' && (!isNormal || val === 'NG') ? 'bg-rose-50/40' : ''}">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-slate-400 text-[10px] w-5">${escapeHtml(item.sort_order)}.</span>
                                        <span class="font-bold text-slate-800 text-xs">${escapeHtml(item.item_name)}</span>
                                    </div>
                                    <div class="ml-7 text-[10px] text-slate-400 font-medium">
                                        Standar: <span class="text-slate-600 font-semibold">${escapeHtml(item.standard)}</span> | Kriteria: <span class="text-slate-600 font-semibold">${escapeHtml(item.kriteria)}</span>
                                    </div>
                                </div>
                                <div class="ml-7 md:ml-0">${badgeHtml}</div>
                            </div>
                        `;
                    });

                    html += `</div></div>`;
                });

                bodyEl.innerHTML = html;
            })
            .catch(() => {
                bodyEl.innerHTML = `<div class="p-4 text-rose-600 text-xs font-bold text-center">Terjadi kesalahan server saat mengambil data.</div>`;
            });
    }

    function closeMasterMaintChecklistModal() {
        const modal = document.getElementById('masterMaintChecklistModal');
        if (modal) modal.classList.add('hidden');
    }

    window.reportQuickJump = function (sectionIds) {
        return {
            activeSection: sectionIds[0] || 'section-summary',
            observer: null,
            init() {
                if (typeof IntersectionObserver === 'undefined') return;
                this.observer = new IntersectionObserver((entries) => {
                    const visible = entries
                        .filter(entry => entry.isIntersecting)
                        .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
                    if (visible.length > 0) {
                        this.activeSection = visible[0].target.id;
                    }
                }, {
                    rootMargin: '-72px 0px -65% 0px',
                    threshold: 0,
                });

                sectionIds.forEach(id => {
                    const el = document.getElementById(id);
                    if (el) this.observer.observe(el);
                });
            },
            destroy() {
                if (this.observer) {
                    this.observer.disconnect();
                    this.observer = null;
                }
            },
            jumpTo(id) {
                this.activeSection = id;
                const el = document.getElementById(id);
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            },
            scrollToTop() {
                this.activeSection = sectionIds[0] || 'section-summary';
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        };
    };

    window.initOrResizeHourlyCharts = function () {
        if (typeof Chart === 'undefined') return;

        document.querySelectorAll('.js-hourly-chart').forEach(canvas => {
            if (canvas._hourlyChartInstance) {
                canvas._hourlyChartInstance.resize();
                return;
            }

            let series = [];
            try {
                series = JSON.parse(canvas.getAttribute('data-chart') || '[]');
            } catch (e) {
                series = [];
            }
            if (!Array.isArray(series) || series.length === 0) return;

            canvas._hourlyChartInstance = new Chart(canvas.getContext('2d'), {
                data: {
                    labels: series.map(item => item.label),
                    datasets: [
                        {
                            type: 'line',
                            label: 'Target',
                            data: series.map(item => item.target),
                            borderColor: '#334155',
                            backgroundColor: '#334155',
                            borderWidth: 2,
                            borderDash: [4, 4],
                            tension: 0.2,
                            pointRadius: 3,
                            order: 1,
                        },
                        {
                            type: 'bar',
                            label: 'Actual Production',
                            data: series.map(item => item.actual_prod),
                            backgroundColor: '#059669',
                            borderRadius: 4,
                            order: 2,
                        },
                        {
                            type: 'bar',
                            label: 'NG',
                            data: series.map(item => item.ng),
                            backgroundColor: '#e11d48',
                            borderRadius: 4,
                            order: 3,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'top', align: 'end', labels: { boxWidth: 12, font: { size: 11 } } },
                    },
                    scales: {
                        y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { font: { size: 11 } } },
                        x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                    },
                },
            });
        });
    };

    document.addEventListener('DOMContentLoaded', function () {
        // Bind loading overlay to navigation links
        document.querySelectorAll('[data-loading-link]').forEach(el => {
            el.addEventListener('click', () => window.showDashboardLoading());
        });

        // Initialize visible Chart.js instances if already shown
        window.initOrResizeHourlyCharts();

        // Toggle SPK detail rows
        document.querySelectorAll('.toggle-details').forEach(button => {
            button.addEventListener('click', function () {
                const spkCode = this.getAttribute('data-spk');
                const detailsRow = document.getElementById('details-' + spkCode);
                if (detailsRow) detailsRow.classList.toggle('hidden');
            });
        });

        // Delivery Schedule Modal
        const deliveryModal = document.getElementById('deliveryScheduleModal');
        const deliveryItemCodeEl = document.getElementById('modalItemCode');
        const deliveryBody = document.getElementById('deliveryScheduleBody');
        const closeDeliveryTop = document.getElementById('closeDeliverySchedule');
        const closeDeliveryBtn = document.getElementById('closeDeliveryScheduleBtn');

        document.querySelectorAll('.btn-delivery-schedule').forEach(btn => {
            btn.addEventListener('click', () => {
                const itemCode = btn.getAttribute('data-item-code') || '';
                let delSched = [];
                try {
                    delSched = JSON.parse(btn.getAttribute('data-delsched') || '[]');
                } catch (e) {
                    delSched = [];
                }

                if (deliveryItemCodeEl) deliveryItemCodeEl.textContent = itemCode;
                if (deliveryBody) {
                    if (Array.isArray(delSched) && delSched.length > 0) {
                        deliveryBody.innerHTML = delSched.map(sched => {
                            const statusClass = sched.status === 'completed'
                                ? 'bg-emerald-100 text-emerald-800 border border-emerald-200'
                                : 'bg-amber-100 text-amber-800 border border-amber-200';
                            return `
                                <tr class="hover:bg-slate-50">
                                    <td class="border border-slate-200 px-3 py-2">${escapeHtml(sched.delivery_date || '-')}</td>
                                    <td class="border border-slate-200 px-3 py-2 font-mono">${escapeHtml(sched.item_code || '-')}</td>
                                    <td class="border border-slate-200 px-3 py-2">${escapeHtml(sched.item_name || '-')}</td>
                                    <td class="border border-slate-200 px-3 py-2 text-right font-mono">${escapeHtml(sched.outstanding ?? '-')}</td>
                                    <td class="border border-slate-200 px-3 py-2">${escapeHtml(sched.packaging_code || '-')}</td>
                                    <td class="border border-slate-200 px-3 py-2 text-center">
                                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold ${statusClass}">${escapeHtml(sched.status || '-')}</span>
                                    </td>
                                </tr>
                            `;
                        }).join('');
                    } else {
                        deliveryBody.innerHTML = `<tr><td colspan="6" class="border border-slate-200 px-4 py-8 text-center text-slate-500">No delivery schedule available</td></tr>`;
                    }
                }
                if (deliveryModal) deliveryModal.classList.remove('hidden');
            });
        });

        const hideDeliveryModal = () => { if (deliveryModal) deliveryModal.classList.add('hidden'); };
        if (closeDeliveryTop) closeDeliveryTop.addEventListener('click', hideDeliveryModal);
        if (closeDeliveryBtn) closeDeliveryBtn.addEventListener('click', hideDeliveryModal);
        if (deliveryModal) deliveryModal.addEventListener('click', e => { if (e.target === deliveryModal) hideDeliveryModal(); });

        // Mould Change Fullscreen Modal
        const showBtn = document.getElementById('showDetails');
        const detailModal = document.getElementById('detailModal');
        const closeDetailBtn = document.getElementById('closeModal');
        if (showBtn && detailModal) {
            showBtn.addEventListener('click', () => {
                detailModal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            });
        }
        if (closeDetailBtn && detailModal) {
            closeDetailBtn.addEventListener('click', () => {
                detailModal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            });
        }
        if (detailModal) {
            detailModal.addEventListener('click', e => {
                if (e.target === detailModal) {
                    detailModal.classList.add('hidden');
                    document.body.classList.remove('overflow-hidden');
                }
            });
        }

        // Photo Modal
        const photoModal = document.getElementById('photoModal');
        const modalPhoto = document.getElementById('modalPhoto');
        const closePhotoModal = document.getElementById('closePhotoModal');
        if (photoModal && modalPhoto && closePhotoModal) {
            document.querySelectorAll('.show-photo').forEach(button => {
                button.addEventListener('click', function () {
                    const photoUrl = this.getAttribute('data-photo');
                    if (photoUrl) {
                        modalPhoto.src = photoUrl;
                        photoModal.classList.remove('hidden');
                    }
                });
            });
            closePhotoModal.addEventListener('click', () => photoModal.classList.add('hidden'));
            photoModal.addEventListener('click', e => { if (e.target === photoModal) photoModal.classList.add('hidden'); });
            modalPhoto.addEventListener('click', function () { this.classList.toggle('scale-150'); });
        }

        const populateAlertScopeSelect = (selectEl, machine, plant) => {
            if (!selectEl) return;
            const opts = [];
            if (machine) {
                opts.push(`<option value="machine:${escapeHtml(machine)}">Machine: ${escapeHtml(machine)}</option>`);
            }
            if (plant && plant !== 'ALL') {
                opts.push(`<option value="plant:${escapeHtml(plant)}">Plant: ${escapeHtml(plant)}</option>`);
            }
            opts.push(`<option value="all">All Plants (Date Only)</option>`);
            selectEl.innerHTML = opts.join('');
            if (machine) {
                selectEl.value = `machine:${machine}`;
            } else if (plant && plant !== 'ALL') {
                selectEl.value = `plant:${plant}`;
            } else {
                selectEl.value = 'all';
            }
        };

        const buildAlertFetchUrl = (baseUrl, dateVal, scopeVal) => {
            const params = new URLSearchParams();
            if (dateVal) params.set('date', dateVal);
            if (scopeVal && scopeVal.startsWith('machine:')) {
                params.set('machine_name', scopeVal.slice(8));
            } else if (scopeVal && scopeVal.startsWith('plant:')) {
                params.set('plant', scopeVal.slice(6));
            } else {
                params.set('plant', 'ALL');
            }
            return `${baseUrl}?${params.toString()}`;
        };

        // Lazy-Loaded Long Mould Changes Modal
        const showLongMouldBtn = document.getElementById('showLongMouldModal');
        const longMouldModal = document.getElementById('longMouldModal');
        const longMouldBody = document.getElementById('longMouldModalBody');
        const closeLongMouldBtn = document.getElementById('closeLongMouldModal');
        const closeLongMouldBtnTop = document.getElementById('closeLongMouldModalTop');
        const longMouldScopeSelect = document.getElementById('longMouldScopeSelect');
        const longMouldDateInput = document.getElementById('longMouldDateInput');
        const longMouldTitleDate = document.getElementById('longMouldTitleDate');
        let longMouldLoadedKey = null;

        if (showLongMouldBtn && longMouldModal && longMouldBody) {
            const hideLongMould = () => {
                longMouldModal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            };
            if (closeLongMouldBtn) closeLongMouldBtn.addEventListener('click', hideLongMould);
            if (closeLongMouldBtnTop) closeLongMouldBtnTop.addEventListener('click', hideLongMould);
            longMouldModal.addEventListener('click', e => { if (e.target === longMouldModal) hideLongMould(); });

            const loadLongMouldAlerts = (force = false) => {
                const url = showLongMouldBtn.getAttribute('data-url');
                const targetDate = longMouldDateInput ? longMouldDateInput.value : showLongMouldBtn.getAttribute('data-date');
                const scopeVal = longMouldScopeSelect ? longMouldScopeSelect.value : 'all';
                const cacheKey = `${targetDate}|${scopeVal}`;

                if (!force && longMouldLoadedKey === cacheKey) return;

                if (longMouldTitleDate && targetDate) {
                    longMouldTitleDate.textContent = targetDate;
                }

                longMouldBody.innerHTML = `<div class="py-10 text-center text-xs text-slate-500 flex flex-col items-center gap-2"><svg class="animate-spin h-5 w-5 text-slate-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg><span>Loading mould change alerts...</span></div>`;

                fetch(buildAlertFetchUrl(url, targetDate, scopeVal))
                    .then(res => res.json())
                    .then(rows => {
                        longMouldLoadedKey = cacheKey;
                        if (!Array.isArray(rows) || rows.length === 0) {
                            longMouldBody.innerHTML = `<p class="text-center text-slate-500 py-8 text-sm">No mould changes exceeding 20 minutes found for this filter.</p>`;
                            return;
                        }
                        const bodyRows = rows.map(log => `
                            <tr class="bg-rose-50/40 hover:bg-rose-50 transition-colors">
                                <td class="border border-slate-200 px-3 py-2 font-semibold text-slate-800">${escapeHtml(log.machine_name)}</td>
                                <td class="border border-slate-200 px-3 py-2 font-mono text-xs">${escapeHtml(log.item_code)}</td>
                                <td class="border border-slate-200 px-3 py-2 text-slate-600">${escapeHtml(log.start_time)}</td>
                                <td class="border border-slate-200 px-3 py-2 text-slate-600">${escapeHtml(log.end_time)}</td>
                                <td class="border border-slate-200 px-3 py-2 text-center text-slate-500">${escapeHtml(log.predicted_time)} Min</td>
                                <td class="border border-slate-200 px-3 py-2 text-center font-bold text-rose-700">${escapeHtml(log.actual_time)} Min</td>
                                <td class="border border-slate-200 px-3 py-2">
                                    <div class="flex items-center space-x-2">
                                        <img src="${escapeHtml(log.pic_profile_path)}" alt="${escapeHtml(log.pic)}" class="w-6 h-6 rounded-full object-cover">
                                        <span>${escapeHtml(log.pic)}</span>
                                    </div>
                                </td>
                                <td class="border border-slate-200 px-3 py-2 text-slate-700 italic">${escapeHtml(log.remark)}</td>
                            </tr>
                        `).join('');

                        longMouldBody.innerHTML = `
                            <div class="overflow-x-auto">
                                <table class="w-full border border-slate-200 text-xs sm:text-sm">
                                    <thead class="bg-slate-100 text-slate-700 sticky top-0 z-10">
                                        <tr>
                                            <th class="border border-slate-200 px-3 py-2 text-left">Machine</th>
                                            <th class="border border-slate-200 px-3 py-2 text-left">Item Code</th>
                                            <th class="border border-slate-200 px-3 py-2 text-left">Start Time</th>
                                            <th class="border border-slate-200 px-3 py-2 text-left">End Time</th>
                                            <th class="border border-slate-200 px-3 py-2 text-center">Predicted (min)</th>
                                            <th class="border border-slate-200 px-3 py-2 text-center">Actual (min)</th>
                                            <th class="border border-slate-200 px-3 py-2 text-left">PIC</th>
                                            <th class="border border-slate-200 px-3 py-2 text-left">Remark</th>
                                        </tr>
                                    </thead>
                                    <tbody>${bodyRows}</tbody>
                                </table>
                            </div>
                        `;
                    })
                    .catch(() => {
                        longMouldBody.innerHTML = `<p class="text-center text-rose-600 py-8 text-sm">Failed to load mould change alerts.</p>`;
                    });
            };

            if (longMouldScopeSelect) longMouldScopeSelect.addEventListener('change', () => loadLongMouldAlerts(true));
            if (longMouldDateInput) longMouldDateInput.addEventListener('change', () => loadLongMouldAlerts(true));

            showLongMouldBtn.addEventListener('click', () => {
                const targetDate = showLongMouldBtn.getAttribute('data-date');
                const machine = showLongMouldBtn.getAttribute('data-machine') || '';
                const plant = showLongMouldBtn.getAttribute('data-plant') || 'ALL';
                populateAlertScopeSelect(longMouldScopeSelect, machine, plant);
                if (longMouldDateInput && targetDate) longMouldDateInput.value = targetDate;

                longMouldModal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
                loadLongMouldAlerts(false);
            });
        }

        // Lazy-Loaded Zero Actual Production Modal
        const showZeroActualBtn = document.getElementById('showZeroActualModal');
        const zeroActualModal = document.getElementById('zeroActualModal');
        const zeroActualBody = document.getElementById('zeroActualModalBody');
        const closeZeroActualBtn = document.getElementById('closeZeroActualModal');
        const closeZeroActualBtnTop = document.getElementById('closeZeroActualBtnTop');
        const zeroActualScopeSelect = document.getElementById('zeroActualScopeSelect');
        const zeroActualDateInput = document.getElementById('zeroActualDateInput');
        const zeroActualTitleDate = document.getElementById('zeroActualTitleDate');
        let zeroActualLoadedKey = null;

        if (showZeroActualBtn && zeroActualModal && zeroActualBody) {
            const hideZeroActual = () => {
                zeroActualModal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            };
            if (closeZeroActualBtn) closeZeroActualBtn.addEventListener('click', hideZeroActual);
            if (closeZeroActualBtnTop) closeZeroActualBtnTop.addEventListener('click', hideZeroActual);
            zeroActualModal.addEventListener('click', e => { if (e.target === zeroActualModal) hideZeroActual(); });

            const loadZeroActualAlerts = (force = false) => {
                const url = showZeroActualBtn.getAttribute('data-url');
                const targetDate = zeroActualDateInput ? zeroActualDateInput.value : showZeroActualBtn.getAttribute('data-date');
                const scopeVal = zeroActualScopeSelect ? zeroActualScopeSelect.value : 'all';
                const cacheKey = `${targetDate}|${scopeVal}`;

                if (!force && zeroActualLoadedKey === cacheKey) return;

                if (zeroActualTitleDate && targetDate) {
                    zeroActualTitleDate.textContent = targetDate;
                }

                zeroActualBody.innerHTML = `<div class="py-10 text-center text-xs text-slate-500 flex flex-col items-center gap-2"><svg class="animate-spin h-5 w-5 text-slate-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg><span>Loading zero-production remarks...</span></div>`;

                fetch(buildAlertFetchUrl(url, targetDate, scopeVal))
                    .then(res => res.json())
                    .then(rows => {
                        zeroActualLoadedKey = cacheKey;
                        if (!Array.isArray(rows) || rows.length === 0) {
                            zeroActualBody.innerHTML = `<div class="text-center py-10 bg-white rounded-lg border border-dashed border-slate-300"><p class="text-slate-500 font-medium text-sm">Tidak ada hourly remark dengan actual produksi 0 pada filter ini.</p></div>`;
                            return;
                        }
                        const bodyRows = rows.map(r => `
                            <tr class="hover:bg-amber-50/40 transition-colors">
                                <td class="px-4 py-3 text-center"><span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-800">Shift ${escapeHtml(r.shift)}</span></td>
                                <td class="px-4 py-3 font-semibold text-slate-800">${escapeHtml(r.machine_name)}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-800 font-semibold">${escapeHtml(r.item_code)}</td>
                                <td class="px-4 py-3 text-slate-600 max-w-xs truncate" title="${escapeHtml(r.item_name)}">${escapeHtml(r.item_name)}</td>
                                <td class="px-4 py-3 text-center font-medium text-slate-600 bg-slate-50/50">${escapeHtml(r.time_range)}</td>
                                <td class="px-4 py-3 text-center text-slate-500 font-mono">${escapeHtml(r.target)}</td>
                                <td class="px-4 py-3 text-center font-bold text-slate-700 font-mono">${escapeHtml(r.actual_production)}</td>
                                <td class="px-4 py-3 text-center font-bold text-rose-700 font-mono">${escapeHtml(r.ng)}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center space-x-2">
                                        <img src="${escapeHtml(r.pic_profile_path)}" alt="${escapeHtml(r.pic)}" class="w-6 h-6 rounded-full object-cover border border-slate-200">
                                        <span class="font-medium text-slate-700 text-xs">${escapeHtml(r.pic)}${r.pics_count > 1 ? ' (+' + (r.pics_count - 1) + ')' : ''}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-600 italic whitespace-normal break-words min-w-[180px]">${escapeHtml(r.remark)}</td>
                            </tr>
                        `).join('');

                        zeroActualBody.innerHTML = `
                            <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
                                <table class="w-full text-xs sm:text-sm text-slate-700">
                                    <thead class="bg-slate-100 border-b border-slate-200 text-slate-700 font-semibold uppercase text-xs tracking-wider sticky top-0 z-10">
                                        <tr>
                                            <th class="px-4 py-3 text-center">Shift</th>
                                            <th class="px-4 py-3 text-left">Machine</th>
                                            <th class="px-4 py-3 text-left">Item Code</th>
                                            <th class="px-4 py-3 text-left">Item Name</th>
                                            <th class="px-4 py-3 text-center">Time Range</th>
                                            <th class="px-4 py-3 text-center">Target</th>
                                            <th class="px-4 py-3 text-center">Actual Prod</th>
                                            <th class="px-4 py-3 text-center">NG</th>
                                            <th class="px-4 py-3 text-left">PIC</th>
                                            <th class="px-4 py-3 text-left">Remark</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">${bodyRows}</tbody>
                                </table>
                            </div>
                        `;
                    })
                    .catch(() => {
                        zeroActualBody.innerHTML = `<p class="text-center text-rose-600 py-8 text-sm">Failed to load zero-production remarks.</p>`;
                    });
            };

            if (zeroActualScopeSelect) zeroActualScopeSelect.addEventListener('change', () => loadZeroActualAlerts(true));
            if (zeroActualDateInput) zeroActualDateInput.addEventListener('change', () => loadZeroActualAlerts(true));

            showZeroActualBtn.addEventListener('click', () => {
                const targetDate = showZeroActualBtn.getAttribute('data-date');
                const machine = showZeroActualBtn.getAttribute('data-machine') || '';
                const plant = showZeroActualBtn.getAttribute('data-plant') || 'ALL';
                populateAlertScopeSelect(zeroActualScopeSelect, machine, plant);
                if (zeroActualDateInput && targetDate) zeroActualDateInput.value = targetDate;

                zeroActualModal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
                loadZeroActualAlerts(false);
            });
        }

        // ESC to close all modals
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                if (detailModal) detailModal.classList.add('hidden');
                if (longMouldModal) longMouldModal.classList.add('hidden');
                if (zeroActualModal) zeroActualModal.classList.add('hidden');
                if (deliveryModal) deliveryModal.classList.add('hidden');
                if (photoModal) photoModal.classList.add('hidden');
                closeNgDetailModal();
                closeMasterMaintChecklistModal();
                document.body.classList.remove('overflow-hidden');
            }
        });
    });

    // Global click handler for multi-PIC dropdowns
    document.addEventListener('click', function (e) {
        const toggleBtn = e.target.closest('.pic-dropdown-btn');
        const container = e.target.closest('.pic-dropdown-container');

        if (toggleBtn) {
            e.preventDefault();
            e.stopPropagation();
            const parent = toggleBtn.closest('.pic-dropdown-container');
            const menu = parent ? parent.querySelector('.pic-dropdown-menu') : null;
            if (!menu) return;
            const isOpen = !menu.classList.contains('hidden');
            document.querySelectorAll('.pic-dropdown-menu').forEach(m => m.classList.add('hidden'));
            if (!isOpen) menu.classList.remove('hidden');
        } else if (!container) {
            document.querySelectorAll('.pic-dropdown-menu').forEach(m => m.classList.add('hidden'));
        }
    });
</script>
