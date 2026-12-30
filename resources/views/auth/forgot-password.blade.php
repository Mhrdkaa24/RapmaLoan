@extends('layouts.app')
@section('title', 'Lupa Password')
@section('content')
    <div class="mx-auto max-w-md py-4">
        <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
            <div class="bg-[#0B5D2E] px-6 py-8 text-center text-white">
                <img src="{{ asset('images/logo-rapma.webp') . '?v=2' }}" width="64" height="64" alt="Logo Rapma FM"
                    decoding="async" fetchpriority="high" class="mx-auto h-16 w-16 rounded-full object-cover shadow-sm">
                <h1 class="mt-4 text-2xl font-extrabold tracking-tight">Lupa Password</h1>
                <p class="mt-1 text-sm text-emerald-50/90">Masukkan email akun Anda untuk menerima link pengaturan ulang password.</p>
            </div>

            <form method="POST" action="{{ route('password.email') }}" class="space-y-4 p-6 sm:p-7">
                @csrf

                <x-input name="email" type="email" label="Email" required autofocus autocomplete="email"
                    placeholder="nama@email.com" />

                <x-button type="submit" variant="brand" size="lg" class="w-full">
                    Kirim Link Reset
                </x-button>

                <p class="pt-1 text-center text-sm text-slate-600">
                    Ingat password?
                    <a href="{{ route('masuk') }}"
                        class="font-semibold text-[#0B5D2E] underline hover:text-[#0E8A45]">Masuk</a>
                </p>
            </form>
        </div>
    </div>
@endsection
