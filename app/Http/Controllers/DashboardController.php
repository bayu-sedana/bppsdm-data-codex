<?php

namespace App\Http\Controllers;

use App\Models\MonthlySubmission;
use App\Models\QuarterlySubmission;
use App\Models\Satker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user()->load('satker');

        if ($user->role === 'pusat') {
            return view('dashboard', [
                'user' => $user,
                'monthlySubmissions' => MonthlySubmission::query()
                    ->where('satker_id', $user->satker_id)
                    ->latest()
                    ->limit(10)
                    ->get(),
                'quarterlySubmissions' => QuarterlySubmission::query()
                    ->where('satker_id', $user->satker_id)
                    ->latest()
                    ->limit(10)
                    ->get(),
            ]);
        }

        if ($user->role === 'viewer') {
            $satkerOrder = ['PUSLUH', 'PUSLAT', 'PUSDIK', 'PUSSS'];
            $viewerSections = Satker::query()
                ->whereIn('kode', $satkerOrder)
                ->get()
                ->sortBy(fn (Satker $satker) => array_search($satker->kode, $satkerOrder, true))
                ->values()
                ->map(function (Satker $satker): array {
                    $pageName = strtolower($satker->kode).'_page';
                    $submissions = $satker->monthlySubmissions()
                        ->where('status', 'success')
                        ->orderByDesc('tahun')
                        ->orderByDesc('bulan')
                        ->orderByDesc('id')
                        ->paginate(10, ['*'], $pageName)
                        ->withQueryString()
                        ->fragment(strtolower($satker->kode));

                    return compact('satker', 'submissions');
                });

            return view('dashboard', [
                'user' => $user,
                'viewerSections' => $viewerSections,
            ]);
        }

        return view('dashboard', [
            'user' => $user,
            'stats' => [
                'satkers' => Satker::query()->count(),
                'wilayahs' => DB::table('master_wilayahs')->count(),
                'monthly' => DB::table('monthly_submissions')->whereIn('status', ['pending', 'processing'])->count(),
                'quarterly' => DB::table('quarterly_submissions')->whereIn('import_status', ['pending', 'processing'])->count(),
            ],
        ]);
    }
}
