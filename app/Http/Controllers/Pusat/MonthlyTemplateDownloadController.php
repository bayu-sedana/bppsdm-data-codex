<?php

namespace App\Http\Controllers\Pusat;

use App\Http\Controllers\Controller;
use App\Models\MonthlySubmission;
use App\Models\MonthlyTemplate;
use App\Services\MonthlyTemplateGenerator;
use App\Services\MonthlyUploadWindowService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MonthlyTemplateDownloadController extends Controller
{
    public function index(Request $request, MonthlyUploadWindowService $window): View
    {
        $now = CarbonImmutable::now(config('app.timezone'));
        $period = $window->period($now->year, $now->month);
        $template = MonthlyTemplate::query()
            ->where('satker_id', $request->user()->satker_id)
            ->where('is_active', true)
            ->first();

        return view('pusat.monthly-template.index', [
            'now' => $now,
            'period' => $period,
            'status' => $window->status($period, $now),
            'template' => $template,
            'submissions' => MonthlySubmission::query()
                ->where('satker_id', $request->user()->satker_id)
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }

    public function download(
        Request $request,
        MonthlyUploadWindowService $window,
        MonthlyTemplateGenerator $generator,
    ): BinaryFileResponse {
        $now = CarbonImmutable::now(config('app.timezone'));
        $period = $window->period($now->year, $now->month);
        abort_unless($window->status($period, $now)['is_open'], 403, 'Template belum tersedia di luar jadwal aktif.');

        $template = MonthlyTemplate::query()
            ->where('satker_id', $request->user()->satker_id)
            ->where('is_active', true)
            ->firstOrFail();
        $path = $generator->generate($template, $now->year, $now->month);
        $filename = sprintf('PRADATA-MQ-%s-%04d-%02d.xlsx', $request->user()->satker->kode, $now->year, $now->month);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }
}
