<x-print-layout>
    <div class="max-w-5xl mx-auto bg-white p-6 text-slate-900 text-xs space-y-6">
        {{-- ISO Document Header --}}
        <div class="flex items-start justify-between border border-slate-900 p-3">
            <div>
                <div class="font-bold text-sm">PT DAIJO INDUSTRIAL</div>
                <div class="text-slate-700">ASSEMBLY DEPARTMENT</div>
                <div class="mt-2 font-bold text-base">LAPORAN PRODUKSI HARIAN — {{ $report->line_label }} ({{ $report->shift_label }})</div>
                <div>Tanggal: {{ $report->report_date->format('d M Y') }} · Status: {{ strtoupper($report->status) }}</div>
                <div>Editor: {{ $report->editor?->full_name ?? '-' }} · QC: {{ $report->qc?->full_name ?? '-' }}</div>
            </div>
            <div class="border-l border-slate-900 pl-3 text-[11px] space-y-0.5 min-w-[200px]">
                <div><strong>NO DOK:</strong> {{ $docs['daily_report']['no_dok'] ?? 'DI-F-P/PR/07/ASSY-018' }}</div>
                <div><strong>REV:</strong> {{ $docs['daily_report']['rev'] ?? '01' }}</div>
                <div><strong>TGL BERLAKU:</strong> {{ $docs['daily_report']['tgl_berlaku'] ?? '01-Mar-2026' }}</div>
                <div><strong>JOB SETUP DOK:</strong> {{ $docs['job_setup']['no_dok'] ?? 'DI-F-P/PR/07/ASSY-013' }}</div>
            </div>
        </div>

        {{-- Laporan 1: Summary Table --}}
        <section>
            <h2 class="font-bold text-xs uppercase mb-1.5">Laporan 1 — Ringkasan Produksi</h2>
            <table class="w-full border-collapse border border-slate-400 text-[11px]">
                <thead class="bg-slate-100">
                    <tr>
                        <th class="border border-slate-400 px-1.5 py-1">No</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-left">Cust</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-left">Part No</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-left">Part Name</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-right">Plan</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-center">MP (P/A)</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-center">Jam</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-right">Output</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-right">OK</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-right">NG</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-left">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report->jobs as $job)
                        <tr>
                            <td class="border border-slate-400 px-1.5 py-1 text-center">{{ $job->seq_no }}</td>
                            <td class="border border-slate-400 px-1.5 py-1">{{ $job->customer_name ?: '-' }}</td>
                            <td class="border border-slate-400 px-1.5 py-1 font-semibold">{{ $job->part_no }}</td>
                            <td class="border border-slate-400 px-1.5 py-1">{{ $job->part_name ?: '-' }}</td>
                            <td class="border border-slate-400 px-1.5 py-1 text-right">{{ $job->plan_qty ?? '-' }}</td>
                            <td class="border border-slate-400 px-1.5 py-1 text-center">{{ $job->mp_plan ?? '-' }} / {{ $job->mp_actual ?? '-' }}</td>
                            <td class="border border-slate-400 px-1.5 py-1 text-center">{{ substr((string) $job->start_time, 0, 5) }} - {{ substr((string) $job->end_time, 0, 5) }}</td>
                            <td class="border border-slate-400 px-1.5 py-1 text-right font-semibold">{{ $job->output_qty }}</td>
                            <td class="border border-slate-400 px-1.5 py-1 text-right">{{ $job->ok_qty }}</td>
                            <td class="border border-slate-400 px-1.5 py-1 text-right">{{ $job->ng_qty }}</td>
                            <td class="border border-slate-400 px-1.5 py-1">{{ $job->remark ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="border border-slate-400 px-2 py-3 text-center">Belum ada data job.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        {{-- Laporan 3: NG Breakdown --}}
        <section>
            <h2 class="font-bold text-xs uppercase mb-1.5">Laporan 3 — Rincian Defect / NG</h2>
            <table class="w-full border-collapse border border-slate-400 text-[11px]">
                <thead class="bg-slate-100">
                    <tr>
                        <th class="border border-slate-400 px-1.5 py-1 text-left">Job Part No</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-left">Part No NG</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-left">Defect</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-right">Qty</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-left">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @php $ngCount = 0; @endphp
                    @foreach ($report->jobs as $job)
                        @foreach ($job->ngDetails as $ng)
                            @php $ngCount++; @endphp
                            <tr>
                                <td class="border border-slate-400 px-1.5 py-1">{{ $job->part_no }}</td>
                                <td class="border border-slate-400 px-1.5 py-1">{{ $ng->part_no }}</td>
                                <td class="border border-slate-400 px-1.5 py-1">{{ $ng->defect?->name ?? '-' }}</td>
                                <td class="border border-slate-400 px-1.5 py-1 text-right">{{ $ng->qty }}</td>
                                <td class="border border-slate-400 px-1.5 py-1">{{ $ng->remark ?: '-' }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                    @if ($ngCount === 0)
                        <tr><td colspan="5" class="border border-slate-400 px-2 py-2 text-center">Tidak ada NG tercatat.</td></tr>
                    @endif
                </tbody>
            </table>
        </section>

        {{-- Laporan 4: Ten by Ten --}}
        <section>
            <h2 class="font-bold text-xs uppercase mb-1.5">Laporan 4 — Check Sheet Ten by Ten</h2>
            <table class="w-full border-collapse border border-slate-400 text-[11px]">
                <thead class="bg-slate-100">
                    <tr>
                        <th class="border border-slate-400 px-1.5 py-1 text-left">Part No FG</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-left">Part No Acc</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-left">Part Name Acc</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-left">Lot Number</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-right">Issued</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-right">Actual</th>
                        <th class="border border-slate-400 px-1.5 py-1 text-right">Bal</th>
                    </tr>
                </thead>
                <tbody>
                    @php $matCount = 0; @endphp
                    @foreach ($report->jobs as $job)
                        @foreach ($job->materials as $mat)
                            @php $matCount++; @endphp
                            <tr>
                                <td class="border border-slate-400 px-1.5 py-1">{{ $job->part_no }}</td>
                                <td class="border border-slate-400 px-1.5 py-1">{{ $mat->component_part_no }}</td>
                                <td class="border border-slate-400 px-1.5 py-1">{{ $mat->component_part_name ?: '-' }}</td>
                                <td class="border border-slate-400 px-1.5 py-1 font-mono">{{ $mat->lot_number ?: '-' }}</td>
                                <td class="border border-slate-400 px-1.5 py-1 text-right">{{ (float) $mat->issued_qty }}</td>
                                <td class="border border-slate-400 px-1.5 py-1 text-right">{{ (float) $mat->actual_usage }}</td>
                                <td class="border border-slate-400 px-1.5 py-1 text-right">{{ $mat->balance }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                    @if ($matCount === 0)
                        <tr><td colspan="7" class="border border-slate-400 px-2 py-2 text-center">Tidak ada data Ten by Ten.</td></tr>
                    @endif
                </tbody>
            </table>
        </section>

        {{-- Print button (hidden on paper) --}}
        <div class="print:hidden flex justify-end pt-2">
            <button type="button" onclick="window.print()"
                class="rounded-md bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                Cetak Laporan
            </button>
        </div>
    </div>
</x-print-layout>
