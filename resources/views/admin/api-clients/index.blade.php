@extends('layouts.app')
@section('title', 'Klien API')
@section('page-title', 'Manajemen Akses')

@section('content')
<div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center"><div><h2 class="text-2xl font-bold tracking-tight">Klien outbound API</h2><p class="mt-1 text-sm text-slate-500">Kelola kredensial sistem eksternal.</p></div><a href="{{ route('admin.api-clients.create') }}" class="btn-primary">Tambah klien API</a></div>
<div class="mb-5 inline-flex rounded-xl border border-slate-200 bg-white p-1 shadow-sm"><a href="{{ route('admin.users.index') }}" class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Pengguna web</a><a href="{{ route('admin.api-clients.index') }}" class="rounded-lg bg-[#0b5363] px-4 py-2 text-sm font-bold text-white">Klien API</a></div>
<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <form method="GET" class="flex gap-3 border-b border-slate-200 p-4"><input name="search" value="{{ request('search') }}" class="form-input max-w-md" placeholder="Cari klien atau username..."><button class="btn-secondary">Cari</button></form>
    <div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Nama klien</th><th>Username</th><th>Login terakhir</th><th>Status</th><th class="text-right">Aksi</th></tr></thead><tbody>
    @forelse($clients as $client)<tr><td class="font-semibold text-slate-900">{{ $client->client_name }}</td><td><code class="rounded bg-slate-100 px-2 py-1 text-xs">{{ $client->username }}</code></td><td>{{ $client->last_login_at?->format('d M Y H:i') ?? 'Belum pernah' }}</td><td><span class="{{ $client->is_active ? 'badge-success' : 'badge-danger' }}">{{ $client->is_active ? 'Aktif' : 'Nonaktif' }}</span></td><td><div class="flex justify-end gap-2"><a class="btn-table" href="{{ route('admin.api-clients.edit', $client) }}">Ubah</a><form method="POST" action="{{ route('admin.api-clients.destroy', $client) }}" onsubmit="return confirm('Hapus klien API ini?')">@csrf @method('DELETE')<button class="btn-table-danger">Hapus</button></form></div></td></tr>@empty<tr><td colspan="5" class="py-12 text-center text-slate-500">Belum ada klien API.</td></tr>@endforelse
    </tbody></table></div>
    @if($clients->hasPages())<div class="border-t border-slate-200 p-4">{{ $clients->links() }}</div>@endif
</section>
@endsection
