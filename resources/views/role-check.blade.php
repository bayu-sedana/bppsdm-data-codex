@extends('layouts.app')
@section('title', $area)
@section('page-title', 'Area '.$area)
@section('content')
<div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
    <p class="text-sm font-bold uppercase tracking-widest text-ocean-700">Akses terverifikasi</p>
    <h2 class="mt-2 text-2xl font-bold">Area {{ $area }}</h2>
    <p class="mt-3 text-slate-500">Middleware RBAC mengizinkan akun Anda mengakses area ini.</p>
</div>
@endsection
