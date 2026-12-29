@extends('layouts.app')
@section('title', 'Atur Ulang Password')
@section('content')
    <div class="mx-auto max-w-md py-4">
        <div class="overflow-hidden rounded-2xl bg-white shadow">
            <div class="bg-slate-900 px-6 py-8 text-center text-white">
                <div class="text-4xl">🔑</div>
                <h1 class="mt-2 text-2xl font-bold">Atur Ulang Password</h1>
                <p class="mt-1 text-sm text-slate-300">Buat password baru untuk akun Rapma FM Anda.</p>
            </div>
            <form method="POST" action="{{ route('password.update') }}" class="space-y-4 p-6">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email"
                        placeholder="nama@email.com"
                        class="mt-1 w-full rounded-lg border {{ $errors->has('email') ? 'border-red-500 bg-red-50/40' : 'border-slate-300' }} px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700">Password baru</label>
                    <div class="relative mt-1">
                        <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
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

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Konfirmasi password baru</label>
                    <div class="relative mt-1">
                        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8"
                            autocomplete="new-password" placeholder="Ulangi password baru"
                            class="w-full rounded-lg border border-slate-300 py-2 pl-3 pr-24 text-sm focus:border-slate-900 focus:outline-none">
                        <button type="button" data-toggle-password="password_confirmation" aria-pressed="false"
                            class="absolute inset-y-0 right-0 cursor-pointer px-3 text-xs font-semibold text-slate-600 hover:text-slate-900">
                            Lihat
                        </button>
                    </div>
                </div>

                <button type="submit"
                    class="w-full cursor-pointer rounded-lg bg-amber-400 py-2.5 text-sm font-semibold text-slate-900 transition hover:bg-amber-300">
                    Simpan Password Baru
                </button>
                <p class="text-center text-sm text-slate-500">
                    <a href="{{ route('masuk') }}"
                        class="font-semibold text-slate-900 underline hover:text-slate-700">Kembali ke halaman masuk</a>
                </p>
            </form>
        </div>
    </div>
@endsection
