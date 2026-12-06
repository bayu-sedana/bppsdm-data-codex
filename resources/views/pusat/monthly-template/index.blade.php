@extends('layouts.app')
@section('title', 'Template Bulanan')
@section('page-title', 'Data Bulanan')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold tracking-tight">Template bulanan {{ auth()->user()->satker->kode }}</h2>
    <p class="mt-1 text-sm text-slate-500">Unduh workbook untuk periode berjalan sebelum mengisi dan mengunggah data.</p>
</div>

<section class="grid gap-6 lg:grid-cols-[1fr_.72fr]">
    <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.15em] text-teal-700">Periode tersedia</p>
                <h3 class="mt-2 text-2xl font-bold">{{ $now->translatedFormat('F Y') }}</h3>
                <p class="mt-2 text-sm text-slate-500">Batas unduh dan unggah: {{ $status['ends_at']->translatedFormat('d F Y, H:i') }} WIB.</p>
            </div>
            <span class="{{ $status['is_open'] ? 'badge-success' : 'badge-danger' }}">{{ $status['is_open'] ? 'Jadwal terbuka' : 'Jadwal tertutup' }}</span>
        </div>

        @if($template && $status['is_open'])
            <div class="mt-7 rounded-2xl bg-teal-50 p-5 text-teal-900">
                <p class="font-bold">Template versi {{ $template->version }} siap diunduh</p>
                <p class="mt-1 text-sm leading-6 text-teal-800">Periode, tabel source, dan dropdown referensi dibuat otomatis dari template aktif.</p>
            </div>
            <a href="{{ route('pusat.monthly-template.download') }}" class="btn-primary mt-6">Unduh template Excel</a>
        @elseif(!$template)
            <div class="mt-7 rounded-2xl bg-amber-50 p-5 text-amber-900"><p class="font-bold">Template aktif belum tersedia.</p><p class="mt-1 text-sm">Hubungi Administrator untuk mengunggah template satker ini.</p></div>
        @else
            <div class="mt-7 rounded-2xl bg-slate-100 p-5 text-slate-700"><p class="font-bold">Unduhan sedang ditutup.</p><p class="mt-1 text-sm">Template tersedia kembali pada tanggal 1 periode berikutnya.</p></div>
        @endif
    </article>

    <aside class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h3 class="font-bold">Sebelum mengisi</h3>
        <ul class="mt-4 space-y-3 text-sm leading-6 text-slate-600">
            <li>• Jangan mengubah nama sheet atau header baris 4.</li>
            <li>• Gunakan pilihan dropdown untuk kolom referensi.</li>
            <li>• Isi data mulai baris 5 pada Tabel Data di sisi kiri.</li>
            <li>• Simpan tetap dalam format <code>.xlsx</code>.</li>
        </ul>
    </aside>
</section>
@endsection
