@extends('layouts.app')
@section('title', 'Master Wilayah')
@section('page-title', 'Master Wilayah')

@section('content')
<div class="mb-6"><h2 class="text-2xl font-bold tracking-tight">Referensi wilayah Indonesia</h2><p class="mt-1 text-sm text-slate-500">Sumber validasi berjenjang untuk seluruh import data PRADATA-MQ.</p></div>

<section class="mt-6">
    <form method="POST" action="{{ route('admin.wilayah.update') }}" enctype="multipart/form-data" class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
        @csrf
        <h3 class="text-lg font-bold">Perbarui dari desa.csv</h3>
        <p class="mt-2 text-sm leading-6 text-slate-500">Isi lama akan diganti secara transaksional. Jika satu baris tidak valid, perubahan dibatalkan seluruhnya.</p>
        <div class="mt-6"><label for="desa_csv" class="form-label">File CSV terbaru</label><input id="desa_csv" name="desa_csv" type="file" accept=".csv,text/csv" required class="block w-full rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-sm text-slate-600 outline-none transition file:mr-4 file:rounded-lg file:border-0 file:bg-ocean-700 file:px-4 file:py-2 file:font-semibold file:text-white hover:file:bg-ocean-900 focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">@error('desa_csv')<p class="form-error">{{ $message }}</p>@enderror</div>
        <button class="btn-primary mt-6 min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Unggah dan perbarui</button>

        <div class="mt-8 rounded-xl bg-slate-50 p-4"><p class="text-sm text-slate-600">Pembaruan terakhir: <span class="font-semibold text-slate-900">{{ $lastUpdated ? \Carbon\Carbon::parse($lastUpdated)->format('d M Y H:i') : 'Belum tersedia' }}</span></p></div>
    </form>
</section>
@endsection
