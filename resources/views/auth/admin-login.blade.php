@extends('layouts.app')
@section('title', 'Masuk Admin')
@section('content')
    <div class="mx-auto max-w-md py-4">
        <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
            <div class="bg-[#141816] px-6 py-8 text-center text-white">
                <img src="{{ asset('images/logo-rapma.webp') . '?v=2' }}" width="64" height="64" alt="Logo Rapma FM"
                    decoding="async" fetchpriority="high" class="mx-auto h-16 w-16 rounded-full object-cover shadow-sm">
                <span class="mt-4 inline-block rounded-full bg-[#DDF08A] px-3 py-1 text-xs font-bold uppercase tracking-wider text-[#141816]">
                    Area Terbatas
                </span>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight">Login Admin</h1>
                <p class="mt-1 text-sm text-slate-300">Masuk ke Panel Admin Rapma FM (khusus admin &amp; developer).</p>
            </div>

            <form method="POST" action="{{ route('admin.masuk') }}" class="space-y-4 p-6 sm:p-7">
                @csrf

                <x-input name="email" type="email" label="Email Admin" required autofocus autocomplete="email"
                    placeholder="admin@rapma.test" />

                <div>
                    <div class="flex items-center justify-between">
                        <label for="password" class="text-sm font-semibold text-[#141816]">Password</label>
                        <a href="{{ route('password.request') }}"
                            class="text-xs font-semibold text-[#0B5D2E] underline hover:text-[#0E8A45]">Lupa password?</a>
                    </div>
                    <div class="relative mt-1.5">
                        <input id="password" name="password" type="password" required autocomplete="current-password"
                            placeholder="Masukkan password"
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

                <label class="flex items-center gap-2.5 text-sm text-slate-600">
                    <input type="checkbox" name="ingat" value="1" @checked(old('ingat'))
                        class="h-4 w-4 rounded border-slate-300 accent-[#0B5D2E]">
                    Ingat saya
                </label>

                <x-button type="submit" variant="primary" size="lg" class="w-full">
                    Masuk ke Panel Admin
                </x-button>

                <p class="pt-1 text-center text-xs text-slate-500">
                    Bukan admin?
                    <a href="{{ route('masuk') }}" class="font-semibold text-[#0B5D2E] underline hover:text-[#0E8A45]">
                        Masuk sebagai peminjam
                    </a>
                </p>
            </form>
        </div>
    </div>
@endsection
