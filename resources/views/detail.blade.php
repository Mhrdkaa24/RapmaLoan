@extends('layouts.app')
@section('title', 'Detail Alat')
@section('content')
    <div class="grid gap-6 md:grid-cols-2">
        <div class="flex h-64 items-center justify-center rounded-xl bg-slate-200 text-8xl">{{ $a->ikon }}</div>
        <div>
            <h1 class="mb-2 text-2xl font-bold">{{ $a->nama_barang }}</h1>
            @include('partials.badge')
            <p class="my-4">{{ $a->deskripsi }}</p>
            <p class="mb-6">
                Kode: {{ $a->kode_barang }}<br>
                Kategori: {{ $a->category?->nama_kategori ?? '-' }}<br>
                Kondisi: {{ $a->kondisi }}
            </p>
            @if ($a->stok_tersedia > 0)
                <a href="{{ route('pinjam', $a->id) }}" class="inline-block rounded-lg bg-slate-900 px-6 py-3 text-white">Pinjam</a>
            @endif
        </div>
    </div>
@endsection
