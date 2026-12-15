@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
@if(in_array($user->role, ['admin', 'pusat'], true))
    @include('dashboard.center-sections', ['dashboardSections' => $dashboardSections])
@elseif($user->role === 'viewer')
<div class="grid gap-5 sm:grid-cols-2 xl:gap-6">
    @foreach($viewerSections as $section)
        @php
            $satker = $section['satker'];
            $submissions = $section['submissions'];
        @endphp
        <section id="{{ strtolower($satker->kode) }}" data-viewer-satker-section class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-4 sm:px-5 sm:py-5">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-bold tracking-tight">{{ $satker->nama }}</h2>
                    <span class="badge-neutral">{{ $satker->kode }}</span>
                </div>
                <p class="mt-1 text-sm text-slate-500">Data bulanan yang berhasil masuk ke database.</p>
            </div>

            <x-table-frame :label="'Data bulanan '.$satker->kode">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Periode</th>
                            <th>Waktu upload</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($submissions as $submission)
                            <tr>
                                <td class="whitespace-nowrap font-semibold text-slate-900">{{ sprintf('%02d/%04d', $submission->bulan, $submission->tahun) }}</td>
                                <td class="whitespace-nowrap">{{ $submission->created_at->translatedFormat('d M Y, H:i') }}</td>
                                <td class="text-right">
                                    <a href="{{ route('monthly-data.index', ['satker_id' => $satker->id, 'tahun' => $submission->tahun, 'bulan' => $submission->bulan]) }}" class="btn-table min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Lihat</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-12 text-center text-slate-500">Belum ada data bulanan yang berhasil masuk ke database.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-table-frame>

            @if($submissions->hasPages())
                <div class="border-t border-slate-200 px-4 py-4 sm:px-5">{{ $submissions->links() }}</div>
            @endif
        </section>
    @endforeach
</div>
@else
<section class="overflow-hidden rounded-2xl bg-gradient-to-r from-marine-800 to-marine-950 px-5 py-6 text-white shadow-lg sm:px-8 sm:py-8">
    <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end sm:gap-6">
        <div>
            <p class="text-sm font-semibold text-ocean-200">{{ now()->translatedFormat('l, d F Y') }}</p>
            <h2 class="mt-2 text-3xl font-bold tracking-tight">Halo, {{ str($user->name)->before(' ') }}.</h2>
            <p class="mt-3 max-w-xl text-sm leading-6 text-ocean-50/75">Pantau alur data periodik dan tindak lanjuti proses yang memerlukan perhatian dari satu dashboard.</p>
        </div>
        <div class="rounded-xl border border-white/15 bg-white/10 px-4 py-3 backdrop-blur-sm">
            <p class="text-xs uppercase tracking-widest text-ocean-100/70">Ruang akses</p>
            <p class="mt-1 font-bold">{{ strtoupper($user->role) }}{{ $user->satker ? ' · '.$user->satker->kode : '' }}</p>
        </div>
    </div>
</section>

<section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach([
        ['label' => 'Satker terjangkau', 'value' => $stats['satkers'], 'accent' => 'bg-ocean-50 text-ocean-700'],
        ['label' => 'Referensi wilayah', 'value' => number_format($stats['wilayahs'], 0, ',', '.'), 'accent' => 'bg-kelp-50 text-kelp-900'],
        ['label' => 'Proses bulanan', 'value' => $stats['monthly'], 'accent' => 'bg-garuda-50 text-garuda-900'],
        ['label' => 'Proses triwulanan', 'value' => $stats['quarterly'], 'accent' => 'bg-marine-50 text-marine-800'],
    ] as $stat)
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-start justify-between">
                <div><p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p><p class="mt-2 text-3xl font-bold tracking-tight text-marine-950">{{ $stat['value'] }}</p></div>
                <span class="size-2.5 rounded-full {{ $stat['accent'] }}" aria-hidden="true"></span>
            </div>
        </article>
    @endforeach
</section>

<section class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1.35fr)_minmax(16rem,.65fr)] xl:mt-6 xl:gap-6">
    <article class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"><div><h3 class="font-bold text-marine-950">Alur kerja utama</h3><p class="mt-1 text-sm text-slate-500">Akses cepat berdasarkan kewenangan akun Anda.</p></div><span class="badge-neutral self-start sm:self-auto">{{ strtoupper($user->role) }}</span></div>
        <div class="mt-5 grid gap-3 sm:grid-cols-2">
            <a href="{{ route('monthly-data.index') }}" class="group rounded-xl border border-slate-200 p-4 transition hover:border-ocean-200 hover:bg-ocean-50/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2"><p class="font-semibold text-marine-950">Data Bulanan</p><p class="mt-1 text-sm leading-5 text-slate-500">Telusuri rekap data setiap satker dan periode.</p></a>
            @if($user->role !== 'viewer')<a href="{{ route('quarterly-data.index') }}" class="group rounded-xl border border-slate-200 p-4 transition hover:border-ocean-200 hover:bg-ocean-50/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2"><p class="font-semibold text-marine-950">Data Triwulanan</p><p class="mt-1 text-sm leading-5 text-slate-500">Kelola BNBA dan hasil enrichment KUSUKA.</p></a>@endif
            @if($user->role === 'admin')<a href="{{ route('admin.users.index') }}" class="group rounded-xl border border-slate-200 p-4 transition hover:border-ocean-200 hover:bg-ocean-50/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2"><p class="font-semibold text-marine-950">Administrasi</p><p class="mt-1 text-sm leading-5 text-slate-500">Kelola akun, klien API, template, dan jadwal.</p></a>@endif
            @if($user->role === 'pusat')<a href="{{ route('pusat.monthly-template.index') }}" class="group rounded-xl border border-slate-200 p-4 transition hover:border-ocean-200 hover:bg-ocean-50/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2"><p class="font-semibold text-marine-950">Template & Unggah Bulanan</p><p class="mt-1 text-sm leading-5 text-slate-500">Unduh template dan kirim data milik {{ $user->satker?->kode }} untuk diproses.</p></a>@endif
        </div>
    </article>

    <article class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
        <h3 class="font-bold text-marine-950">Status sistem</h3>
        <div class="mt-5 space-y-4">
            @foreach([['Database MySQL', 'Terhubung'], ['Queue import', 'Siap'], ['Master wilayah', 'Tersedia']] as [$label, $status])
                <div class="flex items-center justify-between gap-4"><span class="text-sm text-slate-600">{{ $label }}</span><span class="badge-success">{{ $status }}</span></div>
            @endforeach
        </div>
    </article>
</section>
@endif
@endsection
