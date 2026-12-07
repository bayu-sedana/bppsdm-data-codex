<?php

namespace App\Http\Controllers\Pusat;

use App\Http\Controllers\Controller;
use App\Models\QuarterlySubmission;
use App\Models\QuarterlyTemplate;
use App\Services\QuarterlyTemplateGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuarterlyTemplateDownloadController extends Controller
{
    public function index(Request $request): View
    {
        $now = CarbonImmutable::now(config('app.timezone'));

        return view('pusat.quarterly-template.index', [
            'template' => $this->activeTemplate($request),
            'submissions' => QuarterlySubmission::query()
                ->where('satker_id', $request->user()->satker_id)
                ->latest()
                ->limit(10)
                ->get(),
            'defaultYear' => $now->year,
            'defaultQuarter' => (int) ceil($now->month / 3),
        ]);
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
