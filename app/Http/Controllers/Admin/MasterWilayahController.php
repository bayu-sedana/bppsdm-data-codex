<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MasterWilayahCsvImporter;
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
            'total' => DB::table('master_wilayahs')->count(),
            'provinces' => DB::table('master_wilayahs')->distinct()->count('provinsi'),
            'regencies' => DB::table('master_wilayahs')->select(['provinsi', 'kab_kota'])->distinct()->get()->count(),
            'lastUpdated' => DB::table('master_wilayahs')->max('updated_at'),
        ]);
    }

    public function update(Request $request, MasterWilayahCsvImporter $importer): RedirectResponse
    {
        $validated = $request->validate([
            'desa_csv' => ['required', 'file', 'mimes:csv,txt', 'max:20480'],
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
