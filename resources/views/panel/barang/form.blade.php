@extends('layouts.app')
@php($isEdit = $item !== null)
@section('title', $isEdit ? 'Edit Barang' : 'Tambah Barang')
@section('content')
    @include('panel.partials.nav', [
        'title' => $isEdit ? 'Edit Barang' : 'Tambah Barang',
    ])

    <div class="mx-auto max-w-2xl rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-8">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
            <p class="text-sm text-slate-600">
                {{ $isEdit ? 'Perbarui informasi barang di bawah ini.' : 'Lengkapi data barang baru untuk katalog Rapma FM.' }}
            </p>
            <a href="{{ route('panel.barang.index') }}" class="text-sm font-semibold text-[#0B5D2E] hover:underline">
                &larr; Kembali
            </a>
        </div>

        <form id="item-form" enctype="multipart/form-data" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode_barang" class="block text-sm font-semibold text-[#141816]">Kode Barang</label>
                    <input id="kode_barang" name="kode_barang" data-field="kode_barang" type="text" required maxlength="50"
                        value="{{ $item?->kode_barang }}" placeholder="Contoh: RAPMA-022"
                        class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                    <p data-error-for="kode_barang" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
                </div>

                <div>
                    <label for="category_id" class="block text-sm font-semibold text-[#141816]">Kategori</label>
                    <select id="category_id" name="category_id" data-field="category_id" required
                        class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($item?->category_id === $category->id)>
                                {{ $category->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                    <p data-error-for="category_id" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
                </div>
            </div>

            <div>
                <label for="nama_barang" class="block text-sm font-semibold text-[#141816]">Nama Barang</label>
                <input id="nama_barang" name="nama_barang" data-field="nama_barang" type="text" required maxlength="150"
                    value="{{ $item?->nama_barang }}" placeholder="Contoh: Speaker Aktif 15 Inci"
                    class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                <p data-error-for="nama_barang" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
            </div>

            <div>
                <label for="gambar" class="block text-sm font-semibold text-[#141816]">Gambar Barang</label>
                <p class="mt-0.5 text-xs text-slate-500">Format JPG, JPEG, PNG, atau WEBP. Ukuran maksimal 2 MB.</p>
                <div class="mt-2 flex flex-wrap items-center gap-4">
                    <div class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-gradient-to-br from-[#EAF6EC] via-[#F4FAF0] to-[#FDFBE7]">
                        @if (! empty($item?->gambar))
                            <img id="gambar-preview" src="{{ asset('uploads/' . $item->gambar) }}" alt="{{ $item->nama_barang }}"
                                class="h-full w-full object-cover">
                        @else
                            <img id="gambar-preview" src="" alt="Pratinjau gambar" class="hidden h-full w-full object-cover">
                            <span id="gambar-placeholder" class="text-[10px] font-semibold text-slate-400">Belum ada gambar</span>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <input id="gambar" name="gambar" data-field="gambar" type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full cursor-pointer rounded-2xl border border-slate-200 bg-white text-sm text-slate-600 file:mr-3 file:cursor-pointer file:rounded-l-2xl file:border-0 file:bg-[#F1F8F2] file:px-4 file:py-3 file:text-xs file:font-semibold file:text-[#0B5D2E] hover:file:bg-[#DDF08A]/60">
                        <p data-error-for="gambar" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="stok_total" class="block text-sm font-semibold text-[#141816]">Stok Total</label>
                    <input id="stok_total" name="stok_total" data-field="stok_total" type="number" min="0" required
                        value="{{ $item?->stok_total ?? 1 }}"
                        class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                    <p data-error-for="stok_total" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
                </div>

                <div>
                    <label for="stok_tersedia" class="block text-sm font-semibold text-[#141816]">Stok Tersedia</label>
                    <input id="stok_tersedia" name="stok_tersedia" data-field="stok_tersedia" type="number" min="0" required
                        value="{{ $item?->stok_tersedia ?? 1 }}"
                        class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                    <p data-error-for="stok_tersedia" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
                </div>

                <div>
                    <label for="kondisi" class="block text-sm font-semibold text-[#141816]">Kondisi</label>
                    <select id="kondisi" name="kondisi" data-field="kondisi" required
                        class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                        <option value="baik" @selected(($item?->kondisi ?? 'baik') === 'baik')>Baik</option>
                        <option value="rusak_ringan" @selected($item?->kondisi === 'rusak_ringan')>Rusak Ringan</option>
                        <option value="rusak_berat" @selected($item?->kondisi === 'rusak_berat')>Rusak Berat</option>
                    </select>
                    <p data-error-for="kondisi" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
                </div>
            </div>

            <div>
                <label for="lokasi_penyimpanan" class="block text-sm font-semibold text-[#141816]">Lokasi Penyimpanan</label>
                <input id="lokasi_penyimpanan" name="lokasi_penyimpanan" data-field="lokasi_penyimpanan" type="text" maxlength="255"
                    value="{{ $item?->lokasi_penyimpanan }}" placeholder="Contoh: Studio Siaran / Gudang Alat"
                    class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                <p data-error-for="lokasi_penyimpanan" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
            </div>

            <div>
                <label for="deskripsi" class="block text-sm font-semibold text-[#141816]">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" data-field="deskripsi" rows="3"
                    placeholder="Keterangan spesifikasi atau kelengkapan alat..."
                    class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">{{ $item?->deskripsi }}</textarea>
                <p data-error-for="deskripsi" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
            </div>

            <div class="flex flex-col-reverse gap-3 pt-3 sm:flex-row sm:items-center sm:justify-end">
                <x-button :href="route('panel.barang.index')" variant="outline" size="md" class="w-full sm:w-auto">
                    Batal
                </x-button>
                <x-button type="submit" id="submit-btn" variant="brand" size="md" class="w-full sm:w-auto">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Tambah Barang' }}
                </x-button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('gambar')?.addEventListener('change', function () {
            const file = this.files[0];
            const preview = document.getElementById('gambar-preview');
            const placeholder = document.getElementById('gambar-placeholder');
            if (!file || !preview) return;
            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
            placeholder?.classList.add('hidden');
        });

        document.getElementById('item-form')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            const submitBtn = document.getElementById('submit-btn');
            const originalText = submitBtn.textContent;

            window.panelApi.clearFieldErrors(this);
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';

            const payload = new FormData();
            payload.append('category_id', this.category_id.value);
            payload.append('kode_barang', this.kode_barang.value.trim());
            payload.append('nama_barang', this.nama_barang.value.trim());
            payload.append('stok_total', this.stok_total.value);
            payload.append('stok_tersedia', this.stok_tersedia.value);
            payload.append('kondisi', this.kondisi.value);
            payload.append('lokasi_penyimpanan', this.lokasi_penyimpanan.value.trim());
            payload.append('deskripsi', this.deskripsi.value.trim());
            if (this.gambar.files[0]) {
                payload.append('gambar', this.gambar.files[0]);
            }
            if (@json($isEdit)) {
                payload.append('_method', 'PUT');
            }

            const url = @json($isEdit ? route('admin.barang.update', $item->id) : route('admin.barang.store'));
            const method = 'POST';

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
