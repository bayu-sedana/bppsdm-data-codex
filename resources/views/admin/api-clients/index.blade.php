@extends('layouts.app')
@section('title', 'Klien API')
@section('page-title', 'Manajemen Akses')

@section('content')
<div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
    <div>
        <h2 class="text-2xl font-bold tracking-tight text-marine-950">Klien outbound API</h2>
        <p class="mt-1 text-sm text-slate-500">Kelola kredensial sistem eksternal.</p>
    </div>
    <a href="{{ route('admin.api-clients.create') }}" class="btn-primary min-h-11 cursor-pointer px-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">
        Tambah klien API
    </a>
</div>

<div class="mb-5 inline-flex rounded-xl border border-marine-100 bg-white p-1 shadow-sm">
    <a href="{{ route('admin.users.index') }}" class="inline-flex min-h-11 items-center rounded-lg px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">
        Pengguna web
    </a>
    <a href="{{ route('admin.api-clients.index') }}" class="inline-flex min-h-11 items-center rounded-lg bg-ocean-700 px-4 text-sm font-bold text-white transition hover:bg-ocean-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">
        Klien API
    </a>
</div>

<section class="overflow-hidden rounded-2xl border border-marine-100 bg-white shadow-sm">
    <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-marine-100 p-4">
        <input name="search" value="{{ request('search') }}" class="form-input min-h-11 max-w-md flex-1" placeholder="Cari klien atau username...">
        <button type="submit" class="btn-secondary min-h-11 cursor-pointer px-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">
            Cari
        </button>
    </form>

    <x-table-frame label="Tabel klien outbound API">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nama klien</th>
                    <th>Username</th>
                    <th>Login terakhir</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($clients as $client)
                    <tr>
                        <td class="font-semibold text-marine-950">{{ $client->client_name }}</td>
                        <td><code class="rounded bg-slate-100 px-2 py-1 text-xs text-slate-700">{{ $client->username }}</code></td>
                        <td>{{ $client->last_login_at?->format('d M Y H:i') ?? 'Belum pernah' }}</td>
                        <td><span class="{{ $client->is_active ? 'badge-success' : 'badge-danger' }}">{{ $client->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>
                            <div class="flex min-w-max justify-end gap-2">
                                <a class="btn-table inline-flex min-h-11 cursor-pointer items-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2" href="{{ route('admin.api-clients.edit', $client) }}">
                                    Ubah
                                </a>
                                <form method="POST" action="{{ route('admin.api-clients.destroy', $client) }}" onsubmit="return confirm('Hapus klien API ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-table-danger inline-flex min-h-11 cursor-pointer items-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-crimson-600 focus-visible:ring-offset-2">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-12 text-center text-slate-500">Belum ada klien API.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-table-frame>

    @if($clients->hasPages())
        <div class="border-t border-marine-100 p-4">
            {{ $clients->links() }}
        </div>
    @endif
</section>
@endsection
