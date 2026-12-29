@extends('layouts.app')
@section('title', 'Kelola Barang')
@section('content')
    @include('panel.partials.nav', [
        'title' => 'Daftar Barang',
        'actionUrl' => route('panel.barang.create'),
        'actionLabel' => 'Tambah Barang',
    ])

    <form method="GET" action="{{ route('panel.barang.index') }}" class="mb-4 flex flex-wrap gap-2">
        <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Cari nama atau kode barang..."
            class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
        <button type="submit"
            class="cursor-pointer rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
            Cari
        </button>
        @if (request()->filled('cari'))
            <a href="{{ route('panel.barang.index') }}"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Reset
            </a>
        @endif
    </form>

    <div class="overflow-hidden rounded-2xl bg-white shadow">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Barang</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Stok</th>
                        <th class="px-4 py-3">Kondisi</th>
                        <th class="px-4 py-3">Lokasi</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        @php
                            $badgeClass = match ($item->kondisi) {
                                'baik' => 'bg-emerald-100 text-emerald-800',
                                'rusak_ringan' => 'bg-amber-100 text-amber-800',
                                default => 'bg-red-100 text-red-800',
                            };
                            $kondisiLabel = match ($item->kondisi) {
                                'baik' => 'Baik',
                                'rusak_ringan' => 'Rusak Ringan',
                                default => 'Rusak Berat',
                            };
                        @endphp
                        <tr data-row-id="{{ $item->id }}" class="hover:bg-slate-50/80">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xl">
                                        {{ $item->ikon ?: '📦' }}
                                    </span>
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ $item->nama_barang }}</p>
                                        <p class="text-xs text-slate-500">{{ $item->kode_barang }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $item->category?->nama_kategori ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="font-semibold {{ $item->stok_tersedia > 0 ? 'text-slate-900' : 'text-red-600' }}">
                                    {{ $item->stok_tersedia }}
                                </span>
                                <span class="text-slate-400">/ {{ $item->stok_total }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                    {{ $kondisiLabel }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $item->lokasi_penyimpanan ?: '-' }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('detail', $item->id) }}"
                                        class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                        Lihat
                                    </a>
                                    <a href="{{ route('panel.barang.edit', $item->id) }}"
                                        class="rounded-md bg-slate-900 px-2.5 py-1 text-xs font-medium text-white hover:bg-slate-800">
                                        Edit
                                    </a>
                                    <button type="button" data-delete-item="{{ $item->id }}" data-name="{{ $item->nama_barang }}"
                                        class="cursor-pointer rounded-md bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700 hover:bg-red-100">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                Belum ada barang yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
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
