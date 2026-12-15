@extends('layouts.app')
@section('title', 'Template Bulanan')
@section('page-title', 'Template Data')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold tracking-tight">Template Excel bulanan</h2>
    <p class="mt-1 text-sm text-slate-500">Kelola struktur kolom dan referensi validasi untuk setiap satker.</p>
</div>

<nav class="mb-6 flex flex-wrap gap-2" aria-label="Jenis template">
    <a href="{{ route('admin.templates.monthly.index') }}" class="btn-primary min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Bulanan</a>
    <a href="{{ route('admin.templates.quarterly.index') }}" class="btn-secondary min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Triwulanan</a>
</nav>

<section>
    <form method="POST" action="{{ route('admin.templates.monthly.store') }}" enctype="multipart/form-data" class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
        @csrf
        <h3 class="text-lg font-bold">Unggah versi terbaru</h3>
        <p class="mt-2 text-sm leading-6 text-slate-500">Versi sebelumnya tetap tersimpan untuk data periode lampau. Versi baru langsung menjadi template aktif.</p>

        @include('partials.upload-limit-error', ['limitKey' => 'monthly_template'])

        <div class="mt-6">
            <label for="satker_id" class="form-label">Satker</label>
            <select id="satker_id" name="satker_id" required class="form-input">
                <option value="">Pilih satker</option>
                @foreach($satkers as $satker)
                    <option value="{{ $satker->id }}" @selected(old('satker_id') == $satker->id)>{{ $satker->kode }}, {{ $satker->nama }}</option>
                @endforeach
            </select>
            @error('satker_id')<p class="form-error">{{ $message }}</p>@enderror
        </div>

        <div class="mt-5">
            <label for="template_file" class="form-label">File template Excel</label>
            @php
                $uploadLimitMb = \App\Support\UploadLimit::megabytes('monthly_template');
            @endphp
            <input id="template_file" name="template_file" type="file" accept=".xlsx,.xls" required data-max-kb="{{ $uploadLimitMb * 1024 }}" data-max-message="Ukuran berkas melebihi {{ $uploadLimitMb }} MB. Kompres atau pecah berkasnya, lalu kirim ulang." data-upload-error-target="#template_file-error" aria-describedby="template_file-hint template_file-error" class="block w-full rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-sm text-slate-600 outline-none transition file:mr-4 file:rounded-lg file:border-0 file:bg-ocean-700 file:px-4 file:py-2 file:font-semibold file:text-white hover:file:bg-ocean-900 focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">
            <p id="template_file-hint" class="mt-2 text-xs text-slate-500">Format .xlsx atau .xls, maksimal {{ $uploadLimitMb }} MB.</p>
            <p id="template_file-error" class="form-error" aria-live="polite" hidden></p>
            @error('template_file')<p class="form-error">{{ $message }}</p>@enderror
        </div>

        <button class="btn-primary mt-6 min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Unggah dan aktifkan</button>
    </form>

</section>

<section class="mt-6 rounded-xl border border-slate-200 bg-white">
    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
        <div><h3 class="font-bold">Template aktif</h3><p class="mt-1 text-sm text-slate-500">Ringkasan hasil ekstraksi terbaru per satker.</p></div>
        <span class="badge-neutral">{{ $templates->count() }} satker</span>
    </div>
    <x-table-frame label="Tabel template bulanan aktif">
        <table class="data-table">
            <thead><tr><th>Satker</th><th>Versi</th><th>Sheet</th><th>Kolom data</th><th>Nilai referensi</th><th>Diunggah</th></tr></thead>
            <tbody>
            @forelse($templates as $template)
                @php
                    $columnCount = $template->sheets->sum(fn ($sheet) => $sheet->columns->count());
                    $referenceCount = $template->sheets->sum(fn ($sheet) => $sheet->columns->sum(fn ($column) => $column->references->count()));
                @endphp
                <tr>
                    <td><span class="font-bold text-slate-900">{{ $template->satker->kode }}</span><br><span class="text-xs">{{ $template->satker->nama }}</span></td>
                    <td><span class="badge-success">v{{ $template->version }} aktif</span></td>
                    <td>{{ number_format($template->sheets->count(), 0, ',', '.') }}</td>
                    <td>{{ number_format($columnCount, 0, ',', '.') }}</td>
                    <td>{{ number_format($referenceCount, 0, ',', '.') }}</td>
                    <td>{{ $template->uploader->name }}<br><span class="text-xs">{{ $template->created_at->format('d M Y H:i') }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-slate-500">Belum ada template bulanan yang diunggah.</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-table-frame>
</section>
@endsection
