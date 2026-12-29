@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
    <div class="space-y-10">
        <section class="relative overflow-hidden rounded-3xl bg-[#0B5D2E] px-6 py-10 text-white shadow-sm sm:px-10 sm:py-14">
            <div class="max-w-2xl space-y-5">
                <span class="inline-flex items-center rounded-full bg-[#DDF08A] px-3.5 py-1 text-xs font-bold text-[#141816]">
                    Rapma UMS 107.5 FM
                </span>
                <h1 class="text-left text-3xl font-extrabold leading-tight tracking-tight sm:text-5xl">
                    Mau pinjam alat apa hari ini?
                </h1>
                <p class="text-left text-sm leading-relaxed text-emerald-50/90 sm:text-base">
                    Cek ketersediaan perlengkapan siaran dan dokumentasi Rapma FM, daftar akun, lalu ajukan peminjaman langsung ke admin.
                </p>
                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <x-button :href="route('katalog')" variant="accent" size="lg">
                        Lihat Katalog
                    </x-button>
                    @guest
                        <x-button :href="route('masuk')" variant="outline" size="lg" class="!border-white/30 !bg-white/10 !text-white hover:!bg-white/20">
                            Masuk
                        </x-button>
                    @else
                        <x-button :href="route('profil.show')" variant="outline" size="lg" class="!border-white/30 !bg-white/10 !text-white hover:!bg-white/20">
                            Profil Saya
                        </x-button>
                    @endguest
                </div>
            </div>
        </section>

        <section aria-labelledby="langkah-heading" class="space-y-4">
            <h2 id="langkah-heading" class="text-left text-xl font-extrabold tracking-tight text-[#141816] sm:text-2xl">
                Cara peminjaman
            </h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-[#DDF08A] text-sm font-extrabold text-[#141816]">
                        1
                    </span>
                    <h3 class="mt-4 text-base font-bold text-[#141816]">Pilih</h3>
                    <p class="mt-1 text-sm text-slate-600">Cari alat yang dibutuhkan di katalog dan cek stoknya.</p>
                </div>
                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-[#DDF08A] text-sm font-extrabold text-[#141816]">
                        2
                    </span>
                    <h3 class="mt-4 text-base font-bold text-[#141816]">Daftar</h3>
                    <p class="mt-1 text-sm text-slate-600">Masuk atau buat akun peminjam dengan nomor WhatsApp aktif.</p>
                </div>
                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-[#FACC15] text-sm font-extrabold text-[#141816]">
                        3
                    </span>
                    <h3 class="mt-4 text-base font-bold text-[#141816]">Pinjam</h3>
                    <p class="mt-1 text-sm text-slate-600">Isi tanggal serta keperluan, lalu kirim pengajuan ke admin.</p>
                </div>
            </div>
        </section>

        <section aria-labelledby="populer-heading" class="space-y-4">
            <div class="flex items-center justify-between gap-4">
                <h2 id="populer-heading" class="text-left text-xl font-extrabold tracking-tight text-[#141816] sm:text-2xl">
                    Alat populer
                </h2>
                <a href="{{ route('katalog') }}"
                    class="text-sm font-semibold text-[#0B5D2E] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E]">
                    Lihat semua &rarr;
                </a>
            </div>

            @if (count($alat) > 0)
                <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
                    @foreach ($alat as $a)
                        <x-item-card :item="$a" />
                    @endforeach
                </div>
            @else
                <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-[#141816]">Belum ada alat yang ditampilkan.</p>
                    <p class="mt-1 text-xs text-slate-500">Admin dapat menambahkan daftar alat melalui Panel Admin.</p>
                </div>
            @endif
        </section>
    </div>
@endsection
