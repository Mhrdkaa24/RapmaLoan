@extends('layouts.app')
@section('title', 'Detail Alat')
@section('content')
    <div class="space-y-6">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-500">
            @unless (auth()->user()?->isAdmin())
                <a href="{{ route('beranda') }}" class="hover:text-[#0B5D2E]">Beranda</a>
                <span aria-hidden="true">/</span>
            @endunless
            <a href="{{ route('katalog') }}" class="hover:text-[#0B5D2E]">Katalog</a>
            <span aria-hidden="true">/</span>
            <span class="truncate font-semibold text-[#141816]">{{ $a->nama_barang }}</span>
        </nav>

        <div class="grid items-start gap-6 md:grid-cols-2">
            <div class="flex aspect-[4/3] items-center justify-center overflow-hidden rounded-3xl border border-slate-200/80 bg-gradient-to-br from-[#EAF6EC] via-[#F4FAF0] to-[#FDFBE7] shadow-sm">
                @if (! empty($a->gambar))
                    <img src="{{ asset('uploads/' . $a->gambar) }}" alt="{{ $a->nama_barang }}"
                        decoding="async" class="h-full w-full object-cover">
                @else
                    <svg class="h-24 w-24 text-[#0B5D2E]/80" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z" />
                        <path d="M19 10v2a7 7 0 0 1-14 0v-2" />
                        <line x1="12" x2="12" y1="19" y2="22" />
                        <line x1="8" x2="16" y1="22" y2="22" />
                    </svg>
                @endif
            </div>

            <section class="space-y-5 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-8">
                <div class="flex flex-wrap items-center gap-2">
                    @if ($a->category)
                        <span class="rounded-full bg-[#F1F8F2] px-3 py-1 text-xs font-semibold text-[#0B5D2E]">
                            {{ $a->category->nama_kategori }}
                        </span>
                    @endif
                    <x-status-badge :stok="$a->stok_tersedia" />
                    <x-status-badge type="kondisi" :value="$a->kondisi" />
                </div>

                <div>
                    <h1 class="text-left text-2xl font-extrabold tracking-tight text-[#141816] sm:text-3xl">
                        {{ $a->nama_barang }}
                    </h1>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">
                        {{ $a->deskripsi ?: 'Belum ada deskripsi untuk alat ini.' }}
                    </p>
                </div>

                <dl class="grid grid-cols-2 gap-3 rounded-2xl bg-[#F7FAF7] p-4 text-sm">
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Kode Barang</dt>
                        <dd class="mt-0.5 font-semibold text-[#141816]">{{ $a->kode_barang }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Kategori</dt>
                        <dd class="mt-0.5 font-semibold text-[#141816]">{{ $a->category?->nama_kategori ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Stok Tersedia</dt>
                        <dd class="mt-0.5 font-semibold text-[#141816]">{{ $a->stok_tersedia }} / {{ $a->stok_total }} unit</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Lokasi Simpan</dt>
                        <dd class="mt-0.5 font-semibold text-[#141816]">{{ $a->lokasi_penyimpanan ?: '-' }}</dd>
                    </div>
                </dl>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    @if (auth()->user()?->isAdmin())
                        <x-button :href="route('panel.peminjaman.index')" variant="brand" size="lg" class="w-full sm:w-auto">
                            Kelola di Panel Admin
                        </x-button>
                    @elseif ($a->stok_tersedia > 0)
                        <x-button :href="route('pinjam', $a->id)" variant="brand" size="lg" class="w-full sm:w-auto">
                            Ajukan pinjam
                        </x-button>
                    @else
                        <x-button type="button" variant="outline" size="lg" disabled class="w-full sm:w-auto">
                            Stok sedang habis
                        </x-button>
                    @endif
                    <x-button :href="route('katalog')" variant="ghost" size="lg" class="w-full sm:w-auto">
                        Kembali ke katalog
                    </x-button>
                </div>
            </section>
        </div>
    </div>
@endsection
