@extends('layouts.app')
@section('title', 'Katalog')
@section('content')
    <h1 class="mb-4 text-2xl font-bold">Katalog Alat</h1>
    <form class="mb-4 flex flex-wrap gap-2">
        <input name="cari" value="{{ request('cari') }}" placeholder="Cari alat..." class="min-w-0 flex-1 rounded-lg border bg-white p-2">
        <select name="kategori" class="rounded-lg border bg-white p-2">
            <option value="">Semua</option>
            @foreach ($kategori as $k)
                <option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $k }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-slate-900 px-4 text-white">Cari</button>
    </form>
    <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
        @forelse ($alat as $a)
            @include('partials.kartu')
        @empty
            <p>Alat tidak ditemukan.</p>
        @endforelse
    </div>
@endsection
