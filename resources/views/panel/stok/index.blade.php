@extends('layouts.app')
@section('title', 'Riwayat Stok')
@section('content')
    @include('panel.partials.nav', [
        'title' => 'Riwayat Stok Barang',
    ])

    @php
        $tipeList = [
            '' => 'Semua Tipe',
            'masuk' => 'Masuk',
            'keluar' => 'Keluar',
            'penyesuaian' => 'Penyesuaian / Opname',
        ];
    @endphp

    <form method="GET" action="{{ route('panel.stok.index') }}" class="mb-5 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
        <select name="item" aria-label="Filter barang"
            class="rounded-full border border-slate-200 bg-white px-4 py-2.5 text-sm text-[#141816] shadow-xs transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
            <option value="">Semua Barang</option>
            @foreach ($items as $item)
                <option value="{{ $item->id }}" @selected((string) request('item') === (string) $item->id)>
                    {{ $item->nama_barang }} ({{ $item->kode_barang }})
                </option>
            @endforeach
        </select>
        <select name="tipe" aria-label="Filter tipe mutasi"
            class="rounded-full border border-slate-200 bg-white px-4 py-2.5 text-sm text-[#141816] shadow-xs transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
            @foreach ($tipeList as $value => $label)
                <option value="{{ $value }}" @selected((string) request('tipe') === (string) $value)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="flex items-center gap-2">
            <label for="dari" class="text-xs font-semibold text-slate-600">Dari</label>
            <input id="dari" type="date" name="dari" value="{{ request('dari') }}"
                class="rounded-full border border-slate-200 bg-white px-4 py-2 text-sm text-[#141816] shadow-xs transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
        </div>
        <div class="flex items-center gap-2">
            <label for="sampai" class="text-xs font-semibold text-slate-600">Sampai</label>
            <input id="sampai" type="date" name="sampai" value="{{ request('sampai') }}"
                class="rounded-full border border-slate-200 bg-white px-4 py-2 text-sm text-[#141816] shadow-xs transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
        </div>
        <div class="flex items-center gap-2 sm:ml-auto">
            <x-button type="submit" variant="primary" size="md">Terapkan</x-button>
            @if (request()->filled('item') || request()->filled('tipe') || request()->filled('dari') || request()->filled('sampai'))
                <x-button :href="route('panel.stok.index')" variant="outline" size="md">Reset</x-button>
            @endif
        </div>
    </form>

    <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-left text-sm">
                <thead class="bg-[#F7FAF7] text-xs font-bold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">Barang</th>
                        <th class="px-5 py-3.5">Tipe</th>
                        <th class="px-5 py-3.5 text-right">Perubahan</th>
                        <th class="px-5 py-3.5 text-right">Stok</th>
                        <th class="px-5 py-3.5">Oleh</th>
                        <th class="px-5 py-3.5">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($movements as $movement)
                        @php
                            $badge = match ($movement->tipe) {
                                'masuk' => 'bg-[#DDF08A] text-[#141816]',
                                'keluar' => 'bg-amber-100 text-amber-900',
                                default => 'bg-sky-100 text-sky-900',
                            };
                        @endphp
                        <tr class="transition hover:bg-[#F7FAF7]/70">
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                {{ $movement->created_at?->format('d M Y H:i') ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-[#141816]">{{ $movement->item?->nama_barang ?? 'Barang dihapus' }}</p>
                                <p class="text-xs text-slate-500">{{ $movement->item?->kode_barang ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $badge }}">
                                    {{ ucfirst($movement->tipe) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right font-bold {{ $movement->jumlah >= 0 ? 'text-[#0B5D2E]' : 'text-red-600' }}">
                                {{ $movement->jumlah >= 0 ? '+' : '' }}{{ $movement->jumlah }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right text-xs text-slate-600">
                                {{ $movement->stok_sebelum }} &rarr; <span class="font-semibold text-[#141816]">{{ $movement->stok_sesudah }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $movement->user?->name ?? 'Sistem' }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">
                                {{ $movement->keterangan ?: '-' }}
                                @if ($movement->loan_id)
                                    <a href="{{ route('panel.peminjaman.show', $movement->loan_id) }}" class="ml-1 font-semibold text-[#0B5D2E] hover:underline">
                                        #{{ $movement->loan_id }}
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center">
                                <p class="text-sm font-semibold text-[#141816]">Belum ada mutasi stok.</p>
                                <p class="mt-1 text-xs text-slate-500">Mutasi tercatat otomatis saat pengajuan, pengembalian, pembatalan, dan penyesuaian stok barang.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('panel.partials.pagination', ['paginator' => $movements])
@endsection
