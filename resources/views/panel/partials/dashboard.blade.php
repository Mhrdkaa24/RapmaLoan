@php
    $maxBulan = max(1, collect($bulanCounts ?? [])->max() ?: 1);
@endphp

<div class="mt-6 grid gap-6 lg:grid-cols-5">
    <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm lg:col-span-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-extrabold text-[#141816]">Peminjaman 6 Bulan Terakhir</h2>
                <p class="mt-0.5 text-xs text-slate-500">Jumlah pengajuan peminjaman yang dibuat setiap bulan.</p>
            </div>
        </div>

        <div class="mt-5 flex h-48 items-end gap-3 rounded-2xl bg-[#F7FAF7] px-4 pb-4 pt-6">
            @forelse (($bulanLabels ?? []) as $key => $label)
                @php
                    $count = (int) (($bulanCounts ?? [])[$key] ?? 0);
                    $tinggi = max(6, (int) round(($count / $maxBulan) * 100));
                @endphp
                <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1.5">
                    <span class="text-[10px] font-bold text-slate-600">{{ $count }}</span>
                    <div class="w-full max-w-[42px] rounded-t-xl bg-[#0B5D2E] transition-all"
                        style="height: {{ $tinggi }}%"
                        role="img"
                        aria-label="{{ $label }}: {{ $count }} peminjaman"
                        title="{{ $label }}: {{ $count }} peminjaman"></div>
                    <span class="max-w-full truncate text-[10px] font-medium text-slate-500">{{ $label }}</span>
                </div>
            @empty
                <p class="mx-auto text-sm text-slate-500">Belum ada data peminjaman.</p>
            @endforelse
        </div>
    </section>

    <div class="space-y-6 lg:col-span-2">
        <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
            <h2 class="text-base font-extrabold text-[#141816]">Barang Terpopuler</h2>
            <ol class="mt-4 space-y-3 text-sm">
                @forelse (($topItems ?? []) as $item)
                    <li class="flex items-center justify-between gap-3">
                        <span class="min-w-0 truncate text-slate-700">
                            <span class="mr-1 font-bold text-[#0B5D2E]">{{ $loop->iteration }}.</span>{{ $item->nama_barang }}
                        </span>
                        <span class="shrink-0 rounded-full bg-[#DDF08A]/70 px-2.5 py-0.5 text-xs font-bold text-[#141816]">
                            {{ (int) $item->total }} unit
                        </span>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Belum ada data.</li>
                @endforelse
            </ol>
        </section>

        <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
            <h2 class="text-base font-extrabold text-[#141816]">Peminjam Teraktif</h2>
            <ol class="mt-4 space-y-3 text-sm">
                @forelse (($topBorrowers ?? []) as $borrower)
                    <li class="flex items-center justify-between gap-3">
                        <span class="min-w-0 truncate text-slate-700">
                            <span class="mr-1 font-bold text-[#0B5D2E]">{{ $loop->iteration }}.</span>{{ $borrower->name }}
                        </span>
                        <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-700">
                            {{ (int) $borrower->total }}x
                        </span>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Belum ada data.</li>
                @endforelse
            </ol>
        </section>
    </div>
</div>
