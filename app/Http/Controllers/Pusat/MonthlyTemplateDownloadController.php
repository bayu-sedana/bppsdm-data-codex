<?php

namespace App\Http\Controllers\Pusat;

use App\Http\Controllers\Controller;
use App\Models\MonthlySubmission;
use App\Models\MonthlyTemplate;
use App\Services\MonthlyTemplateGenerator;
use App\Services\MonthlyUploadWindowService;
use App\Services\PreviousPeriodTemplateData;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MonthlyTemplateDownloadController extends Controller
{
    public function index(
        Request $request,
        MonthlyUploadWindowService $window,
        PreviousPeriodTemplateData $previousData,
    ): View {
        $now = CarbonImmutable::now(config('app.timezone'));
        $period = $window->period($now->year, $now->month);
        $status = $window->status($period, $now);
        $template = MonthlyTemplate::query()
            ->where('satker_id', $request->user()->satker_id)
            ->where('is_active', true)
            ->first();

        return view('pusat.monthly-template.index', [
            'now' => $now,
            'period' => $period,
            'status' => $status,
            'template' => $template,
            'hasPreviousData' => $status['is_open'] && $template && $previousData->monthly($template, $now) !== null,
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
        PreviousPeriodTemplateData $previousData,
    ): BinaryFileResponse {
        $now = CarbonImmutable::now(config('app.timezone'));
        $period = $window->period($now->year, $now->month);
        abort_unless($window->status($period, $now)['is_open'], 403, 'Template belum tersedia di luar jadwal aktif.');

        $validated = $request->validate(['isi' => ['sometimes', 'required', 'in:data_sebelumnya']]);
        $withPreviousData = ($validated['isi'] ?? null) === 'data_sebelumnya';
        $template = MonthlyTemplate::query()
            ->where('satker_id', $request->user()->satker_id)
            ->where('is_active', true)
            ->firstOrFail();
        $path = $withPreviousData
            ? DB::transaction(function () use ($template, $now, $previousData, $generator): string {
                $previous = $previousData->monthly($template, $now, lock: true);
                abort_unless($previous, 404, 'Data bulan lalu tidak tersedia untuk template aktif.');

                return $generator->generate($template, $now->year, $now->month, $previous);
            })
            : $generator->generate($template, $now->year, $now->month);
        $filename = sprintf(
            'PRADATA-MQ-%s-%04d-%02d%s.xlsx',
            $request->user()->satker->kode,
            $now->year,
            $now->month,
            $withPreviousData ? '-DATA-SEBELUMNYA' : '',
        );

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }
}
