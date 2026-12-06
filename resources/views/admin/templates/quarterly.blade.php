@extends('layouts.app')
@section('title', 'Template Triwulanan')
@section('page-title', 'Template Data')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold tracking-tight">Template Excel triwulanan</h2>
    <p class="mt-1 text-sm text-slate-500">Kelola template satu sheet dan referensi validasi untuk data triwulanan.</p>
</div>

<nav class="mb-6 flex gap-2" aria-label="Jenis template">
    <a href="{{ route('admin.templates.monthly.index') }}" class="btn-secondary">Bulanan</a>
    <a href="{{ route('admin.templates.quarterly.index') }}" class="btn-primary">Triwulanan</a>
</nav>

<section class="grid gap-6 xl:grid-cols-[.72fr_1.28fr]">
    <form method="POST" action="{{ route('admin.templates.quarterly.store') }}" enctype="multipart/form-data" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        @csrf
        <div class="flex size-12 items-center justify-center rounded-2xl bg-teal-50 text-xl text-teal-700">⇧</div>
        <h3 class="mt-5 text-lg font-bold">Unggah versi terbaru</h3>
        <p class="mt-2 text-sm leading-6 text-slate-500">Kode dataset dibaca dari nama sheet visible. Versi lama tetap tersedia untuk periode sebelumnya.</p>

        <div class="mt-6">
            <label for="satker_id" class="form-label">Satker</label>
            <select id="satker_id" name="satker_id" required class="form-input">
                <option value="">Pilih satker</option>
                @foreach($satkers as $satker)
                    <option value="{{ $satker->id }}" @selected(old('satker_id') == $satker->id)>{{ $satker->kode }} — {{ $satker->nama }}</option>
                @endforeach
            </select>
            @error('satker_id')<p class="form-error">{{ $message }}</p>@enderror
        </div>

        <div class="mt-5">
            <label for="template_file" class="form-label">File template Excel</label>
            <input id="template_file" name="template_file" type="file" accept=".xlsx,.xls" required class="block w-full rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-[#0b5363] file:px-4 file:py-2 file:font-semibold file:text-white">
            @error('template_file')<p class="form-error">{{ $message }}</p>@enderror
        </div>

        <button class="btn-primary mt-6">Unggah dan aktifkan</button>
    </form>

    <aside class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h3 class="font-bold">Pemetaan dataset</h3>
        <dl class="mt-4 space-y-3 text-sm">
            <div class="rounded-xl bg-slate-50 p-3"><dt class="font-bold text-slate-800">PUSLUH</dt><dd class="mt-1 text-slate-600">KELOMPOK_DISULUH, 24 kolom baku</dd></div>
            <div class="rounded-xl bg-slate-50 p-3"><dt class="font-bold text-slate-800">PUSLAT</dt><dd class="mt-1 text-slate-600">MASYARAKAT_DILATIH, 21 kolom baku</dd></div>
            <div class="rounded-xl bg-slate-50 p-3"><dt class="font-bold text-slate-800">PUSDIK</dt><dd class="mt-1 text-slate-600">PESERTA_DIDIK, 47 kolom baku</dd></div>
            <div class="rounded-xl bg-slate-50 p-3"><dt class="font-bold text-slate-800">PUSSS</dt><dd class="mt-1 text-slate-600">Kode dan kolom dibaca dari template baru</dd></div>
        </dl>
        <p class="mt-5 rounded-xl bg-amber-50 p-4 text-sm leading-6 text-amber-800">Template wajib memiliki satu sheet visible. Nomor urut kolom pada baris 4–6 dipakai untuk memetakan Tabel Source ke kolom data.</p>
    </aside>
</section>

<section class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
        <div><h3 class="font-bold">Template aktif</h3><p class="mt-1 text-sm text-slate-500">Versi terbaru yang dipakai untuk setiap dataset.</p></div>
        <span class="badge-neutral">{{ $templates->count() }} dataset</span>
    </div>
    <div class="overflow-x-auto">
        <table class="data-table">
            <thead><tr><th>Satker</th><th>Dataset</th><th>Versi</th><th>Nilai referensi</th><th>Diunggah</th></tr></thead>
            <tbody>
            @forelse($templates as $template)
                <tr>
                    <td><span class="font-bold text-slate-900">{{ $template->satker->kode }}</span><br><span class="text-xs">{{ $template->satker->nama }}</span></td>
                    <td><code class="rounded bg-slate-100 px-2 py-1 text-xs font-bold text-slate-700">{{ $template->nama_data }}</code></td>
                    <td><span class="badge-success">v{{ $template->version }} aktif</span></td>
                    <td>{{ number_format($template->references_count, 0, ',', '.') }}</td>
                    <td>{{ $template->uploader->name }}<br><span class="text-xs">{{ $template->created_at->format('d M Y H:i') }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-10 text-center text-slate-500">Belum ada template triwulanan yang diunggah.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
