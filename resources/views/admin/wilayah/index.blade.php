@extends('layouts.app')
@section('title', 'Master Wilayah')
@section('page-title', 'Master Wilayah')

@section('content')
<div class="mb-6"><h2 class="text-2xl font-bold tracking-tight">Referensi wilayah Indonesia</h2><p class="mt-1 text-sm text-slate-500">Sumber validasi berjenjang untuk seluruh import data PRADATA-MQ.</p></div>

<section class="grid gap-4 sm:grid-cols-3">
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Desa/Kelurahan unik</p><p class="mt-2 text-3xl font-bold">{{ number_format($total, 0, ',', '.') }}</p></article>
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Provinsi</p><p class="mt-2 text-3xl font-bold">{{ number_format($provinces, 0, ',', '.') }}</p></article>
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Kabupaten/Kota</p><p class="mt-2 text-3xl font-bold">{{ number_format($regencies, 0, ',', '.') }}</p></article>
</section>

<section class="mt-6 grid gap-6 lg:grid-cols-[1fr_.7fr]">
    <form method="POST" action="{{ route('admin.wilayah.update') }}" enctype="multipart/form-data" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        @csrf
        <div class="flex size-12 items-center justify-center rounded-2xl bg-teal-50 text-xl text-teal-700">⇧</div>
        <h3 class="mt-5 text-lg font-bold">Perbarui dari desa.csv</h3>
        <p class="mt-2 text-sm leading-6 text-slate-500">Isi lama akan diganti secara transaksional. Jika satu baris tidak valid, perubahan dibatalkan seluruhnya.</p>
        <div class="mt-6"><label for="desa_csv" class="form-label">File CSV terbaru</label><input id="desa_csv" name="desa_csv" type="file" accept=".csv,text/csv" required class="block w-full rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-[#0b5363] file:px-4 file:py-2 file:font-semibold file:text-white">@error('desa_csv')<p class="form-error">{{ $message }}</p>@enderror</div>
        <button class="btn-primary mt-6">Unggah dan perbarui</button>
    </form>
    <aside class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h3 class="font-bold">Format yang diwajibkan</h3>
        <ul class="mt-4 space-y-3 text-sm leading-6 text-slate-600"><li>• Header: <code>nama_provinsi</code>, <code>nama_kab_kota</code>, <code>nama_kecamatan</code>, <code>nama_desa</code>.</li><li>• Nilai otomatis di-trim dan dikonversi ke huruf kapital.</li><li>• Duplikasi hierarki identik otomatis diabaikan.</li><li>• Maksimal ukuran file 20 MB.</li></ul>
        <div class="mt-6 rounded-xl bg-slate-50 p-4"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Pembaruan terakhir</p><p class="mt-1 text-sm font-semibold">{{ $lastUpdated ? \Carbon\Carbon::parse($lastUpdated)->format('d M Y H:i') : 'Belum tersedia' }}</p></div>
    </aside>
</section>
@endsection
