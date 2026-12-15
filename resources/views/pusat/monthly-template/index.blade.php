@extends('layouts.app')
@section('title', 'Template & Unggah Bulanan')
@section('page-title', 'Data Bulanan')

@section('content')
@php($isProcessing = $submissions->contains(fn ($item) => in_array($item->status, ['pending', 'processing'], true)))
@php($routePrefix = $isAdmin ? 'admin.' : 'pusat.')
<div class="mb-6">
    <h2 class="text-2xl font-bold tracking-tight">Template dan unggah data bulanan {{ $isAdmin ? '' : $satker?->kode }}</h2>
    @unless($isAdmin)
        <p class="mt-1 text-sm text-slate-500">Unduh workbook periode berjalan, isi datanya, lalu unggah kembali dari halaman ini.</p>
    @endunless
</div>

@if($isAdmin)
    <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="monthly-target">
        <h3 id="monthly-target" class="text-lg font-bold">Pilih satker dan periode</h3>
        <p class="mt-1 text-sm text-slate-600">Anda dapat mengunggah data bulan berjalan atau bulan sebelumnya kapan saja.</p>
        @if($satkers->isEmpty())
            <p class="mt-4 text-sm text-slate-700">Belum ada satker yang dapat dipilih.</p>
        @else
            <form method="GET" action="{{ route('admin.monthly-template.index') }}" class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto] xl:items-start">
                <div class="min-w-0">
                    <label for="satker_id" class="form-label">Satker</label>
                    <select id="satker_id" name="satker_id" class="form-input min-h-11 w-full cursor-pointer" required @error('satker_id') aria-invalid="true" aria-describedby="satker-error" @enderror>
                        <option value="">Pilih satker</option>
                        @foreach($satkers as $option)
                            <option value="{{ $option->id }}" @selected(old('satker_id', $satker?->id) == $option->id)>{{ $option->kode }}, {{ $option->nama }}</option>
                        @endforeach
                    </select>
                    @error('satker_id') <p id="satker-error" class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0">
                    <label for="bulan" class="form-label">Bulan</label>
                    <select id="bulan" name="bulan" class="form-input min-h-11 w-full cursor-pointer" required @error('bulan') aria-invalid="true" aria-describedby="bulan-error" @enderror>
                        @foreach(range(1, 12) as $month)
                            <option value="{{ $month }}" @selected(old('bulan', $target->month) == $month)>{{ $now->startOfYear()->month($month)->translatedFormat('F') }}</option>
                        @endforeach
                    </select>
                    @error('bulan') <p id="bulan-error" class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0">
                    <label for="tahun" class="form-label">Tahun</label>
                    <select id="tahun" name="tahun" class="form-input min-h-11 w-full cursor-pointer" required @error('tahun') aria-invalid="true" aria-describedby="tahun-error" @enderror>
                        @foreach(range(min(2100, $now->year), 2000) as $year)
                            <option value="{{ $year }}" @selected(old('tahun', $target->year) == $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                    @error('tahun') <p id="tahun-error" class="form-error">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn-primary min-h-11 cursor-pointer self-end active:brightness-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2 xl:mt-6 xl:self-start">Tampilkan periode</button>
            </form>
        @endif
    </section>
@endif

@if(!$isAdmin || $satker)
<section class="grid gap-6 lg:grid-cols-[1fr_.72fr]">
    <article class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
        @if($isAdmin)
            <h3 class="text-xl font-bold">Template {{ $satker->kode }} untuk {{ $target->translatedFormat('F Y') }}</h3>
        @else
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.15em] text-ocean-700">Periode tersedia</p>
                    <h3 class="mt-2 text-2xl font-bold">{{ $target->translatedFormat('F Y') }}</h3>
                    <p class="mt-2 text-sm text-slate-500">Batas unduh dan unggah: {{ $status['ends_at']->translatedFormat('d F Y, H:i') }} WIB.</p>
                </div>
                <span class="{{ $status['is_open'] ? 'badge-success' : 'badge-danger' }}">{{ $status['is_open'] ? 'Jadwal terbuka' : 'Jadwal tertutup' }}</span>
            </div>
        @endif

        @if($canUseTemplate)
            <div class="mt-7 rounded-2xl bg-ocean-50 p-5 text-ocean-900">
                <p class="font-bold">Template versi {{ $template->version }} siap diunduh</p>
                <p class="mt-1 text-sm leading-6 text-ocean-700">Periode, tabel source, dan dropdown referensi dibuat otomatis dari template aktif.</p>
            </div>
            <div class="mt-6 flex flex-col flex-wrap gap-3 sm:flex-row">
                <a href="{{ route($routePrefix.'monthly-template.download', $selection) }}" class="{{ $isAdmin ? 'btn-secondary' : 'btn-primary' }} min-h-11 cursor-pointer active:brightness-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Unduh template kosong</a>
                @if($hasPreviousData)
                    <a href="{{ route($routePrefix.'monthly-template.download', $selection + ['isi' => 'data_sebelumnya']) }}" class="btn-secondary min-h-11 cursor-pointer active:brightness-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Unduh data bulan lalu</a>
                @endif
            </div>
        @elseif(!$template)
            <div class="mt-7 rounded-2xl bg-garuda-50 p-5 text-garuda-900">
                <p class="font-bold">Template aktif belum tersedia.</p>
                @if($isAdmin)
                    <a href="{{ route('admin.templates.monthly.index') }}" class="btn-secondary mt-3 min-h-11 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Kelola template bulanan</a>
                @else
                    <p class="mt-1 text-sm">Hubungi Administrator untuk mengunggah template satker ini.</p>
                @endif
            </div>
        @else
            <div class="mt-7 rounded-2xl bg-slate-100 p-5 text-slate-700"><p class="font-bold">Unduhan sedang ditutup.</p><p class="mt-1 text-sm">Template tersedia kembali pada tanggal 1 periode berikutnya.</p></div>
        @endif
    </article>

    <aside class="rounded-xl border border-slate-200 bg-white p-6">
        <h3 class="font-bold">Sebelum mengisi</h3>
        <ul class="mt-4 list-disc space-y-3 pl-5 text-sm leading-6 text-slate-600 marker:text-ocean-600">
            <li>Jangan mengubah nama sheet atau header baris 4.</li>
            <li>Gunakan pilihan dropdown untuk kolom referensi.</li>
            <li>Isi data mulai baris 5 pada Tabel Data di sisi kiri.</li>
            <li>Simpan tetap dalam format <code>.xlsx</code>.</li>
        </ul>
    </aside>
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-[.8fr_1.2fr]">
    <article class="rounded-2xl border border-slate-200 bg-white p-6">
        <h3 class="text-xl font-bold">Unggah data bulanan</h3>
        @if($isAdmin)
            <p class="mt-1 text-sm font-semibold text-slate-800">Tujuan unggah {{ $satker->kode }}, {{ $target->translatedFormat('F Y') }}</p>
        @endif
        <p class="mt-1 text-sm leading-6 text-slate-600">Data untuk periode ini diganti setelah seluruh berkas lolos validasi.</p>

        @include('partials.upload-limit-error', ['limitKey' => 'monthly_submission'])

        @if($errors->any())
            <div class="mt-5 rounded-xl border border-crimson-200 bg-crimson-50 p-4 text-sm text-crimson-900" role="alert">{{ $errors->first() }}</div>
        @endif

        @if($canUseTemplate)
            <form method="POST" action="{{ route($routePrefix.'monthly-submissions.store') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
                @csrf
                @foreach($selection as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                <div>
                    <label for="file" class="form-label">Workbook yang sudah diisi</label>
                    @php($uploadLimitMb = \App\Support\UploadLimit::megabytes('monthly_submission'))
                    <input id="file" name="file" type="file" accept=".xlsx,.xls" data-max-kb="{{ $uploadLimitMb * 1024 }}" data-max-message="Ukuran berkas melebihi {{ $uploadLimitMb }} MB. Kompres atau pecah berkasnya, lalu kirim ulang." data-upload-error-target="#file-error" aria-describedby="file-hint file-error" class="block w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-sm text-slate-600 outline-none transition file:mr-4 file:rounded-lg file:border-0 file:bg-ocean-700 file:px-4 file:py-2 file:font-semibold file:text-white hover:file:bg-ocean-900 focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2" required>
                    <p id="file-hint" class="mt-2 text-xs leading-5 text-slate-600">Gunakan template versi {{ $template->version }} untuk periode {{ $target->translatedFormat('F Y') }}. Maksimal {{ $uploadLimitMb }} MB.</p>
                    <p id="file-error" class="form-error" aria-live="polite" hidden></p>
                </div>
                <button class="btn-primary min-h-11 w-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2" type="submit">Kirim ke antrean impor</button>
            </form>
        @elseif(!$template)
            <div class="mt-6 rounded-xl bg-garuda-50 p-4 text-sm text-garuda-900">Template aktif satker belum tersedia.</div>
        @else
            <div class="mt-6 rounded-xl bg-slate-100 p-4 text-sm text-slate-700">Unggah hanya tersedia selama jadwal periode berjalan aktif.</div>
        @endif
    </article>

    <article class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-bold">Riwayat pemrosesan</h3>
                    <p class="mt-1 text-sm text-slate-600">{{ $isAdmin ? 'Hingga 10 unggahan terbaru untuk periode pilihan.' : 'Status 10 unggahan bulanan terbaru.' }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($isProcessing)<span class="badge-neutral">Sedang diproses</span>@endif
                    <a href="{{ route($routePrefix.'monthly-template.index', $selection) }}" class="btn-secondary min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Cek status</a>
                </div>
            </div>
            <p class="mt-3 text-xs text-slate-500">Terakhir dicek {{ now()->translatedFormat('H:i') }} WIB.</p>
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
                        <div class="h-full rounded-full {{ $submission->status === 'failed' ? 'bg-crimson-600' : 'bg-ocean-600' }}" style="width: {{ $percentage }}%"></div>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">
                        @if($submission->status === 'processing' && $submission->total_rows === 0)
                            @if($submission->processed_rows > 0)
                                {{ $submission->processed_rows }} baris diperiksa
                            @else
                                Membaca berkas.
                            @endif
                        @else
                            {{ $submission->processed_rows }} dari {{ $submission->total_rows }} baris selesai
                        @endif
                    </p>
                    @if($submission->error_message)
                        <div class="mt-4 rounded-xl border border-crimson-200 bg-crimson-50 p-3 text-sm leading-6 break-words text-crimson-900">{{ $submission->error_message }}</div>
                    @endif
                    @if($submission->hasWorkingFile())
                        <div class="mt-4 rounded-xl border border-garuda-200 bg-garuda-50 p-4">
                            <p class="text-sm leading-6 text-garuda-900">Perbaiki baris yang kolom <code class="font-semibold">gagal_import</code>-nya terisi, lalu unggah kembali berkas yang sama.</p>
                            <a href="{{ route($routePrefix.'monthly-submissions.working-file', $submission) }}" class="btn-secondary mt-3 min-h-11 cursor-pointer active:brightness-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Unduh berkas kerja (Excel)</a>
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-600">{{ $isAdmin ? 'Belum ada unggahan untuk satker dan periode ini.' : 'Belum ada unggahan data bulanan.' }}</div>
            @endforelse
        </div>
    </article>
</section>
@endif
@endsection
