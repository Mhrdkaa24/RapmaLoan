@extends('layouts.app')
@section('title', 'Kelola Barang')
@section('content')
    @include('panel.partials.nav', [
        'title' => 'Daftar Barang',
        'actionUrl' => route('panel.barang.create'),
        'actionLabel' => 'Tambah Barang',
    ])

    <form method="GET" action="{{ route('panel.barang.index') }}" class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="relative flex-1">
            <label for="cari" class="sr-only">Cari barang</label>
            <input id="cari" type="search" name="cari" value="{{ request('cari') }}"
                placeholder="Cari nama atau kode barang..."
                class="w-full rounded-full border border-slate-200 bg-white py-2.5 pl-5 pr-4 text-sm text-[#141816] placeholder:text-slate-400 shadow-xs transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
        </div>
        <div class="flex items-center gap-2">
            <x-button type="submit" variant="primary" size="md">Cari</x-button>
            @if (request()->filled('cari'))
                <x-button :href="route('panel.barang.index')" variant="outline" size="md">Reset</x-button>
            @endif
        </div>
    </form>

    <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-left text-sm">
                <thead class="bg-[#F7FAF7] text-xs font-bold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5">Barang</th>
                        <th class="px-5 py-3.5">Kategori</th>
                        <th class="px-5 py-3.5">Stok</th>
                        <th class="px-5 py-3.5">Kondisi</th>
                        <th class="px-5 py-3.5">Lokasi</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        <tr data-row-id="{{ $item->id }}" class="transition hover:bg-[#F7FAF7]/70">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-gradient-to-br from-[#EAF6EC] via-[#F4FAF0] to-[#FDFBE7]">
                                        @if (! empty($item->gambar))
                                            <img src="{{ asset('uploads/' . $item->gambar) }}" alt="{{ $item->nama_barang }}"
                                                loading="lazy" decoding="async" class="h-full w-full object-cover">
                                        @else
                                            <svg class="h-5 w-5 text-[#0B5D2E]/80" viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                                stroke-linejoin="round" aria-hidden="true">
                                                <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z" />
                                                <path d="M19 10v2a7 7 0 0 1-14 0v-2" />
                                                <line x1="12" x2="12" y1="19" y2="22" />
                                                <line x1="8" x2="16" y1="22" y2="22" />
                                            </svg>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-[#141816]">{{ $item->nama_barang }}</p>
                                        <p class="text-xs font-medium text-slate-500">{{ $item->kode_barang }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $item->category?->nama_kategori ?? '-' }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="font-bold {{ $item->stok_tersedia > 0 ? 'text-[#0B5D2E]' : 'text-red-600' }}">
                                    {{ $item->stok_tersedia }}
                                </span>
                                <span class="text-slate-400">/ {{ $item->stok_total }}</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge type="kondisi" :value="$item->kondisi" />
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $item->lokasi_penyimpanan ?: '-' }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('detail', $item->id) }}"
                                        class="rounded-full border border-slate-200 px-3 py-1.5 text-xs font-semibold text-[#141816] transition hover:border-[#0B5D2E] hover:bg-[#F1F8F2]">
                                        Lihat
                                    </a>
                                    <a href="{{ route('panel.barang.edit', $item->id) }}"
                                        class="rounded-full bg-[#141816] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#272c29]">
                                        Edit
                                    </a>
                                    <button type="button" data-delete-item="{{ $item->id }}" data-name="{{ $item->nama_barang }}"
                                        class="cursor-pointer rounded-full bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <p class="text-sm font-semibold text-[#141816]">Belum ada barang yang sesuai.</p>
                                <p class="mt-1 text-xs text-slate-500">Klik "Tambah Barang" untuk menambahkan alat baru ke katalog.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('panel.partials.pagination', ['paginator' => $items])
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-delete-item]').forEach((button) => {
            button.addEventListener('click', async function () {
                const id = this.dataset.deleteItem;
                const name = this.dataset.name;
                if (!confirm(`Hapus barang "${name}"?`)) return;

                this.disabled = true;
                const { ok, data } = await window.panelApi.request(`/admin/barang/${id}`, 'DELETE');
                this.disabled = false;

                if (!ok) {
                    window.panelApi.showFeedback('error', data.message || 'Gagal menghapus barang.');
                    return;
                }

                this.closest('tr')?.remove();
                window.panelApi.showFeedback('success', data.message || 'Barang berhasil dihapus.');
            });
        });
    </script>
@endpush
