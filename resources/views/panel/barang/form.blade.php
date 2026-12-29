@extends('layouts.app')
@php($isEdit = $item !== null)
@section('title', $isEdit ? 'Edit Barang' : 'Tambah Barang')
@section('content')
    @include('panel.partials.nav', [
        'title' => $isEdit ? 'Edit Barang' : 'Tambah Barang',
    ])

    <div class="mx-auto max-w-2xl rounded-2xl bg-white p-6 shadow">
        <div class="mb-5 flex items-center justify-between border-b border-slate-100 pb-4">
            <p class="text-sm text-slate-500">
                {{ $isEdit ? 'Perbarui informasi barang di bawah ini.' : 'Lengkapi data barang baru untuk katalog Rapma FM.' }}
            </p>
            <a href="{{ route('panel.barang.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                &larr; Kembali
            </a>
        </div>

        <form id="item-form" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode_barang" class="block text-sm font-medium text-slate-700">Kode Barang</label>
                    <input id="kode_barang" name="kode_barang" data-field="kode_barang" type="text" required maxlength="50"
                        value="{{ $item?->kode_barang }}" placeholder="Contoh: RAPMA-022"
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                    <p data-error-for="kode_barang" class="mt-1 hidden text-xs text-red-600"></p>
                </div>

                <div>
                    <label for="category_id" class="block text-sm font-medium text-slate-700">Kategori</label>
                    <select id="category_id" name="category_id" data-field="category_id" required
                        class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($item?->category_id === $category->id)>
                                {{ $category->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                    <p data-error-for="category_id" class="mt-1 hidden text-xs text-red-600"></p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-4">
                <div class="sm:col-span-3">
                    <label for="nama_barang" class="block text-sm font-medium text-slate-700">Nama Barang</label>
                    <input id="nama_barang" name="nama_barang" data-field="nama_barang" type="text" required maxlength="150"
                        value="{{ $item?->nama_barang }}" placeholder="Contoh: Speaker Aktif 15 Inci"
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                    <p data-error-for="nama_barang" class="mt-1 hidden text-xs text-red-600"></p>
                </div>

                <div>
                    <label for="ikon" class="block text-sm font-medium text-slate-700">Ikon (Emoji)</label>
                    <input id="ikon" name="ikon" data-field="ikon" type="text" maxlength="10"
                        value="{{ $item?->ikon }}" placeholder="🎙️"
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-center text-sm focus:border-slate-900 focus:outline-none">
                    <p data-error-for="ikon" class="mt-1 hidden text-xs text-red-600"></p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                <span>Pilih cepat ikon:</span>
                @foreach (['🎙️', '🔊', '📷', '🎛️', '🔌', '🎤', '💡', '📦'] as $emoji)
                    <button type="button" data-pick-emoji="{{ $emoji }}"
                        class="cursor-pointer rounded border border-slate-200 bg-slate-50 px-2 py-1 text-sm hover:bg-slate-100">
                        {{ $emoji }}
                    </button>
                @endforeach
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="stok_total" class="block text-sm font-medium text-slate-700">Stok Total</label>
                    <input id="stok_total" name="stok_total" data-field="stok_total" type="number" min="0" required
                        value="{{ $item?->stok_total ?? 1 }}"
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                    <p data-error-for="stok_total" class="mt-1 hidden text-xs text-red-600"></p>
                </div>

                <div>
                    <label for="stok_tersedia" class="block text-sm font-medium text-slate-700">Stok Tersedia</label>
                    <input id="stok_tersedia" name="stok_tersedia" data-field="stok_tersedia" type="number" min="0" required
                        value="{{ $item?->stok_tersedia ?? 1 }}"
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                    <p data-error-for="stok_tersedia" class="mt-1 hidden text-xs text-red-600"></p>
                </div>

                <div>
                    <label for="kondisi" class="block text-sm font-medium text-slate-700">Kondisi</label>
                    <select id="kondisi" name="kondisi" data-field="kondisi" required
                        class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                        <option value="baik" @selected(($item?->kondisi ?? 'baik') === 'baik')>Baik</option>
                        <option value="rusak_ringan" @selected($item?->kondisi === 'rusak_ringan')>Rusak Ringan</option>
                        <option value="rusak_berat" @selected($item?->kondisi === 'rusak_berat')>Rusak Berat</option>
                    </select>
                    <p data-error-for="kondisi" class="mt-1 hidden text-xs text-red-600"></p>
                </div>
            </div>

            <div>
                <label for="lokasi_penyimpanan" class="block text-sm font-medium text-slate-700">Lokasi Penyimpanan</label>
                <input id="lokasi_penyimpanan" name="lokasi_penyimpanan" data-field="lokasi_penyimpanan" type="text" maxlength="255"
                    value="{{ $item?->lokasi_penyimpanan }}" placeholder="Contoh: Studio Siaran / Gudang Alat"
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                <p data-error-for="lokasi_penyimpanan" class="mt-1 hidden text-xs text-red-600"></p>
            </div>

            <div>
                <label for="deskripsi" class="block text-sm font-medium text-slate-700">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" data-field="deskripsi" rows="3"
                    placeholder="Keterangan spesifikasi atau kelengkapan alat..."
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">{{ $item?->deskripsi }}</textarea>
                <p data-error-for="deskripsi" class="mt-1 hidden text-xs text-red-600"></p>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('panel.barang.index') }}"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" id="submit-btn"
                    class="cursor-pointer rounded-lg bg-amber-400 px-5 py-2 text-sm font-semibold text-slate-900 transition hover:bg-amber-300">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Tambah Barang' }}
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-pick-emoji]').forEach((btn) => {
            btn.addEventListener('click', function () {
                document.getElementById('ikon').value = this.dataset.pickEmoji;
            });
        });

        document.getElementById('item-form')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            const submitBtn = document.getElementById('submit-btn');
            const originalText = submitBtn.textContent;

            window.panelApi.clearFieldErrors(this);
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';

            const payload = {
                category_id: Number(this.category_id.value),
                kode_barang: this.kode_barang.value.trim(),
                nama_barang: this.nama_barang.value.trim(),
                ikon: this.ikon.value.trim() || null,
                stok_total: Number(this.stok_total.value),
                stok_tersedia: Number(this.stok_tersedia.value),
                kondisi: this.kondisi.value,
                lokasi_penyimpanan: this.lokasi_penyimpanan.value.trim() || null,
                deskripsi: this.deskripsi.value.trim() || null,
            };

            const url = @json($isEdit ? route('admin.barang.update', $item->id) : route('admin.barang.store'));
            const method = @json($isEdit ? 'PUT' : 'POST');

            const { ok, status, data } = await window.panelApi.request(url, method, payload);

            submitBtn.disabled = false;
            submitBtn.textContent = originalText;

            if (!ok) {
                if (status === 422 && data.errors) {
                    window.panelApi.showFieldErrors(this, data.errors);
                }
                window.panelApi.showFeedback('error', data.message || 'Gagal menyimpan data barang.');
                return;
            }

            sessionStorage.setItem('panel_flash_success', data.message || 'Data barang berhasil disimpan.');
            window.location.href = @json(route('panel.barang.index'));
        });
    </script>
@endpush
