@extends('layouts.app')
@section('title', 'Laporan Peminjaman')
@section('content')
    @include('panel.partials.nav', [
        'title' => 'Laporan Peminjaman',
    ])

    @php
        $statusLabels = [
            'pending' => 'Menunggu',
            'disetujui' => 'Disetujui',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
        ];
        $filterQuery = array_filter($filters ?? [], fn ($value) => $value !== null && $value !== '');
    @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 print:hidden">
        <a href="{{ route('panel.peminjaman.index', $filterQuery) }}" class="text-sm font-semibold text-[#0B5D2E] hover:underline">
            &larr; Kembali ke daftar peminjaman
        </a>
        <div class="flex flex-wrap items-center gap-2">
            <x-button :href="route('panel.peminjaman.export', array_merge($filterQuery, ['format' => 'excel']))" variant="outline" size="sm">
                Export Excel
            </x-button>
            <x-button :href="route('panel.peminjaman.export', $filterQuery)" variant="outline" size="sm">
                Export CSV
            </x-button>
            <x-button type="button" variant="brand" size="sm" onclick="window.print()">
                Cetak / Simpan PDF
            </x-button>
        </div>
    </div>

    <section class="mb-6 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm print:border-0 print:shadow-none">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-[#0B5D2E]">Rapma FM &mdash; Peminjaman Alat</p>
                <h1 class="mt-1 text-2xl font-extrabold text-[#141816]">Laporan Peminjaman</h1>
                <p class="mt-1 text-xs text-slate-500">
                    Dicetak {{ now()->format('d M Y H:i') }}
                    @if (! empty($filters['dari']) || ! empty($filters['sampai']))
                        &middot; Periode {{ $filters['dari'] ?? 'awal' }} s/d {{ $filters['sampai'] ?? 'akhir' }}
                    @endif
                    @if (! empty($filters['status']))
                        &middot; Status: {{ $statusLabels[$filters['status']] ?? $filters['status'] }}
                    @endif
                </p>
            </div>
            <img src="{{ asset('images/logo-rapma.webp') . '?v=2' }}" alt="Logo Rapma FM" class="h-14 w-14 rounded-full object-cover">
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl bg-[#F7FAF7] p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Peminjaman</p>
                <p class="mt-1 text-2xl font-extrabold text-[#141816]">{{ $total }}</p>
            </div>
            <div class="rounded-2xl bg-[#F7FAF7] p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Terlambat</p>
                <p class="mt-1 text-2xl font-extrabold {{ $jumlahTerlambat > 0 ? 'text-red-600' : 'text-[#141816]' }}">{{ $jumlahTerlambat }}</p>
            </div>
            <div class="rounded-2xl bg-[#F7FAF7] p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Denda</p>
                <p class="mt-1 text-2xl font-extrabold text-[#141816]">Rp {{ number_format($totalDenda, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl bg-[#F7FAF7] p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Rincian Status</p>
                <p class="mt-1 text-xs leading-5 text-slate-700">
                    @forelse ($perStatus as $status => $jumlah)
                        <span class="mr-2 inline-block">{{ $statusLabels[$status] ?? $status }}: <strong>{{ $jumlah }}</strong></span>
                    @empty
                        -
                    @endforelse
                </p>
            </div>
        </div>

        @if ($topItems->isNotEmpty())
            <div class="mt-5 rounded-2xl border border-slate-200/80 p-4">
                <h2 class="text-sm font-extrabold text-[#141816]">Barang Paling Sering Dipinjam</h2>
                <ol class="mt-2 flex flex-wrap gap-2 text-xs">
                    @foreach ($topItems as $nama => $jumlah)
                        <li class="rounded-full bg-[#DDF08A]/60 px-3 py-1 font-semibold text-[#141816]">
                            {{ $loop->iteration }}. {{ $nama }} ({{ $jumlah }} unit)
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    </section>

    <section class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm print:rounded-none print:border-slate-300 print:shadow-none">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-left text-xs">
                <thead class="bg-[#F7FAF7] font-bold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-3 py-2.5">ID</th>
                        <th class="px-3 py-2.5">Peminjam</th>
                        <th class="px-3 py-2.5">Barang</th>
                        <th class="px-3 py-2.5">Pinjam</th>
                        <th class="px-3 py-2.5">Kembali Rencana</th>
                        <th class="px-3 py-2.5">Kembali Aktual</th>
                        <th class="px-3 py-2.5">Status</th>
                        <th class="px-3 py-2.5 text-right">Denda</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($loans as $loan)
                        <tr>
                            <td class="px-3 py-2.5 font-semibold text-[#141816]">#{{ $loan->id }}</td>
                            <td class="px-3 py-2.5">
                                <p class="font-semibold text-[#141816]">{{ $loan->user?->name ?? 'User dihapus' }}</p>
                                <p class="text-slate-500">{{ $loan->user?->email ?? '-' }}</p>
                            </td>
                            <td class="px-3 py-2.5">
                                @forelse ($loan->details as $detail)
                                    <p class="text-slate-700">
                                        {{ $detail->item?->nama_barang ?? 'Barang dihapus' }} &times;{{ $detail->jumlah_pinjam }}
                                    </p>
                                @empty
                                    <span class="text-slate-400">-</span>
                                @endforelse
                            </td>
                            <td class="px-3 py-2.5 whitespace-nowrap text-slate-600">{{ $loan->tanggal_pinjam?->format('d M Y') ?? '-' }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap text-slate-600">{{ $loan->tanggal_kembali_rencana?->format('d M Y') ?? '-' }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap text-slate-600">{{ $loan->tanggal_kembali_aktual?->format('d M Y') ?? '-' }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                {{ $statusLabels[$loan->status] ?? $loan->status }}
                                @if ($loan->isOverdue())
                                    <span class="block font-semibold text-red-600">Terlambat {{ $loan->overdueDays() }} hari</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 whitespace-nowrap text-right font-semibold text-[#141816]">
                                {{ $loan->denda > 0 ? 'Rp '.number_format($loan->denda, 0, ',', '.') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-3 py-10 text-center text-sm text-slate-500">
                                Tidak ada data peminjaman untuk filter tersebut.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
    <style>
        @media print {
            header, nav, footer, .print\:hidden { display: none !important; }
            body { background: #fff !important; padding-bottom: 0 !important; }
            main { max-width: none !important; padding: 0 !important; }
        }
    </style>
@endpush
