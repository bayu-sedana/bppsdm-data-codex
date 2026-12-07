<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\QuarterlySubmission;
use App\Services\QuarterlyDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuarterlyAvailabilityController extends Controller
{
    public function __invoke(Request $request, QuarterlyDataService $quarterlyData): JsonResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'between:2000,2100'],
        ]);

        $submissions = QuarterlySubmission::query()
            ->with('satker:id,kode,nama')
            ->where('tahun', $validated['tahun'])
            ->where('import_status', 'success')
            ->whereIn('nama_data', ['KELOMPOK_DISULUH', 'MASYARAKAT_DILATIH', 'PESERTA_DIDIK'])
            ->orderBy('nama_data')
            ->orderBy('satker_id')
            ->orderBy('triwulan')
            ->get();

        $enrichedCounts = [];
        foreach ($submissions->groupBy('nama_data') as $datasetName => $datasetSubmissions) {
            $dataset = $quarterlyData->dataset($datasetName);
            if (! $dataset) {
                continue;
            }

            $counts = DB::table($dataset['table'].' as data')
                ->join('kusuka_nik_caches as cache', 'cache.nik', '=', 'data.'.$dataset['nik'])
                ->whereIn('data.quarterly_submission_id', $datasetSubmissions->pluck('id'))
                ->where('cache.kusuka_status_pencarian', 'FOUND')
                ->groupBy('data.quarterly_submission_id')
                ->selectRaw('data.quarterly_submission_id, COUNT(*) as aggregate')
                ->pluck('aggregate', 'quarterly_submission_id');

            foreach ($counts as $submissionId => $count) {
                $enrichedCounts[(int) $submissionId] = (int) $count;
            }
        }

        $data = $submissions->map(fn (QuarterlySubmission $submission): array => [
            'nama_data' => $submission->nama_data,
            'satker' => $submission->satker->kode,
            'tahun' => (int) $submission->tahun,
            'triwulan' => (int) $submission->triwulan,
            'total_rows' => (int) $submission->total_rows,
            'enriched_rows' => $enrichedCounts[$submission->id] ?? 0,
            'last_updated_at' => $submission->updated_at?->format('Y-m-d H:i:s'),
        ])->values();

        return response()->json([
            'status' => 200,
            'message' => 'Berhasil',
            'data' => $data,
        ]);
    }
}
