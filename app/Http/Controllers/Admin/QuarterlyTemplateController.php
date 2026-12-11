<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuarterlyTemplate;
use App\Models\Satker;
use App\Services\QuarterlyTemplateImporter;
use App\Support\UploadLimit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class QuarterlyTemplateController extends Controller
{
    public function index(): View
    {
        return view('admin.templates.quarterly', [
            'satkers' => Satker::query()->orderBy('kode')->get(),
            'templates' => QuarterlyTemplate::query()
                ->where('is_active', true)
                ->with(['satker', 'uploader'])
                ->withCount('references')
                ->orderByDesc('updated_at')
                ->get(),
        ]);
    }

    public function store(Request $request, QuarterlyTemplateImporter $importer): RedirectResponse
    {
        $validated = $request->validate([
            'satker_id' => ['required', 'integer', 'exists:satkers,id'],
            'template_file' => ['required', 'file', 'mimes:xlsx,xls', 'max:'.UploadLimit::kilobytes('quarterly_template')],
        ], [
            'template_file.required' => 'File template wajib dipilih.',
            'template_file.mimes' => 'File harus berformat .xlsx atau .xls.',
            'template_file.max' => UploadLimit::validationMessage('quarterly_template'),
        ]);

        $satker = Satker::query()->findOrFail($validated['satker_id']);
        $file = $validated['template_file'];

        try {
            $template = $importer->import($satker, $request->user(), $file->getRealPath(), $file->getClientOriginalName());
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->withErrors([
                'template_file' => 'Unggah template dibatalkan: '.$exception->getMessage(),
            ]);
        }

        return redirect()->route('admin.templates.quarterly.index')->with(
            'success',
            "Template {$template->nama_data} versi {$template->version} berhasil diaktifkan.",
        );
    }
}
