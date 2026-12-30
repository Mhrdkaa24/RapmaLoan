@extends('layouts.app')
@section('title', 'Daftar')
@section('content')
    @php($lanjut = old('lanjut', request('lanjut')))
    <div class="mx-auto max-w-md py-4">
        <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
            <div class="bg-[#0B5D2E] px-6 py-8 text-center text-white">
                <img src="{{ asset('images/logo-rapma.webp') . '?v=2' }}" width="64" height="64" alt="Logo Rapma FM"
                    decoding="async" fetchpriority="high" class="mx-auto h-16 w-16 rounded-full object-cover shadow-sm">
                <h1 class="mt-4 text-2xl font-extrabold tracking-tight">Daftar</h1>
                <p class="mt-1 text-sm text-emerald-50/90">Buat akun peminjam untuk mulai meminjam alat Rapma FM.</p>
            </div>

            <form method="POST" action="{{ route('daftar') }}" class="space-y-4 p-6 sm:p-7">
                @csrf
                <input type="hidden" name="lanjut" value="{{ $lanjut }}">

                <x-input name="name" label="Nama lengkap" required autofocus autocomplete="name"
                    placeholder="Nama lengkap" />

                <x-input name="email" type="email" label="Email" required autocomplete="email"
                    placeholder="nama@email.com" />

                <x-input name="no_hp" type="tel" label="Nomor WhatsApp" required autocomplete="tel" inputmode="tel"
                    placeholder="08xxxxxxxxxx" />

                <div>
                    <label for="password" class="block text-sm font-semibold text-[#141816]">Password</label>
                    <div class="relative mt-1.5">
                        <input id="password" name="password" type="password" required minlength="10" autocomplete="new-password"
                            placeholder="Minimal 10 karakter, huruf besar-kecil, angka, simbol"
                            class="w-full rounded-2xl border {{ $errors->has('password') ? 'border-red-500 bg-red-50/40 focus:border-red-600 focus:ring-red-200' : 'border-slate-200 bg-white focus:border-[#0B5D2E] focus:ring-[#0B5D2E]/15' }} py-3 pl-4 pr-24 text-sm text-[#141816] placeholder:text-slate-400 transition focus:outline-none focus:ring-4">
                        <button type="button" data-toggle-password="password" aria-pressed="false"
                            class="absolute inset-y-0 right-0 cursor-pointer px-4 text-xs font-semibold text-slate-600 hover:text-[#141816]">
                            Lihat
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-[#141816]">Konfirmasi password</label>
                    <div class="relative mt-1.5">
                        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="10"
                            autocomplete="new-password" placeholder="Ulangi password"
                            class="w-full rounded-2xl border border-slate-200 bg-white py-3 pl-4 pr-24 text-sm text-[#141816] placeholder:text-slate-400 transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                        <button type="button" data-toggle-password="password_confirmation" aria-pressed="false"
                            class="absolute inset-y-0 right-0 cursor-pointer px-4 text-xs font-semibold text-slate-600 hover:text-[#141816]">
                            Lihat
                        </button>
                    </div>
                </div>

                <x-button type="submit" variant="brand" size="lg" class="w-full">
                    Daftar
                </x-button>

                <p class="pt-1 text-center text-sm text-slate-600">
                    Sudah punya akun?
                    <a href="{{ route('masuk', $lanjut ? ['lanjut' => $lanjut] : []) }}"
                        class="font-semibold text-[#0B5D2E] underline hover:text-[#0E8A45]">Masuk</a>
                </p>
            </form>
        </div>
    </div>
@endsection
