@php
    $isAdmin = $user->role === 'admin';
@endphp

<div @class(['space-y-6', 'dashboard-center-tabs' => $isAdmin]) data-dashboard-center-tabs>
    @if($isAdmin)
        <div class="inline-flex max-w-full rounded-xl border border-marine-100 bg-white p-2" role="tablist" aria-label="Pilih pusat data">
            <div class="flex min-w-0 flex-wrap gap-2">
                @foreach($dashboardSections as $index => $section)
                    @php
                        $tabId = 'dashboard-tab-'.strtolower($section['satker']->kode);
                    @endphp
                    <button type="button" role="tab" aria-controls="{{ $tabId }}" aria-selected="{{ $index === 0 ? 'true' : 'false' }}" data-dashboard-tab="{{ $tabId }}" class="min-h-11 rounded-xl px-4 py-2.5 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2 {{ $index === 0 ? 'bg-ocean-700 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                        {{ $section['satker']->kode }}
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    @foreach($dashboardSections as $index => $section)
        @php
            $satker = $section['satker'];
            $monthlySubmissions = $section['monthlySubmissions'];
            $quarterlySubmissions = $section['quarterlySubmissions'];
            $tabId = 'dashboard-tab-'.strtolower($satker->kode);
        @endphp
        <div id="{{ $tabId }}" role="tabpanel" data-dashboard-panel="{{ $tabId }}" @if($isAdmin && $index !== 0) hidden @endif>
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="flex flex-col justify-between gap-4 border-b border-slate-200 px-5 py-5 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-xl font-bold tracking-tight">Data Bulanan</h2>
                        <p class="mt-1 text-sm text-slate-500">10 riwayat unggah data bulanan terbaru milik {{ $satker->kode }}.</p>
                    </div>
                    <a href="{{ route('monthly-data.index', $isAdmin ? ['satker_id' => $satker->id] : []) }}" class="btn-primary min-h-11 shrink-0 focus-visible:ring-offset-2">Manajemen Data Bulanan</a>
                </div>
                <x-table-frame :label="'Riwayat unggah bulanan '.$satker->kode">
                    <table class="data-table">
                        <thead><tr><th>Periode</th><th>Waktu upload</th><th>Status impor</th><th>Baris / progres</th><th>Keterangan</th></tr></thead>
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
                                    <td class="whitespace-nowrap">@if(in_array($submission->status, ['pending', 'processing'], true)){{ number_format($submission->processed_rows, 0, ',', '.') }} / {{ number_format($submission->total_rows, 0, ',', '.') }} baris ({{ $progress }}%)@else{{ number_format($submission->total_rows, 0, ',', '.') }} baris @endif</td>
                                    <td class="max-w-sm text-sm text-slate-500">
                                        @if($submission->status === 'success')
                                            Berhasil Import
                                        @elseif($submission->error_message)
                                            <span title="{{ $submission->error_message }}">{{ str($submission->error_message)->limit(100) }}</span>
                                        @else
                                            Belum tersedia
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-12 text-center text-slate-500">Belum ada data bulanan yang pernah diunggah.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-table-frame>
            </section>

            <section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="flex flex-col justify-between gap-4 border-b border-slate-200 px-5 py-5 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-xl font-bold tracking-tight">Data Triwulan</h2>
                        <p class="mt-1 text-sm text-slate-500">10 riwayat unggah data triwulan terbaru milik {{ $satker->kode }}.</p>
                    </div>
                    <a href="{{ route('quarterly-data.index', $isAdmin ? ['satker_id' => $satker->id] : []) }}" class="btn-primary min-h-11 shrink-0 focus-visible:ring-offset-2">Manajemen Data Triwulan</a>
                </div>
                <x-table-frame :label="'Riwayat unggah triwulanan '.$satker->kode">
                    <table class="data-table">
                        <thead><tr><th>Nama data</th><th>Periode</th><th>Waktu upload</th><th>Status impor</th><th>Enrichment</th><th>Tautan</th><th>Baris / progres</th><th>Keterangan</th></tr></thead>
                        <tbody>
                            @forelse($quarterlySubmissions as $submission)
                                @php
                                    $importLabels = ['pending' => 'Menunggu', 'processing' => 'Diproses', 'success' => 'Berhasil', 'failed' => 'Gagal'];
                                    $enrichmentLabels = ['pending' => 'Menunggu', 'processing' => 'Diproses', 'completed' => 'Selesai'];
                                    $linkLabels = ['pending' => 'Menunggu', 'processing' => 'Diperiksa', 'completed' => 'Valid', 'failed' => 'Bermasalah'];
                                    $importClass = $submission->import_status === 'success' ? 'badge-success' : ($submission->import_status === 'failed' ? 'badge-danger' : 'badge-neutral');
                                    $enrichmentClass = $submission->enrichment_status === 'completed' ? 'badge-success' : 'badge-neutral';
                                    $linkClass = $submission->link_check_status === 'completed' ? 'badge-success' : ($submission->link_check_status === 'failed' ? 'badge-danger' : 'badge-neutral');
                                    $progress = $submission->total_rows > 0 ? min(100, (int) round(($submission->processed_rows / $submission->total_rows) * 100)) : 0;
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap font-semibold text-slate-900">{{ str($submission->nama_data)->replace('_', ' ')->title() }}</td>
                                    <td class="whitespace-nowrap">Triwulan {{ $submission->triwulan }} / {{ $submission->tahun }}</td>
                                    <td class="whitespace-nowrap">{{ $submission->created_at->translatedFormat('d M Y, H:i') }}</td>
                                    <td><span class="{{ $importClass }}">{{ $importLabels[$submission->import_status] ?? str($submission->import_status)->headline() }}</span></td>
                                    <td><span class="{{ $enrichmentClass }}">{{ $enrichmentLabels[$submission->enrichment_status] ?? str($submission->enrichment_status)->headline() }}</span></td>
                                    <td class="whitespace-nowrap">
                                        @if($submission->import_status === 'success')
                                            <span class="{{ $linkClass }}">{{ $linkLabels[$submission->link_check_status] ?? str($submission->link_check_status)->headline() }}</span>
                                            @if($submission->link_check_failed > 0)<br><span class="text-xs text-slate-500">{{ number_format($submission->link_check_failed, 0, ',', '.') }} tautan</span>@endif
                                        @else
                                            <span class="text-slate-400">Belum diperiksa</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap">@if(in_array($submission->import_status, ['pending', 'processing'], true)){{ number_format($submission->processed_rows, 0, ',', '.') }} / {{ number_format($submission->total_rows, 0, ',', '.') }} baris ({{ $progress }}%)@elseif($submission->import_status === 'failed'){{ number_format($submission->failed_rows, 0, ',', '.') }} baris gagal@else{{ number_format($submission->total_rows, 0, ',', '.') }} baris @endif</td>
                                    <td class="max-w-sm text-sm text-slate-500">@if($submission->error_message)<span title="{{ $submission->error_message }}">{{ str($submission->error_message)->limit(100) }}</span>@else Belum tersedia @endif</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="py-12 text-center text-slate-500">Belum ada data triwulan yang pernah diunggah.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-table-frame>
            </section>
        </div>
    @endforeach
</div>

@if($isAdmin)
    <script>
        document.querySelectorAll('[data-dashboard-center-tabs]').forEach((container) => {
            const tabs = container.querySelectorAll('[data-dashboard-tab]');
            const panels = container.querySelectorAll('[data-dashboard-panel]');

            tabs.forEach((tab) => tab.addEventListener('click', () => {
                const target = tab.dataset.dashboardTab;
                tabs.forEach((item) => {
                    const active = item === tab;
                    item.setAttribute('aria-selected', active ? 'true' : 'false');
                    item.classList.toggle('bg-ocean-700', active);
                    item.classList.toggle('text-white', active);
                    item.classList.toggle('text-slate-600', !active);
                });
                panels.forEach((panel) => { panel.hidden = panel.dataset.dashboardPanel !== target; });
            }));
        });
    </script>
@endif
