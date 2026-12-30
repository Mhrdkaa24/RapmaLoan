@extends('layouts.app')
@section('title', 'Profil Saya')
@section('content')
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

                <div class="flex items-center gap-3">
                    <div class="rounded-2xl bg-[#DDF08A] px-5 py-3 text-center text-[#141816]">
                        <p class="text-2xl font-extrabold leading-none">{{ $user->loans_count }}</p>
                        <p class="mt-1 text-xs font-semibold">Total Peminjaman</p>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid gap-6 md:grid-cols-2">
            <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-7">
                <h2 class="text-left text-lg font-extrabold text-[#141816]">Data Profil</h2>
                <p class="mt-1 text-xs text-slate-500">Perbarui nama, email, dan nomor WhatsApp akun Anda.</p>

                <form method="POST" action="{{ route('profil.update') }}" class="mt-5 space-y-4">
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

                <form method="POST" action="{{ route('profil.update') }}" class="mt-5 space-y-4">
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
                    <p class="mt-1 text-xs text-slate-500">Kelola verifikasi email dan sesi/perangkat yang aktif.</p>
                </div>
            </div>
            <div class="mt-5 flex flex-wrap gap-2">
                <x-button :href="route('keamanan.sesi.index')" variant="primary" size="sm">Sesi &amp; Perangkat</x-button>
                @if (! $user->hasVerifiedEmail())
                    <x-button :href="route('verification.notice')" variant="accent" size="sm">Verifikasi Email</x-button>
                @endif
            </div>

            <form method="POST" action="{{ route('profil.nonaktifkan') }}" class="mt-6 space-y-3 rounded-2xl border border-red-100 bg-red-50/50 p-4"
                onsubmit="return confirm('Nonaktifkan akun Anda? Anda akan keluar dan tidak dapat login sampai admin mengaktifkan kembali.');">
                @csrf
                <div>
                    <h3 class="text-sm font-bold text-red-800">Nonaktifkan Akun</h3>
                    <p class="mt-1 text-xs text-red-700/80">Akun tidak dapat dipakai login sampai diaktifkan kembali oleh admin. Masukkan password untuk konfirmasi.</p>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <input name="password" type="password" required autocomplete="current-password" placeholder="Password saat ini"
                        class="flex-1 rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-4 focus:ring-red-200">
                    <x-button type="submit" variant="outline" size="md" class="border-red-300 text-red-700">Nonaktifkan Akun</x-button>
                </div>
            </form>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-left text-lg font-extrabold text-[#141816] sm:text-xl">Riwayat Peminjaman</h2>
                <p class="mt-1 text-xs text-slate-500">Status pengajuan dan barang yang Anda pinjam.</p>
            </div>

            @php($overdueLoans = $user->loans->filter(fn ($loan) => $loan->isOverdue()))
            @if ($overdueLoans->isNotEmpty())
                <div role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <p class="font-semibold">Pengingat pengembalian</p>
                    <p class="mt-1">
                        Anda memiliki {{ $overdueLoans->count() }} peminjaman yang melewati tanggal kembali.
                        Segera kembalikan alat dan hubungi admin Rapma FM.
                    </p>
                </div>
            @endif

            @if ($user->loans->isNotEmpty())
                <div class="space-y-4">
                    @foreach ($user->loans as $loan)
                        <article class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold text-slate-500">Pengajuan #{{ $loan->id }}</p>
                                    <p class="mt-1 text-sm font-bold text-[#141816]">
                                        {{ $loan->tanggal_pinjam?->format('d M Y') ?? '-' }}
                                        &rarr;
                                        {{ $loan->tanggal_kembali_rencana?->format('d M Y') ?? '-' }}
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($loan->isOverdue())
                                        <x-status-badge type="overdue" :value="$loan->overdueDays()" />
                                    @endif
                                    <x-status-badge type="loan" :value="$loan->status" />
                                </div>
                            </div>

                            <ul class="mt-3 flex flex-wrap gap-2">
                                @forelse ($loan->details as $detail)
                                    <li class="rounded-full bg-[#F1F8F2] px-3 py-1 text-xs font-semibold text-[#0B5D2E]">
                                        {{ $detail->item?->nama_barang ?? 'Barang dihapus' }} &times;{{ $detail->jumlah_pinjam }}
                                    </li>
                                @empty
                                    <li class="text-xs text-slate-400">Tidak ada detail barang.</li>
                                @endforelse
                            </ul>

                            <p class="mt-3 text-sm text-slate-600">
                                <span class="font-semibold text-slate-500">Keperluan:</span> {{ $loan->keperluan }}
                            </p>

                            @if ($loan->catatan_admin)
                                <p class="mt-2 rounded-2xl bg-[#F7FAF7] px-4 py-3 text-sm text-slate-600">
                                    <span class="font-semibold text-[#141816]">Catatan admin:</span> {{ $loan->catatan_admin }}
                                </p>
                            @endif

                            <div class="mt-4 flex justify-end">
                                <x-button :href="route('profil.peminjaman.show', $loan->id)" variant="outline" size="sm">
                                    Lihat detail
                                </x-button>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-[#141816]">Belum ada riwayat peminjaman.</p>
                    <p class="mt-1 text-xs text-slate-500">Ajukan peminjaman dari katalog untuk melihat riwayatnya di sini.</p>
                </div>
            @endif
        </section>
    </div>
@endsection
