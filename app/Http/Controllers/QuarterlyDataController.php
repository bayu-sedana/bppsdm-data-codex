<?php

namespace App\Http\Controllers;

use App\Models\QuarterlySubmission;
use App\Models\Satker;
use App\Services\QuarterlyDataExportService;
use App\Services\QuarterlyDataService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuarterlyDataController extends Controller
{
    public function index(Request $request, QuarterlyDataService $dataService): View
    {
        $filters = $request->validate([
            'satker_id' => ['nullable', 'integer', 'exists:satkers,id'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
            'triwulan' => ['nullable', 'integer', 'between:1,4'],
        ]);

        $this->guardPusatSatker($request, isset($filters['satker_id']) ? (int) $filters['satker_id'] : null);
        $submissionsQuery = $this->scopedSuccessfulSubmissions($request);
        $selectedSatkerId = $request->user()->role === 'pusat'
            ? $request->user()->satker_id
            : ($filters['satker_id'] ?? null);
        $selectedYear = isset($filters['tahun']) ? (int) $filters['tahun'] : null;
        $selectedQuarter = isset($filters['triwulan']) ? (int) $filters['triwulan'] : null;

        $years = (clone $submissionsQuery)
            ->when($selectedSatkerId, fn (Builder $query) => $query->where('satker_id', $selectedSatkerId))
            ->select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun');

        if ($request->user()->role === 'pusat' && (! $selectedYear || ! $selectedQuarter)) {
            $latest = (clone $submissionsQuery)->latest('tahun')->latest('triwulan')->first();
            $selectedYear ??= $latest?->tahun;
            $selectedQuarter ??= $latest?->triwulan;
        }

        $quarters = (clone $submissionsQuery)
            ->when($selectedSatkerId, fn (Builder $query) => $query->where('satker_id', $selectedSatkerId))
            ->when($selectedYear, fn (Builder $query) => $query->where('tahun', $selectedYear))
            ->select('triwulan')->distinct()->orderBy('triwulan')->pluck('triwulan');

        $submission = null;
        $columns = [];
        $rows = null;
        if ($selectedSatkerId && $selectedYear && $selectedQuarter) {
            $submission = (clone $submissionsQuery)
                ->with(['satker', 'template'])
                ->where('satker_id', $selectedSatkerId)
                ->where('tahun', $selectedYear)
                ->where('triwulan', $selectedQuarter)
                ->latest('id')
                ->first();

            if ($submission && $dataService->dataset($submission->nama_data)) {
                $columns = $dataService->columns($submission);
                $rows = $dataService->query($submission)
                    ->orderBy('data.id')
                    ->paginate(50)
                    ->withQueryString();
            }
        }

        $satkers = $request->user()->role === 'pusat'
            ? Satker::query()->whereKey($request->user()->satker_id)->get()
            : Satker::query()->orderBy('kode')->get();

        return view('quarterly-data.index', compact(
            'satkers', 'years', 'quarters', 'submission', 'columns', 'rows',
            'selectedSatkerId', 'selectedYear', 'selectedQuarter',
        ));
    }

    public function options(Request $request)
    {
        $filters = $request->validate([
            'satker_id' => ['required', 'integer', 'exists:satkers,id'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $this->guardPusatSatker($request, (int) $filters['satker_id']);
        $submissionsQuery = $this->scopedSuccessfulSubmissions($request)
            ->where('satker_id', $filters['satker_id']);

        $years = (clone $submissionsQuery)
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($year) => (int) $year)
            ->values();

        $quarters = collect();
        if (isset($filters['tahun'])) {
            $quarters = (clone $submissionsQuery)
                ->where('tahun', $filters['tahun'])
                ->select('triwulan')
                ->distinct()
                ->orderBy('triwulan')
                ->pluck('triwulan')
                ->map(fn ($quarter) => (int) $quarter)
                ->values();
        }

        return response()->json(compact('years', 'quarters'));
    }

    public function export(
        Request $request,
        QuarterlyDataExportService $exporter,
        QuarterlyDataService $dataService,
    ): BinaryFileResponse {
        $filters = $request->validate([
            'satker_id' => ['required', 'integer', 'exists:satkers,id'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'triwulan' => ['required', 'integer', 'between:1,4'],
        ]);
        $this->guardPusatSatker($request, (int) $filters['satker_id']);

        $submission = $this->scopedSuccessfulSubmissions($request)
            ->with('satker')
            ->where('satker_id', $filters['satker_id'])
            ->where('tahun', $filters['tahun'])
            ->where('triwulan', $filters['triwulan'])
            ->latest('id')
            ->firstOrFail();
        abort_unless($dataService->dataset($submission->nama_data), 422, 'Dataset triwulanan ini belum memiliki tabel baku.');

        ['path' => $path, 'filename' => $filename] = $exporter->generate(
            $submission,
            null,
        );

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    private function scopedSuccessfulSubmissions(Request $request): Builder
    {
        return QuarterlySubmission::query()
            ->where('import_status', 'success')
            ->when(
                $request->user()->role === 'pusat',
                fn (Builder $query) => $query->where('satker_id', $request->user()->satker_id),
            );
    }

    private function guardPusatSatker(Request $request, ?int $satkerId): void
    {
        if ($request->user()->role === 'pusat') {
            abort_unless($request->user()->satker_id, 403, 'Akun pusat belum terhubung ke satker.');
            abort_if($satkerId && $satkerId !== $request->user()->satker_id, 403);
        }
    }
}
