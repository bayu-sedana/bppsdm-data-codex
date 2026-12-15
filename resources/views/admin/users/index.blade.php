@extends('layouts.app')
@section('title', 'Pengguna')
@section('page-title', 'Manajemen Akses')

@section('content')
<div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
    <div><h2 class="text-2xl font-bold tracking-tight">Akun pengguna web</h2><p class="mt-1 text-sm text-slate-500">Kelola akses Admin, Pusat, dan Viewer.</p></div>
    <a href="{{ route('admin.users.create') }}" class="btn-primary min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Tambah pengguna</a>
</div>

<div class="mb-5 inline-flex rounded-xl border border-slate-200 bg-white p-1">
    <a href="{{ route('admin.users.index') }}" class="rounded-lg bg-ocean-700 px-4 py-2 text-sm font-bold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Pengguna web</a>
    <a href="{{ route('admin.api-clients.index') }}" class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Klien API</a>
</div>

<section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
    <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-200 p-4">
        <input name="search" value="{{ request('search') }}" class="form-input w-full sm:max-w-md" placeholder="Cari nama atau email...">
        <button class="btn-secondary min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Cari</button>
    </form>
    <x-table-frame label="Tabel akun pengguna web">
        <table class="data-table">
            <thead><tr><th>Pengguna</th><th>Role</th><th>Satker</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
            <tbody>
            @forelse($users as $item)
                <tr>
                    <td><p class="font-semibold text-slate-900">{{ $item->name }}</p><p class="mt-0.5 text-xs text-slate-500">{{ $item->email }}</p></td>
                    <td><span class="badge-neutral">{{ strtoupper($item->role) }}</span></td>
                    <td>{{ $item->satker?->kode ?? 'Tanpa Satker' }}</td>
                    <td><span class="{{ $item->is_active ? 'badge-success' : 'badge-danger' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td><div class="flex flex-wrap justify-end gap-2"><a href="{{ route('admin.users.edit', $item) }}" class="btn-table inline-flex min-h-11 items-center justify-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Ubah</a>@unless(auth()->user()->is($item))<form method="POST" action="{{ route('admin.users.destroy', $item) }}" onsubmit="return confirm('Hapus akun ini?')">@csrf @method('DELETE')<button class="btn-table-danger min-h-11 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-crimson-600 focus-visible:ring-offset-2">Hapus</button></form>@endunless</div></td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-12 text-center text-slate-500">Belum ada pengguna yang sesuai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-table-frame>
    @if($users->hasPages())<div class="border-t border-slate-200 p-4">{{ $users->links() }}</div>@endif
</section>
@endsection
