@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
    <section class="rounded-2xl bg-slate-900 px-6 py-14 text-center text-white">
        <h1 class="text-3xl font-bold">Peminjaman Alat Rapma FM</h1>
        <p class="mt-2 text-slate-300">Lihat alatnya, daftar, lalu ajukan peminjaman.</p>
        <a href="{{ route('katalog') }}" class="mt-6 inline-block rounded-lg bg-amber-400 px-5 py-3 font-semibold text-slate-900">Lihat Katalog</a>
    </section>
    <section class="my-8 grid gap-4 text-center sm:grid-cols-3">
        <div class="rounded-xl bg-white p-4 shadow"><b>1. Pilih</b><p>Cari alat di katalog</p></div>
        <div class="rounded-xl bg-white p-4 shadow"><b>2. Daftar</b><p>Nama, email, nomor WA</p></div>
        <div class="rounded-xl bg-white p-4 shadow"><b>3. Pinjam</b><p>Isi form, kirim ke admin</p></div>
    </section>
    <h2 class="mb-3 text-xl font-bold">Alat populer</h2>
    <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
        @foreach ($alat as $a)
            @include('partials.kartu')
        @endforeach
    </div>
@endsection
