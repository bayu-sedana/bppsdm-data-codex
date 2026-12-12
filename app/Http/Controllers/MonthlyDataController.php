<?php

namespace App\Http\Controllers;

use App\Models\MonthlySubmission;
use App\Models\MonthlyTemplateSheet;
use App\Models\Satker;
use App\Services\MonthlyDataExportService;
use App\Services\MonthlyDataPivotService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MonthlyDataController extends Controller
{
    public function index(Request $request, MonthlyDataPivotService $pivotService)
    {
        $filters = $request->validate([
            'satker_id' => ['nullable', 'integer', 'exists:satkers,id'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'sheet_id' => ['nullable', 'integer'],
        ]);

        $this->guardPusatSatker($request, isset($filters['satker_id']) ? (int) $filters['satker_id'] : null);
        $submissionsQuery = $this->scopedSuccessfulSubmissions($request);
        $selectedSatkerId = $request->user()->role === 'pusat'
            ? $request->user()->satker_id
            : ($filters['satker_id'] ?? null);

        $years = (clone $submissionsQuery)
            ->where('satker_id', $selectedSatkerId)
            ->select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun');

        $selectedYear = isset($filters['tahun']) ? (int) $filters['tahun'] : null;
        $selectedMonth = isset($filters['bulan']) ? (int) $filters['bulan'] : null;

        if ($request->user()->role === 'pusat' && (! $selectedYear || ! $selectedMonth)) {
            $latest = (clone $submissionsQuery)->latest('tahun')->latest('bulan')->first();
            $selectedYear ??= $latest?->tahun;
            $selectedMonth ??= $latest?->bulan;
        }

        $months = (clone $submissionsQuery)
            ->where('satker_id', $selectedSatkerId)
            ->where('tahun', $selectedYear)
            ->select('bulan')->distinct()->orderByDesc('bulan')->pluck('bulan');

        $submission = null;
        $sheets = collect();
        $selectedSheet = null;
        $rows = null;
        $pivot = null;

        if ($selectedSatkerId && $selectedYear && $selectedMonth) {
            $submission = (clone $submissionsQuery)
                ->with(['satker', 'template.sheets.columns'])
                ->where('satker_id', $selectedSatkerId)
                ->where('tahun', $selectedYear)
                ->where('bulan', $selectedMonth)
                ->latest('id')
                ->first();

            if ($submission) {
                $sheets = $submission->template->sheets;
                $selectedSheetId = isset($filters['sheet_id']) ? (int) $filters['sheet_id'] : $sheets->first()?->getKey();
                $selectedSheet = $sheets->firstWhere('id', $selectedSheetId);

                if ($selectedSheet) {
                    $pivot = $pivotService->build($submission, $selectedSheet);
                    $page = LengthAwarePaginator::resolveCurrentPage();
                    $rows = new LengthAwarePaginator(
                        array_slice($pivot['rows'], ($page - 1) * 50, 50),
                        count($pivot['rows']),
                        50,
                        $page,
                        ['path' => $request->url(), 'query' => $request->query()],
                    );
                }
            }
        }

        $satkers = $request->user()->role === 'pusat'
            ? Satker::query()->whereKey($request->user()->satker_id)->get()
            : Satker::query()->orderBy('kode')->get();

        return view('monthly-data.index', compact(
            'satkers', 'years', 'months', 'submission', 'sheets', 'selectedSheet', 'rows',
            'selectedSatkerId', 'selectedYear', 'selectedMonth', 'pivot',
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

        $months = collect();
        if (isset($filters['tahun'])) {
            $months = (clone $submissionsQuery)
                ->where('tahun', $filters['tahun'])
                ->select('bulan')
                ->distinct()
                ->orderByDesc('bulan')
                ->pluck('bulan')
                ->map(fn ($month) => (int) $month)
                ->values();
        }

        return response()->json(compact('years', 'months'));
    }

    public function export(Request $request, MonthlyDataExportService $exporter): BinaryFileResponse
    {
        $filters = $request->validate([
            'satker_id' => ['required', 'integer', 'exists:satkers,id'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'sheet_id' => ['required', 'integer'],
        ]);

        $this->guardPusatSatker($request, (int) $filters['satker_id']);

        $submission = $this->scopedSuccessfulSubmissions($request)
            ->with(['satker', 'template'])
            ->where('satker_id', $filters['satker_id'])
            ->where('tahun', $filters['tahun'])
            ->where('bulan', $filters['bulan'])
            ->latest('id')
            ->firstOrFail();

        $sheet = MonthlyTemplateSheet::query()
            ->with('columns')
            ->where('monthly_template_id', $submission->monthly_template_id)
            ->findOrFail($filters['sheet_id']);

        ['path' => $path, 'filename' => $filename] = $exporter->generate($submission, $sheet);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    private function scopedSuccessfulSubmissions(Request $request): Builder
    {
        return MonthlySubmission::query()
            ->where('status', 'success')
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
