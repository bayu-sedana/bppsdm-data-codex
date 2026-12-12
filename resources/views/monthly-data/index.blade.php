@extends('layouts.app')
@section('title', 'Data Bulanan')
@section('page-title', 'Data Bulanan')

@section('content')
<div class="mb-6 flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
    <div>
        <h2 class="text-2xl font-bold tracking-tight">Penelusuran data bulanan</h2>
        <p class="mt-1 text-sm text-slate-500">Pilih satker dan periode untuk melihat data dalam tabel pivot.</p>
    </div>
    @if(auth()->user()->role === 'pusat')
        <a href="{{ route('pusat.monthly-template.index') }}" class="btn-secondary min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Template dan unggah data</a>
    @endif
</div>

<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <form method="GET" action="{{ route('monthly-data.index') }}" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4 xl:items-end">
        <div>
            <label for="satker_id" class="form-label">Satker</label>
            <select id="satker_id" name="satker_id" class="form-input" @disabled(auth()->user()->role === 'pusat')>
                @if(auth()->user()->role !== 'pusat')<option value="">Pilih satker</option>@endif
                @foreach($satkers as $satker)
                    <option value="{{ $satker->id }}" @selected((int) $selectedSatkerId === $satker->id)>{{ $satker->kode }}, {{ $satker->nama }}</option>
                @endforeach
            </select>
            @if(auth()->user()->role === 'pusat')<input type="hidden" name="satker_id" value="{{ $selectedSatkerId }}">@endif
        </div>
        <div>
            <label for="tahun" class="form-label">Tahun</label>
            <select id="tahun" name="tahun" class="form-input" @disabled(! $selectedSatkerId)>
                <option value="">Pilih tahun</option>
                @foreach($years as $year)<option value="{{ $year }}" @selected((int) $selectedYear === (int) $year)>{{ $year }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="bulan" class="form-label">Bulan</label>
            <select id="bulan" name="bulan" class="form-input" @disabled(! $selectedSatkerId || ! $selectedYear)>
                <option value="">Pilih bulan</option>
                @foreach($months as $month)<option value="{{ $month }}" @selected((int) $selectedMonth === (int) $month)>{{ \Carbon\CarbonImmutable::create(2000, $month)->translatedFormat('F') }}</option>@endforeach
            </select>
        </div>
        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn-primary min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Tampilkan data</button>
            <a href="{{ route('monthly-data.index') }}" class="btn-secondary min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Reset filter</a>
        </div>
    </form>
    <p id="monthly-data-feedback" class="mt-3 hidden text-sm text-slate-500" role="status" aria-live="polite"></p>
</section>

<script>
    (() => {
        const satker = document.getElementById('satker_id');
        const tahun = document.getElementById('tahun');
        const bulan = document.getElementById('bulan');
        const optionsUrl = @json(route('monthly-data.options'));
        const selectedYear = @json($selectedYear);
        const selectedMonth = @json($selectedMonth);

        const monthName = (month) => new Intl.DateTimeFormat('id-ID', { month: 'long' }).format(new Date(2000, month - 1, 1));

        const setOptions = (select, placeholder, values, selectedValue = null, format = (value) => value) => {
            select.replaceChildren(new Option(placeholder, ''));
            values.forEach((value) => {
                const option = new Option(format(value), value);
                option.selected = String(value) === String(selectedValue ?? '');
                select.add(option);
            });
        };

        const loadOptions = async (preserveSelection = false) => {
            const satkerId = satker?.value;
            if (!satkerId) {
                setOptions(tahun, 'Pilih tahun', []);
                setOptions(bulan, 'Pilih bulan', []);
                tahun.disabled = true;
                bulan.disabled = true;
                return;
            }

            const feedback = document.getElementById('monthly-data-feedback');
            const setFeedback = (message = '', tone = 'text-slate-500') => {
                feedback.textContent = message;
                feedback.className = message ? `mt-3 text-sm ${tone}` : 'mt-3 hidden text-sm text-slate-500';
            };

            const params = new URLSearchParams({ satker_id: satkerId });
            if (preserveSelection && tahun.value) params.set('tahun', tahun.value);

            tahun.disabled = true;
            bulan.disabled = true;
            setFeedback('Memuat pilihan tahun dan bulan...');
            try {
                const response = await fetch(`${optionsUrl}?${params}`);
                if (!response.ok) throw new Error('options request failed');

                const data = await response.json();
                const yearValue = preserveSelection ? (tahun.value || selectedYear) : null;
                setOptions(tahun, 'Pilih tahun', data.years, yearValue);
                tahun.disabled = false;

                if (tahun.value) {
                    const monthResponse = preserveSelection && params.has('tahun')
                        ? response
                        : await fetch(`${optionsUrl}?satker_id=${encodeURIComponent(satkerId)}&tahun=${encodeURIComponent(tahun.value)}`);
                    if (!monthResponse.ok) throw new Error('months request failed');
                    const monthData = preserveSelection && params.has('tahun') ? data : await monthResponse.json();
                    setOptions(bulan, 'Pilih bulan', monthData.months, preserveSelection ? selectedMonth : null, monthName);
                    bulan.disabled = false;
                }
                setFeedback('');
            } catch {
                setFeedback('Pilihan periode gagal dimuat. Coba pilih satker lagi.', 'text-crimson-600');
            }
        };

        satker?.addEventListener('change', () => {
            tahun.value = '';
            bulan.value = '';
            loadOptions(false);
        });

        tahun?.addEventListener('change', async () => {
            setOptions(bulan, 'Pilih bulan', []);
            bulan.disabled = !tahun.value;
            if (!tahun.value || !satker?.value) return;

            const feedback = document.getElementById('monthly-data-feedback');
            feedback.textContent = 'Memuat pilihan bulan...';
            feedback.className = 'mt-3 text-sm text-slate-500';
            try {
                const response = await fetch(`${optionsUrl}?satker_id=${encodeURIComponent(satker.value)}&tahun=${encodeURIComponent(tahun.value)}`);
                if (!response.ok) throw new Error('months request failed');
                const data = await response.json();
                setOptions(bulan, 'Pilih bulan', data.months, null, monthName);
                bulan.disabled = false;
                feedback.textContent = '';
                feedback.className = 'mt-3 hidden text-sm text-slate-500';
            } catch {
                feedback.textContent = 'Pilihan bulan gagal dimuat. Coba pilih tahun lagi.';
                feedback.className = 'mt-3 text-sm text-crimson-600';
            }
        });

        if (satker?.value) loadOptions(true);
    })();
</script>

@if($submission)
    <section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-200 px-5 py-5">
            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                <div>
                    <h3 class="font-bold">Pilih tabel data</h3>
                    <p class="mt-1 text-sm text-slate-500">{{ $submission->satker->kode }} · {{ sprintf('%02d/%04d', $submission->bulan, $submission->tahun) }} · Template v{{ $submission->template->version }}</p>
                </div>
                <span class="badge-neutral">{{ $sheets->count() }} tabel</span>
            </div>
            <form method="GET" action="{{ route('monthly-data.index') }}" class="mt-5 flex flex-col gap-3 lg:flex-row lg:items-end">
                <input type="hidden" name="satker_id" value="{{ $submission->satker_id }}">
                <input type="hidden" name="tahun" value="{{ $submission->tahun }}">
                <input type="hidden" name="bulan" value="{{ $submission->bulan }}">
                <div class="min-w-0 flex-1">
                    <label for="sheet_id" class="form-label">Nama tabel</label>
                    <select id="sheet_id" name="sheet_id" class="form-input">
                        @foreach($sheets as $sheet)
                            <option value="{{ $sheet->id }}" @selected($selectedSheet?->id === $sheet->id)>{{ $sheet->title_row_1 ?: $sheet->sheet_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="btn-primary min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Tampilkan tabel</button>
                    @if($selectedSheet)
                        <a href="{{ route('monthly-data.export', ['satker_id' => $submission->satker_id, 'tahun' => $submission->tahun, 'bulan' => $submission->bulan, 'sheet_id' => $selectedSheet->id]) }}" class="btn-secondary min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Export ke Excel</a>
                    @endif
                </div>
            </form>
        </div>

        @if($selectedSheet)
            <div class="border-b border-slate-200 px-5 py-5">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-bold">{{ $selectedSheet->title_row_1 ?: $selectedSheet->sheet_name }}</h3>
                </div>
                <p class="mt-1 text-sm text-slate-600">Nilai: {{ $pivot['value_label'] }}@if($pivot['dimensions']) · Kategori: {{ implode(' / ', $pivot['dimensions']) }}@endif</p>
            </div>
            <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500" tabindex="0" role="region" aria-label="Tabel data bulanan, dapat digulir horizontal">
                @php
                    $columnHeaders = array_fill(0, $pivot['column_count'] - 1, []);
                    foreach ($pivot['headers'] as $level => $headers) {
                        $position = 0;
                        foreach ($headers as $index => $header) {
                            for ($offset = 0; $offset < $header['span']; $offset++) {
                                $columnHeaders[$position + $offset][] = "pivot-header-{$level}-{$index}";
                            }
                            $position += $header['span'];
                        }
                    }
                @endphp
                <table class="data-table">
                    <caption class="sr-only">{{ $selectedSheet->title_row_1 ?: $selectedSheet->sheet_name }}. Nilai: {{ $pivot['value_label'] }}. @if($pivot['dimensions'])Urutan kategori: {{ implode(', ', $pivot['dimensions']) }}.@endif</caption>
                    <thead>
                        @foreach($pivot['headers'] as $level => $headers)
                            <tr>
                                @if($level === 0)<th rowspan="{{ $pivot['depth'] }}" scope="col">{{ $pivot['row_label'] }}</th>@endif
                                @foreach($headers as $header)
                                    <th id="pivot-header-{{ $level }}-{{ $loop->index }}" colspan="{{ $header['span'] }}" @if($level === $pivot['depth'] - 1) scope="col" @endif class="border border-slate-200 text-center text-slate-600">{{ $header['label'] }}</th>
                                @endforeach
                            </tr>
                        @endforeach
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            @php($rowHeaderId = 'pivot-row-'.$rows->firstItem().'-'.$loop->index)
                            <tr>
                                <th id="{{ $rowHeaderId }}" scope="row" class="border-t border-slate-100 font-normal text-slate-600">{{ $row['label'] }}</th>
                                @foreach($row['cells'] as $index => $value)<td headers="{{ $rowHeaderId }} {{ implode(' ', $columnHeaders[$index]) }}" class="whitespace-nowrap text-right">{{ $value }}</td>@endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ $pivot['column_count'] }}" class="py-10 text-center text-slate-500">Tabel ini tidak memiliki baris data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($pivot['duplicates'])
                <div class="border-t border-slate-200 px-5 py-4 text-sm">
                    <p class="font-semibold">Data duplikat</p>
                    <p class="mt-1">Sel bertanda Duplikat memiliki lebih dari satu baris sumber. Periksa baris berikut pada file upload.</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach($pivot['duplicates'] as $duplicate)
                            <li>{{ $duplicate['label'] }}@if($duplicate['categories'] !== '') / {{ $duplicate['categories'] }}@endif: baris {{ implode(', ', $duplicate['source_rows']) }}.</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if($rows->hasPages())<div class="border-t border-slate-200 px-5 py-4">{{ $rows->links() }}</div>@endif
        @endif
    </section>

@elseif($selectedSatkerId && $selectedYear && $selectedMonth)
    <div class="mt-6 rounded-xl border border-garuda-200 bg-garuda-50 p-6 text-sm text-garuda-900">Belum ada data bulanan yang berhasil diproses untuk periode tersebut.</div>
@else
    <div class="mt-6 rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">Pilih satker, tahun, dan bulan untuk menampilkan data.</div>
@endif
@endsection
