<?php

namespace App\Services;

use App\Models\AssemblyDailyReport;

class AssemblyReportValidator
{
    /**
     * Evaluate hard blocks (prevent submit) and soft warnings (advisory only).
     *
     * @return array{can_submit: bool, errors: array<int, string>, warnings: array<int, string>}
     */
    public function validateForSubmission(AssemblyDailyReport $report): array
    {
        $report->loadMissing(['jobs.materials', 'jobs.setupChecks']);

        $errors = [];
        $warnings = [];

        if (! $report->editor_id) {
            $errors[] = 'Editor wajib dipilih sebelum submit laporan.';
        }

        if (! $report->qc_id) {
            $errors[] = 'QC wajib dipilih sebelum submit laporan.';
        }

        if ($report->jobs->isEmpty()) {
            $errors[] = 'Minimal 1 job harus tercatat sebelum submit laporan.';
        }

        foreach ($report->jobs as $job) {
            $label = "#{$job->seq_no} {$job->part_no}";

            if ($job->output_qty < 0 || $job->ng_qty < 0) {
                $errors[] = "Job {$label}: Output dan NG tidak boleh negatif.";
            }

            if ($job->ng_qty > $job->output_qty) {
                $errors[] = "Job {$label}: Jumlah NG ({$job->ng_qty}) melebihi Output ({$job->output_qty}).";
            }

            if ($job->plan_qty === null) {
                $warnings[] = "Job {$label}: Plan Qty belum diisi.";
            }

            if ($job->materials->isEmpty()) {
                $warnings[] = "Job {$label}: Data Ten by Ten belum diisi.";
            }

            if ($job->setupChecks->isEmpty()) {
                $warnings[] = "Job {$label}: Check Sheet Job Setup belum diisi.";
            }
        }

        return [
            'can_submit' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }
}
