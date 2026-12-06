@extends('layouts.app')
@section('title', $user->exists ? 'Ubah Pengguna' : 'Tambah Pengguna')
@section('page-title', $user->exists ? 'Ubah Pengguna' : 'Tambah Pengguna')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="mb-6"><a href="{{ route('admin.users.index') }}" class="text-sm font-semibold text-teal-700 hover:underline">Kembali ke daftar</a><h2 class="mt-3 text-2xl font-bold">{{ $user->exists ? 'Perbarui akun pengguna' : 'Buat akun pengguna' }}</h2></div>
    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        @csrf @if($user->exists) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="form-label" for="name">Nama lengkap</label><input class="form-input" id="name" name="name" value="{{ old('name', $user->name) }}" required>@error('name')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-2"><label class="form-label" for="email">Email</label><input class="form-input" id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>@error('email')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label class="form-label" for="role">Role</label><select class="form-input" id="role" name="role" required>@foreach(['admin' => 'Admin', 'pusat' => 'Pusat', 'viewer' => 'Viewer'] as $value => $label)<option value="{{ $value }}" @selected(old('role', $user->role ?: 'pusat') === $value)>{{ $label }}</option>@endforeach</select>@error('role')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div id="satker-field"><label class="form-label" for="satker_id">Satker</label><select class="form-input" id="satker_id" name="satker_id"><option value="">Pilih satker</option>@foreach($satkers as $satker)<option value="{{ $satker->id }}" @selected((string) old('satker_id', $user->satker_id) === (string) $satker->id)>{{ $satker->kode }} — {{ $satker->nama }}</option>@endforeach</select>@error('satker_id')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label class="form-label" for="password">Kata sandi {{ $user->exists ? '(opsional)' : '' }}</label><input class="form-input" id="password" type="password" name="password" {{ $user->exists ? '' : 'required' }} autocomplete="new-password">@error('password')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label class="form-label" for="password_confirmation">Konfirmasi kata sandi</label><input class="form-input" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password"></div>
            <div class="sm:col-span-2"><label class="flex items-center gap-3 rounded-xl border border-slate-200 p-4"><input type="checkbox" name="is_active" value="1" class="size-4 rounded border-slate-300 text-teal-600" @checked(old('is_active', $user->exists ? $user->is_active : true))><span><span class="block text-sm font-semibold">Akun aktif</span><span class="text-xs text-slate-500">Pengguna dapat masuk ke aplikasi.</span></span></label>@error('is_active')<p class="form-error">{{ $message }}</p>@enderror</div>
        </div>
        <div class="mt-8 flex justify-end gap-3"><a href="{{ route('admin.users.index') }}" class="btn-secondary">Batal</a><button class="btn-primary">Simpan pengguna</button></div>
    </form>
</div>
<script>const role = document.getElementById('role'); const satkerField = document.getElementById('satker-field'); const syncSatker = () => satkerField.classList.toggle('hidden', role.value !== 'pusat'); role.addEventListener('change', syncSatker); syncSatker();</script>
@endsection
