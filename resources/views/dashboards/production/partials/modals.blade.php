<!-- Machine Drilldown Modals -->
@if(isset($combinedMouldAdjustLogs))
<div id="detailModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 hidden">
    <div class="bg-white rounded-lg shadow-2xl w-11/12 md:w-5/6 max-h-[90vh] flex flex-col border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-900 text-white flex items-center justify-between">
            <h2 class="text-base font-bold">Mould Change &amp; Adjusting Machine Details</h2>
        </div>
        <div class="p-5 overflow-y-auto flex-1">
            <div class="overflow-x-auto">
                <table class="w-full border border-slate-200 text-xs">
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
                            <th class="border border-slate-200 px-3 py-2 text-left">Status</th>
                            <th class="border border-slate-200 px-3 py-2 text-left">Type</th>
                            <th class="border border-slate-200 px-3 py-2 text-center">NG Adjuster</th>
                            <th class="border border-slate-200 px-3 py-2 text-center">Foto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($combinedMouldAdjustLogs as $log)
                            @php $isProblem = ($log['status'] ?? '') === 'problem'; @endphp
                            <tr class="border-l-4 {{ $isProblem ? 'border-l-rose-500 bg-rose-50/40' : 'border-l-emerald-500 bg-white' }}">
                                <td class="border border-slate-200 px-3 py-2 font-semibold">{{ $log['machine_name'] }}</td>
                                <td class="border border-slate-200 px-3 py-2 font-mono">{{ $log['item_code'] }}</td>
                                <td class="border border-slate-200 px-3 py-2">{{ \Carbon\Carbon::parse($log['start_time'])->setTimezone('Asia/Jakarta')->format('Y-m-d H:i') }}</td>
                                <td class="border border-slate-200 px-3 py-2">{{ \Carbon\Carbon::parse($log['end_time'])->setTimezone('Asia/Jakarta')->format('Y-m-d H:i') }}</td>
                                <td class="border border-slate-200 px-3 py-2 text-center">{{ $log['predicted_time'] }} Min</td>
                                <td class="border border-slate-200 px-3 py-2 text-center font-bold">{{ $log['actual_time'] }} Min</td>
                                <td class="border border-slate-200 px-3 py-2">{{ $log['pic'] }}</td>
                                <td class="border border-slate-200 px-3 py-2">{{ $log['remark'] }}</td>
                                <td class="border border-slate-200 px-3 py-2 font-semibold">{{ ucfirst($log['status'] ?? 'N/A') }}</td>
                                <td class="border border-slate-200 px-3 py-2 font-semibold">{{ in_array($log, $data['mould_change_log'] ?? [], true) ? 'Mould Change' : 'Adjusting Machine' }}</td>
                                <td class="border border-slate-200 px-3 py-2 text-center">
                                    @if(($log['total_ng'] ?? 0) > 0)
                                        <span class="inline-block bg-rose-100 text-rose-800 font-semibold px-2 py-0.5 rounded">{{ $log['total_ng'] }} pcs</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="border border-slate-200 px-3 py-2 text-center">
                                    <img src="{{ asset($log['pic_profile_path']) }}" alt="{{ $log['pic'] }}" class="w-7 h-7 rounded-full object-cover mx-auto">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="p-4 border-t border-slate-200 bg-slate-50 flex justify-end">
            <button type="button" id="closeModal" class="bg-slate-700 hover:bg-slate-800 text-white text-xs font-semibold px-4 py-2 rounded-md">Close</button>
        </div>
    </div>
</div>

<div id="photoModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/70 hidden">
    <div class="bg-white p-5 rounded-lg shadow-xl relative max-w-3xl">
        <button type="button" id="closePhotoModal" class="absolute top-2 right-2 bg-rose-600 text-white px-2.5 py-0.5 rounded text-sm font-bold">&times;</button>
        <img id="modalPhoto" src="" alt="Mould Change Photo" class="max-w-full max-h-[80vh] cursor-pointer transition-transform">
    </div>
</div>

<div id="deliveryScheduleModal" class="fixed inset-0 bg-slate-900/60 hidden overflow-y-auto h-full w-full z-50 flex items-center justify-center p-4">
    <div class="relative mx-auto border border-slate-200 w-11/12 md:w-3/4 lg:w-2/3 shadow-xl rounded-lg bg-white overflow-hidden">
        <div class="flex justify-between items-center px-5 py-3.5 bg-slate-900 text-white">
            <h3 class="text-base font-bold">Delivery Schedule - <span id="modalItemCode" class="font-mono"></span></h3>
            <button type="button" id="closeDeliverySchedule" class="text-slate-300 hover:text-white text-xl font-bold leading-none">&times;</button>
        </div>
        <div class="p-5 overflow-x-auto max-h-[65vh]">
            <table class="w-full border border-slate-200 text-xs">
                <thead class="bg-slate-100 text-slate-700">
                    <tr>
                        <th class="border border-slate-200 px-3 py-2 text-left">Delivery Date</th>
                        <th class="border border-slate-200 px-3 py-2 text-left">Item Code</th>
                        <th class="border border-slate-200 px-3 py-2 text-left">Item Name</th>
                        <th class="border border-slate-200 px-3 py-2 text-right">Outstanding</th>
                        <th class="border border-slate-200 px-3 py-2 text-left">Packaging Code</th>
                        <th class="border border-slate-200 px-3 py-2 text-center">Status</th>
                    </tr>
                </thead>
                <tbody id="deliveryScheduleBody"></tbody>
            </table>
        </div>
        <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 text-right">
            <button type="button" id="closeDeliveryScheduleBtn" class="bg-slate-700 hover:bg-slate-800 text-white text-xs font-semibold py-2 px-4 rounded-md">Close</button>
        </div>
    </div>
</div>
@endif

<!-- Single Shared NG Details Modal -->
<div id="ngDetailModal" onclick="if (event.target === this) closeNgDetailModal()" class="fixed inset-0 hidden bg-slate-900/60 justify-center items-center z-[100]">
    <div class="bg-white p-5 rounded-lg shadow-xl w-96 max-w-full mx-4 border border-slate-200">
        <h2 class="text-base font-bold text-slate-900 mb-3 pb-2 border-b border-slate-200">NG Details</h2>
        <div id="ngDetailList" class="space-y-2 max-h-64 overflow-y-auto pr-1"></div>
        <div class="mt-4 text-right">
            <button type="button" onclick="closeNgDetailModal()" class="px-4 py-1.5 bg-slate-700 hover:bg-slate-800 text-white rounded-md text-xs font-semibold transition">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Lazy-Loaded Modal for Long Mould Changes (>20m) -->
<div id="longMouldModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 hidden">
    <div class="bg-white rounded-lg shadow-xl w-11/12 md:w-3/4 max-h-[90vh] flex flex-col border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-rose-700 text-white flex justify-between items-center">
            <h2 class="text-base font-bold">
                Mould Changes Exceeding 20 Minutes (<span id="longMouldTitleDate">{{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}</span>)
            </h2>
            <button type="button" id="closeLongMouldModalTop" class="text-white hover:text-rose-200 text-2xl font-semibold">&times;</button>
        </div>
        <div class="px-5 py-2.5 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center gap-2 text-xs">
            <label for="longMouldScopeSelect" class="font-semibold text-slate-600">Scope:</label>
            <select id="longMouldScopeSelect" class="text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-md px-2.5 py-1 focus:border-slate-800 focus:ring-slate-800"></select>
            <label for="longMouldDateInput" class="font-semibold text-slate-600 ml-1">Prod Date:</label>
            <input type="date" id="longMouldDateInput" value="{{ $selectedDate }}" class="text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-md px-2.5 py-1 focus:border-slate-800 focus:ring-slate-800">
        </div>
        <div id="longMouldModalBody" class="p-5 overflow-y-auto flex-1">
            <p class="text-center text-slate-500 py-8 text-sm">Loading...</p>
        </div>
        <div class="p-4 border-t border-slate-200 bg-slate-50 flex justify-end">
            <button type="button" id="closeLongMouldModal" class="bg-slate-700 hover:bg-slate-800 text-white text-xs font-semibold px-4 py-2 rounded-md">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Lazy-Loaded Modal for Zero Actual Production Hourly Remarks -->
<div id="zeroActualModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 hidden">
    <div class="bg-white rounded-lg shadow-xl w-11/12 md:w-3/4 max-h-[90vh] flex flex-col border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-amber-600 text-white flex justify-between items-center">
            <div>
                <h2 class="text-base font-bold">Hourly Remarks (Actual Produksi = 0)</h2>
                <p class="text-amber-100 text-xs mt-0.5">Jadwal Tanggal: <span id="zeroActualTitleDate">{{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}</span></p>
            </div>
            <button type="button" id="closeZeroActualBtnTop" class="text-white hover:text-amber-200 transition-colors text-2xl font-semibold">&times;</button>
        </div>
        <div class="px-5 py-2.5 border-b border-slate-200 bg-white flex flex-wrap items-center gap-2 text-xs">
            <label for="zeroActualScopeSelect" class="font-semibold text-slate-600">Scope:</label>
            <select id="zeroActualScopeSelect" class="text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-md px-2.5 py-1 focus:border-slate-800 focus:ring-slate-800"></select>
            <label for="zeroActualDateInput" class="font-semibold text-slate-600 ml-1">Prod Date:</label>
            <input type="date" id="zeroActualDateInput" value="{{ $selectedDate }}" class="text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-md px-2.5 py-1 focus:border-slate-800 focus:ring-slate-800">
        </div>
        <div id="zeroActualModalBody" class="p-5 overflow-y-auto flex-1 bg-slate-50">
            <p class="text-center text-slate-500 py-8 text-sm">Loading...</p>
        </div>
        <div class="p-4 border-t border-slate-200 bg-slate-50 flex justify-end">
            <button type="button" id="closeZeroActualModal" class="bg-slate-700 hover:bg-slate-800 text-white px-4 py-2 rounded-md text-xs font-semibold transition">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Modal Maintenance Checklist for Master Production Dashboard -->
<div id="masterMaintChecklistModal" class="fixed inset-0 z-50 overflow-y-auto hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div id="masterMaintBackdrop" onclick="closeMasterMaintChecklistModal()" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full border border-slate-200">
            <div class="bg-slate-900 text-white px-6 py-4 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold tracking-tight uppercase text-white">
                        Checklist Predictive Maintenance
                    </h3>
                    <p class="text-xs text-slate-400 font-medium mt-0.5">
                        Mesin: <span id="masterMaintMachineName" class="text-white font-semibold">-</span> | Tanggal Laporan: <span id="masterMaintDisplayDate" class="text-slate-200 font-semibold">-</span>
                    </p>
                </div>
                <button type="button" onclick="closeMasterMaintChecklistModal()" class="text-slate-400 hover:text-white transition-colors p-1.5 rounded-md hover:bg-slate-800">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div id="masterMaintModalBody" class="p-6 space-y-6 max-h-[70vh] overflow-y-auto">
                <div class="py-12 text-center text-slate-400 font-semibold text-xs flex flex-col items-center gap-2">
                    <svg class="animate-spin h-6 w-6 text-slate-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span>Mengambil data checklist...</span>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end">
                <button type="button" onclick="closeMasterMaintChecklistModal()" class="px-4 py-2 bg-slate-700 hover:bg-slate-800 text-white font-semibold text-xs rounded-md transition-colors">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
