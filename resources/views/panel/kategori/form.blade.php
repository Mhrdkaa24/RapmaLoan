@extends('layouts.app')
@php($isEdit = $category !== null)
@section('title', $isEdit ? 'Edit Kategori' : 'Tambah Kategori')
@section('content')
    @include('panel.partials.nav', [
        'title' => $isEdit ? 'Edit Kategori' : 'Tambah Kategori',
    ])

    <div class="mx-auto max-w-xl rounded-2xl bg-white p-6 shadow">
        <div class="mb-5 flex items-center justify-between border-b border-slate-100 pb-4">
            <p class="text-sm text-slate-500">
                {{ $isEdit ? 'Perbarui informasi kategori barang.' : 'Buat kategori baru untuk pengelompokan alat.' }}
            </p>
            <a href="{{ route('panel.kategori.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                &larr; Kembali
            </a>
        </div>

        <form id="category-form" class="space-y-4">
            <div>
                <label for="nama_kategori" class="block text-sm font-medium text-slate-700">Nama Kategori</label>
                <input id="nama_kategori" name="nama_kategori" data-field="nama_kategori" type="text" required maxlength="100"
                    value="{{ $category?->nama_kategori }}" placeholder="Contoh: Audio & Rekaman"
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                <p data-error-for="nama_kategori" class="mt-1 hidden text-xs text-red-600"></p>
            </div>

            <div>
                <label for="deskripsi" class="block text-sm font-medium text-slate-700">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" data-field="deskripsi" rows="3"
                    placeholder="Deskripsi singkat kategori..."
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">{{ $category?->deskripsi }}</textarea>
                <p data-error-for="deskripsi" class="mt-1 hidden text-xs text-red-600"></p>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('panel.kategori.index') }}"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" id="submit-btn"
                    class="cursor-pointer rounded-lg bg-amber-400 px-5 py-2 text-sm font-semibold text-slate-900 transition hover:bg-amber-300">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Tambah Kategori' }}
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('category-form')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            const submitBtn = document.getElementById('submit-btn');
            const originalText = submitBtn.textContent;

            window.panelApi.clearFieldErrors(this);
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';

            const payload = {
                nama_kategori: this.nama_kategori.value.trim(),
                deskripsi: this.deskripsi.value.trim() || null,
            };

            const url = @json($isEdit ? route('admin.kategori.update', $category->id) : route('admin.kategori.store'));
            const method = @json($isEdit ? 'PUT' : 'POST');

            const { ok, status, data } = await window.panelApi.request(url, method, payload);

            submitBtn.disabled = false;
            submitBtn.textContent = originalText;

            if (!ok) {
                if (status === 422 && data.errors) {
                    window.panelApi.showFieldErrors(this, data.errors);
                }
                window.panelApi.showFeedback('error', data.message || 'Gagal menyimpan kategori.');
                return;
            }

            sessionStorage.setItem('panel_flash_success', data.message || 'Kategori berhasil disimpan.');
            window.location.href = @json(route('panel.kategori.index'));
        });
    </script>
@endpush
