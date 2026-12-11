<?php

namespace App\Http\Controllers\Pusat;

use App\Http\Controllers\Controller;
use App\Models\QuarterlySubmission;
use App\Services\QuarterlyWorkingFileExportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Mengunduh berkas kerja Excel berisi seluruh baris yang diperiksa beserta
 * kolom gagal_import. Berkas ini diperbaiki pengguna lalu diunggah kembali.
 */
class QuarterlyWorkingFileController extends Controller
{
    public function __invoke(
        Request $request,
        QuarterlySubmission $submission,
        QuarterlyWorkingFileExportService $exporter,
    ): BinaryFileResponse {
        abort_unless($submission->satker_id === $request->user()->satker_id, 403);
        abort_if($submission->failed_rows < 1, 404, 'Tidak ada baris gagal untuk unggahan ini.');

        $submission->loadMissing('satker');

        ['path' => $path, 'filename' => $filename] = $exporter->generate($submission);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }
}
