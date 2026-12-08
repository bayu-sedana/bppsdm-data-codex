@extends('layouts.app')
@section('title', 'Template Triwulanan')
@section('page-title', 'Data Triwulanan')

@section('content')
@php($isProcessing = $submissions->contains(fn ($item) => in_array($item->import_status, ['pending', 'processing'], true)))
<div class="mb-6">
    <h2 class="text-2xl font-bold tracking-tight">Template triwulanan {{ auth()->user()->satker->kode }}</h2>
    <p class="mt-1 text-sm text-slate-500">Pilih periode pelaporan. Sistem akan mengisi periode dan daftar referensi terbaru secara otomatis.</p>
</div>

<section class="grid gap-6 lg:grid-cols-[1fr_.72fr]">
    <article class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
        @if($template)
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.15em] text-ocean-700">Dataset aktif</p>
                    <h3 class="mt-2 text-xl font-bold">{{ $template->nama_data }}</h3>
                    <p class="mt-1 text-sm text-slate-500">Template versi {{ $template->version }}</p>
                </div>
                <span class="badge-success">Siap diunduh</span>
            </div>

            @if($errors->any())
                <div class="mt-5 rounded-xl border border-crimson-200 bg-crimson-50 p-4 text-sm text-crimson-900">{{ $errors->first() }}</div>
            @endif

            <form method="GET" action="{{ route('pusat.quarterly-template.download') }}" class="mt-7 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="tahun" class="form-label">Tahun</label>
                    <input id="tahun" name="tahun" type="number" min="2000" max="2100" value="{{ old('tahun', $defaultYear) }}" class="form-input" required>
                </div>
                <div>
                    <label for="triwulan" class="form-label">Triwulan</label>
                    <select id="triwulan" name="triwulan" class="form-input" required>
                        @foreach(range(1, 4) as $quarter)
                            <option value="{{ $quarter }}" @selected((int) old('triwulan', $defaultQuarter) === $quarter)>Triwulan {{ $quarter }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn-primary min-h-11 sm:col-span-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Unduh template Excel</button>
            </form>
        @else
            <div class="rounded-2xl bg-garuda-50 p-5 text-garuda-900">
                <p class="font-bold">Template aktif belum tersedia.</p>
                <p class="mt-1 text-sm leading-6">Hubungi Administrator untuk mengunggah template triwulanan satker ini.</p>
            </div>
        @endif
    </article>

    <aside class="rounded-xl border border-slate-200 bg-white p-6">
        <h3 class="font-bold">Isi template</h3>
        <ul class="mt-4 list-disc space-y-3 pl-5 text-sm leading-6 text-slate-600 marker:text-ocean-600">
            <li>Periode pada baris 2 mengikuti pilihan tahun dan triwulan.</li>
            <li>Tabel source diperbarui dari referensi yang tersimpan di database.</li>
            <li>Kolom referensi dilengkapi dropdown Excel.</li>
            <li>Nama sheet dan struktur kolom tidak boleh diubah.</li>
        </ul>
    </aside>
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-[.8fr_1.2fr]">
    <article class="rounded-2xl border border-slate-200 bg-white p-6">
        <p class="text-xs font-bold uppercase tracking-[.15em] text-ocean-700">Impor background</p>
        <h3 class="mt-2 text-xl font-bold">Unggah data triwulanan</h3>
        <p class="mt-1 text-sm leading-6 text-slate-500">Data lama baru diganti setelah seluruh baris lolos validasi NIK dan wilayah.</p>

        @if(session('success'))
            <div class="mt-5 rounded-xl border border-ocean-200 bg-ocean-50 p-4 text-sm text-ocean-700">{{ session('success') }}</div>
        @endif

        @if($template && isset(\App\Services\QuarterlyTemplateParser::STANDARD_COLUMNS[$template->nama_data]))
            <form method="POST" action="{{ route('pusat.quarterly-submissions.store') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="upload_tahun" class="form-label">Tahun</label>
                        <input id="upload_tahun" name="tahun" type="number" min="2000" max="2100" value="{{ old('tahun', $defaultYear) }}" class="form-input" required>
                    </div>
                    <div>
                        <label for="upload_triwulan" class="form-label">Triwulan</label>
                        <select id="upload_triwulan" name="triwulan" class="form-input" required>
                            @foreach(range(1, 4) as $quarter)
                                <option value="{{ $quarter }}" @selected((int) old('triwulan', $defaultQuarter) === $quarter)>Triwulan {{ $quarter }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="file" class="form-label">Workbook yang sudah diisi</label>
                    <input id="file" name="file" type="file" accept=".xlsx,.xls" class="block w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-sm text-slate-600 outline-none transition file:mr-4 file:rounded-lg file:border-0 file:bg-ocean-700 file:px-4 file:py-2 file:font-semibold file:text-white hover:file:bg-ocean-900 focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2" required>
                    <p class="mt-2 text-xs text-slate-500">Dataset {{ $template->nama_data }}, maksimal 50 MB.</p>
                </div>
                <button class="btn-primary min-h-11 w-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2" type="submit">Kirim ke antrean impor</button>
            </form>
        @elseif($template)
            <div class="mt-6 rounded-xl bg-garuda-50 p-4 text-sm text-garuda-900">Dataset ini belum memiliki tabel baku untuk impor.</div>
        @else
            <div class="mt-6 rounded-xl bg-garuda-50 p-4 text-sm text-garuda-900">Template aktif satker belum tersedia.</div>
        @endif
    </article>

    <article class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h3 class="font-bold">Riwayat pemrosesan</h3>
                    <p class="mt-1 text-sm text-slate-500">Status 10 unggahan triwulanan terbaru.</p>
                </div>
                @if($isProcessing)<span class="badge-neutral">Diperbarui otomatis tiap 5 detik</span>@endif
            </div>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($submissions as $submission)
                @php($percentage = $submission->total_rows > 0 ? min(100, (int) round($submission->processed_rows / $submission->total_rows * 100)) : 0)
                <div class="p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-bold">{{ $submission->nama_data }} · {{ $submission->tahun }} TW{{ $submission->triwulan }}</p>
                            <p class="mt-1 text-xs text-slate-500">Dikirim {{ $submission->created_at->translatedFormat('d M Y, H:i') }}</p>
                        </div>
                        <span class="{{ $submission->import_status === 'success' ? 'badge-success' : ($submission->import_status === 'failed' ? 'badge-danger' : 'badge-neutral') }}">
                            {{ ['pending' => 'Menunggu', 'processing' => 'Diproses', 'success' => 'Berhasil', 'failed' => 'Gagal'][$submission->import_status] }}
                        </span>
                    </div>
                    <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full {{ $submission->import_status === 'failed' ? 'bg-crimson-600' : 'bg-ocean-600' }}" style="width: {{ $percentage }}%"></div>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">{{ $submission->processed_rows }} dari {{ $submission->total_rows }} baris selesai</p>
                    @if($submission->error_message)
                        <div class="mt-4 rounded-xl border border-crimson-200 bg-crimson-50 p-3 text-sm leading-6 text-crimson-900">{{ $submission->error_message }}</div>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">Belum ada unggahan data triwulanan.</div>
            @endforelse
        </div>
    </article>
</section>

@if($isProcessing)
<script>window.setTimeout(() => window.location.reload(), 5000);</script>
@endif
@endsection
