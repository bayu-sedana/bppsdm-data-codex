<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\QuarterlySubmission;
use App\Services\QuarterlyDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class QuarterlyDataController extends Controller
{
    public function __invoke(Request $request, QuarterlyDataService $quarterlyData): JsonResponse
    {
        $validated = $request->validate([
            'nama_data' => ['required', 'string', Rule::in([
                'KELOMPOK_DISULUH',
                'MASYARAKAT_DILATIH',
                'PESERTA_DIDIK',
            ])],
            'triwulan' => ['required', 'integer', 'between:1,4'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'between:1,1000'],
        ]);

        $page = (int) ($validated['page'] ?? 1);
        $limit = (int) ($validated['limit'] ?? 100);
        $submission = QuarterlySubmission::query()
            ->where('nama_data', $validated['nama_data'])
            ->where('tahun', $validated['tahun'])
            ->where('triwulan', $validated['triwulan'])
            ->where('import_status', 'success')
            ->latest('id')
            ->first();

        if (! $submission) {
            return $this->response($validated, $page, $limit, 0, []);
        }

        $paginator = $quarterlyData->query($submission)
            ->orderBy('data.id')
            ->paginate($limit, ['*'], 'page', $page);

        $data = array_map(function (object $row): array {
            $flatRow = (array) $row;
            unset($flatRow['_row_id']);

            return $flatRow;
        }, $paginator->items());

        return $this->response($validated, $page, $limit, $paginator->total(), $data);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<int, array<string, mixed>>  $data
     */
    private function response(array $validated, int $page, int $limit, int $total, array $data): JsonResponse
    {
        return response()->json([
            'status' => 200,
            'message' => 'Berhasil',
            'meta' => [
                'nama_data' => $validated['nama_data'],
                'tahun' => (int) $validated['tahun'],
                'triwulan' => (int) $validated['triwulan'],
                'page' => $page,
                'limit' => $limit,
                'total_data' => $total,
                'total_pages' => $total === 0 ? 0 : (int) ceil($total / $limit),
            ],
            'data' => $data,
        ]);
    }
}
