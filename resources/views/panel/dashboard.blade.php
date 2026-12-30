@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('content')
    @include('panel.partials.nav', [
        'title' => 'Dashboard',
    ])

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <a href="{{ route('panel.barang.index') }}"
            class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-[#0B5D2E]/40 hover:shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Barang</p>
            <p class="mt-2 text-3xl font-extrabold text-[#141816]">{{ $stats['barang'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $stats['kategori'] }} kategori</p>
        </a>

        <a href="{{ route('panel.peminjaman.index', ['status' => 'pending']) }}"
            class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-[#0B5D2E]/40 hover:shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Menunggu Persetujuan</p>
            <p class="mt-2 text-3xl font-extrabold text-[#141816]">{{ $stats['pending'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $stats['disetujui'] }} sedang disetujui</p>
        </a>

        <a href="{{ route('panel.peminjaman.index', ['terlambat' => 1]) }}"
            class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-[#0B5D2E]/40 hover:shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Terlambat</p>
            <p class="mt-2 text-3xl font-extrabold {{ $stats['terlambat'] > 0 ? 'text-red-600' : 'text-[#141816]' }}">{{ $stats['terlambat'] }}</p>
            <p class="mt-1 text-xs text-slate-500">dari {{ $stats['peminjaman'] }} peminjaman</p>
        </a>

        <a href="{{ route('panel.barang.index') }}"
            class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-[#0B5D2E]/40 hover:shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Stok Habis</p>
            <p class="mt-2 text-3xl font-extrabold {{ $stats['stok_habis'] > 0 ? 'text-red-600' : 'text-[#141816]' }}">{{ $stats['stok_habis'] }}</p>
            <p class="mt-1 text-xs text-slate-500">barang perlu restock</p>
        </a>
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <a href="{{ route('panel.user.index') }}"
            class="flex items-center justify-between rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:border-[#0B5D2E]/40">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total User</p>
                <p class="mt-1 text-2xl font-extrabold text-[#141816]">{{ $stats['user'] }}</p>
            </div>
            <span class="text-sm font-semibold text-[#0B5D2E]">Kelola &rarr;</span>
        </a>

        <a href="{{ route('panel.peminjaman.index') }}"
            class="flex items-center justify-between rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:border-[#0B5D2E]/40">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Peminjaman</p>
                <p class="mt-1 text-2xl font-extrabold text-[#141816]">{{ $stats['peminjaman'] }}</p>
            </div>
            <span class="text-sm font-semibold text-[#0B5D2E]">Lihat semua &rarr;</span>
        </a>
    </div>

    @include('panel.partials.dashboard')

    <div class="mt-6 grid gap-6 lg:grid-cols-5">
        <section class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm lg:col-span-3">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-extrabold text-[#141816]">Peminjaman Terbaru</h2>
                <a href="{{ route('panel.peminjaman.index') }}" class="text-xs font-semibold text-[#0B5D2E] hover:underline">
                    Lihat semua
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-left text-sm">
                    <thead class="bg-[#F7FAF7] text-xs font-bold uppercase tracking-wider text-slate-600">
                        <tr>
                            <th class="px-5 py-3">Peminjam</th>
                            <th class="px-5 py-3">Barang</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentLoans as $loan)
                            <tr class="transition hover:bg-[#F7FAF7]/70">
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-[#141816]">{{ $loan->user?->name ?? 'User dihapus' }}</p>
                                    <p class="text-xs text-slate-500">{{ $loan->tanggal_pinjam?->format('d M Y') ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <ul class="space-y-0.5 text-xs text-slate-700">
                                        @forelse ($loan->details->take(2) as $detail)
                                            <li>{{ $detail->item?->nama_barang ?? 'Barang dihapus' }} &times;{{ $detail->jumlah_pinjam }}</li>
                                        @empty
                                            <li class="text-slate-400">-</li>
                                        @endforelse
                                        @if ($loan->details->count() > 2)
                                            <li class="text-slate-400">+{{ $loan->details->count() - 2 }} lainnya</li>
                                        @endif
                                    </ul>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if ($loan->isOverdue())
                                            <x-status-badge type="overdue" :value="$loan->overdueDays()" />
                                        @endif
                                        <x-status-badge type="loan" :value="$loan->status" />
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('panel.peminjaman.show', $loan->id) }}"
                                        class="rounded-full border border-slate-200 px-3 py-1.5 text-xs font-semibold text-[#141816] transition hover:border-[#0B5D2E] hover:bg-[#F1F8F2]">
                                        Lihat
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada peminjaman.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-extrabold text-[#141816]">Stok Habis</h2>
                <a href="{{ route('panel.barang.index') }}" class="text-xs font-semibold text-[#0B5D2E] hover:underline">
                    Kelola
                </a>
            </div>

            @if ($stokHabis->isNotEmpty())
                <ul class="mt-4 divide-y divide-slate-100">
                    @foreach ($stokHabis as $item)
                        <li class="flex items-center justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-[#141816]">{{ $item->nama_barang }}</p>
                                <p class="text-xs text-slate-500">{{ $item->kode_barang }} &middot; {{ $item->category?->nama_kategori ?? '-' }}</p>
                            </div>
                            <a href="{{ route('panel.barang.edit', $item->id) }}"
                                class="shrink-0 rounded-full bg-[#141816] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#272c29]">
                                Edit
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-4 rounded-2xl bg-[#F7FAF7] px-4 py-6 text-center text-sm text-slate-500">
                    Tidak ada barang dengan stok habis.
                </p>
            @endif
        </section>
    </div>
@endsection
