@extends('layouts.app')
@section('title', 'Form Peminjaman')
@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-500">
            <a href="{{ route('katalog') }}" class="hover:text-[#0B5D2E]">Katalog</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('detail', $a->id) }}" class="hover:text-[#0B5D2E]">{{ $a->nama_barang }}</a>
            <span aria-hidden="true">/</span>
            <span class="font-semibold text-[#141816]">Ajukan Peminjaman</span>
        </nav>

        <section class="flex items-center gap-4 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-gradient-to-br from-[#EAF6EC] via-[#F4FAF0] to-[#FDFBE7]">
                @if (! empty($a->gambar))
                    <img src="{{ asset('storage/' . $a->gambar) }}" alt="{{ $a->nama_barang }}"
                        decoding="async" class="h-full w-full object-cover">
                @else
                    <svg class="h-8 w-8 text-[#0B5D2E]/80" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z" />
                        <path d="M19 10v2a7 7 0 0 1-14 0v-2" />
                        <line x1="12" x2="12" y1="19" y2="22" />
                        <line x1="8" x2="16" y1="22" y2="22" />
                    </svg>
                @endif
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold text-[#0B5D2E]">{{ $a->category?->nama_kategori ?? 'Alat Rapma FM' }}</p>
                <h1 class="truncate text-lg font-extrabold text-[#141816] sm:text-xl">{{ $a->nama_barang }}</h1>
                <p class="mt-0.5 text-xs text-slate-500">
                    {{ $a->kode_barang }} &middot; Tersedia {{ $a->stok_tersedia }} unit
                </p>
            </div>
            <x-status-badge :stok="$a->stok_tersedia" class="hidden sm:inline-flex" />
        </section>

        <form method="POST" action="{{ route('pinjam.kirim', $a->id) }}"
            class="space-y-5 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-8">
            @csrf

            <div>
                <h2 class="text-left text-xl font-extrabold text-[#141816]">Detail Peminjaman</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Lengkapi tanggal dan keperluan. Setelah dikirim, pengajuan tersimpan dan diteruskan ke WhatsApp admin.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="mulai" type="date" label="Tanggal pinjam" :min="date('Y-m-d')" required />
                <x-input name="selesai" type="date" label="Tanggal kembali" :min="date('Y-m-d')" required />
            </div>

            <x-input name="jumlah" type="number" label="Jumlah pinjam" min="1" :max="$a->stok_tersedia" :value="1"
                :hint="'Maksimal ' . $a->stok_tersedia . ' unit tersedia'" required />

            <x-input name="keperluan" type="textarea" label="Keperluan peminjaman" rows="3" maxlength="500"
                placeholder="Contoh: Liputan acara kampus di Auditorium..." required />

            <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:items-center sm:justify-between">
                <x-button :href="route('detail', $a->id)" variant="outline" size="lg" class="w-full sm:w-auto">
                    Batal
                </x-button>
                <x-button type="submit" variant="brand" size="lg" class="w-full sm:w-auto">
                    Ajukan Peminjaman
                </x-button>
            </div>
        </form>
    </div>
@endsection
