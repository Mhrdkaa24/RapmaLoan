@if ($a->stok_tersedia > 0)
    <span class="rounded-full bg-green-100 px-2 py-1 text-xs text-green-800">Tersedia: {{ $a->stok_tersedia }}</span>
@else
    <span class="rounded-full bg-red-100 px-2 py-1 text-xs text-red-800">Sedang habis</span>
@endif
