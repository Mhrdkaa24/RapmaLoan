@extends('layouts.app')
@section('title', 'Daftar')
@section('content')
    <form method="POST" action="{{ route('daftar') }}" class="mx-auto max-w-md space-y-3 rounded-xl bg-white p-6 shadow">
        @csrf
        <input type="hidden" name="lanjut" value="{{ request('lanjut') }}">
        <h1 class="text-2xl font-bold">Daftar</h1>
        <p class="text-sm text-slate-500">Halaman sementara untuk tes.</p>
        <input name="nama" value="{{ old('nama') }}" placeholder="Nama" required class="w-full rounded-lg border p-2">
        <input name="email" type="email" value="{{ old('email') }}" placeholder="Email" required class="w-full rounded-lg border p-2">
        <input name="wa" type="tel" value="{{ old('wa') }}" placeholder="Nomor WA" required class="w-full rounded-lg border p-2">
        <button class="w-full rounded-lg bg-slate-900 py-3 text-white">Daftar</button>
    </form>
@endsection
