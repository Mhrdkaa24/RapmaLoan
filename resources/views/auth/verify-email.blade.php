@extends('layouts.app')
@section('title', 'Verifikasi Email')
@section('content')
    <div class="mx-auto max-w-lg py-4">
        <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
            <div class="bg-[#0B5D2E] px-6 py-8 text-center text-white">
                <img src="{{ asset('images/logo-rapma.webp') . '?v=2' }}" width="64" height="64" alt="Logo Rapma FM"
                    class="mx-auto h-16 w-16 rounded-full object-cover shadow-sm">
                <h1 class="mt-4 text-2xl font-extrabold tracking-tight">Verifikasi Email</h1>
                <p class="mt-1 text-sm text-emerald-50/90">Verifikasi email untuk mengamankan akun Rapma FM Anda.</p>
            </div>

            <div class="space-y-4 p-6 text-sm text-slate-600 sm:p-7">
                <p>
                    Kami telah mengirim tautan verifikasi ke
                    <strong class="break-all text-[#141816]">{{ $user->email }}</strong>.
                    Buka tautan tersebut untuk memverifikasi alamat email akun Anda. Verifikasi bersifat opsional dan tidak menghalangi Anda untuk mengajukan peminjaman.
                </p>
                <div class="rounded-2xl bg-[#F7FAF7] px-4 py-3 text-xs text-slate-600">
                    <p class="font-semibold text-[#141816]">Tidak menerima email?</p>
                    <ul class="mt-1 list-disc space-y-1 pl-5">
                        <li>Periksa folder spam atau promotions.</li>
                        <li>Pastikan alamat email di profil sudah benar.</li>
                        <li>Klik tombol di bawah untuk mengirim ulang tautan verifikasi.</li>
                    </ul>
                    <p class="mt-2">Mode pengembangan lokal: tautan verifikasi juga tercatat di <code>storage/logs/laravel.log</code>.</p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <form method="POST" action="{{ route('verification.send') }}">
                        @csrf
                        <x-button type="submit" variant="brand" size="lg">Kirim Ulang Email Verifikasi</x-button>
                    </form>
                    <x-button :href="route('profil.show')" variant="outline" size="lg">Buka Profil</x-button>
                </div>
            </div>
        </div>
    </div>
@endsection
