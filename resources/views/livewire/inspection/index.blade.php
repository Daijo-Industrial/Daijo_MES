<div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8 space-y-6" wire:init="load">

    {{-- Header & Top Controls --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-zinc-900 tracking-tight flex items-center gap-2">
                <svg class="w-7 h-7 text-zinc-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Plastic Injection IPQC Inspection Reports
            </h2>
            <p class="text-sm text-zinc-500 mt-1">Daily injection quality inspections, period checks, and shift defect logs.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @can('ipqc-daily-report')
                <a href="{{ route('inspection-reports.daily-report') }}" wire:navigate
                   class="inline-flex items-center px-3.5 py-2 border border-zinc-300 shadow-sm text-sm font-semibold rounded-lg text-zinc-700 bg-white hover:bg-zinc-50 transition">
                    <svg class="w-4 h-4 mr-1.5 text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    Daily Report
                </a>
            @endcan

            <a href="{{ route('inspection-reports.dashboard') }}" wire:navigate
               class="inline-flex items-center px-3.5 py-2 border border-zinc-300 shadow-sm text-sm font-semibold rounded-lg text-zinc-700 bg-white hover:bg-zinc-50 transition">
                <svg class="w-4 h-4 mr-1.5 text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                Analytics Dashboard
            </a>

            @can('create', \App\Models\Inspection\InspectionReport::class)
                <button type="button"
                        wire:click="handleCreateClick"
                        class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-semibold rounded-lg text-white bg-zinc-900 hover:bg-zinc-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-zinc-900 transition cursor-pointer">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Create Report
                </button>
            @endcan
        </div>
    </div>

    {{-- Feedback Banners --}}
    @if (session()->has('success'))
        <div class="p-3.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between gap-2 shadow-2xs">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between gap-2 shadow-2xs">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-800">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    @endif

    {{-- Unified Toolbar & Progressive Disclosure Filter Card --}}
    <div x-data="{ filtersOpen: false }" class="bg-white rounded-xl shadow-sm border border-zinc-200 p-4 space-y-3">
        {{-- Top Row: Search, Rows, Columns, Export, Filter Toggle --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-zinc-500 uppercase">Rows:</span>
                    <select wire:model.live="perPage" class="text-sm rounded-lg border-zinc-300 shadow-sm focus:border-zinc-900 focus:ring-zinc-900 py-1.5">
                        @foreach ($perPageOptions as $opt)
                            <option value="{{ $opt }}">{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="relative w-64 md:w-80">
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search document, customer, part, machine..."
                           class="w-full text-sm rounded-lg border-zinc-300 shadow-sm pl-8 pr-8 focus:border-zinc-900 focus:ring-zinc-900 py-1.5">
                    <svg class="w-4 h-4 text-zinc-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    @if ($search !== '')
                        <button type="button" wire:click="clearSearch" class="absolute right-2 top-2 text-zinc-400 hover:text-zinc-600">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button wire:click="exportCsv" wire:loading.attr="disabled"
                        class="inline-flex items-center px-3 py-1.5 border border-zinc-300 shadow-sm text-xs font-semibold rounded-lg text-zinc-700 bg-white hover:bg-zinc-50 transition">
                    <svg class="w-3.5 h-3.5 mr-1 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    Export CSV
                </button>

                <button type="button" @click="filtersOpen = !filtersOpen"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-lg border transition shadow-sm"
                        :class="filtersOpen ? 'bg-zinc-900 text-white border-zinc-900' : 'bg-white hover:bg-zinc-50 text-zinc-800 border-zinc-300'">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                    </svg>
                    <span x-text="filtersOpen ? 'Tutup Filter' : 'Ubah Filter'">Ubah Filter</span>
                    <svg class="w-3 h-3 text-zinc-400 transition-transform duration-200" :class="filtersOpen ? 'rotate-180 text-white' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Active Filter Pills Row (Minimized Mode Summary) --}}
        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-zinc-100">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold text-zinc-400 uppercase tracking-wider flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    <span>Filter:</span>
                </span>

                {{-- Date Preset Pill --}}
                @if ($preset !== 'all' || ($filters['date_from'] && $filters['date_to']))
                    @php
                        $presetLabels = [
                            'today' => 'Today',
                            'yesterday' => 'Yesterday',
                            'this_week' => 'This Week',
                            'this_month' => 'This Month',
                            'last_month' => 'Last Month',
                            'custom' => 'Custom Range',
                        ];
                        $dateLabel = $presetLabels[$preset] ?? 'Date Range';
                        if ($filters['date_from'] && $filters['date_to']) {
                            $dateRangeStr = \Illuminate\Support\Carbon::parse($filters['date_from'])->format('d/m/Y') . ' - ' . \Illuminate\Support\Carbon::parse($filters['date_to'])->format('d/m/Y');
                        } else {
                            $dateRangeStr = $dateLabel;
                        }
                    @endphp
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-300">
                        <span class="text-zinc-500 font-normal">Tanggal:</span> {{ $dateLabel }} ({{ $dateRangeStr }})
                        <button type="button" wire:click="removeFilter('date')" class="text-zinc-400 hover:text-rose-600 ml-0.5" title="Hapus filter tanggal">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @else
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium bg-zinc-50 text-zinc-500 border border-zinc-200">
                        Semua Tanggal
                    </span>
                @endif

                {{-- Shift Window Pill --}}
                @if ($shiftWindow)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-zinc-900 text-white border border-zinc-900">
                        <span class="text-zinc-300 font-normal">Mode:</span> Shift Window (07:30)
                        <button type="button" wire:click="removeFilter('shift_window')" class="text-zinc-300 hover:text-rose-300 ml-0.5" title="Nonaktifkan Shift Window">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @endif

                {{-- Shift Pill --}}
                @if (!empty($filters['shift']))
                    @php
                        $activeShiftLabel = $shiftNames[(int) $filters['shift']] ?? ('Shift ' . $filters['shift']);
                    @endphp
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-300">
                        <span class="text-zinc-500 font-normal">Shift:</span> {{ $activeShiftLabel }}
                        <button type="button" wire:click="removeFilter('shift')" class="text-zinc-400 hover:text-rose-600 ml-0.5" title="Hapus filter shift">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @endif

                {{-- Status Pill --}}
                @if (!empty($filters['status']))
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-300">
                        <span class="text-zinc-500 font-normal">Status:</span> {{ ucfirst($filters['status']) }}
                        <button type="button" wire:click="removeFilter('status')" class="text-zinc-400 hover:text-rose-600 ml-0.5" title="Hapus filter status">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @endif

                {{-- Customer Pill --}}
                @if (!empty($filters['customer']))
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-300">
                        <span class="text-zinc-500 font-normal">Customer:</span> {{ $filters['customer'] }}
                        <button type="button" wire:click="removeFilter('customer')" class="text-zinc-400 hover:text-rose-600 ml-0.5" title="Hapus filter customer">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @endif

                {{-- Machine Number Pill --}}
                @if (!empty($filters['machine_number']))
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-300">
                        <span class="text-zinc-500 font-normal">Machine:</span> {{ $filters['machine_number'] }}
                        <button type="button" wire:click="removeFilter('machine_number')" class="text-zinc-400 hover:text-rose-600 ml-0.5" title="Hapus filter machine">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @endif

                {{-- Inspector Pill --}}
                @if (!empty($filters['inspector']))
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-300">
                        <span class="text-zinc-500 font-normal">Inspector:</span> {{ $filters['inspector'] }}
                        <button type="button" wire:click="removeFilter('inspector')" class="text-zinc-400 hover:text-rose-600 ml-0.5" title="Hapus filter inspector">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @endif

                {{-- Part Number Pill --}}
                @if (!empty($filters['part_number']))
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-300">
                        <span class="text-zinc-500 font-normal">Part:</span> {{ $filters['part_number'] }}
                        <button type="button" wire:click="removeFilter('part_number')" class="text-zinc-400 hover:text-rose-600 ml-0.5" title="Hapus filter part number">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @endif

                {{-- Document Number Pill --}}
                @if (!empty($filters['document_number']))
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-300">
                        <span class="text-zinc-500 font-normal">Doc:</span> {{ $filters['document_number'] }}
                        <button type="button" wire:click="removeFilter('document_number')" class="text-zinc-400 hover:text-rose-600 ml-0.5" title="Hapus filter dokumen">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @endif
            </div>

            @if ($this->hasActiveFilters)
                <button type="button" wire:click="clearFilters"
                        class="px-2.5 py-1 text-xs font-semibold text-zinc-600 hover:text-rose-600 hover:bg-rose-50 border border-dashed border-zinc-300 rounded-lg transition ml-auto"
                        title="Reset semua filter ke default (This Month)">
                    Reset All
                </button>
            @endif
        </div>

        {{-- Expanded Mode Panel --}}
        <div x-show="filtersOpen" x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-1"
             class="pt-3 border-t border-zinc-100 space-y-4">

            {{-- Quick Date Presets Row (Client-side draft until Apply Filter) --}}
            <div id="inspection-quick-presets" class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold text-zinc-500 uppercase flex items-center gap-1 mr-1">
                    <svg class="w-3.5 h-3.5 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>Preset Tanggal:</span>
                </span>
                @php
                    $presetBase = 'px-3 py-1.5 text-xs rounded-lg border transition cursor-pointer select-none';
                    $presetActive = 'bg-zinc-900 text-white border-zinc-900 shadow-sm font-bold';
                    $presetInactive = 'bg-zinc-50 text-zinc-700 border-zinc-200 hover:bg-zinc-100 font-semibold';
                    $datePresetOptions = [
                        'today' => 'Today',
                        'yesterday' => 'Yesterday',
                        'this_week' => 'This Week',
                        'this_month' => 'This Month',
                        'last_month' => 'Last Month',
                        'custom' => 'Custom Range',
                        'all' => 'All Dates',
                    ];
                @endphp
                @foreach ($datePresetOptions as $presetKey => $presetLabel)
                    <button type="button"
                            data-preset="{{ $presetKey }}"
                            onclick="setDatePreset('{{ $presetKey }}')"
                            class="{{ $presetBase }} {{ $preset === $presetKey ? $presetActive : $presetInactive }}">
                        {{ $presetLabel }}
                    </button>
                @endforeach

                <label for="insp-filter-shift-window"
                       class="sm:ml-auto inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-zinc-200 bg-zinc-50 hover:bg-zinc-100 cursor-pointer select-none transition">
                    <span class="relative inline-flex items-center">
                        <input id="insp-filter-shift-window"
                               type="checkbox"
                               role="switch"
                               wire:model="draftShiftWindow"
                               class="sr-only peer">
                        <span class="w-9 h-5 bg-zinc-300 rounded-full peer peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-zinc-400 peer-checked:bg-zinc-900 transition-colors after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-zinc-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-full peer-checked:after:border-white"></span>
                    </span>
                    <span class="text-xs font-semibold text-zinc-700">Shift Window (07:30)</span>
                </label>
            </div>

            {{-- Inputs Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                {{-- Date From --}}
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Tanggal Mulai</label>
                    <input type="date" id="insp-filter-date-from" wire:model="draftFilters.date_from"
                           oninput="handleCustomDateInput()"
                           class="w-full text-xs rounded-lg border-zinc-300 py-2 focus:ring-zinc-900 focus:border-zinc-900 min-h-[38px]">
                </div>

                {{-- Date To --}}
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Tanggal Selesai</label>
                    <input type="date" id="insp-filter-date-to" wire:model="draftFilters.date_to"
                           oninput="handleCustomDateInput()"
                           class="w-full text-xs rounded-lg border-zinc-300 py-2 focus:ring-zinc-900 focus:border-zinc-900 min-h-[38px]">
                </div>

                {{-- Shift --}}
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Shift</label>
                    <select wire:model="draftFilters.shift"
                            class="w-full text-xs rounded-lg border-zinc-300 py-2 focus:ring-zinc-900 focus:border-zinc-900 min-h-[38px]">
                        <option value="">Semua Shift</option>
                        @foreach ($shiftOptions as $opt)
                            <option value="{{ $opt }}">{{ $shiftNames[$opt] ?? ('Shift ' . $opt) }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Status --}}
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Status Laporan</label>
                    <select wire:model="draftFilters.status"
                            class="w-full text-xs rounded-lg border-zinc-300 py-2 focus:ring-zinc-900 focus:border-zinc-900 min-h-[38px]">
                        <option value="">Semua Status</option>
                        <option value="draft">Draft</option>
                        <option value="submitted">Submitted</option>
                    </select>
                </div>

                {{-- Customer --}}
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Customer</label>
                    <select wire:model="draftFilters.customer"
                            class="w-full text-xs rounded-lg border-zinc-300 py-2 focus:ring-zinc-900 focus:border-zinc-900 min-h-[38px]">
                        <option value="">Semua Customer</option>
                        @foreach ($customerOptions as $opt)
                            <option value="{{ $opt }}">{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Machine Number --}}
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Machine No</label>
                    <select wire:model="draftFilters.machine_number"
                            class="w-full text-xs rounded-lg border-zinc-300 py-2 focus:ring-zinc-900 focus:border-zinc-900 min-h-[38px]">
                        <option value="">Semua Mesin</option>
                        @foreach ($machineOptions as $opt)
                            <option value="{{ $opt }}">{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Inspector --}}
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Inspector</label>
                    <select wire:model="draftFilters.inspector"
                            class="w-full text-xs rounded-lg border-zinc-300 py-2 focus:ring-zinc-900 focus:border-zinc-900 min-h-[38px]">
                        <option value="">Semua Inspector</option>
                        @foreach ($inspectorOptions as $opt)
                            <option value="{{ $opt }}">{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Part Number --}}
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Part Number</label>
                    <input type="text" wire:model="draftFilters.part_number" placeholder="Nomor part..."
                           class="w-full text-xs rounded-lg border-zinc-300 py-2 focus:ring-zinc-900 focus:border-zinc-900 min-h-[38px]">
                </div>

                {{-- Document Number --}}
                <div class="sm:col-span-2 lg:col-span-2">
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Nomor Dokumen</label>
                    <input type="text" wire:model="draftFilters.document_number" placeholder="Nomor dokumen laporan..."
                           class="w-full text-xs rounded-lg border-zinc-300 py-2 focus:ring-zinc-900 focus:border-zinc-900 min-h-[38px]">
                </div>
            </div>

            {{-- Action Buttons: Apply & Reset --}}
            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-zinc-100">
                <button type="button" @click="filtersOpen = false" wire:click="clearFilters"
                        class="px-4 py-2 border border-zinc-300 text-xs font-semibold text-zinc-700 bg-white hover:bg-zinc-50 rounded-lg shadow-sm transition">
                    Reset Filter
                </button>
                <button type="button" @click="filtersOpen = false" wire:click="applyFilters"
                        class="inline-flex items-center gap-1.5 px-5 py-2 bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-bold rounded-lg shadow-sm transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Apply Filter</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Table Card --}}
    <div class="bg-white rounded-xl shadow-sm border border-zinc-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full table-fixed divide-y divide-zinc-200 text-xs">
                <thead class="bg-zinc-50">
                    <tr>
                        <th scope="col" style="width: 12%;"
                            class="px-2 py-2.5 text-left text-[11px] font-semibold text-zinc-700 uppercase tracking-wider cursor-pointer select-none hover:text-zinc-900"
                            wire:click="sortBy('id')">
                            <div class="flex items-center gap-1">
                                <span>Document</span>
                                @if ($sortField === 'id')
                                    <svg class="w-3 h-3 text-zinc-800 transition-transform {{ $sortDir === 'asc' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                @endif
                            </div>
                        </th>

                        <th scope="col" style="width: 9%;"
                            class="px-2 py-2.5 text-left text-[11px] font-semibold text-zinc-700 uppercase tracking-wider select-none">
                            <div class="flex items-center gap-1">
                                <button type="button" wire:click="sortBy('inspection_date')" class="inline-flex items-center gap-0.5 hover:text-zinc-900 cursor-pointer uppercase">
                                    <span>Date</span>
                                    @if ($sortField === 'inspection_date')
                                        <svg class="w-3 h-3 text-zinc-800 transition-transform {{ $sortDir === 'asc' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    @endif
                                </button>
                                <span class="text-zinc-300">/</span>
                                <button type="button" wire:click="sortBy('shift')" class="inline-flex items-center gap-0.5 hover:text-zinc-900 cursor-pointer uppercase" title="Sort by Shift">
                                    <span>S</span>
                                    @if ($sortField === 'shift')
                                        <svg class="w-3 h-3 text-zinc-800 transition-transform {{ $sortDir === 'asc' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    @endif
                                </button>
                            </div>
                        </th>

                        <th scope="col" style="width: 7%;"
                            class="px-2 py-2.5 text-left text-[11px] font-semibold text-zinc-700 uppercase tracking-wider cursor-pointer select-none hover:text-zinc-900"
                            wire:click="sortBy('machine_number')">
                            <div class="flex items-center gap-1">
                                <span>Machine</span>
                                @if ($sortField === 'machine_number')
                                    <svg class="w-3 h-3 text-zinc-800 transition-transform {{ $sortDir === 'asc' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                @endif
                            </div>
                        </th>

                        <th scope="col" style="width: 12%;"
                            class="px-2 py-2.5 text-left text-[11px] font-semibold text-zinc-700 uppercase tracking-wider select-none">
                            <div class="flex items-center gap-1">
                                <button type="button" wire:click="sortBy('part_number')" class="inline-flex items-center gap-0.5 hover:text-zinc-900 cursor-pointer uppercase">
                                    <span>Part</span>
                                    @if ($sortField === 'part_number')
                                        <svg class="w-3 h-3 text-zinc-800 transition-transform {{ $sortDir === 'asc' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    @endif
                                </button>
                                <span class="text-zinc-300">/</span>
                                <button type="button" wire:click="sortBy('customer')" class="inline-flex items-center gap-0.5 hover:text-zinc-900 cursor-pointer uppercase">
                                    <span>Cust</span>
                                    @if ($sortField === 'customer')
                                        <svg class="w-3 h-3 text-zinc-800 transition-transform {{ $sortDir === 'asc' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    @endif
                                </button>
                            </div>
                        </th>

                        <th scope="col" style="width: 8%;"
                            class="px-1.5 py-2.5 text-left text-[11px] font-semibold text-zinc-700 uppercase tracking-wider">
                            Cycle (s)
                        </th>

                        <th scope="col" style="width: 8%;"
                            class="px-1.5 py-2.5 text-left text-[11px] font-semibold text-zinc-700 uppercase tracking-wider">
                            Periods
                        </th>

                        <th scope="col" style="width: 6%;"
                            class="px-1.5 py-2.5 text-right text-[11px] font-semibold text-zinc-700 uppercase tracking-wider cursor-pointer select-none hover:text-zinc-900"
                            wire:click="sortBy('output_quantity')">
                            <div class="flex items-center justify-end gap-1">
                                <span>Output</span>
                                @if ($sortField === 'output_quantity')
                                    <svg class="w-3 h-3 text-zinc-800 transition-transform {{ $sortDir === 'asc' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                @endif
                            </div>
                        </th>

                        <th scope="col" style="width: 6%;"
                            class="px-1.5 py-2.5 text-right text-[11px] font-semibold text-zinc-700 uppercase tracking-wider cursor-pointer select-none hover:text-zinc-900"
                            wire:click="sortBy('reject_quantity')">
                            <div class="flex items-center justify-end gap-1">
                                <span>Reject</span>
                                @if ($sortField === 'reject_quantity')
                                    <svg class="w-3 h-3 text-zinc-800 transition-transform {{ $sortDir === 'asc' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                @endif
                            </div>
                        </th>

                        <th scope="col" style="width: 7%;"
                            class="px-1 py-2.5 text-center text-[11px] font-semibold text-zinc-700 uppercase tracking-wider">
                            Gates NG
                        </th>

                        <th scope="col" style="width: 6%;"
                            class="px-1 py-2.5 text-center text-[11px] font-semibold text-zinc-700 uppercase tracking-wider">
                            Sign
                        </th>

                        <th scope="col" style="width: 8%;"
                            class="px-1 py-2.5 text-left text-[11px] font-semibold text-zinc-700 uppercase tracking-wider">
                            Status
                        </th>

                        <th scope="col" style="width: 11%;"
                            class="px-1.5 py-2.5 text-right text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-zinc-200 bg-white" wire:loading.class="opacity-50">
                    @if (!$ready)
                        {{-- Skeleton loading state --}}
                        @for ($i = 0; $i < min($perPage, 8); $i++)
                            <tr class="animate-pulse">
                                <td class="px-2 py-2.5"><div class="h-4 bg-zinc-200 rounded w-full"></div></td>
                                <td class="px-2 py-2.5"><div class="h-4 bg-zinc-200 rounded w-full"></div></td>
                                <td class="px-2 py-2.5"><div class="h-4 bg-zinc-200 rounded w-10"></div></td>
                                <td class="px-2 py-2.5"><div class="h-4 bg-zinc-200 rounded w-full"></div></td>
                                <td class="px-1.5 py-2.5"><div class="h-4 bg-zinc-200 rounded w-12"></div></td>
                                <td class="px-1.5 py-2.5"><div class="h-4 bg-zinc-200 rounded w-16"></div></td>
                                <td class="px-1.5 py-2.5"><div class="h-4 bg-zinc-200 rounded w-10 ml-auto"></div></td>
                                <td class="px-1.5 py-2.5"><div class="h-4 bg-zinc-200 rounded w-10 ml-auto"></div></td>
                                <td class="px-1.5 py-2.5"><div class="h-4 bg-zinc-200 rounded w-10 mx-auto"></div></td>
                                <td class="px-1 py-2.5"><div class="h-4 bg-zinc-200 rounded w-12 mx-auto"></div></td>
                                <td class="px-1.5 py-2.5"><div class="h-4 bg-zinc-200 rounded w-14"></div></td>
                                <td class="px-2 py-2.5 text-right"><div class="h-6 bg-zinc-200 rounded w-14 ml-auto"></div></td>
                            </tr>
                        @endfor
                    @else
                        @forelse ($reports as $r)
                            @php
                                $row = $matrixById[$r->id] ?? [];
                                $shiftId = (int) $r->shift;
                                $shiftLabel = $row['shift_name'] ?? ($shiftNames[$shiftId] ?? ('Shift ' . $shiftId));
                                $stdCycle = $row['std_cycle_time'] ?? null;
                                $avgActualCycle = $row['avg_actual_cycle_time'] ?? null;
                                $periodsFilled = $row['periods_filled'] ?? [];
                                $outputQty = (int) ($row['output_quantity'] ?? 0);
                                $rejectQty = (int) ($row['reject_quantity'] ?? 0);
                                $rejectRate = (float) ($row['reject_rate'] ?? 0);
                                $fpiNg = (int) ($row['fpi_ng_count'] ?? 0);
                                $dimNg = (int) ($row['dim_ng_count'] ?? 0);
                                $sampleNg = (int) ($row['sample_ng_count'] ?? 0);
                                $pkgNg = (int) ($row['pkg_ng_count'] ?? 0);
                                $gatesNg = $fpiNg + $dimNg + $sampleNg + $pkgNg;
                                $gateTitle = "FPI NG: {$fpiNg} | Dim NG: {$dimNg} | Sampling NG: {$sampleNg} | Packaging NG: {$pkgNg}";
                                $sigs = $row['signatures'] ?? ['inspector' => false, 'leader' => false, 'head' => false];
                            @endphp
                            <tr class="hover:bg-zinc-50 transition" wire:key="report-{{ $r->id }}">
                                {{-- 1. Document + Inspector --}}
                                <td class="px-2 py-2.5 align-top">
                                    @can('view', $r)
                                        <a href="{{ route('inspection-reports.show', $r->id) }}" wire:navigate
                                           class="block font-mono text-[11px] font-semibold text-zinc-900 hover:underline truncate"
                                           title="{{ $r->document_number }}">
                                            {{ $r->document_number }}
                                        </a>
                                    @else
                                        <span class="block font-mono text-[11px] font-semibold text-zinc-900 truncate"
                                              title="{{ $r->document_number }}">
                                            {{ $r->document_number }}
                                        </span>
                                    @endcan
                                    <div class="text-[11px] text-zinc-500 truncate" title="{{ $r->inspector }}">
                                        {{ $r->inspector ?: '-' }}
                                    </div>
                                </td>

                                {{-- 2. Date & Shift --}}
                                <td class="px-2 py-2.5 align-top whitespace-nowrap">
                                    <div class="text-[11px] font-medium text-zinc-800">
                                        {{ $r->inspection_date ? \Illuminate\Support\Carbon::parse($r->inspection_date)->format('Y-m-d') : '-' }}
                                    </div>
                                    <span class="mt-0.5 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-zinc-100 text-zinc-800 border border-zinc-200"
                                          title="{{ $shiftLabel }}">
                                        S{{ $shiftId }}
                                    </span>
                                </td>

                                {{-- 3. Machine --}}
                                <td class="px-2 py-2.5 align-top font-mono text-[11px] font-medium text-zinc-800 truncate"
                                    title="{{ $r->machine_number }}">
                                    {{ $r->machine_number ?: '-' }}
                                </td>

                                {{-- 4. Part / Customer --}}
                                <td class="px-2 py-2.5 align-top">
                                    <div class="text-[11px] font-semibold text-zinc-900 truncate"
                                         title="{{ $r->part_name ?: $r->part_number }}">
                                        {{ $r->part_number ?: '-' }}
                                    </div>
                                    <div class="text-[11px] text-zinc-500 truncate"
                                         title="{{ $r->customer }}">
                                        {{ $r->customer ?: '-' }}
                                    </div>
                                </td>

                                {{-- 5. Cycle (s) --}}
                                <td class="px-1.5 py-2.5 align-top whitespace-nowrap">
                                    <div class="text-[10px] font-mono font-medium text-zinc-800" title="Standard Cycle Time (s)">
                                        Std {{ $stdCycle !== null ? \App\Models\Inspection\InspectionReport::formatCycleTime($stdCycle) . 's' : '-' }}
                                    </div>
                                    <div class="text-[10px] font-mono text-zinc-500" title="Average Actual Cycle Time (s)">
                                        Act {{ $avgActualCycle !== null ? \App\Models\Inspection\InspectionReport::formatCycleTime($avgActualCycle) . 's' : '-' }}
                                    </div>
                                </td>

                                {{-- 6. Periods (P1-P4) --}}
                                <td class="px-1 py-2.5 align-top">
                                    <div class="flex items-center gap-0.5">
                                        @foreach ([1, 2, 3, 4] as $p)
                                            @php
                                                $filled = in_array($p, $periodsFilled, true);
                                            @endphp
                                            <span class="inline-flex items-center justify-center w-3.5 h-3.5 rounded text-[9px] font-semibold border {{ $filled ? 'bg-zinc-900 text-white border-zinc-900' : 'bg-zinc-50 text-zinc-400 border-zinc-200' }}"
                                                  title="Period {{ $p }}: {{ $filled ? 'Filled' : 'Empty' }}">
                                                {{ $p }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>

                                {{-- 7. Output --}}
                                <td class="px-1.5 py-2.5 align-top text-right whitespace-nowrap">
                                    <div class="text-[11px] font-mono font-semibold text-zinc-900">
                                        {{ number_format($outputQty) }}
                                    </div>
                                </td>

                                {{-- 8. Reject --}}
                                <td class="px-1.5 py-2.5 align-top text-right whitespace-nowrap">
                                    <div class="text-[11px] font-mono font-semibold {{ $rejectQty > 0 ? 'text-rose-700' : 'text-zinc-700' }}">
                                        {{ number_format($rejectQty) }}
                                    </div>
                                    <div class="text-[10px] font-mono {{ $rejectRate > 0 ? 'text-rose-600' : 'text-zinc-400' }}">
                                        {{ number_format($rejectRate, 1) }}%
                                    </div>
                                </td>

                                {{-- 9. Gates NG --}}
                                <td class="px-1 py-2.5 align-top text-center whitespace-nowrap">
                                    @if ($gatesNg > 0)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-800 border border-rose-200"
                                              title="{{ $gateTitle }}">
                                            {{ $gatesNg }} NG
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200"
                                              title="{{ $gateTitle }}">
                                            OK
                                        </span>
                                    @endif
                                </td>

                                {{-- 10. Sign (I/L/H) --}}
                                <td class="px-1 py-2.5 align-top">
                                    <div class="flex items-center justify-center gap-0.5">
                                        @foreach (['I' => ['key' => 'inspector', 'label' => 'Inspector'], 'L' => ['key' => 'leader', 'label' => 'Leader'], 'H' => ['key' => 'head', 'label' => 'Head']] as $abbr => $meta)
                                            @php
                                                $signed = (bool) ($sigs[$meta['key']] ?? false);
                                            @endphp
                                            <span class="inline-flex items-center justify-center w-3.5 h-3.5 rounded text-[9px] font-semibold border {{ $signed ? 'bg-emerald-50 text-emerald-800 border-emerald-300' : 'bg-zinc-50 text-zinc-400 border-zinc-200' }}"
                                                  title="{{ $meta['label'] }}: {{ $signed ? 'Signed' : 'Unsigned' }}">
                                                {{ $abbr }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>

                                {{-- 11. Status --}}
                                <td class="px-1 py-2.5 align-top whitespace-nowrap">
                                    @if ($r->status === 'draft')
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-300">
                                            Draft
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-300">
                                            Submitted
                                        </span>
                                    @endif
                                </td>

                                {{-- 12. Actions --}}
                                <td class="px-1.5 py-2.5 align-top text-right whitespace-nowrap">
                                    @if ($r->status === 'draft')
                                        <div class="inline-flex items-center gap-0.5 justify-end">
                                            @can('update', $r)
                                                <a href="{{ route('inspection-reports.edit', $r->id) }}" wire:navigate
                                                   class="inline-flex items-center px-1.5 py-0.5 bg-amber-100 hover:bg-amber-200 text-amber-900 font-semibold rounded text-[11px] transition">
                                                    Lanjutkan
                                                </a>
                                            @endcan
                                            @can('delete', $r)
                                                <button type="button"
                                                        wire:click="deleteDraft({{ $r->id }})"
                                                        wire:confirm="Apakah Anda yakin ingin menghapus draft laporan {{ $r->document_number }} ini? Seluruh data yang belum disubmit akan dihapus permanen."
                                                        class="inline-flex items-center p-1 text-rose-600 hover:text-rose-800 hover:bg-rose-50 border border-transparent hover:border-rose-200 rounded transition cursor-pointer"
                                                        title="Hapus Draft">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                    <span class="sr-only">Hapus</span>
                                                </button>
                                            @endcan
                                        </div>
                                    @else
                                        @can('view', $r)
                                            <a href="{{ route('inspection-reports.show', $r->id) }}" wire:navigate
                                               class="inline-flex items-center px-2 py-0.5 bg-zinc-100 text-zinc-800 hover:bg-zinc-200 font-semibold rounded text-[11px] transition">
                                                View
                                            </a>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="px-4 py-8 text-center text-sm text-zinc-500">
                                    <svg class="mx-auto h-8 w-8 text-zinc-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    No inspection reports found matching your criteria.
                                </td>
                            </tr>
                        @endforelse
                    @endif
                </tbody>
            </table>
        </div>

        @if ($ready && $reports->hasPages())
            <div class="px-4 py-3 border-t border-zinc-200 bg-zinc-50">
                {{ $reports->links() }}
            </div>
        @endif
    </div>

    {{-- Draft Continuation Modal --}}
    @if ($showDraftModal && $pendingDraftInfo)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            {{-- Backdrop --}}
            <div class="fixed inset-0 bg-zinc-900/50 backdrop-blur-xs transition-opacity"
                 wire:click="$set('showDraftModal', false)"></div>

            <div class="relative bg-white rounded-xl shadow-xl border border-zinc-200 max-w-sm w-full p-5 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-0.5">
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-amber-100 text-amber-900 border border-amber-200">
                            Draft Ditemukan
                        </span>
                        <h3 class="text-base font-bold text-zinc-900">Lanjutkan Draft Laporan?</h3>
                    </div>
                    <button type="button"
                            wire:click="$set('showDraftModal', false)"
                            class="text-zinc-400 hover:text-zinc-600 rounded p-1 -mr-1 -mt-1 hover:bg-zinc-100 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Compact Draft Pill --}}
                <div class="p-3 bg-zinc-50 border border-zinc-200 rounded-lg text-xs space-y-1">
                    <div class="flex items-center justify-between font-bold text-zinc-900">
                        <span class="truncate">{{ $pendingDraftInfo['part_number'] }}</span>
                        <span class="font-mono text-zinc-500 font-normal ml-2 flex-shrink-0">{{ $pendingDraftInfo['document_number'] }}</span>
                    </div>
                    <div class="text-zinc-500 flex items-center gap-2 flex-wrap">
                        <span>Mesin {{ $pendingDraftInfo['machine_number'] }}</span>
                        <span>&bull;</span>
                        <span>Shift {{ $pendingDraftInfo['shift'] }}</span>
                        <span>&bull;</span>
                        <span>{{ $pendingDraftInfo['updated_at'] }}</span>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <button type="button"
                            wire:click="startNewReport"
                            class="w-full px-3 py-2 rounded-lg border border-zinc-300 bg-white text-zinc-700 text-xs font-semibold hover:bg-zinc-100 transition text-center">
                        Mulai Laporan Baru
                    </button>
                    <button type="button"
                            wire:click="continueDraft"
                            class="w-full px-3 py-2 rounded-lg bg-zinc-900 text-white text-xs font-semibold hover:bg-zinc-800 transition shadow-xs text-center">
                        Lanjutkan Draft
                    </button>
                </div>

                @if (!empty($pendingDraftInfo['id']))
                    <div class="pt-1.5 text-center border-t border-zinc-100">
                        <button type="button"
                                wire:click="deleteDraft({{ $pendingDraftInfo['id'] }})"
                                wire:confirm="Hapus draft laporan {{ $pendingDraftInfo['document_number'] }} ini?"
                                class="text-xs text-rose-600 hover:text-rose-800 hover:underline inline-flex items-center gap-1 font-medium">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            <span>Hapus Draft Ini</span>
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <script>
        function formatLocalDateYmd(date) {
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, '0');
            const d = String(date.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }

        function handleCustomDateInput() {
            if (window.__settingDatePreset) {
                return;
            }
            setDatePreset('custom');
        }

        function setDatePreset(preset) {
            const activeClasses = ['bg-zinc-900', 'text-white', 'border-zinc-900', 'shadow-sm', 'font-bold'];
            const inactiveClasses = ['bg-zinc-50', 'text-zinc-700', 'border-zinc-200', 'hover:bg-zinc-100', 'font-semibold'];

            const container = document.getElementById('inspection-quick-presets');
            if (container) {
                container.querySelectorAll('button[data-preset]').forEach(btn => {
                    const isMatch = btn.getAttribute('data-preset') === preset;
                    btn.classList.remove(...(isMatch ? inactiveClasses : activeClasses));
                    btn.classList.add(...(isMatch ? activeClasses : inactiveClasses));
                });
            }

            if (preset === 'custom') {
                return;
            }

            const fromInput = document.getElementById('insp-filter-date-from');
            const toInput = document.getElementById('insp-filter-date-to');
            const now = new Date();
            let fromVal = '';
            let toVal = '';

            if (preset === 'today') {
                fromVal = toVal = formatLocalDateYmd(now);
            } else if (preset === 'yesterday') {
                const y = new Date(now);
                y.setDate(now.getDate() - 1);
                fromVal = toVal = formatLocalDateYmd(y);
            } else if (preset === 'this_week') {
                const day = now.getDay();
                const diffToMonday = day === 0 ? -6 : 1 - day;
                const monday = new Date(now);
                monday.setDate(now.getDate() + diffToMonday);
                const sunday = new Date(monday);
                sunday.setDate(monday.getDate() + 6);
                fromVal = formatLocalDateYmd(monday);
                toVal = formatLocalDateYmd(sunday);
            } else if (preset === 'this_month') {
                const start = new Date(now.getFullYear(), now.getMonth(), 1);
                const end = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                fromVal = formatLocalDateYmd(start);
                toVal = formatLocalDateYmd(end);
            } else if (preset === 'last_month') {
                const start = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                const end = new Date(now.getFullYear(), now.getMonth(), 0);
                fromVal = formatLocalDateYmd(start);
                toVal = formatLocalDateYmd(end);
            }

            window.__settingDatePreset = true;
            try {
                if (fromInput) {
                    fromInput.value = fromVal;
                    fromInput.dispatchEvent(new Event('input', { bubbles: true }));
                }
                if (toInput) {
                    toInput.value = toVal;
                    toInput.dispatchEvent(new Event('input', { bubbles: true }));
                }
            } finally {
                window.__settingDatePreset = false;
            }
        }
    </script>
</div>
