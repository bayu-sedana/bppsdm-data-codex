<?php

namespace App\Http\Controllers\Pusat;

use App\Http\Controllers\Controller;
use App\Jobs\CheckQuarterlyLinksJob;
use App\Models\QuarterlySubmission;
use App\Models\QuarterlyTemplate;
use App\Services\QuarterlyTemplateGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuarterlyTemplateDownloadController extends Controller
{
    public function index(Request $request): View
    {
        $now = CarbonImmutable::now(config('app.timezone'));

        $submissions = QuarterlySubmission::query()
            ->where('satker_id', $request->user()->satker_id)
            ->latest()
            ->limit(10)
            ->get();

        return view('pusat.quarterly-template.index', [
            'template' => $this->activeTemplate($request),
            'submissions' => $submissions,
            'linkFailures' => DB::table('quarterly_link_failures')
                ->whereIn('quarterly_submission_id', $submissions->pluck('id'))
                ->orderBy('id')
                ->get()
                ->groupBy('quarterly_submission_id'),
            'defaultYear' => $now->year,
            'defaultQuarter' => (int) ceil($now->month / 3),
        ]);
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

    public function download(Request $request, QuarterlyTemplateGenerator $generator): BinaryFileResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'triwulan' => ['required', 'integer', 'between:1,4'],
        ]);

        $template = $this->activeTemplate($request);
        abort_unless($template, 404, 'Template triwulanan aktif belum tersedia.');

        $path = $generator->generate($template, (int) $validated['tahun'], (int) $validated['triwulan']);
        $filename = sprintf(
            'PRADATA-MQ-%s-%s-%04d-TW%d.xlsx',
            $request->user()->satker->kode,
            $template->nama_data,
            $validated['tahun'],
            $validated['triwulan'],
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
