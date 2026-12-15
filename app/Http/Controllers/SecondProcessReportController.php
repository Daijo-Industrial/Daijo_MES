<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\FirstPieceInspection;
use App\Models\IpqcInspection;
use App\Models\MasterBusinessPartner;
use App\Models\MasterCustomerDelivery;
use App\Models\MasterListItem;
use App\Models\SecondProcessDefectAlias;
use App\Models\SecondProcessDefectCatalog;
use App\Models\SecondProcessNgRecord;
use App\Models\SecondProcessReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SecondProcessReportController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', SecondProcessReport::class);

        $today = now('Asia/Jakarta')->toDateString();
        $yesterday = now('Asia/Jakarta')->subDay()->toDateString();
        $thisWeekStart = now('Asia/Jakarta')->startOfWeek()->toDateString();
        $thisMonthStart = now('Asia/Jakarta')->startOfMonth()->toDateString();
        $lastMonthStart = now('Asia/Jakarta')->subMonth()->startOfMonth()->toDateString();
        $lastMonthEnd = now('Asia/Jakarta')->subMonth()->endOfMonth()->toDateString();

        $preset = $request->query('preset') ?: $request->input('preset');
        $rawDateFrom = $request->filled('date_from') ? (string) $request->input('date_from') : null;
        $rawDateTo = $request->filled('date_to') ? (string) $request->input('date_to') : null;

        $presetDates = [
            'today' => [$today, $today],
            'yesterday' => [$yesterday, $yesterday],
            'this_week' => [$thisWeekStart, $today],
            'this_month' => [$thisMonthStart, $today],
            'last_month' => [$lastMonthStart, $lastMonthEnd],
        ];

        if ($preset === 'all') {
            $activePreset = null;
            $dateFrom = null;
            $dateTo = null;
            $request->merge(['preset' => 'all', 'date_from' => null, 'date_to' => null]);
        } elseif (isset($presetDates[$preset])) {
            [$pFrom, $pTo] = $presetDates[$preset];
            // If explicit custom dates were provided that differ from preset, treat as custom
            if (($rawDateFrom && $rawDateFrom !== $pFrom) || ($rawDateTo && $rawDateTo !== $pTo)) {
                $activePreset = 'custom';
                $preset = 'custom';
                $dateFrom = $rawDateFrom;
                $dateTo = $rawDateTo;
                $request->merge(['preset' => 'custom', 'date_from' => $dateFrom, 'date_to' => $dateTo]);
            } else {
                $activePreset = $preset;
                $dateFrom = $pFrom;
                $dateTo = $pTo;
                $request->merge(['preset' => $preset, 'date_from' => $dateFrom, 'date_to' => $dateTo]);
            }
        } elseif ($preset === 'custom' || $rawDateFrom || $rawDateTo) {
            $activePreset = 'custom';
            $preset = 'custom';
            $dateFrom = $rawDateFrom;
            $dateTo = $rawDateTo;
            $request->merge(['preset' => 'custom', 'date_from' => $dateFrom, 'date_to' => $dateTo]);
        } else {
            // Default when user first lands on index: This Month
            $activePreset = 'this_month';
            $preset = 'this_month';
            $dateFrom = $thisMonthStart;
            $dateTo = $today;
            $request->merge(['preset' => 'this_month', 'date_from' => $dateFrom, 'date_to' => $dateTo]);
        }

        $query = SecondProcessReport::with(['session.workOrder']);

        // Date range filter
        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }

        // Discrete filters
        if ($request->filled('shift')) {
            $query->where('shift', $request->shift);
        }
        if ($request->filled('process_prod')) {
            $query->where('process_prod', $request->process_prod);
        }
        if ($request->filled('unit_line')) {
            $lineVal = $request->unit_line;
            $spLines = config('mes.sp_lines', []);
            $possibleValues = [$lineVal];
            if (isset($spLines[$lineVal])) {
                $possibleValues[] = $spLines[$lineVal];
            }
            $matchedSlug = array_search($lineVal, $spLines, true);
            if ($matchedSlug !== false) {
                $possibleValues[] = $matchedSlug;
            }
            $query->whereIn('unit_line', array_unique($possibleValues));
        }

        // Industry / Sector Filter (Automotive, Electronics, Moulding, General)
        $selectedIndustry = $request->filled('industry') ? strtoupper(trim($request->input('industry'))) : null;
        if ($selectedIndustry && in_array($selectedIndustry, [
            MasterBusinessPartner::INDUSTRY_AUTOMOTIVE,
            MasterBusinessPartner::INDUSTRY_ELECTRONICS,
            MasterBusinessPartner::INDUSTRY_MOULDING,
            MasterBusinessPartner::INDUSTRY_GENERAL,
        ], true)) {
            $customerNames = MasterBusinessPartner::where('industry', $selectedIndustry)->pluck('bp_name')->all();
            $query->whereIn('customer', $customerNames);
        }

        if ($request->filled('customer')) {
            $custVal = trim($request->customer);
            $query->where(function ($q) use ($custVal) {
                $q->where('customer', $custVal)
                    ->orWhereRaw('TRIM(customer) = ?', [$custVal]);
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Data source filter (all, digital sessions, manual reports)
        if ($request->filled('source')) {
            if ($request->source === 'digital') {
                $query->whereNotNull('sp_production_session_id');
            } elseif ($request->source === 'manual') {
                $query->whereNull('sp_production_session_id');
            }
        }

        // Keyword search (model, part_number, customer, part_name)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('model', 'LIKE', "%{$search}%")
                    ->orWhere('part_number', 'LIKE', "%{$search}%")
                    ->orWhere('customer', 'LIKE', "%{$search}%")
                    ->orWhere('part_name', 'LIKE', "%{$search}%");
            });
        }

        // Sisa Input status filter (all, open, reconciled, has_sisa, deficit, ideal)
        $sisaFilter = $request->input('sisa_filter');
        if ($request->filled('sisa_filter')) {
            $query->applySisaFilter($sisaFilter);
        }

        // Summary stats from filtered query (before pagination)
        $summary = (clone $query)->selectRaw('
            COUNT(*) as total_reports,
            COALESCE(SUM(jumlah_output), 0) as total_output,
            COALESCE(SUM(jumlah_ok), 0) as total_ok,
            COALESCE(SUM(jumlah_ng), 0) as total_ng
        ')->first();

        // Calculate Open Sisa (uncovered leftover WIP material)
        $openSisaQuery = clone $query;
        if ($sisaFilter !== 'open') {
            $openSisaQuery->applySisaFilter('open');
        }
        $summary->total_sisa_input = (int) $openSisaQuery->sum('sisa_input');

        $reports = $query->orderBy('date', 'desc')->paginate(25)->withQueryString();

        $customers = SecondProcessReport::query()
            ->whereNotNull('customer')
            ->whereRaw("TRIM(customer) != ''")
            ->selectRaw('DISTINCT TRIM(customer) as customer')
            ->orderBy('customer')
            ->pluck('customer');

        $industries = [
            'AUTOMOTIVE' => 'Automotive',
            'ELECTRONICS' => 'Electronics',
            'MOULDING' => 'Moulding',
            'GENERAL' => 'General',
        ];

        $industryMap = MasterBusinessPartner::query()
            ->jakartaBranch()
            ->where(function ($q) {
                $q->where('group_code', '100')
                    ->orWhere('category', MasterBusinessPartner::CATEGORY_CUSTOMER);
            })
            ->whereNotNull('industry')
            ->where('industry', '!=', MasterBusinessPartner::INDUSTRY_MOULDING)
            ->pluck('industry', 'bp_name')
            ->all();

        return view('second_process.index', compact(
            'reports',
            'summary',
            'customers',
            'industries',
            'selectedIndustry',
            'industryMap',
            'activePreset',
            'sisaFilter',
            'dateFrom',
            'dateTo',
            'today',
            'yesterday',
            'thisWeekStart',
            'thisMonthStart',
            'lastMonthStart',
            'lastMonthEnd'
        ));
    }

    public function create(Request $request)
    {
        $this->authorize('create', SecondProcessReport::class);

        $report = new SecondProcessReport;

        // Auto-fill from dashboard parameters
        if ($request->has('unit_line')) {
            $report->unit_line = $request->input('unit_line');
        }
        if ($request->has('shift')) {
            $report->shift = $request->input('shift');
        }

        $availableNgTypes = $this->getAvailableNgTypes();

        return view('second_process.create', compact('report', 'availableNgTypes'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', SecondProcessReport::class);

        $report = new SecondProcessReport;
        $this->saveReport($request, $report);

        return redirect()->route('second-process-reports.index')
            ->with('success', 'Report created successfully.');
    }

    public function show($id)
    {
        $report = SecondProcessReport::with([
            'materials',
            'hourlyProductions',
            'manpowers',
            'ngRecords.hourlyDetails',
            'troubles',
            'session.workOrder',
            'session.operator',
            'session.approvedBy',
        ])->findOrFail($id);

        $this->authorize('view', $report);

        $firstPiece = FirstPieceInspection::where('part_number', $report->part_number)
            ->whereDate('date', $report->date)
            ->orderBy('id', 'desc')
            ->first();

        // Look up linked IPQC inspection by natural keys
        $ipqcInspection = IpqcInspection::with(['records.attachments', 'attachments'])
            ->where('date', $report->date)
            ->where('part_number', $report->part_number)
            ->where('shift', $report->shift)
            ->where('unit_line', $report->unit_line)
            ->first();

        return view('second_process.show', compact('report', 'firstPiece', 'ipqcInspection'));
    }

    public function edit($id)
    {
        $report = SecondProcessReport::with([
            'materials',
            'hourlyProductions',
            'manpowers',
            'ngRecords.hourlyDetails',
            'troubles',
            'session.workOrder',
            'session.operator',
            'session.approvedBy',
        ])->findOrFail($id);

        $gate = Gate::inspect('update', $report);
        if ($gate->denied()) {
            return redirect()->route('second-process-reports.show', $id)
                ->with('error', $gate->message());
        }

        $availableNgTypes = $this->getAvailableNgTypes();

        return view('second_process.edit', compact('report', 'availableNgTypes'));
    }

    /**
     * Get unique previously inputted NG defect types combined with standard catalog.
     */
    private function getAvailableNgTypes(): array
    {
        $catalogNgTypes = SecondProcessDefectCatalog::activeNames();
        if (empty($catalogNgTypes)) {
            $catalogNgTypes = config('mes.sp_default_ng_types', []);
        }

        $historical = SecondProcessNgRecord::select('ng_name')->distinct()->pluck('ng_name')->toArray();
        if (! empty($historical)) {
            $catalogNgTypes = array_values(array_unique(array_merge($catalogNgTypes, $historical)));
        }

        return $catalogNgTypes;
    }

    public function update(Request $request, $id)
    {
        $report = SecondProcessReport::findOrFail($id);

        $gate = Gate::inspect('update', $report);
        if ($gate->denied()) {
            return redirect()->route('second-process-reports.show', $id)
                ->with('error', $gate->message());
        }

        $this->saveReport($request, $report);

        return redirect()->route('second-process-reports.index')
            ->with('success', 'Report updated successfully.');
    }

    private function saveReport(Request $request, SecondProcessReport $report)
    {
        // Pre-sanitize materials: discard completely empty dynamic rows or untouched preset rows
        if ($request->has('materials') && is_array($request->materials)) {
            $cleanedMaterials = array_values(array_filter($request->materials, function ($mat) {
                if (! is_array($mat)) {
                    return false;
                }
                $hasLot = ! empty(trim((string) ($mat['lot_number'] ?? '')));
                $hasVisco = ! empty(trim((string) ($mat['visco'] ?? '')));
                $hasRatio = ! empty(trim((string) ($mat['mixing_ratio'] ?? '')));
                $hasQty = isset($mat['qty']) && $mat['qty'] !== '' && (float) $mat['qty'] > 0;
                $hasSubType = ! empty(trim((string) ($mat['sub_type'] ?? '')));

                $hasData = $hasLot || $hasVisco || $hasRatio || $hasQty || $hasSubType;

                // Skip row if user didn't fill in or change anything (lot, visco, ratio, qty are all empty)
                if (! $hasData) {
                    return false;
                }

                return true;
            }));
            $request->merge(['materials' => $cleanedMaterials]);
        }

        // Pre-sanitize troubles: discard completely empty dynamic rows
        if ($request->has('troubles') && is_array($request->troubles)) {
            $cleanedTroubles = array_values(array_filter($request->troubles, function ($tr) {
                if (! is_array($tr)) {
                    return false;
                }
                $hasMasalah = ! empty(trim((string) ($tr['masalah'] ?? '')));
                $hasPenanganan = ! empty(trim((string) ($tr['penanganan'] ?? '')));
                $hasLossTime = (isset($tr['loss_time_minutes']) && trim((string) $tr['loss_time_minutes']) !== '')
                    || ! empty(trim((string) ($tr['loss_time'] ?? '')));

                return $hasMasalah || $hasPenanganan || $hasLossTime;
            }));
            $request->merge(['troubles' => $cleanedTroubles]);
        }

        // Pre-sanitize and auto-convert customer input
        $rawCustomer = trim((string) $request->input('customer', ''));
        if ($rawCustomer === '' || $rawCustomer === '0' || $rawCustomer === '-' || strcasecmp($rawCustomer, 'n/a') === 0) {
            $normalizedCustomer = 'N/A';
        } else {
            // 1. Check in MasterBusinessPartner (CUSTOMER) by bp_name, bp_code, or foreign_name (alias)
            $bpCustomer = MasterBusinessPartner::customers()
                ->where(function ($q) use ($rawCustomer) {
                    $q->where('bp_name', $rawCustomer)
                        ->orWhere('bp_code', $rawCustomer)
                        ->orWhere('foreign_name', $rawCustomer);
                })
                ->first();

            if ($bpCustomer) {
                $normalizedCustomer = $bpCustomer->bp_name;
            } else {
                // 2. Fallback to MasterCustomerDelivery by customer_name or customer_code
                $customerByName = MasterCustomerDelivery::where('customer_name', $rawCustomer)->first();
                if ($customerByName) {
                    $normalizedCustomer = $customerByName->customer_name;
                } else {
                    $customerByCode = MasterCustomerDelivery::where('customer_code', $rawCustomer)->first();
                    if ($customerByCode) {
                        $normalizedCustomer = $customerByCode->customer_name;
                    } else {
                        $normalizedCustomer = $rawCustomer;
                    }
                }
            }
        }
        $request->merge(['customer' => $normalizedCustomer]);

        $customAttributes = [
            'date' => 'Tanggal (Date)',
            'unit_line' => 'Unit / Line',
            'shift' => 'Shift',
            'process_prod' => 'Proses Produksi (Process Prod)',
            'part_number' => 'Part Number',
            'part_name' => 'Part Name',
            'model' => 'Model',
            'customer' => 'Customer',
            'output_destination' => 'Tujuan Output',
            'materials.*.item_name' => 'Nama Item Material',
            'materials.*.qty' => 'Quantity Material',
            'materials.*.lot_number' => 'Lot Number Material',
            'materials.*.visco' => 'Viscosity Material',
            'materials.*.mixing_ratio' => 'Mixing Ratio Material',
            'sisa_input' => 'Sisa Input WIP',
            'sisa_input_remark' => 'Alasan / Remark Sisa Input',
            'troubles.*.loss_time_minutes' => 'Loss Time (menit)',
            'troubles.*.penanganan' => 'Penanganan Trouble',
            'troubles.*.masalah' => 'Deskripsi Masalah Trouble',
            'troubles.*.penyebab' => 'Kategori Kendala',
            'hourly.*.ok_qty' => 'Qty OK',
            'hourly.*.ng_qty' => 'Qty NG',
            'ngs.*.ng_input_item' => 'Detail Remark Defect (NG)',
            'ngs.*.ng_input_qty' => 'Kuantitas Remark Defect (NG)',
        ];

        $customMessages = [
            'materials.*.item_name.required' => 'Nama item material harus diisi jika baris material digunakan.',
            'part_number.required' => 'Part Number wajib diisi.',
            'unit_line.required' => 'Unit / Line wajib dipilih.',
            'process_prod.required' => 'Proses Produksi wajib dipilih.',
            'shift.required' => 'Shift wajib dipilih.',
            'date.required' => 'Tanggal wajib diisi.',
            'troubles.*.loss_time_minutes.min' => 'Loss Time (Menit) untuk kendala tidak boleh 0 menit (minimal 1 menit).',
            'troubles.*.loss_time_minutes.required' => 'Loss Time (Menit) untuk kendala wajib diisi (minimal 1 menit).',
            'troubles.*.masalah.required' => 'Kolom Masalah pada catatan kendala wajib diisi.',
            'troubles.*.penanganan.required' => 'Kolom Penanganan pada catatan kendala wajib diisi.',
            'troubles.*.penyebab.required' => 'Kategori kendala wajib dipilih.',
        ];

        $validated = $request->validate([
            // Header
            'date' => 'required|date',
            'unit_line' => 'required|string',
            'shift' => 'required|string',
            'process_prod' => 'required|string',
            'status' => 'nullable|string',
            'output_destination' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys(config('mes.sp_output_destinations', [])))],
            'model' => 'nullable|string',
            'part_number' => 'required|string',
            'part_name' => 'nullable|string',
            'customer' => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    if (
                        $value !== 'N/A' &&
                        ! MasterBusinessPartner::customers()->where('bp_name', $value)->exists() &&
                        ! MasterCustomerDelivery::where('customer_name', $value)->exists()
                    ) {
                        $fail('Kolom Customer harus berupa Nama Customer resmi yang terdaftar atau N/A.');
                    }
                },
            ],
            'target_per_hour' => 'nullable|integer',
            'jml_input_wip' => 'nullable|integer',
            'repairan' => 'nullable|integer',
            'jumlah_output' => 'nullable|integer',
            'sisa_input' => 'nullable|integer',
            'sisa_input_remark' => 'nullable|string',
            'jumlah_ok' => 'nullable|integer',
            'jumlah_ng' => 'nullable|integer',
            'ng_prosentase' => 'nullable|numeric',
            'jml_ng_lebur' => 'nullable|integer',
            // Footer
            'next_production_schedule' => 'nullable|array',
            'next_production_schedule.*' => 'nullable|string',
            'absent_employees' => 'nullable|string',
            'production_notes' => 'nullable|string',
            'ng_remarks' => 'nullable|string',
            'created_by_name' => 'nullable|string',
            'pqc_name' => 'nullable|string',
            'leader_name' => 'nullable|string',
            'acknowledged_by_name' => 'nullable|string',

            // Materials
            'materials' => 'nullable|array',
            'materials.*.type' => 'required|string',
            'materials.*.item_name' => 'required|string',
            'materials.*.lot_number' => 'nullable|string',
            'materials.*.visco' => 'nullable|string',
            'materials.*.qty' => 'nullable|numeric',
            'materials.*.uom' => 'nullable|string',
            'materials.*.mixing_ratio' => 'nullable|string',
            'materials.*.paint_type' => 'nullable|string',
            'materials.*.sub_type' => 'nullable|string',

            // Hourly Productions
            'hourly' => 'nullable|array',
            'hourly.*.hour_ke' => 'required|integer',
            'hourly.*.ok_qty' => 'nullable|integer',
            'hourly.*.ng_qty' => 'nullable|integer',
            'hourly.*.acumulasi_qty' => 'nullable|integer',
            'hourly.*.remark' => 'nullable|string',

            // Manpower
            'manpower' => 'nullable|array',
            'manpower.*.role' => 'required|string',
            'manpower.*.no' => 'required|integer',
            'manpower.*.name' => 'nullable|string',

            // NG Records
            'ngs' => 'nullable|array',
            'ngs.*.ng_category' => 'nullable|string',
            'ngs.*.ng_name' => 'required|string',
            'ngs.*.hours' => 'nullable|array',
            'ngs.*.hours.*' => 'nullable|integer',
            'ngs.*.total_ng' => 'nullable|integer',
            'ngs.*.ng_input_item' => 'nullable|string',
            'ngs.*.ng_input_qty' => 'nullable|integer',
            'ngs.*.remark' => 'nullable|string',

            // Troubles
            'troubles' => 'nullable|array',
            'troubles.*.penyebab' => 'required|string',
            'troubles.*.penanganan' => 'required|string',
            'troubles.*.loss_time' => 'nullable|string',
            'troubles.*.category' => 'nullable|string',
            'troubles.*.masalah' => 'required|string',
            'troubles.*.loss_time_minutes' => 'required|integer|min:1|max:1440',
        ], $customMessages, $customAttributes);

        $effectiveStatus = $validated['status'] ?? ($report->exists ? $report->status : 'draft');

        // Enforce target_per_hour for painting processes on submission
        $paintingProcesses = array_values(array_filter(
            config('mes.sp_processes', []),
            fn ($p) => str_starts_with(strtolower($p), 'painting')
        ));
        if ($effectiveStatus === 'submitted' && in_array($validated['process_prod'] ?? '', $paintingProcesses, true)) {
            $targetPerHour = (int) ($validated['target_per_hour'] ?? 0);
            if ($targetPerHour <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'target_per_hour' => 'Target per jam wajib diisi (lebih dari 0) untuk proses ' . $validated['process_prod'] . '.',
                ]);
            }
        }

        // Enforce material restrictions (Paint: Paint, Hardener, Thinner; Part: WIP, Repairan)
        if (! empty($validated['materials']) && is_array($validated['materials'])) {
            $materialErrors = [];
            foreach ($validated['materials'] as $idx => $mat) {
                $matType = $mat['type'] ?? '';
                $itemName = trim((string) ($mat['item_name'] ?? ''));
                if ($itemName === '') {
                    continue;
                }

                if ($matType === 'paint') {
                    if (! preg_match('/^(paint|hardener|thinner|basecoat|topcoat|primer|clear)/i', $itemName)) {
                        $materialErrors["materials.{$idx}.item_name"] = 'Item cat hanya boleh diawali Paint, Basecoat, Topcoat, Hardener, Thinner, atau Primer.';
                    }
                } elseif ($matType === 'part') {
                    if (! preg_match('/^(wip|repair)/i', $itemName)) {
                        $materialErrors["materials.{$idx}.item_name"] = 'Item part hanya boleh WIP atau Repairan (contoh: WIP #1, Repairan #1).';
                    }
                }
            }
            if (! empty($materialErrors)) {
                throw \Illuminate\Validation\ValidationException::withMessages($materialErrors);
            }
        }

        // Enforce defect remarks / categories for submitted reports when Total NG > 0
        if (! empty($validated['ngs']) && is_array($validated['ngs'])) {
            $validCategories = array_values(config('mes.sp_ng_remark_categories', []));
            if (! in_array('NG-PROCESS', $validCategories, true)) {
                $validCategories[] = 'NG-PROCESS';
            }
            $ngErrors = [];
            foreach ($validated['ngs'] as $idx => $ng) {
                if (! empty($ng['ng_name'])) {
                    $resolvedName = SecondProcessDefectAlias::resolveCanonical($ng['ng_name']);
                    $validated['ngs'][$idx]['ng_name'] = $resolvedName ?: strtoupper(trim((string) $ng['ng_name']));
                }
                $ngName = $validated['ngs'][$idx]['ng_name'] ?? ('Defect #' . ($idx + 1));
                $colTotal = 0;
                if (! empty($ng['hours']) && is_array($ng['hours'])) {
                    foreach ($ng['hours'] as $val) {
                        $colTotal += (int) $val;
                    }
                }

                $hasCategory = ! empty($ng['ng_category']);
                $category = $hasCategory ? strtoupper(trim((string) $ng['ng_category'])) : null;
                if ($category && ! in_array($category, $validCategories, true)) {
                    $category = $validCategories[0] ?? null;
                }
                $validated['ngs'][$idx]['ng_category'] = $category;

                // Auto-fill ng_input_item and ng_input_qty ONLY if ng_category is provided and ng_input_item is not provided
                if ($hasCategory && empty($ng['ng_input_item']) && $colTotal > 0) {
                    $validated['ngs'][$idx]['ng_input_item'] = "[{$colTotal}] {$category}";
                    $validated['ngs'][$idx]['ng_input_qty'] = $colTotal;
                }

                // If explicit ng_input_item is given (or legacy submission without category), validate
                if ($effectiveStatus === 'submitted' && $colTotal > 0) {
                    if (! $hasCategory && empty($ng['ng_input_item'])) {
                        $ngErrors["ngs.{$idx}.ng_input_item"] = "Remark detail wajib diisi untuk defect {$ngName} karena terdapat {$colTotal} defect tercatat.";
                    } elseif (! empty($ng['ng_input_item'])) {
                        $normalized = $this->normalizeNgRemarkItem($ng['ng_input_item']);
                        if (empty($normalized['normalized_item'])) {
                            $ngErrors["ngs.{$idx}.ng_input_item"] = "Remark detail wajib diisi untuk defect {$ngName} karena terdapat {$colTotal} defect tercatat.";
                        } elseif (($normalized['total_qty'] ?? 0) !== $colTotal) {
                            $remQty = $normalized['total_qty'] ?? 0;
                            $ngErrors["ngs.{$idx}.ng_input_qty"] = "Total kuantitas remark untuk defect {$ngName} ({$remQty} pcs) harus sama dengan total defect tercatat ({$colTotal} pcs).";
                        }
                    }
                }
            }

            if (! empty($ngErrors)) {
                throw \Illuminate\Validation\ValidationException::withMessages($ngErrors);
            }
        }

        // Sanitize next_production_schedule: discard empty strings, nulls, and whitespace
        $cleanSchedule = is_array($validated['next_production_schedule'] ?? null)
            ? array_values(array_filter(
                array_map(fn ($item) => is_string($item) ? trim($item) : $item, $validated['next_production_schedule']),
                fn ($item) => ! empty($item)
            ))
            : null;
        $validated['next_production_schedule'] = ! empty($cleanSchedule) ? $cleanSchedule : null;

        // Default integer fields
        $validated['target_per_hour'] = $validated['target_per_hour'] ?? 0;
        $validated['jml_ng_lebur'] = $validated['jml_ng_lebur'] ?? 0;

        // Auto-calculate WIP and Repairan from part materials breakdown if provided
        $partMaterials = collect($validated['materials'] ?? [])->where('type', 'part');
        $breakdownWip = 0;
        $breakdownRepairan = 0;
        $hasPartBreakdown = false;

        foreach ($partMaterials as $mat) {
            $qty = (int) ($mat['qty'] ?? 0);
            $hasLot = ! empty(trim((string) ($mat['lot_number'] ?? '')));
            if ($qty > 0 || $hasLot) {
                $hasPartBreakdown = true;
            }
            $itemName = strtolower((string) ($mat['item_name'] ?? ''));
            if (str_contains($itemName, 'repair')) {
                $breakdownRepairan += $qty;
            } else {
                $breakdownWip += $qty;
            }
        }

        if ($hasPartBreakdown) {
            $validated['jml_input_wip'] = $breakdownWip;
            $validated['repairan'] = $breakdownRepairan;
        } else {
            $validated['jml_input_wip'] = (int) ($validated['jml_input_wip'] ?? 0);
            $validated['repairan'] = (int) ($validated['repairan'] ?? 0);
        }

        // Server-side calculation of production totals
        $jumlah_ok = 0;
        if (isset($validated['hourly'])) {
            foreach ($validated['hourly'] as $hour) {
                $jumlah_ok += (int) ($hour['ok_qty'] ?? 0);
            }
        }

        $jumlah_ng = 0;
        if (isset($validated['ngs'])) {
            foreach ($validated['ngs'] as $key => $ng) {
                $rowTotal = 0;
                if (isset($ng['hours'])) {
                    foreach ($ng['hours'] as $val) {
                        $rowTotal += (int) $val;
                    }
                }
                $validated['ngs'][$key]['total_ng'] = $rowTotal;
                $jumlah_ng += $rowTotal;

                // Normalize remark item and quantity to canonical uppercase format
                $normalized = $this->normalizeNgRemarkItem($ng['ng_input_item'] ?? null);
                $validated['ngs'][$key]['ng_input_item'] = $normalized['normalized_item'];
                $validated['ngs'][$key]['ng_input_qty'] = $normalized['total_qty'];
            }
        }

        $jml_ng_lebur = (int) ($validated['jml_ng_lebur'] ?? 0);
        $jumlah_output = $jumlah_ok + $jumlah_ng + $jml_ng_lebur;
        $ng_prosentase = 0;
        if ($jumlah_output > 0) {
            $ng_prosentase = round(($jumlah_ng / $jumlah_output) * 100, 2);
        }

        $validated['jumlah_ok'] = $jumlah_ok;
        $validated['jumlah_ng'] = $jumlah_ng;
        $validated['jumlah_output'] = $jumlah_output;
        $validated['ng_prosentase'] = $ng_prosentase;

        // Auto-calculate remaining WIP / Material input balance (Output = OK + NG + Scrap)
        $totalInput = (int) ($validated['jml_input_wip'] ?? 0) + (int) ($validated['repairan'] ?? 0);
        $totalOutput = $jumlah_output;
        $sisaInput = $totalInput - $totalOutput;
        $validated['sisa_input'] = $sisaInput;

        // Auto-assign status
        $validated['status'] = $validated['status'] ?? ($report->exists ? $report->status : 'draft');
        $effectiveStatus = $validated['status'];

        // Enforce material input vs output reconciliation when submitting report
        if ($effectiveStatus === 'submitted') {
            if ($totalInput < $totalOutput) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'sisa_input' => "Total Output ({$totalOutput} pcs) tidak boleh melebihi Total Input ({$totalInput} pcs). Periksa kembali kuantitas WIP / Repairan di Tab 2 atau input hasil produksi di Tab 3.",
                ]);
            }

            if ($sisaInput > 0 && empty(trim((string) ($validated['sisa_input_remark'] ?? '')))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'sisa_input_remark' => "Terdapat sisa input sebanyak {$sisaInput} pcs. Alasan / remark sisa input wajib diisi sebelum laporan disubmit.",
                ]);
            }
        }

        if (! $report->exists) {
            $validated['created_by_name'] = auth()->user()->name;
            if ($validated['status'] === 'submitted') {
                $validated['created_by_signed_at'] = now();
            } else {
                $validated['created_by_signed_at'] = null;
            }
            $validated['pqc_name'] = null;
            $validated['pqc_signed_at'] = null;
            $validated['leader_name'] = null;
            $validated['leader_signed_at'] = null;
            $validated['acknowledged_by_name'] = null;
            $validated['acknowledged_signed_at'] = null;
        } else {
            $validated['created_by_name'] = $report->created_by_name;
            $validated['created_by_signed_at'] = $report->created_by_signed_at;
            $validated['pqc_name'] = $report->pqc_name;
            $validated['pqc_signed_at'] = $report->pqc_signed_at;
            $validated['leader_name'] = $report->leader_name;
            $validated['leader_signed_at'] = $report->leader_signed_at;
            $validated['acknowledged_by_name'] = $report->acknowledged_by_name;
            $validated['acknowledged_signed_at'] = $report->acknowledged_signed_at;

            if ($validated['status'] === 'submitted' && empty($report->created_by_signed_at)) {
                $validated['created_by_signed_at'] = now();
            }
        }

        DB::transaction(function () use ($report, $validated) {
            if ($report->exists) {
                // Delete old relations
                $report->materials()->delete();
                $report->hourlyProductions()->delete();
                $report->manpowers()->delete();
                $report->ngRecords()->delete();
                $report->troubles()->delete();

                $report->update($validated);
            } else {
                $report->fill($validated)->save();
            }

            // Create Materials
            if (isset($validated['materials'])) {
                foreach ($validated['materials'] as $material) {
                    // Item Paint is only recorded if process_prod is chemical process (e.g. Painting or Repair)
                    if (($material['type'] ?? '') === 'paint' && ! in_array(($validated['process_prod'] ?? ''), config('mes.chemical_processes', []), true)) {
                        continue;
                    }

                    $hasData = ! empty(trim((string) ($material['lot_number'] ?? '')))
                        || (isset($material['qty']) && $material['qty'] !== '' && (float) $material['qty'] > 0)
                        || ! empty(trim((string) ($material['visco'] ?? '')))
                        || ! empty(trim((string) ($material['mixing_ratio'] ?? '')));

                    if (! empty(trim((string) ($material['item_name'] ?? ''))) && $hasData) {
                        $report->materials()->create($material);
                    }
                }
            }

            // Create Hourly Productions
            if (isset($validated['hourly'])) {
                foreach ($validated['hourly'] as $hour) {
                    $hour['ok_qty'] = (int) ($hour['ok_qty'] ?? 0);
                    $hour['ng_qty'] = (int) ($hour['ng_qty'] ?? 0);
                    $hour['acumulasi_qty'] = (int) ($hour['acumulasi_qty'] ?? 0);
                    $report->hourlyProductions()->create($hour);
                }
            }

            // Create Manpower
            if (isset($validated['manpower'])) {
                foreach ($validated['manpower'] as $mp) {
                    if (! empty($mp['name'])) {
                        $report->manpowers()->create($mp);
                    }
                }
            }

            // Create NG Records and hourly details
            if (isset($validated['ngs'])) {
                foreach ($validated['ngs'] as $ngData) {
                    if (! empty($ngData['ng_name'])) {
                        $ngRecord = $report->ngRecords()->create($ngData);

                        if (isset($ngData['hours'])) {
                            foreach ($ngData['hours'] as $hourKe => $val) {
                                $qty = (int) $val;
                                if ($qty > 0) {
                                    $ngRecord->hourlyDetails()->create([
                                        'hour_ke' => (int) $hourKe,
                                        'qty' => $qty,
                                    ]);
                                }
                            }
                        }
                    }
                }
            }

            // Create Troubles
            if (isset($validated['troubles'])) {
                foreach ($validated['troubles'] as $trouble) {
                    $hasProblem = ! empty(trim($trouble['masalah'] ?? ''));
                    $hasCountermeasure = ! empty(trim($trouble['penanganan'] ?? ''));
                    $hasLossTime = ! empty($trouble['loss_time_minutes']) && (int) $trouble['loss_time_minutes'] > 0;

                    if ($hasProblem || $hasCountermeasure || $hasLossTime) {
                        $category = ! empty($trouble['penyebab'])
                            ? $trouble['penyebab']
                            : (! empty($trouble['category']) ? $trouble['category'] : 'Other');
                        $trouble['penyebab'] = $category;
                        $trouble['category'] = $category;

                        if (empty($trouble['loss_time_minutes']) && ! empty($trouble['loss_time'])) {
                            preg_match('/\d+/', $trouble['loss_time'], $matches);
                            $trouble['loss_time_minutes'] = isset($matches[0]) ? (int) $matches[0] : 0;
                        }
                        $mins = (int) ($trouble['loss_time_minutes'] ?? 0);
                        $trouble['loss_time_minutes'] = $mins;
                        if (empty($trouble['loss_time']) && $mins > 0) {
                            $trouble['loss_time'] = "{$mins} mins";
                        }
                        $report->troubles()->create($trouble);
                    }
                }
            }
        });
    }

    public function destroy($id)
    {
        $report = SecondProcessReport::findOrFail($id);

        $gate = Gate::inspect('delete', $report);
        if ($gate->denied()) {
            return redirect()->back()->withErrors(['error' => $gate->message()]);
        }

        $report->delete();

        return redirect()->route('second-process-reports.index')
            ->with('success', 'Report deleted successfully.');
    }

    private function authorizeCatalogSearch(): void
    {
        $user = auth()->user();
        if (! $user || ! (
            $user->can('second-process-reports.view')
            || $user->can('second-process-reports.create')
            || $user->can('second-process-reports.update')
            || $user->can('second-process-work-orders.create')
            || $user->can('second-process-work-orders.update')
            || $user->can('second-process-first-piece.create')
            || $user->can('second-process-first-piece.update')
        )) {
            abort(403, 'Unauthorized Action.');
        }
    }

    public function searchItems(Request $request)
    {
        $this->authorizeCatalogSearch();

        $query = trim((string) ($request->get('query') ?: $request->get('q')));
        if ($query === '') {
            return response()->json([]);
        }

        $by = $request->get('by', 'all');

        $itemsQuery = MasterListItem::with(['customer', 'businessPartner']);

        if ($by === 'number' || $by === 'item_code') {
            $itemsQuery->where(function ($q) use ($query) {
                $q->where('item_code', 'LIKE', "%{$query}%")
                    ->orWhere('item_name', 'LIKE', "%{$query}%");
            })->orderByRaw('CASE WHEN item_code LIKE ? THEN 0 WHEN item_code LIKE ? THEN 1 ELSE 2 END', ["{$query}%", "%{$query}%"]);
        } elseif ($by === 'name' || $by === 'item_name') {
            $itemsQuery->where(function ($q) use ($query) {
                $q->where('item_name', 'LIKE', "%{$query}%")
                    ->orWhere('item_code', 'LIKE', "%{$query}%");
            })->orderByRaw('CASE WHEN item_name LIKE ? THEN 0 WHEN item_name LIKE ? THEN 1 ELSE 2 END', ["{$query}%", "%{$query}%"]);
        } else {
            $itemsQuery->where(function ($q) use ($query) {
                $q->where('item_code', 'LIKE', "%{$query}%")
                    ->orWhere('item_name', 'LIKE', "%{$query}%");
            });
        }

        $items = $itemsQuery->limit(25)
            ->get()
            ->map(function ($item) {
                $rawCust = $item->customer?->customer_name ?: $item->businessPartner?->bp_name;
                $custName = (! empty($rawCust) && $rawCust !== '0' && $rawCust !== '-') ? $rawCust : 'N/A';
                $rawModel = $item->project_code;
                $modelCode = (! empty($rawModel) && $rawModel !== '0' && $rawModel !== '-') ? $rawModel : 'N/A';

                return [
                    'id' => $item->id,
                    'item_code' => $item->item_code,
                    'item_name' => $item->item_name,
                    'item_description' => $item->item_name,
                    'project_code' => $modelCode,
                    'customer_name' => $custName,
                    'customer_code' => $item->customer_code,
                ];
            });

        return response()->json($items);
    }

    public function searchCustomers(Request $request)
    {
        $this->authorizeCatalogSearch();

        $query = trim((string) $request->get('query', ''));
        if ($query === '') {
            return response()->json([]);
        }

        // Only search MasterBusinessPartner where category = CUSTOMER from Jakarta branch and not Moulding industry
        $bpResults = MasterBusinessPartner::customers()
            ->jakartaBranch()
            ->notMoulding()
            ->where(function ($q) use ($query) {
                $q->where('bp_name', 'LIKE', "%{$query}%")
                    ->orWhere('bp_code', 'LIKE', "%{$query}%")
                    ->orWhere('foreign_name', 'LIKE', "%{$query}%");
            })
            ->limit(20)
            ->get();

        $customers = $bpResults->map(function ($bp) {
            $details = array_filter([$bp->bp_code, $bp->foreign_name]);
            $subtext = ! empty($details) ? ' (' . implode(' - ', $details) . ')' : '';

            return [
                'id' => $bp->id,
                'customer_code' => $bp->bp_code,
                'customer_name' => $bp->bp_name,
                'bp_name' => $bp->bp_name,
                'name' => $bp->bp_name,
                'display_label' => $bp->bp_name . $subtext,
            ];
        });

        return response()->json($customers);
    }

    public function sign(Request $request, $id, $role)
    {
        $report = SecondProcessReport::findOrFail($id);
        $user = auth()->user();

        $gate = Gate::inspect('sign', [$report, $role]);
        if ($gate->denied()) {
            return redirect()->back()->withErrors(['error' => $gate->message()]);
        }

        switch ($role) {
            case 'checker':
                $report->update([
                    'created_by_name' => $user->name,
                    'created_by_signed_at' => now(),
                    'status' => 'submitted',
                ]);
                break;

            case 'pqc':
                $updateData = [
                    'pqc_name' => $user->name,
                    'pqc_signed_at' => now(),
                ];
                if ($report->status === 'leader_approved') {
                    $updateData['status'] = 'pqc_approved';
                }
                $report->update($updateData);
                break;

            case 'leader':
                $report->update([
                    'leader_name' => $user->name,
                    'leader_signed_at' => now(),
                    'status' => 'leader_approved',
                ]);
                break;

            case 'acknowledged':
                $report->update([
                    'acknowledged_by_name' => $user->name,
                    'acknowledged_signed_at' => now(),
                    'status' => 'acknowledged',
                ]);
                break;
        }

        return redirect()->route('second-process-reports.show', $id)
            ->with('success', ucfirst($role) . ' signature applied successfully.');
    }

    public function reject(Request $request, $id)
    {
        $report = SecondProcessReport::findOrFail($id);
        $user = auth()->user();

        $gate = Gate::inspect('reject', $report);
        if ($gate->denied()) {
            return redirect()->back()->withErrors(['error' => $gate->message()]);
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        $report->update([
            'status' => 'draft',
            'created_by_signed_at' => null,
            'pqc_name' => null,
            'pqc_signed_at' => null,
            'leader_name' => null,
            'leader_signed_at' => null,
            'acknowledged_by_name' => null,
            'acknowledged_signed_at' => null,
            'ng_remarks' => trim(($report->ng_remarks ? $report->ng_remarks . "\n" : '') . 'Rejected by ' . $user->name . ': ' . $request->rejection_reason),
        ]);

        return redirect()->route('second-process-reports.show', $id)
            ->with('success', 'Report was successfully rejected and returned to Draft.');
    }

    /**
     * Normalize NG remark item string to canonical UPPERCASE hyphenated categories
     * and consolidate quantities across identical intended categories.
     *
     * Example: "[2] ng-input | [3] Ng-Input | [1] debu cetakan"
     * Result:  ['normalized_item' => '[5] NG-INPUT | [1] DEBU-CETAKAN', 'total_qty' => 6]
     */
    protected function normalizeNgRemarkItem(?string $rawItem): array
    {
        if (empty($rawItem) || trim($rawItem) === '') {
            return ['normalized_item' => null, 'total_qty' => null];
        }

        $parts = explode(' | ', trim($rawItem));
        $categoryTotals = [];

        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }

            $qty = 0;
            $name = $part;
            if (preg_match('/^\[(\d+)\]\s*(.*)$/', $part, $matches)) {
                $qty = (int) $matches[1];
                $name = trim($matches[2]);
            }

            // Normalize category name: collapse whitespace and underscores to '-', then UPPERCASE
            $cleanName = strtoupper(preg_replace('/[\s_]+/', '-', trim($name)));

            // Standardize presets
            if ($cleanName === 'NG-INPUT' || $cleanName === 'INPUT') {
                $cleanName = 'NG-INPUT';
            } elseif ($cleanName === 'NG-PROSES' || $cleanName === 'PROSES') {
                $cleanName = 'NG-PROSES';
            }

            if ($cleanName !== '') {
                if (! isset($categoryTotals[$cleanName])) {
                    $categoryTotals[$cleanName] = 0;
                }
                $categoryTotals[$cleanName] += $qty;
            }
        }

        if (empty($categoryTotals)) {
            return ['normalized_item' => null, 'total_qty' => null];
        }

        $serializedParts = [];
        $totalQty = 0;
        foreach ($categoryTotals as $catName => $catQty) {
            $totalQty += $catQty;
            if ($catQty > 0) {
                $serializedParts[] = "[{$catQty}] {$catName}";
            } else {
                $serializedParts[] = $catName;
            }
        }

        return [
            'normalized_item' => implode(' | ', $serializedParts),
            'total_qty' => $totalQty > 0 ? $totalQty : null,
        ];
    }
}
