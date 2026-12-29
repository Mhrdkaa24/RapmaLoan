@extends('layouts.app')
@section('title', 'Katalog')
@section('content')
    @php
        $cariAktif = request('cari');
        $kategoriAktif = request('kategori');
    @endphp

    <div class="space-y-6">
        <div class="space-y-1">
            <h1 class="text-left text-2xl font-extrabold tracking-tight text-[#141816] sm:text-3xl">
                Katalog Alat
            </h1>
            <p class="text-left text-sm text-slate-600">
                Temukan perlengkapan yang tersedia untuk dipinjam di Rapma FM.
            </p>
        </div>

        <form method="GET" action="{{ route('katalog') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
            @if ($kategoriAktif)
                <input type="hidden" name="kategori" value="{{ $kategoriAktif }}">
            @endif
            <div class="relative flex-1">
                <label for="cari" class="sr-only">Cari alat</label>
                <input id="cari" name="cari" type="search" value="{{ $cariAktif }}"
                    placeholder="Cari nama atau kode barang..."
                    class="w-full rounded-full border border-slate-200 bg-white py-3 pl-5 pr-4 text-sm text-[#141816] placeholder:text-slate-400 shadow-xs transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
            </div>
            <div class="flex items-center gap-2">
                <x-button type="submit" variant="primary">Cari</x-button>
                @if ($cariAktif || $kategoriAktif)
                    <x-button :href="route('katalog')" variant="outline">Reset</x-button>
                @endif
            </div>
        </form>

        @if ($kategori->isNotEmpty())
            <div aria-label="Filter kategori" class="flex gap-2 overflow-x-auto pb-1">
                <x-category-chip
                    :href="route('katalog', array_filter(['cari' => $cariAktif]))"
                    :active="! $kategoriAktif">
                    Semua
                </x-category-chip>
                @foreach ($kategori as $k)
                    <x-category-chip
                        :href="route('katalog', array_filter(['cari' => $cariAktif, 'kategori' => $k]))"
                        :active="$kategoriAktif === $k">
                        {{ $k }}
                    </x-category-chip>
                @endforeach
            </div>
        @endif

        @if ($alat->isNotEmpty())
            <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($alat as $a)
                    <x-item-card :item="$a" />
                @endforeach
            </div>
        @else
            <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center shadow-xs">
                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-[#F1F8F2] text-[#0B5D2E]">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="11" cy="11" r="8" />
                        <path stroke-linecap="round" d="m21 21-4.3-4.3" />
                    </svg>
                </div>
                <h2 class="text-base font-bold text-[#141816]">Alat tidak ditemukan</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Coba ubah kata kunci pencarian atau pilih kategori lain.
                </p>
                @if ($cariAktif || $kategoriAktif)
                    <div class="mt-4">
                        <x-button :href="route('katalog')" variant="outline" size="sm">Lihat semua alat</x-button>
                    </div>
                @endif
            </div>
        @endif
    </div>
@endsection
