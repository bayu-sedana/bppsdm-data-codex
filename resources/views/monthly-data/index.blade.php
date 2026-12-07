@extends('layouts.app')
@section('title', 'Data Bulanan')
@section('page-title', 'Data Bulanan')

@section('content')
<div class="mb-6 flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
    <div>
        <h2 class="text-2xl font-bold tracking-tight">Penelusuran data bulanan</h2>
        <p class="mt-1 text-sm text-slate-500">Pilih periode dan sheet untuk melihat data sesuai struktur template saat data diunggah.</p>
    </div>
    @if(auth()->user()->role === 'pusat')
        <a href="{{ route('pusat.monthly-template.index') }}" class="btn-secondary">Template dan unggah data</a>
    @endif
</div>

<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <form method="GET" action="{{ route('monthly-data.index') }}" class="grid gap-4 md:grid-cols-2 xl:grid-cols-5 xl:items-end">
        <div>
            <label for="satker_id" class="form-label">Satker</label>
            <select id="satker_id" name="satker_id" class="form-input" @disabled(auth()->user()->role === 'pusat')>
                @if(auth()->user()->role !== 'pusat')<option value="">Pilih satker</option>@endif
                @foreach($satkers as $satker)
                    <option value="{{ $satker->id }}" @selected((int) $selectedSatkerId === $satker->id)>{{ $satker->kode }} — {{ $satker->nama }}</option>
                @endforeach
            </select>
            @if(auth()->user()->role === 'pusat')<input type="hidden" name="satker_id" value="{{ $selectedSatkerId }}">@endif
        </div>
        <div>
            <label for="tahun" class="form-label">Tahun</label>
            <select id="tahun" name="tahun" class="form-input">
                <option value="">Pilih tahun</option>
                @foreach($years as $year)<option value="{{ $year }}" @selected((int) $selectedYear === (int) $year)>{{ $year }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="bulan" class="form-label">Bulan</label>
            <select id="bulan" name="bulan" class="form-input">
                <option value="">Pilih bulan</option>
                @foreach($months as $month)<option value="{{ $month }}" @selected((int) $selectedMonth === (int) $month)>{{ \Carbon\CarbonImmutable::create(2000, $month)->translatedFormat('F') }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="sheet_id" class="form-label">Sheet</label>
            <select id="sheet_id" name="sheet_id" class="form-input">
                @if($sheets->isEmpty())<option value="">Pilih periode dahulu</option>@endif
                @foreach($sheets as $sheet)<option value="{{ $sheet->id }}" @selected($selectedSheet?->id === $sheet->id)>{{ $sheet->sheet_name }}</option>@endforeach
            </select>
        </div>
        <button type="submit" class="btn-primary h-[50px]">Tampilkan data</button>
    </form>
</section>

@if($submission && $selectedSheet)
    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-200 px-5 py-5 lg:flex-row lg:items-center">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-bold">{{ $selectedSheet->title_row_1 ?: $selectedSheet->sheet_name }}</h3>
                    <span class="badge-neutral">{{ $selectedSheet->sheet_name }}</span>
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ $submission->satker->kode }} · {{ sprintf('%02d/%04d', $submission->bulan, $submission->tahun) }} · Template v{{ $submission->template->version }}</p>
            </div>
            <a href="{{ route('monthly-data.export', ['satker_id' => $submission->satker_id, 'tahun' => $submission->tahun, 'bulan' => $submission->bulan, 'sheet_id' => $selectedSheet->id]) }}" class="btn-primary">Export ke Excel</a>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th class="sticky left-0 z-10 bg-slate-50">Baris</th>@foreach($selectedSheet->columns as $column)<th>{{ $column->column_name }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr><td class="sticky left-0 bg-white font-mono text-xs text-slate-400">{{ $row->row_number }}</td>@foreach($selectedSheet->columns as $column)<td class="whitespace-nowrap">{{ $row->values_by_column[$column->id] ?? '' }}</td>@endforeach</tr>
                    @empty
                        <tr><td colspan="{{ $selectedSheet->columns->count() + 1 }}" class="py-10 text-center text-slate-500">Sheet ini tidak memiliki baris data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($rows->hasPages())<div class="border-t border-slate-200 px-5 py-4">{{ $rows->links() }}</div>@endif
    </section>
@elseif($selectedSatkerId && $selectedYear && $selectedMonth)
    <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-800">Belum ada data bulanan yang berhasil diproses untuk periode tersebut.</div>
@else
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500 shadow-sm">Pilih satker, tahun, dan bulan untuk menampilkan data.</div>
@endif
@endsection
