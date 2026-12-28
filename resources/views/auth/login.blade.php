@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
    @php($lanjut = old('lanjut', request('lanjut')))
    <div class="mx-auto max-w-md py-4">
        <div class="overflow-hidden rounded-2xl bg-white shadow">
            <div class="bg-slate-900 px-6 py-8 text-center text-white">
                <div class="text-4xl">📻</div>
                <h1 class="mt-2 text-2xl font-bold">Masuk</h1>
                <p class="mt-1 text-sm text-slate-300">Masuk untuk melanjutkan peminjaman alat Rapma FM.</p>
            </div>
            <form method="POST" action="{{ route('masuk') }}" class="space-y-4 p-6">
                @csrf
                <input type="hidden" name="lanjut" value="{{ $lanjut }}">
                <label class="block text-sm font-medium">
                    Email
                    <input name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                        placeholder="nama@email.com"
                        class="mt-1 w-full rounded-lg border border-slate-300 p-2 focus:border-slate-900 focus:outline-none">
                </label>
                <div>
                    <div class="flex items-center justify-between">
                        <label for="password" class="text-sm font-medium">Password</label>
                        <a href="{{ route('password.request') }}"
                            class="text-sm font-semibold text-slate-900 underline hover:text-slate-700">Lupa password?</a>
                    </div>
                    <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan password"
                        class="mt-1 w-full rounded-lg border border-slate-300 p-2 focus:border-slate-900 focus:outline-none">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="ingat" value="1" @checked(old('ingat'))
                        class="h-4 w-4 rounded border-slate-300 accent-slate-900">
                    Ingat saya
                </label>
                <button type="submit" class="w-full rounded-lg bg-amber-400 py-3 font-semibold text-slate-900 hover:bg-amber-300">
                    Masuk
                </button>
                <p class="text-center text-sm text-slate-500">
                    Belum punya akun?
                    <a href="{{ route('daftar', $lanjut ? ['lanjut' => $lanjut] : []) }}"
                        class="font-semibold text-slate-900 underline hover:text-slate-700">Daftar</a>
                </p>
            </form>
        </div>
    </div>
@endsection
