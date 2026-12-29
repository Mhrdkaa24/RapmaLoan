@extends('layouts.app')
@section('title', 'Kelola Kategori')
@section('content')
    @include('panel.partials.nav', [
        'title' => 'Daftar Kategori',
        'actionUrl' => route('panel.kategori.create'),
        'actionLabel' => 'Tambah Kategori',
    ])

    <form method="GET" action="{{ route('panel.kategori.index') }}" class="mb-4 flex flex-wrap gap-2">
        <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Cari nama kategori..."
            class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
        <button type="submit"
            class="cursor-pointer rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
            Cari
        </button>
        @if (request()->filled('cari'))
            <a href="{{ route('panel.kategori.index') }}"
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
                        <th class="px-4 py-3">Nama Kategori</th>
                        <th class="px-4 py-3">Deskripsi</th>
                        <th class="px-4 py-3">Jumlah Barang</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($categories as $category)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $category->nama_kategori }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $category->deskripsi ?: '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-block rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                    {{ $category->items_count }} barang
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('katalog', ['kategori' => $category->nama_kategori]) }}"
                                        class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                        Katalog
                                    </a>
                                    <a href="{{ route('panel.kategori.edit', $category->id) }}"
                                        class="rounded-md bg-slate-900 px-2.5 py-1 text-xs font-medium text-white hover:bg-slate-800">
                                        Edit
                                    </a>
                                    <button type="button" data-delete-category="{{ $category->id }}"
                                        data-name="{{ $category->nama_kategori }}"
                                        class="cursor-pointer rounded-md bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700 hover:bg-red-100">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-slate-500">
                                Belum ada kategori yang sesuai.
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
