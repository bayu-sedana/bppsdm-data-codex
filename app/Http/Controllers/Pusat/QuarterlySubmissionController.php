<?php

namespace App\Http\Controllers\Pusat;

use App\Http\Controllers\Controller;
use App\Jobs\ImportQuarterlyExcelJob;
use App\Models\QuarterlySubmission;
use App\Models\QuarterlyTemplate;
use App\Services\QuarterlyTemplateParser;
use App\Support\UploadLimit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class QuarterlySubmissionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'triwulan' => ['required', 'integer', 'between:1,4'],
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:'.UploadLimit::kilobytes('quarterly_submission')],
        ], [
            'file.required' => 'File Excel wajib dipilih.',
            'file.mimes' => 'File harus berformat .xlsx atau .xls.',
            'file.max' => UploadLimit::validationMessage('quarterly_submission'),
        ]);

        abort_unless($request->user()->satker_id, 403, 'Akun Pusat belum terhubung dengan satker.');

        $template = QuarterlyTemplate::query()
            ->where('satker_id', $request->user()->satker_id)
            ->where('is_active', true)
            ->latest('version')
            ->firstOrFail();
        abort_unless(isset(QuarterlyTemplateParser::STANDARD_COLUMNS[$template->nama_data]), 422, 'Dataset ini belum memiliki tabel triwulanan baku.');

        $path = $request->file('file')->store(sprintf(
            'quarterly-uploads/%s/%s/%04d-TW%d',
            $request->user()->satker->kode,
            $template->nama_data,
            $validated['tahun'],
            $validated['triwulan'],
        ), 'local');

        $submission = QuarterlySubmission::query()->create([
            'satker_id' => $request->user()->satker_id,
            'quarterly_template_id' => $template->getKey(),
            'nama_data' => $template->nama_data,
            'tahun' => $validated['tahun'],
            'triwulan' => $validated['triwulan'],
            'file_path' => $path,
            'import_status' => 'pending',
            'enrichment_status' => 'pending',
            'uploaded_by' => $request->user()->getKey(),
        ]);

        ImportQuarterlyExcelJob::dispatch($submission);

        return to_route('pusat.quarterly-template.index')
            ->with('success', 'File diterima dan masuk antrean impor triwulanan. Klik Cek status untuk melihat kemajuannya.');
    }
}
