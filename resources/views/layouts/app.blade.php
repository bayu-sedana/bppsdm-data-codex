<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · PRADATA-MQ</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
<div class="min-h-screen lg:flex">
    <div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-slate-950/40 backdrop-blur-sm lg:hidden"></div>
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-[#092f3f] text-white shadow-2xl transition-transform duration-200 lg:static lg:translate-x-0 lg:shadow-none">
        <div class="flex h-20 items-center gap-3 border-b border-white/10 px-6">
            <div class="grid size-11 place-items-center rounded-2xl bg-teal-400 text-sm font-black tracking-tight text-[#092f3f]">PMQ</div>
            <div>
                <p class="text-lg font-bold tracking-tight">PRADATA-MQ</p>
                <p class="text-xs text-cyan-100/70">Data BPPSDMKP terpadu</p>
            </div>
        </div>

        <nav class="flex-1 space-y-7 overflow-y-auto px-4 py-6" aria-label="Navigasi utama">
            <div>
                <p class="px-3 text-[11px] font-bold uppercase tracking-[0.18em] text-cyan-100/45">Ringkasan</p>
                <a href="{{ route('dashboard') }}" class="mt-2 flex items-center gap-3 rounded-xl bg-white/12 px-3 py-3 text-sm font-semibold shadow-sm ring-1 ring-white/10">
                    <span class="grid size-8 place-items-center rounded-lg bg-teal-400/20 text-teal-300">⌂</span>
                    Dashboard
                </a>
            </div>

            @if(auth()->user()->role === 'admin')
                <div>
                    <p class="px-3 text-[11px] font-bold uppercase tracking-[0.18em] text-cyan-100/45">Administrasi</p>
                    <div class="mt-2 space-y-1">
                        <a href="{{ route('admin.users.index') }}" class="nav-link"><span>◎</span> Pengguna & Klien API</a>
                        <a href="{{ route('admin.wilayah.index') }}" class="nav-link"><span>⌖</span> Master Wilayah</a>
                        <a href="{{ route('admin.templates.monthly.index') }}" class="nav-link"><span>▣</span> Template Data</a>
                        <a href="{{ route('admin.monthly-schedule.index') }}" class="nav-link"><span>◷</span> Jadwal Bulanan</a>
                        <a href="{{ route('admin.kusuka-enrichment.index') }}" class="nav-link"><span>◈</span> Enrichment KUSUKA</a>
                    </div>
                </div>
            @endif

            @if(in_array(auth()->user()->role, ['admin', 'pusat', 'viewer'], true))
                <div>
                    <p class="px-3 text-[11px] font-bold uppercase tracking-[0.18em] text-cyan-100/45">Pelaporan</p>
                    <div class="mt-2 space-y-1">
                        <a href="{{ auth()->user()->role === 'pusat' ? route('pusat.monthly-template.index') : '#' }}" class="nav-link"><span>▤</span> Data Bulanan</a>
                        @if(auth()->user()->role !== 'viewer')
                            <a href="{{ auth()->user()->role === 'pusat' ? route('pusat.quarterly-template.index') : '#' }}" class="nav-link"><span>▥</span> Data Triwulanan</a>
                        @endif
                        @if(auth()->user()->role === 'pusat')
                            <a href="{{ route('pusat.monthly-submissions.index') }}" class="nav-link"><span>⇧</span> Unggah Data</a>
                        @endif
                    </div>
                </div>
            @endif
        </nav>

        <div class="border-t border-white/10 p-4">
            <div class="rounded-2xl bg-white/8 p-3 ring-1 ring-white/10">
                <p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p>
                <p class="mt-0.5 text-xs uppercase tracking-wider text-teal-200">{{ auth()->user()->role }}{{ auth()->user()->satker ? ' · '.auth()->user()->satker->kode : '' }}</p>
            </div>
        </div>
    </aside>

    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-20 flex h-20 items-center justify-between border-b border-slate-200/80 bg-white/90 px-4 backdrop-blur-xl sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <button id="sidebar-toggle" type="button" class="grid size-10 place-items-center rounded-xl border border-slate-200 text-xl text-slate-600 lg:hidden" aria-label="Buka navigasi">☰</button>
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-teal-700">Sistem pelaporan</p>
                    <h1 class="text-lg font-bold tracking-tight text-slate-900">@yield('page-title', 'Dashboard')</h1>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-red-200 hover:bg-red-50 hover:text-red-700">Keluar</button>
            </form>
        </header>

        <main class="p-4 sm:p-6 lg:p-8">
            @if(session('success'))
                <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif
            @if($errors->has('user'))
                <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first('user') }}</div>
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
