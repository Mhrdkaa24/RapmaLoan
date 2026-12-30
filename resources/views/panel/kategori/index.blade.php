@extends('layouts.app')
@section('title', 'Kelola Kategori')
@section('content')
    @include('panel.partials.nav', [
        'title' => 'Daftar Kategori',
        'actionUrl' => route('panel.kategori.create'),
        'actionLabel' => 'Tambah Kategori',
    ])

    <form method="GET" action="{{ route('panel.kategori.index') }}" class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="relative flex-1">
            <label for="cari" class="sr-only">Cari kategori</label>
            <input id="cari" type="search" name="cari" value="{{ request('cari') }}"
                placeholder="Cari nama kategori..."
                class="w-full rounded-full border border-slate-200 bg-white py-2.5 pl-5 pr-4 text-sm text-[#141816] placeholder:text-slate-400 shadow-xs transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
        </div>
        <div class="flex items-center gap-2">
            <x-button type="submit" variant="primary" size="md">Cari</x-button>
            @if (request()->filled('cari'))
                <x-button :href="route('panel.kategori.index')" variant="outline" size="md">Reset</x-button>
            @endif
        </div>
    </form>

    <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-left text-sm">
                <thead class="bg-[#F7FAF7] text-xs font-bold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5">Nama Kategori</th>
                        <th class="px-5 py-3.5">Deskripsi</th>
                        <th class="px-5 py-3.5">Jumlah Barang</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($categories as $category)
                        <tr class="transition hover:bg-[#F7FAF7]/70">
                            <td class="px-5 py-3.5 font-bold text-[#141816]">{{ $category->nama_kategori }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $category->deskripsi ?: '-' }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-block rounded-full bg-[#DDF08A]/70 px-3 py-1 text-xs font-semibold text-[#141816]">
                                    {{ $category->items_count }} barang
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('katalog', ['kategori' => $category->nama_kategori]) }}"
                                        class="rounded-full border border-slate-200 px-3 py-1.5 text-xs font-semibold text-[#141816] transition hover:border-[#0B5D2E] hover:bg-[#F1F8F2]">
                                        Katalog
                                    </a>
                                    <a href="{{ route('panel.kategori.edit', $category->id) }}"
                                        class="rounded-full bg-[#141816] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#272c29]">
                                        Edit
                                    </a>
                                    <button type="button" data-delete-category="{{ $category->id }}"
                                        data-name="{{ $category->nama_kategori }}"
                                        class="cursor-pointer rounded-full bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-12 text-center">
                                <p class="text-sm font-semibold text-[#141816]">Belum ada kategori yang sesuai.</p>
                                <p class="mt-1 text-xs text-slate-500">Klik "Tambah Kategori" untuk membuat kategori alat baru.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('panel.partials.pagination', ['paginator' => $categories])
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-delete-category]').forEach((button) => {
            button.addEventListener('click', async function () {
                const id = this.dataset.deleteCategory;
                const name = this.dataset.name;
                if (!confirm(`Hapus kategori "${name}"?`)) return;

                this.disabled = true;
                const { ok, data } = await window.panelApi.request(`/admin/kategori/${id}`, 'DELETE');
                this.disabled = false;

                if (!ok) {
                    window.panelApi.showFeedback('error', data.message || 'Gagal menghapus kategori.');
                    return;
                }

                this.closest('tr')?.remove();
                window.panelApi.showFeedback('success', data.message || 'Kategori berhasil dihapus.');
            });
        });
    </script>
@endpush
