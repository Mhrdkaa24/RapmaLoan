@extends('layouts.app')
@section('title', 'Form Peminjaman')
@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-500">
            <a href="{{ route('katalog') }}" class="hover:text-[#0B5D2E]">Katalog</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('detail', $a->id) }}" class="hover:text-[#0B5D2E]">{{ $a->nama_barang }}</a>
            <span aria-hidden="true">/</span>
            <span class="font-semibold text-[#141816]">Ajukan Peminjaman</span>
        </nav>

        <section class="flex items-center gap-4 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-gradient-to-br from-[#EAF6EC] via-[#F4FAF0] to-[#FDFBE7]">
                @if (! empty($a->gambar))
                    <img src="{{ asset('uploads/' . $a->gambar) }}" alt="{{ $a->nama_barang }}"
                        decoding="async" class="h-full w-full object-cover">
                @else
                    <svg class="h-8 w-8 text-[#0B5D2E]/80" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z" />
                        <path d="M19 10v2a7 7 0 0 1-14 0v-2" />
                        <line x1="12" x2="12" y1="19" y2="22" />
                        <line x1="8" x2="16" y1="22" y2="22" />
                    </svg>
                @endif
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold text-[#0B5D2E]">{{ $a->category?->nama_kategori ?? 'Alat Rapma FM' }}</p>
                <h1 class="truncate text-lg font-extrabold text-[#141816] sm:text-xl">{{ $a->nama_barang }}</h1>
                <p class="mt-0.5 text-xs text-slate-500">
                    {{ $a->kode_barang }} &middot; Tersedia {{ $a->stok_tersedia }} unit
                </p>
            </div>
            <x-status-badge :stok="$a->stok_tersedia" class="hidden sm:inline-flex" />
        </section>

        <form method="POST" action="{{ route('pinjam.kirim', $a->id) }}"
            class="space-y-5 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-8">
            @csrf

            <div>
                <h2 class="text-left text-xl font-extrabold text-[#141816]">Detail Peminjaman</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Lengkapi tanggal, keperluan, dan pilih barang yang akan dipinjam. Setelah dikirim, pengajuan tersimpan dan diteruskan ke WhatsApp admin.
                </p>
            </div>

            @error('items')
                <p class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $message }}</p>
            @enderror
            @error('jumlah')
                <p class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $message }}</p>
            @enderror

            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="mulai" type="date" label="Tanggal pinjam" :min="date('Y-m-d')" required />
                <x-input name="selesai" type="date" label="Tanggal kembali" :min="date('Y-m-d')" required />
            </div>

            @php
                $oldItems = collect(old('items', []));
                $hasOldItems = old('items') !== null;
                $oldIds = $oldItems->pluck('item_id')->map(fn ($id) => (int) $id)->all();
            @endphp

            <fieldset>
                <legend class="text-sm font-semibold text-[#141816]">Barang yang Dipinjam</legend>
                <p class="mt-1 text-xs text-slate-500">Centang satu atau beberapa barang. Jumlah tidak boleh melebihi stok tersedia.</p>

                <div class="mt-3 max-h-80 space-y-2 overflow-y-auto rounded-2xl border border-slate-200/80 bg-[#F7FAF7] p-3">
                    @foreach ($items as $item)
                        @php
                            $checked = $hasOldItems ? in_array($item->id, $oldIds, true) : $item->id === $a->id;
                            $oldRow = $oldItems->first(fn ($row) => (int) ($row['item_id'] ?? 0) === $item->id);
                            $qty = $oldRow['jumlah'] ?? 1;
                        @endphp
                        <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white px-3.5 py-3">
                            <input type="checkbox" data-item-check aria-label="Pilih {{ $item->nama_barang }}"
                                @checked($checked)
                                class="h-4 w-4 shrink-0 rounded border-slate-300 accent-[#0B5D2E]">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-bold text-[#141816]">{{ $item->nama_barang }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ $item->kode_barang }} &middot; {{ $item->category?->nama_kategori ?? '-' }} &middot; Tersedia {{ $item->stok_tersedia }}
                                </p>
                            </div>
                            <input type="hidden" name="items[{{ $loop->index }}][item_id]" value="{{ $item->id }}"
                                data-item-id @disabled(! $checked)>
                            <div class="flex items-center gap-2">
                                <label class="text-xs font-medium text-slate-500" for="qty-{{ $item->id }}">Jumlah</label>
                                <input id="qty-{{ $item->id }}" type="number" name="items[{{ $loop->index }}][jumlah]"
                                    value="{{ $qty }}" min="1" max="{{ $item->stok_tersedia }}"
                                    data-item-qty @disabled(! $checked)
                                    class="w-20 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-sm text-[#141816] focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                            </div>
                        </div>
                        @error('items.'.$loop->index.'.jumlah')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    @endforeach
                </div>
            </fieldset>

            <x-input name="keperluan" type="textarea" label="Keperluan peminjaman" rows="3" maxlength="500"
                placeholder="Contoh: Liputan acara kampus di Auditorium..." required />

            <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:items-center sm:justify-between">
                <x-button :href="route('detail', $a->id)" variant="outline" size="lg" class="w-full sm:w-auto">
                    Batal
                </x-button>
                <x-button type="submit" variant="brand" size="lg" class="w-full sm:w-auto">
                    Ajukan Peminjaman
                </x-button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-item-check]').forEach((checkbox) => {
            const row = checkbox.closest('div.rounded-2xl');
            const idInput = row?.querySelector('[data-item-id]');
            const qtyInput = row?.querySelector('[data-item-qty]');

            const sync = () => {
                if (idInput) idInput.disabled = !checkbox.checked;
                if (qtyInput) qtyInput.disabled = !checkbox.checked;
            };

            checkbox.addEventListener('change', sync);
            sync();
        });
    </script>
@endpush
