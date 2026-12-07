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
        <a href="{{ route('pusat.quarterly-template.index') }}" class="btn-secondary">Template dan unggah data</a>
    @endif
</div>

<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <form method="GET" action="{{ route('quarterly-data.index') }}" class="grid gap-4 md:grid-cols-2 xl:grid-cols-5 xl:items-end">
        <div>
            <label for="satker_id" class="form-label">Satker</label>
            <select id="satker_id" name="satker_id" class="form-input" @disabled(auth()->user()->role === 'pusat')>
                @if(auth()->user()->role !== 'pusat')<option value="">Pilih satker</option>@endif
                @foreach($satkers as $satker)<option value="{{ $satker->id }}" @selected((int) $selectedSatkerId === $satker->id)>{{ $satker->kode }} — {{ $satker->nama }}</option>@endforeach
            </select>
            @if(auth()->user()->role === 'pusat')<input type="hidden" name="satker_id" value="{{ $selectedSatkerId }}">@endif
        </div>
        <div>
            <label for="tahun" class="form-label">Tahun</label>
            <select id="tahun" name="tahun" class="form-input"><option value="">Pilih tahun</option>@foreach($years as $year)<option value="{{ $year }}" @selected((int) $selectedYear === (int) $year)>{{ $year }}</option>@endforeach</select>
        </div>
        <div>
            <label for="triwulan" class="form-label">Triwulan</label>
            <select id="triwulan" name="triwulan" class="form-input"><option value="">Pilih triwulan</option>@foreach($quarters as $quarter)<option value="{{ $quarter }}" @selected((int) $selectedQuarter === (int) $quarter)>Triwulan {{ $quarter }}</option>@endforeach</select>
        </div>
        <div>
            <label for="kusuka_status" class="form-label">Status KUSUKA</label>
            <select id="kusuka_status" name="kusuka_status" class="form-input">
                <option value="">Semua status</option>
                @foreach(\App\Services\QuarterlyDataService::KUSUKA_STATUSES as $status)<option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $status === 'TANPA_CACHE' ? 'Belum memiliki cache' : $status }}</option>@endforeach
            </select>
        </div>
        <button type="submit" class="btn-primary h-[50px]">Tampilkan data</button>
    </form>
</section>

@if($submission && $rows)
    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-200 px-5 py-5 lg:flex-row lg:items-center">
            <div>
                <div class="flex flex-wrap items-center gap-2"><h3 class="font-bold">{{ str($submission->nama_data)->headline() }}</h3><span class="badge-neutral">{{ number_format($rows->total(), 0, ',', '.') }} baris</span></div>
                <p class="mt-1 text-sm text-slate-500">{{ $submission->satker->kode }} · Tahun {{ $submission->tahun }} Triwulan {{ $submission->triwulan }}{{ $selectedStatus ? ' · '.$selectedStatus : '' }}</p>
            </div>
            <a href="{{ route('quarterly-data.export', array_filter(['satker_id' => $submission->satker_id, 'tahun' => $submission->tahun, 'triwulan' => $submission->triwulan, 'kusuka_status' => $selectedStatus])) }}" class="btn-primary">Export ke Excel</a>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr>@foreach($columns as $column)<th class="whitespace-nowrap {{ $column['group'] === 'kusuka' ? 'bg-[#233b50] text-white' : '' }}">{{ $column['label'] }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>@foreach($columns as $column)<td class="max-w-xs whitespace-nowrap">{{ $row->{$column['key']} ?? '' }}</td>@endforeach</tr>
                    @empty
                        <tr><td colspan="{{ count($columns) }}" class="py-10 text-center text-slate-500">Tidak ada data dengan filter tersebut.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($rows->hasPages())<div class="border-t border-slate-200 px-5 py-4">{{ $rows->links() }}</div>@endif
    </section>
@elseif($submission)
    <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-800">Dataset {{ $submission->nama_data }} belum memiliki tabel baku yang dapat ditampilkan.</div>
@elseif($selectedSatkerId && $selectedYear && $selectedQuarter)
    <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-800">Belum ada data triwulanan yang berhasil diproses untuk periode tersebut.</div>
@else
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500 shadow-sm">Pilih satker, tahun, dan triwulan untuk menampilkan data.</div>
@endif
@endsection
