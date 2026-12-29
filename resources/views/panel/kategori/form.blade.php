@extends('layouts.app')
@php($isEdit = $category !== null)
@section('title', $isEdit ? 'Edit Kategori' : 'Tambah Kategori')
@section('content')
    @include('panel.partials.nav', [
        'title' => $isEdit ? 'Edit Kategori' : 'Tambah Kategori',
    ])

    <div class="mx-auto max-w-xl rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-8">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
            <p class="text-sm text-slate-600">
                {{ $isEdit ? 'Perbarui informasi kategori barang.' : 'Buat kategori baru untuk pengelompokan alat.' }}
            </p>
            <a href="{{ route('panel.kategori.index') }}" class="text-sm font-semibold text-[#0B5D2E] hover:underline">
                &larr; Kembali
            </a>
        </div>

        <form id="category-form" class="space-y-4">
            <div>
                <label for="nama_kategori" class="block text-sm font-semibold text-[#141816]">Nama Kategori</label>
                <input id="nama_kategori" name="nama_kategori" data-field="nama_kategori" type="text" required maxlength="100"
                    value="{{ $category?->nama_kategori }}" placeholder="Contoh: Audio & Rekaman"
                    class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                <p data-error-for="nama_kategori" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
            </div>

            <div>
                <label for="deskripsi" class="block text-sm font-semibold text-[#141816]">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" data-field="deskripsi" rows="3"
                    placeholder="Deskripsi singkat kategori..."
                    class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">{{ $category?->deskripsi }}</textarea>
                <p data-error-for="deskripsi" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
            </div>

            <div class="flex flex-col-reverse gap-3 pt-3 sm:flex-row sm:items-center sm:justify-end">
                <x-button :href="route('panel.kategori.index')" variant="outline" size="md" class="w-full sm:w-auto">
                    Batal
                </x-button>
                <x-button type="submit" id="submit-btn" variant="brand" size="md" class="w-full sm:w-auto">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Tambah Kategori' }}
                </x-button>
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
