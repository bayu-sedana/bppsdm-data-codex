<?php

namespace App\Http\Controllers\Pusat;

use App\Http\Controllers\Controller;
use App\Jobs\ImportMonthlyExcelJob;
use App\Models\MonthlySubmission;
use App\Models\MonthlyTemplate;
use App\Services\MonthlyUploadWindowService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonthlySubmissionController extends Controller
{
    public function index(Request $request, MonthlyUploadWindowService $window): View
    {
        $now = CarbonImmutable::now(config('app.timezone'));
        $period = $window->period($now->year, $now->month);
        $template = MonthlyTemplate::query()
            ->where('satker_id', $request->user()->satker_id)
            ->where('is_active', true)
            ->first();
        $submissions = MonthlySubmission::query()
            ->where('satker_id', $request->user()->satker_id)
            ->latest()
            ->limit(10)
            ->get();

        return view('pusat.monthly-submissions.index', [
            'now' => $now,
            'status' => $window->status($period, $now),
            'template' => $template,
            'submissions' => $submissions,
        ]);
    }

    public function store(Request $request, MonthlyUploadWindowService $window): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:51200'],
        ], [
            'file.required' => 'File Excel wajib dipilih.',
            'file.mimes' => 'File harus berformat .xlsx atau .xls.',
            'file.max' => 'Ukuran file maksimal 50 MB.',
        ]);

        abort_unless($request->user()->satker_id, 403, 'Akun Pusat belum terhubung dengan satker.');

        $now = CarbonImmutable::now(config('app.timezone'));
        $period = $window->period($now->year, $now->month);
        abort_unless($window->status($period, $now)['is_open'], 403, 'Jadwal upload bulanan sedang ditutup.');

        $template = MonthlyTemplate::query()
            ->where('satker_id', $request->user()->satker_id)
            ->where('is_active', true)
            ->firstOrFail();
        $path = $request->file('file')->store(
            sprintf('monthly-uploads/%s/%04d-%02d', $request->user()->satker->kode, $now->year, $now->month),
            'local',
        );

        $submission = MonthlySubmission::query()->create([
            'satker_id' => $request->user()->satker_id,
            'monthly_template_id' => $template->getKey(),
            'tahun' => $now->year,
            'bulan' => $now->month,
            'file_path' => $path,
            'status' => 'pending',
            'uploaded_by' => $request->user()->getKey(),
        ]);

        ImportMonthlyExcelJob::dispatch($submission);

        return to_route('pusat.monthly-submissions.index')
            ->with('success', 'File diterima dan masuk antrean impor. Status akan diperbarui otomatis.');
    }
}
