<a href="{{ route('detail', $a->id) }}" class="block rounded-xl bg-white p-4 shadow hover:shadow-lg">
    <div class="mb-3 flex h-28 items-center justify-center rounded-lg bg-slate-100 text-5xl">{{ $a->ikon }}</div>
    <h3 class="mb-2 font-semibold">{{ $a->nama_barang }}</h3>
    @include('partials.badge')
</a>
