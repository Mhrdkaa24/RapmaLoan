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

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                        placeholder="nama@email.com"
                        class="mt-1 w-full rounded-lg border {{ $errors->has('email') ? 'border-red-500 bg-red-50/40' : 'border-slate-300' }} px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <label for="password" class="text-sm font-medium text-slate-700">Password</label>
                        <a href="{{ route('password.request') }}"
                            class="text-xs font-semibold text-slate-700 underline hover:text-slate-900">Lupa password?</a>
                    </div>
                    <div class="relative mt-1">
                        <input id="password" name="password" type="password" required autocomplete="current-password"
                            placeholder="Masukkan password"
                            class="w-full rounded-lg border {{ $errors->has('password') ? 'border-red-500 bg-red-50/40' : 'border-slate-300' }} py-2 pl-3 pr-24 text-sm focus:border-slate-900 focus:outline-none">
                        <button type="button" data-toggle-password="password" aria-pressed="false"
                            class="absolute inset-y-0 right-0 cursor-pointer px-3 text-xs font-semibold text-slate-600 hover:text-slate-900">
                            Lihat
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="ingat" value="1" @checked(old('ingat'))
                        class="h-4 w-4 rounded border-slate-300 accent-slate-900">
                    Ingat saya
                </label>

                <button type="submit"
                    class="w-full cursor-pointer rounded-lg bg-amber-400 py-2.5 text-sm font-semibold text-slate-900 transition hover:bg-amber-300">
                    Masuk
                </button>

                <p class="text-center text-sm text-slate-500">
                    Belum punya akun?
                    <a href="{{ route('daftar', $lanjut ? ['lanjut' => $lanjut] : []) }}"
                        class="font-semibold text-slate-900 underline hover:text-slate-700">Daftar sekarang</a>
                </p>
            </form>
        </div>
    </div>
@endsection
