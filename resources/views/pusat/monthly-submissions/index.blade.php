@extends('layouts.app')
@section('title', 'Unggah Data Bulanan')
@section('page-title', 'Unggah Data Bulanan')

@section('content')
@php($isProcessing = $submissions->contains(fn ($item) => in_array($item->status, ['pending', 'processing'], true)))

<div class="mb-6">
    <h2 class="text-2xl font-bold tracking-tight">Unggah data {{ auth()->user()->satker->kode }}</h2>
    <p class="mt-1 text-sm text-slate-500">Impor berjalan di background. Data periode lama baru diganti setelah seluruh file lolos validasi.</p>
</div>

<section class="grid gap-6 xl:grid-cols-[.8fr_1.2fr]">
    <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.15em] text-teal-700">Periode unggah</p>
                <h3 class="mt-2 text-xl font-bold">{{ $now->translatedFormat('F Y') }}</h3>
                <p class="mt-1 text-sm text-slate-500">Berakhir {{ $status['ends_at']->translatedFormat('d F Y, H:i') }} WIB</p>
            </div>
            <span class="{{ $status['is_open'] ? 'badge-success' : 'badge-danger' }}">{{ $status['is_open'] ? 'Terbuka' : 'Tertutup' }}</span>
        </div>

        @if($errors->any())
            <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        @if($template && $status['is_open'])
            <form method="POST" action="{{ route('pusat.monthly-submissions.store') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
                @csrf
                <div>
                    <label for="file" class="mb-2 block text-sm font-bold text-slate-700">Workbook yang sudah diisi</label>
                    <input id="file" name="file" type="file" accept=".xlsx,.xls" class="form-input" required>
                    <p class="mt-2 text-xs leading-5 text-slate-500">Gunakan template versi {{ $template->version }}. Maksimal 50 MB.</p>
                </div>
                <button class="btn-primary w-full" type="submit">Kirim ke antrean impor</button>
            </form>
        @elseif(!$template)
            <div class="mt-6 rounded-xl bg-amber-50 p-4 text-sm text-amber-800">Template aktif satker belum tersedia.</div>
        @else
            <div class="mt-6 rounded-xl bg-slate-100 p-4 text-sm text-slate-700">Unggah hanya tersedia selama jadwal periode berjalan aktif.</div>
        @endif
    </article>

    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h3 class="font-bold">Riwayat pemrosesan</h3>
                    <p class="mt-1 text-sm text-slate-500">Status 10 unggahan terbaru.</p>
                </div>
                @if($isProcessing)<span class="badge-neutral">Memperbarui otomatis</span>@endif
            </div>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($submissions as $submission)
                @php($percentage = $submission->total_rows > 0 ? min(100, (int) round($submission->processed_rows / $submission->total_rows * 100)) : 0)
                <div class="p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-bold">{{ sprintf('%02d/%04d', $submission->bulan, $submission->tahun) }}</p>
                            <p class="mt-1 text-xs text-slate-500">Dikirim {{ $submission->created_at->translatedFormat('d M Y, H:i') }}</p>
                        </div>
                        <span class="{{ $submission->status === 'success' ? 'badge-success' : ($submission->status === 'failed' ? 'badge-danger' : 'badge-neutral') }}">
                            {{ ['pending' => 'Menunggu', 'processing' => 'Diproses', 'success' => 'Berhasil', 'failed' => 'Gagal'][$submission->status] }}
                        </span>
                    </div>
                    <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full {{ $submission->status === 'failed' ? 'bg-red-400' : 'bg-teal-500' }}" style="width: {{ $percentage }}%"></div>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">{{ $submission->processed_rows }} dari {{ $submission->total_rows }} baris selesai</p>
                    @if($submission->error_message)
                        <div class="mt-4 rounded-xl border border-red-100 bg-red-50 p-3 text-sm leading-6 text-red-700">{{ $submission->error_message }}</div>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">Belum ada unggahan data bulanan.</div>
            @endforelse
        </div>
    </article>
</section>

@if($isProcessing)
<script>window.setTimeout(() => window.location.reload(), 5000);</script>
@endif
@endsection
