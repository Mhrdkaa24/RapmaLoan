@extends('layouts.app')
@section('title', 'Akun Saya')
@section('content')
    @include('panel.partials.nav', [
        'title' => 'Akun Saya',
    ])

    <div class="mx-auto max-w-4xl space-y-6">
        <section class="overflow-hidden rounded-3xl bg-[#0B5D2E] p-6 text-white shadow-sm sm:p-8">
            <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                <div class="space-y-1">
                    <span class="inline-block rounded-full bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-emerald-50">
                        {{ $user->role }}
                    </span>
                    <h1 class="pt-1 text-left text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $user->name }}</h1>
                    <p class="text-sm text-emerald-50/90">{{ $user->email }}</p>
                </div>
                <div class="rounded-2xl bg-[#DDF08A] px-5 py-3 text-center text-[#141816]">
                    <p class="text-xs font-semibold">Akun Pengelola</p>
                    <p class="mt-1 text-xs text-[#141816]/80">Panel Admin Rapma FM</p>
                </div>
            </div>
        </section>

        <div class="grid gap-6 md:grid-cols-2">
            <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-7">
                <h2 class="text-left text-lg font-extrabold text-[#141816]">Data Akun</h2>
                <p class="mt-1 text-xs text-slate-500">Perbarui nama, email, dan nomor WhatsApp akun Anda.</p>

                <form method="POST" action="{{ route('panel.akun.update') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <x-input name="name" label="Nama lengkap" :value="$user->name" required autocomplete="name" />

                    <x-input name="email" type="email" label="Email" :value="$user->email" required autocomplete="email" />

                    <x-input name="no_hp" type="tel" label="Nomor WhatsApp" :value="$user->no_hp" autocomplete="tel"
                        inputmode="tel" placeholder="08xxxxxxxxxx" />

                    <x-button type="submit" variant="brand" size="lg" class="w-full">
                        Simpan Perubahan
                    </x-button>
                </form>
            </section>

            <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-7">
                <h2 class="text-left text-lg font-extrabold text-[#141816]">Ganti Password</h2>
                <p class="mt-1 text-xs text-slate-500">Masukkan password lama untuk mengatur password baru.</p>

                <form method="POST" action="{{ route('panel.akun.update') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="password_lama" class="block text-sm font-semibold text-[#141816]">Password lama</label>
                        <div class="relative mt-1.5">
                            <input id="password_lama" name="password_lama" type="password" required autocomplete="current-password"
                                placeholder="Masukkan password lama"
                                class="w-full rounded-2xl border {{ $errors->has('password_lama') ? 'border-red-500 bg-red-50/40 focus:border-red-600 focus:ring-red-200' : 'border-slate-200 bg-white focus:border-[#0B5D2E] focus:ring-[#0B5D2E]/15' }} py-3 pl-4 pr-24 text-sm text-[#141816] placeholder:text-slate-400 transition focus:outline-none focus:ring-4">
                            <button type="button" data-toggle-password="password_lama" aria-pressed="false"
                                class="absolute inset-y-0 right-0 cursor-pointer px-4 text-xs font-semibold text-slate-600 hover:text-[#141816]">
                                Lihat
                            </button>
                        </div>
                        @error('password_lama')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-semibold text-[#141816]">Password baru</label>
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
                        <label for="password_confirmation" class="block text-sm font-semibold text-[#141816]">Konfirmasi password baru</label>
                        <div class="relative mt-1.5">
                            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="10"
                                autocomplete="new-password" placeholder="Ulangi password baru"
                                class="w-full rounded-2xl border border-slate-200 bg-white py-3 pl-4 pr-24 text-sm text-[#141816] placeholder:text-slate-400 transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                            <button type="button" data-toggle-password="password_confirmation" aria-pressed="false"
                                class="absolute inset-y-0 right-0 cursor-pointer px-4 text-xs font-semibold text-slate-600 hover:text-[#141816]">
                                Lihat
                            </button>
                        </div>
                    </div>

                    <x-button type="submit" variant="primary" size="lg" class="w-full">
                        Perbarui Password
                    </x-button>
                </form>
            </section>
        </div>

        <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-7">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                <div>
                    <h2 class="text-left text-lg font-extrabold text-[#141816]">Keamanan Akun</h2>
                    <p class="mt-1 text-xs text-slate-500">Kelola sesi/perangkat yang aktif dan keamanan akun Anda.</p>
                </div>
            </div>
            <div class="mt-5 flex flex-wrap gap-2">
                <x-button :href="route('keamanan.sesi.index')" variant="primary" size="sm">Sesi &amp; Perangkat</x-button>
            </div>
            <dl class="mt-5 grid gap-3 rounded-2xl bg-[#F7FAF7] p-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Terakhir Login</dt>
                    <dd class="mt-0.5 font-semibold text-[#141816]">{{ $user->last_login_at?->format('d M Y H:i') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">IP Login Terakhir</dt>
                    <dd class="mt-0.5 font-semibold text-[#141816]">{{ $user->last_login_ip ?: '-' }}</dd>
                </div>
            </dl>

            <form method="POST" action="{{ route('profil.nonaktifkan') }}" class="mt-6 space-y-3 rounded-2xl border border-red-100 bg-red-50/50 p-4"
                onsubmit="return confirm('Nonaktifkan akun Anda? Anda akan keluar dan tidak dapat login sampai admin mengaktifkan kembali.');">
                @csrf
                <div>
                    <h3 class="text-sm font-bold text-red-800">Nonaktifkan Akun</h3>
                    <p class="mt-1 text-xs text-red-700/80">Akun tidak dapat dipakai login sampai diaktifkan kembali oleh admin lain. Masukkan password untuk konfirmasi.</p>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <input name="password" type="password" required autocomplete="current-password" placeholder="Password saat ini"
                        class="flex-1 rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-4 focus:ring-red-200">
                    <x-button type="submit" variant="outline" size="md" class="border-red-300 text-red-700">Nonaktifkan Akun</x-button>
                </div>
            </form>
        </section>
    </div>
@endsection
