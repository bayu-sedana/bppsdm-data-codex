@extends('layouts.app')
@section('title', 'Data Triwulanan')
@section('page-title', 'Data Triwulanan')

@section('content')
<div class="mb-6 flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
    <div>
        <h2 class="text-2xl font-bold tracking-tight">Penelusuran data triwulanan</h2>
        <p class="mt-1 text-sm text-slate-500">Data asli ditampilkan bersama hasil enrichment KUSUKA dalam satu tabel.</p>
    </div>
    @if(auth()->user()->role === 'pusat')
        <a href="{{ route('pusat.quarterly-template.index') }}" class="btn-secondary min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Template dan unggah data</a>
    @endif
</div>

<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <form method="GET" action="{{ route('quarterly-data.index') }}" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4 xl:items-end">
        <div>
            <label for="satker_id" class="form-label">Satker</label>
            <select id="satker_id" name="satker_id" class="form-input" @disabled(auth()->user()->role === 'pusat')>
                @if(auth()->user()->role !== 'pusat')<option value="">Pilih satker</option>@endif
                @foreach($satkers as $satker)<option value="{{ $satker->id }}" @selected((int) $selectedSatkerId === $satker->id)>{{ $satker->kode }}, {{ $satker->nama }}</option>@endforeach
            </select>
            @if(auth()->user()->role === 'pusat')<input type="hidden" name="satker_id" value="{{ $selectedSatkerId }}">@endif
        </div>
        <div>
            <label for="tahun" class="form-label">Tahun</label>
            <select id="tahun" name="tahun" class="form-input" @disabled(! $selectedSatkerId)><option value="">Pilih tahun</option>@foreach($years as $year)<option value="{{ $year }}" @selected((int) $selectedYear === (int) $year)>{{ $year }}</option>@endforeach</select>
        </div>
        <div>
            <label for="triwulan" class="form-label">Triwulan</label>
            <select id="triwulan" name="triwulan" class="form-input" @disabled(! $selectedSatkerId || ! $selectedYear)><option value="">Pilih triwulan</option>@foreach($quarters as $quarter)<option value="{{ $quarter }}" @selected((int) $selectedQuarter === (int) $quarter)>Triwulan {{ $quarter }}</option>@endforeach</select>
        </div>
        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn-primary min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Tampilkan data</button>
            <a href="{{ route('quarterly-data.index') }}" class="btn-secondary min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Reset filter</a>
        </div>
    </form>
    <p id="quarterly-data-feedback" class="mt-3 hidden text-sm text-slate-500" role="status" aria-live="polite"></p>
</section>

<script>
    (() => {
        const satker = document.getElementById('satker_id');
        const tahun = document.getElementById('tahun');
        const triwulan = document.getElementById('triwulan');
        const optionsUrl = @json(route('quarterly-data.options'));
        const selectedYear = @json($selectedYear);
        const selectedQuarter = @json($selectedQuarter);

        const setOptions = (select, placeholder, values, selectedValue = null, format = (value) => value) => {
            select.replaceChildren(new Option(placeholder, ''));
            values.forEach((value) => {
                const option = new Option(format(value), value);
                option.selected = String(value) === String(selectedValue ?? '');
                select.add(option);
            });
        };

        const setFeedback = (message = '', tone = 'text-slate-500') => {
            const feedback = document.getElementById('quarterly-data-feedback');
            feedback.textContent = message;
            feedback.className = message ? `mt-3 text-sm ${tone}` : 'mt-3 hidden text-sm text-slate-500';
        };

        const quarterName = (quarter) => `Triwulan ${quarter}`;

        const loadOptions = async (preserveSelection = false) => {
            const satkerId = satker?.value;
            if (!satkerId) {
                setOptions(tahun, 'Pilih tahun', []);
                setOptions(triwulan, 'Pilih triwulan', []);
                tahun.disabled = true;
                triwulan.disabled = true;
                return;
            }

            const params = new URLSearchParams({ satker_id: satkerId });
            if (preserveSelection && tahun.value) params.set('tahun', tahun.value);

            tahun.disabled = true;
            triwulan.disabled = true;
            setFeedback('Memuat pilihan tahun dan triwulan...');
            try {
                const response = await fetch(`${optionsUrl}?${params}`);
                if (!response.ok) throw new Error('options request failed');

                const data = await response.json();
                const yearValue = preserveSelection ? (tahun.value || selectedYear) : null;
                setOptions(tahun, 'Pilih tahun', data.years, yearValue);
                tahun.disabled = false;

                if (tahun.value) {
                    const quarterResponse = preserveSelection && params.has('tahun')
                        ? response
                        : await fetch(`${optionsUrl}?satker_id=${encodeURIComponent(satkerId)}&tahun=${encodeURIComponent(tahun.value)}`);
                    if (!quarterResponse.ok) throw new Error('quarters request failed');
                    const quarterData = preserveSelection && params.has('tahun') ? data : await quarterResponse.json();
                    setOptions(triwulan, 'Pilih triwulan', quarterData.quarters, preserveSelection ? selectedQuarter : null, quarterName);
                    triwulan.disabled = false;
                }
                setFeedback('');
            } catch {
                setFeedback('Pilihan periode gagal dimuat. Coba pilih satker lagi.', 'text-crimson-600');
            }
        };

        satker?.addEventListener('change', () => {
            tahun.value = '';
            triwulan.value = '';
            loadOptions(false);
        });

        tahun?.addEventListener('change', async () => {
            setOptions(triwulan, 'Pilih triwulan', []);
            triwulan.disabled = !tahun.value;
            if (!tahun.value || !satker?.value) return;

            setFeedback('Memuat pilihan triwulan...');
            try {
                const response = await fetch(`${optionsUrl}?satker_id=${encodeURIComponent(satker.value)}&tahun=${encodeURIComponent(tahun.value)}`);
                if (!response.ok) throw new Error('quarters request failed');
                const data = await response.json();
                setOptions(triwulan, 'Pilih triwulan', data.quarters, null, quarterName);
                triwulan.disabled = false;
                setFeedback('');
            } catch {
                setFeedback('Pilihan triwulan gagal dimuat. Coba pilih tahun lagi.', 'text-crimson-600');
            }
        });

        if (satker?.value) loadOptions(true);
    })();
</script>

@if($submission && $rows)
    <section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-200 px-5 py-5 lg:flex-row lg:items-center">
            <div>
                <div class="flex flex-wrap items-center gap-2"><h3 class="font-bold">{{ str($submission->nama_data)->headline() }}</h3><span class="badge-neutral">{{ number_format($rows->total(), 0, ',', '.') }} baris</span></div>
                <p class="mt-1 text-sm text-slate-500">{{ $submission->satker->kode }} · Tahun {{ $submission->tahun }} Triwulan {{ $submission->triwulan }}</p>
            </div>
            <a href="{{ route('quarterly-data.export', ['satker_id' => $submission->satker_id, 'tahun' => $submission->tahun, 'triwulan' => $submission->triwulan]) }}" class="btn-primary min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Export ke Excel</a>
        </div>
        <x-table-frame label="Tabel data triwulanan">
            <table class="data-table">
                <thead><tr>@foreach($columns as $column)<th class="whitespace-nowrap {{ $column['group'] === 'kusuka' ? 'bg-marine-800 text-white' : '' }}">{{ $column['label'] }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>@foreach($columns as $column)
                            @php($value = $row->{$column['key']} ?? '')
                            <td class="max-w-xs whitespace-nowrap">
                                @if($column['key'] === 'link_sertifikat' && $value)
                                    @php($parts = parse_url($value))
                                    <a href="{{ $value }}" target="_blank" rel="noopener noreferrer" title="{{ $value }}" class="text-ocean-700 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">{{ isset($parts['scheme'], $parts['host']) ? $parts['scheme'].'://'.$parts['host'].'/...' : \Illuminate\Support\Str::limit($value, 32, '...') }}</a>
                                @else
                                    {{ $value }}
                                @endif
                            </td>
                        @endforeach</tr>
                    @empty
                        <tr><td colspan="{{ count($columns) }}" class="py-10 text-center text-slate-500">Tidak ada data dengan filter tersebut.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-table-frame>
        @if($rows->hasPages())<div class="border-t border-slate-200 px-5 py-4">{{ $rows->links() }}</div>@endif
    </section>
@elseif($submission)
    <div class="mt-6 rounded-xl border border-garuda-200 bg-garuda-50 p-6 text-sm text-garuda-900">Dataset {{ $submission->nama_data }} belum memiliki tabel baku yang dapat ditampilkan.</div>
@elseif($selectedSatkerId && $selectedYear && $selectedQuarter)
    <div class="mt-6 rounded-xl border border-garuda-200 bg-garuda-50 p-6 text-sm text-garuda-900">Belum ada data triwulanan yang berhasil diproses untuk periode tersebut.</div>
@else
    <div class="mt-6 rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">Pilih satker, tahun, dan triwulan untuk menampilkan data.</div>
@endif
@endsection
