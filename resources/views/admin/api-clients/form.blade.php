@extends('layouts.app')
@section('title', $client->exists ? 'Ubah Klien API' : 'Tambah Klien API')
@section('page-title', $client->exists ? 'Ubah Klien API' : 'Tambah Klien API')
@section('content')
<div class="mx-auto max-w-3xl">
    <div class="mb-6">
        <a href="{{ route('admin.api-clients.index') }}" class="inline-flex min-h-11 items-center rounded-lg text-sm font-semibold text-ocean-700 transition hover:text-ocean-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">
            Kembali ke daftar
        </a>
        <h2 class="mt-3 text-2xl font-bold tracking-tight text-marine-950">{{ $client->exists ? 'Perbarui klien API' : 'Buat klien API' }}</h2>
    </div>

    <form method="POST" action="{{ $client->exists ? route('admin.api-clients.update', $client) : route('admin.api-clients.store') }}" class="rounded-2xl border border-marine-100 bg-white p-6 shadow-sm sm:p-8">
        @csrf
        @if($client->exists) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="form-label" for="client_name">Nama klien</label>
                <input class="form-input" id="client_name" name="client_name" value="{{ old('client_name', $client->client_name) }}" required>
                @error('client_name')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-2">
                <label class="form-label" for="username">Username</label>
                <input class="form-input" id="username" name="username" value="{{ old('username', $client->username) }}" required autocomplete="off">
                @error('username')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="form-label" for="password">Kata sandi {{ $client->exists ? '(opsional)' : '' }}</label>
                <input class="form-input" id="password" type="password" name="password" {{ $client->exists ? '' : 'required' }} autocomplete="new-password">
                @error('password')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="form-label" for="password_confirmation">Konfirmasi kata sandi</label>
                <input class="form-input" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password">
            </div>

            <div class="sm:col-span-2">
                <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-ocean-200 hover:bg-ocean-50 focus-within:border-ocean-600 focus-within:ring-2 focus-within:ring-ocean-500 focus-within:ring-offset-2">
                    <input type="checkbox" name="is_active" value="1" class="size-4 cursor-pointer rounded border-slate-300 text-ocean-600 focus:ring-ocean-500" @checked(old('is_active', $client->exists ? $client->is_active : true))>
                    <span>
                        <span class="block text-sm font-semibold text-marine-950">Klien aktif</span>
                        <span class="text-xs text-slate-500">Kredensial dapat digunakan untuk meminta token.</span>
                    </span>
                </label>
            </div>
        </div>

        <div class="mt-8 flex flex-wrap justify-end gap-3">
            <a href="{{ route('admin.api-clients.index') }}" class="btn-secondary min-h-11 cursor-pointer px-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Batal</a>
            <button type="submit" class="btn-primary min-h-11 cursor-pointer px-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Simpan klien</button>
        </div>
    </form>
</div>
@endsection
