@extends('layouts.app')
@section('title', 'Template Triwulanan')
@section('page-title', 'Data Triwulanan')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold tracking-tight">Template triwulanan {{ auth()->user()->satker->kode }}</h2>
    <p class="mt-1 text-sm text-slate-500">Pilih periode pelaporan. Sistem akan mengisi periode dan daftar referensi terbaru secara otomatis.</p>
</div>

<section class="grid gap-6 lg:grid-cols-[1fr_.72fr]">
    <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        @if($template)
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.15em] text-teal-700">Dataset aktif</p>
                    <h3 class="mt-2 text-xl font-bold">{{ $template->nama_data }}</h3>
                    <p class="mt-1 text-sm text-slate-500">Template versi {{ $template->version }}</p>
                </div>
                <span class="badge-success">Siap diunduh</span>
            </div>

            @if($errors->any())
                <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</div>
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
                <button type="submit" class="btn-primary sm:col-span-2">Unduh template Excel</button>
            </form>
        @else
            <div class="rounded-2xl bg-amber-50 p-5 text-amber-900">
                <p class="font-bold">Template aktif belum tersedia.</p>
                <p class="mt-1 text-sm leading-6">Hubungi Administrator untuk mengunggah template triwulanan satker ini.</p>
            </div>
        @endif
    </article>

    <aside class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h3 class="font-bold">Isi template</h3>
        <ul class="mt-4 space-y-3 text-sm leading-6 text-slate-600">
            <li>• Periode pada baris 2 mengikuti pilihan tahun dan triwulan.</li>
            <li>• Tabel source diperbarui dari referensi yang tersimpan di database.</li>
            <li>• Kolom referensi dilengkapi dropdown Excel.</li>
            <li>• Nama sheet dan struktur kolom tidak boleh diubah.</li>
        </ul>
    </aside>
</section>
@endsection
