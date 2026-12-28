@extends('layouts.app')
@section('title', 'Detail Alat')
@section('content')
    <div class="grid gap-6 md:grid-cols-2">
        <div class="flex h-64 items-center justify-center rounded-xl bg-slate-200 text-8xl">{{ $a['ikon'] }}</div>
        <div>
            <h1 class="mb-2 text-2xl font-bold">{{ $a['nama'] }}</h1>
            @include('partials.badge')
            <p class="my-4">{{ $a['deskripsi'] }}</p>
            <p class="mb-6">Kategori: {{ $a['kategori'] }}<br>Kondisi: {{ $a['kondisi'] }}</p>
            @if ($a['stok'] > 0)
                <a href="{{ route('pinjam', $a['id']) }}" class="inline-block rounded-lg bg-slate-900 px-6 py-3 text-white">Pinjam</a>
            @endif
        </div>
    </div>
@endsection
