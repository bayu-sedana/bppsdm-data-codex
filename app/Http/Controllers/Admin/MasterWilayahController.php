<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MasterWilayahCsvImporter;
use App\Support\UploadLimit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class MasterWilayahController extends Controller
{
    public function index(): View
    {
        return view('admin.wilayah.index', [
            'lastUpdated' => DB::table('master_wilayahs')->max('updated_at'),
        ]);
    }

    public function update(Request $request, MasterWilayahCsvImporter $importer): RedirectResponse
    {
        $validated = $request->validate([
            'desa_csv' => ['required', 'file', 'mimes:csv,txt', 'max:'.UploadLimit::kilobytes('master_wilayah_csv')],
        ], [
            'desa_csv.required' => 'File CSV wajib dipilih.',
            'desa_csv.mimes' => 'File harus berformat .csv.',
            'desa_csv.max' => UploadLimit::validationMessage('master_wilayah_csv'),
        ]);

        try {
            $total = $importer->import($validated['desa_csv']->getRealPath());
            $validated['desa_csv']->storeAs('master-wilayah', 'desa-latest.csv', 'local');
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['desa_csv' => 'Pembaruan dibatalkan: '.$exception->getMessage()]);
        }

        return redirect()->route('admin.wilayah.index')
            ->with('success', number_format($total, 0, ',', '.').' wilayah unik berhasil diperbarui.');
    }
}
