@extends('layouts.app')
@section('title', 'Enrichment KUSUKA')
@section('page-title', 'Enrichment KUSUKA')

@section('content')
<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold tracking-tight text-marine-950">Pemrosesan NIK KUSUKA</h2>
        <p class="mt-1 text-sm text-slate-500">Pantau cache NIK dan jalankan ulang data yang belum ditemukan atau gagal diproses.</p>
    </div>
    <span class="{{ $configured ? 'badge-success' : 'badge-danger' }}">{{ $configured ? 'API terkonfigurasi' : 'Kredensial belum tersedia' }}</span>
</div>

@if($errors->has('kusuka'))
    <div class="mb-6 rounded-xl border border-crimson-200 bg-crimson-50 px-4 py-3 text-sm text-crimson-900" role="alert">{{ $errors->first('kusuka') }}</div>
@endif

<section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach([
        'FOUND' => ['Ditemukan', 'text-kelp-900', 'bg-kelp-50'],
        'NOT_FOUND' => ['Tidak ditemukan', 'text-garuda-900', 'bg-garuda-50'],
        'PENDING' => ['Menunggu', 'text-ocean-900', 'bg-ocean-50'],
        'ERROR' => ['Gagal', 'text-crimson-900', 'bg-crimson-50'],
    ] as $status => [$label, $color, $background])
        <article class="rounded-xl border border-marine-100 bg-white p-5">
            <div class="inline-flex rounded-lg px-2.5 py-1 text-sm font-bold {{ $color }} {{ $background }}">{{ $label }}</div>
            <p class="mt-4 text-3xl font-black tracking-tight text-marine-950">{{ number_format($counts[$status], 0, ',', '.') }}</p>
            <p class="mt-1 text-sm text-slate-500">NIK dalam cache</p>
        </article>
    @endforeach
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,.7fr)_minmax(0,1.3fr)]">
    <article class="rounded-2xl border border-marine-100 bg-white p-6 shadow-sm">
        <h3 class="text-lg font-bold text-marine-950">Jalankan ulang enrichment</h3>
        <p class="mt-2 text-sm leading-6 text-slate-600">Hanya NIK berstatus NOT_FOUND dan ERROR yang diproses. NIK FOUND selalu dilewati, dengan batas global 60 permintaan per menit.</p>
        <form method="POST" action="{{ route('admin.kusuka-enrichment.retry') }}" class="mt-6">
            @csrf
            <button type="submit" class="btn-primary min-h-11 w-full cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60" @disabled(!$configured)>Jalankan Ulang Enrichment</button>
        </form>
        @unless($configured)
            <p class="mt-3 text-sm leading-6 text-crimson-900">Isi kredensial KUSUKA pada file .env, lalu jalankan <code class="rounded bg-crimson-50 px-1.5 py-0.5 text-xs">php artisan config:clear</code>.</p>
        @endunless
    </article>

    <article class="overflow-hidden rounded-2xl border border-marine-100 bg-white shadow-sm">
        <div class="border-b border-marine-100 px-6 py-5">
            <h3 class="font-bold text-marine-950">Aktivitas cache terbaru</h3>
            <p class="mt-1 text-sm text-slate-500">Sepuluh NIK yang terakhir diperbarui.</p>
        </div>
        <x-table-frame label="Tabel aktivitas cache KUSUKA">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>NIK</th>
                        <th>Status</th>
                        <th>Percobaan ulang</th>
                        <th>Pemeriksaan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentCaches as $cache)
                        <tr>
                            <td class="whitespace-nowrap font-mono">{{ $cache->nik }}</td>
                            <td class="font-semibold">{{ $cache->kusuka_status_pencarian }}</td>
                            <td>{{ $cache->retry_count }}</td>
                            <td class="whitespace-nowrap text-slate-500">{{ $cache->last_checked_at?->translatedFormat('d M Y, H:i') ?? 'Belum diperiksa' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-12 text-center text-slate-500">Cache NIK masih kosong.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-table-frame>
    </article>
</section>
@endsection
