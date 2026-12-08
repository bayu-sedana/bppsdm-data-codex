<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'PRADATA-MQ') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen bg-marine-50 font-sans text-marine-950 antialiased">
        <header class="border-b border-marine-100 bg-white">
            <nav class="mx-auto flex w-full max-w-6xl items-center justify-between gap-6 px-5 py-4 sm:px-8" aria-label="Navigasi utama">
                <a href="{{ url('/') }}" class="flex min-h-11 items-center gap-3 rounded-lg text-marine-950 transition hover:text-ocean-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">
                    <span class="grid size-10 place-items-center rounded-xl bg-marine-800 text-sm font-bold tracking-wide text-white" aria-hidden="true">PM</span>
                    <span>
                        <span class="block text-sm font-bold tracking-wide">PRADATA-MQ</span>
                        <span class="block text-xs text-slate-500">Data terarah, keputusan jelas</span>
                    </span>
                </a>

                @if (Route::has('login'))
                    <div class="flex flex-wrap items-center justify-end gap-2 sm:gap-3">
                        @auth
                            <a href="{{ url('/dashboard') }}" class="btn-primary min-h-11 px-4 focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">
                                Buka dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="btn-secondary min-h-11 px-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">
                                Masuk
                            </a>

                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="btn-primary min-h-11 px-4 focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">
                                    Daftar akun
                                </a>
                            @endif
                        @endauth
                    </div>
                @endif
            </nav>
        </header>

        <main>
            <section class="mx-auto grid w-full max-w-6xl gap-12 px-5 py-14 sm:px-8 sm:py-20 lg:grid-cols-[1.05fr_0.95fr] lg:items-center lg:gap-20 lg:py-28">
                <div class="max-w-2xl">
                    <p class="mb-5 text-sm font-bold uppercase tracking-[0.18em] text-ocean-700">Portal data BPP SDM</p>
                    <h1 class="max-w-xl text-4xl font-bold leading-tight tracking-tight text-marine-950 sm:text-5xl lg:text-6xl">
                        Satu ruang untuk mengelola data yang berarti.
                    </h1>
                    <p class="mt-6 max-w-xl text-lg leading-8 text-slate-600">
                        PRADATA-MQ membantu tim mengelola, memantau, dan meninjau data program secara lebih terarah, dari input hingga laporan.
                    </p>
                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <a href="#cara-kerja" class="btn-secondary min-h-11 px-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">
                            Lihat cara kerja
                        </a>
                    </div>
                </div>

                <div class="relative overflow-hidden rounded-2xl bg-marine-800 p-6 text-white shadow-lg sm:p-8">
                    <div class="absolute -right-12 -top-12 size-40 rounded-full bg-ocean-600/30" aria-hidden="true"></div>
                    <div class="relative">
                        <div class="flex items-start justify-between gap-4 border-b border-white/15 pb-5">
                            <div>
                                <p class="text-sm text-ocean-200">Ringkasan ruang kerja</p>
                                <h2 class="mt-1 text-2xl font-bold">Data siap ditinjau</h2>
                            </div>
                            <span class="rounded-full bg-kelp-400 px-3 py-1 text-xs font-bold text-kelp-900">Terpantau</span>
                        </div>
                        <div class="mt-6 grid gap-3 sm:grid-cols-2">
                            <div class="rounded-xl border border-white/15 bg-white/10 p-4">
                                <p class="text-sm text-ocean-200">Kualitas data</p>
                                <p class="mt-2 text-2xl font-bold">Terverifikasi</p>
                            </div>
                            <div class="rounded-xl border border-white/15 bg-white/10 p-4">
                                <p class="text-sm text-ocean-200">Alur kerja</p>
                                <p class="mt-2 text-2xl font-bold">Terstruktur</p>
                            </div>
                        </div>
                        <div class="mt-6 rounded-xl border border-garuda-200/30 bg-garuda-500/15 p-4">
                            <p class="text-sm font-semibold text-garuda-200">Fokus berikutnya</p>
                            <p class="mt-1 text-sm leading-6 text-white/80">Tinjau data terbaru dan lanjutkan pekerjaan dari dashboard.</p>
                        </div>
                    </div>
                </div>
            </section>

            <section id="cara-kerja" class="border-y border-marine-100 bg-white">
                <div class="mx-auto w-full max-w-6xl px-5 py-14 sm:px-8 sm:py-20">
                    <div class="max-w-2xl">
                        <p class="text-sm font-bold uppercase tracking-[0.18em] text-ocean-700">Cara kerja</p>
                        <h2 class="mt-3 text-3xl font-bold tracking-tight text-marine-950 sm:text-4xl">Alur yang mudah diikuti tim.</h2>
                        <p class="mt-4 text-base leading-7 text-slate-600">Setiap tahap dibuat terlihat agar pekerjaan data tetap rapi dan dapat ditindaklanjuti.</p>
                    </div>
                    <ol class="mt-10 grid gap-4 md:grid-cols-3">
                        <li class="rounded-xl border border-marine-100 bg-marine-50 p-6">
                            <span class="text-sm font-bold text-ocean-700">01</span>
                            <h3 class="mt-8 text-xl font-bold text-marine-950">Masukkan data</h3>
                            <p class="mt-3 leading-7 text-slate-600">Mulai dari data program yang perlu dicatat dan dikelola.</p>
                        </li>
                        <li class="rounded-xl border border-marine-100 bg-white p-6">
                            <span class="text-sm font-bold text-ocean-700">02</span>
                            <h3 class="mt-8 text-xl font-bold text-marine-950">Tinjau bersama</h3>
                            <p class="mt-3 leading-7 text-slate-600">Gunakan alur yang terstruktur untuk meninjau kelengkapan data.</p>
                        </li>
                        <li class="rounded-xl border border-marine-100 bg-white p-6">
                            <span class="text-sm font-bold text-ocean-700">03</span>
                            <h3 class="mt-8 text-xl font-bold text-marine-950">Ambil tindakan</h3>
                            <p class="mt-3 leading-7 text-slate-600">Lanjutkan pekerjaan dengan informasi yang siap digunakan.</p>
                        </li>
                    </ol>
                </div>
            </section>
        </main>

        <footer class="mx-auto flex w-full max-w-6xl flex-col gap-2 px-5 py-8 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <p>PRADATA-MQ, portal data BPP SDM.</p>
            <p>v{{ app()->version() }}</p>
        </footer>
    </body>
</html>