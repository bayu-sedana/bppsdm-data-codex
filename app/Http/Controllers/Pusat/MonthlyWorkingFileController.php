<?php

namespace App\Http\Controllers\Pusat;

use App\Http\Controllers\Controller;
use App\Models\MonthlySubmission;
use App\Services\MonthlyTemplateGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MonthlyWorkingFileController extends Controller
{
    public function __invoke(
        Request $request,
        MonthlySubmission $submission,
        MonthlyTemplateGenerator $generator,
    ): BinaryFileResponse {
        abort_unless($submission->satker_id === $request->user()->satker_id, 403);

        $path = DB::transaction(function () use ($submission, $generator): string {
            $current = MonthlySubmission::query()->sharedLock()->findOrFail($submission->getKey());
            abort_unless($current->hasWorkingFile(), 404, 'Tidak ada baris gagal untuk unggahan ini.');

            return $generator->generateWorkingFile($current);
        });

        $filename = sprintf(
            'PRADATA-MQ-KERJA-%s-%04d-%02d.xlsx',
            $request->user()->satker->kode,
            $submission->tahun,
            $submission->bulan,
        );

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }
}
