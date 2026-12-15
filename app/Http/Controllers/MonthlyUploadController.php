<?php

namespace App\Http\Controllers;

use App\Jobs\ImportMonthlyExcelJob;
use App\Models\MonthlySubmission;
use App\Models\Satker;
use App\Services\MonthlyTemplateGenerator;
use App\Services\MonthlyUploadWindowService;
use App\Services\PreviousPeriodTemplateData;
use App\Support\UploadLimit;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MonthlyUploadController extends Controller
{
    public function index(
        Request $request,
        MonthlyUploadWindowService $window,
        PreviousPeriodTemplateData $previousData,
    ): View {
        $isAdmin = $request->user()->role === 'admin';
        $now = CarbonImmutable::now(config('app.timezone'));
        $satker = $isAdmin ? null : $request->user()->satker;
        $target = $now;
        $selection = [];
        $status = null;

        if ($isAdmin) {
            if ($request->hasAny(['satker_id', 'tahun', 'bulan'])) {
                [$satker, $target] = $this->adminTarget($request, $now);
                $selection = $this->selection($satker, $target);
            }
        } else {
            $status = $window->status($window->period($now->year, $now->month), $now);
        }

        $template = $satker?->monthlyTemplates()->where('is_active', true)->first();
        $submissions = $satker?->monthlySubmissions()
            ->when($isAdmin, fn ($query) => $query->where('tahun', $target->year)->where('bulan', $target->month))
            ->latest()->orderByDesc('id')->limit(10)->get() ?? collect();
        $canUseTemplate = $template && ($isAdmin || $status['is_open']);

        return view('pusat.monthly-template.index', [
            'isAdmin' => $isAdmin,
            'satker' => $satker,
            'satkers' => $isAdmin ? Satker::query()->orderBy('kode')->get() : collect(),
            'now' => $now,
            'target' => $target,
            'selection' => $selection,
            'status' => $status,
            'template' => $template,
            'canUseTemplate' => $canUseTemplate,
            'hasPreviousData' => $canUseTemplate && $previousData->monthly($template, $target) !== null,
            'submissions' => $submissions,
        ]);
    }

    public function download(
        Request $request,
        MonthlyUploadWindowService $window,
        MonthlyTemplateGenerator $generator,
        PreviousPeriodTemplateData $previousData,
    ): BinaryFileResponse {
        [$satker, $target] = $this->target(
            $request, $window, 'Template belum tersedia di luar jadwal aktif.',
        );
        $validated = $request->validate(['isi' => ['sometimes', 'required', 'in:data_sebelumnya']]);
        $withPreviousData = ($validated['isi'] ?? null) === 'data_sebelumnya';
        $template = $satker->monthlyTemplates()->where('is_active', true)->firstOrFail();
        $path = $withPreviousData
            ? DB::transaction(function () use ($template, $target, $previousData, $generator): string {
                $previous = $previousData->monthly($template, $target, lock: true);
                abort_unless($previous, 404, 'Data bulan lalu tidak tersedia untuk template aktif.');

                return $generator->generate($template, $target->year, $target->month, $previous);
            })
            : $generator->generate($template, $target->year, $target->month);
        $filename = sprintf(
            'PRADATA-MQ-%s-%04d-%02d%s.xlsx',
            $satker->kode,
            $target->year,
            $target->month,
            $withPreviousData ? '-DATA-SEBELUMNYA' : '',
        );

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    public function store(Request $request, MonthlyUploadWindowService $window): RedirectResponse
    {
        $isAdmin = $request->user()->role === 'admin';
        $fileValidator = Validator::make($request->all(), [
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:'.UploadLimit::kilobytes('monthly_submission')],
        ], [
            'file.required' => 'File Excel wajib dipilih.',
            'file.mimes' => 'File harus berformat .xlsx atau .xls.',
            'file.max' => UploadLimit::validationMessage('monthly_submission'),
        ]);

        if (! $isAdmin) {
            $fileValidator->validate();
        }

        [$satker, $target] = $this->target($request, $window, 'Jadwal upload bulanan sedang ditutup.');
        $indexUrl = $isAdmin
            ? route('admin.monthly-template.index', $this->selection($satker, $target))
            : route('pusat.monthly-template.index');

        if ($isAdmin && $fileValidator->fails()) {
            throw (new ValidationException($fileValidator))->redirectTo($indexUrl);
        }

        $template = $satker->monthlyTemplates()->where('is_active', true)->firstOrFail();
        $path = $request->file('file')->store(
            sprintf('monthly-uploads/%s/%04d-%02d', $satker->kode, $target->year, $target->month),
            'local',
        );

        $submission = $satker->monthlySubmissions()->create([
            'monthly_template_id' => $template->getKey(),
            'tahun' => $target->year,
            'bulan' => $target->month,
            'file_path' => $path,
            'status' => 'pending',
            'uploaded_by' => $request->user()->getKey(),
        ]);

        ImportMonthlyExcelJob::dispatch($submission);

        return redirect($indexUrl)
            ->with('success', 'File diterima dan masuk antrean impor. Klik Cek status untuk melihat kemajuannya.');
    }

    public function workingFile(
        Request $request,
        MonthlySubmission $submission,
        MonthlyTemplateGenerator $generator,
    ): BinaryFileResponse {
        abort_unless($request->user()->role === 'admin' || $submission->satker_id === $request->user()->satker_id, 403);

        $path = DB::transaction(function () use ($submission, $generator): string {
            $current = MonthlySubmission::query()->sharedLock()->findOrFail($submission->getKey());
            abort_unless($current->hasWorkingFile(), 404, 'Tidak ada baris gagal untuk unggahan ini.');

            return $generator->generateWorkingFile($current);
        });

        $filename = sprintf(
            'PRADATA-MQ-KERJA-%s-%04d-%02d.xlsx',
            $submission->satker->kode,
            $submission->tahun,
            $submission->bulan,
        );

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    /** @return array{Satker, CarbonImmutable} */
    private function target(Request $request, MonthlyUploadWindowService $window, string $closedMessage): array
    {
        $now = CarbonImmutable::now(config('app.timezone'));

        if ($request->user()->role === 'admin') {
            return $this->adminTarget($request, $now);
        }

        $satker = $request->user()->satker;
        abort_unless($satker, 403, 'Akun Pusat belum terhubung dengan satker.');
        $period = $window->period($now->year, $now->month);
        abort_unless($window->status($period, $now)['is_open'], 403, $closedMessage);

        return [$satker, $now];
    }

    /** @return array{Satker, CarbonImmutable} */
    private function adminTarget(Request $request, CarbonImmutable $now): array
    {
        $validator = Validator::make($request->isMethod('GET') ? $request->query() : $request->all(), [
            'satker_id' => ['required', 'integer', 'exists:satkers,id'],
            'tahun' => ['required', 'integer', 'between:2000,'.min(2100, $now->year)],
            'bulan' => ['required', 'integer', 'between:1,12'],
        ]);

        $validator->after(function ($validator) use ($now): void {
            if ($validator->errors()->isEmpty()) {
                $input = $validator->getData();
                if ((int) $input['tahun'] === $now->year && (int) $input['bulan'] > $now->month) {
                    $validator->errors()->add('bulan', 'Pilih bulan berjalan atau bulan sebelumnya.');
                }
            }
        });

        if ($validator->fails()) {
            throw (new ValidationException($validator))->redirectTo(route('admin.monthly-template.index'));
        }

        $validated = $validator->validated();
        $satker = Satker::query()->findOrFail($validated['satker_id']);
        $target = $now->startOfMonth()->setDate((int) $validated['tahun'], (int) $validated['bulan'], 1);

        return [$satker, $target];
    }

    private function selection(Satker $satker, CarbonImmutable $target): array
    {
        return ['satker_id' => $satker->getKey(), 'tahun' => $target->year, 'bulan' => $target->month];
    }
}
