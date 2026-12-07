@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
@if($user->role === 'pusat')
<div class="space-y-6">
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-200 px-5 py-5 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-xl font-bold tracking-tight">Data Bulanan</h2>
                <p class="mt-1 text-sm text-slate-500">10 riwayat unggah data bulanan terbaru milik {{ $user->satker?->kode }}.</p>
            </div>
            <a href="{{ route('monthly-data.index') }}" class="btn-primary shrink-0">Manajemen Data Bulanan</a>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th>Waktu upload</th>
                        <th>Status impor</th>
                        <th>Baris / progres</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($monthlySubmissions as $submission)
                        @php
                            $statusLabels = ['pending' => 'Menunggu', 'processing' => 'Diproses', 'success' => 'Berhasil', 'failed' => 'Gagal'];
                            $statusClass = $submission->status === 'success' ? 'badge-success' : ($submission->status === 'failed' ? 'badge-danger' : 'badge-neutral');
                            $progress = $submission->total_rows > 0 ? min(100, (int) round(($submission->processed_rows / $submission->total_rows) * 100)) : 0;
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap font-semibold text-slate-900">{{ sprintf('%02d/%04d', $submission->bulan, $submission->tahun) }}</td>
                            <td class="whitespace-nowrap">{{ $submission->created_at->translatedFormat('d M Y, H:i') }}</td>
                            <td><span class="{{ $statusClass }}">{{ $statusLabels[$submission->status] ?? str($submission->status)->headline() }}</span></td>
                            <td class="whitespace-nowrap">
                                @if(in_array($submission->status, ['pending', 'processing'], true))
                                    {{ number_format($submission->processed_rows, 0, ',', '.') }} / {{ number_format($submission->total_rows, 0, ',', '.') }} baris ({{ $progress }}%)
                                @else
                                    {{ number_format($submission->total_rows, 0, ',', '.') }} baris
                                @endif
                            </td>
                            <td class="max-w-sm text-sm text-slate-500">
                                @if($submission->error_message)
                                    <span title="{{ $submission->error_message }}">{{ str($submission->error_message)->limit(100) }}</span>
                                @else
                                    &mdash;
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12 text-center text-slate-500">Belum ada data bulanan yang pernah diunggah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-200 px-5 py-5 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-xl font-bold tracking-tight">Data Triwulan</h2>
                <p class="mt-1 text-sm text-slate-500">10 riwayat unggah data triwulan terbaru milik {{ $user->satker?->kode }}.</p>
            </div>
            <a href="{{ route('quarterly-data.index') }}" class="btn-primary shrink-0">Manajemen Data Triwulan</a>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama data</th>
                        <th>Periode</th>
                        <th>Waktu upload</th>
                        <th>Status impor</th>
                        <th>Enrichment</th>
                        <th>Baris / progres</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($quarterlySubmissions as $submission)
                        @php
                            $importLabels = ['pending' => 'Menunggu', 'processing' => 'Diproses', 'success' => 'Berhasil', 'failed' => 'Gagal'];
                            $enrichmentLabels = ['pending' => 'Menunggu', 'processing' => 'Diproses', 'completed' => 'Selesai'];
                            $importClass = $submission->import_status === 'success' ? 'badge-success' : ($submission->import_status === 'failed' ? 'badge-danger' : 'badge-neutral');
                            $enrichmentClass = $submission->enrichment_status === 'completed' ? 'badge-success' : 'badge-neutral';
                            $progress = $submission->total_rows > 0 ? min(100, (int) round(($submission->processed_rows / $submission->total_rows) * 100)) : 0;
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap font-semibold text-slate-900">{{ str($submission->nama_data)->replace('_', ' ')->title() }}</td>
                            <td class="whitespace-nowrap">Triwulan {{ $submission->triwulan }} / {{ $submission->tahun }}</td>
                            <td class="whitespace-nowrap">{{ $submission->created_at->translatedFormat('d M Y, H:i') }}</td>
                            <td><span class="{{ $importClass }}">{{ $importLabels[$submission->import_status] ?? str($submission->import_status)->headline() }}</span></td>
                            <td><span class="{{ $enrichmentClass }}">{{ $enrichmentLabels[$submission->enrichment_status] ?? str($submission->enrichment_status)->headline() }}</span></td>
                            <td class="whitespace-nowrap">
                                @if(in_array($submission->import_status, ['pending', 'processing'], true))
                                    {{ number_format($submission->processed_rows, 0, ',', '.') }} / {{ number_format($submission->total_rows, 0, ',', '.') }} baris ({{ $progress }}%)
                                @else
                                    {{ number_format($submission->total_rows, 0, ',', '.') }} baris
                                @endif
                            </td>
                            <td class="max-w-sm text-sm text-slate-500">
                                @if($submission->error_message)
                                    <span title="{{ $submission->error_message }}">{{ str($submission->error_message)->limit(100) }}</span>
                                @else
                                    &mdash;
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-12 text-center text-slate-500">Belum ada data triwulan yang pernah diunggah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@elseif($user->role === 'viewer')
<div class="space-y-6">
    @foreach($viewerSections as $section)
        @php
            $satker = $section['satker'];
            $submissions = $section['submissions'];
        @endphp
        <section id="{{ strtolower($satker->kode) }}" data-viewer-satker-section class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-5">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-bold tracking-tight">{{ $satker->nama }}</h2>
                    <span class="badge-neutral">{{ $satker->kode }}</span>
                </div>
                <p class="mt-1 text-sm text-slate-500">Data bulanan yang berhasil masuk ke database.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Periode</th>
                            <th>Waktu upload</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($submissions as $submission)
                            <tr>
                                <td class="whitespace-nowrap font-semibold text-slate-900">{{ sprintf('%02d/%04d', $submission->bulan, $submission->tahun) }}</td>
                                <td class="whitespace-nowrap">{{ $submission->created_at->translatedFormat('d M Y, H:i') }}</td>
                                <td class="text-right">
                                    <a href="{{ route('monthly-data.index', ['satker_id' => $satker->id, 'tahun' => $submission->tahun, 'bulan' => $submission->bulan]) }}" class="btn-table">Lihat</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-12 text-center text-slate-500">Belum ada data bulanan yang berhasil masuk ke database.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($submissions->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">{{ $submissions->links() }}</div>
            @endif
        </section>
    @endforeach
</div>
@else
<section class="overflow-hidden rounded-3xl bg-gradient-to-r from-[#0a5060] to-[#0b3546] px-6 py-8 text-white shadow-xl shadow-cyan-950/10 sm:px-8">
    <div class="flex flex-col justify-between gap-6 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-teal-200">{{ now()->translatedFormat('l, d F Y') }}</p>
            <h2 class="mt-2 text-3xl font-bold tracking-tight">Halo, {{ str($user->name)->before(' ') }}.</h2>
            <p class="mt-3 max-w-xl text-sm leading-6 text-cyan-50/70">Pantau alur data periodik dan tindak lanjuti proses yang memerlukan perhatian dari satu dashboard.</p>
        </div>
        <div class="rounded-2xl border border-white/10 bg-white/10 px-4 py-3 backdrop-blur-sm">
            <p class="text-xs uppercase tracking-widest text-cyan-100/60">Ruang akses</p>
            <p class="mt-1 font-bold">{{ strtoupper($user->role) }}{{ $user->satker ? ' · '.$user->satker->kode : '' }}</p>
        </div>
    </div>
</section>

<section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach([
        ['label' => 'Satker terjangkau', 'value' => $stats['satkers'], 'accent' => 'bg-cyan-50 text-cyan-700', 'icon' => '⌂'],
        ['label' => 'Referensi wilayah', 'value' => number_format($stats['wilayahs'], 0, ',', '.'), 'accent' => 'bg-emerald-50 text-emerald-700', 'icon' => '⌖'],
        ['label' => 'Proses bulanan', 'value' => $stats['monthly'], 'accent' => 'bg-amber-50 text-amber-700', 'icon' => '▤'],
        ['label' => 'Proses triwulanan', 'value' => $stats['quarterly'], 'accent' => 'bg-violet-50 text-violet-700', 'icon' => '▥'],
    ] as $stat)
        <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between">
                <div><p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p><p class="mt-2 text-3xl font-bold tracking-tight">{{ $stat['value'] }}</p></div>
                <span class="grid size-10 place-items-center rounded-xl {{ $stat['accent'] }}">{{ $stat['icon'] }}</span>
            </div>
        </article>
    @endforeach
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-[1.4fr_.6fr]">
    <article class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
        <div class="flex items-center justify-between"><div><h3 class="font-bold">Alur kerja utama</h3><p class="mt-1 text-sm text-slate-500">Akses cepat berdasarkan kewenangan akun Anda.</p></div><span class="rounded-full bg-teal-50 px-3 py-1 text-xs font-bold text-teal-700">{{ strtoupper($user->role) }}</span></div>
        <div class="mt-6 grid gap-3 sm:grid-cols-2">
            <a href="{{ route('monthly-data.index') }}" class="group rounded-2xl border border-slate-200 p-4 transition hover:border-teal-300 hover:bg-teal-50/40"><p class="font-semibold">Data Bulanan</p><p class="mt-1 text-sm leading-5 text-slate-500">Telusuri rekap data setiap satker dan periode.</p></a>
            @if($user->role !== 'viewer')<a href="{{ route('quarterly-data.index') }}" class="group rounded-2xl border border-slate-200 p-4 transition hover:border-teal-300 hover:bg-teal-50/40"><p class="font-semibold">Data Triwulanan</p><p class="mt-1 text-sm leading-5 text-slate-500">Kelola BNBA dan hasil enrichment KUSUKA.</p></a>@endif
            @if($user->role === 'admin')<a href="{{ route('admin.users.index') }}" class="group rounded-2xl border border-slate-200 p-4 transition hover:border-teal-300 hover:bg-teal-50/40"><p class="font-semibold">Administrasi</p><p class="mt-1 text-sm leading-5 text-slate-500">Kelola akun, klien API, template, dan jadwal.</p></a>@endif
            @if($user->role === 'pusat')<a href="{{ route('pusat.monthly-template.index') }}" class="group rounded-2xl border border-slate-200 p-4 transition hover:border-teal-300 hover:bg-teal-50/40"><p class="font-semibold">Template & Unggah Bulanan</p><p class="mt-1 text-sm leading-5 text-slate-500">Unduh template dan kirim data milik {{ $user->satker?->kode }} untuk diproses.</p></a>@endif
        </div>
    </article>

    <article class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
        <h3 class="font-bold">Status sistem</h3>
        <div class="mt-5 space-y-4">
            @foreach([['Database MySQL', 'Terhubung'], ['Queue import', 'Siap'], ['Master wilayah', 'Tersedia']] as [$label, $status])
                <div class="flex items-center justify-between gap-4"><span class="text-sm text-slate-600">{{ $label }}</span><span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700">{{ $status }}</span></div>
            @endforeach
        </div>
    </article>
</section>
@endif
@endsection
