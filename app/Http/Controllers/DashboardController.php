<?php

namespace App\Http\Controllers;

use App\Models\Satker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user()->load('satker');

        return view('dashboard', [
            'user' => $user,
            'stats' => [
                'satkers' => $user->role === 'pusat' ? 1 : Satker::query()->count(),
                'wilayahs' => DB::table('master_wilayahs')->count(),
                'monthly' => DB::table('monthly_submissions')->whereIn('status', ['pending', 'processing'])->count(),
                'quarterly' => DB::table('quarterly_submissions')->whereIn('import_status', ['pending', 'processing'])->count(),
            ],
        ]);
    }
}
