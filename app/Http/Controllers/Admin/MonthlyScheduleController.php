<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MonthlyPeriod;
use App\Services\MonthlyUploadWindowService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonthlyScheduleController extends Controller
{
    public function index(MonthlyUploadWindowService $window): View
    {
        $now = CarbonImmutable::now(config('app.timezone'));
        $period = $window->period($now->year, $now->month)->load('extender');

        return view('admin.monthly-schedule.index', [
            'period' => $period,
            'status' => $window->status($period, $now),
            'now' => $now,
        ]);
    }

    public function extend(Request $request, MonthlyPeriod $monthlyPeriod, MonthlyUploadWindowService $window): RedirectResponse
    {
        $now = CarbonImmutable::now(config('app.timezone'));
        abort_unless($monthlyPeriod->tahun === $now->year && $monthlyPeriod->bulan === $now->month, 422);

        $window->extend($monthlyPeriod, $request->user());

        return redirect()->route('admin.monthly-schedule.index')
            ->with('success', 'Batas unggah bulan berjalan diperpanjang sampai tanggal 18.');
    }
}
