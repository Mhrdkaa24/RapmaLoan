@extends('layouts.app')
@section('title', 'Form Peminjaman')
@section('content')
    <form method="POST" action="{{ route('pinjam.kirim', $a->id) }}" class="mx-auto max-w-lg space-y-4 rounded-xl bg-white p-6 shadow">
        @csrf
        <h1 class="text-2xl font-bold">Pinjam: {{ $a->nama_barang }}</h1>
        <p class="text-sm text-slate-500">
            {{ $a->kode_barang }} &middot; {{ $a->category?->nama_kategori ?? '-' }} &middot; Tersedia: {{ $a->stok_tersedia }}
        </p>
        <div class="grid grid-cols-2 gap-3">
            <label>Tanggal pinjam<input type="date" name="mulai" value="{{ old('mulai') }}" min="{{ date('Y-m-d') }}" required class="mt-1 w-full rounded-lg border p-2"></label>
            <label>Tanggal kembali<input type="date" name="selesai" value="{{ old('selesai') }}" min="{{ date('Y-m-d') }}" required class="mt-1 w-full rounded-lg border p-2"></label>
        </div>
        <label class="block">Jumlah<input type="number" name="jumlah" min="1" max="{{ $a->stok_tersedia }}" value="{{ old('jumlah', 1) }}" required class="mt-1 w-full rounded-lg border p-2"></label>
        <label class="block">Keperluan<textarea name="keperluan" required class="mt-1 w-full rounded-lg border p-2">{{ old('keperluan') }}</textarea></label>
        <button class="w-full rounded-lg bg-slate-900 py-3 text-white">Ajukan Peminjaman</button>
    </form>
@endsection
