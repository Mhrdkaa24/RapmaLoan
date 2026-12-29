@extends('layouts.app')
@section('title', 'Profil Saya')
@section('content')
    <div class="mx-auto max-w-3xl space-y-6 py-2">
        <section class="overflow-hidden rounded-2xl bg-white shadow">
            <div class="flex flex-col justify-between gap-4 bg-slate-900 px-6 py-6 text-white sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold">{{ $user->name }}</h1>
                    <p class="mt-1 text-sm text-slate-300">{{ $user->email }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="rounded-full bg-amber-400/20 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-amber-300">
                        {{ $user->role }}
                    </span>
                    <div class="rounded-xl bg-slate-800 px-4 py-2 text-center">
                        <p class="text-lg font-bold leading-none">{{ $user->loans_count }}</p>
                        <p class="mt-1 text-xs text-slate-300">Peminjaman</p>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid gap-6 md:grid-cols-2">
            <section class="rounded-2xl bg-white p-6 shadow">
                <h2 class="text-lg font-bold text-slate-900">Data Profil</h2>
                <p class="mt-1 text-xs text-slate-500">Perbarui nama, email, dan nomor WhatsApp akun Anda.</p>

                <form method="POST" action="{{ route('profil.update') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="block text-sm font-medium text-slate-700">Nama lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name"
                            class="mt-1 w-full rounded-lg border {{ $errors->has('name') ? 'border-red-500 bg-red-50/40' : 'border-slate-300' }} px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                        @error('name')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email"
                            class="mt-1 w-full rounded-lg border {{ $errors->has('email') ? 'border-red-500 bg-red-50/40' : 'border-slate-300' }} px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                        @error('email')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="no_hp" class="block text-sm font-medium text-slate-700">Nomor WhatsApp</label>
                        <input id="no_hp" name="no_hp" type="tel" value="{{ old('no_hp', $user->no_hp) }}" autocomplete="tel"
                            inputmode="tel" placeholder="08xxxxxxxxxx"
                            class="mt-1 w-full rounded-lg border {{ $errors->has('no_hp') ? 'border-red-500 bg-red-50/40' : 'border-slate-300' }} px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                        @error('no_hp')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                        class="w-full cursor-pointer rounded-lg bg-amber-400 py-2.5 text-sm font-semibold text-slate-900 transition hover:bg-amber-300">
                        Simpan Perubahan
                    </button>
                </form>
            </section>

            <section class="rounded-2xl bg-white p-6 shadow">
                <h2 class="text-lg font-bold text-slate-900">Ganti Password</h2>
                <p class="mt-1 text-xs text-slate-500">Masukkan password lama untuk mengatur password baru.</p>

                <form method="POST" action="{{ route('profil.update') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="password_lama" class="block text-sm font-medium text-slate-700">Password lama</label>
                        <div class="relative mt-1">
                            <input id="password_lama" name="password_lama" type="password" required autocomplete="current-password"
                                placeholder="Masukkan password lama"
                                class="w-full rounded-lg border {{ $errors->has('password_lama') ? 'border-red-500 bg-red-50/40' : 'border-slate-300' }} py-2 pl-3 pr-24 text-sm focus:border-slate-900 focus:outline-none">
                            <button type="button" data-toggle-password="password_lama" aria-pressed="false"
                                class="absolute inset-y-0 right-0 cursor-pointer px-3 text-xs font-semibold text-slate-600 hover:text-slate-900">
                                Lihat
                            </button>
                        </div>
                        @error('password_lama')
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
                        class="w-full cursor-pointer rounded-lg bg-slate-900 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                        Perbarui Password
                    </button>
                </form>
            </section>
        </div>
    </div>
@endsection
