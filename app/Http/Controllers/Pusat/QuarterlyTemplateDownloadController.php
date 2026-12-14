<?php

namespace App\Http\Controllers\Pusat;

use App\Http\Controllers\Controller;
use App\Jobs\CheckQuarterlyLinksJob;
use App\Models\QuarterlySubmission;
use App\Models\QuarterlyTemplate;
use App\Services\PreviousPeriodTemplateData;
use App\Services\QuarterlyTemplateGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuarterlyTemplateDownloadController extends Controller
{
    private const PERIOD_RULES = [
        'tahun' => ['required', 'integer', 'between:2000,2100'],
        'triwulan' => ['required', 'integer', 'between:1,4'],
    ];

    public function index(Request $request, PreviousPeriodTemplateData $previousData): View
    {
        $now = CarbonImmutable::now(config('app.timezone'));
        $defaultQuarter = (int) ceil($now->month / 3);
        $downloadPeriod = validator([
            'tahun' => $request->old('tahun', $now->year),
            'triwulan' => $request->old('triwulan', $defaultQuarter),
        ], self::PERIOD_RULES);
        $period = $downloadPeriod->fails()
            ? ['tahun' => $now->year, 'triwulan' => $defaultQuarter]
            : $downloadPeriod->validated();
        $year = (int) $period['tahun'];
        $quarter = (int) $period['triwulan'];
        $template = $this->activeTemplate($request);

        $submissions = QuarterlySubmission::query()
            ->where('satker_id', $request->user()->satker_id)
            ->latest()
            ->limit(10)
            ->get();

        return view('pusat.quarterly-template.index', [
            'template' => $template,
            'submissions' => $submissions,
            'linkFailures' => DB::table('quarterly_link_failures')
                ->whereIn('quarterly_submission_id', $submissions->pluck('id'))
                ->orderBy('id')
                ->get()
                ->groupBy('quarterly_submission_id'),
            'defaultYear' => $now->year,
            'defaultQuarter' => $defaultQuarter,
            'downloadYear' => $year,
            'downloadQuarter' => $quarter,
            'hasPreviousData' => $template && $previousData->quarterly($template, $year, $quarter) !== null,
        ]);
    }

    public function availability(Request $request, PreviousPeriodTemplateData $previousData): JsonResponse
    {
        $period = $request->validate(self::PERIOD_RULES);
        $template = $this->activeTemplate($request);

        return response()->json([
            'available' => $template && $previousData->quarterly($template, (int) $period['tahun'], (int) $period['triwulan']) !== null,
        ])->header('Cache-Control', 'no-store, private');
    }

    /**
     * Menjadwalkan ulang pemeriksaan tautan dari awal untuk satu unggahan.
     */
    public function recheckLinks(Request $request, QuarterlySubmission $submission): RedirectResponse
    {
        abort_unless($submission->satker_id === $request->user()->satker_id, 403);

        if ($submission->import_status !== 'success') {
            return to_route('pusat.quarterly-template.index')
                ->withErrors(['link_check' => 'Pemeriksaan tautan hanya tersedia untuk unggahan yang berhasil diimpor.']);
        }

        DB::table('quarterly_link_failures')
            ->where('quarterly_submission_id', $submission->getKey())
            ->delete();

        $submission->update([
            'link_check_status' => 'pending',
            'link_check_cursor' => 0,
            'link_check_total' => 0,
            'link_check_failed' => 0,
            'link_check_checked_at' => null,
        ]);

        CheckQuarterlyLinksJob::dispatch($submission);

        return to_route('pusat.quarterly-template.index')
            ->with('success', 'Pemeriksaan tautan dijadwalkan ulang dan berjalan di background.');
    }

    public function download(
        Request $request,
        QuarterlyTemplateGenerator $generator,
        PreviousPeriodTemplateData $previousData,
    ): BinaryFileResponse {
        $validated = $request->validate([...self::PERIOD_RULES, 'isi' => ['sometimes', 'required', 'in:data_sebelumnya']]);
        $year = (int) $validated['tahun'];
        $quarter = (int) $validated['triwulan'];
        $withPreviousData = ($validated['isi'] ?? null) === 'data_sebelumnya';

        $template = $this->activeTemplate($request);
        abort_unless($template, 404, 'Template triwulanan aktif belum tersedia.');

        $path = $withPreviousData
            ? DB::transaction(function () use ($template, $year, $quarter, $previousData, $generator): string {
                $previous = $previousData->quarterly($template, $year, $quarter, lock: true);
                abort_unless($previous, 404, 'Data triwulan lalu tidak tersedia untuk template aktif.');

                return $generator->generate($template, $year, $quarter, $previous);
            })
            : $generator->generate($template, $year, $quarter);
        $filename = sprintf(
            'PRADATA-MQ-%s-%s-%04d-TW%d%s.xlsx',
            $request->user()->satker->kode,
            $template->nama_data,
            $year,
            $quarter,
            $withPreviousData ? '-DATA-SEBELUMNYA' : '',
        );

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    private function activeTemplate(Request $request): ?QuarterlyTemplate
    {
        return QuarterlyTemplate::query()
            ->where('satker_id', $request->user()->satker_id)
            ->where('is_active', true)
            ->latest('version')
            ->first();
    }
}
