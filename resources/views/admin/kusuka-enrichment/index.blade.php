@extends('layouts.app')
@section('title', 'Enrichment KUSUKA')
@section('page-title', 'Enrichment KUSUKA')

@section('content')
<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold tracking-tight">Pemrosesan NIK KUSUKA</h2>
        <p class="mt-1 text-sm text-slate-500">Pantau cache NIK dan jalankan ulang data yang belum ditemukan atau gagal diproses.</p>
    </div>
    <span class="{{ $configured ? 'badge-success' : 'badge-danger' }}">{{ $configured ? 'API terkonfigurasi' : 'Kredensial belum tersedia' }}</span>
</div>

@if($errors->has('kusuka'))
    <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first('kusuka') }}</div>
@endif

<section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach([
        'FOUND' => ['Ditemukan', 'text-emerald-700', 'bg-emerald-50'],
        'NOT_FOUND' => ['Tidak ditemukan', 'text-amber-700', 'bg-amber-50'],
        'PENDING' => ['Menunggu', 'text-blue-700', 'bg-blue-50'],
        'ERROR' => ['Gagal', 'text-red-700', 'bg-red-50'],
    ] as $status => [$label, $color, $background])
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="inline-flex rounded-lg px-2.5 py-1 text-sm font-bold {{ $color }} {{ $background }}">{{ $label }}</div>
            <p class="mt-4 text-3xl font-black tracking-tight">{{ number_format($counts[$status], 0, ',', '.') }}</p>
            <p class="mt-1 text-sm text-slate-500">NIK dalam cache</p>
        </article>
    @endforeach
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-[.7fr_1.3fr]">
    <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h3 class="text-lg font-bold">Jalankan ulang enrichment</h3>
        <p class="mt-2 text-sm leading-6 text-slate-600">Hanya NIK berstatus NOT_FOUND dan ERROR yang diproses. NIK FOUND selalu dilewati, dengan batas global 60 permintaan per menit.</p>
        <form method="POST" action="{{ route('admin.kusuka-enrichment.retry') }}" class="mt-6">
            @csrf
            <button type="submit" class="btn-primary w-full" @disabled(!$configured)>Jalankan Ulang Enrichment</button>
        </form>
        @unless($configured)
            <p class="mt-3 text-sm leading-6 text-red-600">Isi kredensial KUSUKA pada file .env, lalu jalankan <code>php artisan config:clear</code>.</p>
        @endunless
    </article>

    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <h3 class="font-bold">Aktivitas cache terbaru</h3>
            <p class="mt-1 text-sm text-slate-500">Sepuluh NIK yang terakhir diperbarui.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr><th class="px-6 py-3 font-semibold">NIK</th><th class="px-6 py-3 font-semibold">Status</th><th class="px-6 py-3 font-semibold">Percobaan ulang</th><th class="px-6 py-3 font-semibold">Pemeriksaan</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentCaches as $cache)
                        <tr>
                            <td class="whitespace-nowrap px-6 py-4 font-mono">{{ $cache->nik }}</td>
                            <td class="px-6 py-4 font-semibold">{{ $cache->kusuka_status_pencarian }}</td>
                            <td class="px-6 py-4">{{ $cache->retry_count }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-slate-500">{{ $cache->last_checked_at?->translatedFormat('d M Y, H:i') ?? 'Belum diperiksa' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">Cache NIK masih kosong.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>
</section>
@endsection
