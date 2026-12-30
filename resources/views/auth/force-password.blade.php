@extends('layouts.app')
@section('title', 'Ganti Password Awal')
@section('content')
    <div class="mx-auto max-w-md py-4">
        <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
            <div class="bg-[#0B5D2E] px-6 py-8 text-center text-white">
                <img src="{{ asset('images/logo-rapma.webp') . '?v=2' }}" width="64" height="64" alt="Logo Rapma FM"
                    class="mx-auto h-16 w-16 rounded-full object-cover shadow-sm">
                <h1 class="mt-4 text-2xl font-extrabold tracking-tight">Ganti Password Awal</h1>
                <p class="mt-1 text-sm text-emerald-50/90">Akun Anda dibuat oleh admin. Demi keamanan, buat password baru sebelum melanjutkan.</p>
            </div>

            <form method="POST" action="{{ route('password.force.update') }}" class="space-y-4 p-6 sm:p-7">
                @csrf

                <div>
                    <label for="password_lama" class="block text-sm font-semibold text-[#141816]">Password awal</label>
                    <input id="password_lama" name="password_lama" type="password" required autocomplete="current-password"
                        placeholder="Masukkan password dari admin"
                        class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                    @error('password_lama')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-[#141816]">Password baru</label>
                    <input id="password" name="password" type="password" required minlength="10" autocomplete="new-password"
                        placeholder="Minimal 10 karakter, huruf besar-kecil, angka, simbol"
                        class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                    @error('password')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-[#141816]">Konfirmasi password baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="10" autocomplete="new-password"
                        placeholder="Ulangi password baru"
                        class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                </div>

                <x-button type="submit" variant="brand" size="lg" class="w-full">Simpan Password Baru</x-button>
            </form>
        </div>
    </div>
@endsection
