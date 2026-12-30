@if ($paginator->total() > 0)
    <div class="mt-5 flex flex-col items-center justify-between gap-3 sm:flex-row">
        <p class="text-xs text-slate-500">
            Menampilkan {{ $paginator->firstItem() }}&ndash;{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </p>

        @if ($paginator->hasPages())
            <nav aria-label="Navigasi halaman" class="flex items-center gap-1.5">
                @if ($paginator->onFirstPage())
                    <span class="cursor-not-allowed rounded-full border border-slate-200 bg-slate-100 px-3.5 py-1.5 text-xs font-semibold text-slate-400">
                        &larr; Sebelumnya
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}"
                        class="rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-[#141816] transition hover:border-[#0B5D2E] hover:bg-[#F1F8F2]">
                        &larr; Sebelumnya
                    </a>
                @endif

                @for ($page = 1; $page <= $paginator->lastPage(); $page++)
                    @if ($page === 1 || $page === $paginator->lastPage() || abs($page - $paginator->currentPage()) <= 1)
                        @if ($page === $paginator->currentPage())
                            <span aria-current="page"
                                class="inline-flex h-8 min-w-8 items-center justify-center rounded-full bg-[#141816] px-2.5 text-xs font-bold text-white">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $paginator->url($page) }}"
                                class="inline-flex h-8 min-w-8 items-center justify-center rounded-full border border-slate-200 bg-white px-2.5 text-xs font-semibold text-[#141816] transition hover:border-[#0B5D2E] hover:bg-[#F1F8F2]">
                                {{ $page }}
                            </a>
                        @endif
                    @elseif ($page === 2 || $page === $paginator->lastPage() - 1)
                        <span class="px-1 text-xs text-slate-400">&hellip;</span>
                    @endif
                @endfor

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}"
                        class="rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-[#141816] transition hover:border-[#0B5D2E] hover:bg-[#F1F8F2]">
                        Berikutnya &rarr;
                    </a>
                @else
                    <span class="cursor-not-allowed rounded-full border border-slate-200 bg-slate-100 px-3.5 py-1.5 text-xs font-semibold text-slate-400">
                        Berikutnya &rarr;
                    </span>
                @endif
            </nav>
        @endif
    </div>
@endif
