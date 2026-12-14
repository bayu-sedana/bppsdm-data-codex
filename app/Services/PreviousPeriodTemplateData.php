<?php

namespace App\Services;

use App\Models\MonthlySubmission;
use App\Models\MonthlyTemplate;
use App\Models\QuarterlySubmission;
use App\Models\QuarterlyTemplate;
use App\Support\QuarterlyImportLayout;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PreviousPeriodTemplateData
{
    public function monthly(MonthlyTemplate $template, CarbonImmutable $target, bool $lock = false): ?MonthlySubmission
    {
        $previous = $target->startOfMonth()->subMonth();
        $query = MonthlySubmission::query()
            ->where('satker_id', $template->satker_id)
            ->where('tahun', $previous->year)
            ->where('bulan', $previous->month)
            ->where('status', 'success')
            ->latest('id');
        $submission = ($lock ? $query->sharedLock() : $query)->first();

        if (! $submission || $submission->monthly_template_id !== $template->getKey() || ! $submission->rows()->exists()) {
            return null;
        }

        return $submission;
    }

    public function quarterly(QuarterlyTemplate $template, int $year, int $quarter, bool $lock = false): ?QuarterlySubmission
    {
        if (! isset(QuarterlyImportLayout::DATASETS[$template->nama_data])) {
            return null;
        }

        $query = QuarterlySubmission::query()
            ->where('satker_id', $template->satker_id)
            ->where('nama_data', $template->nama_data)
            ->where('tahun', $quarter === 1 ? $year - 1 : $year)
            ->where('triwulan', $quarter === 1 ? 4 : $quarter - 1)
            ->where('import_status', 'success')
            ->latest('id');
        $submission = ($lock ? $query->sharedLock() : $query)->first();

        if (! $submission || $submission->quarterly_template_id !== $template->getKey() || ! $this->quarterlyRows($submission)->exists()) {
            return null;
        }

        return $submission;
    }

    public function quarterlyRows(QuarterlySubmission $submission): Builder
    {
        $dataset = QuarterlyImportLayout::dataset($submission->nama_data);

        return DB::table($dataset['table'])->where('quarterly_submission_id', $submission->getKey());
    }
}
