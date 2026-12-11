<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MonthlyTemplate;
use App\Models\Satker;
use App\Services\MonthlyTemplateImporter;
use App\Support\UploadLimit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class MonthlyTemplateController extends Controller
{
    public function index(): View
    {
        return view('admin.templates.monthly', [
            'satkers' => Satker::query()->orderBy('kode')->get(),
            'templates' => MonthlyTemplate::query()
                ->where('is_active', true)
                ->with(['satker', 'uploader', 'sheets.columns.references'])
                ->orderByDesc('updated_at')
                ->get(),
        ]);
    }

    public function store(Request $request, MonthlyTemplateImporter $importer): RedirectResponse
    {
        $validated = $request->validate([
            'satker_id' => ['required', 'integer', 'exists:satkers,id'],
            'template_file' => ['required', 'file', 'mimes:xlsx,xls', 'max:'.UploadLimit::kilobytes('monthly_template')],
        ], [
            'template_file.required' => 'File template wajib dipilih.',
            'template_file.mimes' => 'File harus berformat .xlsx atau .xls.',
            'template_file.max' => UploadLimit::validationMessage('monthly_template'),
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

        return redirect()->route('admin.templates.monthly.index')->with(
            'success',
            "Template {$satker->kode} versi {$template->version} berhasil diaktifkan.",
        );
    }
}
