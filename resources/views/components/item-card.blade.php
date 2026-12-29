@props(['item'])

<a href="{{ route('detail', $item->id) }}"
    class="group flex flex-col overflow-hidden rounded-[22px] border border-slate-200/80 bg-white p-3.5 shadow-sm transition hover:-translate-y-0.5 hover:border-[#0B5D2E]/40 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E]">
    <div class="relative mb-3.5 flex h-32 items-center justify-center overflow-hidden rounded-2xl bg-gradient-to-br from-[#EAF6EC] via-[#F4FAF0] to-[#FDFBE7]">
        @if (! empty($item->gambar))
            <img src="{{ asset('storage/' . $item->gambar) }}" alt="{{ $item->nama_barang }}"
                loading="lazy" decoding="async"
                class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
        @else
            <svg class="h-12 w-12 text-[#0B5D2E]/75 transition duration-300 group-hover:scale-105" viewBox="0 0 24 24"
                fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z" />
                <path d="M19 10v2a7 7 0 0 1-14 0v-2" />
                <line x1="12" x2="12" y1="19" y2="22" />
                <line x1="8" x2="16" y1="22" y2="22" />
            </svg>
        @endif
    </div>

    <div class="flex flex-1 flex-col justify-between gap-2.5">
        <div>
            @if ($item->category)
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#0B5D2E]">
                    {{ $item->category->nama_kategori }}
                </p>
            @endif
            <h3 class="mt-0.5 line-clamp-2 text-sm font-bold text-[#141816] sm:text-base">
                {{ $item->nama_barang }}
            </h3>
        </div>

        <div class="flex items-center justify-between gap-2 pt-1">
            <x-status-badge :stok="$item->stok_tersedia" />
            <span class="text-xs font-medium text-slate-400">{{ $item->kode_barang }}</span>
        </div>
    </div>
</a>
