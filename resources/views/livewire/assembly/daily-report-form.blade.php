<div class="max-w-7xl mx-auto px-3 py-4 sm:px-6 sm:py-6 space-y-4"
    x-data="{
        step: '{{ ($editorId && $qcId) ? 'list' : 'staff' }}',
        jobListOpen: true,
        jobChosen: false,
        setStep(next) {
            this.step = next;
            this.jobListOpen = (next === 'list');
            this.jobChosen = (next === 'job');
        },
        initTomSelect(el, model, isLive = false, disabled = false) {
            if (!window.TomSelect || el.tomselect) return;
            const ts = new window.TomSelect(el, {
                allowEmptyOption: true,
                create: false,
                maxOptions: 200,
                onFocus: () => {
                    ts.clear(true);
                    ts.setTextboxValue('');
                    ts.refreshOptions(true);
                },
                onBlur: () => {
                    const saved = this.$wire.get(model);
                    const next = (saved === null || saved === undefined) ? '' : String(saved);
                    if (ts.getValue() !== next) {
                        ts.setValue(next, true);
                    }
                },
                onChange: (value) => {
                    this.$wire.set(model, value === '' ? null : value, isLive);
                }
            });
            if (disabled) ts.disable();
            const currentVal = this.$wire.get(model);
            if (currentVal !== null && currentVal !== undefined) {
                ts.setValue(String(currentVal), true);
            }
            this.$watch('$wire.' + model, (val) => {
                const next = (val === null || val === undefined) ? '' : String(val);
                if (ts.getValue() !== next) {
                    ts.setValue(next, true);
                }
            });
        }
    }">
    {{-- Top Bar --}}
    <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('assembly.reports.index', ['date' => $report->report_date->toDateString(), 'shift' => $report->shift]) }}"
                        class="text-xs font-semibold text-slate-600 hover:text-slate-900 underline">
                        Overview
                    </a>
                    <span class="text-slate-300">|</span>
                    <a href="{{ route('assembly.reports.launcher', ['line' => $report->line_code]) }}"
                        class="text-xs font-semibold text-slate-600 hover:text-slate-900 underline">
                        Ganti Line / Shift
                    </a>
                    <span class="text-slate-300">|</span>
                    <a href="{{ route('assembly.reports.print', $report) }}" target="_blank"
                        class="text-xs font-semibold text-slate-600 hover:text-slate-900 underline">
                        Print ISO
                    </a>
                    <span class="text-slate-300">|</span>
                    <span class="rounded border px-2 py-0.5 text-xs font-semibold uppercase
                        {{ $report->status === 'approved' ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : '' }}
                        {{ $report->status === 'submitted' ? 'border-slate-400 bg-slate-100 text-slate-800' : '' }}
                        {{ $report->status === 'draft' ? 'border-amber-300 bg-amber-50 text-amber-800' : '' }}">
                        {{ $report->status }}
                    </span>
                </div>
                <h1 class="mt-1 text-lg sm:text-xl font-bold text-slate-900">
                    {{ $report->line_label }} — {{ $report->shift_label }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-600">
                    {{ $report->report_date->format('d M Y') }}
                    @if ($saveStatus)
                        <span class="ml-2 text-emerald-700 font-semibold">{{ $saveStatus }}</span>
                    @endif
                </p>
            </div>

            <div x-show="step !== 'staff'" x-cloak class="flex flex-wrap items-center gap-2 text-xs">
                <span class="rounded border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-slate-700">
                    Editor: <strong class="text-slate-900">{{ $report->editor?->nickname ?? '-' }}</strong>
                    <span class="mx-1.5 text-slate-300">|</span>
                    QC: <strong class="text-slate-900">{{ $report->qc?->nickname ?? '-' }}</strong>
                </span>
                <button type="button" @click="setStep('staff')"
                    class="rounded border border-slate-300 bg-white px-2.5 py-1.5 font-semibold text-slate-700 hover:bg-slate-50">
                    Ubah
                </button>
            </div>
        </div>
    </div>

    {{-- Step 1: Dedicated Editor & QC Selection State --}}
    <div x-show="step === 'staff'" class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm max-w-xl mx-auto space-y-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Pilih Editor &amp; QC</h2>
            <p class="text-xs text-slate-600">Pilih penanggung jawab laporan sebelum mengisi daftar job.</p>
        </div>

        <div class="space-y-3">
            <div class="min-w-0" wire:ignore>
                <label for="header-editor" class="block text-xs font-semibold text-slate-700 mb-1">Editor</label>
                <select id="header-editor" x-init="initTomSelect($el, 'editorId', true, {{ $report->isLocked() ? 'true' : 'false' }})"
                    data-tom-model="editorId"
                    @disabled($report->isLocked())
                    class="w-full min-w-0 rounded-md border border-slate-300 px-2.5 py-2 text-xs text-slate-900 focus:border-slate-700 focus:ring-slate-700">
                    <option value="">-- Pilih Editor --</option>
                    @foreach ($operators as $op)
                        <option value="{{ $op->id }}" @selected((int) $editorId === (int) $op->id)>{{ $op->display_label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0" wire:ignore>
                <label for="header-qc" class="block text-xs font-semibold text-slate-700 mb-1">QC</label>
                <select id="header-qc" x-init="initTomSelect($el, 'qcId', true, {{ $report->isLocked() ? 'true' : 'false' }})"
                    data-tom-model="qcId"
                    @disabled($report->isLocked())
                    class="w-full min-w-0 rounded-md border border-slate-300 px-2.5 py-2 text-xs text-slate-900 focus:border-slate-700 focus:ring-slate-700">
                    <option value="">-- Pilih QC --</option>
                    @foreach ($operators as $op)
                        <option value="{{ $op->id }}" @selected((int) $qcId === (int) $op->id)>{{ $op->display_label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <button type="button" @click="setStep('list')"
            class="w-full rounded-md bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
            Lanjut ke Daftar Job ({{ $report->jobs->count() }})
        </button>
    </div>

    @if ($errors->any())
        <div class="rounded-md border border-rose-300 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800">
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Review & Sign-Off Bar (visible on Job List state) --}}
    <div x-show="step === 'list'" x-cloak class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
        @if (! empty($reviewWarnings))
            <div class="mb-3 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                <div class="font-bold mb-1">Peringatan (tetap dapat di-submit):</div>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($reviewWarnings as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                @if (! $report->isLocked())
                    <button type="button" wire:click="clonePreviousShift"
                        class="rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Salin Shift Sebelumnya
                    </button>
                    <button type="button" wire:click="submitReport"
                        class="rounded-md bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                        Submit Laporan
                    </button>
                    <button type="button" wire:click="deleteReport"
                        wire:confirm="Hapus seluruh draft laporan ini? Data yang dihapus tidak dapat dikembalikan."
                        class="rounded-md border border-rose-300 bg-white px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                        Hapus Draft
                    </button>
                @else
                    @can('assembly.reports.approve')
                        @if ($report->status === 'submitted')
                            <button type="button" wire:click="approveReport"
                                class="rounded-md bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                                Approve Laporan
                            </button>
                        @endif
                        <div class="flex flex-wrap items-center gap-1.5 w-full sm:w-auto">
                            <input type="text" wire:model="reopenReason" placeholder="Alasan reopen..."
                                class="flex-1 sm:flex-none min-w-0 rounded-md border border-slate-300 px-2.5 py-1.5 text-xs" />
                            <button type="button" wire:click="reopenReport"
                                class="shrink-0 rounded-md border border-amber-400 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-900 hover:bg-amber-100">
                                Reopen
                            </button>
                        </div>
                    @endcan
                @endif
            </div>

            <div class="text-[11px] text-slate-500">
                @php $mesTz = config('mes.timezone', 'Asia/Jakarta'); @endphp
                @if ($report->submitted_at)
                    Submitted: {{ $report->submitted_at->copy()->setTimezone($mesTz)->format('d M Y H:i') }}
                @endif
                @if ($report->approved_at)
                    · Approved: {{ $report->approved_at->copy()->setTimezone($mesTz)->format('d M Y H:i') }}
                @endif
            </div>
        </div>
    </div>

    {{-- Main Layout: Show ONLY Job List OR ONLY Selected Job Editor --}}
    <div x-show="step !== 'staff'" x-cloak class="space-y-4">
        {{-- Job List View --}}
        <aside x-show="step === 'list'" class="min-w-0 space-y-3">
            <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h2 class="text-sm font-bold text-slate-900">Daftar Job ({{ $report->jobs->count() }})</h2>
                    <div class="flex items-center gap-1.5">
                        @if ($activeJob)
                            <button type="button" @click="setStep('job')"
                                class="rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Tutup
                            </button>
                        @endif
                        @unless ($report->isLocked())
                            <button type="button" wire:click="$toggle('showAddJob')"
                                class="inline-flex items-center gap-1 rounded-md bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
                                </svg>
                                <span>{{ $report->jobs->where('source', 'plan')->isNotEmpty() ? 'Job Tambahan' : 'Tambah Job' }}</span>
                            </button>
                        @endunless
                    </div>
                </div>

                @if ($showAddJob && ! $report->isLocked())
                    <div class="mb-3 rounded-md border border-slate-300 bg-slate-50 p-3 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800">Tambah Job Baru</span>
                            <button type="button" wire:click="$set('showAddJob', false)" class="text-xs text-slate-500 hover:text-slate-800">Tutup</button>
                        </div>

                        @if ($partSelected)
                            <div class="flex items-start justify-between gap-2 rounded-md border border-emerald-300 bg-white p-2.5">
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-slate-900 truncate">{{ $newPartNo }}</div>
                                    <div class="text-xs text-slate-600 truncate">{{ $newPartName ?: '-' }}</div>
                                    @if ($newCustomerName)
                                        <div class="text-[11px] font-semibold text-slate-500">{{ $newCustomerName }}</div>
                                    @endif
                                </div>
                                <button type="button" wire:click="clearPickedPart"
                                    class="shrink-0 rounded border border-slate-300 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                    Ganti Part
                                </button>
                            </div>
                        @elseif ($manualPartMode)
                            <div class="space-y-2">
                                <div class="flex justify-between items-center">
                                    <span class="text-[11px] font-semibold text-slate-600">Input Manual Part</span>
                                    <button type="button" wire:click="clearPickedPart" class="text-[11px] text-slate-600 underline">Cari dari Katalog</button>
                                </div>
                                <input type="text" wire:model="newPartNo" placeholder="Part No *"
                                    class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-xs" />
                                <input type="text" wire:model="newPartName" placeholder="Part Name"
                                    class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-xs" />
                                <input type="text" wire:model="newCustomerName" placeholder="Customer"
                                    class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-xs" />
                            </div>
                        @else
                            <div class="space-y-1.5">
                                <input type="text" wire:model.live.debounce.300ms="partSearch"
                                    placeholder="Cari Part No / Part Name..."
                                    class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-xs text-slate-900 focus:border-slate-700 focus:ring-slate-700" />

                                @if (! empty($partResults))
                                    <div class="max-h-48 overflow-y-auto divide-y divide-slate-200 rounded-md border border-slate-200 bg-white">
                                        @foreach ($partResults as $res)
                                            <button type="button" wire:click="pickMasterItem(@js($res['item_code']))"
                                                class="w-full px-2.5 py-2 text-left hover:bg-slate-50">
                                                <div class="text-xs font-semibold text-slate-900">{{ $res['item_code'] }}</div>
                                                <div class="text-[11px] text-slate-600 truncate">{{ $res['item_name'] }}</div>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif

                                <button type="button" wire:click="enableManualPart"
                                    class="text-[11px] font-semibold text-slate-600 underline hover:text-slate-900">
                                    Part belum terdaftar? Input manual
                                </button>
                            </div>
                        @endif

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">SPK No</label>
                                <input type="text" wire:model="newSpkNo" placeholder="Opsional"
                                    class="w-full rounded-md border border-slate-300 px-2 py-1.5 text-xs" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Plan Qty</label>
                                <input type="number" inputmode="numeric" min="0" wire:model="newPlanQty" placeholder="0"
                                    class="w-full rounded-md border border-slate-300 px-2 py-1.5 text-xs" />
                            </div>
                        </div>

                        <label class="flex items-center gap-2 text-xs text-slate-700">
                            <input type="checkbox" wire:model="newIsParallel" class="rounded border-slate-300 text-slate-900 focus:ring-slate-700">
                            <span>Parallel / Extra Work</span>
                        </label>

                        <button type="button" wire:click="addJob"
                            class="w-full rounded-md bg-emerald-700 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                            Simpan Job
                        </button>
                    </div>
                @endif

                <div class="space-y-2">
                    @forelse ($report->jobs as $job)
                        <button type="button"
                            wire:click="selectJob({{ $job->id }})"
                            @click="setStep('job')"
                            class="w-full overflow-hidden rounded-md border p-3 text-left transition"
                            :class="(jobChosen && {{ $activeJobId === $job->id ? 'true' : 'false' }})
                                ? 'border-slate-900 bg-slate-900 text-white'
                                : 'border-slate-200 bg-white text-slate-900 hover:bg-slate-50'">
                            <div class="flex items-center justify-between gap-2 min-w-0">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="shrink-0 rounded px-1.5 py-0.5 text-[10px] font-bold"
                                        :class="(jobChosen && {{ $activeJobId === $job->id ? 'true' : 'false' }})
                                            ? 'bg-white/15 text-white'
                                            : 'bg-slate-100 text-slate-700 border border-slate-300'">
                                        #{{ $job->seq_no }}
                                    </span>
                                    <span class="text-xs font-bold truncate">{{ $job->part_no }}</span>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    @if ($job->is_unplanned)
                                        <span class="rounded border px-1.5 py-0.5 text-[10px] font-semibold uppercase"
                                            :class="(jobChosen && {{ $activeJobId === $job->id ? 'true' : 'false' }})
                                                ? 'border-slate-500 text-slate-200'
                                                : 'border-slate-300 bg-slate-100 text-slate-700'">
                                            Swap
                                        </span>
                                    @endif
                                    @if ($job->is_parallel)
                                        <span class="rounded border px-1.5 py-0.5 text-[10px] font-semibold uppercase"
                                            :class="(jobChosen && {{ $activeJobId === $job->id ? 'true' : 'false' }})
                                                ? 'border-amber-300 text-amber-200'
                                                : 'border-amber-300 bg-amber-50 text-amber-800'">
                                            Parallel
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="mt-0.5 text-[11px] truncate"
                                :class="(jobChosen && {{ $activeJobId === $job->id ? 'true' : 'false' }})
                                    ? 'text-slate-300'
                                    : 'text-slate-600'">
                                {{ $job->part_name ?: '-' }}
                            </div>
                            <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[11px] font-semibold">
                                @if ($job->plan_qty !== null)
                                    <span>Plan: {{ $job->plan_qty }}</span>
                                @endif
                                <span>Out: {{ $job->output_qty }}</span>
                                <span>OK: {{ $job->ok_qty }}</span>
                                <span>NG: {{ $job->ng_qty }}</span>
                            </div>
                        </button>
                    @empty
                        <div class="rounded-md border border-dashed border-slate-300 px-3 py-6 text-center text-xs text-slate-500">
                            Belum ada job pada shift ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </aside>

        {{-- Active Job Editor View (Shown only when a Job is selected) --}}
        <section x-show="step === 'job'" x-cloak class="min-w-0 space-y-3">
            @if ($activeJob)
                {{-- Job Header Summary --}}
                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-slate-500">
                                <button type="button"
                                    @click="setStep('list')"
                                    class="inline-flex items-center gap-1 rounded border border-slate-300 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-800 hover:bg-slate-100">
                                    <span>&larr; Daftar Job ({{ $report->jobs->count() }})</span>
                                </button>
                                <span class="rounded border border-slate-300 bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-700">
                                    #{{ $activeJob->seq_no }}
                                </span>
                                @if ($activeJob->customer_name)
                                    <span>{{ $activeJob->customer_name }}</span>
                                @endif
                            </div>
                            <h2 class="mt-1 text-base sm:text-lg font-bold text-slate-900 truncate">{{ $activeJob->part_no }}</h2>
                            <p class="text-xs text-slate-600">{{ $activeJob->part_name ?: '-' }}</p>
                            @if ($activeJob->source === 'plan')
                                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[11px]">
                                    <span class="rounded border border-slate-300 bg-slate-100 px-2 py-0.5 font-semibold text-slate-800">
                                        Plan: {{ $activeJob->plan_qty ?? '-' }} pcs
                                    </span>
                                    @if ($activeJob->target_per_hour)
                                        <span class="rounded border border-slate-300 bg-slate-100 px-2 py-0.5 font-semibold text-slate-800">
                                            Target: {{ $activeJob->target_per_hour }}/jam
                                        </span>
                                    @endif
                                    @if ($activeJob->mp_plan)
                                        <span class="rounded border border-slate-300 bg-slate-100 px-2 py-0.5 font-semibold text-slate-800">
                                            MP Plan: {{ $activeJob->mp_plan }}
                                        </span>
                                    @endif
                                    @if ($activeJob->spk_no)
                                        <span class="rounded border border-slate-300 bg-slate-100 px-2 py-0.5 font-semibold text-slate-800">
                                            SPK: {{ $activeJob->spk_no }}
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>
                        @unless ($report->isLocked())
                            <button type="button" wire:click="deleteJob({{ $activeJob->id }})"
                                wire:confirm="Hapus job ini beserta seluruh datanya?"
                                class="rounded border border-rose-300 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                Hapus Job
                            </button>
                        @endunless
                    </div>

                    <div class="mt-3 grid grid-cols-4 gap-2 text-center">
                        <div class="rounded border border-slate-200 bg-slate-50 p-2">
                            <div class="text-[10px] font-semibold uppercase text-slate-500">Output</div>
                            <div class="text-sm sm:text-base font-bold text-slate-900">{{ $activeJob->output_qty }}</div>
                        </div>
                        <div class="rounded border border-emerald-200 bg-emerald-50 p-2">
                            <div class="text-[10px] font-semibold uppercase text-emerald-700">OK</div>
                            <div class="text-sm sm:text-base font-bold text-emerald-800">{{ $activeJob->ok_qty }}</div>
                        </div>
                        <div class="rounded border border-rose-200 bg-rose-50 p-2">
                            <div class="text-[10px] font-semibold uppercase text-rose-700">NG</div>
                            <div class="text-sm sm:text-base font-bold text-rose-800">{{ $activeJob->ng_qty }}</div>
                        </div>
                        <div class="rounded border border-slate-200 bg-slate-50 p-2">
                            <div class="text-[10px] font-semibold uppercase text-slate-500">Run</div>
                            <div class="text-sm sm:text-base font-bold text-slate-900">{{ $activeRunMinutes }}m</div>
                        </div>
                    </div>
                </div>

                {{-- Tab Navigation --}}
                <div class="flex max-w-full min-w-0 overflow-x-auto gap-1.5 rounded-lg border border-slate-200 bg-white p-1.5 shadow-sm">
                    @php
                        $tabs = [
                            'produksi' => 'Info & Jam',
                            'hourly' => 'Output / Jam',
                            'manpower' => 'Manpower',
                            'downtime' => 'Downtime',
                            'ng' => 'NG (' . $activeJob->ng_qty . ')',
                            'materials' => 'Ten by Ten (' . $activeJob->materials->count() . ')',
                            'setup' => 'Job Setup',
                        ];
                    @endphp
                    @foreach ($tabs as $tabKey => $tabLabel)
                        <button type="button" wire:click="$set('activeTab', '{{ $tabKey }}')"
                            class="shrink-0 rounded-md px-3 py-2 text-xs font-semibold transition
                            {{ $activeTab === $tabKey ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                            {{ $tabLabel }}
                        </button>
                    @endforeach
                </div>

                {{-- Tab Content --}}
                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    @if ($activeTab === 'produksi')
                        <div class="space-y-4">
                            @if ($activeJob->source !== 'plan')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">SPK No</label>
                                        <input type="text" wire:model="jobSpkNo" @disabled($report->isLocked())
                                            class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Plan Qty</label>
                                        <div class="flex rounded-md border border-slate-300 overflow-hidden">
                                            <input type="number" inputmode="numeric" min="0" wire:model="jobPlanQty" @disabled($report->isLocked())
                                                class="w-full border-0 px-3 py-2 text-sm focus:ring-0" />
                                            <span class="bg-slate-100 px-2.5 py-2 text-xs font-semibold text-slate-600">pcs</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">MP Plan</label>
                                        <div class="flex rounded-md border border-slate-300 overflow-hidden">
                                            <input type="number" inputmode="numeric" min="0" wire:model="jobMpPlan" @disabled($report->isLocked())
                                                class="w-full border-0 px-3 py-2 text-sm focus:ring-0" />
                                            <span class="bg-slate-100 px-2.5 py-2 text-xs font-semibold text-slate-600">MP</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">MP Actual</label>
                                        <div class="flex rounded-md border border-slate-300 overflow-hidden">
                                            <input type="number" inputmode="numeric" min="0" wire:model="jobMpActual" @disabled($report->isLocked())
                                                class="w-full border-0 px-3 py-2 text-sm focus:ring-0" />
                                            <span class="bg-slate-100 px-2.5 py-2 text-xs font-semibold text-slate-600">MP</span>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">MP Actual</label>
                                    <div class="flex max-w-xs rounded-md border border-slate-300 overflow-hidden">
                                        <input type="number" inputmode="numeric" min="0" wire:model="jobMpActual" @disabled($report->isLocked())
                                            class="w-full border-0 px-3 py-2 text-sm focus:ring-0" />
                                        <span class="bg-slate-100 px-2.5 py-2 text-xs font-semibold text-slate-600">MP</span>
                                    </div>
                                </div>
                            @endif

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mulai</label>
                                    <input type="time" wire:model.live="jobStartTime" @disabled($report->isLocked())
                                        class="w-full rounded-md border border-slate-300 px-2 py-2 text-sm" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Selesai</label>
                                    <input type="time" wire:model.live="jobEndTime" @disabled($report->isLocked())
                                        class="w-full rounded-md border border-slate-300 px-2 py-2 text-sm" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Istirahat</label>
                                    <div class="flex rounded-md border border-slate-300 overflow-hidden">
                                        <input type="number" inputmode="numeric" min="0" wire:model.live="jobBreakMinutes" @disabled($report->isLocked())
                                            class="w-full border-0 px-2 py-2 text-sm focus:ring-0" />
                                        <span class="bg-slate-100 px-2 py-2 text-xs font-semibold text-slate-600">m</span>
                                    </div>
                                </div>
                            </div>

                            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                                <input type="checkbox" wire:model="jobIsParallel" @disabled($report->isLocked())
                                    class="rounded border-slate-300 text-slate-900 focus:ring-slate-700">
                                <span>Parallel / Extra Work</span>
                            </label>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan</label>
                                <textarea wire:model="jobRemark" rows="2" @disabled($report->isLocked())
                                    placeholder="Catatan produksi / kendala pergantian model..."
                                    class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                            </div>

                            @if ($supportsPaint)
                                <div class="rounded-md border border-slate-200 bg-slate-50 p-3 space-y-2">
                                    <div class="text-xs font-bold text-slate-800">Parameter Paint / Oven</div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <input type="text" wire:model="paintName" placeholder="Nama Paint / Hardener" class="rounded-md border border-slate-300 px-2.5 py-1.5 text-xs" />
                                        <input type="text" wire:model="paintThinner" placeholder="Thinner" class="rounded-md border border-slate-300 px-2.5 py-1.5 text-xs" />
                                        <input type="text" wire:model="paintBatchNo" placeholder="Batch No" class="rounded-md border border-slate-300 px-2.5 py-1.5 text-xs" />
                                        <input type="text" wire:model="paintExpDate" placeholder="Tgl Exp" class="rounded-md border border-slate-300 px-2.5 py-1.5 text-xs" />
                                        <input type="text" wire:model="paintViscosity" placeholder="Viscosity" class="rounded-md border border-slate-300 px-2.5 py-1.5 text-xs" />
                                        <input type="text" wire:model="paintQtyGr" placeholder="Qty (gr)" class="rounded-md border border-slate-300 px-2.5 py-1.5 text-xs" />
                                        <input type="text" wire:model="ovenTemp" placeholder="Suhu Oven / Annealing" class="rounded-md border border-slate-300 px-2.5 py-1.5 text-xs sm:col-span-2" />
                                    </div>
                                </div>
                            @endif

                            @unless ($report->isLocked())
                                <button type="button" wire:click="saveActiveJob"
                                    class="w-full sm:w-auto rounded-md bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                                    Simpan Draft Job
                                </button>
                            @endunless
                        </div>
                    @elseif ($activeTab === 'hourly')
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs text-slate-600">
                                    Masukkan output per jam (angka bulat saja).
                                    @if ($activeJob->target_per_hour)
                                        <span class="ml-1 font-semibold text-slate-800">Target: {{ $activeJob->target_per_hour }} pcs/jam.</span>
                                    @endif
                                </p>
                                @unless ($report->isLocked())
                                    <button type="button" wire:click="saveHourlyOutputs"
                                        class="rounded-md bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                                        Simpan
                                    </button>
                                @endunless
                            </div>

                            <div class="divide-y divide-slate-200 rounded-md border border-slate-200">
                                @foreach ($hourlyAccumulated as $row)
                                    <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 px-3 py-2">
                                        <div class="w-14 shrink-0 text-xs font-bold text-slate-700">Jam {{ $row['hour_no'] }}</div>
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <input type="number" inputmode="numeric" min="0"
                                                wire:model="hourlyInputs.{{ $row['hour_no'] }}"
                                                @disabled($report->isLocked())
                                                class="w-20 rounded-md border border-slate-300 px-2 py-1.5 text-xs text-right font-semibold" />
                                            @unless ($report->isLocked())
                                                <button type="button" wire:click="bumpHour({{ $row['hour_no'] }}, 10)"
                                                    class="shrink-0 rounded border border-slate-300 bg-slate-50 px-2 py-1.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                                    +10
                                                </button>
                                                <button type="button" wire:click="bumpHour({{ $row['hour_no'] }}, 50)"
                                                    class="shrink-0 rounded border border-slate-300 bg-slate-50 px-2 py-1.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                                    +50
                                                </button>
                                            @endunless
                                        </div>
                                        <div class="w-20 shrink-0 text-right text-xs font-semibold text-slate-600">
                                            Acc: <span class="text-slate-900 font-bold">{{ $row['acc_qty'] }}</span>
                                        </div>
                                        @if (! $report->isLocked() && $row['hour_no'] > 8)
                                            <button type="button" wire:click="removeHourlyRow({{ $row['hour_no'] }})"
                                                class="shrink-0 rounded border border-rose-300 bg-white px-2 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-50"
                                                title="Hapus Jam {{ $row['hour_no'] }}">
                                                Hapus
                                            </button>
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            @if (! $report->isLocked() && $hourlyRowCount < 24)
                                <button type="button" wire:click="addHourlyRow"
                                    class="w-full rounded-md border border-dashed border-slate-300 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                    Tambah Jam ({{ $hourlyRowCount + 1 }})
                                </button>
                            @endif
                        </div>
                    @elseif ($activeTab === 'manpower')
                        <div class="space-y-4">
                            @unless ($report->isLocked())
                                <div class="rounded-md border border-slate-200 bg-slate-50 p-3 space-y-2.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-slate-800">Assign Operator</span>
                                        <button type="button" wire:click="copyTeamFromPreviousJob"
                                            class="rounded border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                            Salin Tim dari Job Sebelumnya
                                        </button>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                        <div wire:ignore wire:key="ts-station-{{ $activeJob->id }}">
                                            <select x-init="initTomSelect($el, 'selectedStation', false)"
                                                data-tom-model="selectedStation"
                                                class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-xs">
                                                @foreach ($stations as $key => $label)
                                                    <option value="{{ $key }}" @selected($selectedStation === $key)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div wire:ignore wire:key="ts-operator-{{ $activeJob->id }}">
                                            <select x-init="initTomSelect($el, 'selectedOperatorId', false)"
                                                data-tom-model="selectedOperatorId"
                                                class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-xs">
                                                <option value="">-- Pilih Operator --</option>
                                                @foreach ($operators as $op)
                                                    <option value="{{ $op->id }}" @selected((int) $selectedOperatorId === (int) $op->id)>{{ $op->display_label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <button type="button" wire:click="addManpower"
                                            class="rounded-md bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                                            Tambah Operator
                                        </button>
                                    </div>
                                </div>
                            @endunless

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($stations as $stationKey => $stationLabel)
                                    @php
                                        $assigned = $activeJob->manpower->where('station', $stationKey);
                                    @endphp
                                    <div class="rounded-md border border-slate-200 p-3">
                                        <div class="text-xs font-bold text-slate-800 mb-2">
                                            {{ $stationLabel }} ({{ $assigned->count() }})
                                        </div>
                                        <div class="flex flex-wrap gap-1.5">
                                            @forelse ($assigned as $mp)
                                                <span class="inline-flex items-center gap-1 rounded border border-slate-300 bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-800">
                                                    {{ $mp->operator?->nickname ?? 'Operator' }}
                                                    @unless ($report->isLocked())
                                                        <button type="button" wire:click="removeManpower({{ $mp->id }})"
                                                            class="text-slate-500 hover:text-rose-700 font-bold" aria-label="Hapus">
                                                            x
                                                        </button>
                                                    @endunless
                                                </span>
                                            @empty
                                                <span class="text-xs text-slate-400">Belum ada operator</span>
                                            @endforelse
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @elseif ($activeTab === 'downtime')
                        <div class="space-y-4">
                            @unless ($report->isLocked())
                                <div class="rounded-md border border-slate-200 bg-slate-50 p-3 space-y-2.5">
                                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-1.5">
                                        @foreach ($downtimeCategories as $catKey => $catLabel)
                                            <button type="button" wire:click="$set('dtCategory', '{{ $catKey }}')"
                                                class="rounded border px-2 py-1.5 text-xs font-semibold transition
                                                {{ $dtCategory === $catKey ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 bg-white text-slate-700' }}">
                                                {{ $catLabel }}
                                            </button>
                                        @endforeach
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <input type="number" inputmode="numeric" min="1" wire:model="dtMinutes" placeholder="Menit"
                                            class="w-24 rounded-md border border-slate-300 px-2.5 py-2 text-xs" />
                                        @foreach ([5, 10, 15, 30] as $quick)
                                            <button type="button" wire:click="setQuickDowntime({{ $quick }})"
                                                class="rounded border border-slate-300 bg-white px-2.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                                +{{ $quick }}m
                                            </button>
                                        @endforeach
                                    </div>

                                    <div class="flex flex-col sm:flex-row gap-2">
                                        <input type="text" wire:model="dtReason" placeholder="Penyebab / keterangan downtime..."
                                            class="flex-1 rounded-md border border-slate-300 px-2.5 py-2 text-xs" />
                                        <button type="button" wire:click="addDowntime"
                                            class="rounded-md bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                                            Catat Downtime
                                        </button>
                                    </div>
                                </div>
                            @endunless

                            <div class="divide-y divide-slate-200 rounded-md border border-slate-200">
                                @forelse ($activeJob->downtimes as $dt)
                                    <div class="flex items-center justify-between gap-2 px-3 py-2.5">
                                        <div>
                                            <div class="text-xs font-bold text-slate-900">
                                                {{ $downtimeCategories[$dt->category] ?? strtoupper($dt->category) }} — {{ $dt->minutes }} menit
                                            </div>
                                            <div class="text-xs text-slate-600">{{ $dt->reason ?: '-' }}</div>
                                        </div>
                                        @unless ($report->isLocked())
                                            <button type="button" wire:click="removeDowntime({{ $dt->id }})"
                                                class="text-xs font-semibold text-rose-700 hover:underline">
                                                Hapus
                                            </button>
                                        @endunless
                                    </div>
                                @empty
                                    <div class="px-3 py-4 text-center text-xs text-slate-500">
                                        Tidak ada downtime tercatat.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    @elseif ($activeTab === 'ng')
                        <div class="space-y-4">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-600">Catat defect pada FG maupun sub-part. Total OK dan NG % terhitung otomatis.</span>
                                <span class="rounded border border-rose-200 bg-rose-50 px-2 py-1 font-bold text-rose-800">
                                    NG Rate: {{ number_format($ngRate, 2) }}%
                                </span>
                            </div>

                            @unless ($report->isLocked())
                                <div class="rounded-md border border-slate-200 bg-slate-50 p-3 space-y-2.5">
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Part No (FG / Sub-Part)</label>
                                            <input type="text" wire:model="ngPartNo"
                                                class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-xs" />
                                        </div>
                                        <div wire:ignore wire:key="ts-defect-{{ $activeJob->id }}">
                                            <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Jenis Defect</label>
                                            <select x-init="initTomSelect($el, 'ngDefectId', false)"
                                                data-tom-model="ngDefectId"
                                                class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-xs">
                                                <option value="">-- Pilih Defect --</option>
                                                @foreach ($defects as $defect)
                                                    <option value="{{ $defect->id }}" @selected((int) $ngDefectId === (int) $defect->id)>{{ $defect->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Qty NG (pcs)</label>
                                            <input type="number" inputmode="numeric" min="1" wire:model="ngQty" placeholder="0"
                                                class="w-full rounded-md border border-slate-300 px-2.5 py-2 text-xs" />
                                        </div>
                                    </div>
                                    <div class="flex flex-col sm:flex-row gap-2">
                                        <input type="text" wire:model="ngRemark" placeholder="Keterangan defect (opsional)..."
                                            class="flex-1 rounded-md border border-slate-300 px-2.5 py-2 text-xs" />
                                        <button type="button" wire:click="addNgDetail"
                                            class="rounded-md bg-rose-700 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-800">
                                            Catat NG
                                        </button>
                                    </div>
                                </div>
                            @endunless

                            <div class="divide-y divide-slate-200 rounded-md border border-slate-200">
                                @forelse ($activeJob->ngDetails as $ng)
                                    <div class="flex items-center justify-between gap-2 px-3 py-2.5">
                                        <div>
                                            <div class="text-xs font-bold text-slate-900">
                                                {{ $ng->defect?->name ?? '-' }} — {{ $ng->qty }} pcs
                                            </div>
                                            <div class="text-[11px] text-slate-600">
                                                Part: {{ $ng->part_no }} {{ $ng->remark ? '· ' . $ng->remark : '' }}
                                            </div>
                                        </div>
                                        @unless ($report->isLocked())
                                            <button type="button" wire:click="removeNgDetail({{ $ng->id }})"
                                                class="text-xs font-semibold text-rose-700 hover:underline">
                                                Hapus
                                            </button>
                                        @endunless
                                    </div>
                                @empty
                                    <div class="px-3 py-4 text-center text-xs text-slate-500">
                                        Tidak ada NG tercatat untuk job ini.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    @elseif ($activeTab === 'materials')
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs text-slate-600">Lot Number disimpan sebagai teks agar nol di depan dan kode panjang tidak rusak.</p>
                                @unless ($report->isLocked())
                                    <button type="button" wire:click="loadMaterialsFromBom"
                                        class="rounded-md bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                                        Muat dari BOM
                                    </button>
                                @endunless
                            </div>

                            <div class="space-y-2.5">
                                @forelse ($activeJob->materials as $mat)
                                    <div class="rounded-md border border-slate-200 bg-white p-3 space-y-2">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="text-xs font-bold text-slate-900">{{ $mat->component_part_no }}</div>
                                                <div class="text-[11px] text-slate-600 truncate">{{ $mat->component_part_name ?: '-' }}</div>
                                                @if ($mat->usage_per_unit !== null)
                                                    <div class="text-[11px] text-slate-500">
                                                        Usage: {{ (float) $mat->usage_per_unit }} / unit · Plan: {{ (float) $mat->plan_qty }}
                                                    </div>
                                                @endif
                                            </div>
                                            <span class="shrink-0 rounded border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                                Bal: {{ $mat->balance }}
                                            </span>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-2">
                                            <div>
                                                <label class="block text-[10px] font-semibold uppercase text-slate-500 mb-0.5">Lot Number (Teks)</label>
                                                <input type="text" inputmode="text"
                                                    wire:model="materialEdits.{{ $mat->id }}.lot_number"
                                                    @disabled($report->isLocked())
                                                    placeholder="Scan / ketik lot"
                                                    class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs font-mono" />
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-semibold uppercase text-slate-500 mb-0.5">Issued Qty</label>
                                                <input type="number" step="any" inputmode="decimal"
                                                    wire:model="materialEdits.{{ $mat->id }}.issued_qty"
                                                    @disabled($report->isLocked())
                                                    class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs" />
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-semibold uppercase text-slate-500 mb-0.5">Actual Usage</label>
                                                <input type="number" step="any" inputmode="decimal"
                                                    wire:model="materialEdits.{{ $mat->id }}.actual_usage"
                                                    @disabled($report->isLocked())
                                                    class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs" />
                                            </div>
                                            <div class="flex items-end gap-1.5">
                                                @unless ($report->isLocked())
                                                    <button type="button" wire:click="saveMaterialRow({{ $mat->id }})"
                                                        class="flex-1 rounded bg-emerald-700 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">
                                                        Simpan
                                                    </button>
                                                    <button type="button" wire:click="removeMaterial({{ $mat->id }})"
                                                        class="rounded border border-rose-300 px-2 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                                        Hapus
                                                    </button>
                                                @endunless
                                            </div>
                                        </div>
                                        <input type="text"
                                            wire:model="materialEdits.{{ $mat->id }}.remark"
                                            @disabled($report->isLocked())
                                            placeholder="Catatan / pengembalian material..."
                                            class="w-full rounded border border-slate-200 px-2 py-1 text-[11px]" />
                                    </div>
                                @empty
                                    <div class="rounded-md border border-dashed border-slate-300 px-3 py-5 text-center text-xs text-slate-500">
                                        Belum ada data Ten by Ten. Klik <strong>Muat dari BOM</strong> atau tambah komponen manual di bawah.
                                    </div>
                                @endforelse
                            </div>

                            @unless ($report->isLocked())
                                <div class="rounded-md border border-slate-200 bg-slate-50 p-3 space-y-2">
                                    <div class="text-xs font-bold text-slate-800">Tambah Komponen Manual</div>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                        <input type="text" wire:model="matPartNo" placeholder="Part No Komponen *" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs" />
                                        <input type="text" wire:model="matPartName" placeholder="Nama Komponen" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs" />
                                        <input type="text" inputmode="text" wire:model="matLotNumber" placeholder="Lot Number" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs font-mono" />
                                    </div>
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                        <input type="number" step="any" wire:model="matIssuedQty" placeholder="Issued Qty" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs" />
                                        <input type="number" step="any" wire:model="matActualUsage" placeholder="Actual Usage" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs" />
                                        <input type="text" wire:model="matRemark" placeholder="Remark" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs sm:col-span-1" />
                                        <button type="button" wire:click="addManualMaterial"
                                            class="rounded bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                                            Tambah
                                        </button>
                                    </div>
                                </div>
                            @endunless
                        </div>
                    @elseif ($activeTab === 'setup')
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs text-slate-600">Check Sheet Job Set Up (23 item standar). Gunakan tombol cepat untuk menghindari salah ketik.</p>
                                @unless ($report->isLocked())
                                    <div class="flex items-center gap-2">
                                        <button type="button" wire:click="setAllSetupOk"
                                            class="rounded-md border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                                            Set Semua OK
                                        </button>
                                        <button type="button" wire:click="saveSetupChecks"
                                            class="rounded-md bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                                            Simpan Setup
                                        </button>
                                    </div>
                                @endunless
                            </div>

                            <div class="divide-y divide-slate-200 rounded-md border border-slate-200">
                                @foreach ($setupItems as $itemKey => $itemLabel)
                                    @php
                                        $currentStatus = $setupInputs[$itemKey]['status'] ?? 'na';
                                    @endphp
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-3 py-2">
                                        <div class="min-w-0 flex-1">
                                            <div class="text-xs font-semibold text-slate-900">{{ $loop->iteration }}. {{ $itemLabel }}</div>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <input type="text" placeholder="Base"
                                                wire:model="setupInputs.{{ $itemKey }}.base_value"
                                                @disabled($report->isLocked())
                                                class="w-16 rounded border border-slate-300 px-1.5 py-1 text-[11px]" />
                                            <input type="text" placeholder="Actual"
                                                wire:model="setupInputs.{{ $itemKey }}.actual_value"
                                                @disabled($report->isLocked())
                                                class="w-16 rounded border border-slate-300 px-1.5 py-1 text-[11px]" />
                                            <div class="inline-flex shrink-0 rounded border border-slate-300 overflow-hidden">
                                                @foreach (['ok' => 'OK', 'ng' => 'NG', 'na' => 'N/A'] as $stVal => $stLabel)
                                                    <button type="button"
                                                        @unless ($report->isLocked())
                                                            wire:click="setSetupItemStatus('{{ $itemKey }}', '{{ $stVal }}')"
                                                        @endunless
                                                        class="px-2 py-1 text-[11px] font-semibold transition
                                                        {{ $currentStatus === $stVal
                                                            ? ($stVal === 'ok' ? 'bg-emerald-700 text-white' : ($stVal === 'ng' ? 'bg-rose-700 text-white' : 'bg-slate-700 text-white'))
                                                            : 'bg-white text-slate-600 hover:bg-slate-50' }}">
                                                        {{ $stLabel }}
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @else
                <div class="rounded-lg border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                    Pilih job di sebelah kiri atau klik <strong>Tambah Job</strong> untuk mulai mengisi laporan.
                </div>
            @endif
        </section>
    </div>
</div>
