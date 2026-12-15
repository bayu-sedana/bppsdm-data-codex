<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · PRADATA-MQ</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-marine-50 text-marine-950 antialiased">
<div class="min-h-screen lg:flex">
    <div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-marine-950/40 lg:hidden"></div>
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-marine-950 text-white shadow-lg transition-transform duration-200 lg:static lg:translate-x-0 lg:shadow-none">
        <div class="flex h-20 items-center gap-3 border-b border-white/10 px-6">
            <img src="/logo-pmq.png" alt="Logo PMQ" class="size-11 shrink-0 object-contain">
            <div>
                <p class="text-lg font-bold tracking-tight">PRADATA-MQ</p>
                <p class="text-xs text-ocean-200/70">Monthly &amp; Quarterly Data</p>
            </div>
        </div>

        <nav class="flex-1 space-y-7 overflow-y-auto px-4 py-6" aria-label="Navigasi utama">
            @php
                $dashboardActive = request()->routeIs('dashboard');
                $usersActive = request()->routeIs('admin.users.*');
                $apiClientsActive = request()->routeIs('admin.api-clients.*');
                $wilayahActive = request()->routeIs('admin.wilayah.*');
                $monthlyTemplatesActive = request()->routeIs('admin.templates.monthly.*');
                $quarterlyTemplatesActive = request()->routeIs('admin.templates.quarterly.*');
                $monthlyScheduleActive = request()->routeIs('admin.monthly-schedule.*');
                $enrichmentActive = request()->routeIs('admin.kusuka-enrichment.*');
                $monthlyDataActive = request()->routeIs('monthly-data.*', 'pusat.monthly-template.*', 'pusat.monthly-submissions.*', 'admin.monthly-template.*', 'admin.monthly-submissions.*');
                $quarterlyDataActive = request()->routeIs('quarterly-data.*', 'pusat.quarterly-template.*', 'pusat.quarterly-submissions.*');
            @endphp
            <div>
                <p class="px-3 text-[11px] font-bold uppercase tracking-[0.18em] text-ocean-200/45">Ringkasan</p>
                <a href="{{ route('dashboard') }}" @class(['nav-link', 'nav-link-active' => $dashboardActive, 'mt-2', 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2 focus-visible:ring-offset-marine-950']) @if($dashboardActive) aria-current="page" @endif>
                    <span class="grid size-8 place-items-center rounded-lg bg-ocean-500/20 text-ocean-500" aria-hidden="true"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V10Z" /></svg></span>
                    Dashboard
                </a>
            </div>

            @if(auth()->user()->role === 'admin')
                <div>
                    <p class="px-3 text-[11px] font-bold uppercase tracking-[0.18em] text-ocean-200/45">Administrasi</p>
                    <div class="mt-2 space-y-1">
                        <a href="{{ route('admin.users.index') }}" @class(['nav-link min-h-11', 'nav-link-active' => $usersActive, 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2 focus-visible:ring-offset-marine-950']) @if($usersActive) aria-current="page" @endif><span aria-hidden="true"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="3" /><path stroke-linecap="round" stroke-linejoin="round" d="M5 20a7 7 0 0 1 14 0M19 5h2M20 4v2" /></svg></span> Pengguna</a>
                        <a href="{{ route('admin.api-clients.index') }}" @class(['nav-link min-h-11', 'nav-link-active' => $apiClientsActive, 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2 focus-visible:ring-offset-marine-950']) @if($apiClientsActive) aria-current="page" @endif><span aria-hidden="true"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="8" cy="15.5" r="4" /><path stroke-linecap="round" stroke-linejoin="round" d="m11 12.5 7.5-7.5 3 3-2 2-2-2m-2 2 2 2-2 2-2-2" /></svg></span> Klien API</a>
                        <a href="{{ route('admin.wilayah.index') }}" @class(['nav-link', 'nav-link-active' => $wilayahActive, 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2 focus-visible:ring-offset-marine-950']) @if($wilayahActive) aria-current="page" @endif><span aria-hidden="true"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.2 7-11a7 7 0 1 0-14 0c0 5.8 7 11 7 11Z" /><circle cx="12" cy="10" r="2.2" /></svg></span> Master Wilayah</a>
                        <a href="{{ route('admin.templates.monthly.index') }}" @class(['nav-link min-h-11', 'nav-link-active' => $monthlyTemplatesActive, 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2 focus-visible:ring-offset-marine-950']) @if($monthlyTemplatesActive) aria-current="page" @endif><span aria-hidden="true"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="4" width="16" height="16" rx="2" /><path stroke-linecap="round" d="M8 8h8M8 12h8M8 16h5" /></svg></span> Template Data Bulanan</a>
                        <a href="{{ route('admin.templates.quarterly.index') }}" @class(['nav-link min-h-11', 'nav-link-active' => $quarterlyTemplatesActive, 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2 focus-visible:ring-offset-marine-950']) @if($quarterlyTemplatesActive) aria-current="page" @endif><span aria-hidden="true"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="4" width="16" height="16" rx="2" /><path stroke-linecap="round" d="M8 8h8M8 12h8M8 16h5" /></svg></span> Template Data Triwulan</a>
                        <a href="{{ route('admin.monthly-schedule.index') }}" @class(['nav-link', 'nav-link-active' => $monthlyScheduleActive, 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2 focus-visible:ring-offset-marine-950']) @if($monthlyScheduleActive) aria-current="page" @endif><span aria-hidden="true"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="8" /><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" /></svg></span> Jadwal Bulanan</a>
                        <a href="{{ route('admin.kusuka-enrichment.index') }}" @class(['nav-link', 'nav-link-active' => $enrichmentActive, 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2 focus-visible:ring-offset-marine-950']) @if($enrichmentActive) aria-current="page" @endif><span aria-hidden="true"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linejoin="round" d="m12 3 8 5v8l-8 5-8-5V8l8-5Z" /><path stroke-linecap="round" stroke-linejoin="round" d="m8 12 2.5 2.5L16 9" /></svg></span> Enrichment KUSUKA</a>
                    </div>
                </div>
            @endif

            @if(in_array(auth()->user()->role, ['admin', 'pusat', 'viewer'], true))
                <div>
                    <p class="px-3 text-[11px] font-bold uppercase tracking-[0.18em] text-ocean-200/45">Pelaporan</p>
                    <div class="mt-2 space-y-1">
                        <a href="{{ route('monthly-data.index') }}" @class(['nav-link', 'nav-link-active' => $monthlyDataActive, 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2 focus-visible:ring-offset-marine-950']) @if($monthlyDataActive) aria-current="page" @endif><span aria-hidden="true"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M5 5h14M5 9h14M5 13h14M5 17h9" /></svg></span> Data Bulanan</a>
                        @if(auth()->user()->role !== 'viewer')
                            <a href="{{ route('quarterly-data.index') }}" @class(['nav-link', 'nav-link-active' => $quarterlyDataActive, 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2 focus-visible:ring-offset-marine-950']) @if($quarterlyDataActive) aria-current="page" @endif><span aria-hidden="true"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="4" width="16" height="16" rx="1" /><path stroke-linecap="round" d="M4 9h16M9 4v16M14 9v11" /></svg></span> Data Triwulanan</a>
                        @endif
                    </div>
                </div>
            @endif
        </nav>

        <div class="border-t border-white/10 p-4">
            <div class="rounded-2xl bg-white/8 p-3 ring-1 ring-white/10">
                <p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p>
                <p class="mt-0.5 text-xs uppercase tracking-wider text-kelp-200">{{ auth()->user()->role }}{{ auth()->user()->satker ? ' · '.auth()->user()->satker->kode : '' }}</p>
            </div>
        </div>
    </aside>

    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-20 flex h-20 items-center justify-between border-b border-marine-100/80 bg-white/95 px-4 backdrop-blur-sm sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <button id="sidebar-toggle" type="button" class="grid min-h-11 min-w-11 place-items-center rounded-xl border border-slate-200 text-xl text-slate-600 transition hover:border-ocean-200 hover:bg-ocean-50 hover:text-ocean-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2 lg:hidden" aria-label="Buka navigasi">☰</button>
                <div>
                    <h1 class="text-lg font-bold tracking-tight text-marine-950">@yield('page-title', 'Dashboard')</h1>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn-secondary min-h-11 border-marine-100 px-4 hover:border-crimson-200 hover:bg-crimson-50 hover:text-crimson-900 focus-visible:ring-crimson-200">Keluar</button>
            </form>
        </header>

        <main class="p-4 sm:p-6 lg:p-8">
            @if(session('success'))
                <div class="mb-6 rounded-xl border border-kelp-200 bg-kelp-50 px-4 py-3 text-sm text-kelp-900">{{ session('success') }}</div>
            @endif
            @if($errors->has('user'))
                <div class="mb-6 rounded-xl border border-crimson-200 bg-crimson-50 px-4 py-3 text-sm text-crimson-900">{{ $errors->first('user') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

<script>
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    document.getElementById('sidebar-toggle')?.addEventListener('click', () => {
        sidebar.classList.toggle('-translate-x-full');
        overlay.classList.toggle('hidden');
    });
    overlay?.addEventListener('click', () => {
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('hidden');
    });
</script>
</body>
</html>
