@extends('layouts.app')
@section('title', 'Jadwal Bulanan')
@section('page-title', 'Jadwal Bulanan')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold tracking-tight">Periode unggah bulanan</h2>
    <p class="mt-1 text-sm text-slate-500">Pantau batas unggah bulan berjalan dan aktifkan perpanjangan tiga hari bila diperlukan.</p>
</div>

<section class="grid gap-4 sm:grid-cols-3">
    <article class="rounded-xl border border-slate-200 bg-white p-5">
        <p class="text-sm text-slate-500">Periode</p>
        <p class="mt-2 text-2xl font-bold">{{ $now->translatedFormat('F Y') }}</p>
    </article>
    <article class="rounded-xl border border-slate-200 bg-white p-5">
        <p class="text-sm text-slate-500">Status</p>
        <p class="mt-3"><span class="{{ $status['is_open'] ? 'badge-success' : 'badge-danger' }}">{{ $status['is_open'] ? 'Terbuka' : 'Tertutup' }}</span></p>
    </article>
    <article class="rounded-xl border border-slate-200 bg-white p-5">
        <p class="text-sm text-slate-500">Batas akhir</p>
        <p class="mt-2 text-2xl font-bold">{{ $status['ends_at']->translatedFormat('d F Y') }}</p>
    </article>
</section>

<section class="mt-6 grid gap-6 lg:grid-cols-[1fr_.72fr]">
    <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-lg shadow-marine-950/5 sm:p-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.15em] text-ocean-700">Aturan periode berjalan</p>
                <h3 class="mt-2 text-xl font-bold">Tanggal 1 sampai {{ $period->is_extended ? '18' : '15' }}</h3>
                <p class="mt-2 max-w-xl text-sm leading-6 text-slate-500">Unggah otomatis tersedia mulai tanggal 1 pukul 00.00 hingga batas akhir pukul 23.59 dalam zona waktu {{ config('app.timezone') }}.</p>
            </div>
            @if($period->is_extended)
                <span class="badge-success">Diperpanjang +3 hari</span>
            @endif
        </div>

        <div class="mt-7 rounded-2xl bg-slate-50 p-5">
            @if($status['is_open'])
                <p class="font-bold text-slate-900">Periode unggah sedang terbuka.</p>
                <p class="mt-1 text-sm text-slate-600">Sisa {{ $status['remaining_days'] }} hari sampai batas akhir.</p>
            @else
                <p class="font-bold text-slate-900">Jendela unggah sedang tertutup.</p>
                <p class="mt-1 text-sm text-slate-600">User Pusat tidak dapat mengunggah data di luar rentang aktif.</p>
            @endif
        </div>

        @unless($period->is_extended)
            <form method="POST" action="{{ route('admin.monthly-schedule.extend', $period) }}" class="mt-6">
                @csrf
                <button class="btn-primary min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Perpanjang waktu sampai tanggal 18</button>
            </form>
        @else
            <p class="mt-6 text-sm text-slate-500">Diaktifkan oleh <strong class="text-slate-700">{{ $period->extender?->name ?? 'Administrator' }}</strong> pada {{ $period->updated_at->format('d M Y H:i') }}.</p>
        @endunless
    </article>

    <aside class="rounded-xl border border-slate-200 bg-white p-6">
        <h3 class="font-bold">Jadwal tiap bulan</h3>
        <ol class="mt-5 space-y-5 text-sm">
            <li class="flex gap-3"><span class="grid size-8 shrink-0 place-items-center rounded-full bg-ocean-50 font-bold text-ocean-900">1</span><div><p class="font-semibold text-slate-800">Periode dibuka</p><p class="mt-1 text-slate-500">Tanggal 1 pukul 00.00</p></div></li>
            <li class="flex gap-3"><span class="grid size-8 shrink-0 place-items-center rounded-full bg-slate-100 font-bold text-slate-700">15</span><div><p class="font-semibold text-slate-800">Batas normal</p><p class="mt-1 text-slate-500">Tanggal 15 pukul 23.59</p></div></li>
            <li class="flex gap-3"><span class="grid size-8 shrink-0 place-items-center rounded-full {{ $period->is_extended ? 'bg-garuda-50 text-garuda-900' : 'bg-slate-100 text-slate-400' }} font-bold">18</span><div><p class="font-semibold text-slate-800">Batas perpanjangan</p><p class="mt-1 text-slate-500">Aktif jika Admin memberi +3 hari</p></div></li>
        </ol>
    </aside>
</section>
@endsection
